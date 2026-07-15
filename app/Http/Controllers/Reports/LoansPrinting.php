<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\HistoryTracker;
use App\Models\PayrollExtraction\SMtLoanHist;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\PayrollExtraction\tLoan;
use App\Models\PayrollExtraction\tLoanHist;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LoansPrinting extends Controller
{
    protected $rules = [
        'RefDate' => ['required'],
        'RefNumber' => ['required'],
        'RefName' => ['required'],
        'Remarks' => ['required'],
        'payment' => ['required'],
    ];

    protected $messages = [
        'RefDate.required' => 'Please indicate payment date!',
        'RefNumber.required' => 'Please indicate reference number!',
        'RefName.required' => 'Please indicate payment source!',
        'Remarks.required' => 'Please indicate remarks!',
        'payment.required' => 'Please indicate payment amount!',

    ];
    //
    public function getLoans(string $EmpID)
    {
        $employee_id = $EmpID;

        $loans = tLoan::select(
            "tLoan.*",
            DB::raw("
        COALESCE((SELECT SUM(LoanAmt) FROM tLoanHist WHERE tLoanHist.LoanID = tLoan.LoanID) ,0) +
        COALESCE((SELECT SUM(LoanDue) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = tLoan.LoanID) ,0) AS Deducted
    "),
            DB::raw("
        (SELECT COUNT(EmpID) FROM tLoanHist WHERE tLoanHist.LoanID = tLoan.LoanID) +
        (SELECT COUNT(EmpID) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = tLoan.LoanID) AS no_of_times_deducted
    "),
            DB::raw("COALESCE(tLoan.IntBal,0) - (
    COALESCE((SELECT SUM(LoanAmt) FROM tLoanHist WHERE tLoanHist.LoanID = tLoan.LoanID) ,0) +
    COALESCE((SELECT SUM(LoanDue) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = tLoan.LoanID) ,0)) AS Correct_Balance
")
        )
            ->where('EmpID', '=', $employee_id)
            ->orderBy('LDate', 'desc')
            ->get();

        return response()->json($loans);
    }

    public function printLoan($loan_id, $employee_id, $user_id)
    {
        date_default_timezone_set('Asia/Hong_Kong');

        $emp_data = tEmployee::select(
            'tEmployee.PayFreq',
            'tEmployee.wname',
            'tEmployee.EmpID',
            'tLoan.LoanAmt',
            'tLoan.LDate',
            'tLoan.LoanDue',
            'tLoan.RefNo',
            'tLoan.LoanID',
            'tLoan.Descript',
            'tLoan.Terms',
            'tLoan.IntBal',
            'tLoan.Done',
            'lbBranch.BrAddress',
            'lbBranch.BusName'
        )
            ->join('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.division')
            ->join('tLoan', 'tLoan.EmpID', '=', 'tEmployee.EmpID')
            ->where('tEmployee.EmpID', '=', $employee_id)
            ->where('tLoan.LoanID', '=', $loan_id)
            ->first();

        if (empty($emp_data)) {
            return response()->json(['message' => 'Invalid Loan ID, no loan data found.']);
        }

        //add loan hist
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'Print Loan with ID # ' . $loan_id,
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $user_id,
        ]);

        $semi_data = SMtLoanHist::select(
            'tSMLoanHist.LoanID',
            'tSMLoanHist.LoanPay as LoanAmt',
            'tSMLoanHist.LTypeID',
            'tSMLoanHist.principal as Principal',
            'tSMLoanHist.RefDate',
            'tSMLoanHist.Remarks',
            'tSMLoanHist.LoanBal',
            'tSMLoanHist.endperiod as Date',
            'tSMLoanHist.from_payroll',
        )
            ->where('EmpID', '=', $employee_id)
            ->where('LoanID', '=', $loan_id)
            ->orderBy('tSMLoanHist.endperiod', 'asc')
            ->get()
            ->toArray();

        $monthly_data = tLoanHist::select(
            'tLoanHist.LoanID',
            'tLoanHist.LoanAmt',
            'tLoanHist.LTypeID',
            'tLoanHist.Principal',
            'tLoanHist.RefDate',
            'tLoanHist.Remarks',
            'tLoanHist.LoanBal',
            DB::raw("CONCAT(RTRIM(PMonth), ' 15,', PYear) as Date"),
            'tLoanHist.from_payroll',
        )
            ->where('EmpID', '=', $employee_id)
            ->where('LoanID', '=', $loan_id)
            ->orderBy('tLoanHist.LHistID', 'asc')
            ->get()
            ->toArray();

        //add interest
        $interest = (float) $emp_data->IntBal - (float) $emp_data->LoanAmt;

        $emp_data->Interest = $interest < 0 ? 0 : $interest;

        $all_loans = array_merge($semi_data, $monthly_data);

        //add loan hist
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'Printing of Loan with ID # ' . $loan_id,
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $user_id,
            'employee' => $employee_id,
        ]);

        $pdf = Pdf::loadView('Reports.LoanLedger.print-loan-ledger', ['head' => $emp_data, 'body' => $all_loans])->setPaper('legal', 'portrait');
        return $pdf->stream('loan_' . $loan_id . '_empid_' . $employee_id . ".pdf"); // ->download
    }

    public function show($loan_id)
    {
        $loan_data = $this->getTotalDeductions($loan_id);

        if (empty($loan_data)) {
            return response()->json(['message' => 'Loan does not exist!'], 400);
        }

        $employee_details = tEmployee::select(
            'EmpID',
            'PayFreq',
            DB::raw('RTRIM(Wname) as Wname'),
        )
            ->where('EmpID', '=', $loan_data->EmpID)
            ->first();

        if (empty($employee_details)) {
            return response()->json(['message' => 'Employee does not exist, please check and try again.']);
        }

        return response()->json(['loan_details' => $loan_data, 'ee_details' => $employee_details]);
    }

    public function update(Request $request, $loan_id)
    {
        set_time_limit(0);

        $pay_month_name =  date('F', strtotime($request->RefDate));
        $pay_year = date('Y', strtotime($request->RefDate));

        $date_periods = (object) [
            'start_period' =>  date('Y-m-01', strtotime($request->RefDate)),
            'end_period' =>  date('Y-m-t', strtotime($request->RefDate)),
        ];

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            $loan = $this->getTotalDeductions($loan_id);

            if (empty($loan)) {
                return response()->json(['message' => 'Loan does not exist!'], 400);
            }

            $employee_details = tEmployee::select('EmpID', 'PayFreq')
                ->where('EmpID', '=', $loan->EmpID)
                ->first();

            if ($loan->Done == 1) {
                return response()->json(['message' => 'Loan has already been tagged as done, therefore payment has been cancelled!'], 400);
            }

            $loan_interest = ((float) $loan->IntBal - (float) $loan->LoanAmt) < 0 ? 0 : ((float) $loan->IntBal - (float) $loan->LoanAmt);

            $running_balance = ($loan->LoanAmt + $loan_interest) - $loan->Deducted;

            if (round(floatval($request->payment), 2) > round(floatval($running_balance), 2)) {
                return response()->json(['message' => 'Action was cancelled, payment will exceed current balance of ' . number_format($running_balance, 2) . '. please try again.'], 400);
            }

            $request['PayFreq'] = $employee_details->PayFreq;

            $is_existing = $this->checkDuplicate($request, $loan_id);

            if ($is_existing) {
                return response()->json(['message' => 'Payment has already been encoded, please double check and try again!'], 400);
            }

            DB::beginTransaction();

            if ($employee_details->PayFreq == "Monthly") {
                tLoanHist::create([
                    'LoanID' => $loan_id,
                    'EmpID' => $employee_details->EmpID,
                    'LTypeID' => $loan->LTypeID,
                    'Descript' => $loan->Descript,
                    'LoanBal' => round($running_balance, 4),
                    'LoanAmt' => round($request->payment, 4),
                    'PMonth' => $pay_month_name,
                    'PYear' => $pay_year,
                    'RefDate' => $request->RefDate,
                    'RefNumber' => $request->RefNumber,
                    'RefName' => $request->RefName,
                    'Remarks' => $request->Remarks,
                    'from_payroll' => 0,
                ]);
            } else {
                SMtLoanHist::create([
                    'LoanID' => $loan_id,
                    'EmpID' => $employee_details->EmpID,
                    'LTypeID' => $loan->LTypeID,
                    'Descript' => $loan->Descript,
                    'LoanDue' => round($request->payment, 4),
                    'LoanPay' => round($request->payment, 4),
                    'LoanBal' => round($running_balance, 4),
                    'startperiod' => $date_periods->start_period,
                    'endperiod' => $date_periods->end_period,
                    'pmonth' => $pay_month_name,
                    'pyear' =>  $pay_year,
                    'RefDate' => $request->RefDate,
                    'RefNumber' => $request->RefNumber,
                    'RefName' => $request->RefName,
                    'Remarks' => $request->Remarks,
                    'from_payroll' => 0,
                ]);
            }

            $loan  = tLoan::find($loan_id);
            if ($loan->Done == 0) {
                if (round(floatval($request->payment), 2) == round(floatval($running_balance), 2)) {


                    $loan->update(['Done' => 1, 'LoanBal' => 0]);
                }

                if (round(floatval($request->payment), 2) == round(floatval($running_balance), 2)) {

                    $new_balance = $running_balance - $request->payment;

                    $loan->update(['LoanBal' => $new_balance]);
                }
            }

            $loan->update([
                'lastupdated' => $request?->UserID,
                'lastupdatedon' => date('Y-m-d H:i'),
                'lastupdateby' => $request?->UserID,
            ]);

            //add loan hist
            HistoryTracker::create([
                'program_name' => 'PAYROLLv2',
                'action_type' => 'Payment for Loan with ID # ' . $loan->LoanID,
                'dateandtime' => date('Y-m-d h:i:s'),
                'empid' => $request?->UserID,
            ]);


            DB::commit();
            return response()->json(['message' => 'Payment for Loan with ID# ' . $loan_id . ' has been created!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function getTotalDeductions($loan_id)
    {
        $loans = tLoan::select(
            "tLoan.*",
            DB::raw("
        COALESCE((SELECT SUM(LoanAmt) FROM tLoanHist WHERE tLoanHist.LoanID = tLoan.LoanID) ,0) +
        COALESCE((SELECT SUM(LoanPay) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = tLoan.LoanID) ,0) AS Deducted
    "),
            DB::raw("
        (SELECT COUNT(*) FROM tLoanHist WHERE tLoanHist.LoanID = tLoan.LoanID) +
        (SELECT COUNT(*) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = tLoan.LoanID) AS no_of_times_deducted
    ")
        )
            ->where('tLoan.LoanID', '=', $loan_id)
            ->orderBy('LDate', 'desc')
            ->first();

        return $loans;
    }

    public function checkDuplicate(object $data, $loan_id)
    {
        set_time_limit(0);
        $tables = (array)
        [
            'Monthly' => 'tLoanHist',
            'Semi-Monthly' => 'tSMLoanHist',
        ];

        $columns = (array) [
            'ID' => 'LoanID',
            'Amount' => 'LoanAmt',
            'Due' => 'LoanDue',
            'Hist_Due' => (array) ['Monthly' => 'LoanAmt', 'Semi-Monthly' => 'LoanDue'],
            'Balance' => 'LoanBal',
        ];

        //check
        $data = DB::connection('sqlsrv')
            ->table($tables[$data->PayFreq])
            ->select('EmpID')
            ->where($columns['Hist_Due'][$data->PayFreq], '=', $data->payment)
            ->where('Remarks', '=', $data->Remarks)
            ->where('RefDate', '=', $data->RefDate)
            ->where('RefName', '=', $data->RefName)
            ->where('RefNumber', '=', $data->RefNumber)
            ->where('from_payroll', '=', 0)
            ->where('LoanID', '=', $loan_id)
            ->first();

        if (!empty($data)) {
            return true;
        }

        return false;
    }
}
