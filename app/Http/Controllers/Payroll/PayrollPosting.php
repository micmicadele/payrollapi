<?php


namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Reports\Payslip;
use App\Http\Helper\Utilities;
use App\Models\HistoryTracker;
use App\Models\Others\OngoingProcess;
use App\Models\PayrollExtraction\AdditionalPayroll;
use App\Models\PayrollExtraction\Adjustment;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\tLoan;
use App\Models\PayrollExtraction\tLoanHist;
use App\Models\PayrollExtraction\SMtLoanHist;
use App\Models\PayrollExtraction\Advances;
use App\Models\PayrollExtraction\AdvancesHist;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\EmployeeSuspensions;
use App\Models\PayrollExtraction\SMAdvancesHist;
use App\Models\PayrollExtraction\Insurance;
use App\Models\PayrollExtraction\InsuranceHistory;
use App\Models\PayrollExtraction\SMAdjustment;
use App\Models\PayrollExtraction\SMInsuranceHistory;
use App\Models\PayrollExtraction\SMPayMaster;
use App\Models\PayrollExtraction\TempDTRFinal;
use App\Models\PayrollPosting\LeaveHistory;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\PayrollExtraction\ZXBSAmt;
use Illuminate\Http\Request;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class PayrollPosting extends Controller
{

    public function getIncompleteDtr($date_periods)
    {
        $inc = array();
        $total_days = date('t', strtotime($date_periods->end_period));

        $temp_dtr = TempDTRFinal::select('tEmployee.wname', 'tEmployee.empid')
            ->leftJoin('tEmployee', 'tempDtrFinal.empid', '=', 'tEmployee.EmpID')
            ->whereBetween('tempDtrFinal.trdate', [$date_periods->start_period, $date_periods->end_period])
            ->where(function ($query) use ($date_periods) {
                $query->where('tEmployee.separatedate', '=', null)
                    ->orWhereDate('tEmployee.separatedate', '>', $date_periods->start_period);
            })
            ->distinct('tempDtrFinal.empid')
            ->get();

        foreach ($temp_dtr as $value) {
            $employee_dtr = TempDTRFinal::select('trdate')
                ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
                ->where('empid', '=', $value['empid'])
                ->groupBy('trdate')
                ->get();

            if (count($employee_dtr) != $total_days) {
                $data = [
                    'EmpID' => $value['empid'],
                    'Wname' => trim($value['wname']),
                    'count' => count($employee_dtr),
                ];

                array_push($inc, $data);
            }
        }

        return $inc;
    }

    public function checkIncompleteDtr(Request $request)
    {
        set_time_limit(0);

        $helper = new Utilities();
        $date_periods = $helper->dateRangeHandler((int) $request->pay_year, (int) $request->pay_month);

        // CHECK INCOMPLETE DAYS
        $is_incomplete_days = $this->getIncompleteDtr($date_periods);

        if (count($is_incomplete_days) > 0) {
            return response()->json(['message' => 'Some employees have an incomplete count of days', 'employees' => $is_incomplete_days, 'type' => 1]);
        }

        // CHECK LESS THAN ZERO SALARY
        $pay_month_name = date('F', strtotime($date_periods->start_period));

        $is_less_salary = $this->getZeroSalary($pay_month_name, (int) $request->pay_year);

        if (count($is_less_salary) > 0) {
            return response()->json(['message' => 'Some employees have less than zero salary', 'employees' => $is_less_salary, 'type' => 2]);
        }

        return response()->json(['message' => 'All Employees are ready for posting', 'employees' => []]);
    }


    public function getZeroSalary($pay_month_name, $pay_year)
    {
        $less_zero = array();

        $monthlies = Paymaster::select('empid', 'net as netpay')
            ->where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->where('net', '<', 0)
            ->get()
            ->toArray();

        $semi = SMPayMaster::select('empid', 'netpay')
            ->where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->where('netpay', '<', 0)
            ->get()
            ->toArray();

        $employees = array_merge($monthlies, $semi);

        foreach ($employees as $value) {
            $emp_details = tEmployee::select('wname')
                ->where('empid', $value['empid'])
                ->first();

            $data = [
                'EmpID' => $value['empid'],
                'Wname' => trim($emp_details?->wname),
                'Salary' => floatval($value['netpay']),
            ];

            array_push($less_zero, $data);
        }

        return $less_zero;
    }

    public function postPayroll(Request $request)
    {
        set_time_limit(0);
        //set default timezone
        $check_if_ongoing = OngoingProcess::whereIn('process', ['PAYROLL POSTING', 'DTR FINALIZATION', 'PAYROLL EXTRACTION', 'PAYREG GENERATION'])
            ->first();

        if (!empty($check_if_ongoing)) {
            return response()->json(['message' => 'Action is cancelled, ongoing ' . $check_if_ongoing->process], 400);
        }

        OngoingProcess::create([
            'process' => 'PAYROLL POSTING',
            'userID' => $request?->UserID,
        ]);

        $helper = new Utilities();
        $payslip = new Payslip();

        $pay_year = $request->pay_year;

        $pay_month_name = DateTime::createFromFormat('!m', $request->pay_month)->format('F');
        $date_periods = $helper->dateRangeHandler($pay_year, $request->pay_month);

        //save history of action with date and time and program name (add empid in future)
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'PAYROLL POSTING',
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $request?->UserID,
        ]);

        //  check if payroll is already posted
        $is_valid_for_posting = $this->checkIfValidForPosting($pay_month_name, $pay_year);

        if (!empty($is_valid_for_posting)) {
            return $is_valid_for_posting;
        }

        try {
            DB::beginTransaction();

            //post
            $this->postAdjustments($pay_month_name, $pay_year, $date_periods);

            //deduct loans
            $loans = $this->deductLoans($pay_month_name, $pay_year, $date_periods);

            //deduct advances
            $advances = $this->deductAdvances($pay_month_name, $pay_year, $date_periods);

            //deduct insurance
            $this->deductInsurance($pay_month_name, $pay_year, $date_periods);

            //set gptd and wttd
            $this->setPayToDate($pay_month_name, $pay_year);

            //finalize data
            $this->finalizeData($request);

            //post payroll data
            $this->postPayrollData($pay_month_name, $pay_year);

            //now start the process
            $this->deductLeave($pay_month_name, $pay_year);

            //send email after posting
            $payslip->sendEmail($request->pay_month, $pay_year);

            $affected = (array) ['loans' => $loans, 'advances' => $advances];

            OngoingProcess::where('process', '=', 'PAYROLL POSTING')
                ->delete();

            DB::commit();
            return  response()->json(['message' => 'Payroll for this period was successfully posted!', 'affected' => $affected], 200);
        } catch (QueryException $e) {
            DB::rollback();
            OngoingProcess::where('process', '=', 'PAYROLL POSTING')
                ->delete();
            return response()->json($e, 400);
        }
    }

    public function postAdjustments($pay_month_name, $pay_year, $date_periods)
    {
        SMAdjustment::where('startperiod', '=', $date_periods->start_period)
            ->where('endperiod', '=', $date_periods->end_period)
            ->update(['posted' => 1]);

        Adjustment::where('pmonth', '=', $pay_month_name)
            ->where('pyear', '=', $pay_year)
            ->update(['posted' => 1]);
    }

    public function finalizeData($request)
    {
        set_time_limit(0);

        $helper = new Utilities();
        $date_periods = $helper->dateRangeHandler(((int) $request->pay_month == 1 ? (int) $request->pay_year - 1 : (int) $request->pay_year), ((int) $request->pay_month == 1 ? 12 : ((int) $request->pay_month - 1)));

        //if not yet finalized then continue
        $data = TempDTRFinal::whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('empid', 'asc')
            ->orderBy('trdate', 'asc')
            ->get();

        foreach ($data as $value) {
            $dtr = (array) [
                "empid" => $value['empid'],
                "in1" => $value['in1'],
                "out1" => $value['out1'],
                "in2" => $value['in2'],
                "out2" => $value['out2'],
                "trdate" => $value['trdate'],
                "late" => ($value['late']),
                "ut" => ($value['ut']),
                "otcode" => $value['ot'] > 0 ? $value['otcode'] : 0,
                "ot" => ($value['ot']),
                "nd" => ($value['nd']),
                "absent" => ($value['absent']),
                "sl" => ($value['sl']),
                "el" => ($value['el']),
                "vl" => ($value['vl']),
                "bl" => ($value['bl']),
                "pl" => ($value['pl']),
                "ml" => ($value['ml']),
                "sus" => ($value['sus']),
                "ob" => ($value['ob']),
                "wfh" => ($value['wfh']),
                "wsus" => ($value['worksus']),
                "timeid" => (float) $value['timeid'],
                "hol" => (float) $value['hol'],
                "pmonth" => $value['pmonth'],
                "pyear" => $value['pyear'],
                "Remarks" => trim($value['Remarks']),
            ];
            //to

            $is_existing = DTRFinal::select('empid')
                ->where('empid', '=', $value['empid'])
                ->whereDate('trdate', '=', $value['trdate'])
                ->first();

            if (empty($is_existing)) {
                $create = DTRFinal::create($dtr);

                //then delete
                $temp = TempDTRFinal::find($value['uniqueid']);

                if (floatval($value['sus']) >= 0.5) {
                    EmployeeSuspensions::where('empid', '=', $value['empid'])
                        ->whereDate('dFrom', '=', $value['trdate'])
                        ->update(['done' => 1]);
                }

                if ($create) {
                    $temp->delete();
                }
            }
        }
    }

    public function deductLoans($pay_month_name, $pay_year, $date_periods)
    {
        $loans_affected = array();

        //monthlies
        $monthly = tLoanHist::select(
            'tLoan.LoanBal',
            'tLoan.IntBal',
            'tLoanHist.LTypeId',
            'tLoanHist.LoanID',
            'tLoanHist.LoanAmt',
            'tLoanHist.LTypeID',
            'tLoanHist.Principal',
        )
            ->join('tLoan', 'tLoan.LoanID', '=', 'tLoanHist.LoanID')
            ->where('tLoanHist.pmonth', '=', trim($pay_month_name))
            ->where('tLoanHist.pyear', '=', $pay_year)
            ->where('tLoanHist.from_payroll', 1)
            ->get()
            ->toArray();

        //semi-monthlies
        $semi = SMtLoanHist::select(
            'tLoan.LoanBal',
            'tLoan.IntBal',
            'tSMLoanHist.LTypeId',
            'tSMLoanHist.LoanID',
            'tSMLoanHist.LoanPay as LoanAmt',
            'tSMLoanHist.LTypeID',
            'tSMLoanHist.principal as Principal',
        )
            ->join('tLoan', 'tLoan.LoanID', '=', 'tSMLoanHist.LoanID')
            ->where('tSMLoanHist.startperiod', '=', $date_periods->start_period)
            ->where('tSMLoanHist.endperiod', '=', $date_periods->end_period)
            ->where('tSMLoanHist.from_payroll', 1)
            ->get()
            ->toArray();

        $all_loans = array_merge($monthly, $semi);

        foreach ($all_loans as $emp) {

            $loan_id = $emp['LoanID'];
            $loan_type = $emp['LTypeId'];
            $total_deducted = ($this->getTotalDeductionsLoans($loan_id));
            $loan_balance =  floatval($emp['IntBal']) - floatval($total_deducted->Deducted);
            $loan_payment = $emp['LoanAmt'];
            $loan_principal  = $emp['Principal'];

            if ($loan_type == 3 && $loan_principal > 0) {
                $loan_balance -= $loan_principal;
            }

            $loan_details = tLoan::find($loan_id);

            $loan_done = $loan_details->Done == null ? 0 : $loan_details->Done;

            if ($loan_balance <= 0 && $loan_details->Done == 0) {
                $loan_done = 1;
            }

            $loan_details->update([
                'LoanBal' => number_format($loan_balance, 2, '.', ''), // this have issue converting data type -kerbx
                'Done' => $loan_done,
            ]);

            array_push($loans_affected, [
                'LoanID' => $loan_id,
                'EmpID' => $loan_details->EmpID,
                'Amount' => $loan_details->LoanAmt,
                'Payment' => $loan_payment,
                'Balance_After_Posting' => $loan_balance,
            ]);
        }

        return $loans_affected;
    }

    public function deductInsurance($pay_month_name, $pay_year, $date_periods)
    {
        //insurances monthlies
        $monthly = InsuranceHistory::select('tInsurance.term', 'tInsuranceHist.PremAmt', 'tInsuranceHist.InsGroup')
            ->join('tInsurance', 'tInsurance.instrid', '=', 'tInsuranceHist.insgroup')
            ->where('tInsuranceHist.pmonth', '=', trim($pay_month_name))
            ->where('tInsuranceHist.pyear', '=', $pay_year)
            ->get()
            ->toArray();

        //insurances dailies
        $semi = SMInsuranceHistory::select('tInsurance.term', 'tSMInsuranceHist.PremAmt', 'tSMInsuranceHist.InsGroup')
            ->join('tInsurance', 'tInsurance.instrid', '=', 'tSMInsuranceHist.insid')
            ->where('tSMInsuranceHist.startperiod', '=', $date_periods->start_period)
            ->where('tSMInsuranceHist.endperiod', '=', $date_periods->end_period)
            ->get()
            ->toArray();

        $all_insurance = array_merge($monthly, $semi);

        foreach ($all_insurance as $emp) {

            $insurance_id = $emp['InsGroup'];
            $insurance_terms = $emp['term'];

            $insurance_details = Insurance::find($insurance_id);

            $insurance_done = $insurance_details->done;

            if ($insurance_terms > 0) {
                $insurance_terms -= 1;
                if ($insurance_terms <= 0) {
                    $insurance_done = 1;
                    $insurance_terms = 0;
                }
            }

            $insurance_details->update([
                'term' => $insurance_terms,
                'Done' => $insurance_done,
            ]);
        }
    }

    public function deductAdvances($pay_month_name, $pay_year, $date_periods)
    {
        $advances_affected = array();
        //advances monthlies
        $monthly = AdvancesHist::select('tAdvances.advBal', 'tAdvances.advamount', 'tAdvancesHist.AdvId', DB::raw('tAdvancesHist.advdue as advpay'))
            ->join('tAdvances', 'tAdvances.AdvNumber', '=', 'tAdvancesHist.AdvId')
            ->where('tAdvancesHist.pmonth', '=', trim($pay_month_name))
            ->where('tAdvancesHist.pyear', '=', $pay_year)
            ->where('tAdvancesHist.from_payroll', 1)
            ->get()
            ->toArray();

        //advances dailies
        $semi = SMAdvancesHist::select('tAdvances.advBal', 'tAdvances.advamount', 'tSMAdvanceHist.AdvId', 'tSMAdvanceHist.advpay')
            ->join('tAdvances', 'tAdvances.AdvNumber', '=', 'tSMAdvanceHist.AdvId')
            ->where('tSMAdvanceHist.startperiod', '=', $date_periods->start_period)
            ->where('tSMAdvanceHist.endperiod', '=', $date_periods->end_period)
            ->where('tSMAdvanceHist.from_payroll', 1)
            ->get()
            ->toArray();

        $all_advances = array_merge($monthly, $semi);

        foreach ($all_advances as $emp) {
            $advances_number = $emp['AdvId'];
            $advances_due = $emp['advpay'];
            $total_deducted = ($this->getTotalDeductionsAdvances($advances_number));

            $advances_balance = floatval($emp['advamount']) - floatval($total_deducted->Deducted);

            $advances_details = Advances::find($advances_number);

            $advances_done = $advances_details->done  == null ? 0 : $advances_details->done;

            if ($advances_balance <= 0) {
                $advances_done = 1;
            }

            $advances_details->update([
                'advBal' => number_format($advances_balance, 2, '.', ''),
                'done' => $advances_done,
            ]);

            array_push($advances_affected, [
                'AdvNumber' => $advances_number,
                'EmpID' => $advances_details->empid,
                'Amount' => $advances_details->advamount,
                'Payment' => $advances_due,
                'Balance_After_Posting' => $advances_balance,
            ]);
        }

        return $advances_affected;
    }

    public function getTotalDeductionsAdvances($adv_id)
    {
        $advances = Advances::select(
            DB::raw("
            COALESCE((SELECT SUM(advdue) FROM tAdvancesHist WHERE tAdvancesHist.AdvId = tAdvances.AdvNumber) ,0) +
            COALESCE((SELECT SUM(advpay) FROM tSMAdvanceHist WHERE tSMAdvanceHist.AdvId = tAdvances.AdvNumber) ,0) AS Deducted
        "),
        )
            ->where('tAdvances.AdvNumber', '=', $adv_id)
            ->orderBy('advdate', 'desc')
            ->first();

        return $advances;
    }

    public function getTotalDeductionsLoans($loan_id)
    {
        $loans = tLoan::select(
            DB::raw("
        COALESCE((SELECT SUM(LoanAmt) FROM tLoanHist WHERE tLoanHist.LoanID = tLoan.LoanID) ,0) +
        COALESCE((SELECT SUM(LoanPay) FROM tSMLoanHist WHERE tSMLoanHist.LoanID = tLoan.LoanID) ,0) AS Deducted
    "),
        )
            ->where('tLoan.LoanID', '=', $loan_id)
            ->orderBy('LDate', 'desc')
            ->first();

        return $loans;
    }

    public function deductLeave($pay_month_name, $pay_year)
    {
        $get_vl_and_sl_used = AttendanceSummary::select('empid', 'vacation_leave', 'emergency_leave', 'sick_leave', 'pay_freq')
            ->where('pmonth', '=', $pay_month_name)
            ->where('pyear', '=', $pay_year)
            ->get();

        foreach ($get_vl_and_sl_used as $leave) {
            $vl = $leave->vacation_leave;
            $el = $leave->emergency_leave;

            $sl = $leave->sick_leave;
            $empid = $leave->empid;
            $pay_freq = trim($leave->pay_freq);

            $get_leave_credits = LeaveHistory::find($empid);

            if (!empty($get_leave_credits)) {
                $vl_balance = $get_leave_credits->vlbalance;
                $vl_used = $get_leave_credits->vlused;
                $sl_balance = $get_leave_credits->slbalance;
                $sl_used = $get_leave_credits->slused;

                $vl_balance -= ($vl + $el);
                $vl_used += ($vl + $el);
                $sl_balance -= $sl;
                $sl_used += $sl;

                if ($pay_freq == 'Monthly') {
                    //update paymasters
                    $tpay = PayMaster::select('sl', 'vl')
                        ->where('empid', $empid)
                        ->where('pmonth', $pay_month_name)
                        ->where('pyear', $pay_year)
                        ->first();

                    if (empty($tpay)) {
                        continue;
                    }

                    if (($vl > 0 && (float) $tpay->vl > 0) || ((float) $tpay->sl > 0 && $sl > 0)) {
                        continue;
                    }
                } else if ($pay_freq == 'Semi-Monthly') {
                    $tpay = SMPayMaster::select('vlleft', 'slleft')
                        ->where('empid', $empid)
                        ->where('pmonth', $pay_month_name)
                        ->where('pyear', $pay_year)
                        ->first();

                    if (empty($tpay)) {
                        continue;
                    }

                    if (($vl > 0 && (float) $tpay->vlleft > 0) || ((float) $tpay->slleft > 0 && $sl > 0)) {
                        continue;
                    }
                }

                $get_leave_credits->update([
                    'vlbalance' => $vl_balance,
                    'vlused' => $vl_used,
                    'slbalance' => $sl_balance,
                    'slused' => $sl_used,
                ]);

                tEmployee::find($empid)
                    ->update([
                        'vl' => $vl_balance,
                        'sl' => $sl_balance,
                    ]);

                if ($pay_freq == 'Monthly') {
                    //update paymasters
                    PayMaster::where('empid', $empid)
                        ->where('pmonth', $pay_month_name)
                        ->where('pyear', $pay_year)
                        ->update([
                            'vl' => $vl_balance,
                            'sl' => $sl_balance,
                        ]);
                } else if ($pay_freq == 'Semi-Monthly') {
                    SMPayMaster::where('empid', $empid)
                        ->where('pmonth', $pay_month_name)
                        ->where('pyear', $pay_year)
                        ->update([
                            'vlleft' => $vl_balance,
                            'slleft' => $sl_balance,
                        ]);
                }
            }
        }
    }

    public function setPayToDate($pay_month_name, $pay_year)
    {

        $monthlies = Paymaster::select('empid', 'gptd', 'wttd', DB::raw("pay_freq = 'monthly'"))
            ->where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->get()
            ->toArray();

        $semi = SMPayMaster::select('empid', 'gptd', 'wttd',  DB::raw("pay_freq = 'semi'"))
            ->where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->get()
            ->toArray();

        $all_employees_in_payroll = array_merge($monthlies, $semi);

        foreach ($all_employees_in_payroll as $emp) {
            $empid = $emp['empid'];

            $BSalary = ZXBSAmt::find($empid);

            if (!empty($BSalary)) {
                $gptd = $BSalary['GPTD'];
                $wttd = $BSalary['WTTD'];

                $gptd += $emp['gptd'];
                $wttd += $emp['wttd'];

                $BSalary->update(['WTTD' => $wttd, 'GPTD' => $gptd]);

                if ($emp['pay_freq'] == 'monthly') {
                    //update paymasters
                    PayMaster::where('empid', $empid)
                        ->where('pmonth', $pay_month_name)
                        ->where('pyear', $pay_year)
                        ->update([
                            'gptd' => $gptd,
                            'wttd' => $wttd,
                        ]);
                } else if ($emp['pay_freq'] == 'semi') {
                    SMPayMaster::where('empid', $empid)
                        ->where('pmonth', $pay_month_name)
                        ->where('pyear', $pay_year)
                        ->update([
                            'gptd' => $gptd,
                            'wttd' => $wttd,
                        ]);
                }
            }
        }
    }

    public function postPayrollData($pay_month_name, $pay_year)
    {
        //post processed data
        PayMaster::where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->update(['spay' => 1]);

        SMPayMaster::where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->update(['Posted' => "T"]);
        //end
    }

    public function checkIfValidForPosting($pay_month_name, $pay_year)
    {
        //check if payroll is already posted
        $processed_payroll_data = PayMaster::where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->where('spay', '=', 1)
            ->get();

        $process_payroll_data_semi = SMPayMaster::select('tEmployee.wname', 'tSMPayMaster.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tSMPaymaster.empid')
            ->where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->where('Posted', '=', 'T')
            ->get();

        if (count($processed_payroll_data) > 0 || count($process_payroll_data_semi) > 0) {
            //there are already posted payroll data
            return  response()->json(['message' => 'Payroll for this period already posted!', 'data' => array_merge(['monthlies' => $processed_payroll_data], ['semi-monthlies' => $process_payroll_data_semi])], 200);
        }

        //check if with data already
        $monthlies_payroll = Paymaster::select('empid')
            ->where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->first();

        $semi_payroll = SMPayMaster::select('empid')
            ->where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->first();

        if (empty($monthlies_payroll) && empty($semi_payroll)) {
            //no data found
            return  response()->json(['message' => 'There are no Payroll Exraction data as of yet!', 'data' => []], 400);
        }

        $monthlies = Paymaster::select('empid')
            ->where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->where('net', '<', 0)
            ->get()
            ->toArray();

        $semi = SMPayMaster::select('empid')
            ->where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->where('netpay', '<', 0)
            ->get()
            ->toArray();

        if (count($monthlies) > 0 || count($semi) > 0) {
            //no data found
            return  response()->json(['message' => 'Unable to continue some salary is less than zero!', 'data' => array_merge($monthlies, $semi)], 400);
        }
    }

    public function getLoansAndAdvancesWithDiscrep(object $data)
    {

        $type = $data->type;
        $pay_month = $data->pmonth;
        $pay_year = $data->pyear;

        set_time_limit(0);
        $tables = (array)
        [
            'loan' =>  ['table' => 'tLoan', 'monthly_hist' => 'tLoanHist', 'semi_hist' => 'tSMLoanHist'],
            'advances' => ['table' => 'tAdvances', 'monthly_hist' => 'tAdvancesHist', 'semi_hist' => 'tSMAdvanceHist'],
        ];

        $columns = (array) [
            'loan' => (object) [
                'ID' => 'LoanID',
                'Amount' => 'LoanAmt',
                'Due' => 'LoanDue',
                'Hist_Due' => ['monthly' => 'LoanAmt', 'semi' => 'LoanDue'],
                'Balance' => 'LoanBal',
            ],
            'advances' => (object) [
                'ID' => 'AdvNumber',
                'Amount' => 'advamount',
                'Due' => 'advdue',
                'Hist_Due' => ['monthly' => 'advdue', 'semi' => 'advdue'],
                'Balance' => 'advBal',
            ],
        ];

        $employees_with_discrep = array();

        $data = DB::connection('sqlsrv')
            ->table($tables[$type]['table'] . ' as table_chosen')
            ->select(
                'table_chosen.' . $columns[$type]->ID . ' as ref_no',
                DB::raw('RTRIM(tEmployee.Wname) as name'),
                'table_chosen.' . $columns[$type]->Balance . ' as balance_in_data',
                'table_chosen.' . $columns[$type]->Due . ' as monthly_due',
                'table_chosen.' . $columns[$type]->Amount . ' as total_amount',
                'table_chosen.Done',
            )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'table_chosen.empid')
            ->where('table_chosen.empid', '>', 0)
            ->where('tEmployee.eRem', 'Active')
            ->orderBy('tEmployee.Wname', 'asc')
            ->get();

        foreach ($data as $emp_data) {
            $ref_no = $emp_data->ref_no;
            $total_deducted = 0;

            //sum monthly deductions
            $monthly_sum = DB::connection('sqlsrv')
                ->table($tables[$type]['monthly_hist'])
                ->select(
                    DB::raw('coalesce(SUM(' . $columns[$type]->Hist_Due['monthly'] . '),0) as total'),
                )
                ->where($columns[$type]->ID, $ref_no)
                ->where('pmonth', '=', $pay_month)
                ->where('pyear', '=', $pay_year)
                ->first();

            //sum semi deductions
            $semi_sum = DB::connection('sqlsrv')
                ->table($tables[$type]['semi_hist'])
                ->select(
                    DB::raw('coalesce(SUM(' . $columns[$type]->Hist_Due['semi'] . '),0) as total'),
                )
                ->where($columns[$type]->ID, $ref_no)
                ->where('pmonth', '=', $pay_month)
                ->where('pyear', '=', $pay_year)
                ->first();

            //add total deducted from payroll
            $total_deducted += $monthly_sum->total;

            $total_deducted += $semi_sum->total;

            //check if with discrep

            //compute
            $emp_data->total_deducted = number_format($total_deducted, 2);

            $emp_data->difference = number_format($emp_data->total_amount - $total_deducted, 2);

            //push to arr
            array_push($employees_with_discrep, $emp_data);
        }

        return $employees_with_discrep;
    }
}
