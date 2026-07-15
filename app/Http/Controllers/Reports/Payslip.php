<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Helper\Utilities;
use App\Mail\Payslip as MailPayslip;
use App\Models\HistoryTracker;
use App\Models\Libraries\OVType;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\Bonus;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\Utilities\Mailer\PayslipMessage;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class Payslip extends Controller
{

    public $helper;

    private $diff_sal = [];

    public function __construct()
    {
        $this->helper = new Utilities();
    }

    public function getIndividualPayrollCutoffs(Request $request)
    {
        //time limit for maximum execution time set to none
        set_time_limit(0);
        //set default timezone

        $cutoffs = array();

        $pay_freqs = ['Monthly', 'Semi-Monthly'];

        $posted_query = ['Semi-Monthly' => "CASE WHEN posted = 'T' THEN 1 ELSE 0 END as status", 'Monthly' => "spay as status"];

        foreach ($pay_freqs as $freq) {

            $query = DB::connection('sqlsrv')
                ->table($freq == 'Monthly' ? 'tPayMaster' : 'tSMPayMaster')
                ->select(DB::raw("RTRIM(pmonth) as pmonth"), 'pyear', DB::raw($posted_query[$freq]), DB::raw("(CASE WHEN pmonth = 'January' THEN 1 WHEN pmonth = 'February' THEN 2 WHEN pmonth = 'March' THEN 3 WHEN pmonth = 'April' THEN 4 WHEN pmonth = 'May' THEN 5 WHEN pmonth = 'June' THEN 6 WHEN pmonth = 'July' THEN 7 WHEN pmonth = 'August' THEN 8 WHEN pmonth = 'September' THEN 9 WHEN pmonth = 'October' THEN 10 WHEN pmonth = 'November' THEN 11 WHEN pmonth = 'December' THEN 12 ELSE NULL END) as month_order"));

            if ($request->type == 'extract') {
                $query->where('empid', $request->empid);
            } else if ($request->type == 'batch') {
                $query->where('division', trim($request->division))
                    ->distinct('pmonth', 'pyear');
            }

            $data = $query->orderBy('pyear', 'desc')
                ->orderBy('month_order', 'desc')
                ->get()
                ->toArray();

            $cutoffs = array_merge($cutoffs, $data);
        }

        return response()->json($cutoffs);
    }

    public function queryConditions($month, $year)
    {
        return (array) [
            //loans
            'loan' => [
                'monthly' => "tLoanHist.LHistID <
                    (SELECT TOP(1) monthly.LHistID from tLoanHist as
                    monthly where monthly.pmonth = '" . $month . "'
                    and monthly.pyear = '" . $year . "' and monthly.LoanID = a.LoanID order by monthly.LHistID desc)",
                'semi' =>  "tSMLoanHist.LHistID <=
                    (SELECT TOP(1) semi.LHistID from tSMLoanHist as semi where semi.startperiod <
                    '" . date('Y-m-d', strtotime($month . ' 1,' . $year)) . "' and semi.LoanID = a.LoanID order by semi.LHistID desc)"
            ],
            //advances
            'advances' => [
                'monthly' => "tAdvancesHist.AdvNumber <
(SELECT TOP(1) monthly.AdvNumber from tAdvancesHist as
                    monthly where monthly.pmonth = '" . $month . "'
                    and monthly.pyear = '" . $year . "' and monthly.AdvId = a.AdvId order by monthly.AdvNumber desc)",

                'semi' =>  "tSMAdvanceHist.AdvNumber <=
                    (SELECT TOP(1) semi.AdvNumber from tSMAdvanceHist as semi where semi.startperiod <
                    '" . date('Y-m-d', strtotime($month . ' 1,' . $year)) . "' and semi.AdvId = a.AdvId order by semi.AdvNumber desc)"
            ]
        ];
    }

    public function tableAndColumns($type = '', $month = null, $year = null)
    {
        $query_condition = $this->queryConditions($month, $year);

        if ($type == 'Others') {
            return (array) [
                'Monthly' => (array) [
                    'loan' => (array) [
                        'table' => 'tLoanHist as a',
                        'columns' => "
                        RTRIM(a.Descript) as descript,
                        a.LoanAmt as due,
                        a.LoanID as id,
                        (SELECT Terms from tLoan where tLoan.LoanID = a.LoanID) as Terms,
                        COALESCE(
                        (SELECT tLoan.IntBal from tLoan where tLoan.LoanID = a.LoanID),0) -
                        (COALESCE((SELECT SUM(tLoanHist.LoanAmt) FROM tLoanHist WHERE tLoanHist.LoanID = a.LoanID and " . $query_condition['loan']['monthly'] . ") ,0) +
                        COALESCE((SELECT SUM(tSMLoanHist.LoanDue) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = a.LoanID and " . $query_condition['loan']['semi'] . ") ,0)) as bal,

                        (COALESCE((SELECT COUNT(*) FROM tLoanHist WHERE tLoanHist.LoanID = a.LoanID and " . $query_condition['loan']['monthly'] . ") ,0) +
                        COALESCE((SELECT  COUNT(*) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = a.LoanID and " . $query_condition['loan']['semi'] . ") ,0)) as no_of_deducted"
                    ],
                    'advances' => (array) [
                        'table' => 'tAdvancesHist as a',
                        'columns' => "RTRIM(a.descript) as descript, a.advdue as due,  a.advId,
                        COALESCE(
                        (SELECT tAdvances.advamount from tAdvances where tAdvances.AdvNumber = a.advId),0) -
                        (COALESCE((SELECT SUM(tAdvancesHist.advdue) FROM tAdvancesHist WHERE tAdvancesHist.advId = a.advId and " . $query_condition['advances']['monthly'] . ") ,0) +
                        COALESCE((SELECT SUM(tSMAdvanceHist.advpay) FROM tSMAdvanceHist WHERE tSMAdvanceHist.advId = a.advId and " . $query_condition['advances']['semi'] . ") ,0)) as bal,
                        'N/A' as no_of_deducted"
                    ],
                    'adjustment' => (array) [
                        'table' => 'tAdjustment',
                        'columns' => 'descript, remarks, amt, (SELECT adjdate from tAdjRequest where adjid = tAdjustment.adjnumber) as date'
                    ],
                    'ot' => (array) [
                        'table' => 'tOTDetails',
                        'columns' => "ov_desc as descript, total_minutes as remarks, amount_8 + amount_excess_8 as amt, 'test' as date"
                    ],
                    'insurances' => (array) [
                        'table' => 'tInsuranceHist',
                        'columns' => "descript, '' as remarks, PremAmt as amt, 'test' as date"
                    ],

                ],
                'Semi-Monthly' => (array) [
                    'loan' => (array) [
                        'table' => 'tSMLoanHist as a',
                        'columns' => "
                        a.Descript as descript,
                        a.LoanDue as due,
                        a.LoanID as id,
                          (SELECT Terms from tLoan where tLoan.LoanID = a.LoanID) as Terms,
                        COALESCE(
                        (SELECT tLoan.IntBal from tLoan where tLoan.LoanID = a.LoanID),0) -
                        (COALESCE((SELECT SUM(tLoanHist.LoanAmt) FROM tLoanHist WHERE tLoanHist.LoanID = a.LoanID and " . $query_condition['loan']['monthly'] . ") ,0) +
                        COALESCE((SELECT SUM(tSMLoanHist.LoanDue) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = a.LoanID and " . $query_condition['loan']['semi'] . ") ,0)) as bal,

                        (COALESCE((SELECT COUNT(*) FROM tLoanHist WHERE tLoanHist.LoanID = a.LoanID and " . $query_condition['loan']['monthly'] . ") ,0) +
                        COALESCE((SELECT  COUNT(*) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = a.LoanID and " . $query_condition['loan']['semi'] . ") ,0)) as no_of_deducted"
                    ],
                    'advances' => (array) [
                        'table' => 'tSMAdvanceHist as a',
                        'columns' => "RTRIM(a.descript) as descript, a.advdue as due, a.advId,
                        COALESCE(
                        (SELECT tAdvances.advamount from tAdvances where tAdvances.AdvNumber = a.advId),0) -
                        (COALESCE((SELECT SUM(tAdvancesHist.advdue) FROM tAdvancesHist WHERE tAdvancesHist.advId = a.advId and " . $query_condition['advances']['monthly'] . ") ,0) +
                        COALESCE((SELECT SUM(tSMAdvanceHist.advpay) FROM tSMAdvanceHist WHERE tSMAdvanceHist.advId = a.advId and " . $query_condition['advances']['semi'] . ") ,0)) as bal,
                        'N/A' as no_of_deducted"

                    ],
                    'adjustment' => (array) [
                        'table' => 'tSMAdj',
                        'columns' => 'descript, remarks, amt, (SELECT adjdate from tAdjRequest where adjid = tSmAdj.adjnumber) as date'
                    ],
                    'ot' => (array) [
                        'table' => 'tOTDetails',
                        'columns' => "ov_desc as descript, total_minutes as remarks, amount_8 + amount_excess_8 as amt, 'test' as date"
                    ],
                    'insurances' => (array) [
                        'table' => 'tSMInsuranceHist',
                        'columns' => "Descript as descript, '' as remarks, PremAmt as amt, 'test' as date"
                    ],
                ]
            ];
        }

        return (array) [
            'Monthly' => (array) [
                'table' => 'tPayMaster',
                'columns' => 'levelid, drate, sus as sus_amt, bpay, ot, ut, nd, late , allowt as allowance, advances, loan, gross , net, wtax, sssprem, sssmpf as ssscontri, phealth, pagprem as pagcon, ktfequity, cfund, deduc as deduction, adjtax as adjustment, ecola, absent, ktf_investor, gptd, wttd, sl as slleft, vl as vlleft, spay as posted',
            ],
            'Semi-Monthly' => (array) [
                'table' => 'tSMPayMaster',
                'columns' => "'4' as levelid, '0' as sus_amt , drate, (drate * (dw + hol + sl + vl + bl)) as  bpay, ot, ut, nd, late, lateamt as lateamt, allow as allowance, advance as advances, totalded as loan, gross, netpay as net, tax as wtax, ssscont as sssprem, sssmpf as ssscontri,  medcont as phealth, hdmfcont as pagcon, ktfequity, cfund, totalded as deduction, adjust as adjustment, ecola = 0, absent = 0, ktf_investor, gptd, wttd, slleft, vlleft, posted",
            ]
        ];
    }

    public function processPay(&$data, &$pay_data, &$employee, &$pay_frequency, &$pay_month, &$year)
    {
        $pay_data->vl_balance = 0;
        $pay_data->sl_balance = 0;

        $end_date = is_null($employee->separatedate) ? date('Y-m-d') : $employee->separatedate;

        $year_in_service = $this->helper->getInfoBetweenDate($employee->dHired, $end_date);

        if ($year_in_service->y >= 1) {
            $pay_data->sl_balance = $pay_data->slleft;
            $pay_data->vl_balance = $pay_data->vlleft;
        }

        $additional_details = AttendanceSummary::select(
            DB::raw('(days_work + unrendered_LH + rendered_LH + official_business + work_from_home) as work_to_pay'),
            'vacation_leave',
            'emergency_leave',
            'sick_leave',
            'night_diff',
            'late',
            'undertime',
            'bereavement_leave',
            'paternity_leave',
            'maternity_leave',
            'zxBSAmt.BSAmt',
        )
            ->leftJoin('zxBSAmt', 'zxBSAmt.EmpID', '=', 'tSummOfAttendance.EmpID')
            ->where('tSummOfAttendance.empid', $employee->EmpID)
            ->where('tSummOfAttendance.pmonth', $data->pay_month)
            ->where('tSummOfAttendance.pyear', $data->pay_year)
            ->first();

        $basic_pay = $additional_details->BSAmt;

        if ($pay_frequency == 'Monthly') {
            $daily_rate = floatval(($basic_pay * 12) / 365);
        } else {
            $daily_rate = $basic_pay;
        }

        $hourly_rate = floatval($daily_rate / 8);
        $minute_rate = floatval($hourly_rate / 60);

        $pay_data->late_amt = 0;
        $pay_data->ut_amt = 0;

        if ($employee->LevelID == 3 || $employee->LevelID == 4) {
            $pay_data->late_amt = floatval($additional_details->late * $minute_rate);
            $pay_data->ut_amt = floatval($additional_details->undertime * $minute_rate);
        }

        $pay_data->dwtp =  $additional_details?->work_to_pay  ? $additional_details?->work_to_pay : 0;
        $pay_data->el = $additional_details?->emergency_leave  ? $additional_details?->emergency_leave : 0;
        $pay_data->vl = $additional_details?->vacation_leave  ? $additional_details?->vacation_leave : 0;
        $pay_data->sl = $additional_details?->sick_leave ? $additional_details?->sick_leave : 0;
        $pay_data->bl = $additional_details?->bereavement_leave ? $additional_details?->bereavement_leave : 0;
        $pay_data->pml =  ($additional_details?->paternity_leave ? $additional_details?->paternity_leave : 0) + ($additional_details?->maternity_leave ? $additional_details?->maternity_leave : 0);
        $pay_data->late_min = $additional_details?->late ? $additional_details?->late  : 0;
        $pay_data->ut_min = $additional_details?->undertime ? $additional_details?->undertime : 0;

        $data->EmpID = $employee['EmpID'];
        $data->email = $employee['Email'];
        $data->receiver_name = $employee['NickN'];
        $data->name = $employee['Wname'];
        $data->payslippin = $employee['payslippin'];
        $data->Division = $employee['Division'];
        $data->Department = $employee['Department'];
        $data->Position = $employee['Positn'];
        $data->PayFrequency = $pay_frequency;

        $this->getPayDetails($employee->EmpID, $pay_frequency, $pay_month, $year, $pay_data);
    }

    public function printPaySlip($month, $year, $empid, $UserID, $type)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $tables = $this->tableAndColumns();

        $pay_month = $month;

        $data = (object) [
            'EmpID' => $empid,
            'email' => '',
            'Division' => '',
            'Position' => '',
            'name' => '',
            'Department' => '',
            'receiver_name' => "Ma'am / Sir",
            'pay_month' => $pay_month,
            'pay_year' => $year,
            'payslippin' => '123456',
        ];

        $pay_frequency = 'Monthly';

        $employee = tEmployee::select('EmpID', 'NickN', 'Wname', 'Email', 'payslippin', 'Positn', 'Department',  'Division', 'PayFreq', 'dHired', 'separatedate', 'LevelID')
            ->where('EmpID', $empid)
            ->first();

        if (empty($employee)) {
            return response()->json(['message' => 'Employee not found!'], 400);
        }

        $pay_data = DB::connection('sqlsrv')
            ->table($tables[$pay_frequency]['table'])
            ->selectRaw($tables[$pay_frequency]['columns'])
            ->where('empid', $empid)
            ->where('pmonth', $pay_month)
            ->where('pyear', $year)
            ->first();

        if (empty($pay_data)) {

            $pay_data = DB::connection('sqlsrv')
                ->table($tables["Semi-Monthly"]['table'])
                ->selectRaw($tables["Semi-Monthly"]['columns'])
                ->where('empid', $empid)
                ->where('pmonth', $pay_month)
                ->where('pyear', $year)
                ->first();

            if (!empty($pay_data)) {
                $pay_frequency = 'Semi-Monthly';
            } else {
                return response()->json(['message' => 'No payroll data!'], 400);
            }
        }

        if ($pay_frequency == 'Monthly') {
            if ($pay_data->posted != 1) {
                return response()->json(['message' => 'Payslip is not posted yet!'], 400);
            }
        } else {
            if (trim($pay_data->posted) != 'T') {
                return response()->json(['message' => 'Payslip is not posted yet!'], 400);
            }
        }

        $this->processPay($data, $pay_data, $employee, $pay_frequency, $pay_month, $year);

        //add  hist
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'Printing of Payslip with for the month of ' . $data->pay_month . ' year ' . $data->pay_year,
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $UserID,
            'employee' => $data->EmpID,
        ]);

        $pdf = Pdf::loadView('Payslip.emp-payslip-new', ['data' => $data, 'pay_data' => $pay_data])
            ->setPaper('legal', 'portrait');

        $pdf->render();

        $pin = strtolower($data->pay_month) . $data->pay_year;

        if ($type != 'officer') {
            $pin = trim($employee->payslippin);
        }

        $pdf->get_canvas()
            ->get_cpdf()
            ->setEncryption(trim($pin));

        return $pdf->stream('myPAYSLIP_' . $data->EmpID . '_FOR_' . $data->pay_month . '_' . $data->pay_year . '.pdf');
    }

    public function printBatchPaySlip($month, $year, $division, $pay_freq, $UserID, $type)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $tables = $this->tableAndColumns();

        $pay_month = $month;

        $employee_payroll_data = array();

        $ee_query = tEmployee::select('EmpID', 'NickN', 'Wname', 'Email', 'payslippin', 'Positn', 'Department',  'Division', 'PayFreq', 'dHired', 'separatedate', 'LevelID');

        if ($type == 1) {
            if ($pay_freq == 'All') {
                $all_employees = $ee_query->where('Division', trim($division))
                    ->where('EmpID', '<', 4000)
                    ->orderBy('Wname')
                    ->get();
            } else {
                $all_employees = $ee_query->where('Division', trim($division))
                    ->where('PayFreq', $pay_freq)
                    ->where('EmpID', '<', 4000)
                    ->orderBy('Wname')
                    ->get();
            }
        } else {
            if ($pay_freq == 'All') {

                $all_employees = $ee_query->where('EmpID', '<', 4000)
                    ->orderBy('Wname')
                    ->get();
            } else {

                $all_employees = $ee_query->where('EmpID', '<', 4000)
                    ->where('PayFreq', $pay_freq)
                    ->orderBy('Wname')
                    ->get();
            }
        }


        if (count($all_employees) == 0) {
            return response()->json(['message' => 'No Active Employees on selected division.'], 400);
        }

        foreach ($all_employees as $employee) {

            $data = (object) [
                'EmpID' => $employee->EmpID,
                'email' => '',
                'Division' => '',
                'Position' => '',
                'name' => '',
                'Department' => '',
                'receiver_name' => "Ma'am / Sir",
                'pay_month' => $pay_month,
                'pay_year' => $year,
                'payslippin' => '123456',
            ];

            if (empty($employee)) {
                continue;
            }

            $pay_frequency = 'Monthly';


            $pay_data = DB::connection('sqlsrv')
                ->table($tables[$pay_frequency]['table'])
                ->selectRaw($tables[$pay_frequency]['columns'])
                ->where('empid', $employee->EmpID)
                ->where('pmonth', $pay_month)
                ->where('pyear', $year)
                ->first();

            if (empty($pay_data)) {

                $pay_data = DB::connection('sqlsrv')
                    ->table($tables["Semi-Monthly"]['table'])
                    ->selectRaw($tables["Semi-Monthly"]['columns'])
                    ->where('empid', $employee->EmpID)
                    ->where('pmonth', $pay_month)
                    ->where('pyear', $year)
                    ->first();

                if (!empty($pay_data)) {
                    $pay_frequency = 'Semi-Monthly';
                } else {

                    continue;
                }
            }

            $this->processPay($data, $pay_data, $employee, $pay_frequency, $pay_month, $year);
            array_push($employee_payroll_data, ['data' =>  $data, 'pay_data' => $pay_data]);
        }

        //add  hist
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'Printing of Payslip for ' . $division . ' | month of ' . $month . ' year ' . $year . ' for ' . $division,
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $UserID,
        ]);

        $pdf = Pdf::loadView('Payslip.emp-payslip-batch', ['header' => (object) ['division' => $division, 'month' => $month, 'year' => $year], 'payroll_data' => $employee_payroll_data])
            ->setPaper('legal', 'portrait');

        $pdf->render();

        $pdf->get_canvas()
            ->get_cpdf()
            ->setEncryption(strtolower($month) . $year);

        return $pdf->stream('batchPAYSLIP_' . $division . '_' . $pay_freq . '_FOR_' . $month . '_' . $year . '.pdf');
    }


    public function getPayDetails($empid, $pay_freq, $month, $year, &$pay_data)
    {
        $pay_data->loans = $this->getTable('loan', $pay_freq, $empid, $month, $year);
        $pay_data->insurances = $this->getTable('insurances', $pay_freq, $empid, $month, $year);
        $pay_data->advances_list = $this->getTable('advances', $pay_freq, $empid, $month, $year);
        $pay_data->adjustments = $this->getTable('adjustment', $pay_freq, $empid, $month, $year);
        $ot_nd_details =  $this->getOvertimeAndNightDifferential($pay_data, $pay_freq,  $empid, $month, $year);

        $pay_data->night_differential = $ot_nd_details['total_nd'];
        $pay_data->ot_nd_details = $ot_nd_details['otnd_details'];

        $pay_data->ktf_loan = $this->getAllLoans($empid, $month, $year, $pay_freq, [2]);
        $pay_data->pag_ibig_loan = $this->getAllLoans($empid, $month, $year, $pay_freq, [5]);
        $pay_data->sss_loan = $this->getAllLoans($empid, $month, $year, $pay_freq, [1]);
    }

    public function getOvertimeAndNightDifferential($pay_data, $pay_freq, $empid, $month, $year)
    {
        $final_array = array();
        $total_nd = 0;

        $old_sal = 0;

        //add empid conditions (if empid is in diffsal array then change bsamt amount)
        if (in_array($empid, $this->diff_sal) && $month == 'November' && $year == 2025) {
            $old_salary = DB::connection('sqlsrv')
                ->table('zxBSAmt_old')
                ->select('BSAmt')
                ->where('EmpID', $empid)
                ->orderBy('SalID', 'desc')
                ->first();

            if (!empty($old_salary)) {
                $old_sal = floatval($old_salary->BSAmt);
            }
        }

        $daily_rate = $pay_data->drate;

        if ($old_sal > 0) {
            if ($pay_freq == 'Monthly') {
                $daily_rate = floatval((($old_sal * 12) / 365));
            } else {
                $daily_rate = floatval($old_sal);
            }
        }

        $hourly_rate = floatval($daily_rate / 8);
        $minute_rate = floatval($hourly_rate / 60);

        $details = DTRFinal::select(
            DB::raw('SUM(uniqueid) as id'),
            'nd',
            'ot',
            'otcode',
            'trdate'
        )
            ->where('empid', '=', $empid)
            ->where('pmonth', '=', $month)
            ->where('pyear', '=', $year)
            ->groupBy(
                'nd',
                'ot',
                'otcode',
                'trdate'
            )
            ->orderBy('trdate', 'asc')
            ->get();

        if ($pay_data->levelid == 3 || $pay_data->levelid == 4) {
            foreach ($details as $dtr_details) {

                if ($dtr_details->ot > 0 && $pay_data->ot > 0) {
                    $ot_code = $dtr_details->otcode;
                    $under_8 = 0;
                    $excess_8 = 0;

                    //get excess and under
                    if ($ot_code == 1) {
                        $under_8 += $dtr_details->ot;
                        $excess_8 += 0;
                    } else {
                        if ((float) $dtr_details->ot > 480) {
                            $under_8 += 480;
                            $excess_8 += (float) $dtr_details->ot - 480;
                        } else {
                            $under_8 += (float) $dtr_details->ot;
                        }
                    }

                    $rate = OVType::select('OvRate', 'PlusXS', 'OvDesc')
                        ->where('OvID', '=', $ot_code)
                        ->first();

                    $overtime_rate = ((int) $pay_data->levelid === 3) ? 1 : ($rate->OvRate / 100);
                    $overtime_excess_rate = ((int) $pay_data->levelid === 3) ? 1 : ($rate->PlusXS / 100);
                    $overtime_minute_8 = $under_8;
                    $overtime_minute_excess_8 = $excess_8;

                    //if ot code is 1 then compute differently
                    if ((int) $ot_code == 1) {
                        $overtime_amount_excess_8 = (($minute_rate * $overtime_minute_excess_8) * $overtime_rate);
                    } else {
                        $overtime_amount_excess_8 = ((($minute_rate * $overtime_minute_excess_8) * $overtime_rate) * $overtime_excess_rate);
                    }

                    //remove 2 and 6
                    if ($pay_freq == 'Semi-Monthly' && ((int) $ot_code == 3 || (int) $ot_code == 7)) {
                        $overtime_rate -= 1;
                    }

                    //if ot is excess
                    $overtime_amount_8 = ($minute_rate * $overtime_minute_8) * $overtime_rate;

                    //add

                    $total_overtime = floatval($overtime_amount_8 + $overtime_amount_excess_8);

                    array_push($final_array, (array) ['type' => 'ot', 'amt' => $total_overtime, 'remarks' => $dtr_details->ot, 'descript' => $rate->OvDesc, 'date' => $dtr_details->trdate]);
                }

                if ($dtr_details->nd > 0) {
                    $night_differential = (floatval($dtr_details->nd) * $minute_rate) * 0.1;
                    $total_nd += $night_differential;

                    array_push($final_array, (array) ['type' => 'nd', 'amt' => $night_differential, 'remarks' => $dtr_details->nd, 'descript' => 'Night Differential', 'date' => $dtr_details->trdate]);
                }
            }
        }

        return (array) ['total_nd' => $total_nd, 'otnd_details' => $final_array];
    }

    public function getAllLoans($empid, $month, $year, $pay_freq, array $loan_id)
    {
        $table_cols = (array) [
            'Monthly' => ['table' => 'tLoanHist', 'col' => 'LoanAmt'],
            'Semi-Monthly' => ['table' => 'tsmLoanHist', 'col' => 'LoanPay'],
        ];

        $data = DB::connection('sqlsrv')
            ->table($table_cols[$pay_freq]['table'] . ' as a')
            ->select(DB::raw('coalesce(SUM(a.' . $table_cols[$pay_freq]['col'] . '),0) as pay'))
            ->whereIn('a.LTypeID', $loan_id)
            ->where('pmonth', $month)
            ->where('pyear', $year)
            ->where('empid', $empid)
            ->where('from_payroll', '=', 1)
            ->first();

        return $data->pay;
    }

    public function getTable($type, $pay_freq, $empid, $month, $year)
    {
        $tables = $this->tableAndColumns('Others', $month, $year);

        $data = DB::connection('sqlsrv')
            ->table($tables[$pay_freq][$type]['table'])
            ->selectRaw($tables[$pay_freq][$type]['columns'])
            ->where('empid', $empid)
            ->where('pmonth', $month)
            ->where('pyear', $year);

        if ($type == 'loan' || $type == 'advances') {
            $data->where('from_payroll', '=', 1);
        }

        $details = $data->get();

        return $details;
    }

    public function sendEmail($month, $year)
    {
        set_time_limit(0);
        $pay_month = DateTime::createFromFormat('!m', $month)->format('F');

        $data = (object) [
            'EmpID' => '',
            'email' => '',
            'Division' => '',
            'Position' => '',
            'name' => '',
            'Department' => '',
            'receiver_name' => "Ma'am / Sir",
            'pay_month' => $pay_month,
            'pay_year' => $year,
            'payslippin' => '123456'
        ];

        $employees = tEmployee::select('EmpID', 'NickN', 'Wname', 'Email', 'payslippin', 'Positn', 'Department',  'Division', 'PayFreq', 'dHired', 'separatedate')
            ->where('eRem', 'Active')
            ->where('email_payslip', 1)
            ->get();

        foreach ($employees as $value) {

            $data->EmpID = $value['EmpID'];
            $data->email = $value['Email'];
            $data->receiver_name = $value['NickN'];
            $data->name = $value['Wname'];
            $data->payslippin = $value['payslippin'];
            $data->Division = $value['Division'];
            $data->Department = $value['Department'];
            $data->Position = $value['Positn'];

            $this->emailPayslip($data);
        }
    }

    public function emailPayslip(object $ee)
    {
        $receiverName = strtolower($ee->receiver_name);

        $tables = $this->tableAndColumns();

        $data = (object) [
            'EmpID' => $ee->EmpID,
            'email' => '',
            'Division' => '',
            'Position' => '',
            'name' => '',
            'Department' => '',
            'receiver_name' => "Ma'am / Sir",
            'pay_month' => $ee->pay_month,
            'pay_year' => $ee->pay_year,
            'payslippin' => '123456',
        ];

        $employee = tEmployee::select('EmpID', 'NickN', 'Wname', 'Email', 'payslippin', 'Positn', 'Department',  'Division', 'PayFreq', 'dHired', 'separatedate', 'LevelID')
            ->where('eRem', 'Active')
            ->where('EmpID', $data->EmpID)
            ->first();

        if (empty($employee)) {
            return;
        }

        $pay_frequency = 'Monthly';

        $pay_data = DB::connection('sqlsrv')
            ->table($tables[$pay_frequency]['table'])
            ->selectRaw($tables[$pay_frequency]['columns'])
            ->where('empid', $data->EmpID)
            ->where('pmonth', $data->pay_month)
            ->where('pyear', $data->pay_year)
            ->first();

        if (empty($pay_data)) {

            $pay_data = DB::connection('sqlsrv')
                ->table($tables["Semi-Monthly"]['table'])
                ->selectRaw($tables["Semi-Monthly"]['columns'])
                ->where('empid', $data->EmpID)
                ->where('pmonth', $data->pay_month)
                ->where('pyear', $data->pay_year)
                ->first();

            if (!empty($pay_data)) {
                $pay_frequency = 'Semi-Monthly';
            } else {
                return;
            }
        }

        $this->processPay($data, $pay_data, $employee, $pay_frequency, $data->pay_month, $data->pay_year);

        $pdf = Pdf::loadView('Payslip.emp-payslip-new', ['data' => $data, 'pay_data' => $pay_data])
            ->setPaper('legal', 'portrait');

        $pdf->render();

        $email = new PayslipMessage();

        $email->to = $data->email;

        $email->salutation = "Good day " . ucfirst(strtolower($receiverName)) . ",";
        $email->subject = 'Your Payslip for ' . $data->pay_month . ' / ' . $data->pay_year;
        $email->first_paragraph = "I hope this email finds you well. Please find attached your payslip for the month of " . ucfirst(strtolower($data->pay_month)) . ", year " . $data->pay_year . ". This document contains details of your earnings, deductions, and net salary for the specified period. Please use your payslip pin as of " . date('F d, Y') . " to open this document.";
        $email->second_paragraph = "Should you have any questions or require further clarification regarding any of the details, please do not hesitate to contact the HR department.";
        $email->third_paragraph = "You can reach us by calling our HR department phones: Globe: 0917-542-7102 or Smart: 0908-886-4507.";
        $email->fourth_paragraph = "We value your dedication and hard work and look forward to your continued contributions to the success of our company.";
        $email->regards = "Eternal Gardens Group";

        $mailable = new MailPayslip($email);

        $pdf->get_canvas()
            ->get_cpdf()
            ->setEncryption(trim($employee->payslippin));

        $mailable->attachData($pdf->output(), 'myPAYSLIP_' . $data->EmpID . '_FOR_' . $data->pay_month . '_' . $data->pay_year . '.pdf');

        if (!is_null($data?->email) && substr(trim($data?->email), 0, 3) != 'xxx' && str_contains($data?->email, '@')) {
            Mail::to($email->to)->send($mailable);
        }
    }

    // multiple per emp
    public function printBatchPaySlipPerEmp($EmpID, $months, $year, $UserID)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $tables = $this->tableAndColumns();

        $pay_month = explode(',', $months);

        $employee_payroll_data = array();

        $employee = tEmployee::select('EmpID', 'NickN', 'Wname', 'Email', 'payslippin', 'Positn', 'Department',  'Division', 'PayFreq', 'dHired', 'separatedate', 'LevelID')
            ->where('EmpID', $EmpID)
            ->first();

        if (empty($employee)) {
            return response()->json(['message' => 'Employee doesn`t exist.'], 400);
        }

        $pay_frequency = $employee->PayFreq;

        $payroll_data = DB::connection('sqlsrv')
            ->table($tables[$pay_frequency]['table'])
            ->selectRaw($tables[$pay_frequency]['columns'] . ", CASE WHEN pmonth = 'January' THEN 1 WHEN pmonth = 'February' THEN 2 WHEN pmonth = 'March' THEN 3 WHEN pmonth = 'April' THEN 4 WHEN pmonth = 'May' THEN 5 WHEN pmonth = 'June' THEN 6 WHEN pmonth = 'July' THEN 7 WHEN pmonth = 'August' THEN 8 WHEN pmonth = 'September' THEN 9 WHEN pmonth = 'October' THEN 10 WHEN pmonth = 'November' THEN 11 WHEN pmonth = 'December' THEN 12 ELSE NULL END as month_order, pmonth")
            ->where('empid', $employee->EmpID)
            ->whereIn('pmonth', $pay_month)
            ->where('pyear', $year)
            ->orderBy('month_order', 'asc')
            ->get();

        if (count($payroll_data) == 0) {
            return response()->json(['message' => 'No payroll data found for the employee.'], 400);
        }

        foreach ($payroll_data as $pay_data) {

            $data = (object) [
                'EmpID' => $employee->EmpID,
                'email' => '',
                'Division' => '',
                'Position' => '',
                'name' => '',
                'Department' => '',
                'receiver_name' => "Ma'am / Sir",
                'pay_month' => $pay_data->pmonth,
                'pay_year' => $year,
                'payslippin' => '123456',
            ];

            $this->processPay($data, $pay_data, $employee, $pay_frequency, $pay_data->pmonth, $year);
            array_push($employee_payroll_data, ['data' =>  $data, 'pay_data' => $pay_data]);
        }

        //add  hist
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'Printing of Payslip for ' . $employee->NickN . ' | months of ' . $months . ' year ' . $year,
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $UserID,
        ]);

        $pdf = Pdf::loadView('Payslip.emp-payslip-batch', ['header' => (object) ['division' => $data->Division, 'month' => $months, 'year' => $year], 'payroll_data' => $employee_payroll_data])
            ->setPaper('legal', 'portrait');

        $pdf->render();

        $email = new PayslipMessage();

        $email->to = $data->email;

        $email->salutation = "Good day " . ucfirst(strtolower($employee->NickN)) . ",";
        $email->subject = 'Your Payslip for ' . $data->pay_month . ' / ' . $data->pay_year;
        $email->first_paragraph = "I hope this email finds you well. Please find attached your payslip for the month of " . ucfirst(strtolower($data->pay_month)) . ", year " . $data->pay_year . ". This document contains details of your earnings, deductions, and net salary for the specified period. Please use your payslip pin as of " . date('F d, Y') . " to open this document.";
        $email->second_paragraph = "Should you have any questions or require further clarification regarding any of the details, please do not hesitate to contact the HR department.";
        $email->third_paragraph = "You can reach us by calling our HR department phones: Globe: 0917-542-7102 or Smart: 0908-886-4507.";
        $email->fourth_paragraph = "We value your dedication and hard work and look forward to your continued contributions to the success of our company.";
        $email->regards = "Eternal Gardens Group";

        $mailable = new MailPayslip($email);

        $pdf->get_canvas()
            ->get_cpdf()
            ->setEncryption(trim($data->payslippin));

        $mailable->attachData($pdf->output(), 'myPAYSLIPS_' . $employee->NickN . '_FOR_' . $months . '_' . $data->pay_year . '.pdf');

        if (!is_null($data?->email) && substr(trim($data?->email), 0, 3) != 'xxx' && str_contains($data?->email, '@')) {
            Mail::to($email->to)->send($mailable);
        }
    }

    // bonus
    public function printBonusPayslipEmp($month, $year, $empid, $UserID, $type, $category = 1)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $pay_month = $month;

        $data = (object) [
            'EmpID' => $empid,
            'email' => '',
            'Division' => '',
            'Position' => '',
            'name' => '',
            'Department' => '',
            'receiver_name' => "Ma'am / Sir",
            'pay_month' => $pay_month,
            'pay_year' => $year,
            'payslippin' => '123456',
            'PayFrequency' => '',
        ];

        $employee = tEmployee::select('EmpID', 'NickN', 'Wname', 'Email', 'payslippin', 'Positn', 'Department',  'Division', 'PayFreq', 'dHired', 'separatedate', 'LevelID')
            ->where('EmpID', $empid)
            ->first();

        if (empty($employee)) {
            return response()->json(['message' => 'Employee not found!'], 400);
        }

        $cat = $category == 1 ? "BONUS" : "13TH MONTH PAY";

        $pay_data = Bonus::where('empid', $empid)
            ->where('pmonth', $pay_month)
            ->where('pyear', $year)
            ->where('category', $cat)
            ->first();

        if (empty($pay_data)) {
            return response()->json(['message' => 'No payroll data yet!'], 400);
        }

        if ($pay_data->spay != 1) {
            return response()->json(['message' => 'Payslip is not posted yet!'], 400);
        }

        $data->email = $employee->Email;
        $data->receiver_name = $employee->NickN;
        $data->name = $employee->Wname;
        $data->Division = $employee->Division;
        $data->Department = $employee->Department;
        $data->Position = $employee->Positn;
        $data->PayFrequency = $employee->PayFreq;

        //add  hist
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'Printing of Payslip for ' . $data->name . ' | month of ' . $month . ' year ' . $year . ' for ' . $data->Division,
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $UserID,
        ]);

        $file_name = $category == 1 ? "emp-payslip-new-bonus" : "emp-payslip-new-13th";

        $pdf = Pdf::loadView('Payslip.' . $file_name, ['data' => $data, 'pay_data' => $pay_data])
            ->setPaper('legal', 'portrait');

        $pdf->render();

        $pin = strtolower($data->pay_month) . $data->pay_year;

        if ($type != 'officer') {
            $pin = trim($employee->payslippin);
        }

        $pdf->get_canvas()
            ->get_cpdf()
            ->setEncryption(trim($pin));

        return $pdf->stream('myPAYSLIP_BONUS_' . $data->EmpID . '_FOR_' . $data->pay_month . '_' . $data->pay_year . '.pdf');
    }

    public function printBatchBonusPayslipEmp($month, $year, $division, $pay_freq, $UserID, $type, $category = 1)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $pay_month = $month;

        $employee_payroll_data = array();

        $cat = $category == 1 ? "BONUS" : "13TH MONTH PAY";

        $check_if_posted = Bonus::where('pmonth', $pay_month)
            ->where('pyear', $year)
            ->where('category', $cat)
            ->first();

        if (empty($check_if_posted)) {
            return response()->json(['message' => 'No payroll data yet!'], 400);
        }

        if ($check_if_posted->spay != 1) {
            return response()->json(['message' => 'Payslip is not posted yet!'], 400);
        }

        $ee_query = tEmployee::select('EmpID', 'NickN', 'Wname', 'Email', 'payslippin', 'Positn', 'Department',  'Division', 'PayFreq', 'dHired', 'separatedate', 'LevelID');

        if ($type == 1) {
            if ($pay_freq == 'All') {
                $all_employees = $ee_query->where('Division', trim($division))
                    ->where('EmpID', '<', 4000)
                    ->orderBy('Wname')
                    ->get();
            } else {
                $all_employees = $ee_query->where('Division', trim($division))
                    ->where('PayFreq', $pay_freq)
                    ->where('EmpID', '<', 4000)
                    ->orderBy('Wname')
                    ->get();
            }
        } else {
            if ($pay_freq == 'All') {
                $all_employees = $ee_query->where('EmpID', '<', 4000)
                    ->orderBy('Wname')
                    ->get();
            } else {

                $all_employees = $ee_query->where('EmpID', '<', 4000)
                    ->where('PayFreq', $pay_freq)
                    ->orderBy('Wname')
                    ->get();
            }
        }


        if (count($all_employees) == 0) {
            return response()->json(['message' => 'No Active Employees on selected division.'], 400);
        }

        foreach ($all_employees as $employee) {

            $data = (object) [
                'EmpID' => $employee->EmpID,
                'email' => '',
                'Division' => '',
                'Position' => '',
                'name' => '',
                'Department' => '',
                'receiver_name' => "Ma'am / Sir",
                'pay_month' => $pay_month,
                'pay_year' => $year,
                'payslippin' => '123456',
            ];

            if (empty($employee)) {
                continue;
            }

            $pay_data = Bonus::where('empid', $employee->EmpID)
                ->where('pmonth', $pay_month)
                ->where('pyear', $year)
                ->where('category', $cat)
                ->first();

            if (empty($pay_data)) {
                continue;
            }

            if ($pay_data->spay != 1) {
                continue;
            }

            $data->email = $employee->Email;
            $data->receiver_name = $employee->NickN;
            $data->name = $employee->Wname;
            $data->Division = $employee->Division;
            $data->Department = $employee->Department;
            $data->Position = $employee->Positn;

            array_push($employee_payroll_data, ['data' =>  $data, 'pay_data' => $pay_data]);
        }

        //add  hist
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'Printing of Payslip for ' . $division . ' | month of ' . $month . ' year ' . $year . ' for ' . $division,
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $UserID,
        ]);

        $file_name = $category == 1 ? "emp-payslip-new-bonus-batch" : "emp-payslip-batch-13th";

        $pdf = Pdf::loadView('Payslip.' . $file_name, ['header' => (object) ['division' => $division, 'month' => $month, 'year' => $year], 'payroll_data' => $employee_payroll_data])
            ->setPaper('legal', 'portrait');

        $pdf->render();

        $pdf->get_canvas()
            ->get_cpdf()
            ->setEncryption(strtolower($month) . $year);

        return $pdf->stream('batchPAYSLIP_BONUS_' . $division . '_' . $pay_freq . '_FOR_' . $month . '_' . $year . '.pdf');
    }
}
