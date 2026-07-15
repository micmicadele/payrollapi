<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\FinanceModels\DVPayData;
use App\Models\Libraries\DVPayco;
use App\Models\Libraries\LBCoa;
use App\Http\Helper\Utilities;
use App\Models\Libraries\LBPreDVEntry;
use App\Models\PayrollExtraction\SMAdjustment;
use App\Models\PayrollExtraction\SMPayMaster;
use App\Models\PayrollExtraction\SMAdvancesHist;
use App\Models\PayrollExtraction\Adjustment;
use App\Models\PayrollExtraction\AdvancesHist;
use App\Models\PayrollExtraction\InsuranceHistory;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\tLoanHist;
use DateTime;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PreDVExtraction extends Controller
{
    //
    public function printallDV($pay_month, $pay_year, $UserID)
    {
        set_time_limit(0);

        $helper = new Utilities();

        $date_periods = $helper->dateRangeHandler($pay_year, $pay_month);
        $ee_data = $helper->getEmployeeDetails($UserID);
        $groupings = $this->getMainGroupings($date_periods);

        foreach ($groupings as $group) {

            $group->prepared = trim($ee_data->Wname);
            $group->preparedpos = trim($ee_data->Positn);
            $group->dateperiods = $date_periods;
            $group->pay_period = date('m/d/Y', strtotime($date_periods->start_period)) . ' - ' . date('m/d/Y', strtotime($date_periods->end_period));

            $group->accounts = $this->SumOfDistinctAccounts($group, 'group');
        }

        $pdf = Pdf::loadView('Pre-DV.print_pre_dv_all', ['groupings' => $groupings])->setPaper('a4', 'portrait');
        return $pdf->stream('ALL_PRE_DV_FOR_' . $date_periods->start_period . ' - ' . $date_periods->end_period . ".pdf");
    }

    public function printperDV($pay_month, $pay_year, $brcode, $payco, $division, $level1, $level2, $payfreq, $UserID)
    {
        set_time_limit(0);

        $helper = new Utilities();

        $ee_data = $helper->getEmployeeDetails($UserID);

        $date_periods = $helper->dateRangeHandler($pay_year, $pay_month);

        $head = (object) [
            'prepared' => trim($ee_data->Wname),
            'preparedpos' => trim($ee_data->Positn),
            'branch' => trim(strtoupper($division)),
            'payfreq' => strtoupper($payfreq),
            'payco' => strtoupper($payco),
            'dateperiods' => $date_periods,
            'level1' => $level1,
            'level2' => $level2,
            'brcode' => $brcode,
            'level' => $helper->getRank($level1) . ' & ' . $helper->getRank($level2),
            'pay_period' => date('m/d/Y', strtotime($date_periods->start_period)) . ' - ' . date('m/d/Y', strtotime($date_periods->end_period))
        ];

        $accounts = $this->SumOfDistinctAccounts($head, 'single');

        $pdf = Pdf::loadView('Pre-DV.print_pre_dv', ['head' => $head, 'accounts' => $accounts])->setPaper('a4', 'portrait');
        return $pdf->stream('PRE_DV_' . $head->branch . '_FOR_' . $head->pay_period . ".pdf");
    }

    public function SumOfDistinctAccounts(object $data, $type)
    {
        $condition = (array)
        [
            'single' => [
                'payfrom' => $data->dateperiods->start_period,
                'payto' => $data->dateperiods->end_period,
                'payco' => $data->payco,
                'division' => $data->branch,
                'level1' => $data->level1,
                'level2' => $data->level2,
                'brcode' => $data->brcode,
            ],
            'group' => [
                'payfrom' => $data->dateperiods->start_period,
                'payto' => $data->dateperiods->end_period,
                'brcode' => $data->brcode,
            ]
        ];

        $acct_codes = DVPayData::select(
            'acctcode',
            'acctname',
            DB::raw("SUM(debit) as debit"),
            DB::raw("SUM(credit) as credit"),
        )
            ->where($condition[$type])
            ->groupBy('acctcode', 'acctname')
            ->orderBy('acctcode', 'asc')
            ->get();


        return $acct_codes;
    }

    public function extract(Request $request)
    {
        //time limit for maximum execution time set to none
        set_time_limit(0);
        //set default timezone

        $pay_month_name = DateTime::createFromFormat('!m', $request->pay_month)->format('F');
        $date_periods = $this->dateRangeHandler($request->pay_year, $request->pay_month);
        $pay_year = $request->pay_year;

        //check if already extracted
        $is_extracted = $this->checkIfExtracted($date_periods);

        if ($is_extracted) {
            return $is_extracted;
        }

        if ($request->type == 'Extract') {

            //delete pre dvs
            $this->deletePreDV($date_periods);

            //get all
            $Account_Group = DVPayco::orderBy('brcode', 'desc')->orderBy('division')->orderBy('payco')->orderBy('coadatabase')->get();

            foreach ($Account_Group as $acc) {
                //declare variables

                $details = (object) [
                    "branch_code" => $acc->brcode,
                    "division" => $acc->division,
                    "paying_company" => $acc->payco,
                    "sub_title" => $acc->subtitle,
                    "monthly" => $acc->monthly,
                    "level_1" => $acc->lvl1,
                    "level_2" => $acc->lvl2,
                    "coa_source" => $acc->coadatabase,
                    "start_period" => $date_periods->start_period,
                    "end_period" => $date_periods->end_period,
                    "pay_month_name" => $pay_month_name,
                    "pay_year" => $pay_year,
                ];

                $this->monthliesPreDV($details);

                $this->semisPreDV($details);

                //update
                $this->updateDVPayData($details);
            }
        }

        $groupings = $this->getAllGroupings($date_periods);

        $message = $request->type == 'Extract' ? 'PRE DV has finished extracting!' : 'Loading DV Payco ...';

        return  response()->json(['message' => $message, 'groupings' => $groupings], 200);
    }

    public function getAllGroupings(object $date_periods)
    {
        $data = DVPayData::select('tDvPayData.brcode', 'tDvPayData.payco', 'tDvPayData.division', 'tDvPayData.level1', 'tDvPayData.level2', 'tDvPayData.description', 'tDvPayData.payfreq')
            ->where('tDvPayData.payfrom', '=', $date_periods->start_period)
            ->where('tDvPayData.payto', '=', $date_periods->end_period)
            ->distinct('tDvPayData.brcode')
            ->distinct('tDvPayData.payco')
            ->distinct('tDvPayData.division')
            ->distinct('tDvPayData.level1')
            ->distinct('tDvPayData.level2')
            ->distinct('tDvPayData.description')
            ->distinct('tDvPayData.payfreq')
            ->get();

        return $data;
    }

    public function getMainGroupings(object $date_periods)
    {
        $data = DVPayData::select('tDvPayData.brcode', 'PIS.dbo.lbBranch.BrLoc as branch')
            ->leftJoin('PIS.dbo.lbBranch', 'PIS.dbo.lbBranch.brcode', '=', 'tDvPayData.brcode')
            ->where('tDvPayData.payfrom', '=', $date_periods->start_period)
            ->where('tDvPayData.payto', '=', $date_periods->end_period)
            ->distinct('tDvPayData.brcode')
            ->orderBy('tDvPayData.brcode')
            ->get();

        return $data;
    }

    public function checkIfExtracted(object $date_periods)
    {
        $pre_dv_data = DVPayData::where('payfrom', '=', $date_periods->start_period)
            ->where('payto', '=', $date_periods->end_period)
            ->where('extracted', '=', 1)
            ->get();

        if (count($pre_dv_data) > 0) {
            return true;
        }

        return false;
    }

    public function deletePreDV(object $date_periods)
    {
        DVPayData::where('payfrom', '=', $date_periods->start_period)
            ->where('payto', '=', $date_periods->end_period)
            ->where('extracted', '=', 0)
            ->delete();
    }

    //Monthlies
    public function monthliesPreDV(object $details)
    {
        $pay_data = PayMaster::select('tEmployee.hobby as account_code')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tPayMaster.empid')
            ->where('tPayMaster.pmonth', '=', $details->pay_month_name)
            ->where('tPayMaster.pyear', '=', $details->pay_year)
            ->where('tPayMaster.division', '=', $details->division)
            ->where('tPayMaster.payco', '=', $details->paying_company)
            ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
            ->distinct('tPayMaster.hobby')
            ->get();

        foreach ($pay_data as $pay) {
            $account = trim($pay->account_code);
            $spacer = strpos($account, " ");
            $length = $spacer + 4;
            $account_code = substr($account, 0, $length);

            $account_name = "SALARIES AND WAGES";
            $overtime_account_name = "SALARIES AND WAGES - OVERTIME";
            $description = trim($details->monthly) . " " . $details->pay_month_name . "-" . $details->pay_year . " [" . $details->paying_company . "-" . $details->division . " (MONTHLY)]";

            //overtime data
            $data = array(
                'brcode' => $details->branch_code,
                'payfrom' => $details->start_period,
                'payto' => $details->end_period,
                'payco' =>  $details->paying_company,
                'division' =>  $details->division,
                'level1' =>  $details->level_1,
                'level2' =>  $details->level_2,
                'description' => $description,
                'payfreq' => 'MONTHLY',
            );

            $overtime = PayMaster::select(DB::raw('SUM(tPayMaster.ot+tPayMaster.nd) as pay'))
                ->leftJoin('tEmployee', 'tEmployee.empid', '=', 'tPayMaster.empid')
                ->where('tPayMaster.pmonth', '=', $details->pay_month_name)
                ->where('tPayMaster.pyear', '=', $details->pay_year)
                ->where('tPayMaster.division', '=', $details->division)
                ->where('tPayMaster.payco', '=', $details->paying_company)
                ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
                ->whereRaw("left(tEmployee.hobby,$length)='$account_code'")
                ->first();

            $adjustment = $this->getAdjustments($details, [1], $account_code, 'monthly');

            $total_ot_pay = floatval($overtime->pay) + floatval($adjustment->pay);

            if ($total_ot_pay > 0) {

                $otcode_length = strpos($account_code, " ");
                $main_code = substr($account_code, 0, $otcode_length);

                $acc = LBCoa::select('acctcode as account_code')
                    ->whereRaw("left(acctcode,$otcode_length)='$main_code'")
                    ->where('eg_group', '=', $details->coa_source)
                    ->where('acctname', '=', $overtime_account_name)
                    ->first();

                //overtime data
                $add = array(
                    'acctcode' => $acc?->account_code ? $acc->account_code : ' ',
                    'acctname' => $overtime_account_name,
                    'debit' => $total_ot_pay,
                    'credit' => 0,
                );

                $this->checkIfInserted($details, array_merge($data, $add));
            }

            $acct_for_incentive = $account_code;

            if ($details->coa_source == "CHAPELS" && $acct_for_incentive == "500 100") {
                $acct_for_incentive = "500 100-02";
            }

            $incentive = $this->getAdjustments($details, [21], $acct_for_incentive, 'monthly');

            if ($incentive->pay > 0) {

                $otcode_length = strpos($account_code, " ");
                $main_code = substr($account_code, 0, $otcode_length);

                //incentive data
                $add = array(
                    'acctcode' => $acct_for_incentive,
                    'acctname' => "SPECIAL INCENTIVES-EMBALMER",
                    'debit' => $incentive->pay,
                    'credit' => 0,
                );

                $this->checkIfInserted($details, array_merge($data, $add));
            }

            //GROSS
            $gross = PayMaster::select(DB::raw('SUM(tPayMaster.gross) as pay'))
                ->join('tEmployee', 'tEmployee.empid', '=', 'tPayMaster.empid')
                ->where('tPayMaster.pmonth', '=', $details->pay_month_name)
                ->where('tPayMaster.pyear', '=', $details->pay_year)
                ->where('tPayMaster.division', '=', $details->division)
                ->where('tPayMaster.payco', '=', $details->paying_company)
                ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
                ->whereRaw("left(tEmployee.hobby,$length)='$account_code'")
                ->first();

            if ($gross->pay > 0) {
                if ($details->coa_source == "CHAPELS" && $account_code == "500 100") {
                    $account_code = "500 100-02";
                }

                //gross less overtime
                $total_gross = (floatval($gross->pay) - (floatval($total_ot_pay) + floatval($incentive->pay)));

                //overtime data
                $add = array(
                    'acctcode' => $account_code,
                    'acctname' => $account_name,
                    'debit' => $total_gross,
                    'credit' => 0,
                );

                $this->checkIfInserted($details, array_merge($data, $add));
            }


            //STAFF BENEFITS
            $staff_benefits = PayMaster::select(DB::raw('SUM(zxbsamt.gross) as pay'))
                ->join('tEmployee', 'tEmployee.empid', '=', 'tPayMaster.empid')
                ->join('zxbsamt', 'zxbsamt.empid', '=', 'tPayMaster.empid')
                ->where('tPayMaster.pmonth', '=', $details->pay_month_name)
                ->where('tPayMaster.pyear', '=', $details->pay_year)
                ->where('tPayMaster.division', '=', $details->division)
                ->where('tPayMaster.payco', '=', $details->paying_company)
                ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
                ->whereRaw("left(tEmployee.hobby,$length)='$account_code'")
                ->first();

            if ($staff_benefits->pay > 0) {

                $staff_account_code = substr($account_code, 0, $length) . " 130";
                $staff_account_name = "STAFF BENEFITS";
                //gross less overtime
                $total_amount = (floatval($staff_benefits->pay));

                //overtime data
                $add = array(
                    'acctcode' => $staff_account_code,
                    'acctname' => $staff_account_name,
                    'debit' => $total_amount,
                    'credit' => 0,
                );

                $this->checkIfInserted($details, array_merge($data, $add));
            }

            //VL/SL CONVERSION
            $leave_conversion = $this->getAdjustments($details, [8, 9], $account_code, 'monthly');

            if ($leave_conversion->pay > 0) {
                $leave_conversion_code = substr($account_code, 0, $length) . " 120-02";
                $leave_conversion_name = "SALARIES AND WAGES - VL/SL CONVERSION";
                //gross less overtime
                $total_amount = (floatval($leave_conversion->pay));

                $add = array(
                    'acctcode' => $leave_conversion_code,
                    'acctname' => $leave_conversion_name,
                    'debit' => $total_amount,
                    'credit' => 0,
                );

                $this->checkIfInserted($details, array_merge($data, $add));
            }
        }

        //tax, loans and contributions
        $coa_details = LBPreDVEntry::where('COAGROUP', '=', $details->coa_source)
            ->first();

        //TAXES
        $wtax = PayMaster::select(DB::raw('SUM(tPayMaster.wtax) as pay'))
            ->join('tEmployee', 'tEmployee.empid', '=', 'tPayMaster.empid')
            ->where('tPayMaster.pmonth', '=', $details->pay_month_name)
            ->where('tPayMaster.pyear', '=', $details->pay_year)
            ->where('tPayMaster.division', '=', $details->division)
            ->where('tPayMaster.payco', '=', $details->paying_company)
            ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
            ->where("tPayMaster.wtax", '>', 0)
            ->first();

        $withholding_tax_total = floatval($wtax->pay);

        if ($withholding_tax_total) {

            $coa_code = trim($coa_details->withholdingtax_code);
            $coa_name = trim($coa_details->withholdingtax_name);

            // data
            $total = $withholding_tax_total < 0 ? ($withholding_tax_total * -1) : $withholding_tax_total;

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $total,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        //CONTRI
        $premiums_and_contributions = PayMaster::select(
            DB::raw('SUM(tPayMaster.sssmpf) as sss_mpf'),
            DB::raw('SUM(tPayMaster.phealth) as philhealth'),
            DB::raw('SUM(tPayMaster.pagprem) as pagibig_premium'),
            DB::raw('SUM(tPayMaster.ktfequity) as ktf_equity'),
            DB::raw('SUM(tPayMaster.ktf_investor) as ktf_investor'),
            DB::raw('SUM(tPayMaster.sssprem) as sss_prem'),
            DB::raw('SUM(tPayMaster.cfund) as calamity_fund'),
        )
            ->join('tEmployee', 'tEmployee.empid', '=', 'tPayMaster.empid')
            ->where('tPayMaster.pmonth', '=', $details->pay_month_name)
            ->where('tPayMaster.pyear', '=', $details->pay_year)
            ->where('tPayMaster.division', '=', $details->division)
            ->where('tPayMaster.payco', '=', $details->paying_company)
            ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
            ->first();

        if ($premiums_and_contributions->sss_prem > 0) {
            $coa_code = trim($coa_details->ssscont_code);
            $coa_name = trim($coa_details->ssscont_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $premiums_and_contributions->sss_prem,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        if ($premiums_and_contributions->sss_mpf > 0) {
            $coa_code = trim($coa_details->ssscont_code);
            $coa_name = trim($coa_details->ssscont_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $premiums_and_contributions->sss_mpf,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        if ($premiums_and_contributions->philhealth > 0) {
            $coa_code = trim($coa_details->philhealth_code);
            $coa_name = trim($coa_details->philhealth_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $premiums_and_contributions->philhealth,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        if ($premiums_and_contributions->pagibig_premium > 0) {
            $coa_code = trim($coa_details->pagibigcont_code);
            $coa_name = trim($coa_details->pagibigcont_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $premiums_and_contributions->pagibig_premium,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        if ($premiums_and_contributions->ktf_equity > 0) {
            $coa_code = trim($coa_details->ktfequity_code);
            $coa_name = trim($coa_details->ktfequity_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $premiums_and_contributions->ktf_equity,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        if ($premiums_and_contributions->ktf_investor > 0) {
            $coa_code = trim($coa_details->ktfinvestors_code);
            $coa_name = trim($coa_details->ktfinvestors_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $premiums_and_contributions->ktf_investor,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        if ($premiums_and_contributions->calamity_fund > 0) {
            $coa_code = trim($coa_details->calamityfund_code);
            $coa_name = trim($coa_details->calamityfund_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $premiums_and_contributions->calamity_fund,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        //LOANS
        $sss_loan = $this->getLoan($details, [1], 'monthly');

        if ($sss_loan->amt > 0) {
            $coa_code = trim($coa_details->sssloan_code);
            $coa_name = trim($coa_details->sssloan_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $sss_loan->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $ktf_loan = $this->getLoan($details, [2], 'monthly');

        if ($ktf_loan->amt > 0) {
            $coa_code = trim($coa_details->ktfloan_code);
            $coa_name = trim($coa_details->ktfloan_name);


            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $ktf_loan->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $egmpc_lots = $this->getLoan($details, [3], 'monthly');

        if ($egmpc_lots->amt > 0) {
            $coa_code = trim($coa_details->egmpcloan_code);
            $coa_name = trim($coa_details->egmpcloan_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $egmpc_lots->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $hdmf_loan = $this->getLoan($details, [5], 'monthly');

        if ($hdmf_loan->amt > 0) {
            $coa_code = trim($coa_details->pagibigloan_code);
            $coa_name = trim($coa_details->pagibigloan_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $hdmf_loan->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $figlic_loan = $this->getLoan($details, [6], 'monthly');

        if ($figlic_loan->amt > 0) {
            $coa_code = trim($coa_details->figlicloan_code);
            $coa_name = trim($coa_details->figlicloan_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $figlic_loan->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $csbi_loan = $this->getLoan($details, [7], 'monthly');

        if ($csbi_loan->amt > 0) {
            $coa_code = trim($coa_details->csbiloan_code);
            $coa_name = trim($coa_details->csbiloan_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $csbi_loan->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $nhmfc_loan = $this->getLoan($details, [8], 'monthly');

        if ($nhmfc_loan->amt > 0) {
            $coa_code = trim($coa_details->nhmfcloan_code);
            $coa_name = trim($coa_details->nhmfcloan_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $nhmfc_loan->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $epi_loan = $this->getLoan($details, [9], 'monthly');


        if ($epi_loan->amt > 0) {
            $coa_code = trim($coa_details->epi_code);
            $coa_name = trim($coa_details->epi_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $epi_loan->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        //ADVANCES
        $advances = AdvancesHist::select(DB::raw('coalesce(SUM(tAdvancesHist.advdue),0) as amt'))
            ->join('tEmployee', 'tEmployee.empid', '=', 'tAdvancesHist.empid')
            ->where('tAdvancesHist.pmonth', '=', $details->pay_month_name)
            ->where('tAdvancesHist.pyear', '=', $details->pay_year)
            ->where('tEmployee.division', '=', $details->division)
            ->where('tEmployee.payco', '=', $details->paying_company)
            ->where('tAdvancesHist.from_payroll', '=', 1)
            ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
            ->first();

        if ($advances->amt > 0) {
            $coa_code = trim($coa_details->advances_code);
            $coa_name = trim($coa_details->advances_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $advances->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        //INSURANCES
        $flife_group_insurance =  $this->getInsurance($details, [1], 'monthly');

        if ($flife_group_insurance->amt > 0) {
            $coa_code = trim($coa_details->flifegroup_code);
            $coa_name = trim($coa_details->flifegroup_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $flife_group_insurance->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $flife_personal_insurance = $this->getInsurance($details, [2, 9, 10], 'monthly');

        if ($flife_personal_insurance->amt > 0) {
            $coa_code = trim($coa_details->flifepersonal_code);
            $coa_name = trim($coa_details->flifepersonal_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $flife_personal_insurance->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $fcare_insurance = $this->getInsurance($details, [3, 4], 'monthly');

        if ($fcare_insurance->amt > 0) {
            $coa_code = trim($coa_details->fcaregroup_code);
            $coa_name = trim($coa_details->fcaregroup_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $fcare_insurance->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $epi_insurance = $this->getInsurance($details, [5, 8, 11], 'monthly');

        if ($epi_insurance->amt > 0) {
            $coa_code = trim($coa_details->epi_code);
            $coa_name = trim($coa_details->epi_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $epi_insurance->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        //net pay
        $net_pay = PayMaster::select(DB::raw('coalesce(SUM(tPayMaster.net),0) as pay'))
            ->join('tEmployee', 'tEmployee.empid', '=', 'tPayMaster.empid')
            ->where('tPayMaster.pmonth', '=', $details->pay_month_name)
            ->where('tPayMaster.pyear', '=', $details->pay_year)
            ->where('tPayMaster.division', '=', $details->division)
            ->where('tPayMaster.payco', '=', $details->paying_company)
            ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
            ->first();

        if ($net_pay->pay > 0) {

            $netpay_code = "200 1000-01";
            $netpay_name = "ADVANCES FROM EGMPC BAESA";

            if ($details->branch_code == "200" || $details->branch_code == "001" || $details->branch_code == "011") {
                $netpay_code = "200 200";
                $netpay_name = "VOUCHERS PAYABLE";
            } elseif (substr($details->branch_code, 0 == "70", 2)) {
                $netpay_code = "200 600-01";
                $netpay_name = "ADVANCES FROM EGMPC BAESA";
            } elseif ($details->branch_code == "006" || $details->branch_code == "901" || $details->branch_code == "007" || $details->branch_code == "008" || $details->branch_code == "902") {
                $netpay_code = "200 600-01";
                $netpay_name = "ADVANCES FROM EGMPC MAIN";
            } elseif ($details->branch_code == "500") {
                $netpay_code = "200 500-18-01";
                $netpay_name = "DUE TO AFFILIATED COMPANIES-BATANGAS VENTURES";

                $add1 = array(
                    'acctcode' => "100 900-12",
                    'acctname' => "ADVANCES TO AFFILIATE - PRIME LEGACY MOTORS INC",
                    'debit' => 0,
                    'credit' => $net_pay->pay,
                );

                $this->checkIfInserted($details, array_merge($data, $add1));

                $add2 = array(
                    'acctcode' => "200 200",
                    'acctname' => "VOUCHERS PAYABLE",
                    'debit' => 0,
                    'credit' => $net_pay->pay,
                );

                $this->checkIfInserted($details, array_merge($data, $add2));
            }

            $add = array(
                'acctcode' => $netpay_code,
                'acctname' => $netpay_name,
                'debit' => 0,
                'credit' => $net_pay->pay,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }
    }

    public function semisPreDV(object $details)
    {
        $pay_data = SMPayMaster::select('tEmployee.hobby as account_code')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSMPayMaster.empid')
            ->where('tSMPayMaster.pmonth', '=', $details->pay_month_name)
            ->where('tSMPayMaster.pyear', '=', $details->pay_year)
            ->where('tSMPayMaster.division', '=', $details->division)
            ->where('tSMPayMaster.payco', '=', $details->paying_company)
            ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
            ->distinct('tEmployee.hobby')
            ->get();

        foreach ($pay_data as $pay) {
            $account = $pay->account_code;
            $spacer = strpos($account, " ");
            $length = $spacer + 4;
            $account_code = substr($account, 0, $length);
            $account_name = "SALARIES AND WAGES";
            $overtime_account_name = "SALARIES AND WAGES - OVERTIME";

            $description = trim($details->monthly) . " " . $details->pay_month_name . "-" . $details->pay_year . " [" . $details->paying_company . "-" . $details->division . " (SEMI-MONTHLY)]";

            $data = array(
                'brcode' => $details->branch_code,
                'payfrom' => $details->start_period,
                'payto' => $details->end_period,
                'payco' =>  $details->paying_company,
                'division' =>  $details->division,
                'level1' =>  $details->level_1,
                'level2' =>  $details->level_2,
                'description' => $description,
                'payfreq' => 'SEMI-MONTHLY',
            );

            $overtime = SMPayMaster::select(DB::raw('coalesce(SUM(tSMPayMaster.ot+tSMPayMaster.nd),0) as pay'))
                ->join('tEmployee', 'tEmployee.empid', '=', 'tSMPayMaster.empid')
                ->where('tSMPayMaster.pmonth', '=', $details->pay_month_name)
                ->where('tSMPayMaster.pyear', '=', $details->pay_year)
                ->where('tSMPayMaster.division', '=', $details->division)
                ->where('tSMPayMaster.payco', '=', $details->paying_company)
                ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
                ->whereRaw("left(tEmployee.hobby,$length)='$account_code'")
                ->first();

            $adjustment = $this->getAdjustments($details, [1], $account_code, 'semi');

            $total_ot_pay = floatval($overtime->pay) + floatval($adjustment->pay);

            if ($total_ot_pay > 0) {

                $otcode_length = strpos($account_code, " ");
                $main_code = substr($account_code, 0, $otcode_length);

                $acc = LBCoa::select('acctcode as account_code')
                    ->whereRaw("left(acctcode,$otcode_length)='$main_code'")
                    ->where('eg_group', '=', $details->coa_source)
                    ->where('acctname', '=', $overtime_account_name)
                    ->first();

                //overtime data
                $add = array(
                    'acctcode' => $acc?->account_code ? $acc->account_code : ' ',
                    'acctname' => $overtime_account_name,
                    'debit' => $total_ot_pay,
                    'credit' => 0,
                );

                $this->checkIfInserted($details, array_merge($data, $add));
            }

            $acct_for_incentive = $account_code;

            if ($details->coa_source == "CHAPELS" && $acct_for_incentive == "500 100") {
                $acct_for_incentive = "500 100-02";
            }

            $incentive = $this->getAdjustments($details, [21], $acct_for_incentive, 'semi');

            if ($incentive->pay > 0) {

                $otcode_length = strpos($account_code, " ");
                $main_code = substr($account_code, 0, $otcode_length);

                //incentive data
                $add = array(
                    'acctcode' => $acct_for_incentive,
                    'acctname' => "SPECIAL INCENTIVES-EMBALMER",
                    'debit' => $incentive->pay,
                    'credit' => 0,
                );

                $this->checkIfInserted($details, array_merge($data, $add));
            }

            //GROSS
            $gross = SMPayMaster::select(DB::raw('coalesce(SUM(tSMPayMaster.gross),0) as pay'))
                ->join('tEmployee', 'tEmployee.empid', '=', 'tSMPayMaster.empid')
                ->where('tSMPayMaster.pmonth', '=', $details->pay_month_name)
                ->where('tSMPayMaster.pyear', '=', $details->pay_year)
                ->where('tSMPayMaster.division', '=', $details->division)
                ->where('tSMPayMaster.payco', '=', $details->paying_company)
                ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
                ->whereRaw("left(tEmployee.hobby,$length)='$account_code'")
                ->first();

            $account_code_for_chapels = $account_code;

            if ($gross->pay > 0) {
                if ($details->coa_source == "CHAPELS" && $account_code == "500 100") {
                    $account_code_for_chapels = "500 100-02";
                }
                //gross less overtime
                $total_gross = (floatval($gross->pay) - (floatval($total_ot_pay) + floatval($incentive->pay)));

                $add = array(
                    'acctcode' => $account_code_for_chapels,
                    'acctname' => $account_name,
                    'debit' => $total_gross,
                    'credit' => 0,
                );

                $this->checkIfInserted($details, array_merge($data, $add));
            }

            //STAFF BENEFITS
            $staff_benefits = SMPayMaster::select(DB::raw('coalesce(SUM(zxbsamt.gross),0) as pay'))
                ->join('tEmployee', 'tEmployee.empid', '=', 'tSMPayMaster.empid')
                ->join('zxbsamt', 'zxbsamt.empid', '=', 'tSMPayMaster.empid')
                ->where('tSMPayMaster.pmonth', '=', $details->pay_month_name)
                ->where('tSMPayMaster.pyear', '=', $details->pay_year)
                ->where('tSMPayMaster.division', '=', $details->division)
                ->where('tSMPayMaster.payco', '=', $details->paying_company)
                ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
                ->whereRaw("left(tEmployee.hobby,$length)='$account_code'")
                ->first();

            if ($staff_benefits->pay > 0) {

                $staff_account_code = substr($account_code, 0, $length) . " 130";
                $staff_account_name = "STAFF BENEFITS";
                //gross less overtime
                $total_amount = (floatval($staff_benefits->pay));

                $add = array(
                    'acctcode' => $staff_account_code,
                    'acctname' => $staff_account_name,
                    'debit' => $total_amount,
                    'credit' => 0,
                );

                $this->checkIfInserted($details, array_merge($data, $add));
            }

            //VL/SL CONVERSION
            $leave_conversion = $this->getAdjustments($details, [8, 9], $account_code, 'semi');

            if ($leave_conversion->pay > 0) {
                $leave_conversion_code = substr($account_code, 0, $length) . " 120-02";
                $leave_conversion_name = "SALARIES AND WAGES - VL/SL CONVERSION";
                //gross less overtime
                $total_amount = (floatval($leave_conversion->pay));

                $add = array(
                    'acctcode' => $leave_conversion_code,
                    'acctname' => $leave_conversion_name,
                    'debit' => $total_amount,
                    'credit' => 0,
                );

                $this->checkIfInserted($details, array_merge($data, $add));
            }
        }

        //tax, loans and contributions
        $coa_details = LBPreDVEntry::where('COAGROUP', '=', $details->coa_source)
            ->first();

        //TAXES
        $wtax = SMPayMaster::select(DB::raw('SUM(tSMPayMaster.tax) as pay'))
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSMPayMaster.empid')
            ->where('tSMPayMaster.pmonth', '=', $details->pay_month_name)
            ->where('tSMPayMaster.pyear', '=', $details->pay_year)
            ->where('tSMPayMaster.division', '=', $details->division)
            ->where('tSMPayMaster.payco', '=', $details->paying_company)
            ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
            ->where("tSMPayMaster.tax", '>', 0)
            ->first();

        $withholding_tax_total = floatval($wtax->pay);

        if ($withholding_tax_total) {

            $coa_code = trim($coa_details->withholdingtax_code);
            $coa_name = trim($coa_details->withholdingtax_name);

            // data
            $total = $withholding_tax_total < 0 ? ($withholding_tax_total * -1) : $withholding_tax_total;

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $total,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        //CONTRI
        $premiums_and_contributions = SMPayMaster::select(
            DB::raw('SUM(coalesce(tSMPayMaster.ssscont,0)) as sss_mpf'),
            DB::raw('SUM(coalesce(tSMPayMaster.medcont,0)) as philhealth'),
            DB::raw('SUM(coalesce(tSMPayMaster.hdmfcont,0)) as pagibig_premium'),
            DB::raw('SUM(coalesce(tSMPayMaster.ktfequity,0)) as ktf_equity'),
            DB::raw('SUM(coalesce(tSMPayMaster.ktf_investor,0)) as ktf_investor'),
            DB::raw('SUM(coalesce(tSMPayMaster.cfund,0)) as calamity_fund'),
        )
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSMPayMaster.empid')
            ->where('tSMPayMaster.pmonth', '=', $details->pay_month_name)
            ->where('tSMPayMaster.pyear', '=', $details->pay_year)
            ->where('tSMPayMaster.division', '=', $details->division)
            ->where('tSMPayMaster.payco', '=', $details->paying_company)
            ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
            ->first();

        if ($premiums_and_contributions->sss_mpf > 0) {
            $coa_code = trim($coa_details->ssscont_code);
            $coa_name = trim($coa_details->ssscont_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $premiums_and_contributions->sss_mpf,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        if ($premiums_and_contributions->philhealth > 0) {
            $coa_code = trim($coa_details->philhealth_code);
            $coa_name = trim($coa_details->philhealth_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $premiums_and_contributions->philhealth,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        if ($premiums_and_contributions->pagibig_premium > 0) {
            $coa_code = trim($coa_details->pagibigcont_code);
            $coa_name = trim($coa_details->pagibigcont_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $premiums_and_contributions->pagibig_premium,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        if ($premiums_and_contributions->ktf_equity > 0) {
            $coa_code = trim($coa_details->ktfequity_code);
            $coa_name = trim($coa_details->ktfequity_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $premiums_and_contributions->ktf_equity,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        if ($premiums_and_contributions->ktf_investor > 0) {
            $coa_code = trim($coa_details->ktfinvestors_code);
            $coa_name = trim($coa_details->ktfinvestors_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $premiums_and_contributions->ktf_investor,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        if ($premiums_and_contributions->calamity_fund > 0) {
            $coa_code = trim($coa_details->calamityfund_code);
            $coa_name = trim($coa_details->calamityfund_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $premiums_and_contributions->calamity_fund,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        //LOANS
        $sss_loan = $this->getLoan($details, [1], 'semi');

        if ($sss_loan->amt > 0) {
            $coa_code = trim($coa_details->sssloan_code);
            $coa_name = trim($coa_details->sssloan_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $sss_loan->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $ktf_loan = $this->getLoan($details, [2], 'semi');

        if ($ktf_loan->amt > 0) {
            $coa_code = trim($coa_details->ktfloan_code);
            $coa_name = trim($coa_details->ktfloan_name);


            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $ktf_loan->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $egmpc_lots = $this->getLoan($details, [3], 'semi');

        if ($egmpc_lots->amt > 0) {
            $coa_code = trim($coa_details->egmpcloan_code);
            $coa_name = trim($coa_details->egmpcloan_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $egmpc_lots->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $hdmf_loan = $this->getLoan($details, [5], 'semi');

        if ($hdmf_loan->amt > 0) {
            $coa_code = trim($coa_details->pagibigloan_code);
            $coa_name = trim($coa_details->pagibigloan_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $hdmf_loan->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $figlic_loan = $this->getLoan($details, [6], 'semi');

        if ($figlic_loan->amt > 0) {
            $coa_code = trim($coa_details->figlicloan_code);
            $coa_name = trim($coa_details->figlicloan_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $figlic_loan->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $csbi_loan = $this->getLoan($details, [7], 'semi');

        if ($csbi_loan->amt > 0) {
            $coa_code = trim($coa_details->csbiloan_code);
            $coa_name = trim($coa_details->csbiloan_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $csbi_loan->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $nhmfc_loan = $this->getLoan($details, [8], 'semi');

        if ($nhmfc_loan->amt > 0) {
            $coa_code = trim($coa_details->nhmfcloan_code);
            $coa_name = trim($coa_details->nhmfcloan_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $nhmfc_loan->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        //ADVANCES
        $advances = SMAdvancesHist::select(DB::raw('coalesce(SUM(tSMAdvanceHist.advpay),0) as amt'))
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSMAdvanceHist.empid')
            ->where('tSMAdvanceHist.pmonth', '=', $details->pay_month_name)
            ->where('tSMAdvanceHist.pyear', '=', $details->pay_year)
            ->where('tEmployee.division', '=', $details->division)
            ->where('tEmployee.payco', '=', $details->paying_company)
            ->where('tSMAdvanceHist.from_payroll', '=', 1)
            ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
            ->first();

        if ($advances->amt > 0) {
            $coa_code = trim($coa_details->advances_code);
            $coa_name = trim($coa_details->advances_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $advances->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        //INSURANCES
        $flife_group_insurance = $this->getInsurance($details, [1], 'semi');

        if ($flife_group_insurance->amt > 0) {
            $coa_code = trim($coa_details->flifegroup_code);
            $coa_name = trim($coa_details->flifegroup_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $flife_group_insurance->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $flife_personal_insurance = $this->getInsurance($details, [2, 9, 10], 'semi');

        if ($flife_personal_insurance->amt > 0) {
            $coa_code = trim($coa_details->flifepersonal_code);
            $coa_name = trim($coa_details->flifepersonal_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $flife_personal_insurance->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $fcare_insurance = $this->getInsurance($details, [3, 4], 'semi');

        if ($fcare_insurance->amt > 0) {
            $coa_code = trim($coa_details->fcaregroup_code);
            $coa_name = trim($coa_details->fcaregroup_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $fcare_insurance->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        $epi_insurance = $this->getInsurance($details, [5, 8, 11], 'semi');

        if ($epi_insurance->amt > 0) {
            $coa_code = trim($coa_details->epi_code);
            $coa_name = trim($coa_details->epi_name);

            $add = array(
                'acctcode' => $coa_code,
                'acctname' => $coa_name,
                'debit' => 0,
                'credit' => $epi_insurance->amt,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }

        //net pay
        $net_pay = SMPayMaster::select(DB::raw('coalesce(SUM(tSMPayMaster.netpay),0) as pay'))
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSMPayMaster.empid')
            ->where('tSMPayMaster.pmonth', '=', $details->pay_month_name)
            ->where('tSMPayMaster.pyear', '=', $details->pay_year)
            ->where('tSMPayMaster.division', '=', $details->division)
            ->where('tSMPayMaster.payco', '=', $details->paying_company)
            ->whereBetween('tEmployee.levelid', [$details->level_1, $details->level_2])
            ->first();

        if ($net_pay->pay > 0) {

            $netpay_code = "200 1000-01";
            $netpay_name = "ADVANCES FROM EGMPC BAESA";

            if ($details->branch_code == "200" || $details->branch_code == "001" || $details->branch_code == "011") {
                $netpay_code = "200 200";
                $netpay_name = "VOUCHERS PAYABLE";
            } elseif (substr($details->branch_code, 0 == "70", 2)) {
                $netpay_code = "200 600-01";
                $netpay_name = "ADVANCES FROM EGMPC BAESA";
            } elseif ($details->branch_code == "006" || $details->branch_code == "901" || $details->branch_code == "007" || $details->branch_code == "008" || $details->branch_code == "902") {
                $netpay_code = "200 600-01";
                $netpay_name = "ADVANCES FROM EGMPC MAIN";
            } elseif ($details->branch_code == "500") {
                $netpay_code = "200 500-18-01";
                $netpay_name = "DUE TO AFFILIATED COMPANIES-BATANGAS VENTURES";

                $add1 = array(
                    'acctcode' => "100 900-12",
                    'acctname' => "ADVANCES TO AFFILIATE - PRIME LEGACY MOTORS INC",
                    'debit' => 0,
                    'credit' => $net_pay->pay,
                );

                $this->checkIfInserted($details, array_merge($data, $add1));

                $add2 = array(
                    'acctcode' => "200 200",
                    'acctname' => "VOUCHERS PAYABLE",
                    'debit' => 0,
                    'credit' => $net_pay->pay,
                );

                $this->checkIfInserted($details, array_merge($data, $add2));
            }

            $add = array(
                'acctcode' => $netpay_code,
                'acctname' => $netpay_name,
                'debit' => 0,
                'credit' => $net_pay->pay,
            );

            $this->checkIfInserted($details, array_merge($data, $add));
        }
    }

    public function checkIfInserted(object $details, array $data)
    {
        $is_existing = DVPayData::select('brcode')
            ->where('brcode', '=', $data['brcode'])
            ->where('payfrom', '=', $details->start_period)
            ->where('payto', '=', $details->end_period)
            ->where('acctcode', '=', $data['acctcode'])
            ->where('acctname', '=', $data['acctname'])
            ->where('level1', '=', $data['level1'])
            ->where('level2', '=', $data['level2'])
            ->where('payco', '=', $data['payco'])
            ->where('payfreq', '=', $data['payfreq'])
            ->first();

        if (empty($is_existing)) {
            DVPayData::create($data);
        }
    }

    public function getAdjustments($details, $adj_id, $account_code, $pay_freq)
    {
        $table_cols = (array) [
            'monthly' => ['table' => 'tAdjustment', 'col' => 'amt'],
            'semi' => ['table' => 'tSMAdj', 'col' => 'amt'],
        ];

        $data = DB::connection('sqlsrv')
            ->table($table_cols[$pay_freq]['table'] . ' as a')
            ->select(DB::raw('coalesce(SUM(' . $table_cols[$pay_freq]['col'] . '),0) as pay'))
            ->join('tEmployee as b', 'b.empid', '=', 'a.empid')
            ->where('a.pmonth', '=', $details->pay_month_name)
            ->where('a.pyear', '=', $details->pay_year)
            ->where('b.division', '=', $details->division)
            ->where('b.hobby', '=', $account_code)
            ->whereIn('a.adjid', $adj_id)
            ->where('b.payco', '=', $details->paying_company)
            ->first();

        return $data;
    }

    public function getInsurance($details, $ins_id, $pay_freq)
    {
        $table_cols = (array) [
            'monthly' => ['table' => 'tinsuranceHist', 'col' => 'premamt'],
            'semi' => ['table' => 'tSMInsuranceHist', 'col' => 'halfamt'],
        ];

        $data = DB::connection('sqlsrv')
            ->table($table_cols[$pay_freq]['table'] . ' as a')
            ->select(DB::raw('coalesce(SUM(a.' . $table_cols[$pay_freq]['col'] . '),0) as amt'))
            ->join('tEmployee as b', 'b.empid', '=', 'a.empid')
            ->where('a.pmonth', '=', $details->pay_month_name)
            ->where('a.pyear', '=', $details->pay_year)
            ->where('b.division', '=', $details->division)
            ->where('b.payco', '=', $details->paying_company)
            ->whereBetween('b.levelid', [$details->level_1, $details->level_2])
            ->whereIn('a.InsID', $ins_id)
            ->first();

        return $data;
    }

    public function getLoan($details, $loan_id, $pay_freq)
    {
        $table_cols = (array) [
            'monthly' => ['table' => 'tLoanHist', 'col' => 'loanamt'],
            'semi' => ['table' => 'tsmLoanHist', 'col' => 'loanpay'],
        ];

        $data = DB::connection('sqlsrv')
            ->table($table_cols[$pay_freq]['table'] . ' as a')
            ->select(DB::raw('coalesce(SUM(a.' . $table_cols[$pay_freq]['col'] . '),0) as amt'))
            ->join('tEmployee as b', 'b.empid', '=', 'a.empid')
            ->where('a.pmonth', '=', $details->pay_month_name)
            ->where('a.pyear', '=', $details->pay_year)
            ->where('b.division', '=', $details->division)
            ->where('b.payco', '=', $details->paying_company)
            ->whereBetween('b.levelid', [$details->level_1, $details->level_2])
            ->where('a.from_payroll', '=', 1)
            ->whereIn('a.ltypeid', $loan_id)
            ->first();

        return $data;
    }

    public function updateDVPayData(object $details)
    {
        DVPayData::where('payfrom', '=', $details->start_period)
            ->where('payto', '=', $details->end_period)
            ->where('brcode', '=', $details->branch_code)
            ->where('division', '=', $details->division)
            ->where('payco', '=', $details->paying_company)
            ->update(['remarks' => 'PAYROLL']);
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
