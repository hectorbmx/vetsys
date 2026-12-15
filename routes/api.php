<?php

use App\Http\Controllers\Api\V1\AnimalClinicalMediaController;
use App\Http\Controllers\Api\V1\AnimalController;
use App\Http\Controllers\Api\V1\AnimalTypeController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BudgetController;
use App\Http\Controllers\Api\V1\CatalogItemController;
use App\Http\Controllers\Api\V1\ClubController;
use App\Http\Controllers\Api\V1\CustomerAppointmentController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\CustomerPortalController;
use App\Http\Controllers\Api\V1\CustomerStatementController;
use App\Http\Controllers\Api\V1\MobileBootstrapController;
use App\Http\Controllers\Api\V1\NoteController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PaymentMethodController;
use App\Http\Controllers\Api\V1\PushDeviceController;
use App\Http\Controllers\Api\V1\SyncController;
use App\Http\Controllers\Api\V1\TenantAppointmentController;
use App\Http\Controllers\Client\VisitPlannerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'access.mobile', 'api.tenant'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/push-devices', [PushDeviceController::class, 'store'])
            ->middleware('throttle:20,1');
        Route::delete('/push-devices/{pushDevice}', [PushDeviceController::class, 'destroy'])
            ->middleware('throttle:20,1');

        Route::middleware('customer.portal')
            ->prefix('portal')
            ->name('api.v1.portal.')
            ->group(function () {
                Route::get('/bootstrap', [CustomerPortalController::class, 'bootstrap']);
                Route::get('/me', [CustomerPortalController::class, 'me']);
                Route::get('/patients', [CustomerPortalController::class, 'patients']);
                Route::get('/notes/{note}', [CustomerPortalController::class, 'note']);
                Route::get('/statements', [CustomerPortalController::class, 'statements']);
                Route::get('/statements/{statement}', [CustomerPortalController::class, 'statement']);
                Route::get('/statements/{statement}/pdf', [CustomerPortalController::class, 'statementPdf'])->name('statements.pdf');
                Route::get('/notifications', [CustomerPortalController::class, 'notifications']);
                Route::patch('/notifications/read-all', [CustomerPortalController::class, 'markAllNotificationsRead']);
                Route::patch('/notifications/{notification}/read', [CustomerPortalController::class, 'markNotificationRead']);
                Route::get('/patients/{patient}/notes', [CustomerPortalController::class, 'patientNotes']);
                Route::get('/patients/{patient}/history', [CustomerPortalController::class, 'patientHistory']);
                Route::get('/patients/{patient}/videos', [CustomerPortalController::class, 'patientVideos']);
                Route::get('/patients/{patient}/radiology', [CustomerPortalController::class, 'patientRadiology']);
                Route::get('/patients/{patient}/vaccines', [CustomerPortalController::class, 'patientVaccines']);
                Route::get('/vaccination-letters/{vaccinationLetter}/pdf', [CustomerPortalController::class, 'vaccinationLetterPdf']);
                Route::get('/patients/{patient}', [CustomerPortalController::class, 'patient']);

                Route::prefix('appointments')->name('appointments.')->group(function () {
                    Route::get('/bootstrap', [CustomerAppointmentController::class, 'bootstrap'])->name('bootstrap');
                    Route::get('/services', [CustomerAppointmentController::class, 'services'])->name('services');
                    Route::get('/availability', [CustomerAppointmentController::class, 'availability'])
                        ->name('availability')
                        ->middleware('throttle:appointment-availability');
                    Route::get('/', [CustomerAppointmentController::class, 'index'])->name('index');
                    Route::post('/', [CustomerAppointmentController::class, 'store'])
                        ->name('store')
                        ->middleware('throttle:appointment-write');
                    Route::get('/{appointment}', [CustomerAppointmentController::class, 'show'])->name('show');
                    Route::post('/{appointment}/proposals/{proposal}/accept', [CustomerAppointmentController::class, 'acceptProposal'])
                        ->name('proposals.accept')
                        ->middleware('throttle:appointment-write');
                    Route::post('/{appointment}/proposals/{proposal}/reject', [CustomerAppointmentController::class, 'rejectProposal'])
                        ->name('proposals.reject')
                        ->middleware('throttle:appointment-write');
                    Route::post('/{appointment}/cancel', [CustomerAppointmentController::class, 'cancel'])
                        ->name('cancel')
                        ->middleware('throttle:appointment-write');
                });
            });

        Route::prefix('appointments')
            ->name('api.v1.appointments.')
            ->middleware('throttle:tenant-appointment-read')
            ->group(function () {
                Route::get('/bootstrap', [TenantAppointmentController::class, 'bootstrap'])->name('bootstrap');
                Route::get('/availability', [TenantAppointmentController::class, 'availability'])->name('availability');
                Route::get('/', [TenantAppointmentController::class, 'index'])->name('index');
                Route::get('/{appointment}', [TenantAppointmentController::class, 'show'])->name('show');

                Route::middleware('throttle:tenant-appointment-write')->group(function () {
                    Route::post('/manual', [TenantAppointmentController::class, 'storeManual'])->name('manual.store');
                    Route::post('/{appointment}/confirm', [TenantAppointmentController::class, 'confirm'])->name('confirm');
                    Route::post('/{appointment}/reject', [TenantAppointmentController::class, 'reject'])->name('reject');
                    Route::post('/{appointment}/proposals', [TenantAppointmentController::class, 'propose'])->name('proposals.store');
                    Route::post('/{appointment}/cancel', [TenantAppointmentController::class, 'cancel'])->name('cancel');
                    Route::post('/{appointment}/complete', [TenantAppointmentController::class, 'complete'])->name('complete');
                    Route::post('/{appointment}/no-show', [TenantAppointmentController::class, 'noShow'])->name('no-show');
                });
            });

        Route::prefix('visit-planner')
            ->name('api.v1.visit-planner.')
            ->middleware('can:view-visit-planner')
            ->controller(VisitPlannerController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/customers/{customer}/animals', 'customerAnimals')->whereNumber('customer')->name('customer-animals');
                Route::post('/', 'store')->name('store');
                Route::get('/{visit}', 'show')->whereNumber('visit')->name('show');
                Route::patch('/{visit}', 'update')->whereNumber('visit')->name('update');
                Route::patch('/{visit}/cancel', 'cancel')->whereNumber('visit')->name('cancel');
                Route::patch('/{visit}/order', 'reorder')->whereNumber('visit')->name('reorder');
            });

        Route::get('/mobile/bootstrap', MobileBootstrapController::class);
        Route::get('/customers/statements', [CustomerStatementController::class, 'index']);
        Route::apiResource('customers', CustomerController::class)
            ->except(['destroy']);
        Route::apiResource('animals', AnimalController::class)
            ->except(['destroy']);
        Route::get('/animal-types', [AnimalTypeController::class, 'index']);
        Route::get('/clubs', [ClubController::class, 'index']);
        Route::get('/payment-methods', [PaymentMethodController::class, 'index']);
        Route::get('/animals/{animal}/clinical-media', [AnimalClinicalMediaController::class, 'index']);
        Route::post('/animals/{animal}/microchip', [AnimalClinicalMediaController::class, 'storeMicrochip']);
        Route::post('/animals/{animal}/reports', [AnimalClinicalMediaController::class, 'storeReport']);
        Route::post('/animal-reports/{animalReport}', [AnimalClinicalMediaController::class, 'updateReport']);
        Route::delete('/animal-reports/{animalReport}', [AnimalClinicalMediaController::class, 'destroyReport']);
        Route::post('/animals/{animal}/vaccination-letters', [AnimalClinicalMediaController::class, 'storeVaccination']);
        Route::get('/vaccination-letters/{vaccinationLetter}/share-link', [AnimalClinicalMediaController::class, 'vaccinationShareLink']);
        Route::post('/animals/{animal}/videos', [AnimalClinicalMediaController::class, 'storeVideo']);
        Route::post('/animals/{animal}/radiology-studies', [AnimalClinicalMediaController::class, 'storeRadiologyStudy']);
        Route::post('/radiology-studies/{radiologyStudy}/images', [AnimalClinicalMediaController::class, 'storeRadiologyImages']);
        Route::get('/telemedicine/tenants', [AnimalClinicalMediaController::class, 'searchTenants']);
        Route::post('/animals/{animal}/telemedicine-shares', [AnimalClinicalMediaController::class, 'share']);
        Route::apiResource('catalog-items', CatalogItemController::class)
            ->only(['index', 'store', 'show', 'update']);
        Route::get('/budgets/{budget}/pdf', [BudgetController::class, 'pdf']);
        Route::post('/budgets/{budget}/convert', [BudgetController::class, 'convert']);
        Route::apiResource('budgets', BudgetController::class)
            ->only(['index', 'store', 'show', 'destroy']);
        Route::apiResource('notes', NoteController::class)
            ->only(['index', 'store', 'show']);
        Route::post('/notes/{note}/payment-links', [NoteController::class, 'createPaymentLink']);
        Route::post('/notes/{note}/manual-payment', [NoteController::class, 'storeManualPayment']);
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
        Route::get('/customers/{customer}/payments/preview', [PaymentController::class, 'preview']);
        Route::post('/customers/{customer}/payment-links', [PaymentController::class, 'createPaymentLink']);
        Route::get('/customers/{customer}/statements/preview', [CustomerStatementController::class, 'preview']);
        Route::post('/customers/{customer}/statements/manual', [CustomerStatementController::class, 'storeManual']);
        Route::get('/customers/{customer}/statements/{statement}', [CustomerStatementController::class, 'show']);
        Route::apiResource('payments', PaymentController::class)
            ->only(['index', 'store', 'show']);
        Route::patch('/payments/{payment}', [PaymentController::class, 'update']);
        Route::post('/sync/push', [SyncController::class, 'push']);
    });
});
