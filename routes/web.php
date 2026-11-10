<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ExecutionReportController;
use App\Http\Controllers\PublicStorageController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\ParticipantImportController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\DiplomaTemplateController;
use App\Http\Controllers\DiplomaController;
use App\Http\Controllers\DiplomaLogoController;
use App\Http\Controllers\ExecutionController;
use App\Http\Controllers\ExecutionChecklistController;
use App\Http\Controllers\ExecutionSessionController;
use App\Http\Controllers\ClassBookController;
use App\Http\Controllers\ExecutionSurveyController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\ExecutionPlanningController;
use App\Http\Controllers\NonConformityController;
use App\Http\Controllers\CorrectiveActionController;
use App\Http\Controllers\ProviderController;
use App\Http\Controllers\ProviderEvaluationController;
use App\Http\Controllers\ProviderQuoteRequestController;
use App\Http\Controllers\QualityNormController;
use App\Http\Controllers\QualityProfileController;
use App\Http\Controllers\QualityDocumentController;
use App\Http\Controllers\ProcedureController;
use App\Http\Controllers\ExternalDocumentController;
use App\Http\Controllers\QualityRecordController;
use App\Http\Controllers\ClientRequirementController;
use App\Http\Controllers\ClientRequirementIntakeController;
use App\Http\Controllers\QualityPolicyController;
use App\Http\Controllers\StrategicPlanController;
use App\Http\Controllers\QualityRepresentativeController;
use App\Http\Controllers\QualityInternalCommunicationController;
use App\Http\Controllers\QualityJobProfileController;
use App\Http\Controllers\QualitySurveyController;
use App\Http\Controllers\QualityInternalTrainingController;
use App\Http\Controllers\QualityChecklistController;
use App\Http\Controllers\SurveyTemplateController;
use App\Http\Controllers\QuestionnaireController;
use App\Http\Controllers\QuestionnaireBuilderController;
use App\Http\Controllers\QuestionnaireShareController;
use App\Http\Controllers\QuestionnaireResultsController;
use App\Http\Controllers\PublicQuestionnaireController;
use App\Http\Controllers\ExecutionSurveyTemplateController;
use App\Http\Controllers\PublicExecutionSurveyController;
use App\Http\Controllers\ExecutionSurveyExportController;
use App\Http\Controllers\ExecutionSurveyAdminController;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

/*
|--------------------------------------------------------------------------
| Encuesta de satisfacción (pública, sin login — identificada por token)
|--------------------------------------------------------------------------
*/

Route::get('/encuesta/{token}', [SurveyController::class, 'show'])
    ->name('survey.show');

Route::post('/encuesta/{token}', [SurveyController::class, 'store'])
    ->name('survey.store');

Route::get('/encuesta-ejecucion/{token}', [PublicExecutionSurveyController::class, 'show'])
    ->name('execution-survey.public.show');

Route::post('/encuesta-ejecucion/{token}', [PublicExecutionSurveyController::class, 'store'])
    ->name('execution-survey.public.store');

Route::get('/encuesta-ejecucion/{token}/gracias', [PublicExecutionSurveyController::class, 'thanks'])
    ->name('execution-survey.public.thanks');

// Módulo Encuestas: link corto para compartir y para el QR (/e/{token}).
Route::get('/e/{questionnaire:token}', [PublicQuestionnaireController::class, 'show'])
    ->name('questionnaires.public.show');

Route::post('/e/{questionnaire:token}', [PublicQuestionnaireController::class, 'store'])
    ->middleware('throttle:120,10') // holgado: en una sala todos comparten la misma IP
    ->name('questionnaires.public.store');

Route::get('/e/{questionnaire:token}/gracias', [PublicQuestionnaireController::class, 'thanks'])
    ->name('questionnaires.public.thanks');

Route::get('/e/{questionnaire:token}/resultado', [PublicQuestionnaireController::class, 'result'])
    ->name('questionnaires.public.result');

// Verificación pública de diplomas (QR o código ingresado a mano).
// Throttle para evitar que alguien pruebe códigos al azar.
Route::get('/validar', [DiplomaController::class, 'verifyForm'])
    ->middleware('throttle:30,1')
    ->name('diplomas.verify');

Route::get('/validar/{code}', [DiplomaController::class, 'validateCode'])
    ->middleware('throttle:30,1')
    ->name('diplomas.validate');

// Sirve archivos del disco "public" cuando el enlace public/storage no existe
// (hosting sin SSH / deploy por zip). Si el enlace existe, Apache entrega el
// archivo directo y esta ruta nunca se ejecuta.
Route::get('/storage/{path}', PublicStorageController::class)
    ->where('path', '[A-Za-z0-9_\-\/]+\.[A-Za-z0-9]+')
    ->name('public-storage.show');

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Perfil
    |--------------------------------------------------------------------------
    */

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /*
    |--------------------------------------------------------------------------
    | Empresas
    |--------------------------------------------------------------------------
    */

    Route::resource('companies', CompanyController::class);

    /*
    |--------------------------------------------------------------------------
    | Relatores
    |--------------------------------------------------------------------------
    */

    Route::resource('instructors', InstructorController::class);
    Route::get('/instructors/{instructor}/json', [InstructorController::class, 'show'])
        ->name('instructors.json');

    /*
    |--------------------------------------------------------------------------
    | Documentos
    |--------------------------------------------------------------------------
    */

    Route::get('/documents/{type}/{id}/{index}', [DocumentController::class, 'show'])
        ->name('documents.show');

    Route::get('/documents/{type}/{id}/{index}/download', [DocumentController::class, 'download'])
        ->name('documents.download');

    Route::delete('/documents/{type}/{id}/{index}', [DocumentController::class, 'delete'])
        ->name('documents.delete');

    /*
    |--------------------------------------------------------------------------
    | Participantes
    |--------------------------------------------------------------------------
    */

    Route::get('participants/{participant}/json', [ParticipantController::class, 'json'])
        ->name('participants.json');

    // Carga masiva en 3 pasos: subir → columnas → revisar (ParticipantImportController)
    Route::get('participants/import', [ParticipantImportController::class, 'create'])
        ->name('participants.import.form');

    Route::post('participants/import', [ParticipantImportController::class, 'upload'])
        ->name('participants.import');

    Route::get('participants/import/template', [ParticipantImportController::class, 'template'])
        ->name('participants.import.template');

    Route::get('participants/import/{token}/columns', [ParticipantImportController::class, 'columns'])
        ->whereUuid('token')
        ->name('participants.import.columns');

    Route::post('participants/import/{token}/columns', [ParticipantImportController::class, 'saveColumns'])
        ->whereUuid('token')
        ->name('participants.import.columns.save');

    Route::get('participants/import/{token}/review', [ParticipantImportController::class, 'review'])
        ->whereUuid('token')
        ->name('participants.import.review');

    Route::get('participants/import/{token}/errors', [ParticipantImportController::class, 'errors'])
        ->whereUuid('token')
        ->name('participants.import.errors');

    Route::post('participants/import/{token}/confirm', [ParticipantImportController::class, 'confirm'])
        ->whereUuid('token')
        ->name('participants.import.confirm');

    Route::resource('participants', ParticipantController::class);

    /*
    |--------------------------------------------------------------------------
    | Cursos
    |--------------------------------------------------------------------------
    */

    // NCH 2728 — 7.5 Reglamento del curso y material didáctico
    Route::post('courses/{course}/documents', [\App\Http\Controllers\CourseDocumentController::class, 'store'])
        ->name('courses.documents.store');
    Route::get('courses/{course}/documents/{document}', [\App\Http\Controllers\CourseDocumentController::class, 'download'])
        ->scopeBindings()
        ->name('courses.documents.download');
    Route::delete('courses/{course}/documents/{document}', [\App\Http\Controllers\CourseDocumentController::class, 'destroy'])
        ->scopeBindings()
        ->name('courses.documents.destroy');

    Route::resource('courses', CourseController::class);

    /*
    |--------------------------------------------------------------------------
    | Templates Encuestas
    |--------------------------------------------------------------------------
    */

    // Módulo Encuestas (tipo SurveyMonkey). Distinto de las plantillas de encuestas de curso.
    Route::resource('encuestas', QuestionnaireController::class)
        ->parameters(['encuestas' => 'questionnaire'])
        ->names('questionnaires')
        ->except('show');

    Route::get('encuestas/{questionnaire}/preguntas', [QuestionnaireBuilderController::class, 'edit'])
        ->name('questionnaires.builder.edit');

    Route::put('encuestas/{questionnaire}/preguntas', [QuestionnaireBuilderController::class, 'update'])
        ->name('questionnaires.builder.update');

    Route::post('encuestas/{questionnaire}/duplicar', [QuestionnaireController::class, 'duplicate'])
        ->name('questionnaires.duplicate');

    Route::get('encuestas/{questionnaire}/compartir', [QuestionnaireShareController::class, 'show'])
        ->name('questionnaires.share');

    Route::get('encuestas/{questionnaire}/qr', [QuestionnaireShareController::class, 'downloadQr'])
        ->name('questionnaires.qr.download');

    Route::get('encuestas/{questionnaire}/qr/imprimir', [QuestionnaireShareController::class, 'printQr'])
        ->name('questionnaires.qr.print');

    Route::get('encuestas/{questionnaire}/resultados', [QuestionnaireResultsController::class, 'summary'])
        ->name('questionnaires.results.summary');

    Route::get('encuestas/{questionnaire}/resultados/csv', [QuestionnaireResultsController::class, 'export'])
        ->name('questionnaires.results.export');

    Route::get('encuestas/{questionnaire}/respuestas', [QuestionnaireResultsController::class, 'responses'])
        ->name('questionnaires.results.responses');

    Route::delete('encuestas/{questionnaire}/respuestas', [QuestionnaireResultsController::class, 'destroyAll'])
        ->name('questionnaires.results.destroy-all');

    Route::get('encuestas/{questionnaire}/respuestas/{response}', [QuestionnaireResultsController::class, 'show'])
        ->name('questionnaires.results.show');

    Route::delete('encuestas/{questionnaire}/respuestas/{response}', [QuestionnaireResultsController::class, 'destroy'])
        ->name('questionnaires.results.destroy');

    Route::post('encuestas/{questionnaire}/respuestas/{response}/reenviar', [QuestionnaireResultsController::class, 'resend'])
        ->name('questionnaires.results.resend');

    Route::resource('plantillas-encuestas', SurveyTemplateController::class)
        ->parameters(['plantillas-encuestas' => 'survey_template'])
        ->names('survey-templates');

    /*
    |--------------------------------------------------------------------------
    | Presupuestos
    |--------------------------------------------------------------------------
    */

    Route::resource('budgets', BudgetController::class);

    Route::post('budgets/{budget}/duplicate', [BudgetController::class, 'duplicate'])
        ->name('budgets.duplicate');

    Route::get('budgets/{budget}/pdf', [BudgetController::class, 'pdf'])
        ->name('budgets.pdf');

    /*
    |--------------------------------------------------------------------------
    | Configuración
    |--------------------------------------------------------------------------
    */

    Route::get('/configuracion', [SettingsController::class, 'index'])
        ->name('settings.index');

    Route::post('/configuracion/logo', [SettingsController::class, 'updateLogo'])
        ->name('settings.logo.update');

    Route::post('/configuracion/otec-name', [SettingsController::class, 'updateOtecName'])
        ->name('settings.otec-name.update');

    Route::post('/configuracion/diplomas', [SettingsController::class, 'updateDiploma'])
        ->name('settings.diplomas.update');

    Route::post('/configuracion/diplomas/logos', [DiplomaLogoController::class, 'store'])
        ->name('settings.diploma-logos.store');

    Route::delete('/configuracion/diplomas/logos/{diplomaLogo}', [DiplomaLogoController::class, 'destroy'])
        ->name('settings.diploma-logos.destroy');

    Route::prefix('configuracion')->group(function () {

        Route::get('/usuarios', [UserManagementController::class, 'index'])
            ->name('settings.users.index');

        Route::get('/usuarios/crear', [UserManagementController::class, 'create'])
            ->name('settings.users.create');

        Route::post('/usuarios', [UserManagementController::class, 'store'])
            ->name('settings.users.store');

        Route::get('/usuarios/{user}/editar', [UserManagementController::class, 'edit'])
            ->name('settings.users.edit');

        Route::put('/usuarios/{user}', [UserManagementController::class, 'update'])
            ->name('settings.users.update');
    });

    /*
    |--------------------------------------------------------------------------
    | Diplomas
    |--------------------------------------------------------------------------
    */

    Route::post('diploma-templates/preview', [DiplomaTemplateController::class, 'preview'])
        ->name('diploma-templates.preview');

    Route::post('diploma-templates/preview-html', [DiplomaTemplateController::class, 'previewHtml'])
        ->name('diploma-templates.preview-html');

    Route::resource('diploma-templates', DiplomaTemplateController::class);

    Route::get('diplomas', [DiplomaController::class, 'index'])
        ->name('diplomas.index');

    Route::get('diplomas/emit', [DiplomaController::class, 'create'])
        ->name('diplomas.create');

    Route::post('diplomas/emit', [DiplomaController::class, 'store'])
        ->name('diplomas.store');

    Route::get('diplomas/{diploma}', [DiplomaController::class, 'show'])
        ->name('diplomas.show');

    Route::get('diplomas/{diploma}/pdf', [DiplomaController::class, 'pdf'])
        ->name('diplomas.pdf');

    Route::post('diplomas/download', [DiplomaController::class, 'download'])
        ->name('diplomas.download');

    Route::delete('diplomas', [DiplomaController::class, 'destroyMany'])
        ->name('diplomas.destroy-many');

    Route::delete('diplomas/{diploma}', [DiplomaController::class, 'destroy'])
        ->name('diplomas.destroy');

    /*
|--------------------------------------------------------------------------
| Ejecuciones
|--------------------------------------------------------------------------
*/

    Route::resource('executions', ExecutionController::class);

    Route::put('/executions/{execution}/checklist', [ExecutionChecklistController::class, 'update'])
        ->name('executions.checklist.update');

    Route::put(
        '/executions/{execution}/close',
        [ExecutionController::class, 'close']
    )->name('executions.close');

    Route::put(
        '/executions/{execution}/reopen',
        [ExecutionController::class, 'reopen']
    )->name('executions.reopen');

    /*
|--------------------------------------------------------------------------
| Planificación
|--------------------------------------------------------------------------
*/

    Route::put(
        '/executions/{execution}/planning',
        [ExecutionPlanningController::class, 'update']
    )->name('executions.planning.update');

    Route::post(
        '/executions/{execution}/planning/generate',
        [ExecutionPlanningController::class, 'generate']
    )->name('executions.planning.generate');

    /*
|--------------------------------------------------------------------------
| Participantes
|--------------------------------------------------------------------------
*/

    Route::post(
        '/executions/{execution}/participants',
        [ExecutionController::class, 'addParticipant']
    )->name('executions.participants.store');

    Route::post(
        '/executions/{execution}/participants/company',
        [ExecutionController::class, 'addCompanyParticipants']
    )->name('executions.participants.company');

    Route::delete(
        '/executions/{execution}/participants/{participant}',
        [ExecutionController::class, 'removeParticipant']
    )->name('executions.participants.destroy');

    Route::delete(
        '/executions/{execution}/participants',
        [ExecutionController::class, 'removeAllParticipants']
    )->name('executions.participants.destroy-all');

    // NCH 2728 — 7.5 Certificado de Asistencia (PDF)
    Route::get(
        '/executions/{execution}/attendance-certificates',
        [\App\Http\Controllers\AttendanceCertificateController::class, 'index']
    )->name('executions.attendance-certificates.index');

    Route::get(
        '/executions/{execution}/attendance-certificates/{participant}',
        [\App\Http\Controllers\AttendanceCertificateController::class, 'show']
    )->name('executions.attendance-certificates.show');

    /*
|--------------------------------------------------------------------------
| Relatores
|--------------------------------------------------------------------------
*/

    Route::post(
        '/executions/{execution}/instructors',
        [ExecutionController::class, 'addInstructor']
    )->name('executions.instructors.store');

    Route::delete(
        '/executions/{execution}/instructors/{instructor}',
        [ExecutionController::class, 'removeInstructor']
    )->name('executions.instructors.destroy');

    /*
|--------------------------------------------------------------------------
| Sesiones
|--------------------------------------------------------------------------
*/

    Route::get(
        '/executions/{execution}/sessions/{session}/edit',
        [ExecutionSessionController::class, 'edit']
    )->name('executions.sessions.edit');

    Route::get(
        '/executions/{execution}/sessions/create',
        [ExecutionSessionController::class, 'create']
    )->name('executions.sessions.create');

    Route::post(
        '/executions/{execution}/sessions',
        [ExecutionSessionController::class, 'store']
    )->name('executions.sessions.store');

    Route::put(
        '/executions/{execution}/sessions/{session}',
        [ExecutionSessionController::class, 'update']
    )->name('executions.sessions.update');

    Route::delete(
        '/executions/{execution}/sessions/{session}',
        [ExecutionSessionController::class, 'destroy']
    )->name('executions.sessions.destroy');

    /*
|--------------------------------------------------------------------------
| Libro de clases
|--------------------------------------------------------------------------
*/

    Route::put(
        '/executions/{execution}/classbook/attendance',
        [ClassBookController::class, 'updateAttendance']
    )->name('executions.classbook.attendance.update');

    Route::put(
        '/executions/{execution}/classbook/grades',
        [ClassBookController::class, 'updateGrades']
    )->name('executions.classbook.grades.update');

    Route::get(
        '/executions/{execution}/classbook/pdf',
        [ClassBookController::class, 'pdf']
    )->name('executions.classbook.pdf');

    /*
|--------------------------------------------------------------------------
| Encuesta de satisfacción (admin)
|--------------------------------------------------------------------------
*/

    Route::post(
        '/executions/{execution}/survey/send',
        [ExecutionSurveyController::class, 'send']
    )->name('executions.survey.send');

    Route::post(
        '/executions/{execution}/survey-template',
        [ExecutionSurveyTemplateController::class, 'store']
    )->name('executions.survey-template.store');

    Route::delete(
        '/executions/{execution}/survey-template',
        [ExecutionSurveyTemplateController::class, 'destroy']
    )->name('executions.survey-template.destroy');

    Route::get(
        '/executions/{execution}/survey/export',
        [ExecutionSurveyExportController::class, 'export']
    )->name('executions.survey.export');

    Route::get(
        '/executions/{execution}/survey/qr-download',
        [ExecutionSurveyAdminController::class, 'downloadQr']
    )->name('executions.survey.qr-download');

    Route::delete(
        '/executions/{execution}/survey/responses',
        [ExecutionSurveyAdminController::class, 'clearResponses']
    )->name('executions.survey.clear-responses');

    /*
|--------------------------------------------------------------------------
| Informe de la ejecución
|--------------------------------------------------------------------------
*/

    Route::put(
        '/executions/{execution}/report',
        [ExecutionReportController::class, 'update']
    )->name('executions.report.update');

    Route::get(
        '/executions/{execution}/report/pdf',
        [ExecutionReportController::class, 'pdf']
    )->name('executions.report.pdf');

    /*
|--------------------------------------------------------------------------
| Gestión de Calidad — No Conformidades y Acciones
|--------------------------------------------------------------------------
*/

    Route::prefix('calidad')->name('quality.')->group(function () {

        Route::get('/norma', [QualityNormController::class, 'index'])
            ->name('norm.index');

        Route::get('/requisitos-generales', [QualityProfileController::class, 'edit'])
            ->name('profile.edit');

        Route::put('/requisitos-generales', [QualityProfileController::class, 'update'])
            ->name('profile.update');

        Route::post('/requisitos-generales/documentos', [QualityProfileController::class, 'uploadDocument'])
            ->name('profile.documents.upload');

        Route::get('/requisitos-generales/documentos/{index}/descargar', [QualityProfileController::class, 'downloadDocument'])
            ->name('profile.documents.download');

        Route::delete('/requisitos-generales/documentos/{index}', [QualityProfileController::class, 'deleteDocument'])
            ->name('profile.documents.delete');

        Route::get('/requisitos-financieros', [QualityProfileController::class, 'financial'])
            ->name('financial-documents');

        Route::post('/requisitos-financieros/documentos', [QualityProfileController::class, 'uploadFinancialDocument'])
            ->name('financial-documents.upload');

        Route::get('/requisitos-financieros/documentos/{index}/descargar', [QualityProfileController::class, 'downloadFinancialDocument'])
            ->name('financial-documents.download');

        Route::delete('/requisitos-financieros/documentos/{index}', [QualityProfileController::class, 'deleteFinancialDocument'])
            ->name('financial-documents.delete');

        Route::post('/requisitos-generales/mapa-procesos', [QualityProfileController::class, 'uploadProcessMap'])
            ->name('profile.process-map.upload');

        Route::post('/requisitos-generales/organigrama', [QualityProfileController::class, 'uploadOrgChart'])
            ->name('profile.org-chart.upload');

        Route::get('/manual-calidad', [QualityDocumentController::class, 'manualCalidad'])
            ->name('manual-calidad');

        Route::put('/manual-calidad', [QualityDocumentController::class, 'updateManualCalidad'])
            ->name('manual-calidad.update');

        Route::post('/manual-calidad/versiones', [QualityDocumentController::class, 'uploadVersion'])
            ->name('manual-calidad.versions.upload');

        Route::get('/documentos/versiones/{version}/descargar', [QualityDocumentController::class, 'downloadVersion'])
            ->name('documents.versions.download');

        Route::get('/documentos/versiones/{version}/ver', [QualityDocumentController::class, 'viewVersion'])
            ->name('documents.versions.view');

        Route::resource('procedimientos', ProcedureController::class)
            ->parameters(['procedimientos' => 'procedure'])
            ->names('procedures');

        Route::post('/procedimientos/{procedure}/versiones', [ProcedureController::class, 'uploadVersion'])
            ->name('procedures.versions.upload');

        Route::resource('documentos-externos', ExternalDocumentController::class)
            ->parameters(['documentos-externos' => 'externalDocument'])
            ->names('external-documents');

        Route::post('/documentos-externos/{externalDocument}/versiones', [ExternalDocumentController::class, 'uploadVersion'])
            ->name('external-documents.versions.upload');

        Route::resource('registros', QualityRecordController::class)
            ->parameters(['registros' => 'record'])
            ->names('records');

        Route::resource('requerimientos', ClientRequirementController::class)
            ->parameters(['requerimientos' => 'requirement'])
            ->names('requirements');

        Route::post('/requerimientos/{requirement}/versiones', [ClientRequirementController::class, 'uploadVersion'])
            ->name('requirements.versions.upload');

        // 7.2 Levantamiento del Requerimiento (determinación + revisión)
        Route::get('/levantamientos/{intake}/adjunto', [ClientRequirementIntakeController::class, 'attachment'])
            ->name('requirement-intakes.attachment');

        Route::resource('levantamientos', ClientRequirementIntakeController::class)
            ->parameters(['levantamientos' => 'intake'])
            ->names('requirement-intakes');

        // 5.4 Panel de Indicadores · 8.0 Indicadores y Análisis de Datos
        Route::get('/indicadores', [\App\Http\Controllers\QualityIndicatorController::class, 'index'])
            ->name('indicators.index');
        Route::get('/indicadores/excel', [\App\Http\Controllers\QualityIndicatorController::class, 'export'])
            ->name('indicators.export');

        // 5.6 / 8.0 Revisión por la Dirección
        Route::get('/revision-direccion/{review}/pdf', [\App\Http\Controllers\ManagementReviewController::class, 'pdf'])
            ->name('management-reviews.pdf');
        Route::resource('revision-direccion', \App\Http\Controllers\ManagementReviewController::class)
            ->parameters(['revision-direccion' => 'review'])
            ->names('management-reviews');

        // 8.0 Programa de Auditoría
        Route::get('/auditorias/{audit}/informe', [\App\Http\Controllers\InternalAuditController::class, 'report'])
            ->name('audits.report');
        Route::post('/auditorias/{audit}/hallazgos', [\App\Http\Controllers\InternalAuditController::class, 'storeFinding'])
            ->name('audits.findings.store');
        Route::delete('/auditorias/{audit}/hallazgos/{finding}', [\App\Http\Controllers\InternalAuditController::class, 'destroyFinding'])
            ->scopeBindings()
            ->name('audits.findings.destroy');

        Route::resource('auditorias', \App\Http\Controllers\InternalAuditController::class)
            ->parameters(['auditorias' => 'audit'])
            ->names('audits');

        // 7.5 Registro de Bienes de Propiedad del Cliente
        Route::resource('bienes-cliente', \App\Http\Controllers\ClientPropertyController::class)
            ->except(['show'])
            ->parameters(['bienes-cliente' => 'property'])
            ->names('client-properties');

        // 7.6 Control de Equipos de Seguimiento y Medición
        Route::get('/equipos/{equipment}/certificado', [\App\Http\Controllers\EquipmentController::class, 'certificate'])
            ->name('equipment.certificate');

        Route::resource('equipos', \App\Http\Controllers\EquipmentController::class)
            ->except(['show'])
            ->parameters(['equipos' => 'equipment'])
            ->names('equipment');

        Route::get('/politica-calidad', [QualityPolicyController::class, 'edit'])
            ->name('policy.edit');

        Route::put('/politica-calidad', [QualityPolicyController::class, 'update'])
            ->name('policy.update');

        Route::post('/politica-calidad/compromisos', [QualityPolicyController::class, 'storeCommitment'])
            ->name('policy.commitments.store');

        Route::put('/politica-calidad/compromisos/{commitment}', [QualityPolicyController::class, 'updateCommitment'])
            ->name('policy.commitments.update');

        Route::delete('/politica-calidad/compromisos/{commitment}', [QualityPolicyController::class, 'destroyCommitment'])
            ->name('policy.commitments.destroy');

        Route::post('/politica-calidad/compromisos/{commitment}/objetivos', [QualityPolicyController::class, 'storeObjective'])
            ->name('policy.objectives.store');

        Route::put('/politica-calidad/objetivos/{objective}', [QualityPolicyController::class, 'updateObjective'])
            ->name('policy.objectives.update');

        Route::delete('/politica-calidad/objetivos/{objective}', [QualityPolicyController::class, 'destroyObjective'])
            ->name('policy.objectives.destroy');

        Route::get('/planificacion-estrategica', [StrategicPlanController::class, 'edit'])
            ->name('strategic-plan');

        Route::post('/planificacion-estrategica/versiones', [StrategicPlanController::class, 'uploadVersion'])
            ->name('strategic-plan.versions.upload');

        Route::post('/planificacion-estrategica/indicadores', [StrategicPlanController::class, 'storeIndicator'])
            ->name('strategic-plan.indicators.store');

        Route::put('/planificacion-estrategica/indicadores/{indicator}', [StrategicPlanController::class, 'updateIndicator'])
            ->name('strategic-plan.indicators.update');

        Route::delete('/planificacion-estrategica/indicadores/{indicator}', [StrategicPlanController::class, 'destroyIndicator'])
            ->name('strategic-plan.indicators.destroy');

        Route::get('/representante-direccion', [QualityRepresentativeController::class, 'index'])
            ->name('representatives.index');

        Route::post('/representante-direccion', [QualityRepresentativeController::class, 'store'])
            ->name('representatives.store');

        Route::delete('/representante-direccion/{representative}', [QualityRepresentativeController::class, 'destroy'])
            ->name('representatives.destroy');

        Route::resource('comunicacion-interna', QualityInternalCommunicationController::class)
            ->except(['show'])
            ->parameters(['comunicacion-interna' => 'communication'])
            ->names('internal-communications');

        Route::resource('perfiles-cargo', QualityJobProfileController::class)
            ->parameters(['perfiles-cargo' => 'jobProfile'])
            ->names('job-profiles');

        Route::get('/encuestas', [QualitySurveyController::class, 'index'])
            ->name('surveys.index');

        Route::get('/encuestas/evaluar/{execution}/{instructor}', [QualitySurveyController::class, 'createManagementEvaluation'])
            ->name('surveys.evaluate.create');

        Route::post('/encuestas/evaluar/{execution}/{instructor}', [QualitySurveyController::class, 'storeManagementEvaluation'])
            ->name('surveys.evaluate.store');

        Route::get('/encuestas/gerencia/{response}', [QualitySurveyController::class, 'showManagementEvaluation'])
            ->name('surveys.management.show');

        Route::get('/capacitacion-interna/{internalTraining}/pdf', [QualityInternalTrainingController::class, 'pdf'])
            ->name('internal-trainings.pdf');

        Route::resource('capacitacion-interna', QualityInternalTrainingController::class)
            ->except(['show'])
            ->parameters(['capacitacion-interna' => 'internalTraining'])
            ->names('internal-trainings');

        Route::get('/checklist-sala-clases', [QualityChecklistController::class, 'index'])
            ->name('checklist.index');

        Route::resource('no-conformidades', NonConformityController::class)
            ->parameters(['no-conformidades' => 'non_conformity'])
            ->names('non-conformities');

        Route::post(
            '/no-conformidades/{non_conformity}/acciones',
            [CorrectiveActionController::class, 'store']
        )->name('non-conformities.actions.store');

        Route::put(
            '/no-conformidades/{non_conformity}/acciones/{action}',
            [CorrectiveActionController::class, 'update']
        )->name('non-conformities.actions.update');

        Route::delete(
            '/no-conformidades/{non_conformity}/acciones/{action}',
            [CorrectiveActionController::class, 'destroy']
        )->name('non-conformities.actions.destroy');

        // 7.4 Solicitudes de cotización a proveedores
        Route::get('/solicitudes-cotizacion/{quoteRequest}/pdf', [ProviderQuoteRequestController::class, 'pdf'])
            ->name('quote-requests.pdf');

        Route::get('/solicitudes-cotizacion/{quoteRequest}/adjunto', [ProviderQuoteRequestController::class, 'attachment'])
            ->name('quote-requests.attachment');

        Route::resource('solicitudes-cotizacion', ProviderQuoteRequestController::class)
            ->parameters(['solicitudes-cotizacion' => 'quoteRequest'])
            ->names('quote-requests');

        // 7.4 Evaluación de proveedores (dentro de cada proveedor)
        Route::resource('proveedores.evaluaciones', ProviderEvaluationController::class)
            ->except(['index', 'show'])
            ->parameters(['proveedores' => 'provider', 'evaluaciones' => 'evaluation'])
            ->names('providers.evaluations')
            ->scoped();

        Route::get('/proveedores/{provider}/informe', [ProviderController::class, 'report'])
            ->name('providers.report');

        Route::resource('proveedores', ProviderController::class)
            ->parameters(['proveedores' => 'provider'])
            ->names('providers');

    });
});

require __DIR__ . '/auth.php';
