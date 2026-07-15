<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Helper\Utilities;
use App\Models\HistoryTracker;
use App\Models\PayrollExtraction\NotInPayroll;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\SMPayMaster;
use App\Models\PayrollExtraction\tEmployee;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class NotInPayrollCtrl extends Controller
{
    protected $rules = [
        'empid' => ['required'],
        'pmonth' => ['required'],
        'pyear' => ['required'],
        'gross' => ['required', 'numeric', 'between:1,99999'],
        'netpay' => ['required', 'numeric', 'between:1,99999'],
    ];

    protected $messages = [
        'empid.required' => 'Please indicate employee!',
        'pmonth.required' => 'Please indicate month!',
        'pyear.required' => 'Please indicate year!',
        'gross.required' => 'Please indicate Gross!',
        'netpay.required' => 'Please indicate Net Pay!',
        'gross.between' => 'Please indicate gross pay!',
        'netpay.between' => 'Please indicate net pay!',
    ];


    public function index($pay_month, $pay_year)
    {
        $pay_month_name = DateTime::createFromFormat('!m', $pay_month)->format('F');

        $data = NotInPayroll::select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), 'tEmployee.Positn', 'tNotInPayMast.*')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tNotInPayMast.empid')
            ->where('pmonth', $pay_month_name)
            ->where('pyear', $pay_year)
            ->orderBy('empid')
            ->get();

        return response()->json($data);
    }

    public function savePayroll(Request $request)
    {
        $helper = new Utilities();

        //time limit for maximum execution time set to none
        set_time_limit(0);
        //set default timezone


        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $pay_month_name = DateTime::createFromFormat('!m', $request->pmonth)->format('F');
        $date_periods = $helper->dateRangeHandler($request->pyear, $request->pmonth);
        $pay_year = $request->pyear;

        //save history of action with date and time and program name (add empid in future)
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'INDIVIDUAL PAYROLL for ' . $request->EmpID,
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $request->UserID,
        ]);

        //  check if payroll is already posted
        $is_posted = $this->checkDataIfExisting($pay_month_name, $pay_year, $date_periods);

        if (!empty($is_posted)) {
            return  response()->json(['message' => 'Payroll for this period already posted!', 'data' => $is_posted], 200);
        }

        $is_profiled = $this->checkifExistingInNotInPayMaster($request->empid, $pay_month_name, $pay_year);

        if (!empty($is_profiled)) {
            return  response()->json(['message' => 'Data already exists, please check and try again.'], 400);
        }

        //now start the process
        $ee_data = tEmployee::select(
            'tEmployee.EmpID',
            'tEmployee.Wname',
            'tEmployee.Division',
            'tEmployee.PayCo',
            'tEmployee.PayFreq',
        )
            ->where('tEmployee.eRem', '=', 'Active')
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '=', $request->empid)
            ->orderBy('tEmployee.Wname', 'desc')
            ->first();

        if (!empty($ee_data)) {

            $is_in_payroll = $this->checkDataIfInPayroll($pay_month_name, $pay_year, $ee_data->empid, $ee_data->PayFreq);

            if (!empty($is_in_payroll)) {
                return  response()->json(['message' => 'This employee is in payroll, please double check and try again.'], 400);
            }

            $employee_id = $ee_data->EmpID;
            $paying_company = trim($ee_data->PayCo);
            $employee_name = trim($ee_data->Wname);
            $division = trim($ee_data->Division);
            $request['pmonth'] = $pay_month_name;

            NotInPayroll::updateOrCreate(
                [
                    'nId' => $request?->nId
                ],
                [
                    'empid' => $employee_id,
                    'wname' => $employee_name,
                    'payco' => $paying_company,
                    'division' => $division,
                ] + $request->all()
            );

            return response()->json(['message' => 'Data has been saved!']);
        }

        return response()->json(['message' => 'Employee not found.'], 400);
    }

    public function checkDataIfInPayroll($pay_month_name, $pay_year, $EmpID, $pay_freq)
    {
        $table = (array)
        [
            'Monthly' => 'tPayMaster',
            'Semi-Monthly' => 'tSMPayMaster'
        ];

        $data = DB::connection('sqlsrv')
            ->table($table[$pay_freq])
            ->select('empid')
            ->where('empid', '=', $EmpID)
            ->where('pmonth', '=', $pay_month_name)
            ->where('pyear', '=', $pay_year)
            ->first();

        return $data;
    }

    //check tables if payroll is already posted.
    public function checkDataIfExisting($pay_month_name, $pay_year, object $date_periods)
    {
        //check if payroll is already posted
        $processed_payroll_data = PayMaster::where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->where('spay', '=', 1)
            ->get();

        $process_payroll_data_semi = SMPayMaster::select('tEmployee.wname', 'tSMPayMaster.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tSMPaymaster.empid')
            ->where('startperiod', '=', $date_periods->start_period)
            ->where('endperiod', '=', $date_periods->end_period)
            ->where('Posted', '=', 'T')
            ->get();

        if (count($processed_payroll_data) > 0 && count($process_payroll_data_semi) > 0) {
            //there are already posted payroll data
            $final_data = (array) ['monthlies' => $processed_payroll_data, 'semi-monthlies' => $process_payroll_data_semi];

            return  $final_data;
        }
    }

    public function checkifExistingInNotInPayMaster($EmpID, $pay_month_name, $pay_year)
    {
        $not_in_payroll = NotInPayroll::select('empid')
            ->where([
                'empid' => $EmpID,
                'pmonth' => $pay_month_name,
                'pyear' => $pay_year,
            ])
            ->first();

        return $not_in_payroll;
    }
}
