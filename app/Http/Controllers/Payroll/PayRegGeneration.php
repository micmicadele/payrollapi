<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Helper\Utilities;
use App\Models\HistoryTracker;
use App\Models\Libraries\DVPayco;
use App\Models\Others\OngoingProcess;
use App\Models\PayrollExtraction\InsuranceHistory;
use App\Models\PayrollExtraction\SMtLoanHist;
use App\Models\PayrollExtraction\tLoanHist;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PayRegGeneration extends Controller
{
    public function tableAndColumns($type = null)
    {
        if ($type == 'others') {
            return (array) [
                'Monthly' => (array) [
                    'loan' => (array) [
                        'table' => 'tLoanHist',
                        'columns' => "SUM(COALESCE(LoanAmt,0)) as amt",
                        'group_col' => 'LTypeID',
                    ],

                    'insurance' => (array) [
                        'table' => 'tInsuranceHist',
                        'columns' => "SUM(COALESCE(PremAmt,0)) as amt",
                        'group_col' => 'InsID',
                    ],

                ],
                'Semi-Monthly' => (array) [
                    'loan' => (array) [
                        'table' => 'tSMLoanHist',
                        'columns' => "SUM(COALESCE(LoanPay,0)) as amt",
                        'group_col' => 'LTypeID',
                    ],

                    'insurance' => (array) [
                        'table' => 'tSMInsuranceHist',
                        'columns' => "SUM(COALESCE(PremAmt,0)) as amt",
                        'group_col' => 'InsType',
                    ],

                ],
            ];
        }

        return (array) [
            'Monthly' => (array) [
                'table' => 'tPayMaster',
                'columns' => "tEmployee.EmpID, CONCAT(RTRIM(tEmployee.Lname), ', ', RTRIM(tEmployee.Fname)) as Wname, tPayMaster.drate, RTRIM(tPayMaster.account_code) as account_code, tPayMaster.sus as sus_amt, tPayMaster.bpay, tPayMaster.ot, tPayMaster.ut, tPayMaster.nd, tPayMaster.late , tPayMaster.allowt as allowance, tPayMaster.advances, tPayMaster.loan, tPayMaster.gross , tPayMaster.net, tPayMaster.wtax, tPayMaster.sssprem, tPayMaster.sssmpf as ssscontri, COALESCE(tPayMaster.pagibig_contri,0) as pagcon, COALESCE(tPayMaster.pagibig_mp2,0) as pagconmp2, tPayMaster.phealth, tPayMaster.ktfequity, tPayMaster.cfund, tPayMaster.deduc as deduction, tPayMaster.adjtax as adjustment, tPayMaster.ecola, tPayMaster.absent, tPayMaster.ktf_investor, '0' as loan_sss, '0' as loan_ktf, '0' as loan_egmpc, '0' as loan_pagibig, '0' as loan_figlic, '0' as loan_csbi, '0' as loan_other, '0' as insurance_flife_group, '0' as insurance_flife_personal, '0' as insurance_fcare, '0' as insurance_epi",
            ],
            'Semi-Monthly' => (array) [
                'table' => 'tSMPayMaster',
                'columns' => "tEmployee.EmpID, CONCAT(RTRIM(tEmployee.Lname), ', ', RTRIM(tEmployee.Fname)) as Wname, '0' as sus_amt , RTRIM(tSMPayMaster.account_code) as account_code, tSMPayMaster.drate, tSMPayMaster.dw, tSMPayMaster.hol, (tSMPayMaster.sl + tSMPayMaster.vl + tSMPayMaster.bl) as leave , (tSMPayMaster.drate * (tSMPayMaster.dw + tSMPayMaster.hol + tSMPayMaster.sl + tSMPayMaster.vl + tSMPayMaster.bl)) as  bpay, tSMPayMaster.ot, tSMPayMaster.ut, tSMPayMaster.nd, tSMPayMaster.late, tSMPayMaster.lateamt as lateamt, tSMPayMaster.allow as allowance, tSMPayMaster.advance as advances, tSMPayMaster.totalded as loan, tSMPayMaster.gross, tSMPayMaster.netpay as net, tSMPayMaster.tax as wtax, tSMPayMaster.ssscont as sssprem, tSMPayMaster.sssmpf as ssscontri,  tSMPayMaster.medcont as phealth, tSMPayMaster.hdmfcont as pagcon, COALESCE(tSMPayMaster.pagibig_contri,0) as pagcon, COALESCE(tSMPayMaster.pagibig_mp2,0) as pagconmp2, tSMPayMaster.ktfequity, tSMPayMaster.cfund, tSMPayMaster.totalded as deduction, tSMPayMaster.adjust as adjustment, ecola = 0, absent = 0, tSMPayMaster.ktf_investor, '0' as loan_sss, '0' as loan_ktf, '0' as loan_egmpc, '0' as loan_pagibig, '0' as loan_figlic, '0' as loan_csbi, '0' as loan_other, '0' as insurance_flife_group, '0' as insurance_flife_personal, '0' as insurance_fcare, '0' as insurance_epi",
            ]
        ];
    }

    private function getMainDVGroupings()
    {
        $DV_GROUPS = DVPayco::select('lbDVPayCo.brcode', 'lbBranch.BrLoc')
            ->join('lbBranch', 'lbBranch.brcode', '=', 'lbDVPayCo.BrCode')
            ->distinct()
            ->orderBy('lbDVPayCo.brcode')
            ->get();

        return $DV_GROUPS;
    }

    private function getDVGroupings($brcode)
    {
        $DV_GROUPS = DVPayco::select('lbDVPayCo.division', 'lbDVPayCo.payco', 'lbDVPayCo.lvl1', 'lbDVPayCo.lvl2')
            ->where('lbDVPayCo.BrCode', '=', $brcode)
            ->orderBy('lbDVPayCo.brcode')
            ->orderBy('lbDVPayCo.payco')
            ->orderBy('lbDVPayCo.division')
            ->get();

        return $DV_GROUPS;
    }

    public function generatePayreg(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2G');

        $validator = Validator::make($request->all(), [
            'pay_year' => 'required',
            'pay_month' => 'required',
            'pay_freq' => 'required',
            'UserID' => 'required'
        ], [
            'pay_year.required' => 'Please indicate pay year.',
            'pay_month.required' => 'Please indicate pay month.',
            'pay_freq.required' => 'Please indicate pay frequency.',
            'UserID.required' => 'You are not authenticated!',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $pay_year = $request->pay_year;
        $pay_month = $request->pay_month;
        $pay_freq = $request->pay_freq;
        $UserID = $request->UserID;

        $helper = new Utilities();

        $date_periods = $helper->dateRangeHandler($pay_year, $pay_month);

        $check_if_ongoing = OngoingProcess::whereIn('process', ['PAYROLL POSTING', 'DTR FINALIZATION', 'PAYROLL EXTRACTION'])
            ->first();

        if (!empty($check_if_ongoing)) {
            return response()->json(['message' => 'Action is cancelled, ongoing ' . $check_if_ongoing->process], 400);
        }

        OngoingProcess::create([
            'process' => 'PAYREG GENERATION',
            'userID' => $UserID,
        ]);

        HistoryTracker::create([
            'program_name' => 'PayWise',
            'action_type' => 'GENERATION OF PAYREG for date periods ' . $date_periods->start_period . ' - ' . $date_periods->end_period,
            'dateandtime' => date('Y-m-d h:i:s'),
            'UserID' => $UserID,
        ]);

        try {
            $params = (object) [
                'start_period' => $date_periods->start_period,
                'end_period' => $date_periods->end_period,
                'pay_month' => DateTime::createFromFormat('!m', $pay_month)->format('F'),
                'pay_year' => $pay_year,
                'pay_freq' => trim($pay_freq),
            ];

            $data = [];

            $this->fetchDataPerDVPayco($params, $data);

            OngoingProcess::where('process', '=', 'PAYREG GENERATION')
                ->delete();

            $file_name = 'Reports.PayReg.print_payroll_register_' . strtolower($params->pay_freq) . ($request->type == 'complete' ? '_complete' : '');

            $pdf = Pdf::loadView($file_name, ['head' => $params, 'data' => $data])->setPaper('legal', 'landscape');
            return $pdf->stream('PAYREG_' . strtoupper(strtolower($pay_freq)) . '_' . $date_periods->start_period . '_' . $date_periods->end_period . ".pdf");
        } catch (QueryException $e) {
            OngoingProcess::where('process', '=', 'PAYREG GENERATION')
                ->delete();
            return response()->json($e, 400);
        }
    }

    private function fetchDataPerDVPayco($params, &$data)
    {
        $tables = $this->tableAndColumns();
        $master_table = $tables[$params->pay_freq]['table'];

        $main_account_group = $this->getMainDVGroupings();

        foreach ($main_account_group as $main_group) {
            $main_br_code = $main_group?->brcode;
            $main_division = trim(strtoupper($main_group?->BrLoc));
            $account_groups = $this->getDVGroupings($main_br_code);

            // Loop LB DV Groupings
            foreach ($account_groups as $lbdv_group) {
                $division = trim(strtoupper($lbdv_group->division));
                $paying_company = trim(strtoupper($lbdv_group->payco));
                $level_1 = intval($lbdv_group->lvl1);
                $level_2 = intval($lbdv_group->lvl2);

                // get employees on dv payco
                $master_details = DB::connection('sqlsrv')
                    ->table($master_table)
                    ->selectRaw($tables[$params->pay_freq]['columns'])
                    ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', $master_table . '.empid')
                    ->where($master_table . '.payco', $paying_company)
                    ->where($master_table . '.division', $division)
                    ->where($master_table . '.pmonth', $params->pay_month)
                    ->where($master_table . '.pyear', $params->pay_year)
                    ->whereBetween(($params->pay_freq == 'Monthly' ? $master_table : 'tEmployee') . '.levelid', [$level_1, $level_2])
                    ->orderBy($master_table . '.payco', 'asc')
                    ->orderBy($master_table . '.division', 'asc')
                    ->orderBy('tEmployee.Wname', 'asc')
                    ->get();

                //skip if no data
                if (count($master_details) == 0) {
                    continue;
                }

                // Loop Employees to Add Detailed Deductions
                foreach ($master_details as &$employee) {
                    $this->getLoansAndInsurance($params, $employee);
                }
                // End Loop of Employees on Detailed Deductions

                //set data in array
                if (!isset($data[$main_division][$paying_company][$division]['employees'])) {
                    $data[$main_division][$paying_company][$division]['employees'] = collect();
                }

                $data[$main_division][$paying_company][$division]['employees'] =
                    $data[$main_division][$paying_company][$division]['employees']->merge($master_details);
                // End Loop LB DV Groupings
            }
        }
    }

    private function getLoansAndInsurance($params, &$employee)
    {
        $tables = $this->tableAndColumns('others');

        $types = (array) [
            'loan' => (array) [
                'sss' => ['type' => 1, 'operator' => '='],
                'ktf' => ['type' => 2, 'operator' => '='],
                'egmpc' => ['type' => 3, 'operator' => '='],
                'pagibig' => ['type' => 5, 'operator' => '='],
                'figlic' => ['type' => 6, 'operator' => '='],
                'csbi' => ['type' => 7, 'operator' => '='],
                'other' => ['type' => 7, 'operator' => '>'],
            ],
            'insurance' => (array) [
                'flife_group' => ['type' => [1], 'operator' => 'in'],
                'flife_personal' => ['type' => [2, 9, 10], 'operator' => 'in'],
                'fcare' => ['type' => [3, 4], 'operator' => 'in'],
                'epi' => ['type' => [5, 8, 11], 'operator' => 'in'],
            ],
        ];

        //get details
        foreach ($types as $type_key => $value) {

            $details_table = $tables[$params->pay_freq][$type_key]['table'];

            foreach ($value as $sub_type => $sub_params) {
                $arr_key = $type_key . '_' . $sub_type;

                $query = DB::connection('sqlsrv')
                    ->table($tables[$params->pay_freq][$type_key]['table'])
                    ->selectRaw($tables[$params->pay_freq][$type_key]['columns'])
                    ->where($details_table . '.EmpID', $employee->EmpID)
                    ->where('pmonth', '=', $params->pay_month)
                    ->where('pyear', '=', $params->pay_year)
                    ->where('from_payroll', 1);

                if ($type_key == 'insurance') {
                    $query->whereIn(DB::raw("CAST(" . $tables[$params->pay_freq][$type_key]['group_col'] . " as INT)"), $sub_params['type']);
                } else {
                    $query->where(DB::raw("CAST(" . $tables[$params->pay_freq][$type_key]['group_col'] . " as INT)"), $sub_params['operator'], $sub_params['type']);
                }

                $details = $query->first();

                if (empty($details)) {
                    continue;
                }

                if (floatval($details?->amt) == 0) {
                    continue;
                }

                $employee->$arr_key += round(floatval($details->amt), 2);
            }
        }
    }
}
