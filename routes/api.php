<?php

use App\Http\Controllers\AktivitasController;
use App\Http\Controllers\Api\apiController;
use App\Http\Controllers\CatatanSalesController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\KoordinasiOfficeBoyController;
use App\Http\Controllers\PeluangController;
use App\Http\Controllers\TelegramController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\WebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebPushController;
use App\Http\Controllers\MoodleApiController;
use App\Http\Controllers\Api\PickupDriverWebhookController;
use App\Http\Controllers\Api\ContactwebController;
use App\Http\Controllers\Api\RegisApiController;
use App\Http\Controllers\HR\FeedbackInstukturController;
use App\Http\Middleware\ApiBasicAuth;
use App\Http\Middleware\EncryptCookies;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\VerifyCsrfWhenStateful;
use App\Http\Middleware\VerifyExternalWebApi;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Session\Middleware\StartSession;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

$statefulOrSanctumAuth = [
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    'auth:web,sanctum',
    EnsureAccountIsActive::class,
    VerifyCsrfWhenStateful::class,
];

Route::middleware($statefulOrSanctumAuth)->group(function () {
    Route::post('/webpush/subscribe', [WebPushController::class, 'subscribe'])->name('api.webpush.subscribe');
    Route::post('/webpush/unsubscribe', [WebPushController::class, 'unsubscribe'])->name('api.webpush.unsubscribe');
    Route::get('/webpush/vapid-key', [WebPushController::class, 'getVapidKey'])->name('api.webpush.vapid-key');
    Route::post('/webpush/test', [WebPushController::class, 'testNotification'])->name('api.webpush.test');
});

Route::middleware('auth:sanctum')->get('/user', [apiController::class, 'currentUser']);

// =========================================================================
// Internal AJAX / DataTable & Dashboard API (Wajib Login Web Session atau Sanctum)
// =========================================================================
Route::middleware($statefulOrSanctumAuth)->group(function () {
    Route::get('rkmAPI/{year}/{month}', [App\Http\Controllers\Api\RKMController::class, 'showMonth'])->name('rkmAPI');
    Route::get('AbsensiRKMAPI/{year}/{month}', [App\Http\Controllers\Api\RKMController::class, 'RKMAPIabsensi'])->name('RKMAPIabsensi');
    Route::get('getRKMRegist', [App\Http\Controllers\Api\RKMController::class, 'getRKMRegist'])->name('getRKMRegist');
    Route::get('getRKMDetail', [App\Http\Controllers\Api\RKMController::class, 'getRKMDetail'])->name('getRKMDetail');
    Route::get('getRKMDetailGroup', [App\Http\Controllers\Api\RKMController::class, 'getRKMDetailGroup'])->name('getRKMDetailGroup');
    Route::get('registrasi/list/{id_peserta}', [App\Http\Controllers\Api\PesertaController::class, 'listMateri'])->name('listMateri');
    Route::get('getRKMSouvenir', [App\Http\Controllers\Api\RKMController::class, 'getRKMSouvenir'])->name('getRKMSouvenir');
    Route::get('getFeedbacks', [App\Http\Controllers\Api\apiController::class, 'getFeedbacks'])->name('getFeedbacks');
    Route::get('getMateri', [App\Http\Controllers\Api\apiController::class, 'getMateri'])->name('getMateri');
    Route::get('getUserall', [App\Http\Controllers\Api\apiController::class, 'getUserall'])->name('getUserall');
    Route::get('getUserProject', [App\Http\Controllers\Api\apiController::class, 'getUserProject'])->name('getUserProject');
    Route::get('getJabatan', [App\Http\Controllers\Api\apiController::class, 'getJabatan'])->name('getJabatan');
    Route::get('getMateris', [App\Http\Controllers\Api\apiController::class, 'getMateris'])->name('getMateris');
    Route::get('getRegistrasi', [App\Http\Controllers\Api\apiController::class, 'getRegistrasi'])->name('getRegistrasi');
    Route::get('getInventaris', [App\Http\Controllers\Api\apiController::class, 'getInventaris'])->name('getInventaris');
    Route::get('getDBKlien', [App\Http\Controllers\Api\apiController::class, 'getDBKlien'])->name('getDBKlien');

    Route::get('/dashboard/csat-instruktur', [apiController::class, 'CSATinstruktur'])->name('CSATinstruktur');
    Route::get('/dashboard/aktivitas-instruktur', [apiController::class, 'AktivitasInstruktur'])->name('AktivitasInstruktur');
    Route::get('/dashboard/rekomendasi-materi', [apiController::class, 'RekomendasiMateri'])->name('RekomendasiMateri');

    Route::get('/feedback-instruktur/{year}/{type?}/{period?}', [FeedbackInstukturController::class, 'getDataFeedbackInstruktur']);
    Route::get('/feedback-instruktur/detail/{kode_karyawan}/{peran}/{year}/{type}/{period?}', [FeedbackInstukturController::class, 'getDetailRkmInstruktur']);

    Route::get('perusahaan', [App\Http\Controllers\Api\PerusahaanController::class, 'getPerusahaan'])->name('getPerusahaan');
    Route::get('cek-peserta', [App\Http\Controllers\Api\PesertaController::class, 'cekPeserta'])->name('cekPeserta');
    Route::get('/moodle-grades-sharingknowledge', [MoodleApiController::class, 'fetchGradesSharingKnowledge']);
    Route::post('/create/ticket', [TicketController::class, 'store']);
});

// Admin / Development-only Telegram webhook setup (POST + CSRF)
Route::middleware(array_merge($statefulOrSanctumAuth, ['permission:Akses Development']))
    ->post('/telegram/setwebhook', [TelegramController::class, 'setWebhook'])
    ->name('telegram.setwebhook');

// =========================================================================
// WebsiteInix -> INIXCOFFEE Scoped M2M API (Fail-Closed Token Auth)
// =========================================================================
Route::withoutMiddleware([ThrottleRequests::class . ':api'])
    ->middleware([VerifyExternalWebApi::class, 'throttle:api-website'])
    ->group(function () {
        Route::get('jadwalRKM/data', [App\Http\Controllers\Api\RKMController::class, 'jadwalRKM'])->name('jadwalRKM.data');

        // Legacy/deprecated read endpoints dikunci di bawah scope WebsiteInix agar tidak terekspos publik
        Route::get('upcomingRKM', [App\Http\Controllers\Api\apiController::class, 'UpcomingRKM'])->name('UpcomingRKM');
        Route::get('jadwalRKM', [App\Http\Controllers\Api\apiController::class, 'jadwalRKM'])->name('jadwalRKM');
        Route::get('materiinix', [App\Http\Controllers\Api\apiController::class, 'getMateriInix'])->name('materiinix');
        Route::get('materiinix/{id}', [App\Http\Controllers\Api\apiController::class, 'getMateriInixByID'])->name('materiinixID');

        Route::middleware('throttle:60,1')->group(function () {
            Route::post('/contact/web', [ContactwebController::class, 'store'])->name('ContactWeb');
            Route::post('/requestPenawaran', [App\Http\Controllers\Api\PaymentSuccesController::class, 'requestPenawaran'])->name('requestPenawaran');
        });

        // Legacy relay endpoint dikunci fail-closed agar tidak bisa diakses tanpa autentikasi
        Route::post('/koordinasi-ob/updateFromTelegram', [KoordinasiOfficeBoyController::class, 'updateFromTelegram']);
    });

// Endpoint mutasi pembayaran: fail-closed token + optional HMAC-SHA256 & timestamp anti-replay
Route::withoutMiddleware([ThrottleRequests::class . ':api'])
    ->middleware(['api.website:signed', 'throttle:60,1'])
    ->post('/payment', [App\Http\Controllers\Api\PaymentSuccesController::class, 'receivePayment'])
    ->name('receivePayment');

// =========================================================================
// Webhooks Langsung (Fonnte, Telegram ITSM, Koordinasi OB, Pickup Driver)
// =========================================================================
Route::match(['get', 'post'], '/webhook/fonnte', [WebhookController::class, 'handle']);
Route::post('/telegram/webhook', [TelegramController::class, 'webhook'])->name('telegram.webhook');
Route::post('/koordinasi-ob/webhook', [KoordinasiOfficeBoyController::class, 'webhook'])->name('koordinasi-ob.webhook');

Route::prefix('pickup-driver')->group(function () {
    Route::post('webhook', [PickupDriverWebhookController::class, 'handle']);
});

// =========================================================================
// INIXLATTE -> INIXCOFFEE Scoped M2M API (ApiBasicAuth - Backward Compatible)
// =========================================================================
Route::withoutMiddleware([ThrottleRequests::class . ':api'])
    ->middleware([ApiBasicAuth::class, 'throttle:api-latte'])
    ->group(function () {
        Route::get('/feedback/data', [App\Http\Controllers\Api\FeedbackAPIController::class, 'index']);
        Route::post('/feedback/cek', [App\Http\Controllers\Api\FeedbackAPIController::class, 'cekFeedback']);
        Route::post('/feedback/cek-rkm', [App\Http\Controllers\Api\FeedbackAPIController::class, 'cekFeedbackRKM']);
        Route::post('/feedback/store', [App\Http\Controllers\Api\FeedbackAPIController::class, 'store']);
        Route::post('/feedback/souvenir/store', [App\Http\Controllers\Api\FeedbackAPIController::class, 'storeSouvenir']);
        Route::get('/feedback/cek-souvenir/{id}/{ids}', [App\Http\Controllers\Api\FeedbackAPIController::class, 'cekSouvenir']);

        Route::get('/kelasBerjalan', [RegisApiController::class, 'kelasBerjalan']);
        Route::get('/cek-peserta/{id}', [RegisApiController::class, 'index']);
        Route::get('/cekPeserta', [RegisApiController::class, 'cekPeserta']);
        Route::get('/cekRKM', [RegisApiController::class, 'cekRKM']);
        Route::post('/storePeserta/{id}', [RegisApiController::class, 'store']);

        Route::post('/penilaian-exam/cek-email', [App\Http\Controllers\Api\PenilaianExamApiController::class, 'cekPesertaExam']);
        Route::post('/penilaian-exam/store', [App\Http\Controllers\Api\PenilaianExamApiController::class, 'store']);
    });
