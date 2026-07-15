<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Helper\Utilities;
use App\Models\HistoryTracker;
use App\Models\PayrollExtraction\CustomDeductions;
use App\Models\PayrollExtraction\PayMaster;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CustomDeductionsCtrl extends Controller
{
    public function payMonth($pmonth)
    {

        $arr = (array) [
            '1' => 'January',
            '2' => 'February',
            '3' => 'March',
            '4' => 'April',
            '5' => 'May',
            '6' => 'June',
            '7' => 'July',
            '8' => 'August',
            '9' => 'September',
            '10' => 'October',
            '11' => 'November',
            '12' => 'December',
        ];

        return $arr[$pmonth];
    }

    protected $rules = [
        'Employee' => ['required'],
        'type' => ['required'],
    ];

    protected $messages = [
        'Employee.required' => 'Please indicate employee!',
        'type.required' => 'Please indicate type!',
    ];
    /**
     * Display a listing of the resource.
     */
    public function index($pmonth, $pyear)
    {
        set_time_limit(0);
        $data = CustomDeductions::select(DB::raw('RTRIM(tEmployee.Wname) as Wname'), 'tEmployee.Positn', 'tbl_custom_deductions_payroll.*')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tbl_custom_deductions_payroll.EmpID')
            ->where(function ($query) use ($pmonth, $pyear) {
                $query->where('tbl_custom_deductions_payroll.pmonth', $this->payMonth($pmonth))
                    ->where('tbl_custom_deductions_payroll.pyear', $pyear);
            })
            ->orWhere('tbl_custom_deductions_payroll.indefinite', 1)
            ->orderBy('tEmployee.Wname', 'asc')
            ->get();

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //time limit for maximum execution time set to none
        set_time_limit(0);
        //set default timezone
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        if (($request->type == 'PHIC' || $request->type == 'WTAX') && $request->amount_to_deduct < 0) {
            return response()->json(['message' => "Please indicate amount to deduct!"], 400);
        }

        if ($request->is_indefinite == false && ($request->pyear == '' || $request->pmonth == '')) {
            return response()->json(['message' => "Please indicate pay period to deduct."], 400);
        }

        $data_to_add = (array) [
            'id' => $request->id,
            'EmpID' => $request->Employee,
            'type' => $request->type,
            'pyear' => $request->is_indefinite ? '' : $request->pyear,
            'pmonth' => $request->is_indefinite ? '' : $this->payMonth($request->pmonth),
            'amount_to_deduct' => ($request->type == 'PHIC' || $request->type == 'WTAX') ? $request->amount_to_deduct : 0,
            'exclude_loans' =>  $request->type == 'EXCLOAN' ? 1 : 0,
            'exclude_advances' =>  $request->type == 'EXCADV' ? 1 : 0,
            'remove_absences' =>  $request->type == 'EXCABS' ? 1 : 0,
            'indefinite' => $request->is_indefinite ? 1 : 0,
        ];

        //  check if payroll is already posted
        $is_posted = $this->checkIfPosted($data_to_add);

        if (!empty($is_posted)) {
            return  response()->json(['message' => 'Payroll has already been processed for this month, could not proceed.'], 400);
        }

        //  check if payroll is already posted
        $is_existing = $this->checkIfDuplicate($data_to_add);

        if (!empty($is_existing)) {
            return  response()->json(['message' => 'Defined Custom Payroll has already been profiled!'], 400);
        }

        //save history of action with date and time and program name (add empid in future)
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'Custom Deduction ' . $request->type . ' for ' . $request->Employee,
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $request->UserID,
        ]);

        try {
            //start saving
            CustomDeductions::updateOrCreate(['id' => $request->id], $data_to_add);

            return response()->json(['message' => 'Defined Custom Payroll has been saved!']);
        } catch (\Illuminate\Database\QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $data = CustomDeductions::find($id);

        if (!empty($data)) {
            return response()->json($data);
        }

        return response()->json(['message' => 'No Data Found'], 400);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $data = CustomDeductions::find($id);

        if (!empty($data)) {

            //save history of action with date and time and program name (add empid in future)
            HistoryTracker::create([
                'program_name' => 'PAYROLLv2',
                'action_type' => 'Custom Deduction Delete with ID#' . $id,
                'dateandtime' => date('Y-m-d h:i:s'),
                'empid' => null,
            ]);

            $pmonth = $data->pmonth;
            $pyear = $data->pyear;

            if ($data->indefinite == 1) {
                $pmonth = date('F');
                $pyear = date('Y');
            }

            $is_processed = PayMaster::where('pmonth', $pmonth)
                ->where('pyear', $pyear)
                ->first();

            if (!empty($is_processed)) {
                return response()->json(['message' => 'Payroll has already been processed for this month, could not proceed.'], 400);
            }
            try {

                $data->update(['pmonth' => '', 'pyear' => '', 'indefinite' => 0]);
                
                return response()->json(['message' => 'Defined Custom Payroll has been removed!'], 200);
            } catch (\Illuminate\Database\QueryException $ex) {
                return response()->json(['message' => $ex->getMessage()], 400);
                // Note any method of class PDOException can be called on $ex.
            }
        }

        return response()->json(['message' => 'No Data Found'], 400);
    }

    public function stopDeduction(string $id)
    {
        $data = CustomDeductions::find($id);

        if (!empty($data)) {

            //save history of action with date and time and program name (add empid in future)
            HistoryTracker::create([
                'program_name' => 'PAYROLLv2',
                'action_type' => 'Stop Deduction with ID#' . $id,
                'dateandtime' => date('Y-m-d h:i:s'),
                'empid' => null,
            ]);

            $pmonth = $data->pmonth;
            $pyear = $data->pyear;

            if ($data->indefinite == 1) {
                $pmonth = date('F');
                $pyear = date('Y');
            }

            $is_processed = PayMaster::where('pmonth', $pmonth)
                ->where('pyear', $pyear)
                ->first();

            if (!empty($is_processed)) {
                return response()->json(['message' => 'Payroll has already been processed for this month, could not proceed.'], 400);
            }
            try {

                $data->update(['pmonth' => '', 'pyear' => '', 'indefinite' => 0]);

                return response()->json(['message' => 'Defined Custom Payroll has been stopped!'], 200);
            } catch (\Illuminate\Database\QueryException $ex) {
                return response()->json(['message' => $ex->getMessage()], 400);
                // Note any method of class PDOException can be called on $ex.
            }
        }

        return response()->json(['message' => 'No Data Found'], 400);
    }

    public function checkIfDuplicate($data)
    {
        $pmonth = $data['indefinite'] == 1 ? date('F') : $data['pmonth'];
        $pyear = $data['indefinite'] == 1 ? date('Y') : $data['pyear'];

        $is_existing_indefinite = CustomDeductions::where('EmpID', $data['EmpID'])
            ->where('type', '=', $data['type'])
            ->where('indefinite', 1)
            ->where('id', '!=', $data['id'])
            ->orderBy('id', 'desc')
            ->first();

        $is_existing_normal = CustomDeductions::where('EmpID', $data['EmpID'])
            ->where('type', '=', $data['type'])
            ->where('pmonth', $pmonth)
            ->where('pyear', $pyear)
            ->where('id', '!=', $data['id'])
            ->orderBy('id', 'desc')
            ->first();

        if (!empty($is_existing_indefinite)) {
            if ($is_existing_indefinite->indefinite == 1) {
                return true;
            }
        }

        if (!empty($is_existing_normal)) {

            return true;
        }

        return false;
    }

    public function checkIfPosted($data)
    {
        $pmonth = $data['indefinite'] == 1 ? date('F') : $data['pmonth'];
        $pyear = $data['indefinite'] == 1 ? date('Y') : $data['pyear'];

        $is_posted = PayMaster::where('pmonth', $pmonth)
            ->where('pyear', $pyear)
            ->where('spay', '>', 0)
            ->first();

        if (!empty($is_posted)) {
            return true;
        }

        return false;
    }
}
