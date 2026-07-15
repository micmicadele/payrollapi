<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollExtraction\AdditionalPayroll;
use App\Models\PayrollExtraction\tEmployee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CustomAdditionalPayroll extends Controller
{
    //
    public function index(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'UserID' => 'required',
        ], [
            'UserID.required' => 'You are not logged in, please try again.'
        ]);

        if ($validate->fails()) {
            return response()->json([
                'message' => $validate->errors()->first()
            ], 422);
        }

        $data = AdditionalPayroll::selectRaw('tbl_additional_payroll.*')
            ->orderBy('tbl_additional_payroll.id', 'desc')
            ->get();

        foreach ($data as &$item) {

            if ($item->type == 0) {
                $ee = tEmployee::selectRaw('RTRIM(tEmployee.Wname) as wname, RTRIM(tEmployee.PayCo) as PayCo, tEmployee.PayFreq, RTRIM(tEmployee.Division) as Division')
                    ->where('tEmployee.EmpID', $item->EmpID)
                    ->first();
            }

            $item->wname = $ee->wname ?? $item->EmpID;
            $item->PayCo = $ee->PayCo ?? 'Non-EG';
            $item->PayFreq = $ee->PayFreq ?? 'Non-EG';
            $item->Division = $ee->Division ?? 'Non-EG';
        }

        return response()->json($data, 200);
    }

    public function show(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'UserID' => 'required',
            'id' => 'required',
        ], [
            'UserID.required' => 'You are not logged in, please try again.',
            'id.required' => 'Record not found.'
        ]);

        if ($validate->fails()) {
            return response()->json([
                'message' => $validate->errors()->first()
            ], 422);
        }

        $data = AdditionalPayroll::find($request->id);

        if (empty($data)) {
            return response()->json([
                'message' => 'Record not found.'
            ], 404);
        }

        if ($data->posted == 1) {
            return response()->json([
                'message' => 'This record is already posted and can no longer be viewed.'
            ], 403);
        }

        if ($data->posted == 2) {
            return response()->json([
                'message' => 'This record is cancelled and can no longer be viewed.'
            ], 403);
        }

        return response()->json($data, 200);
    }

    public function save(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'UserID' => 'required',
            'EmpID' => 'required',
            'remarks' => 'required',
            'cutoff' => 'required',
            'pyear' => 'required',
            'pmonth' => 'required',
            'amount_to_add' => 'required|numeric',
        ], [
            'UserID.required' => 'You are not logged in, please try again.',
            'EmpID.required' => 'Employee ID is required.',
            'remarks.required' => 'Remarks is required.',
            'cutoff.required' => 'Cutoff is required.',
            'pyear.required' => 'Payroll year is required.',
            'pmonth.required' => 'Payroll month is required.',
            'amount_to_add.required' => 'Amount to add is required.',
            'amount_to_add.numeric' => 'Amount to add must be a number.',
        ]);

        if ($validate->fails()) {
            return response()->json([
                'message' => $validate->errors()->first()
            ], 422);
        }

        if ($request?->id) {
            $existingRecord = AdditionalPayroll::find($request->id);
            if (empty($existingRecord)) {
                return response()->json([
                    'message' => 'Record not found.'
                ], 404);
            }

            if ($existingRecord->posted == 1) {
                return response()->json([
                    'message' => 'This record is already posted and can no longer be edited.'
                ], 403);
            }

            if ($existingRecord->posted == 2) {
                return response()->json([
                    'message' => 'This record is cancelled and can no longer be edited.'
                ], 403);
            }
        }

        //check if duplicate
        $is_duplicate = AdditionalPayroll::where('EmpID', $request->EmpID)
            ->where('cutoff', $request->cutoff)
            ->where('pyear', $request->pyear)
            ->where('amount_to_add', $request->amount_to_add)
            ->where('remarks', $request->remarks)
            ->where('pmonth', $request->pmonth)
            ->where('id', '!=', $request->id ?? 0)
            ->where('posted', '!=', 2) // exclude cancelled records
            ->first();

        if (!empty($is_duplicate)) {
            return response()->json([
                'message' => 'A record for this employee with the same cutoff, year, and month already exists.'
            ], 409);
        }

        $data = AdditionalPayroll::updateOrCreate(
            [
                'id' => $request->id ?? null
            ],
            [
                'EmpID' => $request->EmpID,
                'remarks' => $request->remarks,
                'cutoff' => $request->cutoff,
                'pyear' => $request->pyear,
                'pmonth' => $request->pmonth,
                'amount_to_add' => $request->amount_to_add,
                'posted' => 0, // default to not posted
                'last_edited_by' => $request->UserID,
                'type' => $request->type ?? 0, // default to employee
            ]
        );

        return response()->json([
            'message' => 'Record has been successfully saved.'
        ], 201);
    }

    public function cancel(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'UserID' => 'required',
            'id' => 'required',
        ], [
            'UserID.required' => 'You are not logged in, please try again.',
            'id.required' => 'Record not found.'
        ]);

        if ($validate->fails()) {
            return response()->json([
                'message' => $validate->errors()->first()
            ], 422);
        }

        $data = AdditionalPayroll::find($request->id);

        if (empty($data)) {
            return response()->json([
                'message' => 'Record not found.'
            ], 404);
        }

        if ($data->posted == 1) {
            return response()->json([
                'message' => 'This record is already posted and can no longer be cancelled.'
            ], 403);
        }

        $data->posted = 2; // cancelled
        $data->last_edited_by = $request->UserID;
        $data->save();

        return response()->json([
            'message' => 'Record has been successfully cancelled.'
        ], 200);
    }
}
