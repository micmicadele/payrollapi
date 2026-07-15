<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Libraries\DefinedGross;
use App\Models\Libraries\PayingCompany;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class WithholdingTaxCtrl extends Controller
{
    //
    public function tableAndColumns()
    {
        return (array) [
            'Monthly' => (array) [
                'table' => 'tPayMaster',
                'columns' => "tPayMaster.division, tPayMaster.payco, SUM(tPayMaster.gross) as GrossIncome, SUM((tPayMaster.ot + tPayMaster.nd)) as OvertimePay, SUM((tPayMaster.pagprem + tPayMaster.sssprem +  tPayMaster.sssmpf + tPayMaster.phealth)) as ToDeductOnGross, SUM(tPayMaster.net) as  TaxableCompensation, SUM(tPayMaster.wtax) as TaxDeducted",
            ],
            'Semi-Monthly' => (array) [
                'table' => 'tSMPayMaster',
                'columns' => "tSMPayMaster.division, tSMPayMaster.payco, SUM(tSMPayMaster.gross) as GrossIncome, SUM((tSMPayMaster.ot + tSMPayMaster.nd)) as OvertimePay, SUM((tSMPayMaster.hdmfcont + tSMPayMaster.ssscont + tSMPayMaster.sssmpf + tSMPayMaster.medcont)) as ToDeductOnGross, SUM(tSMPayMaster.netpay) as TaxableCompensation, SUM(tSMPayMaster.tax) as TaxDeducted",
            ]
        ];
    }

    public function extractWithHoldingTax($params)
    {
        $payFrequency = $this->tableAndColumns();

        $data = array();

        foreach ($payFrequency as $frequency => $details) {
            $table = $details['table'];
            $columns = $details['columns'];

            $payingCompanies = PayingCompany::orderBy('PayCo')
                ->get();

            foreach ($payingCompanies as $payCo) {

                $query = DB::connection('sqlsrv')
                    ->table($table)
                    ->select('division')
                    ->where($table . '.payco', trim($payCo->PayCo));

                if ($params->type == 'monthly') {
                    $query->where('pmonth', $params->pay_month);
                }

                $branchLocations = $query->where('pyear', $params->pay_year)
                    ->orderBy('division', 'asc')
                    ->distinct()
                    ->get();

                foreach ($branchLocations as $branch) {

                    if ($params->type == 'monthly') {
                        $bpayCol = $frequency == 'Monthly'  ? $table . '.bpay' : $table . '.drate';
                    } else {
                        $bpayCol =  'zxBSAmt.BSAmt';
                    }

                    $query = DB::connection('sqlsrv')
                        ->table($table)
                        ->selectRaw("tEmployee.EmpID, CONCAT(RTRIM(tEmployee.Lname), ', ', RTRIM(tEmployee.Fname), ' ', LEFT(tEmployee.Mname,1), '.') as EmpName,CAST(tEmployee.dHired as date) as dateHired, " .  $bpayCol . " as BSAmt, RTRIM(tEmployee.TIN) as TIN, RTRIM(COALESCE(tEmployee.TExempt, '')) as ExempCode, tEmployee.eRem, COALESCE(CAST(tEmployee.separatedate as date), '') as separatedate," . $columns)
                        ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', $table . '.empid')
                        ->leftJoin('zxBSAmt', 'zxBSAmt.EmpID', '=', 'tEmployee.EmpID')
                        ->where($table . '.payco', trim($payCo->PayCo));

                    if ($params->type == 'monthly') {
                        $query->where('pmonth', $params->pay_month);
                    }

                    $pay_data = $query->where('pyear', $params->pay_year)
                        ->where($table . '.division', $branch->division)
                        ->where('tEmployee.esssstat', '!=', 'Inactive')
                        ->where('tEmployee.EmpID', '<', 4000)
                        ->groupBy('tEmployee.EmpID', 'tEmployee.Lname', 'tEmployee.Fname', 'tEmployee.Mname', 'tEmployee.TIN', 'tEmployee.TExempt', $table . '.division', $table . '.payco', 'tEmployee.eRem', 'tEmployee.separatedate', 'tEmployee.dHired', $bpayCol)
                        ->orderBy('tEmployee.Lname', 'asc')
                        ->orderBy($table . '.division', 'asc')
                        ->get();

                    foreach ($pay_data as $pay) {
                        $gross = DefinedGross::select('gross')->where('status', '=', 0)->where('EmpID', '=', $pay->EmpID)->first();

                        if (!empty($gross)) {
                            $pay->GrossIncome = $gross->gross;
                        }
                    }

                    // Inside your loop (where you get $pay_data per division):
                    $key = trim($payCo->PayCo);
                    $division = $branch->division;

                    // Convert all to arrays if they're not yet
                    if (!isset($data[$key][$division])) {
                        $data[$key][$division] = [];
                    }

                    // Append (not merge collection!) to raw array for now
                    $data[$key][$division] = array_merge($data[$key][$division], $pay_data->toArray());
                }
            }
        }

        foreach ($data as $key => $divisions) {
            foreach ($divisions as $division => $records) {
                // Remove duplicates by unique EmpID (or EmpName if that's your key)
                $unique = collect($records)->unique('EmpName'); // or 'EmpName'

                // Sort by EmpName
                $sorted = $unique->sortBy('EmpName')->values();

                // Save it to final data
                $data[$key][$division] = $sorted;
            }
        }

        return $data;
    }

    public function extractWithHoldingTaxForExcel($params)
    {
        $payFrequency = $this->tableAndColumns();

        $data = array();

        foreach ($payFrequency as $frequency => $details) {
            $table = $details['table'];
            $columns = $details['columns'];

            if ($params->type == 'monthly') {
                $bpayCol = $frequency == 'Monthly'  ? $table . '.bpay' : $table . '.drate';
            } else {
                $bpayCol =  'zxBSAmt.BSAmt';
            }

            $query = DB::connection('sqlsrv')
                ->table($table)
                ->selectRaw("CONCAT(RTRIM(tEmployee.Lname), ', ', RTRIM(tEmployee.Fname), ' ', LEFT(tEmployee.Mname,1), '.') as EmpName, CAST(tEmployee.dHired as date) as dateHired, " . $bpayCol . ", RTRIM(tEmployee.TIN) as TIN, RTRIM(COALESCE(tEmployee.TExempt, '')) as ExempCode, tEmployee.eRem, COALESCE(CAST(tEmployee.separatedate as date), '') as separatedate," . $columns)
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', $table . '.empid')
                ->leftJoin('zxBSAmt', 'zxBSAmt.EmpID', '=', 'tEmployee.EmpID');

            if ($params->type == 'monthly') {
                $query->where('pmonth', $params->pay_month);
            }

            $pay_data = $query->where('pyear', $params->pay_year)
                ->where('tEmployee.esssstat', '!=', 'Inactive')
                ->where('tEmployee.EmpID', '<', 4000)
                ->groupBy('tEmployee.Lname', 'tEmployee.Fname', 'tEmployee.Mname', 'tEmployee.TIN', 'tEmployee.TExempt', $table . '.division', $table . '.payco', 'tEmployee.eRem', 'tEmployee.separatedate', 'tEmployee.dHired', $bpayCol)
                ->orderBy('tEmployee.Lname', 'asc')
                ->orderBy($table . '.division', 'asc')
                ->orderBy($table . '.payco', 'asc')
                ->get();

            //spread all data to $data
            $data = array_merge($data, $pay_data->toArray());
        }

        return $data;
    }

    public function extractWtaxReport($pay_month, $pay_year, $type = 'annual', $mode = 'print', $reporttype = 'wtax')
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $header = (object) [
            'pay_month' => $pay_month,
            'pay_year' => $pay_year,
            'type' => $type,
            'reporttype' => $reporttype,
        ];

        if ($pay_month == '' && $pay_year == '') {
            return response()->json(['message' => 'Please indicate correct parameters'], 400);
        }

        if ($mode == 'print') {
            $data = $this->extractWithHoldingTax($header);

            $filenme = $reporttype == 'wtax' ? 'print_wtax_monthly' : 'print_wtax_monthly_remittance';

            $pdf = Pdf::loadView('Reports.WithholdingTax.' . $filenme, ['header' => $header, 'data' => $data])->setPaper('letter', 'landscape');
            return $pdf->stream("WiththoldingTax_" . ($type != 'annual' ? $pay_month : 'ANNUAL') . "_" . $pay_year . "_" . strtoupper($type) . ".pdf");
        }

        $data = $this->extractWithHoldingTaxForExcel($header);

        $filename = "WithholdingTax_" . ($type != 'annual' ? $pay_month : 'ANNUAL') . "_" . $pay_year . "_" . strtoupper($type);

        return response()->json([
            'filename' => $filename,
            'data' => $data
        ]);
    }
}
