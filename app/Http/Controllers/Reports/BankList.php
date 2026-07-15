<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\SMPayMaster;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BankList extends Controller
{
    //
    public function generateBankList(Request $request)
    {
        //time limit for maximum execution time set to none
        set_time_limit(0);
        //set default timezone


        $pay_month_name = DateTime::createFromFormat('!m', $request->pay_month)->format('F');
        $pay_year = $request->pay_year;
        $date_periods = $this->dateRangeHandler($request->pay_year, $request->pay_month);

        $details = (object) ['pay_month' => $pay_month_name, 'pay_year' => $pay_year, 'start_date' => $date_periods->start_period];

        $included = $this->atmGrouping($details);
        $excluded = $this->excludedInPayroll($details);

        return ['Included' => $included, 'Excluded' => $excluded];
    }

    public function atmGrouping(object $details)
    {
        $monthlies = array();
        $semi_monthlies = array();

        //deac payroll
        $deac = (object) [
            'name' => "CABANGON, D. EDGARD A.",
            "accountnumber" => "001200031919",
            'net_pay' => 20000.00
        ];

        array_push($monthlies['Gardens'], $deac);

        //monthlies
        $monthlies_paydata = PayMaster::select(DB::raw('(tPayMaster.net/2) as net_pay'), 'tEmployee.wname', 'tEmployee.atmgroup', 'tEmployee.wname', 'tEmployee.empid', 'tEmployee.atmacctnum')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tPayMaster.empid')
            ->where('pmonth', '=', $details->pay_month)
            ->where('pyear', '=', $details->pay_year)
            ->where('tEmployee.payrollinclusion', '=', 1)
            ->whereNotIn('tPayMaster.empid', [20009, 20010])
            ->orderBy('tEmployee.atmacctnum')
            ->get();

        foreach ($monthlies_paydata as $pay_data) {
            //details
            $data = (object) [
                'name' => $pay_data->wname,
                "accountnumber" => $pay_data->atmacctnum,
                'net_pay' => round($pay_data->net_pay, 2),
            ];

            if ($pay_data->atmgroup == 1) {
                array_push($monthlies['Gardens'], $data);
            } else if ($pay_data->atmgroup == 2) {
                array_push($monthlies['Ventures'], $data);
            }
        }

        //semi_monthlies
        $semi_monthlies_paydata = SMPayMaster::select(DB::raw('(tSMPayMaster.netpay/2) as net_pay'), 'tEmployee.wname', 'tEmployee.atmgroup', 'tEmployee.wname', 'tEmployee.empid', 'tEmployee.atmacctnum')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSMPayMaster.empid')
            ->where('pmonth', '=', $details->pay_month)
            ->where('pyear', '=', $details->pay_year)
            ->where('tEmployee.payrollinclusion', '=', 1)
            ->orderBy('tEmployee.atmacctnum')
            ->get();

        foreach ($semi_monthlies_paydata as $pay_data) {
            //details
            $data = (object) [
                'name' => $pay_data->wname,
                "accountnumber" => $pay_data->atmacctnum,
                'net_pay' => round($pay_data->net_pay, 2),
            ];

            if ($pay_data->atmgroup == 1) {
                array_push($semi_monthlies['Gardens'], $data);
            } else if ($pay_data->atmgroup == 2) {
                array_push($semi_monthlies['Ventures'], $data);
            }
        }
        $final_data = (array) ['Monthly' => $monthlies, 'Semi' => $semi_monthlies];

        return $final_data;
    }

    public function excludedInPayroll(object $details)
    {
        $monthlies = array();
        $semi_monthlies = array();


        //monthlies
        $monthlies_paydata = PayMaster::select(DB::raw('(tPayMaster.net/2) as net_pay'), 'tEmployee.wname', 'tEmployee.atmgroup', 'tEmployee.wname', 'tEmployee.empid', 'tEmployee.atmacctnum')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tPayMaster.empid')
            ->where('pmonth', '=', $details->pay_month)
            ->where('pyear', '=', $details->pay_year)
            ->where('tEmployee.payrollinclusion', '=', 0)
            ->orderBy('tEmployee.atmacctnum')
            ->get();

        foreach ($monthlies_paydata as $pay_data) {
            //details
            $data = (object) [
                'name' => $pay_data->wname,
                "accountnumber" => $pay_data->atmacctnum,
                'net_pay' => round($pay_data->net_pay, 2),
            ];

            if ($pay_data->atmgroup == 1) {
                array_push($monthlies['Gardens'], $data);
            } else if ($pay_data->atmgroup == 2) {
                array_push($monthlies['Ventures'], $data);
            }
        }

        //semi_monthlies
        $semi_monthlies_paydata = SMPayMaster::select(DB::raw('(tSMPayMaster.netpay/2) as net_pay'), 'tEmployee.wname', 'tEmployee.atmgroup', 'tEmployee.wname', 'tEmployee.empid', 'tEmployee.atmacctnum')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSMPayMaster.empid')
            ->where('pmonth', '=', $details->pay_month)
            ->where('pyear', '=', $details->pay_year)
            ->where('tEmployee.payrollinclusion', '=', 0)
            ->orderBy('tEmployee.atmacctnum')
            ->get();

        foreach ($semi_monthlies_paydata as $pay_data) {
            //details
            $data = (object) [
                'name' => $pay_data->wname,
                "accountnumber" => $pay_data->atmacctnum,
                'net_pay' => round($pay_data->net_pay, 2),
            ];

            if ($pay_data->atmgroup == 1) {
                array_push($semi_monthlies['Gardens'], $data);
            } else if ($pay_data->atmgroup == 2) {
                array_push($semi_monthlies['Ventures'], $data);
            }
        }
        $final_data = (array) ['Monthly' => $monthlies, 'Semi' => $semi_monthlies];

        return $final_data;
    }

    public function createTextFile(object $details)
    {
        $monthlies = array();
        $semi_monthlies = array();
        $breaker = array();

        $total_net_gardens = 20000.00;
        $total_employee_gardens = 0;
        $total_net_ventures = 0;
        $total_employee_ventures = 0;

        $gardens = "ATM\\MONTHLIES_ATM_GARDENS_" . $details->pay_month . "_" . $details->pay_year . ".text";
        $ventures = "ATM\\MONTHLIES_ATM_VENTURES_" . $details->pay_month . "_" . $details->pay_year . ".text";

        //deac payroll
        $deac = (object) [
            'text' =>  "010000000000001000000" . str_pad("001200031919", 12, "0", STR_PAD_LEFT) . str_pad("20000.00", 15, "0", STR_PAD_LEFT) . "0037000000000000000000\n",
        ];

        array_push($monthlies['Gardens'], $deac);

        //monthlies
        $monthlies_paydata = PayMaster::select(DB::raw('(tPayMaster.net/2) as net_pay'), 'tEmployee.atmgroup', 'tEmployee.empid', 'tEmployee.atmacctnum')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tPayMaster.empid')
            ->where('pmonth', '=', $details->pay_month)
            ->where('pyear', '=', $details->pay_year)
            ->where('tEmployee.payrollinclusion', '=', 1)
            ->whereNotIn('tPayMaster.empid', [20009, 20010])
            ->orderBy('tEmployee.atmacctnum')
            ->get();

        foreach ($monthlies_paydata as $pay_data) {
            //details

            $data = (object) [
                'text' =>  "010000000000001000000" . str_pad(trim($pay_data->atmacctnum), 12, "0", STR_PAD_LEFT) . str_pad(round(floatval($pay_data->net_pay), 2), 15, "0", STR_PAD_LEFT) . "0037000000000000000000\n",
            ];

            if ($pay_data->atmgroup == 1) {
                $total_employee_gardens++;
                $total_net_gardens += round(floatval($pay_data->net_pay), 2);
                array_push($monthlies['Gardens'], $data);
            } else if ($pay_data->atmgroup == 2) {
                $total_employee_ventures++;
                $total_net_ventures += round(floatval($pay_data->net_pay), 2);
                array_push($monthlies['Ventures'], $data);
            }
        }

        //semi_monthlies
        $semi_monthlies_paydata = SMPayMaster::select(DB::raw('(tSMPayMaster.netpay/2) as net_pay'), 'tEmployee.atmgroup',  'tEmployee.empid', 'tEmployee.atmacctnum')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSMPayMaster.empid')
            ->where('pmonth', '=', $details->pay_month)
            ->where('pyear', '=', $details->pay_year)
            ->where('tEmployee.payrollinclusion', '=', 1)
            ->orderBy('tEmployee.atmacctnum')
            ->get();

        foreach ($semi_monthlies_paydata as $pay_data) {
            //details
            $data = (object) [
                'text' =>  "010000000000001000000" . str_pad(trim($pay_data->atmacctnum), 12, "0", STR_PAD_LEFT) . str_pad(round(floatval($pay_data->net_pay), 2), 15, "0", STR_PAD_LEFT) . "0037000000000000000000\n",
            ];

            if ($pay_data->atmgroup == 1) {
                $total_employee_gardens++;
                $total_net_gardens += round(floatval($pay_data->net_pay), 2);
                array_push($semi_monthlies['Gardens'], $data);
            } else if ($pay_data->atmgroup == 2) {
                $total_employee_ventures++;
                $total_net_ventures += round(floatval($pay_data->net_pay), 2);
                array_push($semi_monthlies['Ventures'], $data);
            }
        }

        $gardens = (object) [
            'text' =>  "BR" . str_pad($total_employee_gardens, 12, "0", STR_PAD_LEFT) . str_pad(round($total_net_gardens, 2), 14, "0", STR_PAD_LEFT) . "000000000000000000000000000000000000000000\n",
            'breaker' => "EF00000000000000000000000000000000000000000000000000000000000000000000",
        ];
        array_push($breaker['total_gardens'], $gardens);
        $ventures = (object) [
            'text' =>  "BR" . str_pad($total_employee_ventures, 12, "0", STR_PAD_LEFT) . str_pad(round($total_net_ventures, 2), 14, "0", STR_PAD_LEFT) . "000000000000000000000000000000000000000000\n",
            'breaker' => "EF00000000000000000000000000000000000000000000000000000000000000000000",
        ];
        array_push($breaker['total_ventures'], $ventures);
        $break = (object) [
            'text' =>  "BF" . date("Ymd", strtotime($details->start_period)) . "000000000000000003600000000000000000000000000000000000000000\n",
        ];
        array_push($breaker['breaker'], $break);


        $final_data = (array) ['Monthly' => $monthlies, 'Semi' => $semi_monthlies];

        return $final_data;
    }

    //creates date range
    public function dateRangeHandler($pay_year, $pay_month)
    {
        //define post data
        $pay_year = (int) $pay_year;
        $pay_month = $pay_month;

        //date range (start and end) on chosen month
        $start_period = date('Y-m-d', strtotime($pay_year . '-' . $pay_month . '-' . '01'));
        $end_period =  date('Y-m-t', strtotime($start_period));

        //return object
        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }
}
