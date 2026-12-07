<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\PhaseTemplateController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CmiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\MetricsController;
use App\Http\Controllers\ProjectClosureController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectExecutionController;
use App\Http\Controllers\ProjectInitiationController;
use App\Http\Controllers\ProjectMonitoringController;
use App\Http\Controllers\ProjectPhaseController;
use App\Http\Controllers\ProjectPlanningController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HealthController::class, 'index'])->name('status');
Route::get('/health', [HealthController::class, 'health'])->name('health');
Route::get('/metrics', [MetricsController::class, 'index'])->name('metrics');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/portafolio/cmi', [CmiController::class, 'portfolio'])->name('cmi.portfolio');
    Route::get('/portafolio/cmi/exportar', [CmiController::class, 'exportPortfolio'])->name('cmi.portfolio.export');

    Route::get('/proyectos', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/proyectos/crear', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/proyectos', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/proyectos/{proyecto}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/proyectos/{proyecto}/cmi', [CmiController::class, 'project'])->name('projects.cmi');
    Route::get('/proyectos/{proyecto}/cmi/exportar', [CmiController::class, 'exportProject'])->name('projects.cmi.export');
    Route::get('/proyectos/{proyecto}/editar', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::put('/proyectos/{proyecto}', [ProjectController::class, 'update'])->name('projects.update');

    Route::patch('/proyectos/{proyecto}/entregables/{code}', [ProjectPhaseController::class, 'toggleDeliverable'])
        ->name('projects.deliverables.toggle');
    Route::post('/proyectos/{proyecto}/avanzar-fase', [ProjectPhaseController::class, 'advance'])
        ->name('projects.phases.advance');

    Route::get('/proyectos/{proyecto}/inicio', [ProjectInitiationController::class, 'show'])
        ->name('projects.initiation.show');
    Route::put('/proyectos/{proyecto}/inicio/acta', [ProjectInitiationController::class, 'saveCharter'])
        ->name('projects.initiation.charter.save');
    Route::post('/proyectos/{proyecto}/inicio/acta/aprobar', [ProjectInitiationController::class, 'approveCharter'])
        ->name('projects.initiation.charter.approve');
    Route::post('/proyectos/{proyecto}/inicio/interesados', [ProjectInitiationController::class, 'storeStakeholder'])
        ->name('projects.initiation.stakeholders.store');
    Route::delete('/proyectos/{proyecto}/inicio/interesados/{interesado}', [ProjectInitiationController::class, 'destroyStakeholder'])
        ->name('projects.initiation.stakeholders.destroy');

    Route::get('/proyectos/{proyecto}/planificacion', [ProjectPlanningController::class, 'show'])
        ->name('projects.planning.show');
    Route::put('/proyectos/{proyecto}/planificacion/alcance', [ProjectPlanningController::class, 'saveScope'])
        ->name('projects.planning.scope.save');
    Route::put('/proyectos/{proyecto}/planificacion/cronograma', [ProjectPlanningController::class, 'saveSchedule'])
        ->name('projects.planning.schedule.save');
    Route::post('/proyectos/{proyecto}/planificacion/linea-base/aprobar', [ProjectPlanningController::class, 'approveBaseline'])
        ->name('projects.planning.baseline.approve');
    Route::post('/proyectos/{proyecto}/planificacion/riesgos', [ProjectPlanningController::class, 'storeRisk'])
        ->name('projects.planning.risks.store');
    Route::delete('/proyectos/{proyecto}/planificacion/riesgos/{riesgo}', [ProjectPlanningController::class, 'destroyRisk'])
        ->name('projects.planning.risks.destroy');
    Route::post('/proyectos/{proyecto}/planificacion/raci', [ProjectPlanningController::class, 'storeRaci'])
        ->name('projects.planning.raci.store');
    Route::delete('/proyectos/{proyecto}/planificacion/raci/{asignacion}', [ProjectPlanningController::class, 'destroyRaci'])
        ->name('projects.planning.raci.destroy');

    Route::get('/proyectos/{proyecto}/ejecucion', [ProjectExecutionController::class, 'show'])
        ->name('projects.execution.show');
    Route::post('/proyectos/{proyecto}/ejecucion/entregables', [ProjectExecutionController::class, 'storeDeliverable'])
        ->name('projects.execution.deliverables.store');
    Route::post('/proyectos/{proyecto}/ejecucion/entregables/{entregable}/aceptar', [ProjectExecutionController::class, 'acceptDeliverable'])
        ->name('projects.execution.deliverables.accept');
    Route::post('/proyectos/{proyecto}/ejecucion/entregables/{entregable}/rechazar', [ProjectExecutionController::class, 'rejectDeliverable'])
        ->name('projects.execution.deliverables.reject');
    Route::post('/proyectos/{proyecto}/ejecucion/avance', [ProjectExecutionController::class, 'storeWorkLog'])
        ->name('projects.execution.worklogs.store');
    Route::post('/proyectos/{proyecto}/ejecucion/impedimentos', [ProjectExecutionController::class, 'storeIssue'])
        ->name('projects.execution.issues.store');
    Route::post('/proyectos/{proyecto}/ejecucion/impedimentos/{impedimento}/resolver', [ProjectExecutionController::class, 'resolveIssue'])
        ->name('projects.execution.issues.resolve');

    Route::get('/proyectos/{proyecto}/monitoreo', [ProjectMonitoringController::class, 'show'])
        ->name('projects.monitoring.show');
    Route::post('/proyectos/{proyecto}/monitoreo/evm', [ProjectMonitoringController::class, 'storeEvm'])
        ->name('projects.monitoring.evm.store');
    Route::post('/proyectos/{proyecto}/monitoreo/cambios', [ProjectMonitoringController::class, 'storeChangeRequest'])
        ->name('projects.monitoring.changes.store');
    Route::post('/proyectos/{proyecto}/monitoreo/cambios/{cambio}/aprobar', [ProjectMonitoringController::class, 'approveChangeRequest'])
        ->name('projects.monitoring.changes.approve');
    Route::post('/proyectos/{proyecto}/monitoreo/cambios/{cambio}/rechazar', [ProjectMonitoringController::class, 'rejectChangeRequest'])
        ->name('projects.monitoring.changes.reject');

    Route::get('/proyectos/{proyecto}/cierre', [ProjectClosureController::class, 'show'])
        ->name('projects.closure.show');
    Route::put('/proyectos/{proyecto}/cierre/informe', [ProjectClosureController::class, 'saveClosure'])
        ->name('projects.closure.save');
    Route::post('/proyectos/{proyecto}/cierre/lecciones', [ProjectClosureController::class, 'storeLesson'])
        ->name('projects.closure.lessons.store');
    Route::delete('/proyectos/{proyecto}/cierre/lecciones/{leccion}', [ProjectClosureController::class, 'destroyLesson'])
        ->name('projects.closure.lessons.destroy');
    Route::post('/proyectos/{proyecto}/cierre/cerrar', [ProjectClosureController::class, 'closeProject'])
        ->name('projects.closure.close');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
        Route::get('/usuarios/crear', [UserController::class, 'create'])->name('users.create');
        Route::post('/usuarios', [UserController::class, 'store'])->name('users.store');
        Route::get('/usuarios/{usuario}/editar', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/usuarios/{usuario}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/usuarios/{usuario}/estado', [UserController::class, 'toggleActive'])->name('users.toggle-active');

        Route::get('/entregables-fase', [PhaseTemplateController::class, 'index'])->name('phase-templates.index');
        Route::post('/entregables-fase', [PhaseTemplateController::class, 'store'])->name('phase-templates.store');
        Route::delete('/entregables-fase/{plantilla}', [PhaseTemplateController::class, 'destroy'])->name('phase-templates.destroy');

        Route::get('/auditoria', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
