<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Libraries\DefinedGross;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DefinedGrossCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return DefinedGross::select('tEmployee.Wname', 'tbl_defined_gross.*', 'tEmployee.Division', 'tEmployee.Positn')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', 'tbl_defined_gross.EmpID')
            ->where('tEmployee.eRem', 'Active')
            ->orderBy('tEmployee.Wname', 'asc')
            ->get();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $validation = Validator::make($request->all(), [
            'EmpID' => 'required',
            'gross' => 'required'
        ], [
            'EmpID.required' => 'Please indicate employee.',
            'gross.required' => 'Please indicate gross pay.'
        ]);

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $is_duplicate = $this->checkIfDuplicate($request->all());

        if ($is_duplicate) {
            return response()->json(['message' => 'Duplicate entry found, please double check and try again.'], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {

            DefinedGross::updateOrCreate(['uniqueid' => $request->uniqueid], $request->all());

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Gross pay has been encoded.']);
        } catch (Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function show(string $id)
    {
        $data = DefinedGross::find($id);

        if (empty($data)) {
            return response()->json(['message' => 'No data found'], 404);
        }

        return response()->json($data);
    }

    private function checkIfDuplicate($data)
    {
        $status = false;

        $is_dup = DefinedGross::where('EmpID', $data['EmpID'])
            ->where('status', '=', 0)
            ->where('uniqueid', '!=', $data['uniqueid'])
            ->first();

        if (!empty($is_dup)) {
            $status = true;
        }

        return $status;
    }

    public function changeStatus(Request $request)
    {
        //
        $validation = Validator::make($request->all(), [
            'uniqueid' => 'required',
        ], [
            'uniqueid.required' => 'No data found on selected reference, please try again.',
        ]);

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {

            $data = DefinedGross::find($request->uniqueid);

            if (empty($data)) {
                return response()->json(['message' => 'No data found'], 404);
            }

            $status = 1;

            if ($data->status == 1) {
                $status = 0;
            }

            $data->update(['status' => $status]);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Status has been changed.']);
        } catch (Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
