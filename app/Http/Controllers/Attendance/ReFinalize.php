<?php

namespace App\Http\Controllers\SummaryOfAttendance;

use App\Http\Controllers\Controller;
use App\Models\HistoryTracker;
use App\Models\PayrollExtraction\AdvancesHist;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\InsuranceHistory;
use App\Models\PayrollExtraction\PayAnalysis;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\ReFinalization;
use App\Models\PayrollExtraction\SMAdvancesHist;
use App\Models\PayrollExtraction\SMPayMaster;
use App\Models\PayrollExtraction\SMtLoanHist;
use App\Models\PayrollExtraction\tLoanHist;
use Illuminate\Http\Request;

class ReFinalize extends Controller
{
    //
    //send request to payroll officer for re finalization
    public function requestRefinalization(Request $request)
    {

        ReFinalization::create($request->all());
    }

    //handler for approve and disapprove
    public function refinalizationStatus(Request $request)
    {
        //set default timezone

        //save history of action with date and time and program name (add empid in future)
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'REFINALIZATION APPROVAL',
            'dateandtime' => date('Y-m-d h:i:s'),
        ]);

        if ($request->action == 'Approved') {
            //delete all generated and re process
        } elseif ($request->action == 'Disapproved') {
            //do nothing
        }
    }


    public function deleteHistory($pay_month_name, $pay_year, object $date_periods)
    {
        AdvancesHist::where('pmonth', '=', $pay_month_name)->where('pyear', '=', $pay_year)->delete();
        SMAdvancesHist::where('startperiod', '=', $date_periods->start_period)->where('endperiod', '=', $date_periods->end_period)->delete();
        InsuranceHistory::where('pmonth', '=', $pay_month_name)->where('pyear', '=', $pay_year)->delete();
        SMtLoanHist::where('startperiod', '=', $date_periods->start_period)->where('endperiod', '=', $date_periods->end_period)->delete();
        tLoanHist::where('pmonth', '=', $pay_month_name)->where('pyear', '=', $pay_year)->delete();
        PayMaster::where('pmonth', '=', $pay_month_name)->where('pyear', '=', $pay_year)->delete();
        SMPayMaster::where('pmonth', '=', $pay_month_name)->where('pyear', '=', $pay_year)->delete();
        //delete dtrfinal and summ of Attendance
        $this->reFinalize($date_periods);
    }

    //action (will be based on refinalizationStatus method)
    public function reFinalize(object $date_periods)
    {
        AttendanceSummary::whereBetween('trdate', '=', [$date_periods->start_period, $date_periods->end_period])->delete();
        DTRFinal::whereBetween('trdate', '=', [$date_periods->start_period, $date_periods->end_period])->delete();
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
