<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\HistoryTracker;
use App\Models\PayrollExtraction\Advances;
use App\Models\PayrollExtraction\AdvancesHist;
use App\Models\PayrollExtraction\SMAdvancesHist;
use App\Models\PayrollExtraction\tEmployee;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AdvancesPrinting extends Controller
{
    protected $rules = [
        'RefDate' => ['required'],
        'RefNumber' => ['required'],
        'RefName' => ['required'],
        'Remarks' => ['required'],
        'payment' => ['required'],
    ];

    protected $messages = [
        'RefDate.required' => 'Please indicate payment date!',
        'RefNumber.required' => 'Please indicate reference number!',
        'RefName.required' => 'Please indicate payment source!',
        'Remarks.required' => 'Please indicate remarks!',
        'payment.required' => 'Please indicate payment amount!',

    ];
    //
    public function getAdvances(string $EmpID)
    {
        $employee_id = $EmpID;

        $adv = Advances::select(
            "tAdvances.*",
            DB::raw("
            COALESCE((SELECT SUM(advdue) FROM tAdvancesHist WHERE tAdvancesHist.AdvId = tAdvances.AdvNumber) ,0) +
            COALESCE((SELECT SUM(advpay) FROM tSMAdvanceHist WHERE tSMAdvanceHist.AdvId = tAdvances.AdvNumber) ,0) AS Deducted
        "),
            DB::raw("
            (SELECT COUNT(empid) FROM tAdvancesHist WHERE tAdvancesHist.AdvId = tAdvances.AdvNumber) +
            (SELECT COUNT(empid) FROM tSMAdvanceHist WHERE tSMAdvanceHist.AdvId = tAdvances.AdvNumber) AS no_of_times_deducted
        "),
            DB::raw("COALESCE(tAdvances.advamount,0) - (
        COALESCE((SELECT SUM(advdue) FROM tAdvancesHist WHERE tAdvancesHist.AdvId = tAdvances.AdvNumber) ,0) +
        COALESCE((SELECT SUM(advpay) FROM tSMAdvanceHist WHERE tSMAdvanceHist.AdvId = tAdvances.AdvNumber) ,0)) AS Correct_Balance
        ")
        )
            ->where('tAdvances.empid', '=', $employee_id)
            ->orderBy('tAdvances.advdate', 'desc')
            ->get();

        return response()->json($adv, 200);
    }

    public function printAdvances($adv_id, $employee_id, $user_id)
    {
        date_default_timezone_set('Asia/Hong_Kong');

        //add loan hist
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'Print Advances with ID # ' . $adv_id,
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $user_id,
        ]);

        $advances_id = $adv_id;

        $emp_data = tEmployee::select(
            'tEmployee.PayFreq',
            'tEmployee.wname',
            'tEmployee.EmpID',
            'tAdvances.advamount',
            'tAdvances.advdate',
            'tAdvances.advdue',
            'tAdvances.done',
            'tAdvances.refno',
            'tAdvances.AdvNumber',
            'tAdvances.advdesc',
            'lbBranch.BrAddress',
            'lbBranch.BusName'
        )
            ->join(
                'lbBranch',
                'lbBranch.BrLoc',
                '=',
                'tEmployee.division'
            )
            ->join('tAdvances', 'tAdvances.empid', '=', 'tEmployee.EmpID')
            ->where('tEmployee.empid', '=', $employee_id)
            ->where('tAdvances.AdvNumber', '=', $advances_id)
            ->first();

        if (empty($emp_data)) {
            return response()->json(['message' => 'Invalid Advances ID, no advances data found.']);
        }

        $semi_data = SMAdvancesHist::select(
            'tSMAdvanceHist.AdvId as AdvNumber',
            'tSMAdvanceHist.descript',
            'tSMAdvanceHist.advpay as amount_due',
            'tSMAdvanceHist.advbal',
            'tSMAdvanceHist.Remarks',
            'tSMAdvanceHist.RefDate',
            'tSMAdvanceHist.endperiod as Date',
            'tSMAdvanceHist.from_payroll',
        )
            ->where('empid', '=', $employee_id)
            ->where('AdvId', '=', $advances_id)
            ->orderBy('endperiod', 'asc')
            ->get()
            ->toArray();

        $monthlies_data = AdvancesHist::select(
            'tAdvancesHist.AdvId as AdvNumber',
            'tAdvancesHist.descript',
            'tAdvancesHist.advdue as amount_due',
            'tAdvancesHist.advbal',
            'tAdvancesHist.Remarks',
            'tAdvancesHist.RefDate',
            DB::raw("CONCAT(RTRIM(pmonth), ' 15,', pyear) as Date"),
            'tAdvancesHist.from_payroll',
        )
            ->where('empid', '=', $employee_id)
            ->where('AdvId', '=', $advances_id)
            ->orderBy('tAdvancesHist.AdvNumber', 'asc')
            ->get()
            ->toArray();

        //add interest

        $all_advances = array_merge($semi_data, $monthlies_data);

        //add loan hist
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'Printing of Advances with ID # ' . $adv_id,
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $user_id,
            'employee' => $employee_id,
        ]);

        $pdf = Pdf::loadView('Reports.AdvancesLedger.print-advances-ledger', ['head' => $emp_data, 'body' => $all_advances])->setPaper('legal', 'portrait');
        return $pdf->stream('advances_' . $adv_id . '_empid_' . $employee_id . ".pdf"); // ->download
    }

    public function show($adv_id)
    {
        $advances_data = $this->getTotalDeductions($adv_id);

        if (empty($advances_data)) {
            return response()->json(['message' => 'Advances does not exist!'], 400);
        }

        $employee_details = tEmployee::select(
            'EmpID',
            'PayFreq',
            DB::raw('RTRIM(Wname) as Wname'),
        )
            ->where('EmpID', '=', $advances_data->empid)
            ->first();

        if (empty($employee_details)) {
            return response()->json(['message' => 'Employee does not exist, please check and try again.']);
        }

        return response()->json(['advances_details' => $advances_data, 'ee_details' => $employee_details]);
    }

    public function update(Request $request, $adv_id)
    {
        set_time_limit(0);

        $pay_month_name =  date('F', strtotime($request->RefDate));
        $pay_year = date('Y', strtotime($request->RefDate));

        $date_periods = (object) [
            'start_period' =>  date('Y-m-01', strtotime($request->RefDate)),
            'end_period' =>  date('Y-m-t', strtotime($request->RefDate)),
        ];

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            $advances = $this->getTotalDeductions($adv_id);

            if (empty($advances)) {
                return response()->json(['message' => 'Advances does not exist!'], 400);
            }

            $employee_details = tEmployee::select('EmpID', 'PayFreq')
                ->where('EmpID', '=', $advances->empid)
                ->first();

            if ($advances->done == 1) {
                return response()->json(['message' => 'Advances has already been tagged as done, therefore payment has been cancelled!'], 400);
            }

            $running_balance = ($advances->advamount) - $advances->Deducted;

            if (round(floatval($request->payment), 2) >  round(floatval($running_balance), 2)) {
                return response()->json(['message' => 'Action was cancelled, payment will exceed current balance of ' . number_format($running_balance, 2) . '. please try again.'], 400);
            }

            $request['PayFreq'] = $employee_details->PayFreq;

            $is_existing = $this->checkDuplicate($request, $adv_id);

            if ($is_existing) {
                return response()->json(['message' => 'Payment has already been encoded, please double check and try again!'], 400);
            }

            DB::beginTransaction();

            if ($employee_details->PayFreq == "Monthly") {
                AdvancesHist::create([
                    'AdvId' => $adv_id,
                    'empid' => $employee_details->EmpID,
                    'descript' => $advances->advdesc,
                    'advdue' => round($request->payment, 4),
                    'advbal' => round($running_balance, 4),
                    'pmonth' => $pay_month_name,
                    'pyear' =>  $pay_year,
                    'RefDate' => $request->RefDate,
                    'RefNumber' => $request->RefNumber,
                    'RefName' => $request->RefName,
                    'Remarks' => $request->Remarks,
                    'from_payroll' => 0,
                ]);
            } else {
                SMAdvancesHist::create([
                    'AdvId' => $adv_id,
                    'empid' => $employee_details->EmpID,
                    'descript' => $advances->advdesc,
                    'advpay' => round($request->payment, 4),
                    'advdue' => round($request->payment, 4),
                    'advbal' => round($running_balance, 4),
                    'startperiod' => $date_periods->start_period,
                    'endperiod' => $date_periods->end_period,
                    'pmonth' => $pay_month_name,
                    'pyear' =>  $pay_year,
                    'RefDate' => $request->RefDate,
                    'RefNumber' => $request->RefNumber,
                    'RefName' => $request->RefName,
                    'Remarks' => $request->Remarks,
                    'from_payroll' => 0,
                ]);
            }

            $advances  = Advances::find($adv_id);
            if ($advances->done == 0) {
                if (round(floatval($request->payment), 2) == round(floatval($running_balance), 2)) {

                    $advances->update(['done' => 1, 'advBal' => 0]);
                }

                if (round(floatval($request->payment), 2) < round(floatval($running_balance), 2)) {

                    $new_balance = $running_balance - $request->payment;

                    $advances->update(['advBal' => $new_balance]);
                }
            }

            $advances->update([
                'lastupdated' => $request?->UserID,
                'lastupdatedon' => date('Y-m-d H:i'),
            ]);

            //add advances hist
            HistoryTracker::create([
                'program_name' => 'PAYROLLv2',
                'action_type' => 'Payment for Advances with ID # ' . $advances->AdvNumber,
                'dateandtime' => date('Y-m-d h:i:s'),
                'empid' => $request?->UserID,
            ]);

            DB::commit();
            return response()->json(['message' => 'Payment for Advances with ID# ' . $adv_id . ' has been created!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function getTotalDeductions($adv_id)
    {
        $advances = Advances::select(
            "tAdvances.*",
            DB::raw("
            COALESCE((SELECT SUM(advdue) FROM tAdvancesHist WHERE tAdvancesHist.AdvId = tAdvances.AdvNumber) ,0) +
            COALESCE((SELECT SUM(advpay) FROM tSMAdvanceHist WHERE tSMAdvanceHist.AdvId = tAdvances.AdvNumber) ,0) AS Deducted
        "),
            DB::raw("
            (SELECT COUNT(empid) FROM tAdvancesHist WHERE tAdvancesHist.AdvId = tAdvances.AdvNumber) +
            (SELECT COUNT(empid) FROM tSMAdvanceHist WHERE tSMAdvanceHist.AdvId = tAdvances.AdvNumber) AS no_of_times_deducted
        "),
        )
            ->where('tAdvances.AdvNumber', '=', $adv_id)
            ->orderBy('advdate', 'desc')
            ->first();

        return $advances;
    }

    public function checkDuplicate(object $data, $adv_id)
    {
        set_time_limit(0);
        $tables = (array)
        [
            'Monthly' => 'tAdvancesHist',
            'Semi-Monthly' => 'tSMAdvanceHist',
        ];

        $columns = (array) [
            'ID' => 'AdvId',
            'Amount' => 'LoanAmt',
            'Due' => 'advdue',
            'Hist_Due' => (array) ['Monthly' => 'advdue', 'Semi-Monthly' => 'advpay'],
            'Balance' => 'advbal',
        ];

        //check
        $data = DB::connection('sqlsrv')
            ->table($tables[$data->PayFreq])
            ->select('empid')
            ->where($columns['Hist_Due'][$data->PayFreq], '=', $data->payment)
            ->where('Remarks', '=', $data->Remarks)
            ->where('RefDate', '=', $data->RefDate)
            ->where('RefName', '=', $data->RefName)
            ->where('RefNumber', '=', $data->RefNumber)
            ->where('from_payroll', '=', 0)
            ->where('AdvId', '=', $adv_id)
            ->first();

        if (!empty($data)) {
            return true;
        }

        return false;
    }
}
