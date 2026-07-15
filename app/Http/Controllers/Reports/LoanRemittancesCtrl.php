<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Helper\Utilities;
use App\Models\FinanceModels\Remittance;
use App\Models\Libraries\LoanTypes;
use App\Models\PayrollExtraction\SMtLoanHist;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\PayrollExtraction\tLoanHist;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanRemittancesCtrl extends Controller
{
    private Utilities $helpers;

    public function __construct()
    {
        $this->helpers = new Utilities();
    }

    public function printLoanRemittance($LoanType, $pay_month, $pay_year, $UserID)
    {
        //prepare parameters
        $loan_type = LoanTypes::find($LoanType);
        $month_integer = DateTime::createFromFormat('F', $pay_month)->format('m');

        $params = (object) [
            'Type' => $LoanType,
            'pay_month' => $pay_month,
            'pay_year' => $pay_year,
            'UserID' => $UserID,
            'LoanType' => !empty($loan_type) ? $loan_type : '',
            'PeriodCovered' => $pay_year . $month_integer,
        ];

        $final_array = $this->fetchLoanRemittances($params);

        $signatories = (object) [
            'prepared' => $this->helpers->getEmployeeInfo($params->UserID),
            'noted' => $this->helpers->getEmployeeInfo(6),
        ];

        $pdf = Pdf::loadView('Reports.LoanRemittances.print_loan_remittance', ['data' => $final_array, 'params' => $params, 'signatories' => $signatories])->setPaper('letter', 'portrait');
        return $pdf->stream('LOAN_REMITTANCES_FOR_' . $params->Type . '_' . $params->pay_month . '_' . $params->pay_year . ".pdf");
    }

    public function generateExcelForLoanRemittance(Request $request)
    {
        $params = (object) [
            'Type' => $request->loanid,
            'pay_month' => $request->pmonth,
            'pay_year' => $request->pyear,
            'UserID' => $request->UserID,
        ];

        $final_array = $this->fetchLoanRemittances($params);

        return response()->json($final_array);
    }

    public function generateExcelForLoanRemittanceForJV(Request $request)
    {
        $columns = [
            'SSS' => 'costcenter as accountCode, RTRIM(Wname) as employeeName, RTRIM(Division), RTRIM(PayCo) as payingCompany, er, ec, ermpf',
            'Other' =>  'costcenter as accountCode, RTRIM(Wname) as employeeName, RTRIM(Division), RTRIM(PayCo) as payingCompany, er',
        ];

        $key = $request->type == 'SSS Contribution' ? 'SSS' : 'Other';

        $date_period = $this->helpers->dateRangeHandler(intval($request->pay_year), intval($request->pay_month));

        $data = Remittance::selectRaw($columns[$key])
            ->where('TypeOfRemit', '=', $request->type)
            ->where('PayFrom', '=', $date_period->start_period)
            ->where('PayTo', '=', $date_period->end_period)
            ->orderBy('Division')
            ->orderBy('PayCo')
            ->orderBy('Wname')
            ->get();

        return response()->json($data);
    }

    public function fetchLoanRemittances($params)
    {
        set_time_limit(0);

        $columns = "tEmployee.Division, tEmployee.PayCo, tEmployee.PayFreq, CONCAT(RTRIM(tEmployee.Lname), ', ',RTRIM(tEmployee.Fname), ' ',LEFT(tEmployee.Mname,1),'.') as Emp_Name, REPLACE(RTRIM(tEmployee.hobby), CHAR(160), '') as account_code";

        $final_array = [];

        $monthlies_loans = tLoanHist::selectRaw(
            $columns . ",
            tLoan.Descript,
            tLoanHist.LoanAmt as payment
            "
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tLoanHist.EmpID')
            ->leftJoin('tLoan', 'tLoan.LoanID', 'tLoanHist.LoanID')
            ->where('tLoanHist.pmonth', $params->pay_month)
            ->where('tLoanHist.pyear', $params->pay_year)
            ->where('tLoanHist.LTypeID', $params->Type)
            ->where('tLoanHist.from_payroll', 1)
            ->orderBy('tEmployee.PayCo')
            ->orderBy('tEmployee.Division')
            ->orderBy('tEmployee.PayFreq', 'desc')
            ->orderBy('tEmployee.Lname')
            ->get()
            ->toArray();


        $semi_loans = SMtLoanHist::selectRaw(
            $columns . ",
             tLoan.Descript,
            tSMLoanhist.LoanPay as payment
            "
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSMLoanhist.EmpID')
            ->leftJoin('tLoan', 'tLoan.LoanID', 'tSMLoanhist.LoanID')
            ->where('tSMLoanhist.pmonth', $params->pay_month)
            ->where('tSMLoanhist.pyear', $params->pay_year)
            ->where('tSMLoanhist.LTypeID', $params->Type)
            ->where('tSMLoanhist.from_payroll', 1)
            ->orderBy('tEmployee.PayCo')
            ->orderBy('tEmployee.Division')
            ->orderBy('tEmployee.PayFreq', 'desc')
            ->orderBy('tEmployee.Lname')
            ->get()
            ->toArray();

        $all_loan_remittances = array_merge($monthlies_loans, $semi_loans);

        foreach ($all_loan_remittances as $remittance) {
            $final_array[$remittance['PayCo']][$remittance['Division']][$remittance['PayFreq']][] = $remittance;
        }

        return $final_array;
    }
}
