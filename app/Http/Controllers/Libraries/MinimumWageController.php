<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Libraries\MinimumWage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MinimumWageController extends Controller
{
    //
    private $rules = [
        'Branch' => 'required|string|max:255',
        'Monthly' => 'required|numeric|min:0',
    ];

    private $messages = [
        'Branch.required' => 'The Branch field is required.',
        'Monthly.required' => 'The Monthly wage field is required.',
    ];

    public function index()
    {
        $data = MinimumWage::orderBy('Branch')
            ->get();

        return response()->json($data);
    }

    public function show($id)
    {
        $data = MinimumWage::find($id);

        if (empty($data)) {
            return response()->json(['message' => 'No data found'], 404);
        }

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $is_not_valid = $this->checkIfValid($request->all());

        if (!empty($is_not_valid)) {
            return response()->json(['message' => $is_not_valid], 422);
        }

        try {
            MinimumWage::updateOrCreate(['UniqueId' => $request->UniqueId], $request->all());

            DB::commit();
            return response()->json(['message' => 'Data has been saved!'], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error creating record: ' . $e->getMessage()], 500);
        }
    }

    private function checkIfValid($data)
    {
        $validate = Validator::make($data, $this->rules, $this->messages);

        if ($validate->fails()) {
            return $validate->errors()->first();
        }

        $check_if_exists = MinimumWage::where('Branch', $data['Branch'])
            ->where('Monthly', $data['Monthly'])
            ->where('UniqueId', '!=', $data['UniqueId'] ?? null)
            ->first();

        if ($check_if_exists) {
            return 'The combination of Branch and Monthly wage already exists.';
        }
    }
}
