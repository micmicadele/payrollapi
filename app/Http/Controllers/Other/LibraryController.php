<?php

namespace App\Http\Controllers\Other;

use App\Http\Controllers\Controller;
use App\Models\Libraries\BranchLibrary;
use App\Models\Libraries\DVPayco;
use App\Models\Libraries\LoanTypes;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\tEmployee;
use Illuminate\Support\Facades\DB;

class LibraryController extends Controller
{
    //
    public function getBranches()
    {
        $branches = BranchLibrary::select('brloc', 'brcode')
            ->whereIn('Company', ['EGMPC', 'CREMATORY', 'MORTUARY', 'VENTURES', 'KIA'])
            ->whereNotIn('brcode', ['000', '006', '901', '007', '906', '903', '904', '008', '012', '905', '902', '907', '705'])
            ->orderBy('brloc')
            ->get();

        if ($branches) {
            return response()->json($branches);
        }
    }

    public function getActiveEmployees()
    {
        $employees = tEmployee::select(DB::raw('RTRIM(wname) as wname'), DB::raw('RTRIM(EmpID) as EmpID'))
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '<', 4000)
            ->orderBy('wname')
            ->get();

        return response()->json($employees);
    }

    public function getAllEmployees()
    {
        $employees = tEmployee::select(DB::raw("CASE WHEN eRem = 'Active' THEN RTRIM(wname) ELSE CONCAT(RTRIM(wname), ' - ', 'Inactive') END as wname"), DB::raw('RTRIM(EmpID) as EmpID'))
            ->where('EmpID', '<', 4000)
            ->orderBy('wname')
            ->get();

        return response()->json($employees);
    }

    public function getDVPayco()
    {
        $dv_payco = DVPayco::select('payco', 'division', 'level1', 'level2')
            ->distinct('payco')
            ->distinct('division')
            ->distinct('level1')
            ->distinct('level2')
            ->get();

        if ($dv_payco) {
            return response()->json($dv_payco);
        }
    }

    public function getCutoffs()
    {
        $cutoff = AttendanceSummary::select(DB::raw('RTRIM(pmonth) as month'), DB::raw('RTRIM(pyear) as year'), DB::raw("MONTH(pmonth + '1,1') as month_order"))
            ->where('pyear', '=', date('Y'))
            ->distinct('month', 'year')
            ->orderBy('month_order', 'asc')
            ->orderBy('year', 'asc')
            ->get();

        if ($cutoff) {
            return response()->json($cutoff);
        }
    }

    public function getLoanTypes()
    {
        $data = LoanTypes::get();

        return response()->json($data);
    }
}
