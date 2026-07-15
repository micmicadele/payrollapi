<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\FinanceModels\Remittance;
use App\Models\Libraries\SSSLibrary;
use App\Models\Libraries\SSSMPFLibrary;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\SMPayMaster;
use App\Models\PayrollExtraction\tEmployee;
use DateTime;
use Illuminate\Http\Request;
use PDO;

class RemittancesExtraction extends Controller
{
    //

    public function extract(Request $request)
    {
        //time limit for maximum execution time set to none
        set_time_limit(0);
        //set default timezone


        $pay_month_name = DateTime::createFromFormat('!m', $request->pay_month)->format('F');
        $pay_year = $request->pay_year;


        $details = (object) [
            'typeofremit' => $request->typeofremit,
            'pay_year' => $pay_year,
            'pay_month' => $pay_month_name,
        ];

        if ($request->typeofremit == 'HDMF Contribution') {
            $this->extractPagibig($details);
        } elseif ($request->typeofremit == 'SSS Contribution') {
            $this->extractSSS($details);
        } elseif ($request->typeofremit == 'PHILHEALTH Contribution') {
            $this->extractPhilhealth($details);
        }

        return  response()->json(['message' => $request->typeofremit . ' has been successfully extracted!'], 200);
    }


    public function extractPagibig(object $details)
    {
        //check if there is posted data
        $is_posted = $this->checkIfPosted($details);

        if (!empty($is_posted)) {
            return  response()->json(['message' => 'HDMF Remittances are already posted!', 'data' => $is_posted], 200);
        }

        //delete unposted data and re compute
        $this->deleteData($details);

        //monthlies
        $monthlies = $this->monthliesData($details);

        foreach ($monthlies as $data) {
            $code = trim($data->account_code);
            $space = strpos($code, " ");
            $length = $space + 4;
            $account_code = substr($code, 0, $length);

            $empid = is_null($data->empid) ? 0 : trim($data->empid);
            $name = is_null($data->wname) ? '' : trim($data->wname);
            $mp2 = is_null($data->pagibigmp2) ? 0 : trim($data->pagibigmp2);
            $premium =     is_null($data->pagprem) ? 0 : trim($data->pagprem);
            $contribution = $premium - $mp2;
            $included = 1;
            $gov_id = is_null($data->HdmfNo) ? '' : trim($data->HdmfNo);
            $paying_company = is_null($data->payco) ? '' : trim($data->payco);
            $division = is_null($data->division) ? '' : trim($data->division);
            $pay_freq = is_null($data->payfreq) ? '' : trim($data->payfreq);

            $remittance_details = (array) [
                'EmpId' => $empid,
                'wName' => $name,
                'Division' => $division,
                'PayCo' => $paying_company,
                'PayFreq' => $pay_freq,
                'EE' => $contribution,
                'ER' => $contribution,
                'PayFrom' => $details->start_period,
                'PayTo' => $details->end_period,
                'Included' => $included,
                'TypeOfRemit' => $details->typeofremit,
                'GovtId' => $gov_id,
                'costcenter' => $account_code,
                'pagibigmp2' => $mp2,
            ];

            Remittance::create($remittance_details);
        }

        //semi monthlies
        $semi_monthlies = $this->semisData($details);


        foreach ($semi_monthlies as $data) {
            $code = trim($data->account_code);
            $space = strpos($code, " ");
            $length = $space + 4;
            $account_code = substr($code, 0, $length);

            $empid = is_null($data->empid) ? 0 : trim($data->empid);
            $name = is_null($data->wname) ? '' : trim($data->wname);
            $mp2 = is_null($data->pagibigmp2) ? 0 : trim($data->pagibigmp2);
            $premium = is_null($data->pagprem) ? 0 : trim($data->pagprem);
            $contribution = $premium - $mp2;
            $included = 1;
            $gov_id = is_null($data->HdmfNo) ? '' : trim($data->HdmfNo);
            $paying_company = is_null($data->payco) ? '' : trim($data->payco);
            $division = is_null($data->division) ? '' : trim($data->division);
            $pay_freq = is_null($data->payfreq) ? '' : trim($data->payfreq);

            $remittance_details = (array) [
                'EmpId' => $empid,
                'wName' => $name,
                'Division' => $division,
                'PayCo' => $paying_company,
                'PayFreq' => $pay_freq,
                'EE' => $contribution,
                'ER' => $contribution,
                'PayFrom' => $details->start_period,
                'PayTo' => $details->end_period,
                'Included' => $included,
                'TypeOfRemit' => $details->typeofremit,
                'GovtId' => $gov_id,
                'costcenter' => $account_code,
                'pagibigmp2' => $mp2,
            ];

            Remittance::create($remittance_details);
        }
        //not in payroll

        $not_in_payroll = $this->notInPayroll($details);

        foreach ($not_in_payroll as $data) {
            $code = trim($data->account_code);
            $space = strpos($code, " ");
            $length = $space + 4;
            $account_code = substr($code, 0, $length);

            $empid = is_null($data->empid) ? 0 : trim($data->empid);
            $name = is_null($data->wname) ? '' : trim($data->wname);
            $mp2 = is_null($data->pagibigmp2) ? 0 : trim($data->pagibigmp2);
            $premium =     is_null($data->pagprem) ? 0 : trim($data->pagprem);
            $contribution = $premium - $mp2;
            $included = 1;
            $gov_id = is_null($data->HdmfNo) ? '' : trim($data->HdmfNo);
            $paying_company = is_null($data->payco) ? '' : trim($data->payco);
            $division = is_null($data->division) ? '' : trim($data->division);
            $pay_freq = is_null($data->payfreq) ? '' : trim($data->payfreq);

            $remittance_details = (array) [
                'EmpId' => $empid,
                'wName' => $name,
                'Division' => $division,
                'PayCo' => $paying_company,
                'PayFreq' => $pay_freq,
                'EE' => $contribution,
                'ER' => $contribution,
                'PayFrom' => $details->start_period,
                'PayTo' => $details->end_period,
                'Included' => $included,
                'TypeOfRemit' => $details->typeofremit,
                'GovtId' => $gov_id,
                'costcenter' => $account_code,
                'pagibigmp2' => $mp2,
            ];

            Remittance::create($remittance_details);
        }
    }


    public function extractSSS(object $details)
    {
        //check if there is posted data
        $is_posted = $this->checkIfPosted($details);

        if (!empty($is_posted)) {
            return  response()->json(['message' => 'SSS Remittances are already posted!', 'data' => $is_posted], 200);
        }

        //delete unposted data and re compute
        $this->deleteData($details);

        //monthlies
        $monthlies = $this->monthliesData($details);

        foreach ($monthlies as $data) {
            $code = trim($data->account_code);
            $space = strpos($code, " ");
            $length = $space + 4;
            $account_code = substr($code, 0, $length);

            $empid = is_null($data->empid) ? 0 : trim($data->empid);
            $name = is_null($data->wname) ? '' : trim($data->wname);
            $ee = is_null($data->sssprem) ? 0 : floatval($data->sssprem);
            $er = is_null($data->ercon) ? 0 : floatval($data->ercon);
            $mpf = is_null($data->sssmpf) ? 0 : floatval($data->sssmpf);
            $ec = is_null($data->erec) ? 0 : floatval($data->erec);
            $included = 1;
            $gov_id = is_null($data->sssno) ? '' : trim($data->sssno);
            $paying_company = is_null($data->payco) ? '' : trim($data->payco);
            $division = is_null($data->division) ? '' : trim($data->division);
            $pay_freq = is_null($data->payfreq) ? '' : trim($data->payfreq);

            $SSSMPF = SSSMPFLibrary::select('ER', 'TOTAL')
                ->where('ee', '=', $mpf)
                ->first();

            $mpfer = is_null($SSSMPF->ER) ? 0 : floatval($SSSMPF->ER);

            $mpftotal = is_null($SSSMPF->TOTAL) ? 0 : floatval($SSSMPF->TOTAL);

            $remittance_details = (array) [
                'EmpId' => $empid,
                'wName' => $name,
                'Division' => $division,
                'PayCo' => $paying_company,
                'PayFreq' => $pay_freq,
                'EE' => $ee,
                'ER' => $er,
                'ec' => $ec,
                'PayFrom' => $details->start_period,
                'PayTo' => $details->end_period,
                'Included' => $included,
                'TypeOfRemit' => $details->typeofremit,
                'GovtId' => $gov_id,
                'costcenter' => $account_code,
                'eempf' => $mpf,
                'ermpf' => $mpfer,
                'totalmpf' => $mpftotal,
            ];

            Remittance::create($remittance_details);
        }

        //semi monthlies
        $semi_monthlies = $this->semisData($details);

        foreach ($semi_monthlies as $data) {
            $code = trim($data->account_code);
            $space = strpos($code, " ");
            $length = $space + 4;
            $account_code = substr($code, 0, $length);

            $empid = is_null($data->empid) ? 0 : trim($data->empid);
            $name = is_null($data->wname) ? '' : trim($data->wname);
            $ee = is_null($data->ssscont) ? 0 : floatval($data->ssscont);
            $mpf = is_null($data->sssmpf) ? 0 : floatval($data->sssmpf);
            $included = 1;
            $gov_id = is_null($data->sssno) ? '' : trim($data->sssno);
            $paying_company = is_null($data->payco) ? '' : trim($data->payco);
            $division = is_null($data->division) ? '' : trim($data->division);
            $pay_freq = is_null($data->payfreq) ? '' : trim($data->payfreq);

            $SSS = SSSLibrary::select('ERCON', 'EREC')
                ->where('eecon', '=', $ee)
                ->first();

            $er = is_null($SSS->ERCON) ? 0 : floatval($SSS->EREC);
            $ec = is_null($SSS->ERCON) ? 0 : floatval($SSS->EREC);

            $SSSMPF = SSSMPFLibrary::select('ER', 'TOTAL')
                ->where('ee', '=', $mpf)
                ->first();

            $mpfer = is_null($SSSMPF->ER) ? 0 : floatval($SSSMPF->ER);
            $mpftotal = is_null($SSSMPF->TOTAL) ? 0 : floatval($SSSMPF->TOTAL);

            $remittance_details = (array) [
                'EmpId' => $empid,
                'wName' => $name,
                'Division' => $division,
                'PayCo' => $paying_company,
                'PayFreq' => $pay_freq,
                'EE' => $ee,
                'ER' => $er,
                'ec' => $ec,
                'PayFrom' => $details->start_period,
                'PayTo' => $details->end_period,
                'Included' => $included,
                'TypeOfRemit' => $details->typeofremit,
                'GovtId' => $gov_id,
                'costcenter' => $account_code,
                'eempf' => $mpf,
                'ermpf' => $mpfer,
                'totalmpf' => $mpftotal,
            ];

            Remittance::create($remittance_details);
        }

        //not in payroll
        $not_in_payroll = $this->notInPayroll($details);

        foreach ($not_in_payroll as $data) {
            $code = trim($data->account_code);
            $space = strpos($code, " ");
            $length = $space + 4;
            $account_code = substr($code, 0, $length);

            $empid = is_null($data->empid) ? 0 : trim($data->empid);
            $name = is_null($data->wname) ? '' : trim($data->wname);
            $ee = is_null($data->sssprem) ? 0 : floatval($data->sssprem);
            $er = is_null($data->ercon) ? 0 : floatval($data->ercon);
            $mpf = is_null($data->sssmpf) ? 0 : floatval($data->sssmpf);
            $ec = is_null($data->erec) ? 0 : floatval($data->erec);
            $included = 1;
            $gov_id = is_null($data->sssno) ? '' : trim($data->sssno);
            $paying_company = is_null($data->payco) ? '' : trim($data->payco);
            $division = is_null($data->division) ? '' : trim($data->division);
            $pay_freq = is_null($data->payfreq) ? '' : trim($data->payfreq);

            $SSSMPF = SSSMPFLibrary::select('ER', 'TOTAL')
                ->where('ee', '=', $mpf)
                ->first();

            $mpfer = is_null($SSSMPF->ER) ? 0 : floatval($SSSMPF->ER);

            $mpftotal = is_null($SSSMPF->TOTAL) ? 0 : floatval($SSSMPF->TOTAL);

            $remittance_details = (array) [
                'EmpId' => $empid,
                'wName' => $name,
                'Division' => $division,
                'PayCo' => $paying_company,
                'PayFreq' => $pay_freq,
                'EE' => $ee,
                'ER' => $er,
                'ec' => $ec,
                'PayFrom' => $details->start_period,
                'PayTo' => $details->end_period,
                'Included' => $included,
                'TypeOfRemit' => $details->typeofremit,
                'GovtId' => $gov_id,
                'costcenter' => $account_code,
                'eempf' => $mpf,
                'ermpf' => $mpfer,
                'totalmpf' => $mpftotal,
            ];

            Remittance::create($remittance_details);
        }
    }

    public function extractPhilhealth(object $details)
    {
        $is_posted = $this->checkIfPosted($details);

        if (!empty($is_posted)) {
            return  response()->json(['message' => 'PHILHEALTH Remittances are already posted!', 'data' => $is_posted], 200);
        }

        //delete unposted data and re compute
        $this->deleteData($details);
        //monthlies
        $monthlies = $this->monthliesData($details);
        foreach ($monthlies as $data) {
            $code = trim($data->account_code);
            $space = strpos($code, " ");
            $length = $space + 4;
            $account_code = substr($code, 0, $length);

            $empid = is_null($data->empid) ? 0 : trim($data->empid);
            $name = is_null($data->wname) ? '' : trim($data->wname);
            $ee = is_null($data->phealth) ? 0 : floatval($data->phealth);
            $er = is_null($data->phealth) ? 0 : floatval($data->phealth);

            $included = 1;
            $gov_id = is_null($data->PhilHealthId) ? trim($data->sssno) : trim($data->PhilHealthId);
            $paying_company = is_null($data->payco) ? '' : trim($data->payco);
            $division = is_null($data->division) ? '' : trim($data->division);
            $pay_freq = is_null($data->payfreq) ? '' : trim($data->payfreq);




            $remittance_details = (array) [
                'EmpId' => $empid,
                'wName' => $name,
                'Division' => $division,
                'PayCo' => $paying_company,
                'PayFreq' => $pay_freq,
                'EE' => $ee,
                'ER' => $er,
                'PayFrom' => $details->start_period,
                'PayTo' => $details->end_period,
                'Included' => $included,
                'TypeOfRemit' => $details->typeofremit,
                'GovtId' => $gov_id,
                'costcenter' => $account_code,
            ];

            Remittance::create($remittance_details);
        }
        //semi monthlies
        $semi_monthlies = $this->semisData($details);
        foreach ($semi_monthlies as $data) {
            $code = trim($data->account_code);
            $space = strpos($code, " ");
            $length = $space + 4;
            $account_code = substr($code, 0, $length);

            $empid = is_null($data->empid) ? 0 : trim($data->empid);
            $name = is_null($data->wname) ? '' : trim($data->wname);
            $ee = is_null($data->medcont) ? 0 : floatval($data->medcont);
            $er = is_null($data->medcont) ? 0 : floatval($data->medcont);

            $included = 1;
            $gov_id = is_null($data->PhilHealthId) ? trim($data->sssno) : trim($data->PhilHealthId);
            $paying_company = is_null($data->payco) ? '' : trim($data->payco);
            $division = is_null($data->division) ? '' : trim($data->division);
            $pay_freq = is_null($data->payfreq) ? '' : trim($data->payfreq);




            $remittance_details = (array) [
                'EmpId' => $empid,
                'wName' => $name,
                'Division' => $division,
                'PayCo' => $paying_company,
                'PayFreq' => $pay_freq,
                'EE' => $ee,
                'ER' => $er,
                'PayFrom' => $details->start_period,
                'PayTo' => $details->end_period,
                'Included' => $included,
                'TypeOfRemit' => $details->typeofremit,
                'GovtId' => $gov_id,
                'costcenter' => $account_code,
            ];

            Remittance::create($remittance_details);
        }
        //not in payroll
        $not_in_payroll = $this->notInPayroll($details);
        foreach ($not_in_payroll as $data) {
            $code = trim($data->account_code);
            $space = strpos($code, " ");
            $length = $space + 4;
            $account_code = substr($code, 0, $length);

            $empid = is_null($data->empid) ? 0 : trim($data->empid);
            $name = is_null($data->wname) ? '' : trim($data->wname);
            $ee = is_null($data->phealth) ? 0 : floatval($data->phealth);
            $er = is_null($data->phealth) ? 0 : floatval($data->phealth);

            $included = 1;
            $gov_id = is_null($data->PhilHealthId) ? trim($data->sssno) : trim($data->PhilHealthId);
            $paying_company = is_null($data->payco) ? '' : trim($data->payco);
            $division = is_null($data->division) ? '' : trim($data->division);
            $pay_freq = is_null($data->payfreq) ? '' : trim($data->payfreq);


            $remittance_details = (array) [
                'EmpId' => $empid,
                'wName' => $name,
                'Division' => $division,
                'PayCo' => $paying_company,
                'PayFreq' => $pay_freq,
                'EE' => $ee,
                'ER' => $er,
                'PayFrom' => $details->start_period,
                'PayTo' => $details->end_period,
                'Included' => $included,
                'TypeOfRemit' => $details->typeofremit,
                'GovtId' => $gov_id,
                'costcenter' => $account_code,
            ];

            Remittance::create($remittance_details);
        }
    }

    public function deleteData(object $details)
    {
        Remittance::where('typeofremit', '=', $details->typeofremit)
            ->where('payfrom', '=', $details->start_period)
            ->where('payto', '=', $details->end_period)
            ->where('posted', '=', 0)
            ->delete();
    }

    public function monthliesData(object $details)
    {
        $data = PayMaster::select('tEmployee.hobby as account_code', 'tPayMaster.*')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tPayMaster.empid')
            ->where('tPayMaster.pmonth', '=', $details->pay_month)
            ->where('tPayMaster.pyear', '=', $details->pay_year)
            ->orderBy('wname', 'asc')
            ->get();

        return $data;
    }

    public function semisData(object $details)
    {
        $data = SMPayMaster::select('tEmployee.hobby as account_code', 'tSMPayMaster.*')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tSMPayMaster.empid')
            ->where('tSMPayMaster.pmonth', '=', $details->pay_month)
            ->where('tSMPayMaster.pyear', '=', $details->pay_year)
            ->orderBy('wname', 'asc')
            ->get();

        return $data;
    }

    public function notInPayroll(object $details)
    {
        $data = tEmployee::select('tEmployee.*', 'tNotInPayMast.*')
            ->join('tNotInPayMast', 'tNotInPayMast.empid', '=', 'tEmployee.empid')
            ->where('tNotInPayMast.pmonth', '=', $details->pay_month)
            ->where('tNotInPayMast.pyear', '=', $details->pay_year)
            ->get();

        return $data;
    }



    public function checkIfPosted(object $details)
    {
        $is_posted = Remittance::where('typeofremit', '=', $details->typeofremit)
            ->where('payfrom', '=', $details->start_period)
            ->where('payto', '=', $details->end_period)
            ->where('posted', '=', 1)
            ->get();

        if (!empty($is_posted)) {
            return $is_posted;
        }
    }

    public function dateRangeHandler($pay_year, $pay_month)
    {
        //define post data
        $pay_year = (int) $pay_year;
        $pay_month = $pay_month;

        //date range (start and end) on chosen month
        $start_period = $pay_year . '-' . $pay_month . '-' . '01';
        $end_period =  date('Y-m-t', strtotime($start_period));

        //return object
        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }
}
