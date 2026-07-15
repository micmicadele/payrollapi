<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\FinanceModels\Remittance;
use App\Models\Libraries\DVPayco;
use Illuminate\Http\Request;

class Remittances extends Controller
{

    public function requestPrint(Request $request)
    {
        //get dates
        $date_periods = $this->dateRangeHandler($request->pay_year, $request->pay_month);

        if ($request->category == 'DV') {
            $data = $this->DVRemittance($date_periods, $request->type);
        } else {
            $data = $this->paycoRemittance($date_periods, $request->type);
        }

        return  response()->json(['data' => $data], 200);
    }

    public function DVRemittance(object $date_periods, string $type)
    {

        $dv_group = array();

        $dv_groupings = DVPayco::select('division', 'payco')
            ->distinct('division')
            ->distinct('payco')
            ->get();

        foreach ($dv_groupings as $dv) {

            $remittance = array();

            $details = (object) [
                'start_period' => $date_periods->start_period,
                'end_period' => $date_periods->end_period,
                'division' => trim($dv->division),
                'payco' => trim($dv->payco)
            ];

            //payfreq
            $pay_freq = Remittance::select('payfreq')
                ->distinct('payfreq')
                ->get();

            foreach ($pay_freq as $freq) {
                if (trim($type) == 'sss') {
                    $sss = $this->sssDataDV($details, $freq->payfreq);

                    array_push($remittance, ($sss));
                } elseif (trim($type) == 'pagibig') {
                    $hdmf = $this->pagibigDataDV($details, $freq->payfreq);

                    array_push($remittance, ($hdmf));
                } elseif (trim($type) == 'philhealth') {
                    $philhealth =  $this->philhealthDataDV($details, $freq->payfreq);

                    array_push($remittance, ($philhealth));
                } else {
                    $sss = $this->sssDataDV($details, $freq->payfreq);
                    $hdmf = $this->pagibigDataDV($details, $freq->payfreq);
                    $philhealth =  $this->philhealthDataDV($details, $freq->payfreq);

                    array_push($remittance, array_merge($sss, $hdmf, $philhealth));
                }
            }

            array_push($dv_group, $remittance);
        }

        return $dv_group;
    }

    public function paycoRemittance(object $date_periods, string $type)
    {
        $payco_group = array();

        $payco_groupings = Remittance::select('payco')
            ->where('payfrom', '=', $date_periods->start_period)
            ->where('payto', '=', $date_periods->end_period)
            ->distinct('payco')
            ->get();

        foreach ($payco_groupings as $pay) {

            $remittance = array();

            $details = (object) [
                'start_period' => $date_periods->start_period,
                'end_period' => $date_periods->end_period,
                'payco' => trim($pay->payco)
            ];

            //payfreq
            $division = Remittance::select('division')
                ->where('payfrom', '=', $date_periods->start_period)
                ->where('payto', '=', $date_periods->end_period)
                ->where('payco', '=', $pay->payco)
                ->distinct('division')
                ->get();

            foreach ($division as $div) {
                if (trim($type) == 'sss') {
                    $sss = $this->sssDataPayco($details, $div->division);

                    array_push($remittance, ($sss));
                } elseif (trim($type) == 'pagibig') {
                    $hdmf = $this->pagibigDataPayco($details, $div->division);

                    array_push($remittance, ($hdmf));
                } elseif (trim($type) == 'philhealth') {
                    $philhealth =  $this->philhealthDataPayco($details, $div->division);

                    array_push($remittance, ($philhealth));
                } else {
                    $sss = $this->sssDataPayco($details, $div->division);
                    $hdmf = $this->pagibigDataPayco($details, $div->division);
                    $philhealth =  $this->philhealthDataPayco($details, $div->division);

                    array_push($remittance, array_merge($sss, $hdmf, $philhealth));
                }
            }

            array_push($payco_group, $remittance);
        }

        return $payco_group;
    }

    //to dv
    public function sssDataDV(object $details, $pay_freq)
    {
        $remittance = Remittance::where('division', '=', $details->division)
            ->where('payco', '=', $details->payco)
            ->where('payfreq', '=', $pay_freq)
            ->where('typeofremit', '=', 'SSS Contribution')
            ->where('payfrom', '=', $details->start_period)
            ->where('payto', '=', $details->end_period)
            ->orderBy('wname', 'asc')
            ->get();

        if ($remittance) {
            return $remittance;
        }
    }

    public function pagibigDataDV(object $details, $pay_freq)
    {
        $remittance = Remittance::where('division', '=', $details->division)
            ->where('payco', '=', $details->payco)
            ->where('payfreq', '=', $pay_freq)
            ->where('typeofremit', '=', 'HDMF Contribution')
            ->where('payfrom', '=', $details->start_period)
            ->where('payto', '=', $details->end_period)
            ->orderBy('wname', 'asc')
            ->get();

        if ($remittance) {
            return $remittance;
        }
    }

    public function philhealthDataDV(object $details, $pay_freq)
    {
        $remittance = Remittance::where('division', '=', $details->division)
            ->where('payco', '=', $details->payco)
            ->where('payfreq', '=', $pay_freq)
            ->where('typeofremit', '=', 'PHILHEALTH Contribution')
            ->where('payfrom', '=', $details->start_period)
            ->where('payto', '=', $details->end_period)
            ->orderBy('wname', 'asc')
            ->get();

        if ($remittance) {
            return $remittance;
        }
    }

    public function sssDataPayco(object $details, $division)
    {
        $remittance = Remittance::where('division', '=', $division)
            ->where('payco', '=', $details->payco)
            ->where('typeofremit', '=', 'SSS Contribution')
            ->where('payfrom', '=', $details->start_period)
            ->where('payto', '=', $details->end_period)
            ->orderBy('wname', 'asc')
            ->get();

        if ($remittance) {
            return $remittance;
        }
    }

    public function pagibigDataPayco(object $details, $division)
    {
        $remittance = Remittance::where('division', '=', $division)
            ->where('payco', '=', $details->payco)
            ->where('typeofremit', '=', 'HDMF Contribution')
            ->where('payfrom', '=', $details->start_period)
            ->where('payto', '=', $details->end_period)
            ->orderBy('wname', 'asc')
            ->get();

        if ($remittance) {
            return $remittance;
        }
    }

    public function philhealthDataPayco(object $details, $division)
    {
        $remittance = Remittance::where('division', '=', $division)
            ->where('payco', '=', $details->payco)
            ->where('typeofremit', '=', 'PHILHEALTH Contribution')
            ->where('payfrom', '=', $details->start_period)
            ->where('payto', '=', $details->end_period)
            ->orderBy('wname', 'asc')
            ->get();

        if ($remittance) {
            return $remittance;
        }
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
