<?php

namespace App\Http\Helper;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Payroll\Extraction;
use App\Models\Libraries\ApprovedOB;
use App\Models\Libraries\EarlyDismissal;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\CustomDeductions;
use App\Models\PayrollExtraction\OTDetails;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\PayrollPosting\LeaveHistory;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class Utilities extends Controller
{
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

    public function getRank($level)
    {
        $rank = [
            '1' => 'Executive',
            '2' => 'Managerial',
            '3' => 'Supervisory',
            '4' => 'Rank and File',
        ];

        return $rank[$level];
    }

    public function getEmployeeDetails($EmpID)
    {
        $data = tEmployee::select(DB::raw("CONCAT(RTRIM(Lname), ',',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"), 'Positn')
            ->where('EmpID', $EmpID)
            ->first();

        return $data;
    }


    public function getEmployeeInfo($EmpID)
    {
        $data = tEmployee::selectRaw("CONCAT(RTRIM(Lname), ',',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Name, RTRIM(Positn) as Position")
            ->where('EmpID', $EmpID)
            ->first();

        if (empty($data)) {
            return (array) ['Name' => '', 'Position' => ''];
        }

        return  (array) ['Name' => $data->Name, 'Position' => $data->Position];
    }

    public function getInfoBetweenDate($date1, $date2)
    {
        $d1 = new DateTime($date1);
        $d2 = new DateTime($date2);

        $diff = $d2->diff($d1);

        return $diff;
    }

    public function getRequiredLogs(string $tr_date, object $ee_info, object $dtr_info)
    {

        $date = new DateTime($tr_date);

        $no_of_logs = 0;

        $requiredLogs = (array) [
            'LOG1' => null,
            'LOG2' => null,
            'LOG3' => null,
            'LOG4' => null,
        ];

        $schedule = $this->getSchedule($dtr_info->timeid, $date->format('Y-m-d'));

        if (empty($schedule)) {
            $schedule = $this->getSchedule($ee_info->TimeID, $date->format('Y-m-d'));
        }

        $requiredLogs['LOG1'] = (is_null($schedule->in1) || empty($schedule->in1)) ? null : new DateTime($schedule->in1);
        $requiredLogs['LOG2'] = (is_null($schedule->out1) || empty($schedule->out1)) ? null : new DateTime($schedule->out1);
        $requiredLogs['LOG3'] = (is_null($schedule->in2) || empty($schedule->in2)) ? null : new DateTime($schedule->in2);
        $requiredLogs['LOG4'] = (is_null($schedule->out2) || empty($schedule->out2)) ? null : new DateTime($schedule->out2);

        foreach ($requiredLogs as $key => $value) {
            if (!is_null($value)) {
                $value->setDate($date->format('Y'), $date->format('m'), $date->format('d'));
            }

            $no_of_logs += (is_null($value)) ? 0 : 1;
        }

        // IF EARLY DISMISSAL FOUND, REPLACE LOG2, OR LOG4
        $isDismissed = $this->getDismissal($date->format('Y-m-d'), $ee_info->Division);

        if ($isDismissed) {

            if ($no_of_logs == 2) {
                $requiredLogs['LOG2'] = new DateTime($isDismissed->dateDismiss);
            }

            if ($no_of_logs == 4) {
                $requiredLogs['LOG4'] = new DateTime($isDismissed->dateDismiss);
            }
        }

        // Modify the out if Next day logout
        if ($schedule->NextDayLogOut == 1) {
            if ($no_of_logs > 2) {
                if (!is_null($requiredLogs['LOG4'])) {
                    $requiredLogs['LOG4'] = $requiredLogs['LOG4']->modify('+1 day');
                } else {
                    if ($requiredLogs['LOG1']->format('H') > $requiredLogs['LOG2']->format('H')) {
                        $requiredLogs['LOG2'] = $requiredLogs['LOG2']->modify('+1 day');
                    }
                }
            } elseif ($no_of_logs == 2) {
                if ($requiredLogs['LOG1']->format('H') > $requiredLogs['LOG2']->format('H')) {
                    $requiredLogs['LOG2'] = $requiredLogs['LOG2']->modify('+1 day');
                }
            }
        }

        $logs = (array) [
            $requiredLogs['LOG1'],
            $requiredLogs['LOG2'],
            $requiredLogs['LOG3'],
            $requiredLogs['LOG4'],
        ];

        $min_and_max_logs = $this->getMinAndMaxLogs($logs);

        $is_required = $no_of_logs > 0 ? true : false;

        return (array) ['is_required' => $is_required, 'min_and_max_logs' => $min_and_max_logs, 'no_of_logs' => $no_of_logs, 'requiredLogs' => $requiredLogs, 'schedule' => $schedule];
    }

    public function getDismissal(string $tr_date, string $division)
    {
        $date = new DateTime($tr_date);

        $dismissal = EarlyDismissal::select('dateDismiss')
            ->whereDate('dateDismiss', '=', $date->format('Y-m-d'))
            ->where(function ($query) use ($division) {
                $query->where('branch', '=', '')
                    ->orWhere('branch', '=', $division);
            })
            ->first();

        return $dismissal;
    }

    public static function getMinAndMaxLogs(array $logs)
    {
        // Remove null values from $logs
        $valid_logs = array_filter($logs, function ($log) {
            return $log !== null;
        });

        if (empty($valid_logs)) {
            return (array) ['max' => 0, 'min' => 0];
        }

        return (array) ['max' => max($valid_logs), 'min' => min($valid_logs)];
    }

    // fetching of other details
    public function getSchedule(int $timeid, string $tr_date)
    {

        if ($tr_date == null || empty($tr_date)) {
            return 'Current Date not initialized';
        }

        $date = new DateTime($tr_date);

        $columns = $this->getTimeSchedColumns($date->format('Y-m-d'));

        // made it selectRaw for raw query selction of columns
        $time_id = TimeSchedLibrary::selectRaw($columns . ', NextDayLogOut' . ', isFlexi') //Jp Changes March 26, 2024
            ->where('timeid', '=', $timeid)
            ->first();

        return $time_id;
    }

    public function getTimeSchedColumns(string $tr_date)
    {

        $columns = "";

        $date = new DateTime($tr_date);

        $dayName = $date->format('D');

        switch ($dayName) {
            case 'Mon':
                $columns = "timein1 as in1, timeout1 as out1, timein2 as in2,timeout2 as out2";
                break;
            case 'Tue':
                $columns = "timeintue1 as in1, timeouttue1 as out1, timeintue2 as in2, timeouttue2 as out2";
                break;
            case 'Wed':
                $columns = "timeinwed1 as in1, timeoutwed1 as out1, timeinwed2 as in2, timeoutwed2 as out2";
                break;
            case 'Thu':
                $columns = "timeinthu1 as in1, timeoutthu1 as out1, timeinthu2 as in2, timeoutthu2 as out2";
                break;
            case 'Fri':
                $columns = "timeinfri1 as in1, timeoutfri1 as out1, timeinfri2 as in2, timeoutfri2 as out2";
                break;
            case 'Sat':
                $columns = "timeinsat1 as in1, timeoutsat1 as out1, timeinsat2 as in2, timeoutsat2 as out2";
                break;
            case 'Sun':
                $columns = "timeinsun1 as in1, timeoutsun1 as out1, timeinsun2 as in2, timeoutsun2 as out2";
                break;
        }

        return $columns;
    }

    public function getEmployeeInformation(string $employee_id)
    {
        $employee_details = tEmployee::select(
            'tEmployee.EmpID',
            'tEmployee.Fname',
            'tEmployee.Lname',
            DB::raw("RTRIM(Wname) as Wname"),
            'tEmployee.LevelID',
            DB::raw("RTRIM(Positn) as Positn"),
            'tEmployee.Division',
            'tEmployee.dHired',
            'tEmployee.eRem',
            'tEmployee.separateDate',
            'tEmployee.Sex',
            'tEmployee.TimeID',
            'tEmployee.PayFreq',
            DB::raw('SUM(hr_tbl_leavehist.slbalance) as SL'),
            DB::raw('SUM(hr_tbl_leavehist.vlbalance) as VL'),
            DB::raw("RTRIM(lbBranch.BrCode) as BrCode"),
            DB::raw("RTRIM(lbBranch.Company) as Company"),
        )
            ->leftJoin('hr_tbl_leavehist', 'tEmployee.EmpID', '=', 'hr_tbl_leavehist.empid')
            ->leftJoin('lbBranch', 'tEmployee.Division', '=', 'lbBranch.BrLoc')
            ->groupBy(
                'tEmployee.EmpID',
                'tEmployee.Fname',
                'tEmployee.Lname',
                'tEmployee.Wname',
                'tEmployee.LevelID',
                'tEmployee.Division',
                'tEmployee.Positn',
                'tEmployee.dHired',
                'tEmployee.eRem',
                'tEmployee.separateDate',
                'tEmployee.Sex',
                'tEmployee.TimeID',
                'tEmployee.PayFreq',
                'lbBranch.BrCode',
                'lbBranch.Company'
            )
            ->where('tEmployee.EmpID', '=', $employee_id)
            ->first();

        // Compute years in service
        $dateHired = new DateTime($employee_details->dHired);
        $currentDate = new DateTime();

        if (!empty($employee_details->separateDate)) {
            $currentDate = new DateTime($employee_details->separateDate);
        }

        $interval = $this->getInfoBetweenDate($dateHired->format('Y-m-d'), $currentDate->format('Y-m-d'));

        $monthDiff = $interval->format('%m');
        $yearDiff = $interval->format('%y');

        $service = "-";

        if ($yearDiff == 1) {
            $service = $yearDiff . " YEAR IN SERVICE";
        }
        if ($yearDiff > 1) {
            $service = $yearDiff . " YEARS IN SERVICE";
        }
        if ($yearDiff <= 0 && $monthDiff == 1) {
            $service = $monthDiff . " MONTH IN SERVICE";
        }
        if ($yearDiff <= 0 && $monthDiff > 1) {
            $service = $monthDiff . " MONTHS IN SERVICE";
        }

        $employee_details->YearsInService = $service;

        //set leave to proper
        $employee_details->VL = $this->roundLeave($employee_details->VL, $yearDiff);
        $employee_details->SL = $this->roundLeave($employee_details->SL, $yearDiff);

        return response()->json($employee_details);
    }

    public function roundLeave($leave, $yearDiff)
    {
        if ($yearDiff <= 0 || $leave <= 0) {
            return 0;
        } else {
            return round($leave, 2);
        }
    }


    public function getBusinessTrip(string $employee_id, string $tr_date, int $level_id)
    {
        $date = new DateTime($tr_date);

        if ($level_id <= 2) {
            $this->updateExecArvDate($employee_id, $tr_date);
        }

        if ($level_id <= 2) {
            $ob = ApprovedOB::select('EstNumDays', 'dDepDate', 'dDepTime', 'dArvDate', 'dArvTime', 'Description')
                ->where('EmpID', '=', $employee_id)
                ->whereRaw('? between CAST(dDepDate AS DATE)  AND CAST(ExecArvDate AS DATE)', [$date->format('Y-m-d')])
                ->first();

            return $ob;
        } else {
            $ob = ApprovedOB::select('EstNumDays', 'dDepDate', 'dDepTime', 'dArvDate', 'dArvTime', 'Description')
                ->where('EmpID', '=', $employee_id)
                ->whereRaw('? between CAST(dDepDate AS DATE)  AND CAST(dArvDate AS DATE)', [$date->format('Y-m-d')])
                ->whereYear('dArvDate', '>', 2000)
                ->whereYear('ArvDateEdit', '>', 2000)
                ->first();

            return $ob;
        }
    }

    public function updateExecArvDate(string $employee_id, $tr_date)
    {
        $ob = ApprovedOB::select('dFrom', 'EstNumDays', 'dArvDate')
            ->where('empid', '=', $employee_id)
            ->whereDate('dFrom', '=', date('Y-m-d', strtotime($tr_date)))
            ->get();

        //update
        if (count($ob) > 0) {

            foreach ($ob as $val) {
                if (is_null($val['dArvDate'])) {

                    if ($val['EstNumDays'] <= 1) {

                        ApprovedOB::where('empid', '=', $employee_id)
                            ->whereDate('dFrom', '=', date('Y-m-d', strtotime($tr_date)))
                            ->update(['ExecArvDate' => date('Y-m-d', strtotime($val['dFrom']))]);
                    } elseif ($val['EstNumDays'] >= 2) {
                        $total_days_to_add = (float) $val['EstNumDays'] - 1;

                        $arrival_date = new DateTime($val['dFrom']);

                        //add days to arrival date
                        $arrival_date->modify('+' . $total_days_to_add . 'day');

                        ApprovedOB::where('empid', '=', $employee_id)
                            ->whereDate('dFrom', '=', date('Y-m-d', strtotime($tr_date)))
                            ->update(['ExecArvDate' => $arrival_date->format('Y-m-d')]);
                    }
                } else {
                    ApprovedOB::where('empid', '=', $employee_id)
                        ->whereDate('dFrom', '=', date('Y-m-d', strtotime($tr_date)))
                        ->update(['ExecArvDate' => date('Y-m-d', strtotime($val['dArvDate']))]);
                }
            }
        }
    }

    public function getLeaveDetails()
    {
        $leave = LeaveHistory::select('vlearned', 'slearned', 'empid')
            ->where('nyear', '=', 2025)
            ->orderBy('empid', 'asc')
            ->get();

        $affected_ee = [];

        foreach ($leave as $lv) {
            $EmpID = $lv['empid'];
            $vl_balance = floatval($lv['vlearned']);
            $sl_balance = floatval($lv['slearned']);

            $sl_used = 0;
            $vl_used = 0;

            $summary = AttendanceSummary::selectRaw("
            SUM(vacation_leave) as vl,
            SUM(sick_leave) as sl,
              SUM(emergency_leave) as el
            ")
                ->whereIn('pmonth', ['February', 'March'])
                ->where('pyear', '=', 2025)
                ->where('empid', $EmpID)
                ->first();

            if (empty($summary)) {
                continue;
            }

            $sl_used = floatval($summary->sl);
            $vl_used = floatval($summary->vl) + floatval($summary->el);

            // check
            $vl_remaining = $vl_balance - $vl_used;
            $sl_remaining = $sl_balance - $sl_used;

            try {
                DB::beginTransaction();
                LeaveHistory::where('nyear', '2025')
                    ->where('empid', $EmpID)
                    ->update(['slbalance' => $sl_remaining, 'vlbalance' => $vl_remaining, 'slused' => $sl_used, 'vlused' => $vl_used]);
                DB::commit();
            } catch (QueryException $e) {
                DB::rollBack();
            }

            $affected_ee[] = ['empid' => $EmpID, 'vlrem' => $vl_remaining, 'slrem' => $sl_remaining];
        }

        return $affected_ee;
    }

    public function extractExcel(Request $request)
    {
        // Get the uploaded file
        $file = $request->file('file');

        // Load the Excel file
        $spreadsheet = IOFactory::load($file);

        $sheet = $spreadsheet->getActiveSheet();

        $data = $sheet->toArray(null, true, true, true);  // null to include all rows, true for headers as keys

        $headers = array_shift($data);

        // Combine each row with headers
        $associativeData = array_map(function ($row) use ($headers) {
            return array_combine($headers, $row);
        }, $data);

        return response()->json($associativeData);
    }

    private $for_adjustments = [
        1719,
        1267,
        1668,
        1381,
        1418,
        1482,
        1484,
        1487,
        1471,
        1528,
        1529,
        1402,
        957,
        246,
        1475,
        1530,
        1686,
        457,
        458,
        1364,
        1470,
        1406,
        1414,
        1415,
        1444,
        1342,
        460,
        441,
        265,
        397,
        945,
        56,
        678,
        751,
        882,
        260,
        212,
        569,
        1400,
        1226,
        942,
        939,
        940,
        827,
        1264,
        1370,
        1140,
        1416,
        948,
        1504,
        975,
        1272,
        1505,
        1382,
        1228,
        769,
        1373,
        307,
        1503,
        1296,
        445,
        499,
        1524,
        1090,
        470,
        988,
        1089,
        996,
        1092,
        1093,
        1091,
        1121,
        1088,
        1087,
        1094,
        1054,
        1097,
        910,
        1327,
        131,
        69,
        552,
        1171,
        973,
        1243,
        1172,
        1102,
        1277,
        1274,
        1518,
        1500,
        944,
        1259,
        1447,
        1436,
        1521,
        1167,
        615,
        160,
        173,
        256,
        1423,
        1483,
        1348,
        1347,
        1496,
        210,
        814,
        1428,
        1429,
        1462,
        1466,
        1463,
        1366,
        1427,
        85,
        522,
        136,
        281,
        1460,
        1516,
        1477,
        1204,
        739,
        1455,
        1481,
        354,
        293,
        775,
        1383,
        1124,
        1303,
        1005,
        1151,
        1245,
        62,
        586,
        972,
        1293,
        1146,
        1194,
        1311,
        1071,
        1183,
        168,
        405,
        1457,
        1451,
        1454,
        442,
        1396,
        956,
        332,
        461,
        47,
        464,
        92,
        788,
        780,
        1206,
        1188,
        1208,
        998,
        1225,
        1268,
        1235,
        1391,
        1479,
        1280,
        1485,
        1569,
        1497,
        1422,
        1417,
        603,
        453,
        1015,
        1077,
        1355,
        701,
        1591,
        1426,
        1180,
        138,
        1205,
        1354,
        1345,
        1562,
        520,
        588,
        622,
        516,
        517,
        518,
        376,
        980,
        1051,
        1176,
        1554,
        981,
        1286,
        1276,
        922,
        1473,
        1453,
        1385,
        1067,
        1221,
        1384,
        1249,
        1533,
        1063,
        1409,
        1202,
        1262,
        1490,
        1363,
        1361,
        1474,
        1006,
        1212,
        1468,
        90,
        1404,
        1491,
        748,
        112,
        1278,
        1002,
        502,
        329,
        299,
        114,
        105,
        89,
        248,
        284,
        381,
        611,
        777,
        1154,
        1048,
        1153,
        778,
        765,
        809,
        760,
        1152,
        1336,
        960,
        1438,
        1065,
        554,
        802,
        26,
        378,
        1478,
        1442,
        759,
        183,
        724,
        864,
        1240,
        1052,
        1241,
        1134,
        1326,
        1369,
        1353,
        1322,
        794,
        1159,
        318,
        768,
        936,
        770,
        1147,
        161,
        83,
        44,
        1256,
        1398,
        363,
        844,
        277,
        992,
        43,
        124,
        174,
        192,
        73,
        928,
        879,
        1104,
        842,
        1211,
        890,
        1432,
        1433,
        1141,
        246,
        431,
        971,
        187,
        958,
        369,
        1475,
        963,
        819,
        229,
        265,
        441,
        460,
        457,
        458,
        957,
        1267,
        1381,
        1484,
        1487,
        1418,
        1482,
        1061,
        1364,
        705,
        636,
        635,
        653,
        640,
        654,
        982,
        1266,
        793,
        644,
        707,
        658,
        648,
        649,
        983,
        642,
        675,
        1258,
        915,
        860,
        1023,
        1508,
        854,
        1349,
        652,
        930,
        821,
        1443,
        938,
        55,
        1390,
        1513,
        1386,
        1024,
        1352,
        1255,
        179,
        180,
        372,
        186,
        278,
        305,
        1217,
        1203,
        1239,
        1408,
        907,
        805,
        1480,
        868,
        798,
        986,
        857,
        836,
        889,
        841,
        784,
        839,
        1395,
        1305,
        1310,
        1489,
        1437,
        125,
        584,
        987,
        1108,
        1253,
        1360,
        1601,
        1306,
        1502,
        1374,
        1074,
        1467,
        1458,
        1335,
        1424,
        1036,
        1187,
        1392,
        1037,
        1144,
        1196,
        1393,
        1143,
        548,
        1084,
        1512,
        1166,
        1281,
        1470,
        1406,
        228,
        1415,
        1414,
        1444,
        1342,
        1529,
        1471,
        1528,
        1402,
        1130,
        923,
        1169,
        1004,
        1110,
        1341,
        896,
        669,
        899,
        898,
        1340,
        1339,
        897,
        700,
        1494,
        1464,
        1492,
        1619,
        1473,
        1453,
        1385,
        1067,
        1221,
        1384,
        1249,
        1533,
        1063,
        1409,
        1202,
        1262,
        1490,
        1363,
        1361,
        1474,
        1006,
        1212,
        1468
    ];

    public function computeAdjustment()
    {
        $extraction = new Extraction();

        $employees = $this->for_adjustments;

        $for_adjustments = [];

        foreach ($employees as $employee) {

            $amounts = [
                'old' => [
                    'late' => 0,
                    'ut' => 0,
                    'nd' => 0,
                    'ot' => 0,
                    'absences' => 0,
                    'suspensions' => 0,
                ],
                'new' => [
                    'late' => 0,
                    'ut' => 0,
                    'nd' => 0,
                    'ot' => 0,
                    'absences' => 0,
                    'suspensions' => 0,
                ],
            ];

            $ee_details = tEmployee::select('tEmployee.EmpID', 'tEmployee.dHired', 'tEmployee.Wname', 'tEmployee.LevelID', 'tEmployee.PayFreq', 'ZXBSAmt.BSAmt')
                ->leftJoin('ZXBSAmt', 'tEmployee.EmpID', '=', 'ZXBSAmt.EmpID')
                ->where('tEmployee.EmpID', '=', $employee)
                ->first();

            if (empty($ee_details)) {
                continue;
            }

            $date_hired = date('n', strtotime($ee_details->dHired));
            $year_hired = date('Y', strtotime($ee_details->dHired));

            $attendance = AttendanceSummary::where('pyear', '=', 2025)
                ->where('pmonth', '=', 'December')
                ->where('empid', '=', $employee)
                ->first();

            if (empty($attendance)) {
                continue;
            }

            $custom_payroll = CustomDeductions::select('tbl_custom_deductions_payroll.*')
                ->where('EmpID', $employee)
                ->where(function ($query) {
                    $query->where('tbl_custom_deductions_payroll.pmonth', 'December')
                        ->where('tbl_custom_deductions_payroll.pyear', 2025)
                        ->orWhere('tbl_custom_deductions_payroll.indefinite', 1);
                })
                ->orderBy('tbl_custom_deductions_payroll.id', 'desc')
                ->get();

            $old_details = DB::connection('sqlsrv')
                ->table('zxBSAmt_old')
                ->select('BSAmt')
                ->where('EmpID', $employee)
                ->orderBy('SalID', 'desc')
                ->first();

            if (empty($old_details)) {
                continue;
            }

            $current_salary = floatval($ee_details->BSAmt);
            $old_salary = floatval($old_details->BSAmt);
            $current_daily_rate = 0;
            $old_daily_rate = 0;
            $current_minute_rate = 0;
            $old_minute_rate = 0;

            if (trim($ee_details->PayFreq) == 'Monthly') {
                $current_daily_rate = floatval(($current_salary * 12) / 365);
                $old_daily_rate = floatval(($old_salary * 12) / 365);
                $current_minute_rate = floatval($current_daily_rate / 480);
                $old_minute_rate = floatval($old_daily_rate / 480);
            } else {
                $current_daily_rate = floatval(($current_salary));
                $old_daily_rate = floatval(($old_salary));
                $current_minute_rate = floatval($current_daily_rate / 480);
                $old_minute_rate = floatval($old_daily_rate / 480);
            }

            $current_rate_for_absences = $current_daily_rate;
            $old_rate_for_absences = $old_daily_rate;

            // late nd and ut
            if ($ee_details->LevelID == 3 || $ee_details->LevelID == 4) {
                $amounts['new']['ut'] = floatval($attendance->undertime) * $current_minute_rate;
                $amounts['new']['late'] = floatval($attendance->late) * $current_minute_rate;
                $amounts['new']['nd'] = floatval(($attendance->night_diff) * $current_minute_rate) * 0.10;

                // old
                $amounts['old']['ut'] = floatval($attendance->undertime) * $old_minute_rate;
                $amounts['old']['late'] = floatval($attendance->late) * $old_minute_rate;
                $amounts['old']['nd'] = floatval(($attendance->night_diff) * $old_minute_rate) * 0.10;
            }

            // suspensions and absences
            if ($date_hired == (12 == 1 ? 12 : (12 - 1))  && (int) $year_hired == (12 == 1 ? (2025 - 1) : 2025)) {
                //get absences of new hire since start of logs
                $absences_since_start_logs = $extraction->getAbsencesOfNewHire($employee);

                $amounts['new']['absences'] = floatval($absences_since_start_logs) * $current_rate_for_absences;
                $amounts['old']['absences'] = floatval($absences_since_start_logs) * $old_rate_for_absences;
            } else {
                $amounts['new']['absences'] += floatval($attendance->absent + $attendance->maternity_leave) * $current_rate_for_absences;
                $amounts['old']['absences'] += floatval($attendance->absent + $attendance->maternity_leave) * $old_rate_for_absences;
            }

            $amounts['new']['suspensions'] = floatval($attendance->suspension) * $current_rate_for_absences;
            $amounts['old']['suspensions'] = floatval($attendance->suspension) * $old_rate_for_absences;

            foreach ($custom_payroll as $val) {

                if (trim($val['type']) == 'EXCABS') {
                    $amounts['new']['absences'] = 0;
                    $amounts['old']['absences'] = 0;
                }
            }

            foreach ($custom_payroll as $val) {

                if (trim($val['type']) == 'EXCSUS') {
                    $amounts['new']['suspensions'] = 0;
                    $amounts['old']['suspensions'] = 0;
                }
            }
            // ot
            $get_overtime = OTDetails::select('lbOvType.OvRate', 'lbOvType.PlusXS', 'tOTDetails.*')
                ->join('lbOvType', 'lbOvType.OvID', '=', 'tOTDetails.ot_code')
                ->where('pmonth', '=', 'December')
                ->where('pyear', '=', 2025)
                ->where('empid', '=', $employee)
                ->get();

            foreach ($get_overtime as $ot) {
                $overtime_rate = ($ee_details->LevelID === 3) ? 1 : ($ot->OvRate / 100);
                $overtime_excess_rate = ($ee_details->LevelID === 3) ? 1 : ($ot->PlusXS / 100);
                $overtime_minute_8 = $ot->under_8;
                $overtime_minute_excess_8 = $ot->excess_8;

                //if ot code is 1 then compute differently
                if ((int) $ot->ot_code == 1) {
                    $current_overtime_amount_excess = (($current_minute_rate * $overtime_minute_excess_8) * $overtime_rate);
                    $old_overtime_amount_excess = (($old_minute_rate * $overtime_minute_excess_8) * $overtime_rate);
                } else {
                    $current_overtime_amount_excess = ((($current_minute_rate * $overtime_minute_excess_8) * $overtime_rate) * $overtime_excess_rate);
                    $old_overtime_amount_excess = ((($old_minute_rate * $overtime_minute_excess_8) * $overtime_rate) * $overtime_excess_rate);
                }

                //remove 2 and 6
                if (trim($ee_details->PayFreq) == 'Semi-Monthly' && ((int) $ot->ot_code == 3 || (int) $ot->ot_code == 7)) {
                    $overtime_rate -= 1;
                }

                //if ot is excess
                $current_overtime_amount_8 = ($current_minute_rate * $overtime_minute_8) * $overtime_rate;
                $old_overtime_amount_8 = ($old_minute_rate * $overtime_minute_8) * $overtime_rate;

                $amounts['new']['ot'] += floatval($current_overtime_amount_8 + $current_overtime_amount_excess);
                $amounts['old']['ot'] += floatval($old_overtime_amount_8 + $old_overtime_amount_excess);
            }

            // difference of old and new
            $new_total = ($amounts['new']['ot'] + $amounts['new']['nd']) - ($amounts['new']['late'] + $amounts['new']['ut'] + $amounts['new']['absences'] + $amounts['new']['suspensions']);

            $old_total = ($amounts['old']['ot']  + $amounts['old']['nd']) - ($amounts['old']['late'] + $amounts['old']['ut'] + $amounts['old']['absences'] + $amounts['old']['suspensions']);

            if ($old_total == 0 || ($new_total - $old_total) == 0) {
                continue;
            }

            $for_adjustments[] = (object) [
                'EmployeeID' => $ee_details->EmpID,
                'Name' => trim($ee_details->Wname),
                'old_amounts' => round($old_total, 4),
                'new_amounts' => round($new_total, 4),
                'difference' => round($new_total - $old_total, 4),
            ];
        }

        return $for_adjustments;
    }
}
