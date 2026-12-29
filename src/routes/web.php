<?php

use Illuminate\Support\Facades\Route;
use ME\Hr\Http\Controllers\HrController;
use ME\Hr\Http\Controllers\HrDashboardController;
use ME\Hr\Http\Controllers\HrEmployeeController;
use ME\Hr\Http\Controllers\HrHolidayController;
use ME\Hr\Http\Controllers\HrFloorLineController;
use ME\Hr\Http\Controllers\HrEmployeeGatePassController;
use ME\Hr\Http\Controllers\HrEmployeeAssetController;
use ME\Hr\Http\Controllers\HrCompanyAssetController;
use ME\Hr\Http\Controllers\CompanyAssetImportController;
use ME\Hr\Http\Controllers\HrDisciplinaryNoticeController;
use ME\Hr\Http\Controllers\HrDeletedEmployeeController;
use ME\Hr\Http\Controllers\HrSkillEvaluationController;
use ME\Hr\Http\Controllers\HrWorkerSkillTestController;
use ME\Hr\Http\Controllers\HrEmployeeIdRuleController;
use ME\Hr\Http\Controllers\HrMasterController;
use ME\Hr\Http\Controllers\HrReportController;
use ME\Hr\Http\Controllers\ProductionRateController;
use ME\Hr\Http\Controllers\RosterController;
use ME\Hr\Http\Controllers\RegularToWeekendController;
use ME\Hr\Http\Controllers\AttendanceReplaceOffController;
use ME\Hr\Http\Controllers\AttendanceMachineController;
use ME\Hr\Http\Controllers\LockController;

$route = config('hr.route');

Route::middleware(['web'])->get('/hr', [HrController::class, 'index']);
Route::middleware(['web'])->get('/checklist', [\ME\Hr\Http\Controllers\ChecklistController::class, 'index']);
Route::get('/thanas/by-district/{id}', [HrController::class, 'getThanasByDistrict']);

Route::middleware($route['middleware'] ?? ['web'])
    ->prefix($route['prefix'] ?? 'admin/hr-center')
    ->name($route['as'] ?? 'hr-center.')
    ->group(function () {
		// Attendance Management
		Route::get('/attendances', [\ME\Hr\Http\Controllers\AttendanceController::class, 'index'])->name('attendances.index');
		Route::get('/attendances/{user}/{date}/edit', [\ME\Hr\Http\Controllers\AttendanceController::class, 'edit'])->name('attendances.edit');
		Route::post('/attendances/{employee}/bulk', [\ME\Hr\Http\Controllers\AttendanceController::class, 'bulkUpdate'])->name('attendances.bulk-update');
		Route::post('/attendances/{user}/{date}', [\ME\Hr\Http\Controllers\AttendanceController::class, 'update'])->name('attendances.update');
		Route::match(['get', 'post'], '/attendances/sync-status', [\ME\Hr\Http\Controllers\AttendanceController::class, 'syncStatus'])->name('attendances.sync-status');
		Route::get('/', [HrDashboardController::class, 'index'])->name('dashboard');
		Route::get('/employees', [HrEmployeeController::class, 'index'])->name('employees.index');
		// Reports → Employee → Deleted Employee: list + restore from the Data Change Log (permission hr_deleted_employee_report.view).
		Route::get('/reports/deleted-employees', [HrDeletedEmployeeController::class, 'index'])->name('employees.deleted');
		Route::post('/reports/deleted-employees/restore', [HrDeletedEmployeeController::class, 'restore'])->name('employees.deleted.restore');
		Route::get('/employees/{employee}/view', [HrEmployeeController::class, 'show'])->name('employees.show');
		Route::post('/employees', [HrEmployeeController::class, 'store'])->name('employees.store');
		Route::put('/employees/{employee}/profile', [HrEmployeeController::class, 'updateProfile'])->name('employees.profile.update');
		Route::put('/employees/{employee}/salary', [HrEmployeeController::class, 'updateSalary'])->name('employees.salary.update');
		Route::match(['get', 'post'], '/employees/salary/sync-from-designation', [HrEmployeeController::class, 'syncSalaryFromDesignation'])->name('employees.salary.sync-from-designation');
		Route::put('/employees/{employee}/address', [HrEmployeeController::class, 'updateAddress'])->name('employees.address.update');
		Route::put('/employees/{employee}/nominee', [HrEmployeeController::class, 'updateNominee'])->name('employees.nominee.update');
		Route::put('/employees/{employee}/age-verification', [HrEmployeeController::class, 'updateAgeVerification'])->name('employees.age.update');
		Route::put('/employees/{employee}/resign', [HrEmployeeController::class, 'updateResign'])->name('employees.resign.update');
		Route::get('/employees/{employee}/resign/print', [HrEmployeeController::class, 'showResignLetter'])->name('employees.resign.print.show');
		Route::put('/employees/{employee}/final-settlement', [HrEmployeeController::class, 'updateFinalSettlement'])->name('employees.final-settlement.update');
		Route::put('/employees/{employee}/final-settlement/print', [HrEmployeeController::class, 'updateFinalSettlement'])->name('employees.final-settlement.print');
		Route::get('/employees/{employee}/final-settlement/print', [HrEmployeeController::class, 'showFinalSettlementLetter'])->name('employees.final-settlement.print.show');
		Route::put('/employees/{employee}/final-settlement/statement', [HrEmployeeController::class, 'printFinalSettlementStatement'])->name('employees.final-settlement.statement');
		Route::get('/employees/{employee}/final-settlement/statement', [HrEmployeeController::class, 'showFinalSettlementStatement'])->name('employees.final-settlement.statement.show');
		Route::get('/employees/{employee}/final-settlement/form', [HrEmployeeController::class, 'showSettlementForm'])->name('employees.final-settlement.form.show');

		Route::put('/employees/{employee}/basic-info', [HrEmployeeController::class, 'updateBasicInfo'])->name('employees.basic-info.update');
		Route::get('/employees/{employee}/increments', [HrEmployeeController::class, 'incrementsPage'])->name('employees.increments.page');
		Route::get('/employees/{employee}/monthly-salaries', [HrEmployeeController::class, 'monthlySalaries'])->name('employees.monthly-salaries');
		Route::post('/employees/{employee}/increments', [HrEmployeeController::class, 'incrementsStore'])->name('employees.increments.store');
		Route::put('/employees/{employee}/increments', [HrEmployeeController::class, 'incrementsUpdate'])->name('employees.increments.update');
		Route::post('/employees/{employee}/increments/{increment}/lock', [HrEmployeeController::class, 'incrementsLock'])->name('employees.increments.lock');
		Route::post('/employees/{employee}/increments/{increment}/unlock', [HrEmployeeController::class, 'incrementsUnlock'])->name('employees.increments.unlock');
		Route::get('/employees/{employee}/earnings-deductions', [HrEmployeeController::class, 'earningsDeductionsPage'])->name('employees.earnings.page');
		Route::post('/employees/{employee}/earnings-deductions', [HrEmployeeController::class, 'earningsDeductionsStore'])->name('employees.earnings.store');
		Route::put('/employees/{employee}/earnings-deductions', [HrEmployeeController::class, 'earningsDeductionsUpdate'])->name('employees.earnings.update');
		Route::delete('/employees/{employee}/earnings-deductions', [HrEmployeeController::class, 'earningsDeductionsDelete'])->name('employees.earnings.delete');
		Route::post('/employees/{employee}/advance-applications', [\ME\Hr\Http\Controllers\HrAdvanceApplicationController::class, 'store'])->name('employees.advance-applications.store');
		Route::get('/employees/{employee}/advance-applications/{application}/print', [\ME\Hr\Http\Controllers\HrAdvanceApplicationController::class, 'print'])->name('employees.advance-applications.print');
		Route::delete('/employees/{employee}/advance-applications/{application}', [\ME\Hr\Http\Controllers\HrAdvanceApplicationController::class, 'destroy'])->name('employees.advance-applications.destroy');
		Route::get('/employees/{employee}/leaves', [HrEmployeeController::class, 'leavesPage'])->name('employees.leaves.page');
		Route::get('/employees/{employee}/leaves/{leave}/print', [HrEmployeeController::class, 'leavesPrint'])->name('employees.leaves.print');
		Route::post('/employees/{employee}/leaves', [HrEmployeeController::class, 'leavesStore'])->name('employees.leaves.store');
		Route::put('/employees/{employee}/leaves', [HrEmployeeController::class, 'leavesUpdate'])->name('employees.leaves.update');
		Route::delete('/employees/{employee}/leaves', [HrEmployeeController::class, 'leavesDelete'])->name('employees.leaves.delete');
		Route::post('/employees/{employee}/leaves/{leave}/approve', [HrEmployeeController::class, 'leavesApprove'])->name('employees.leaves.approve');
		Route::post('/employees/{employee}/leaves/{leave}/reject', [HrEmployeeController::class, 'leavesReject'])->name('employees.leaves.reject');
		Route::get('/employees/{employee}/documents', [HrEmployeeController::class, 'documentsPage'])->name('employees.documents.page');
		Route::post('/employees/{employee}/documents', [HrEmployeeController::class, 'documentsStore'])->name('employees.documents.store');
		Route::delete('/employees/{employee}/documents', [HrEmployeeController::class, 'documentsDelete'])->name('employees.documents.delete');
		Route::delete('/employees/{employee}', [HrEmployeeController::class, 'destroy'])->name('employees.destroy');
		// Route::get('/employees/{employee}/print/{section}', [HrEmployeeController::class, 'printSection'])->name('employees.print.section');
		Route::get('/reports/pro-job-card', [HrReportController::class, 'proJobCard'])->name('reports.pro-job-card');
		// Individual Pay Slip Report (like Job Card)
		Route::get('/reports/individual-pay-slip', [HrReportController::class, 'individualPaySlipReport'])->name('reports.individual-pay-slip');
		Route::get('/reports/attendance-with-ot', [HrReportController::class, 'attendanceWithOt'])->name('reports.attendance-with-ot');
		Route::get('/reports/monthly-late-report', [HrReportController::class, 'monthlyLateReport'])->name('reports.monthly-late-report');
		Route::get('/reports', [HrReportController::class, 'index'])->name('reports.index');
		Route::get('/reports/employee-basic-info', [\ME\Hr\Http\Controllers\EmployeeBasicInfoReportController::class, 'index'])->name('reports.employee-basic-info');
		Route::get('/reports/fixed-salary', [HrReportController::class, 'fixedSalaryReportScreen'])->name('reports.fixed-salary');
		Route::get('/reports/fixed-salary-print', [HrReportController::class, 'fixedSalaryReportPrint'])->name('reports.fixed-salary-print');
		Route::get('/reports/production-salary', [HrReportController::class, 'productionSalaryReportScreen'])->name('reports.production-salary');
		Route::get('/reports/production-salary-print', [HrReportController::class, 'productionSalaryReportPrint'])->name('reports.production-salary-print');
		Route::get('/reports/bonus-salary', [HrReportController::class, 'bonusSalaryReportScreen'])->name('reports.bonus-salary');
		Route::get('/reports/bonus-salary-print', [HrReportController::class, 'bonusSalaryReportPrint'])->name('reports.bonus-salary-print');
		Route::get('/reports/wages-salary-summary', [HrReportController::class, 'wagesSalarySummaryReportScreen'])->name('reports.wages-salary-summary');
		Route::get('/reports/wages-salary-summary-print', [HrReportController::class, 'wagesSalarySummaryReportPrint'])->name('reports.wages-salary-summary-print');
		Route::get('/reports/salary-summary-sfl', [HrReportController::class, 'salarySummarySflReportScreen'])->name('reports.salary-summary-sfl');
		Route::get('/reports/salary-summary-sfl-print', [HrReportController::class, 'salarySummarySflReportPrint'])->name('reports.salary-summary-sfl-print');
		Route::get('/reports/daily-attendance-report', [HrReportController::class, 'dailyAttendanceReportScreen'])->name('reports.daily-attendance-report');
		Route::get('/reports/daily-attendance-report-print', [HrReportController::class, 'dailyAttendanceReportPrint'])->name('reports.daily-attendance-report-print');
		Route::get('/reports/ot-summary', [HrReportController::class, 'otSummaryReportScreen'])->name('reports.ot-summary');
		Route::get('/reports/ot-summary-print', [HrReportController::class, 'otSummaryReportPrint'])->name('reports.ot-summary-print');
		Route::get('/reports/ot-sheet', [HrReportController::class, 'otSheetReportScreen'])->name('reports.ot-sheet');
		Route::get('/reports/ot-sheet-print', [HrReportController::class, 'otSheetReportPrint'])->name('reports.ot-sheet-print');
		Route::get('/reports/gate-pass-report', [HrReportController::class, 'gatePassReportScreen'])->name('reports.gate-pass-report');
		Route::get('/reports/gate-pass-report-print', [HrReportController::class, 'gatePassReportPrint'])->name('reports.gate-pass-report-print');
		Route::get('/reports/asset-report', [HrReportController::class, 'assetReportScreen'])->name('reports.asset-report');
		Route::get('/reports/asset-report-print', [HrReportController::class, 'assetReportPrint'])->name('reports.asset-report-print');
		Route::get('/reports/company-asset-report', [HrCompanyAssetController::class, 'reportScreen'])->name('reports.company-asset-report');
		Route::get('/reports/company-asset-report-print', [HrCompanyAssetController::class, 'reportPrint'])->name('reports.company-asset-report-print');
		Route::get('/reports/bonus-sheet/{category}', [HrReportController::class, 'bonusSheetByCategory'])->name('reports.bonus-sheet.category');
		Route::get('/reports/{report}', [HrReportController::class, 'show'])->name('reports.show');
		Route::post('/reports/monthly/lock-increment', [HrReportController::class, 'lockMonthlyIncrement'])->name('reports.monthly.lock-increment');
		Route::post('/reports/job-card-report/lock', [HrReportController::class, 'applyJobCardLock'])->name('reports.job-card-report.lock');

		Route::get('/holidays', [HrHolidayController::class, 'index'])->name('holidays.index');
		Route::post('/holidays', [HrHolidayController::class, 'store'])->name('holidays.store');
		Route::put('/holidays/{id}', [HrHolidayController::class, 'update'])->name('holidays.update');
		Route::delete('/holidays/{id}', [HrHolidayController::class, 'destroy'])->name('holidays.destroy');

		Route::get('/no-ot-dates', [\ME\Hr\Http\Controllers\HrNoOtDateController::class, 'index'])->name('no-ot-dates.index');
		Route::post('/no-ot-dates', [\ME\Hr\Http\Controllers\HrNoOtDateController::class, 'store'])->name('no-ot-dates.store');
		Route::delete('/no-ot-dates/{id}', [\ME\Hr\Http\Controllers\HrNoOtDateController::class, 'destroy'])->name('no-ot-dates.destroy');

		// Employee Gate Pass
		Route::get('/gate-passes', [HrEmployeeGatePassController::class, 'index'])->name('gate-passes.index');
		Route::post('/gate-passes', [HrEmployeeGatePassController::class, 'store'])->name('gate-passes.store');
		Route::put('/gate-passes/{id}', [HrEmployeeGatePassController::class, 'update'])->name('gate-passes.update');
		Route::get('/gate-passes/{id}/print', [HrEmployeeGatePassController::class, 'print'])->name('gate-passes.print');

		// Employee Asset Handover
		Route::get('/employee-assets', [HrEmployeeAssetController::class, 'index'])->name('employee-assets.index');
		Route::get('/employee-assets/create', [HrEmployeeAssetController::class, 'create'])->name('employee-assets.create');
		Route::post('/employee-assets', [HrEmployeeAssetController::class, 'store'])->name('employee-assets.store');
		Route::get('/employee-assets/{id}/edit', [HrEmployeeAssetController::class, 'edit'])->name('employee-assets.edit');
		Route::put('/employee-assets/{id}', [HrEmployeeAssetController::class, 'update'])->name('employee-assets.update');
		Route::put('/employee-assets/{id}/return', [HrEmployeeAssetController::class, 'returnAsset'])->name('employee-assets.return');
		Route::get('/employee-assets/{id}/print', [HrEmployeeAssetController::class, 'print'])->name('employee-assets.print');

		// Company Asset (location/department fixed-asset register)
		Route::get('/company-assets', [HrCompanyAssetController::class, 'index'])->name('company-assets.index');
		Route::get('/company-assets/create', [HrCompanyAssetController::class, 'create'])->name('company-assets.create');
		Route::post('/company-assets', [HrCompanyAssetController::class, 'store'])->name('company-assets.store');
		// "import" segment isn't swallowed as an asset id — these must stay above the {id} routes below.
		Route::get('/company-assets/import', [CompanyAssetImportController::class, 'create'])->name('company-assets.import');
		Route::get('/company-assets/import/template', [CompanyAssetImportController::class, 'template'])->name('company-assets.import.template');
		Route::post('/company-assets/import/preview', [CompanyAssetImportController::class, 'preview'])->name('company-assets.import.preview');
		Route::post('/company-assets/import/save', [CompanyAssetImportController::class, 'save'])->name('company-assets.import.save');
		Route::post('/company-assets/import/recheck', [CompanyAssetImportController::class, 'recheck'])->name('company-assets.import.recheck');
		Route::get('/company-assets/{id}/edit', [HrCompanyAssetController::class, 'edit'])->name('company-assets.edit');
		Route::put('/company-assets/{id}', [HrCompanyAssetController::class, 'update'])->name('company-assets.update');
		Route::delete('/company-assets/{id}', [HrCompanyAssetController::class, 'destroy'])->name('company-assets.destroy');

		// Disciplinary Notice (Show Cause Notice for salary deduction, with saved history)
		Route::get('/disciplinary-notices', [HrDisciplinaryNoticeController::class, 'index'])->name('disciplinary-notices.index');
		Route::get('/disciplinary-notices/create', [HrDisciplinaryNoticeController::class, 'create'])->name('disciplinary-notices.create');
		Route::post('/disciplinary-notices', [HrDisciplinaryNoticeController::class, 'store'])->name('disciplinary-notices.store');
		Route::get('/disciplinary-notices/{id}/edit', [HrDisciplinaryNoticeController::class, 'edit'])->name('disciplinary-notices.edit');
		Route::put('/disciplinary-notices/{id}', [HrDisciplinaryNoticeController::class, 'update'])->name('disciplinary-notices.update');
		Route::delete('/disciplinary-notices/{id}', [HrDisciplinaryNoticeController::class, 'destroy'])->name('disciplinary-notices.destroy');
		Route::get('/disciplinary-notices/{id}/print', [HrDisciplinaryNoticeController::class, 'print'])->name('disciplinary-notices.print');

		// Operator Skill Evaluation (practical test + score → grade)
		Route::get('/skill-evaluations', [HrSkillEvaluationController::class, 'index'])->name('skill-evaluations.index');
		Route::get('/skill-evaluations/create', [HrSkillEvaluationController::class, 'create'])->name('skill-evaluations.create');
		Route::post('/skill-evaluations', [HrSkillEvaluationController::class, 'store'])->name('skill-evaluations.store');
		Route::post('/skill-evaluations/grade-scale', [HrSkillEvaluationController::class, 'saveScale'])->name('skill-evaluations.scale');
		Route::get('/skill-evaluations/{id}/edit', [HrSkillEvaluationController::class, 'edit'])->name('skill-evaluations.edit');
		Route::put('/skill-evaluations/{id}', [HrSkillEvaluationController::class, 'update'])->name('skill-evaluations.update');
		Route::delete('/skill-evaluations/{id}', [HrSkillEvaluationController::class, 'destroy'])->name('skill-evaluations.destroy');
		Route::get('/skill-evaluations/{id}/print', [HrSkillEvaluationController::class, 'print'])->name('skill-evaluations.print');

		// Interview → Worker Skill Test Report (applicant's practical test; Save Draft / Submit, 4-step approval, print as the paper form)
		// Basic Info → Employee ID Rules (Auto Employee ID)
		Route::get('/employee-id-rules', [HrEmployeeIdRuleController::class, 'index'])->name('employee-id-rules.index');
		Route::get('/employee-id-rules/next', [HrEmployeeIdRuleController::class, 'next'])->name('employee-id-rules.next');
		Route::post('/employee-id-rules', [HrEmployeeIdRuleController::class, 'store'])->name('employee-id-rules.store');
		Route::put('/employee-id-rules/{id}', [HrEmployeeIdRuleController::class, 'update'])->whereNumber('id')->name('employee-id-rules.update');
		Route::delete('/employee-id-rules/{id}', [HrEmployeeIdRuleController::class, 'destroy'])->whereNumber('id')->name('employee-id-rules.destroy');
		Route::get('/worker-skill-tests', [HrWorkerSkillTestController::class, 'index'])->name('worker-skill-tests.index');
		Route::get('/worker-skill-tests/create', [HrWorkerSkillTestController::class, 'create'])->name('worker-skill-tests.create');
		Route::post('/worker-skill-tests', [HrWorkerSkillTestController::class, 'store'])->name('worker-skill-tests.store');
		Route::get('/worker-skill-tests/{id}/edit', [HrWorkerSkillTestController::class, 'edit'])->name('worker-skill-tests.edit');
		Route::put('/worker-skill-tests/{id}', [HrWorkerSkillTestController::class, 'update'])->name('worker-skill-tests.update');
		Route::delete('/worker-skill-tests/{id}', [HrWorkerSkillTestController::class, 'destroy'])->name('worker-skill-tests.destroy');
		Route::get('/worker-skill-tests/{id}/print', [HrWorkerSkillTestController::class, 'print'])->name('worker-skill-tests.print');
		Route::get('/worker-skill-tests/{id}', [HrWorkerSkillTestController::class, 'show'])->whereNumber('id')->name('worker-skill-tests.show');
		Route::post('/worker-skill-tests/{id}/approve', [HrWorkerSkillTestController::class, 'approve'])->name('worker-skill-tests.approve');
		Route::post('/worker-skill-tests/{id}/reject', [HrWorkerSkillTestController::class, 'reject'])->name('worker-skill-tests.reject');

		// Floor Lines (Block / Line)
		Route::get('/masters/floor-lines', [HrFloorLineController::class, 'index'])->name('floor-lines.index');
		Route::get('/masters/floor-lines/create', [HrFloorLineController::class, 'create'])->name('floor-lines.create');
		Route::post('/masters/floor-lines', [HrFloorLineController::class, 'store'])->name('floor-lines.store');
		Route::get('/masters/floor-lines/{id}/edit', [HrFloorLineController::class, 'edit'])->name('floor-lines.edit');
		Route::put('/masters/floor-lines/{id}', [HrFloorLineController::class, 'update'])->name('floor-lines.update');
		Route::delete('/masters/floor-lines/{id}', [HrFloorLineController::class, 'destroy'])->name('floor-lines.destroy');

		Route::get('/masters/{entity}', [HrMasterController::class, 'index'])->name('masters.index');
		Route::get('/masters/{entity}/create', [HrMasterController::class, 'create'])->name('masters.create');
		Route::post('/masters/{entity}', [HrMasterController::class, 'store'])->name('masters.store');
		Route::get('/masters/{entity}/{id}/edit', [HrMasterController::class, 'edit'])->name('masters.edit');
		Route::put('/masters/{entity}/{id}', [HrMasterController::class, 'update'])->name('masters.update');
		Route::delete('/masters/{entity}/{id}', [HrMasterController::class, 'destroy'])->name('masters.destroy');

		// Regular to Weekend
		Route::get('/regular-to-weekend', [RegularToWeekendController::class, 'index'])->name('regular-to-weekend.index');
		Route::post('/regular-to-weekend', [RegularToWeekendController::class, 'store'])->name('regular-to-weekend.store');
		Route::put('/regular-to-weekend/{id}', [RegularToWeekendController::class, 'update'])->name('regular-to-weekend.update');

		// Day Swap (Replace Off)
		Route::get('/attendance-replace-off', [AttendanceReplaceOffController::class, 'index'])->name('attendance-replace-off.index');
		Route::post('/attendance-replace-off', [AttendanceReplaceOffController::class, 'store'])->name('attendance-replace-off.store');
		Route::put('/attendance-replace-off/{id}/cancel', [AttendanceReplaceOffController::class, 'cancel'])->name('attendance-replace-off.cancel');

		// Production Rate
		Route::get('/production-rate', [ProductionRateController::class, 'index'])->name('production-rate.index');
		Route::get('/production-rate/create', [ProductionRateController::class, 'create'])->name('production-rate.create');
		Route::post('/production-rate', [ProductionRateController::class, 'store'])->name('production-rate.store');
		Route::get('/production-rate/{id}/edit', [ProductionRateController::class, 'edit'])->name('production-rate.edit');
		Route::put('/production-rate/{id}', [ProductionRateController::class, 'update'])->name('production-rate.update');
		Route::delete('/production-rate/{id}', [ProductionRateController::class, 'destroy'])->name('production-rate.destroy');
		Route::get('/production-rate/{id}/assign-progress', [ProductionRateController::class, 'assignProgress']);
		Route::post('/production-rate/{id}/assign-progress', [ProductionRateController::class, 'assignProgress'])->name('production-rate.assign-progress');

			// Roster Management
		Route::get('/rosters', [RosterController::class, 'index'])->name('rosters.index');
		Route::get('/rosters/create', [RosterController::class, 'create'])->name('rosters.create');
		// Bulk assign — hidden for now, kept for later re-enable
		// Route::get('/rosters/assign', [RosterController::class, 'assign'])->name('rosters.assign');
		// Route::post('/rosters/bulk-store', [RosterController::class, 'bulkStore'])->name('rosters.bulk-store');
		Route::post('/rosters', [RosterController::class, 'store'])->name('rosters.store');
		Route::delete('/rosters/rules/{id}', [RosterController::class, 'rulesDestroy'])->name('rosters.rules.destroy');
		Route::get('/rosters/{id}/edit', [RosterController::class, 'edit'])->name('rosters.edit');
		Route::put('/rosters/{id}', [RosterController::class, 'update'])->name('rosters.update');
		Route::delete('/rosters/{id}', [RosterController::class, 'destroy'])->name('rosters.destroy');

		// Period Locking (Increment / Attendance / Salary)
		Route::get('/locks', [LockController::class, 'index'])->name('locks.index');
		Route::post('/locks/toggle', [LockController::class, 'toggle'])->name('locks.toggle');

		Route::get('/zkteco-data-import',[AttendanceMachineController::class,'import'])->name('importZkteco');
		Route::post('/import-zkteco-data',[AttendanceMachineController::class,'importAction'])->name('importZktecoAction');
		Route::get('/machine-logs', [AttendanceMachineController::class, 'logs'])->name('machine-logs.index');
	});

// Machine API — token-protected, no session middleware
Route::middleware(['api', 'hr.machine'])
    ->prefix('api/hr-machine')
    ->name('hr.machine.')
    ->group(function () {
        Route::post('/data', [AttendanceMachineController::class, 'receiveData'])->name('data');
        Route::post('/bulk', [AttendanceMachineController::class, 'receiveBulkData'])->name('bulk');
        Route::post('/adms-records', [AttendanceMachineController::class, 'receiveAdmsRecords'])->name('adms-records');
        Route::get('/fetch-employee', [AttendanceMachineController::class, 'fetchEmployees'])->name('fetch-employee');
    });


