<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\PayrollExtraction\tEmployeeStatus;

class EmployeeStatus extends Controller
{

    public function index()
    {
        $final = array();

        $data = tEmployee::select('EmpID', 'wname', 'division', 'payfreq', 'payco', 'eRem')
            ->where('empid', '<=', 3000)
            ->orderBy('EmpID', 'asc')
            ->get();

        foreach ($data as $value) {
            $data = (array) [
                'EmpID' => trim($value['EmpID']),
                'wname' => trim($value['wname']),
                'division' => trim($value['division']),
                'payfreq' => trim($value['payfreq']),
                'payco' => trim($value['payco']),
                'eRem' => trim($value['eRem']),
            ];

            array_push($final, $data);
        }

        return response()->json($final);
    }

    public function show(string $empid)
    {
        $final_data = array();

        $data = tEmployeeStatus::where('empid', '=', $empid)
            ->orderBy('uid', 'desc')
            ->get();

        if (count($data) >= 1) {
            foreach ($data as $value) {

                $status = (array) [
                    'remarks' => trim($value['remarks']),
                    'payrollcutoff' => $value['payrollcutoff'],
                    'include' => $value['include'],
                    'exclude' => $value['exclude'],
                    'reason' => trim($value['reason']),
                    'in_payroll' => $value['in_payroll'],
                ];

                array_push($final_data, $status);
            }
        }

        return response()->json($final_data);
    }
}
