<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\HistoryTracker;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\OTDetails;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinalizeDTR extends Controller
{
    //
    public function fetchSummaryOfAttendance(Request $request)
    {
        //variables for summary
        //set default timezone

        //date handling
        $pay_month_name = DateTime::createFromFormat('!m', $request->pay_month)->format('F');

        //save history of action with date and time and program name (add empid in future)
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'ATTENDANCE EXTRACTION',
            'dateandtime' => date('Y-m-d h:i:s'),
        ]);

        //start of process (check if already extracted);
        $processed_summarized_dtr = $this->fetchExtractedData($request, $pay_month_name);

        if (count($processed_summarized_dtr) > 0) {
            //end process, return already finalized dtr to avoid re extracting which takes awfully long
            return response(['data' => $processed_summarized_dtr], 200);
        } else {

            //hr is not finished in finalizing dtr (optional)
            return response()->json(['message' => 'There are no finalized time logs yet!'], 400);
        }
    }


    public function fetchExtractedData(object $request, $pay_month_name)
    {
        $merged_attendance_and_ot = array();


        //fetch all data included in extraction
        $data = AttendanceSummary::where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $request->pay_year)
            ->where('division', '=', trim($request->division))->orderBy('wname')->get();

        //attach ot details para hindi mahirapan si marvin
        foreach ($data as $ot) {
            $ot_details = OTDetails::where('empid', '=', $ot->empid)->get();

            array_push($merged_attendance_and_ot, ['attendance' => $ot] + ['ot' => $ot_details]);
        }

        return $merged_attendance_and_ot;
    }

    public function getCutOff($year)
    {
        $all_summary = AttendanceSummary::select(
            DB::raw('RTRIM(pmonth) as month'),
            DB::raw('RTRIM(pyear) as year'),
            DB::raw("MONTH(pmonth + '1,1') as month_order"),
            DB::raw('RTRIM(pay_freq) as pay_freq'),
            DB::raw('RTRIM(division) as division')
        )
            ->where('pyear', '=', $year)
            ->distinct()
            ->orderBy('month_order', 'desc')
            ->orderBy('year', 'desc')
            ->orderBy('division', 'asc')
            ->get();

        return response($all_summary, 200);
    }

    public function dateRangeHandler($pay_year, $pay_month)
    {
        //define post data
        $pay_year = (int) $pay_year;
        $pay_month = $pay_month;


        //date range (start and end) on chosen month
        $start_period = $pay_year . '-' . $pay_month . '-' . '01';
        $end_period = date('Y-m-t', strtotime($start_period));

        //return object
        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }
}
