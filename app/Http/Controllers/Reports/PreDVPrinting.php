<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\FinanceModels\DVPayData;
use App\Models\Libraries\BranchLibrary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PreDVPrinting extends Controller
{

    public function selectionOfDVGroupings()
    {
        //time limit for maximum execution time set to none
        set_time_limit(0);
        //set default timezone


        $year = date('Y');

        //get branch codes
        $payco = DVPayData::select('tDvPayData.brcode')
            ->whereYear('tDvPayData.payfrom', '=', $year)
            ->distinct('tDvPayData.brcode')
            ->orderBy('tDvPayData.brcode', 'asc')->get();

        if ($payco) {
            return response()->json($payco);
        }
    }

    public function printDVGroupings(Request $request)
    {
        //time limit for maximum execution time set to none
        set_time_limit(0);
        //set default timezone


        //data storage
        $pre_dv_data = array();

        //get dates
        $date_periods = $this->dateRangeHandler($request->pay_year, $request->pay_month);

        $start_period = $date_periods->start_period;
        $end_period = $date_periods->end_period;
        $paying_company = $request->payco;
        $division = $request->division;
        $level_1 = $request->lvl1;
        $level_2 = $request->lvl2;

        //get branch codes
        $payco = DVPayData::select('tDvPayData.brcode')
            ->where('tDvPayData.payfrom', '=', $start_period)
            ->where('tDvPayData.payto', '=', $end_period)
            ->where('tDvPayData.payco', '=', $paying_company)
            ->where('tDvPayData.division', '=', $division)
            ->where('tDvPayData.lvl1', '=', $level_1)
            ->where('tDvPayData.lvl2', '=', $level_2)
            ->distinct('tDvPayData.brcode')
            ->orderBy('tDvPayData.brcode', 'asc')->get();

        if (count($payco) === 0) {
            return  response()->json(['message' => 'There are no extracted pre-dv data!'], 400);
        }

        //loop through each branch
        foreach ($payco as $dv) {
            $account_data = array();

            //totals for branch
            $total_debit = 0;
            $total_credit = 0;

            $branch_code = $dv->brcode;

            //branch name
            $branch_name = BranchLibrary::select('lbBranch.BrLoc')->where('BrCode', '=', $branch_code)->first();

            //get account codes
            $accounts = DVPayData::select('tDvPayData.acctcode', 'tDvPayData.acctname')
                ->where('payfrom', '=', $start_period)
                ->where('payto', '=', $end_period)
                ->where('brcode', '=', $branch_code)
                ->where('tDvPayData.payco', '=', $paying_company)
                ->where('tDvPayData.division', '=', $division)
                ->where('tDvPayData.lvl1', '=', $level_1)
                ->where('tDvPayData.lvl2', '=', $level_2)
                ->distinct()
                ->get();

            //loop through each account
            foreach ($accounts as $acc) {
                $account_code = $acc->acctcode;
                $account_name = $acc->acctname;

                $sum = DVPayData::select(
                    DB::raw("SUM(tDvPayData.debit) as sum_debit"),
                    DB::raw("SUM(tDvPayData.credit) as sum_credit"),
                )
                    ->where('tDvPayData.payfrom', '=', $start_period)
                    ->where('tDvPayData.payto', '=', $end_period)
                    ->where('tDvPayData.brcode', '=', $branch_code)
                    ->where('tDvPayData.acctcode', '=', $account_code)
                    ->where('tDvPayData.acctname', '=', $account_name)
                    ->where('tDvPayData.payco', '=', $paying_company)
                    ->where('tDvPayData.division', '=', $division)
                    ->where('tDvPayData.lvl1', '=', $level_1)
                    ->where('tDvPayData.lvl2', '=', $level_2)
                    ->first();

                //add to total (per branch)
                $total_credit += floatval($sum->sum_credit);
                $total_debit += floatval($sum->sum_debit);

                $data = (object) ['account_name' => $account_name, 'account_code' => $account_code, 'debit' => floatval($sum->sum_debit), 'credit' =>  floatval($sum->sum_credit)];

                array_push($account_data, $data);
            }

            //data
            $pre_dv = (object) ['branch_name' => $branch_name, 'branch_code' => $branch_code, 'payroll_period' => $start_period . ' | ' . $end_period, 'details' => $account_data, 'total_debit' => $total_debit, 'total_credit' => $total_credit];

            //push to pre dv data
            array_push($pre_dv_data, $pre_dv);
        }

        //return summation
        return response()->json(['data' =>  $pre_dv_data], 200);
    }

    public function printAllPreDV(Request $request)
    {
        //time limit for maximum execution time set to none
        set_time_limit(0);
        //set default timezone


        //data storage
        $pre_dv_data = array();

        //get dates
        $date_periods = $this->dateRangeHandler($request->pay_year, $request->pay_month);

        $start_period = $date_periods->start_period;
        $end_period = $date_periods->end_period;

        //get branch codes
        $payco = DVPayData::select('tDvPayData.brcode')
            ->where('tDvPayData.payfrom', '=', $start_period)
            ->where('tDvPayData.payto', '=', $end_period)
            ->distinct('tDvPayData.brcode')
            ->orderBy('tDvPayData.brcode', 'asc')->get();

        if (count($payco) === 0) {
            return  response()->json(['message' => 'There are no extracted pre-dv data!'], 400);
        }

        //loop through each branch
        foreach ($payco as $dv) {
            $account_data = array();

            //totals for branch
            $total_debit = 0;
            $total_credit = 0;

            $branch_code = $dv->brcode;

            //branch name
            $branch_name = BranchLibrary::select('lbBranch.BrLoc')->where('BrCode', '=', $branch_code)->first();

            //get account codes
            $accounts = DVPayData::select('tDvPayData.acctcode', 'tDvPayData.acctname')
                ->where('payfrom', '=', $start_period)
                ->where('payto', '=', $end_period)
                ->where('brcode', '=', $branch_code)
                ->distinct()
                ->get();

            //loop through each account
            foreach ($accounts as $acc) {
                $account_code = $acc->acctcode;
                $account_name = $acc->acctname;

                $sum = DVPayData::select(
                    DB::raw("SUM(tDvPayData.debit) as sum_debit"),
                    DB::raw("SUM(tDvPayData.credit) as sum_credit"),
                )
                    ->where('tDvPayData.payfrom', '=', $start_period)
                    ->where('tDvPayData.payto', '=', $end_period)
                    ->where('tDvPayData.brcode', '=', $branch_code)
                    ->where('tDvPayData.acctcode', '=', $account_code)
                    ->where('tDvPayData.acctname', '=', $account_name)
                    ->first();

                //add to total (per branch)
                $total_credit += floatval($sum->sum_credit);
                $total_debit += floatval($sum->sum_debit);

                $data = (object) ['account_name' => $account_name, 'account_code' => $account_code, 'debit' => floatval($sum->sum_debit), 'credit' =>  floatval($sum->sum_credit)];

                array_push($account_data, $data);
            }

            //data
            $pre_dv = (object) ['branch_name' => $branch_name, 'branch_code' => $branch_code, 'payroll_period' => $start_period . ' | ' . $end_period, 'details' => $account_data, 'total_debit' => $total_debit, 'total_credit' => $total_credit];

            //push to pre dv data
            array_push($pre_dv_data, $pre_dv);
        }

        //return summation
        return response()->json(['data' =>  $pre_dv_data], 200);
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
