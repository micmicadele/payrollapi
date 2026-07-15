<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Helper\Utilities;
use App\Models\HistoryTracker;
use App\Models\Libraries\DVPayco;
use App\Models\Libraries\SSSLibrary;
use App\Models\Libraries\SSSMPFLibrary;
use App\Models\Libraries\TaxTableLibrary;
use App\Models\Others\OngoingProcess;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\OTDetails;
use App\Models\PayrollExtraction\tLoan;
use App\Models\PayrollExtraction\tLoanHist;
use App\Models\PayrollExtraction\SMtLoanHist;
use App\Models\PayrollExtraction\Advances;
use App\Models\PayrollExtraction\AdvancesHist;
use App\Models\PayrollExtraction\SMAdvancesHist;
use Illuminate\Database\QueryException;
use App\Models\PayrollExtraction\Insurance;
use App\Models\PayrollExtraction\InsuranceHistory;
use App\Models\PayrollExtraction\Adjustment;
use App\Models\PayrollExtraction\CustomDeductions;
use App\Models\PayrollExtraction\ExecutivePayroll;
use App\Models\PayrollExtraction\PayAnalysis;
use App\Models\PayrollExtraction\SMAdjustment;
use App\Models\PayrollExtraction\SMInsuranceHistory;
use App\Models\PayrollExtraction\SMPayMaster;
use App\Models\PayrollExtraction\TempDTRFinal;
use Illuminate\Http\Request;
use DateTime;
use Illuminate\Support\Facades\DB;

class Extraction extends Controller
{
    private $diff_sal = [
        129,
        702,
        64,
        323,
        176,
        274,
        1068,
        350,
        353,
        338,
        66,
        386,
        997,
        428,
        325,
        222,
        614,
        543,
        65,
        10,
        54,
        101,
        1148,
        448,
        6,
        247,
        720,
        28,
        1207,
        1045,
        290,
        1173,
        5,
        59,
        413,
        276
    ];

    public function extractPayroll(Request $request)
    {
        $helper = new Utilities();

        //time limit for maximum execution time set to none
        set_time_limit(0);
        //set default timezone

        $check_if_ongoing = OngoingProcess::whereIn('process', ['PAYROLL POSTING', 'DTR FINALIZATION', 'PAYROLL EXTRACTION', 'PAYREG GENERATION'])
            ->first();

        if (!empty($check_if_ongoing)) {
            return response()->json(['message' => 'Action is cancelled, ongoing ' . $check_if_ongoing->process], 400);
        }

        OngoingProcess::create([
            'process' => 'PAYROLL EXTRACTION',
            'userID' => $request?->UserID,
        ]);

        $pay_year = $request->pay_year;

        //declare arrays for viewing
        $monthlies_data = array();
        $semi_monthlies_data = array();
        $total_loan_discreps = array();
        $total_adv_discreps = array();

        $pay_month_name = DateTime::createFromFormat('!m', $request->pay_month)->format('F');
        $date_periods = $helper->dateRangeHandler($pay_year, $request->pay_month);

        $start_period = $date_periods->start_period;
        $end_period = $date_periods->end_period;

        //save history of action with date and time and program name (add empid in future)
        HistoryTracker::create([
            'program_name' => 'PAYROLLv2',
            'action_type' => 'PAYROLL EXTRACTION',
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $request?->UserID,
        ]);

        //  check if payroll is already posted
        $is_posted = $this->checkDataIfExisting($pay_month_name, $pay_year, $date_periods);

        if (!empty($is_posted)) {

            OngoingProcess::where('process', '=', 'PAYROLL EXTRACTION')
                ->delete();

            return  response()->json(['message' => 'Payroll for this period already posted!', 'payroll' => $is_posted], 200);
        }

        //check if with data already
        $processed_attendance_summary = AttendanceSummary::select('empid')
            ->where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->first();

        if (empty($processed_attendance_summary)) {

            OngoingProcess::where('process', '=', 'PAYROLL EXTRACTION')
                ->delete();

            return  response()->json(['message' => 'There are no Attendance Summary data as of yet!'], 400);
        }

        //check no basic pay
        $with_issues = $this->getNoBasicAndHobby($pay_month_name,  $pay_year);

        if ($with_issues) {
            OngoingProcess::where('process', '=', 'PAYROLL EXTRACTION')
                ->delete();
            return $with_issues;
        }

        //remove history
        $this->deleteHistory($pay_month_name, $pay_year, $date_periods);

        //now start the process
        $extract_attendance_summary = AttendanceSummary::select(
            'tEmployee.EmpID',
            'tEmployee.Wname',
            'tEmployee.Division',
            'tEmployee.PayCo',
            'tEmployee.PayFreq',
            'tEmployee.atmacctnum',
            'tEmployee.Department',
            'tEmployee.positn',
            'tEmployee.levelid',
            'tEmployee.timeid',
            'tEmployee.PAGCON',
            'tEmployee.PagIBIGMP2',
            'tEmployee.esssstat',
            'tEmployee.sect',
            DB::raw("REPLACE(RTRIM(tEmployee.hobby), CHAR(160), '') as account_code"),
            'zxBSAmt.BSAmt',
            'zxBSAmt.allowt',
            'zxBSAmt.tshield',
            'zxBSAmt.ecola',
            'tEmployee.KTF',
            'tEmployee.ktf_investment',
            'tEmployee.SSSNo',
            'tEmployee.TIN',
            'tEmployee.PAGNo',
            'tEmployee.BSalary',
            'tEmployee.dHired',
            'tSummOfAttendance.*'
        )
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tSummOfAttendance.empid')
            ->join('zxBSAmt', 'zxbsamt.EmpID', '=', 'tSummOfAttendance.empid')
            ->where('tEmployee.eRem', '=', 'Active')
            ->where(function ($query) use ($end_period) {
                $query->where('tEmployee.PayrollCutoff', '=', null)
                    ->orWhere('tEmployee.PayrollCutoff', '<=', date('Y-m-15', strtotime($end_period)));
            })
            ->where('pmonth', '=', $pay_month_name)
            ->where('pyear', '=', $pay_year)
            ->where('tEmployee.payrollinclusion', '=', 1)
            ->orderBy('tEmployee.Wname', 'desc')
            ->get();

        foreach ($extract_attendance_summary as $pay) {
            $employee_id = $pay->EmpID;
            $complete_date_hired = trim($pay->dHired);
            $date_hired = date('n', strtotime($pay->dHired));
            $year_hired = date('Y', strtotime($pay->dHired));
            $process_month = date('n', strtotime($start_period));
            $level_id = (int) $pay->levelid;
            $time_id = $pay->timeid;
            $paying_company = trim($pay->PayCo);
            $employee_name = trim($pay->Wname);
            $division = trim($pay->Division);
            $department  = trim($pay->Department);
            $position = trim($pay->positn);
            $atm = trim($pay->atmacctnum);
            $payroll_frequency = trim($pay->PayFreq);
            $basic_pay = floatval($pay->BSAmt);
            $allowance = floatval($pay->allowt);
            $tax_shield = floatval($pay->tshield);
            $pagibig = floatval($pay->PAGCON);
            $pagibig_mp2 = floatval($pay->PagIBIGMP2);
            $premium = trim($pay->esssstat);
            $ecola = floatval($pay->ecola);
            $premiumContinuation = trim($pay->sect);
            $pagibig_premium = floatval($pagibig) + floatval($pagibig_mp2);
            $ktf_equity = floatval($pay->KTF);
            $ktf_investment = floatval($pay?->ktf_investment ? $pay->ktf_investment : 0);
            $calamity_fund = floatval($pay->BSalary);
            $sss_number = ($pay->SSSNo);
            $tin_number = ($pay->TIN);
            $pagibig_number = ($pay->PAGNo);
            $account_code = trim($pay->account_code);

            $old_sal = 0;
            $old_basic_income = 0;
            //add empid conditions (if empid is in diffsal array then change bsamt amount)
            if (in_array($employee_id, $this->diff_sal)) {
                $old_salary = DB::connection('sqlsrv')
                    ->table('zxBSAmt_old')
                    ->select('BSAmt')
                    ->where('EmpID', $employee_id)
                    ->orderBy('SalID', 'desc')
                    ->first();

                if (!empty($old_salary)) {
                    $old_basic_income = floatval($old_salary->BSAmt);
                }
            }

            //remove this condition, moved to upper layer of conditions
            // if ($basic_pay == 0.00) {
            //     return  response()->json(['message' => $employee_name . ' has no encoded basic pay!'], 400);
            // }

            // if (empty($account_code)) {
            //     return  response()->json(['message' => $employee_name . ' has no encoded account code!'], 400);
            // }

            $custom_payroll = CustomDeductions::select('tbl_custom_deductions_payroll.*')
                ->where('EmpID', $employee_id)
                ->where(function ($query) use ($pay_month_name, $pay_year) {
                    $query->where('tbl_custom_deductions_payroll.pmonth', $pay_month_name)
                        ->where('tbl_custom_deductions_payroll.pyear', $pay_year)
                        ->orWhere('tbl_custom_deductions_payroll.indefinite', 1);
                })
                ->orderBy('tbl_custom_deductions_payroll.id', 'desc')
                ->get();

            //check dv payco and add if not existing
            $dv_payco = $this->determineDVPayco($paying_company, $division, $level_id);

            if ($dv_payco) {
                OngoingProcess::where('process', '=', 'PAYROLL EXTRACTION')
                    ->where('userID', '=', $request?->UserID)
                    ->delete();
                return response()->json(['message' => 'No Profiled DV Payco Grouping for ' . $division], 400);
            }

            //initialize all variables
            //start of computation
            $late = 0;
            $undertime = 0;
            $night_differential = 0;
            $absent = 0;
            //advances
            $total_advances = 0;
            // total overtime
            $total_overtime = 0;
            //loans
            $total_loan = 0;
            //insurance
            $total_insurance = 0;
            //adjustments
            $total_adjustment = 0;


            if ($payroll_frequency == 'Monthly') {
                $daily_rate = floatval(($basic_pay * 12) / 365);
            } else {
                $daily_rate = $basic_pay;
            }

            $rate_to_use_for_absences = $daily_rate;

            $hourly_rate = floatval($daily_rate / 8);
            $minute_rate = floatval($hourly_rate / 60);

            if ($old_sal > 0) {
                if ($payroll_frequency == 'Monthly') {
                    $rate_to_use_for_absences = floatval((($old_sal * 12) / 365));
                    $hourly_rate = floatval((($old_sal * 12) / 365) / 8);
                } else {
                    $rate_to_use_for_absences = floatval($old_sal);
                    $hourly_rate = floatval($old_sal / 8);
                }

                $minute_rate = floatval($hourly_rate / 60);
            }

            if ($level_id == 3 || $level_id == 4) {
                $late += floatval($pay->late * $minute_rate);
                $undertime += floatval($pay->undertime * $minute_rate);
                $night_differential += (floatval($pay->night_diff) * $minute_rate) * 0.1;
            }

            //weird condition i know but this condition works even if datehired was december last year
            //remove deductions for new employees
            if ($date_hired == ($process_month == 1 ? 12 : ($process_month - 1))  && (int) $year_hired == ($process_month == 1 ? ($pay_year - 1) : $pay_year)) {
                //get absences of new hire since start of logs
                $absences_since_start_logs = $this->getAbsencesOfNewHire($employee_id);

                $absent += floatval($absences_since_start_logs) * $rate_to_use_for_absences;
            } else {
                $absent += floatval($pay->absent + $pay->maternity_leave) * $rate_to_use_for_absences;
            }

            foreach ($custom_payroll as $val) {

                if (trim($val['type']) == 'EXCABS') {
                    $absent = 0;
                }
            }

            $suspension = floatval($pay->suspension * $rate_to_use_for_absences);

            foreach ($custom_payroll as $val) {

                if (trim($val['type']) == 'EXCSUS') {
                    $suspension = 0;
                }
            }

            //remove snwh (April 11th 2024)
            $holiday = floatval($pay->unrendered_LH) + floatval($pay->rendered_LH);

            //remove work sus - Feb 14, 2024 abigail lopez || floatval($pay->work_suspension) +  floatval($pay->ot_count)
            $days_work_to_pay = (floatval($pay->days_work) + floatval($pay->official_business) + floatval($pay->work_from_home) + floatval($pay->vacation_leave) + floatval($pay->emergency_leave) + floatval($pay->sick_leave) + floatval($pay->bereavement_leave) + floatval($pay->paternity_leave));

            $basic_income = ($payroll_frequency == 'Monthly') ? floatval($basic_pay) : floatval(($days_work_to_pay + $holiday) * $daily_rate);

            //overtimegit
            $get_overtime = OTDetails::select('lbOvType.OvRate', 'lbOvType.PlusXS', 'tOTDetails.*')
                ->join('lbOvType', 'lbOvType.OvID', '=', 'tOTDetails.ot_code')
                ->where('pmonth', '=', trim($pay_month_name))
                ->where('pyear', '=', $pay_year)
                ->where('empid', '=', $employee_id)
                ->get();

            //no ot for managers above
            if ($level_id == 3 || $level_id == 4) {
                foreach ($get_overtime as $ot) {
                    $overtime_id = $ot->uid;
                    $overtime_rate = ($level_id === 3) ? 1 : ($ot->OvRate / 100);
                    $overtime_excess_rate = ($level_id === 3) ? 1 : ($ot->PlusXS / 100);
                    $overtime_minute_8 = $ot->under_8;
                    $overtime_minute_excess_8 = $ot->excess_8;

                    //if ot code is 1 then compute differently
                    if ((int) $ot->ot_code == 1) {
                        $overtime_amount_excess_8 = (($minute_rate * $overtime_minute_excess_8) * $overtime_rate);
                    } else {
                        $overtime_amount_excess_8 = ((($minute_rate * $overtime_minute_excess_8) * $overtime_rate) * $overtime_excess_rate);
                    }

                    //remove 2 and 6
                    if ($payroll_frequency == 'Semi-Monthly' && ((int) $ot->ot_code == 3 || (int) $ot->ot_code == 7)) {
                        $overtime_rate -= 1;
                    }

                    //if ot is excess
                    $overtime_amount_8 = ($minute_rate * $overtime_minute_8) * $overtime_rate;

                    //update ot amounts
                    OTDetails::where('uid', '=', $overtime_id)->update([
                        'amount_8' => round($overtime_amount_8, 4),
                        'amount_excess_8' => round($overtime_amount_excess_8, 4),
                    ]);

                    $total_overtime += floatval($overtime_amount_8 + $overtime_amount_excess_8);
                }
            }

            //fetch and compute loans
            $get_loan = tLoan::select('LoanDue', 'LoanBal', 'LoanID', 'LTypeID', 'Descript', 'Dept', 'IntBal')
                ->where('empid', '=', $employee_id)
                ->where(DB::raw('COALESCE(done,0)'), '=', 0)
                ->where(function ($query) use ($end_period) {
                    $query->where('FirstDueDate', '=', null)
                        ->orWhere('FirstDueDate', '<=', $end_period);
                })
                ->get();

            foreach ($custom_payroll as $val) {

                if (trim($val['type']) == 'EXCLOAN') {
                    $get_loan = [];
                }
            }

            foreach ($get_loan as $loan) {
                $loan_id = $loan->LoanID;
                $total_deducted_loans = $this->getTotalDeductionsLoans($loan_id);
                $loan_typeid = $loan->LTypeID;
                $loan_description = $loan->Descript;
                $loan_due = floatval($loan->LoanDue) + 100;
                $loan_current_due = floatval($loan->LoanDue);
                $loan_balance = floatval($loan->IntBal) - floatval($total_deducted_loans->Deducted);
                $loan_interest_rate = floatval($loan->Dept);

                if ($loan_balance > 0) {

                    if ($loan_balance <= $loan_due && $loan_balance > 0) {
                        $loan_current_due = $loan_balance;
                    }

                    $interest = round($loan_balance * $loan_interest_rate, 4);
                    $principal = round($loan_current_due - $interest, 4);

                    if ($payroll_frequency == "Monthly") {
                        tLoanHist::create([
                            'LoanID' => $loan_id,
                            'EmpID' => $employee_id,
                            'LTypeID' => $loan_typeid,
                            'Descript' => $loan_description,
                            'LoanBal' => round($loan_balance, 4),
                            'LoanAmt' => round($loan_current_due, 4),
                            'Interest' => $interest,
                            'Principal' => $principal,
                            'PMonth' => $pay_month_name,
                            'PYear' => $pay_year,
                            'from_payroll' => 1,
                        ]);
                    } else {
                        SMtLoanHist::create([
                            'LoanID' => $loan_id,
                            'EmpID' => $employee_id,
                            'LTypeID' => $loan_typeid,
                            'Descript' => $loan_description,
                            'LoanDue' => round($loan_current_due, 4),
                            'LoanPay' => round($loan_current_due, 4),
                            'LoanBal' => round($loan_balance, 4),
                            'interest' => $interest,
                            'principal' => $principal,
                            'startperiod' => $start_period,
                            'endperiod' => $end_period,
                            'pmonth' => $pay_month_name,
                            'pyear' => $pay_year,
                            'from_payroll' => 1,
                        ]);
                    }

                    $loans_affected = [
                        'LoanID' => $loan_id,
                        'Name' => $employee_name,
                        'Payment' => $loan_current_due,
                        'Balance' => $loan_balance,
                        'Description' => $loan_description,
                    ];

                    array_push($total_loan_discreps, $loans_affected);

                    $total_loan += $loan_current_due;
                }
            }


            //fetch and compute insurances
            $get_insurance = Insurance::select('tInsurance.InsTrID', 'tInsurance.InsID', 'lbInsurance.InsType', 'tInsurance.PREM')
                ->join('lbInsurance', 'lbInsurance.InsID', '=', 'tInsurance.InsID')
                ->where('empid', '=', $employee_id)
                ->where(DB::raw('COALESCE(done,0)'), '=', 0)
                ->get();

            foreach ($get_insurance as $insurance) {
                $insurance_group = $insurance->InsTrID;
                $insurance_id = $insurance->InsID;
                $insurance_instype = $insurance->InsType;
                $insurance_premium = $insurance->PREM;

                if ($payroll_frequency == "Monthly") {
                    InsuranceHistory::create([
                        'EmpID' => $employee_id,
                        'InsID' => $insurance_id,
                        'InsGroup' => $insurance_group,
                        'Descript' => $insurance_instype,
                        'PremAmt' => $insurance_premium,
                        'pmonth' => $pay_month_name,
                        'pyear' => $pay_year,
                    ]);
                } else {
                    SMInsuranceHistory::create([
                        'EmpID' => $employee_id,
                        'InsID' => $insurance_id,
                        'InsGroup' => $insurance_group,
                        'Descript' => $insurance_instype,
                        'HalfAmt' => $insurance_premium,
                        'PremAmt' => $insurance_premium,
                        'startperiod' => $start_period,
                        'endperiod' => $end_period,
                        'pmonth' => $pay_month_name,
                        'pyear' => $pay_year,
                    ]);
                }

                $total_insurance += $insurance_premium;
            }

            //adjustment
            //consider deductions through adjustment
            if ($payroll_frequency == "Monthly") {
                $get_adjustments = Adjustment::select(DB::raw('sum(amt) as adjamt'))
                    ->where('empid', '=', $employee_id)
                    ->where('pmonth', '=', $pay_month_name)
                    ->where('pyear', '=', $pay_year)
                    ->first();

                $total_adjustment += (float) $get_adjustments->adjamt;
            } else {
                $get_adjustments = SMAdjustment::select(DB::raw('sum(amt) as adjamt'))
                    ->where('empid', '=', $employee_id)
                    ->where('startperiod', '=', $start_period)
                    ->where('endperiod', '=', $end_period)
                    ->first();

                $total_adjustment += (float) $get_adjustments->adjamt;
            }

            //advances
            $get_advances = Advances::select('AdvNumber', 'advdue', 'advbal', 'advamount', 'advdate', 'advdesc', 'advid')
                ->where('empid', '=', $employee_id)
                ->where(DB::raw('COALESCE(done,0)'), '=', 0)
                ->where(function ($query) use ($end_period) {
                    $query->where('advdate', '=', null)
                        ->orWhere('advdate', '<=', $end_period);
                })
                ->get();

            foreach ($custom_payroll as $val) {

                if (trim($val['type']) == 'EXCADV') {
                    $get_advances = [];
                }
            }

            foreach ($get_advances as $advances) {
                $advances_type = $advances->advid;
                $advances_number = $advances->AdvNumber;
                $total_deducted_advances = $this->getTotalDeductionsAdvances($advances_number);
                $advances_test_due = $advances->advdue + 50;
                $advances_current_due = $advances->advdue;
                $advances_description = $advances->advdesc;
                $advances_balance = floatval($advances->advamount) - floatval($total_deducted_advances->Deducted);
                $advdate = $advances->advdate;

                if ($advances_balance > 0) {
                    if ($advances_balance <= $advances_test_due  && $advances_balance > 0) {
                        $advances_current_due = $advances_balance;
                    }

                    if ($payroll_frequency == "Monthly") {
                        AdvancesHist::create([
                            'empid' => $employee_id,
                            'AdvId' => $advances_number,
                            'advtype' => $advances_type,
                            'descript' => $advances_description,
                            'advdue' => round($advances_current_due, 4),
                            'advbal' => round($advances_balance, 4),
                            'advdate' => $advdate,
                            'pmonth' => $pay_month_name,
                            'pyear' => $pay_year,
                            'from_payroll' => 1,
                        ]);
                    } else {
                        SMAdvancesHist::create([
                            'empid' => $employee_id,
                            'AdvType' => $advances_type,
                            'AdvId' => $advances_number,
                            'descript' => $advances_description,
                            'advdue' => round($advances_current_due, 4),
                            'advpay' => round($advances_current_due, 4),
                            'advbal' => round($advances_balance, 4),
                            'startperiod' => $start_period,
                            'endperiod' => $end_period,
                            'pmonth' => $pay_month_name,
                            'pyear' => $pay_year,
                            'from_payroll' => 1,
                        ]);
                    }

                    $advances_affected = [
                        'AdvancesID' => $advances_number,
                        'Name' => $employee_name,
                        'Payment' => $advances_current_due,
                        'Balance' => $advances_balance,
                        'Description' => $advances_description,
                    ];

                    array_push($total_adv_discreps, $advances_affected);

                    $total_advances += $advances_current_due;
                }
            }

            //used for premiums
            $basic_income2 = 0;

            if ($old_basic_income > 0) {
                $basic_income2 += $old_basic_income;
            } else {
                if ($payroll_frequency == "Monthly") {
                    $basic_income2 += $basic_income;
                } else {
                    $basic_income2 += 26 * $daily_rate;
                }
            }

            //sss contribution
            $get_sss = SSSLibrary::select(DB::raw('EEcon as amt'))
                ->whereRaw('? between range1 and range2', [$basic_income2])
                ->first();

            $sss =  is_null($get_sss) ? 0 : (float) $get_sss['amt'];

            //sss wisp
            $get_sss_wisp = SSSMPFLibrary::select(DB::raw('ee as amt'))
                ->whereRaw('? between range1 and range2', [$basic_income2])
                ->first();

            $sss_wisp = is_null($get_sss_wisp) ? 0 : (float) $get_sss_wisp['amt'];

            //new
            $phil_health = $this->computePhilhealthContri($basic_income2);

            foreach ($custom_payroll as $val) {

                if (trim($val['type']) == 'PHIC') {
                    $phil_health = (float) $val['amount_to_deduct'];
                }
            }

            //
            $taxable_income = ($basic_income + $ecola) - ($tax_shield + $absent + $suspension + $late + $undertime + $sss + $sss_wisp + $pagibig + $pagibig_mp2 + $phil_health);

            $withholding_tax = 0;

            $get_withholding_tax = TaxTableLibrary::select(DB::raw('empid as id'), DB::raw('wtax as withholding'))
                ->where('empid', '=', $employee_id)
                ->where('estat', '=', 1)
                ->first();

            //check if employee is incuded in lb taxtable
            if (!is_null($get_withholding_tax)) {
                //get tax
                $withholding_tax += $get_withholding_tax['withholding'];
            } else {
                $withholding_tax += $this->computeWithholdingTax($taxable_income);
            }

            foreach ($custom_payroll as $val) {

                if (trim($val['type']) == 'WTAX') {
                    $withholding_tax = (float) $val['amount_to_deduct'];
                }
            }

            if ($premium == 'Inactive') {
                if ($premiumContinuation == "PAGIBIG") {
                    $sss = 0;
                    $sss_wisp = 0;
                } else if ($premiumContinuation == "SSS") {
                    $pagibig_premium = 0;
                } else if ($premiumContinuation == '' || $premiumContinuation == null) {
                    $sss = 0;
                    $sss_wisp = 0;
                    $pagibig_premium = 0;
                }

                $phil_health = 0;
                $withholding_tax = 0;
            }

            $gross_income = ($basic_income + $total_adjustment + $total_overtime + $allowance + $night_differential) - ($late + $undertime + $absent + $suspension);

            //add investment
            $deduction = $total_advances + $total_insurance + $total_loan  + $ktf_equity + $calamity_fund + $withholding_tax + $phil_health + $sss + $sss_wisp + $pagibig_premium + $ktf_investment;

            $net = $gross_income - $deduction;

            if ($payroll_frequency == 'Monthly') {
                $pay_data = array(
                    'empid' => $employee_id,
                    'levelid' => $level_id,
                    'timeid' => $time_id,
                    'payco' => $paying_company,
                    'wname' => $employee_name,
                    'division' => $division,
                    'department' => $department,
                    'positn' => $position,
                    'pmonth' => $pay_month_name,
                    'pyear' => $pay_year,
                    'drate' =>  round($daily_rate, 4),
                    'gptd' => round($gross_income, 4),
                    'wttd' => round($taxable_income, 4),
                    'bpay' =>  round($basic_income, 4),
                    'ecola' =>  round($ecola, 4),
                    'allowt' =>  round($allowance, 4),
                    'ot' =>  round($total_overtime, 4),
                    'ut' =>  round($undertime, 4),
                    'late' =>   round($late, 4),
                    'absent' =>  round($absent, 4),
                    'hol' =>  round($holiday, 4),
                    'nd' =>   round($night_differential, 4),
                    'sus' => round($suspension, 4),
                    'advances' =>  round($total_advances, 4),
                    'insurance' =>  round($total_insurance, 4),
                    'loan' =>  round($total_loan, 4),
                    'ktfequity' =>  round($ktf_equity, 4),
                    'ktf_investor' => round($ktf_investment, 4),
                    'adjtax' =>  round($total_adjustment, 4),
                    'adjnontax' => 0,
                    'taxid' => '',
                    'wtax' =>  round($withholding_tax, 4),
                    'sssprem' =>  round($sss, 4),
                    'phealth' =>  round($phil_health, 4),
                    'pagprem' =>  round($pagibig_premium, 4),
                    'net' =>  round($net, 4),
                    'fpay' => 0,
                    'spay' => 0,
                    'deduc' =>  round($deduction, 4),
                    'commute' => 0,
                    'tshield' =>  round($tax_shield, 4),
                    'gross' =>  round($gross_income, 4),
                    'esssstat' => $premium,
                    'sssno' => $sss_number,
                    'polno' => '',
                    'tin' => $tin_number,
                    'pagid' => $pagibig_number,
                    'paglcno' => '',
                    'vl' => 0,
                    'sl' => 0,
                    'begweek' => $date_periods->start_period,
                    'endweek' => $date_periods->end_period,
                    'account' => $atm,
                    'dhired' => $complete_date_hired,
                    'trate' => 0,
                    'cfund' =>  round($calamity_fund, 4),
                    'holprem' => 0,
                    'sssmpf' =>  round($sss_wisp, 4),
                    'PayFreq' => $payroll_frequency,
                    'account_code' => $account_code,
                    'pagibig_contri' => $pagibig,
                    'pagibig_mp2' => $pagibig_mp2,
                );
            } else {
                $gross_income_semi = ($basic_income + $total_adjustment + $total_overtime + $allowance + $night_differential) - ($late + $undertime);

                $loans = $this->getLoans($employee_id, $date_periods);

                //add investment
                $other_deductions = $pagibig_premium +  $sss + $sss_wisp + $phil_health + $withholding_tax + $calamity_fund + $ktf_equity + $ktf_investment;

                $total_loans = $loans->ktf + $loans->advance + $loans->flife + $loans->fcare + $loans->figlic + $loans->epi + $loans->csbi + $loans->egmpc + $loans->hdmf + $loans->sss + $loans->key + $loans->nhmfc + $other_deductions;

                $net_pay = $gross_income_semi - $total_loans;

                //removed ot count from dw - feb 14 2024 abi lopez  || +  floatval($pay->ot_count));
                $days_worked = (floatval($pay->days_work) + floatval($pay->official_business) +  floatval($pay->work_from_home));

                $lateamt = floatval($late + $undertime);

                $pay_data = array(
                    'empid' => $employee_id,
                    'wname' => $employee_name,
                    'payco' => $paying_company,
                    'division' => $division,
                    'drate' => $daily_rate,
                    'shield' => round($tax_shield, 4),
                    'dw' => $days_worked,
                    'sl' => $pay->sick_leave,
                    'vl' => $pay->vacation_leave + $pay->emergency_leave,
                    'bl' => $pay->bereavement_leave,
                    'pl' => $pay->paternity_leave,
                    'lateamt' =>  round($lateamt, 4),
                    'late' => round($pay->late, 4),
                    'ut' => round($pay->undertime, 4),
                    'hol' => round($holiday, 4),
                    'nd' => round($night_differential, 4),
                    'ot' =>  round($total_overtime, 4),
                    'advance' => round($loans->advance, 4),
                    'adjust' =>  round($total_adjustment, 4),
                    'ktfequity' =>  round($ktf_equity, 4),
                    'ktf_investor' => round($ktf_investment, 4),
                    'otherinc' => 0,
                    'gross' =>  round($gross_income_semi, 4),
                    'tax' =>  round($withholding_tax, 4),
                    'ssscont' =>  round($sss, 4),
                    'medcont' =>  round($phil_health, 4),
                    'hdmfcont' => round($pagibig_premium, 4),
                    'ktfloan' => round($loans->ktf, 4),
                    'flife' => round($loans->flife, 4),
                    'fcare' => round($loans->fcare, 4),
                    'figlic' => round($loans->figlic, 4),
                    'epi' => round($loans->epi, 4),
                    'csbi' => round($loans->csbi, 4),
                    'keyfin' => round($loans->key, 4),
                    'egmpc' => round($loans->egmpc, 4),
                    'otherded' => round($other_deductions, 4),
                    'hdmfloan' => round($loans->hdmf, 4),
                    'sssloan' => round($loans->sss, 4),
                    'nhmfc' => round($loans->nhmfc, 4),
                    'totalded' => round($total_loans, 4),
                    'allow' => round($allowance, 4),
                    'otherallow' => 0,
                    'vlleft' => 0,
                    'slleft' => 0,
                    'startperiod' => $date_periods->start_period,
                    'endperiod' => $date_periods->end_period,
                    'gptd' => round($gross_income, 4),
                    'wttd' => round($taxable_income, 4),
                    'posted' => '',
                    'remarks' => 0,
                    'cfund' =>  round($calamity_fund, 4),
                    'pmonth' => $pay_month_name,
                    'pyear' => $pay_year,
                    'holprem' => 0,
                    'netpay' => round($net_pay, 4),
                    'sssmpf' =>  round($sss_wisp, 4),
                    'stat' => 0,
                    'account_code' => $account_code,
                    'pagibig_contri' => $pagibig,
                    'pagibig_mp2' => $pagibig_mp2,
                );
            }

            //insert to paymaster and array
            if ($payroll_frequency == 'Monthly') {
                array_push($monthlies_data, $pay_data);
                PayMaster::create($pay_data);
            } else {
                array_push($semi_monthlies_data, $pay_data);
                SMPayMaster::create($pay_data);
            }
        }

        //update payroll of deac to processing month
        // $Exec = $this->executivePayroll($pay_month_name, $pay_year);

        //display array of results as response.
        $final_data = (array) ['monthlies' => array_merge($monthlies_data), 'semi-monthlies' => $semi_monthlies_data];

        OngoingProcess::where('process', '=', 'PAYROLL EXTRACTION')
            ->delete();

        return response()->json(['message' => 'Extraction Successful! Processing data please wait...', 'payroll' =>  $final_data, 'loans' => $total_loan_discreps, 'advances' => $total_adv_discreps], 200);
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

    public function getNoBasicAndHobby($pay_month_name, $pay_year)

    {
        $basic = AttendanceSummary::select(
            'tEmployee.Wname',
            DB::raw("type = 'No Basic Salary Encoded'")
        )
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tSummOfAttendance.empid')
            ->join('zxBSAmt', 'zxbsamt.EmpID', '=', 'tSummOfAttendance.empid')
            ->where('tEmployee.eRem', '=', 'Active')
            ->where(function ($query) {
                $query->where('zxBSAmt.BSAmt', '=', null)
                    ->orWhere('zxBSAmt.BSAmt', '<=', 0);
            })
            ->where('pmonth', '=', $pay_month_name)
            ->where('pyear', '=', $pay_year)
            ->where('tEmployee.payrollinclusion', '=', 1)
            ->orderBy('tEmployee.Wname', 'desc')
            ->get()
            ->toArray();

        $account_code = AttendanceSummary::select(
            'tEmployee.Wname',
            DB::raw("type = 'No Account Code Encoded'")
        )
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tSummOfAttendance.empid')
            ->join('zxBSAmt', 'zxbsamt.EmpID', '=', 'tSummOfAttendance.empid')
            ->where('tEmployee.eRem', '=', 'Active')
            ->where(function ($query) {
                $query->where('tEmployee.hobby', '=', null)
                    ->orWhere('tEmployee.hobby', '=', '');
            })
            ->where('pmonth', '=', $pay_month_name)
            ->where('pyear', '=', $pay_year)
            ->where('tEmployee.payrollinclusion', '=', 1)
            ->orderBy('tEmployee.Wname', 'desc')
            ->get()
            ->toArray();

        $all_discreps = array_merge($account_code, $basic);

        if (count($all_discreps) > 0) {
            return response()->json(['message' => 'No Encoded basic pay / account codes for the ff employees.', 'data' => $all_discreps], 400);
        }

        return false;
    }

    public function computePhilhealthContri($basic_salary)
    {
        $phil_health = 0;

        if ($basic_salary <= 10000) {
            $phil_health = 500 / 2;
        } elseif ($basic_salary >= 100000) {
            $phil_health = 5000 / 2;
        } elseif ($basic_salary >= 10000.01 && $basic_salary <= 99999.99) {
            $phil_health = floatval(($basic_salary * 0.05) / 2);
        }

        return $phil_health;
    }

    public function computeWithholdingTax($taxable_income)
    {
        $withholding_tax = 0;

        if ($taxable_income <= 20832) {
            $withholding_tax += 0;
        } elseif ($taxable_income >= 20833 && $taxable_income < 33333) {
            $withholding_tax += floatval(($taxable_income - 20833) * 0.15);
        } elseif ($taxable_income >= 33333 && $taxable_income < 66667) {
            $withholding_tax += floatval(1875 + (($taxable_income - 33333) * 0.2));
        } elseif ($taxable_income >= 66667 && $taxable_income < 166667) {
            $withholding_tax += floatval(8542 + (($taxable_income - 66667) * 0.25));
        } elseif ($taxable_income >= 166667 && $taxable_income < 666667) {
            $withholding_tax += floatval(33542 + (($taxable_income - 166667) * 0.3));
        } elseif ($taxable_income >= 666667) {
            $withholding_tax += floatval(183542 + (($taxable_income - 666667) * 0.25));
        }

        return $withholding_tax;
    }

    //for new hire, get absences from start of logs
    public function getAbsencesOfNewHire($employee_id)
    {
        $first_log = TempDTRFinal::select('in1')
            ->where('empid', '=', $employee_id)
            ->where('in1', '!=', null)
            ->orderBy('trdate', 'asc')
            ->first();

        $end_period = date("Y-m-t", strtotime($first_log?->in1));

        $absences_since_start_logs = TempDTRFinal::select(
            DB::raw("SUM(absent) as sum_absent"),
        )->where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$first_log?->in1, $end_period])
            ->first();

        if (!empty($absences_since_start_logs)) {
            return $absences_since_start_logs->sum_absent;
        } else {
            return 0;
        }
    }

    //get Loan function for semi monthlies
    public function getLoans($emp_id, object $date_periods)
    {
        $details = (array) [
            'date_periods' => $date_periods,
            'emp_id' => $emp_id,
            'pay_freq' => 'semi',
        ];

        $advance_remittance = SMAdvancesHist::select(DB::raw("SUM(advpay) as pay"))
            ->where('empid', '=', $emp_id)
            ->where('startperiod', '=', $date_periods->start_period)
            ->where('endperiod', '=', $date_periods->end_period)
            ->first();

        $fortune_life = $this->getAllInsurances($details, [1, 4]);

        $fortune_care = $this->getAllInsurances($details, [3, 4]);

        $epi_loan = $this->getAllInsurances($details, [5, 6, 7]);

        $ktf_loan = $this->getAllLoans($details, [2]);

        $figlic_loan = $this->getAllLoans($details, [6]);

        $csbi_loan = $this->getAllLoans($details, [4]);

        $egmpc_loan = $this->getAllLoans($details, [3]);

        $hdmf_loan = $this->getAllLoans($details, [5]);

        $sss_loan = $this->getAllLoans($details, [1]);

        $key_loan = $this->getAllLoans($details, [7]);

        $nhmfc_loan = $this->getAllLoans($details, [8]);

        return (object) [
            'ktf' => floatval($ktf_loan->pay),
            'advance' => floatval($advance_remittance->pay),
            'flife' => floatval($fortune_life->pay),
            'fcare' => floatval($fortune_care->pay),
            'figlic' => floatval($figlic_loan->pay),
            'epi' => floatval($epi_loan->pay),
            'csbi' => floatval($csbi_loan->pay),
            'egmpc' => floatval($egmpc_loan->pay),
            'hdmf' => floatval($hdmf_loan->pay),
            'sss' => floatval($sss_loan->pay),
            'key' => floatval($key_loan->pay),
            'nhmfc' => floatval($nhmfc_loan->pay),
        ];
    }

    public function getAllInsurances($details, array $ins_id)
    {
        $table_cols = (array) [
            'monthly' => ['table' => 'tinsuranceHist', 'col' => 'premamt'],
            'semi' => ['table' => 'tSMInsuranceHist', 'col' => 'halfamt'],
        ];

        $data = DB::connection('sqlsrv')
            ->table($table_cols[$details['pay_freq']]['table'] . ' as a')
            ->select(DB::raw('coalesce(SUM(a.' . $table_cols[$details['pay_freq']]['col'] . '),0) as pay'))
            ->where('empid', '=', $details['emp_id'])
            ->where('startperiod', '=', $details['date_periods']->start_period)
            ->where('endperiod', '=', $details['date_periods']->end_period)
            ->whereIn('a.instype', $ins_id)
            ->first();

        return $data;
    }

    public function getAllLoans($details, array $loan_id)
    {
        $table_cols = (array) [
            'monthly' => ['table' => 'tLoanHist', 'col' => 'loanamt'],
            'semi' => ['table' => 'tsmLoanHist', 'col' => 'LoanPay'],
        ];

        $data = DB::connection('sqlsrv')
            ->table($table_cols[$details['pay_freq']]['table'] . ' as a')
            ->select(DB::raw('coalesce(SUM(a.' . $table_cols[$details['pay_freq']]['col'] . '),0) as pay'))
            ->where('empid', '=', $details['emp_id'])
            ->where('startperiod', '=', $details['date_periods']->start_period)
            ->where('endperiod', '=', $details['date_periods']->end_period)
            ->where('from_payroll', '=', 1)
            ->whereIn('a.LTypeID', $loan_id)
            ->first();

        return $data;
    }

    //delete history for re extraction
    public function deleteHistory($pay_month_name, $pay_year, object $date_periods)
    {
        PayMaster::where('pmonth', '=', $pay_month_name)->where('pyear', '=', $pay_year)->where('spay', '=', 0)->delete();
        SMPayMaster::where('pmonth', '=', $pay_month_name)->where('pyear', '=', $pay_year)->where('Posted', '!=', 'T')->delete();
        AdvancesHist::where('pmonth', '=', $pay_month_name)->where('pyear', '=', $pay_year)->where('from_payroll', '=', 1)->delete();
        SMAdvancesHist::where('startperiod', '=', $date_periods->start_period)->where('endperiod', '=', $date_periods->end_period)->where('from_payroll', '=', 1)->delete();
        InsuranceHistory::where('pmonth', '=', $pay_month_name)->where('pyear', '=', $pay_year)->delete();
        SMInsuranceHistory::where('startperiod', '=', $date_periods->start_period)->where('endperiod', '=', $date_periods->end_period)->delete();
        SMtLoanHist::where('startperiod', '=', $date_periods->start_period)->where('endperiod', '=', $date_periods->end_period)->where('from_payroll', '=', 1)->delete();
        tLoanHist::where('pmonth', '=', $pay_month_name)->where('pyear', '=', $pay_year)->where('from_payroll', '=', 1)->delete();
        PayAnalysis::where('startperiod', '=', $date_periods->start_period)->where('endperiod', '=', $date_periods->end_period)->delete();
    }

    //check tables if payroll is already posted.
    public function checkDataIfExisting($pay_month_name, $pay_year, object $date_periods)
    {
        //check if payroll is already posted
        $processed_payroll_data = PayMaster::where('pmonth', '=', trim($pay_month_name))
            ->where('pyear', '=', $pay_year)
            ->where('spay', '=', 1)
            ->get();

        $process_payroll_data_semi = SMPayMaster::select('tEmployee.wname', 'tSMPayMaster.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tSMPaymaster.empid')
            ->where('startperiod', '=', $date_periods->start_period)
            ->where('endperiod', '=', $date_periods->end_period)
            ->where('Posted', '=', 'T')
            ->get();

        if (count($processed_payroll_data) > 0 && count($process_payroll_data_semi) > 0) {
            //there are already posted payroll data
            $final_data = (array) ['monthlies' => $processed_payroll_data, 'semi-monthlies' => $process_payroll_data_semi];

            return  $final_data;
        }
    }

    //function that updates exec payroll to current processing month
    public function executivePayroll($pay_month_name, $pay_year)
    {
        try {
            //need condition
            ExecutivePayroll::whereIn('empid', [20009, 20010, 20011, 20012, 20013])
                ->update([
                    'pmonth' => $pay_month_name,
                    'pyear' => $pay_year,
                ]);

            //then fetch and insert into paymaster
            $Exec = ExecutivePayroll::all()->toArray();
            //loop through and insert
            foreach ($Exec as $deac) {
                PayMaster::create($deac);
            }

            DB::commit();

            return $Exec;
        } catch (\Illuminate\Database\QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function determineDVPayco(string $payco, string $division, $level_id)
    {
        $data = DVPayco::where('payco', '=', $payco)
            ->where('division', '=', $division)
            ->whereRaw('? between lvl1 and lvl2', [$level_id])
            ->first();

        if (empty($data)) {
            $dv_sample = DVPayco::where('division', '=', $division)
                ->first();
            if (!empty($dv_sample)) {
                $data_to_insert = (array) [
                    'brcode' => ($dv_sample->brcode),
                    'division' => ($dv_sample->division),
                    'payco' => $payco,
                    'companyname' => ($dv_sample->companyname),
                    'subtitle' => ($dv_sample->subtitle),
                    'monthly' => ($level_id == 1 || $level_id == 2) ? str_replace('[R&F]', '[E&M]', $dv_sample->monthly) : str_replace('[E&M]', '[R&F]', $dv_sample->daily),
                    'daily' => ($level_id == 1 || $level_id == 2) ? str_replace('[R&F]', '[E&M]', $dv_sample->daily) : str_replace('[E&M]', '[R&F]', $dv_sample->daily),
                    'lvl1' => ($level_id == 1 || $level_id == 2) ? 1 : 3,
                    'lvl2' => ($level_id == 1 || $level_id == 2) ? 2 : 4,
                    'ktfentry' => ($dv_sample->ktfentry),
                    'coadatabase' => ($dv_sample->coadatabase),
                    'consocode' => ($dv_sample->consocode),
                    'consoname' => ($dv_sample->consoname),
                ];

                DVPayco::create($data_to_insert);
                return false;
            }

            return true;
        }
        return false;
    }

    public function fixPayroll()
    {
        set_time_limit(0);
        //fetch all from 16
        $semi = DB::connection('dev_pis')->table('tSMPayMaster')
            ->selectRaw(
                "empid, 'Semi-Monthly' as type"
            )
            ->where('pmonth', '=', 'February')
            ->where('pyear', '=', 2025)
            ->where('empid', '<', 4000)
            ->orderBy('empid', 'asc')
            ->get()
            ->toArray();

        $monthly = DB::connection('dev_pis')->table('tPayMaster')
            ->selectRaw(
                "empid, 'Monthly' as type"
            )
            ->where('pmonth', '=', 'February')
            ->where('pyear', '=', 2025)
            ->where('empid', '<', 4000)
            ->orderBy('empid', 'asc')
            ->get()
            ->toArray();

        $all_emps = array_merge($semi, $monthly);
        $arr = [];
        try {
            // foreach ($all_emps as $ee) {
            //     $EmpID = $ee->empid;
            //     $type = $ee->type;

            //     $tables = (array)
            //     [
            //         'Semi-Monthly' => (array) [
            //             'loans' => (array) [
            //                 'table' => 'tSMLoanHist',
            //                 'cols' => 'EmpID, LTypeID, LoanID, LoanDue, LoanPay, Descript, LoanBal, startperiod, endperiod, pmonth, pyear, interest, principal, from_payroll, RefDate, RefNumber, RefName, Remarks'
            //             ],
            //             'advances' => (array) ['table' => 'tSMAdvanceHist', 'cols' => 'empid, AdvId, descript, advpay, AdvType, advdue, advbal, startperiod, endperiod, pmonth, pyear, from_payroll, RefDate, Remarks, RefName'],
            //             'insurances' => (array) ['table' =>  'tSMInsuranceHist',   'cols' => 'EmpID, InsType, InsID, InsGroup, Descript, HalfAmt, PremAmt, startperiod, endperiod,  pyear'],
            //         ],
            //         'Monthly' => (array) [
            //             'loans' => (array) ['table' => 'tLoanHist', 'cols' => 'EmpID, LTypeID, LoanID, LoanAmt, Descript, LoanBal, PMonth, PYear, Interest, Principal, from_payroll, RefDate, RefNumber, RefName, Remarks'],
            //             'advances' => (array) ['table' => 'tAdvancesHist', 'cols' => 'empid, AdvId, advtype, descript, advdue, advdate, advbal, pmonth, pyear, from_payroll, RefDate, Remarks, RefName, RefNumber'],
            //             'insurances' => (array) ['table' => 'tInsuranceHist', 'cols' => 'EmpID, InsID, InsGroup, Descript, PremAmt, PayPeriod, pmonth, pyear'],
            //         ],
            //     ];

            //     //loans
            //     $loans = DB::connection('dev_pis')->table($tables[$type]['loans']['table'])
            //         ->selectRaw($tables[$type]['loans']['cols'])
            //         ->where('empid', '=', $EmpID)
            //         ->where('pmonth', '=', 'February')
            //         ->where('pyear', '=', 2025)
            //         ->where('from_payroll', '=', 1)
            //         ->get();

            //     foreach ($loans as $loan) {
            //         //check type then check if existing
            //         if ($type == 'Monthly') {
            //             $loan_data = tLoanHist::where('LoanID', '=', $loan->LoanID)
            //                 ->where('pmonth', '=', 'February')
            //                 ->where('pyear', '=', 2025)
            //                 ->where('from_payroll', '=', 1)
            //                 ->first();

            //             if (empty($loan_data)) {
            //                 $arr[] = (array) $loan;
            //                 tLoanHist::create((array) $loan);
            //             }
            //         } else {
            //             $loan_data = SMtLoanHist::where('LoanID', '=', $loan->LoanID)
            //                 ->where('startperiod', '=', '2025-02-01')
            //                 ->where('endperiod', '=', '2025-02-15')
            //                 ->where('from_payroll', '=', 1)
            //                 ->first();

            //             if (empty($loan_data)) {
            //                 $arr[] = (array) $loan;
            //                 SMtLoanHist::create((array) $loan);
            //             }
            //         }
            //     }

            //     //advances
            //     $advances = DB::connection('dev_pis')->table($tables[$type]['advances']['table'])
            //         ->selectRaw($tables[$type]['advances']['cols'])
            //         ->where('empid', '=', $EmpID)
            //         ->where('pmonth', '=', 'February')
            //         ->where('pyear', '=', 2025)
            //         ->where('from_payroll', '=', 1)
            //         ->get();

            //     foreach ($advances as $adv) {
            //         //check type then check if existing
            //         if ($type == 'Monthly') {
            //             $adv_data = AdvancesHist::where('AdvId', '=', $adv->AdvId)
            //                 ->where('pmonth', '=', 'February')
            //                 ->where('pyear', '=', 2025)
            //                 ->where('from_payroll', '=', 1)
            //                 ->first();

            //             if (empty($adv_data)) {
            //                 $arr[] = (array) $adv;
            //                 AdvancesHist::create((array) $adv);
            //             }
            //         } else {
            //             $adv_data = SMAdvancesHist::where('AdvId', '=', $adv->AdvId)
            //                 ->where('startperiod', '=', '2025-02-01')
            //                 ->where('endperiod', '=', '2025-02-15')
            //                 ->where('from_payroll', '=', 1)
            //                 ->first();

            //             if (empty($adv_data)) {
            //                 $arr[] = (array) $adv;
            //                 SMAdvancesHist::create((array) $adv);
            //             }
            //         }
            //     }

            //     //insurance
            //     $insurances = DB::connection('dev_pis')->table($tables[$type]['insurances']['table'])
            //         ->selectRaw($tables[$type]['insurances']['cols'])
            //         ->where('empid', '=', $EmpID)
            //         ->where('pmonth', '=', 'February')
            //         ->where('pyear', '=', 2025)
            //         ->get();

            //     foreach ($insurances as $ins) {
            //         //check type then check if existing
            //         if ($type == 'Monthly') {
            //             $ins_data = InsuranceHistory::where('InsID', '=', $ins->InsID)
            //                 ->where('pmonth', '=', 'February')
            //                 ->where('pyear', '=', 2025)
            //                 ->first();

            //             if (empty($ins_data)) {
            //                 $arr[] = (array) $ins;
            //                 InsuranceHistory::create((array) $ins);
            //             }
            //         } else {
            //             $ins_data = SMInsuranceHistory::where('InsID', '=', $ins->InsID)
            //                 ->where('startperiod', '=', '2025-02-01')
            //                 ->where('endperiod', '=', '2025-02-15')
            //                 ->first();

            //             if (empty($ins_data)) {
            //                 $arr[] = (array) $ins;
            //                 SMInsuranceHistory::create((array) $ins);
            //             }
            //         }
            //     }
            // }

            return response()->json(['message' => 'OK', 'data' => $arr]);
        } catch (QueryException $e) {
            return response()->json($e, 400);
        }
    }
}
