<?php

use App\Http\Controllers\Attendance\EmployeeStatus;
use App\Http\Controllers\Other\MenuCreatorCtrl;
use App\Http\Controllers\Payroll\Extraction;
use App\Http\Controllers\Reports\AdvancesPrinting;
use App\Http\Controllers\Reports\Payslip;
use App\Http\Controllers\Reports\PreDVPrinting;
use App\Http\Controllers\Reports\Remittances;
use App\Http\Controllers\Attendance\FinalizeDTR;
use App\Http\Controllers\Employee\DefinedGrossCtrl;
use App\Http\Controllers\Employee\SalaryEntryCtrl;
use App\Http\Controllers\Payroll\CustomAdditionalPayroll;
use App\Http\Controllers\Payroll\PayRegGeneration;
use App\Http\Controllers\Payroll\CustomDeductionsCtrl;
use App\Http\Controllers\Payroll\NotInPayrollCtrl;
use App\Http\Controllers\Payroll\PreDVExtraction;
use App\Http\Controllers\Payroll\RemittancesExtraction;
use App\Http\Controllers\Payroll\JVExtraction;
use App\Http\Controllers\Payroll\PayrollPosting;
use App\Http\Controllers\Payroll\ProRatedComputationCtrl;
use App\Http\Controllers\Payroll\WithholdingTaxCtrl;
use App\Http\Controllers\Reports\LoanRemittancesCtrl;
use App\Http\Controllers\Reports\LoansPrinting;
use App\Http\Controllers\Reports\TimeLogsCtrl;
use App\Http\Helper\Utilities;
use Illuminate\Support\Facades\Route;

//wala pang middleware
Route::group(
    ['prefix' => 'init'],
    function () {
        Route::get('/get-uac/{empid}', [MenuCreatorCtrl::class, 'show']);
        Route::get('/assigned-uac/{empid}', [MenuCreatorCtrl::class, 'UACShow']);
        Route::post('/set-uac', [MenuCreatorCtrl::class, 'store']);
        Route::get('/test', [Utilities::class, 'computeAdjustment']);
    }
);

//extraction
Route::group(
    ['prefix' => 'payroll'],
    function () {
        //
        Route::post('/generate-payreg', [PayRegGeneration::class, 'generatePayreg']);
        Route::get('/custom-deductions/get/{pmonth}/{pyear}', [CustomDeductionsCtrl::class, 'index']);
        Route::get('/send-email/{month}/{year}', [Payslip::class, 'sendEmail']);
        Route::resource('/custom-deductions', CustomDeductionsCtrl::class);
        Route::post('/check-incomplete-dtr', [PayrollPosting::class, 'checkIncompleteDtr']);
        Route::post('/extract', [Extraction::class, 'extractPayroll']);
        Route::post('/posting', [PayrollPosting::class, 'postPayroll']);
        Route::post('/pro-rated-computation', [ProRatedComputationCtrl::class, 'store']);
        Route::patch('/custom-deductions/stop-deductions/{id}', [CustomDeductionsCtrl::class, 'stopDeduction']);

        Route::group(
            ['prefix' => '/additional-payroll'],
            function () {
                Route::post('/dashboard', [CustomAdditionalPayroll::class, 'index']);
                Route::post('/cancel', [CustomAdditionalPayroll::class, 'cancel']);
                Route::post('/save', [CustomAdditionalPayroll::class, 'save']);
                Route::post('/show', [CustomAdditionalPayroll::class, 'show']);
            }
        );
    }
);


//dv
Route::group(
    ['prefix' => 'pre-dv'],
    function () {
        Route::get('/print-all-dv/{pay_month}/{pay_year}/{UserID}', [PreDVExtraction::class, 'printAllDV']);
        Route::get('/print-per-dv/{pay_month}/{pay_year}/{brcode}/{payco}/{division}/{level1}/{level2}/{payfreq}/{UserID}', [PreDVExtraction::class, 'printperDV']);
        Route::post('/print-all', [PreDVPrinting::class, 'printAllPreDV']);
        Route::post('/extraction', [PreDVExtraction::class, 'extract']);
        Route::post('/print-groupings', [PreDVPrinting::class, 'printDVGroupings']);
    }
);

//jv
Route::group(
    ['prefix' => 'jv-remittance'],
    function () {
        Route::get('/extraction/{year}/{month}/{premium}/{UserID}', [JVExtraction::class, 'extractRemittance']);
    }
);

Route::group(
    ['prefix' => 'attendance'],
    function () {
        Route::get('/cutoff/{year}', [FinalizeDTR::class, 'getCutOff']);
        Route::post('/summary', [FinalizeDTR::class, 'fetchSummaryOfAttendance']);
    }
);


Route::group(
    ['prefix' => 'employees'],
    function () {
        Route::get('/', [EmployeeStatus::class, 'index']);
        Route::get('/status/{empid}', [EmployeeStatus::class, 'show']);
        Route::get('/salary-information', [SalaryEntryCtrl::class, 'index']);
        Route::get('/salary-information/{EmpID}', [SalaryEntryCtrl::class, 'viewInfo']);
        Route::get('/edit-salary-information/{EmpID}', [SalaryEntryCtrl::class, 'show']);
        Route::patch('/edit-salary-information/{EmpID}', [SalaryEntryCtrl::class, 'update']);

        //indiv payreg
        Route::get('/not-in-payroll/{pay_month}/{pay_year}', [NotInPayrollCtrl::class, 'index']);
        Route::get('/not-in-payroll/{EmpID}/{pay_month}/{pay_year}', [NotInPayrollCtrl::class, 'show']);
        Route::post('/not-in-payroll/save', [NotInPayrollCtrl::class, 'savePayroll']);
    }
);

Route::group(
    ['prefix' => 'employee/defined-gross'],
    function () {
        Route::get('/{id}', [DefinedGrossCtrl::class, 'show']);
        Route::get('/', [DefinedGrossCtrl::class, 'index']);
        Route::post('/save', [DefinedGrossCtrl::class, 'store']);
        Route::post('/change-status', [DefinedGrossCtrl::class, 'changeStatus']);
    }
);

//Reports
Route::group(
    ['prefix' => 'reports'],
    function () {
        //withholding tax report
        Route::group(
            ['prefix' => '/withholding-tax'],
            function () {
                Route::get('/print/{pay_month}/{pay_year}/{type}/{mode}/{reporttype}', [WithholdingTaxCtrl::class, 'extractWtaxReport']);
                Route::post('/extract', [WithholdingTaxCtrl::class, 'generateWithholdingTax']);
            }
        );

        //payslip (posted)
        Route::group(
            ['prefix' => 'payslip'],
            function () {
                Route::get('/print-batch-bonus/{month}/{year}/{division}/{pay_freq}/{UserID}/{type}/{category}', [Payslip::class, 'printBatchBonusPayslipEmp']);
                Route::get('/print-batch/{month}/{year}/{division}/{pay_freq}/{UserID}/{type}', [Payslip::class, 'printBatchPaySlip']);
                Route::get('/print-bonus/{month}/{year}/{empid}/{UserID}/{type}/{category}', [Payslip::class, 'printBonusPayslipEmp']);
                Route::get('/print-individual/{month}/{year}/{empid}/{UserID}/{type}', [Payslip::class, 'printPaySlip']);
                Route::get('/print-indiv-batch/{EmpID}/{months}/{year}/{UserID}', [Payslip::class, 'printBatchPaySlipPerEmp']);
                Route::post('/cutoffs', [Payslip::class, 'getIndividualPayrollCutoffs']);
                Route::post('/send-email/{month}/{year}', [Payslip::class, 'sendEmail']);
            }
        );

        //government Remittances
        Route::group(
            ['prefix' => 'remittances'],
            function () {
                Route::post('/print', [Remittances::class, 'requestPrint']);
                Route::post('/extract', [RemittancesExtraction::class, 'extract']);
            }
        );

        //Loan Remittances
        Route::group(
            ['prefix' => 'loan-remittances'],
            function () {
                Route::get('/print-loan-remittances/{LoanType}/{pay_month}/{pay_year}/{UserID}', [LoanRemittancesCtrl::class, 'printLoanRemittance']);
                Route::post('/generate-excel-loan-remittance-for-jv', [LoanRemittancesCtrl::class, 'generateExcelForLoanRemittanceForJV']);
                Route::post('/generate-excel-loan-remittances', [LoanRemittancesCtrl::class, 'generateExcelForLoanRemittance']);
            }
        );

        //advances
        Route::group(
            ['prefix' => 'advances'],
            function () {
                Route::get('/get-advances/{empid}', [AdvancesPrinting::class, 'getAdvances']);
                Route::get('/fetch-advances-details/{adv_id}', [AdvancesPrinting::class, 'show']);
                Route::get('/print-advances/{adv_id}/{employee_id}/{user_id}', [AdvancesPrinting::class, 'printAdvances']);
                Route::patch('/pay-advances/{adv_id}', [AdvancesPrinting::class, 'update']);
            }
        );

        //dtr
        // PerEmp Finalized DTR
        Route::group(
            ['prefix' => 'finalized-dtr'],
            function () {
                Route::get('/get-cutoff/{empid}', [TimeLogsCtrl::class, 'getCutOff']);
                Route::get('/print/{empid}/{month}/{year}', [TimeLogsCtrl::class, 'printLogs']);
                Route::get('/print-all/{empid}', [TimeLogsCtrl::class, 'printAllLogs']);
                Route::get('/print-range/{empid}/{start_date}/{end_date}', [TimeLogsCtrl::class, 'printRange']);
            }
        );

        //Loans
        Route::group(
            ['prefix' => 'loans'],
            function () {
                Route::get('/get-loans/{empid}', [LoansPrinting::class, 'getLoans']);
                Route::get('/fetch-loan-details/{loan_id}', [LoansPrinting::class, 'show']);
                Route::get('/print-loans/{loan_id}/{employee_id}/{user_id}', [LoansPrinting::class, 'printLoan']);
                Route::patch('/pay-loan/{loan_id}', [LoansPrinting::class, 'update']);
            }
        );

        //Loans
        Route::group(
            ['prefix' => 'discrepancies'],
            function () {
                Route::post('/loans-and-advances/{type}', [PayrollPosting::class, 'getLoansAndAdvancesWithDiscrep']);
            }
        );
    }
);
