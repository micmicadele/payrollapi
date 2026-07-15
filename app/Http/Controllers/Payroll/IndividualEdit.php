<?php

namespace App\Http\Controllers\PayrollRegistry;

use App\Http\Controllers\Controller;
use App\Models\HistoryTracker;
use App\Models\PayrollExtraction\Adjustment;
use App\Models\PayrollExtraction\AdvancesHist;
use App\Models\PayrollExtraction\InsuranceHistory;
use App\Models\PayrollExtraction\OTDetails;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\SMAdjustment;
use App\Models\PayrollExtraction\SMAdvancesHist;
use App\Models\PayrollExtraction\SMInsuranceHistory;
use App\Models\PayrollExtraction\SMPayMaster;
use App\Models\PayrollExtraction\SMtLoanHist;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\PayrollExtraction\tLoanHist;
use DateTime;
use Illuminate\Http\Request;

class IndividualEdit extends Controller
{

    public function update(Request $request)
    {
        //


        //save history of action with date and time and program name (add empid in future)
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'EDITING OF PAYREG',
            'dateandtime' => date('Y-m-d h:i:s'),
        ]);


        $pay_month_name = DateTime::createFromFormat('!m', $request->pay_month)->format('F');
        $pay_year = $request->pay_year;

        $pay_freq = tEmployee::select('PayFreq')
            ->where('EmpID', '=', $request->empid)
            ->first();

        if (trim($pay_freq->PayFreq) == 'Monthly') {
            //edit
            PayMaster::where('empid', '=', $request->empid)
                ->where('spay', '=', 0)
                ->where('pmonth', '=', $pay_month_name)
                ->where('pyear', '=', $pay_year)
                ->update($request);
        } else {
            //edit
            SMPayMaster::where('empid', '=', $request->empid)
                ->where('posted', '!=', 'T')
                ->where('pmonth', '=', $pay_month_name)
                ->where('pyear', '=', $pay_year)
                ->update($request);
        }

        return  response()->json(['message' => 'Edit Successful.'], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        //remove employee from processed data
    }

    public function fetchPayreg(Request $request)
    {
        //time limit for maximum execution time set to none
        set_time_limit(0);
        //set default timezone

        //get dates
        $date_periods = $this->dateRangeHandler($request->pay_year, $request->pay_month);

        $pay_month_name = DateTime::createFromFormat('!m', $request->pay_month)->format('F');
        $pay_year = $request->pay_year;

        $start_period = $date_periods->start_period;
        $end_period = $date_periods->end_period;

        $pay_freq = tEmployee::select('PayFreq')
            ->where('EmpID', '=', $request->empid)
            ->first();

        if (trim($pay_freq->PayFreq) == 'Monthly') {
            $pay_data = PayMaster::where('empid', '=', $request->empid)
                ->where('spay', '=', 0)
                ->where('pmonth', '=', $pay_month_name)
                ->where('pyear', '=', $pay_year)
                ->first();

            $overtime_details = OTDetails::where('pmonth', '=', $pay_month_name)
                ->where('pyear', '=', $pay_year)
                ->where('empid', '=', $request->employee_id)
                ->get();

            $advances = AdvancesHist::where('pmonth', '=', $pay_month_name)
                ->where('pyear', '=', $pay_year)
                ->where('empid', '=', $request->employee_id)
                ->get();

            $loans = tLoanHist::where('pmonth', '=', $pay_month_name)
                ->where('pyear', '=', $pay_year)
                ->where('empid', '=', $request->employee_id)
                ->get();

            $insurance = InsuranceHistory::where('pmonth', '=', $pay_month_name)
                ->where('pyear', '=', $pay_year)
                ->where('empid', '=', $request->employee_id)
                ->get();

            $adjustment = Adjustment::where('pmonth', '=', $pay_month_name)
                ->where('pyear', '=', $pay_year)
                ->where('empid', '=', $request->employee_id)
                ->get();
        } else {
            $pay_data = SMPayMaster::where('empid', '=', $request->empid)
                ->where('posted', '!=', 'T')
                ->where('pmonth', '=', $pay_month_name)
                ->where('pyear', '=', $pay_year)
                ->first();

            $overtime_details = OTDetails::where('pmonth', '=', $pay_month_name)
                ->where('pyear', '=', $pay_year)
                ->where('empid', '=', $request->employee_id)
                ->get();

            $advances = SMAdvancesHist::where('startperiod', '=', $start_period)
                ->where('endperiod', '=', $end_period)
                ->where('empid', '=', $request->employee_id)
                ->get();

            $loans = SMtLoanHist::where('startperiod', '=', $start_period)
                ->where('endperiod', '=', $end_period)
                ->where('empid', '=', $request->employee_id)
                ->get();

            $insurance = SMInsuranceHistory::where('startperiod', '=', $start_period)
                ->where('endperiod', '=', $end_period)
                ->where('empid', '=', $request->employee_id)
                ->get();

            $adjustment = SMAdjustment::where('startperiod', '=', $start_period)
                ->where('endperiod', '=', $end_period)
                ->where('empid', '=', $request->employee_id)
                ->get();
        }

        if (empty($pay_data)) {
            return  response()->json(['message' => 'Pay Data is already posted !'], 400);
        } else {

            $complete_details = (object) ['paymaster' => $pay_data, 'overtime' => $overtime_details, 'advances' => $advances, 'loans' => $loans, 'insurance' => $insurance, 'adjustment' => $adjustment];

            return  response()->json(['data' => $complete_details], 200);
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
