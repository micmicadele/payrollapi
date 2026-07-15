<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Helper\Utilities;
use App\Models\Libraries\OVType;
use App\Models\PayrollExtraction\Adjustment;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\OTDetails;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\ProRate\ProRateDetails;
use App\Models\PayrollExtraction\ProRate\ProRateHead;
use App\Models\PayrollExtraction\SMAdjustment;
use App\Models\PayrollExtraction\SMPayMaster;
use App\Models\PayrollExtraction\tEmployee;
use DateInterval;
use DatePeriod;
use DateTime;
use Illuminate\Http\Request;

class ProRatedComputationCtrl extends Controller
{
    public function store(Request $request)
    {
        //
        $employee_information = tEmployee::selectRaw("RTRIM(tEmployee.Wname) as wname, tEmployee.PayFreq, tEmployee.EmpID, tEmployee.eRem, ZXBSAmt.BSAmt")
            ->leftJoin('ZXBSAmt', 'ZXBSAmt.EmpID', '=', 'tEmployee.EmpID')
            ->where("tEmployee.EmpID", $request->EmpID)
            ->first();

        if (empty($employee_information)) {
            return response()->json([
                "status" => "error",
                "message" => "Employee not found."
            ], 404);
        }

        if (trim($employee_information->eRem) == "Inactive") {
            return response()->json([
                "status" => "error",
                "message" => "Employee is inactive."
            ], 400);
        }

        try {

            $all_computed_data = $this->computeRetro($employee_information, $request->all());

            $final = [
                'total_receivables' => 0,
                'total_deductions' => 0,
                'net_amount' => 0
            ];

            // final data summed of all deductions and all receivables
            foreach ($all_computed_data as $data) {
                $final['total_receivables'] += $data['salary_difference'] + $data['overtime']['diff'] + $data['adjustments']['diff'];
                $final['total_deductions'] += $data['total_deductions']['diff'];
            }

            $final['net_amount'] = round($final['total_receivables'] - $final['total_deductions'], 4);
            $final['total_receivables'] = round($final['total_receivables'], 4);
            $final['total_deductions'] = round($final['total_deductions'], 4);


            $head = ProRateHead::create([
                'EmpID' => $employee_information->EmpID,
                'effectivity_date' => $this->formatDate($request->effectivity_date, "Y-m-d"),
                'cutoff_date' => $this->formatDate($request->cutoff_date, "Y-m-d"),
                'new_salary' => (float) $request->new_salary,
                'total_receivables' => $final['total_receivables'],
                'total_deductions' => $final['total_deductions'],
                'net_amount' => $final['net_amount'],
            ]);

            foreach ($all_computed_data as $key => $data) {
                ProRateDetails::create([
                    'headuid' => $head->id,
                    'pmonth' => $data['pay_month'],
                    'pyear' => $data['pay_year'],
                    'type' => 'salary_difference',
                    'old' => 0,
                    'new' => $data['salary_difference'],
                    'difference' => $data['salary_difference'],
                ]);
            }

            return response()->json([
                "status" => "success",
                'breakdown' => $all_computed_data,
                "data" => $final
            ]);
        } catch (\Exception $e) {
            return response()->json([
                "status" => "error",
                "message" => "An error occurred during computation.",
                "error" => $e->getMessage()
            ], 500);
        }
    }

    public function uploadExcel(Request $request)
    {
        //
        $utilities = new Utilities();

        $return_arr = [];
        $not_computed = [];

        try {
            $data_from_excel = $utilities->extractExcel($request)->getData();

            $requiredHeaders = [
                'empid',
                'effectivity_date',
                'cutoff_date',
                'new_salary'
            ];

            if (!empty($data_from_excel)) {
                // Assume the first row contains the headers
                if (is_array($data_from_excel[0])) {
                    // If the first row is an array
                    $headers = array_keys($data_from_excel[0]);
                } elseif (is_object($data_from_excel[0])) {
                    // If the first row is an object
                    $headers = array_keys(get_object_vars($data_from_excel[0]));
                } else {
                    // Handle invalid or empty data
                    return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
                }

                // Check if all required headers are present
                $missingHeaders = array_diff($requiredHeaders, $headers);

                if (!empty($missingHeaders)) {
                    // Handle missing headers
                    return response()->json([
                        'message' => 'Missing required headers: ' . implode(', ', $missingHeaders),
                    ], 400);
                }

                foreach ($data_from_excel as $data) {

                    $data_array = (array) [
                        'EmpID' => (is_array($data) && isset($data['empid'])) ? $data['empid'] : (is_object($data) && isset($data->empid) ? $data->empid : null),
                        'effectivity_date' => (is_array($data) && isset($data['effectivity_date'])) ? $data['effectivity_date'] : (is_object($data) && isset($data->effectivity_date) ? $data->effectivity_date : null),
                        'cutoff_date' => (is_array($data) && isset($data['cutoff_date'])) ? $data['cutoff_date'] : (is_object($data) && isset($data->cutoff_date) ? $data->cutoff_date : null),
                        'new_salary' => (is_array($data) && isset($data['new_salary'])) ? $data['new_salary'] : (is_object($data) && isset($data->new_salary) ? $data->new_salary : null),
                    ];

                    $ee_details = tEmployee::selectRaw("RTRIM(tEmployee.Wname) as wname, tEmployee.PayFreq, tEmployee.EmpID, tEmployee.eRem, ZXBSAmt.BSAmt")
                        ->leftJoin('ZXBSAmt', 'ZXBSAmt.EmpID', '=', 'tEmployee.EmpID')
                        ->where("tEmployee.EmpID", $data_array['EmpID'])
                        ->first();

                    if (empty($ee_details)) {
                        $not_computed[] = [
                            'EmpID' => $data_array['EmpID'],
                            'reason' => 'Employee not found.'
                        ];
                        continue;
                    }

                    $all_computed_data =  $this->computeRetro(
                        $ee_details,
                        $data_array
                    );

                    $final = [
                        'total_receivables' => 0,
                        'total_deductions' => 0,
                        'net_amount' => 0
                    ];

                    // final data summed of all deductions and all receivables
                    foreach ($all_computed_data as $data) {
                        $final['total_receivables'] += $data['salary_difference'] + $data['overtime']['diff'] + $data['adjustments']['diff'] + $data['night_differential']['diff'];

                        $final['total_deductions'] += $data['total_deductions']['diff'];
                    }

                    $final['net_amount'] = round($final['total_receivables'] - $final['total_deductions'], 4);
                    $final['total_receivables'] = round($final['total_receivables'], 4);
                    $final['total_deductions'] = round($final['total_deductions'], 4);

                    $return_arr[] = [
                        'EmpID' => $data_array['EmpID'],
                        'name' => $ee_details->wname,
                        'breakdown' => $all_computed_data,
                        'data' => $final
                    ];
                }
            }

            //
            return response()->json([
                "status" => "success",
                'computed' => $return_arr,
                'not_computed' => $not_computed
            ]);
        } catch (\Exception $e) {
            return response()->json([
                "status" => "error",
                "message" => "An error occurred during computation.",
                "error" => $e->getMessage()
            ], 500);
        }
    }

    private function computeRetro($employee_details, $details)
    {
        //
        $data = [];

        $effectivity_date = new DateTime($this->formatDate($details['effectivity_date'], "Y-m-d"));
        $cutoff_date = new DateTime($this->formatDate($details['cutoff_date'], "Y-m-d"));

        // Add 1 month interval
        $interval = new DateInterval('P1M');

        // DatePeriod loops until BEFORE end date, so we modify cutoff to include it
        $cutoff_date->modify('+1 month');

        $datePeriods = new DatePeriod($effectivity_date, $interval, $cutoff_date);

        foreach ($datePeriods as $period) {

            $date = $this->formatDate($period->format("Y-m-d"), "Y-m-d", '+1 month');

            $effectivity_period = (object) [
                'start' => $this->formatDate($date, "Y-m-01"),
                'end' => $this->formatDate($date, "Y-m-t")
            ];

            $effectivity_pay_month = $this->formatDate($date, "F");
            $effectivity_pay_year = $this->formatDate($date, "Y");

            //check paymaster
            if ($employee_details->PayFreq == 'Monthly') {
                $paydata = PayMaster::selectRaw("bpay, drate")
                    ->where('pmonth', $effectivity_pay_month)
                    ->where('pyear', $effectivity_pay_year)
                    ->where('EmpID', $employee_details->EmpID)
                    ->first();
            } else {
                $paydata = SMPayMaster::selectRaw("drate * dw as bpay, drate, dw")
                    ->where('startperiod', $effectivity_period->start)
                    ->where('endperiod', $effectivity_period->end)
                    ->where('EmpID', $employee_details->EmpID)
                    ->first();
            }

            if (empty($paydata)) {
                continue;
            }

            $new_salary = (float) $details['new_salary'];

            $sal_diff = 0;

            if ($employee_details->PayFreq == 'Monthly') {
                $sal_diff = $new_salary - $paydata->bpay;
            } else {
                $sal_diff = $paydata->dw * $new_salary - $paydata->bpay;
            }

            $old_daily_rate = (float) $paydata->drate;
            $old_minute_rate = $old_daily_rate / 480; //8 hour work day

            $new_daily_rate = $employee_details->PayFreq == 'Monthly' ? (($new_salary * 12) / 365) : ($new_salary);
            $new_minute_rate = $new_daily_rate / 480; //8 hour work day

            //fetch attendance and adjustments for the month
            $attendance = AttendanceSummary::select(
                'absent',
                'suspension',
                'late',
                'undertime',
                'night_diff',
            )
                ->where('pmonth', $effectivity_pay_month)
                ->where('pyear', $effectivity_pay_year)
                ->where('EmpID', $employee_details->EmpID)
                ->first();

            if (empty($attendance)) {
                continue;
            }

            // old
            $old_late = 0;
            $new_late = 0;
            $old_undertime = 0;
            $old_absences = 0;
            $old_suspensions = 0;

            // new
            $new_undertime = 0;
            $old_night_differential = 0;
            $new_night_differential = 0;
            $new_absences = 0;
            $new_suspensions = 0;

            if ((int) $employee_details->LevelID == 3 || (int) $employee_details->LevelID == 4) {
                //
                $old_late += floatval($attendance->late * $old_minute_rate);
                $old_undertime += floatval($attendance->undertime * $old_minute_rate);
                $old_night_differential += (floatval($attendance->night_diff) * $old_minute_rate) * 0.1;
                //
                $new_late += floatval($attendance->late * $new_minute_rate);
                $new_undertime += floatval($attendance->undertime * $new_minute_rate);
                $new_night_differential += (floatval($attendance->night_diff) * $new_minute_rate) * 0.1;
            }

            $old_absences += (floatval($attendance->absent) * $old_daily_rate);
            $old_suspensions += (floatval($attendance->suspension) * $old_daily_rate);
            $new_absences += (floatval($attendance->absent) * $new_daily_rate);
            $new_suspensions += (floatval($attendance->suspension) * $new_daily_rate);

            $overtime_details = OTDetails::select('lbOvType.OvRate', 'lbOvType.PlusXS', 'tOTDetails.under_8', 'tOTDetails.excess_8', 'tOTDetails.ot_code', 'tOTDetails.ov_desc')
                ->join('lbOvType', 'lbOvType.OvID', '=', 'tOTDetails.ot_code')
                ->where('pmonth', $effectivity_pay_month)
                ->where('pyear', $effectivity_pay_year)
                ->where('EmpID', $employee_details->EmpID)
                ->get();

            $old_overtime_amount_8 = 0;
            $new_overtime_amount_8 = 0;
            $old_overtime_amount_excess = 0;
            $new_overtime_amount_excess = 0;

            foreach ($overtime_details as $ot) {
                $overtime_rate = (int) ($employee_details->LevelID === 3) ? 1 : ($ot->OvRate / 100);
                $overtime_excess_rate = (int) ($employee_details->LevelID === 3) ? 1 : ($ot->PlusXS / 100);

                $overtime_minute_8 = $ot->under_8;
                $overtime_minute_excess_8 = $ot->excess_8;

                //if ot code is 1 then compute differently
                if ((int) $ot->ot_code == 1) {
                    $old_overtime_amount_excess += (($old_minute_rate * $overtime_minute_excess_8) * $overtime_rate);
                    $new_overtime_amount_excess += (($new_minute_rate * $overtime_minute_excess_8) * $overtime_rate);
                } else {
                    $old_overtime_amount_excess += ((($old_minute_rate * $overtime_minute_excess_8) * $overtime_rate) * $overtime_excess_rate);
                    $new_overtime_amount_excess += ((($new_minute_rate * $overtime_minute_excess_8) * $overtime_rate) * $overtime_excess_rate);
                }

                //remove 2 and 6
                if ($employee_details->PayFreq == 'Semi-Monthly' && ((int) $ot->ot_code == 3 || (int) $ot->ot_code == 7)) {
                    $overtime_rate -= 1;
                }

                //if ot is excess
                $old_overtime_amount_8 += ($old_minute_rate * $overtime_minute_8) * $overtime_rate;
                $new_overtime_amount_8 += ($new_minute_rate * $overtime_minute_8) * $overtime_rate;
            }

            $old_adjustment_amount = 0;
            $new_adjustment_amount = 0;

            //adjustments
            $dayID = [
                4,
                5,
                6,
                11,
                12,
                15
            ];

            $minID = [
                1,
                2,
                3,
                13,
                14,
                19,
                20
            ];

            if ($employee_details->PayFreq == 'Monthly') {
                $adjustments = Adjustment::select('tAdjustment.minday', 'tAdjustment.adjid', 'tAdjRequest.otno')
                    ->leftJoin('tAdjRequest', 'tAdjRequest.adjid', '=', 'tAdjustment.adjnumber')
                    ->where('tAdjustment.pmonth', $effectivity_pay_month)
                    ->where('tAdjustment.pyear', $effectivity_pay_year)
                    ->where('tAdjustment.EmpID', $employee_details->EmpID)
                    ->whereIn('tAdjustment.adjid', array_merge($dayID, $minID))
                    ->orderBy('tAdjustment.adjnumber', 'asc')
                    ->get();
            } else {
                $adjustments = SMAdjustment::select('tSMAdj.minday', 'tSMAdj.adjid', 'tAdjRequest.otno')
                    ->leftJoin('tAdjRequest', 'tAdjRequest.adjid', '=', 'tSMAdj.adjnumber')
                    ->where('tSMAdj.startperiod', $effectivity_period->start)
                    ->where('tSMAdj.endperiod', $effectivity_period->end)
                    ->where('tSMAdj.EmpID', $employee_details->EmpID)
                    ->whereIn('tSMAdj.adjid', array_merge($dayID, $minID))
                    ->orderBy('tSMAdj.adjnumber', 'asc')
                    ->get();
            }

            foreach ($adjustments as $adjustment) {
                $deductID = [
                    'min' => [13, 14, 19, 20],
                    'day' => [11, 12, 15]
                ];

                $addID = [
                    'min' => [1, 2, 3],
                    'day' => [4, 5, 6,]
                ];

                if (in_array($adjustment->adjid, $deductID['min'])) {
                    // diff
                    if ($adjustment->adjid ==  '13' || $adjustment->adjid == '14') {
                        $old_adjustment_amount -= floatval($adjustment->minday * $old_minute_rate);
                        $new_adjustment_amount -= floatval($adjustment->minday * $new_minute_rate);
                    }

                    if ($adjustment->adjid ==  '19') {
                        $old_adjustment_amount -= floatval($adjustment->minday * $old_minute_rate)  * 0.1;
                        $new_adjustment_amount -= floatval($adjustment->minday * $new_minute_rate)  * 0.1;
                    }

                    //ot
                    if ($adjustment->adjid == '20') {
                        // check ot number
                        $ot_library = OVType::select('OvRate', 'PlusXS')
                            ->where('OvID', $adjustment->otno)
                            ->first();

                        if (empty($ot_library)) {
                            continue;
                        }

                        $overtime_rate = (int) ($employee_details->LevelID === 3) ? 1 : ($ot_library->OvRate / 100);
                        $overtime_excess_rate = (int) ($employee_details->LevelID === 3) ? 1 : ($ot_library->PlusXS / 100);

                        $overtime_minute_8 = $adjustment->minday >= 480 ? 480 : $adjustment->minday;
                        $overtime_minute_excess_8 = $adjustment->minday - $overtime_minute_8;

                        //if ot code is 1 then compute differently
                        if ((int) $adjustment->otno == 1) {
                            $old_adjustment_amount -= (($old_minute_rate * $overtime_minute_excess_8) * $overtime_rate);
                            $new_adjustment_amount -= (($new_minute_rate * $overtime_minute_excess_8) * $overtime_rate);
                        } else {
                            $old_adjustment_amount -= ((($old_minute_rate * $overtime_minute_excess_8) * $overtime_rate) * $overtime_excess_rate);
                            $new_adjustment_amount -= ((($new_minute_rate * $overtime_minute_excess_8) * $overtime_rate) * $overtime_excess_rate);
                        }

                        //remove 2 and 6
                        if ($employee_details->PayFreq == 'Semi-Monthly' && ((int) $adjustment->otno == 3 || (int) $adjustment->otno == 7)) {
                            $overtime_rate -= 1;
                        }

                        //if ot is excess
                        $old_adjustment_amount -= ($old_minute_rate * $overtime_minute_8) * $overtime_rate;
                        $new_adjustment_amount -= ($new_minute_rate * $overtime_minute_8) * $overtime_rate;
                    }
                } elseif (in_array($adjustment->adjid, $deductID['day'])) {
                    $old_adjustment_amount -= $adjustment->minday * $old_daily_rate;
                    $new_adjustment_amount -= $adjustment->minday * $new_daily_rate;
                } elseif (in_array($adjustment->adjid, $addID['min'])) {
                    // diff
                    if ($adjustment->adjid ==  '2' || $adjustment->adjid == '3') {
                        $old_adjustment_amount += floatval($adjustment->minday * $old_minute_rate);
                        $new_adjustment_amount += floatval($adjustment->minday * $new_minute_rate);
                    }

                    //ot
                    if ($adjustment->adjid == '1') {
                        // check ot number
                        $ot_library = OVType::select('OvRate', 'PlusXS')
                            ->where('OvID', $adjustment->otno)
                            ->first();

                        if (empty($ot_library)) {
                            continue;
                        }

                        $overtime_rate = (int) ($employee_details->LevelID === 3) ? 1 : ($ot_library->OvRate / 100);
                        $overtime_excess_rate = (int) ($employee_details->LevelID === 3) ? 1 : ($ot_library->PlusXS / 100);

                        $overtime_minute_8 = $adjustment->minday >= 480 ? 480 : $adjustment->minday;
                        $overtime_minute_excess_8 = $adjustment->minday - $overtime_minute_8;

                        //if ot code is 1 then compute differently
                        if ((int) $adjustment->otno == 1) {
                            $old_adjustment_amount += (($old_minute_rate * $overtime_minute_excess_8) * $overtime_rate);
                            $new_adjustment_amount += (($new_minute_rate * $overtime_minute_excess_8) * $overtime_rate);
                        } else {
                            $old_adjustment_amount += ((($old_minute_rate * $overtime_minute_excess_8) * $overtime_rate) * $overtime_excess_rate);
                            $new_adjustment_amount += ((($new_minute_rate * $overtime_minute_excess_8) * $overtime_rate) * $overtime_excess_rate);
                        }

                        //remove 2 and 6
                        if ($employee_details->PayFreq == 'Semi-Monthly' && ((int) $adjustment->otno == 3 || (int) $adjustment->otno == 7)) {
                            $overtime_rate -= 1;
                        }

                        //if ot is excess
                        $old_adjustment_amount += ($old_minute_rate * $overtime_minute_8) * $overtime_rate;
                        $new_adjustment_amount += ($new_minute_rate * $overtime_minute_8) * $overtime_rate;
                    }
                } elseif (in_array($adjustment->adjid, $addID['day'])) {
                    $old_adjustment_amount -= $adjustment->minday * $old_daily_rate;
                    $new_adjustment_amount -= $adjustment->minday * $new_daily_rate;
                }
            }

            //save data

            // final
            $data[] = [
                'pay_date' => $effectivity_period,
                'pay_month' => $effectivity_pay_month,
                'pay_year' => $effectivity_pay_year,
                'salary_difference' => $sal_diff,
                'overtime' => [
                    'old' => isset($old_overtime_amount_8) ? round($old_overtime_amount_8 + $old_overtime_amount_excess, 4) : 0,
                    'new' => isset($new_overtime_amount_8) ? round($new_overtime_amount_8 + $new_overtime_amount_excess, 4) : 0,
                    'diff' => round((isset($new_overtime_amount_8) ? $new_overtime_amount_8 + $new_overtime_amount_excess : 0) - (isset($old_overtime_amount_8) ? $old_overtime_amount_8 + $old_overtime_amount_excess : 0), 4),
                ],
                'late' => [
                    'old' => round($old_late, 4),
                    'new' => round($new_late, 4),
                    'diff' => round($new_late - $old_late, 4),
                ],
                'undertime' => [
                    'old' => round($old_undertime, 4),
                    'new' => round($new_undertime, 4),
                    'diff' => round($new_undertime - $old_undertime, 4),
                ],
                'night_differential' => [
                    'old' => round($old_night_differential, 4),
                    'new' => round($new_night_differential, 4),
                    'diff' => round($new_night_differential - $old_night_differential, 4),
                ],
                'absences' => [
                    'old' => round($old_absences, 4),
                    'new' => round($new_absences, 4),
                    'diff' => round($new_absences - $old_absences, 4),
                ],
                'suspensions' => [
                    'old' => round($old_suspensions, 4),
                    'new' => round($new_suspensions, 4),
                    'diff' => round($new_suspensions - $old_suspensions, 4),
                ],
                'adjustments' => [
                    'old' => round($old_adjustment_amount, 4),
                    'new' => round($new_adjustment_amount, 4),
                    'diff' => round($new_adjustment_amount - $old_adjustment_amount, 4),
                ],
                'total_deductions' => [
                    'old' => round($old_late + $old_undertime + $old_absences + $old_suspensions, 4),
                    'new' => round($new_late + $new_undertime + $new_absences + $new_suspensions, 4),
                    'diff' => round(($new_late + $new_undertime + $new_absences + $new_suspensions) - ($old_late + $old_undertime + $old_absences + $old_suspensions), 4),
                ],
            ];
        }

        return $data;
    }

    private function formatDate($date, $format, $additionals = '')
    {
        return date($format, strtotime(str_replace([':AM', ':PM'], '', $date) . ' ' . $additionals));
    }
}
