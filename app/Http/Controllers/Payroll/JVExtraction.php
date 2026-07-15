<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Helper\Utilities;
use App\Models\Libraries\BranchLibrary;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JVExtraction extends Controller
{
    public function extractRemittance($year, $month, $premium, $UserID)
    {
        set_time_limit(0);
        $helper = new Utilities();

        $details = (object) [
            'year' => $year,
            'month' => DateTime::createFromFormat('!m', $month)->format('F'),
            'premium' => $premium,
        ];

        $signatories = (object) [
            'prepared' => $helper->getEmployeeDetails($UserID),
        ];

        $final_array = array();

        $divisions = $this->getDivisions();

        foreach ($divisions as $dv) {
            $details->division = $dv->BrLoc;

            $monthly = $this->extractPremiums($details, 'monthly')->toArray();
            $semi = $this->extractPremiums($details, 'semi')->toArray();

            $combined_data = array_merge($monthly, $semi);

            $combinedPremiums = $this->combineAndSumPremiums($combined_data);

            if (count($combinedPremiums) > 0) {
                array_push($final_array, ['division' => $dv->BrLoc, 'data' => $combinedPremiums]);
            }
        }

        $pdf = Pdf::loadView('JV.print_jv', ['data' => $final_array, 'details' => $details, 'signatories' => $signatories])->setPaper('letter', 'portrait');
        return $pdf->stream('JV_Remittances_FOR_' . $details->month . '_' . $year . ".pdf");
    }


    public function combineAndSumPremiums($combined_data)
    {
        $combined = [];

        foreach ($combined_data as $item) {

            $hobby = trim($item->hobby);
            if (!isset($combined[$hobby])) {
                $combined[$hobby] = [
                    'hobby' => $hobby,
                    'premium_sum' => 0
                ];
            }

            $combined[$hobby]['premium_sum'] += (float) $item->premium_sum;
        }

        return array_values($combined);
    }

    public function getDivisions()
    {
        $division = BranchLibrary::select('BrLoc')
            ->orderBy('BrCode')
            ->get();

        return $division;
    }

    public function extractPremiums(object $details, $pay_freq)
    {
        $db_columns = (array)
        [
            'monthly' => (array) ['SSS' => 'sssprem', 'PHealth' => 'pagprem', 'Pagibig' => 'pagprem', 'table' => 'tPayMaster'],
            'semi' => (array) ['SSS' => 'ssscont', 'PHealth' => 'medcont', 'Pagibig' => 'hdmfcont', 'table' => 'tSMPayMaster'],
        ];

        $results = DB::connection('sqlsrv')
            ->table($db_columns[$pay_freq]['table'] . ' as a')
            ->leftJoin('temployee as b', 'a.empid', '=', 'b.empid')
            ->select(DB::raw("REPLACE(RTRIM(b.hobby), CHAR(160), '') as hobby"), DB::raw("SUM(a." . $db_columns[$pay_freq][$details->premium] . ") as premium_sum"))
            ->where('a.pmonth', $details->month)
            ->where('a.pyear', $details->year)
            ->where('a.division', $details->division)
            ->groupBy(DB::raw("REPLACE(RTRIM(b.hobby), CHAR(160), '')"))
            ->having(DB::raw("SUM(a." . $db_columns[$pay_freq][$details->premium] . ")"), '>', 0)
            ->orderBy(DB::raw("REPLACE(RTRIM(b.hobby), CHAR(160), '')"))
            ->get();

        return $results;
    }
}
