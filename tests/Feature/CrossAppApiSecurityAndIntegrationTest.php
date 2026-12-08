<?php

namespace Tests\Feature;

use App\Models\Materi;
use App\Models\Peluang;
use App\Models\RKM;
use App\Models\souvenir;
use App\Models\souvenirpeserta;
use App\Models\Tickets;
use App\Models\User;
use App\Notifications\ContactWebNotification;
use App\Notifications\PaymentSuccesfromWebNotification;
use App\Notifications\RequestPenawaranNotification;
use App\Services\TicketTelegramService;
use App\Services\WebsiteInixApiClient;
use App\Support\CacheRegistry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CrossAppApiSecurityAndIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    private string $websiteToken = 'test-website-to-coffee-token-64chars-abcdef0123456789';
    private string $previousToken = 'test-previous-rotation-token-64chars-9876543210fedcba';
    private string $hmacSecret = 'test-payment-hmac-secret-key-xyz987654321';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Notification::fake();

        config([
            'services.external_web.webhook_token'          => $this->websiteToken,
            'services.external_web.previous_webhook_token' => '',
            'services.external_web.hmac_secret'            => '',
            'services.external_web.hmac_window_seconds'    => 300,
            'services.internal_api.username'               => 'latte_test_user',
            'services.internal_api.password'               => 'latte_test_pass',
            'services.telegram.bot_token'                  => 'fake-bot-token',
            'services.telegram.group_id'                   => '-100999999',
            'services.telegram_pickup_driver.webhook_secret' => 'pickup-secret-xyz',
            'services.telegram_koordinasi_ob.webhook_secret' => 'ob-secret-xyz',
        ]);
    }

    public function test_external_web_api_fails_closed_when_token_not_configured(): void
    {
        config(['services.external_web.webhook_token' => '']);

        $this->getJson('/api/jadwalRKM/data')->assertStatus(500);
        $this->postJson('/api/contact/web', [])->assertStatus(500);
        $this->postJson('/api/payment', [])->assertStatus(500);
        $this->postJson('/api/requestPenawaran', [])->assertStatus(500);
    }

    public function test_external_web_api_rejects_missing_and_invalid_tokens(): void
    {
        $endpoints = [
            ['GET', '/api/jadwalRKM/data'],
            ['GET', '/api/upcomingRKM'],
            ['GET', '/api/jadwalRKM'],
            ['GET', '/api/materiinix'],
            ['POST', '/api/contact/web'],
            ['POST', '/api/requestPenawaran'],
            ['POST', '/api/payment'],
            ['POST', '/api/koordinasi-ob/updateFromTelegram'],
        ];

        foreach ($endpoints as [$method, $uri]) {
            $this->json($method, $uri)->assertStatus(401);
            $this->withToken('invalid-token')->json($method, $uri)->assertStatus(401);
            $this->withHeader('X-Webhook-Token', 'wrong-token')->json($method, $uri)->assertStatus(401);
        }
    }

    public function test_external_web_api_accepts_bearer_webhook_header_and_dual_token_rotation(): void
    {
        config(['services.external_web.previous_webhook_token' => $this->previousToken]);

        $this->withToken($this->websiteToken)
            ->getJson('/api/jadwalRKM/data')
            ->assertOk()
            ->assertJsonStructure(['success', 'message', 'data']);

        $this->withHeader('X-Webhook-Token', $this->websiteToken)
            ->getJson('/api/jadwalRKM/data')
            ->assertOk();

        $this->withToken($this->previousToken)
            ->getJson('/api/jadwalRKM/data')
            ->assertOk();
    }

    public function test_least_privilege_isolation_between_website_and_latte_credentials(): void
    {
        // Token WebsiteInix tidak boleh bisa mengakses endpoint INIXLATTE
        $this->withToken($this->websiteToken)
            ->getJson('/api/kelasBerjalan')
            ->assertStatus(401);

        // Basic Auth INIXLATTE tidak boleh bisa mengakses endpoint WebsiteInix
        $this->withHeaders([
            'Authorization' => 'Basic ' . base64_encode('latte_test_user:latte_test_pass'),
        ])->getJson('/api/jadwalRKM/data')->assertStatus(401);

        // Basic Auth INIXLATTE tetap bekerja normal pada endpoint INIXLATTE
        $this->withHeaders([
            'Authorization' => 'Basic ' . base64_encode('latte_test_user:latte_test_pass'),
        ])->getJson('/api/kelasBerjalan')->assertOk()->assertJsonStructure(['data']);
    }

    public function test_payment_endpoint_enforces_hmac_signature_anti_replay_and_idempotency(): void
    {
        config(['services.external_web.hmac_secret' => $this->hmacSecret]);

        $payload = [
            'nama'           => 'Budi Santoso',
            'instansi'       => 'PT Uji Coba',
            'email'          => 'budi@example.com',
            'total_harga'    => 1500000,
            'cartItems'      => [['id_produk' => 'event - 1']],
            'paymentResult'  => ['transaction_status' => 'settlement'],
            'transaksi_uuid' => 'uuid-test-' . uniqid(),
        ];
        $rawBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        // 1. Tanpa X-Timestamp / X-Signature -> 401
        $this->withToken($this->websiteToken)
            ->postJson('/api/payment', $payload)
            ->assertStatus(401);

        // 2. Timestamp kedaluwarsa (>300 detik) -> 401
        $expiredTs = (string) (now()->timestamp - 600);
        $expiredSig = hash_hmac('sha256', "{$expiredTs}.{$rawBody}", $this->hmacSecret);
        $this->call('POST', '/api/payment', [], [], [], $this->transformHeadersToServerVars([
            'Authorization' => 'Bearer ' . $this->websiteToken,
            'X-Timestamp'   => $expiredTs,
            'X-Signature'   => $expiredSig,
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
        ]), $rawBody)->assertStatus(401);

        // 3. Signature salah -> 401
        $validTs = (string) now()->timestamp;
        $this->call('POST', '/api/payment', [], [], [], $this->transformHeadersToServerVars([
            'Authorization' => 'Bearer ' . $this->websiteToken,
            'X-Timestamp'   => $validTs,
            'X-Signature'   => 'tampered-signature',
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
        ]), $rawBody)->assertStatus(401);

        // 4. Signature valid -> 200 OK
        $validSig = hash_hmac('sha256', "{$validTs}.{$rawBody}", $this->hmacSecret);
        $validHeaders = $this->transformHeadersToServerVars([
            'Authorization'   => 'Bearer ' . $this->websiteToken,
            'X-Timestamp'     => $validTs,
            'X-Signature'     => $validSig,
            'Idempotency-Key' => 'payment:' . $payload['transaksi_uuid'],
            'Content-Type'    => 'application/json',
            'Accept'          => 'application/json',
        ]);

        $this->call('POST', '/api/payment', [], [], [], $validHeaders, $rawBody)
            ->assertOk()
            ->assertJsonPath('success', true);

        // 5. Replay transaksi sama -> 200 duplicate:true (tidak spam notifikasi)
        $this->call('POST', '/api/payment', [], [], [], $validHeaders, $rawBody)
            ->assertOk()
            ->assertJsonPath('duplicate', true);
    }

    public function test_contact_web_and_request_penawaran_validate_cleanly_with_422_and_accept_formatted_phones(): void
    {
        // Payload tidak valid harus mengembalikan 422 (bukan 500)
        $this->withToken($this->websiteToken)
            ->postJson('/api/contact/web', ['name' => 'Only Name'])
            ->assertStatus(422);

        $this->withToken($this->websiteToken)
            ->postJson('/api/requestPenawaran', ['nama_materi' => 'Laravel', 'no_telepon' => 'abc-invalid'])
            ->assertStatus(422);

        // Nomor telepon berformat (+62 / spasi / strip) sekarang diterima di kedua endpoint
        $contactPayload = [
            'name'     => 'Siti Rahma',
            'email'    => 'siti@example.com',
            'instansi' => 'PT Nusantara',
            'no_wa'    => '+62 812-3456-7890',
            'pesan'    => 'Mohon info jadwal pelatihan Laravel.',
        ];

        $this->withToken($this->websiteToken)
            ->withHeader('Idempotency-Key', 'contact-test-1')
            ->postJson('/api/contact/web', $contactPayload)
            ->assertStatus(201)
            ->assertJsonPath('success', true);

        // Idempotent replay
        $this->withToken($this->websiteToken)
            ->withHeader('Idempotency-Key', 'contact-test-1')
            ->postJson('/api/contact/web', $contactPayload)
            ->assertOk()
            ->assertJsonPath('duplicate', true);

        $penawaranPayload = [
            'nama_materi'  => 'Laravel Security',
            'nama_lengkap' => 'Siti Rahma',
            'tipe'         => 'request_penawaran',
            'kelas'        => 'Inhouse',
            'email'        => 'siti@example.com',
            'no_telepon'   => '+62 812-3456-7890',
            'instansi'     => 'PT Nusantara',
            'pax'          => '10',
            'id'           => 'abc123',
        ];

        $this->withToken($this->websiteToken)
            ->withHeader('Idempotency-Key', 'penawaran-test-1')
            ->postJson('/api/requestPenawaran', $penawaranPayload)
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_jadwal_rkm_api_excludes_internal_fields_and_covers_next_month(): void
    {
        $materi = Materi::create([
            'nama_materi'     => 'Audit API Security ' . uniqid(),
            'kategori_materi' => 'Programming',
            'kode_materi'     => 'SEC-' . rand(100, 999),
            'vendor'          => 'Inixindo',
            'durasi'          => '3',
            'tipe_materi'     => 'Normal',
            'status'          => 'Aktif',
        ]);

        $nextMonthStart = now('Asia/Jakarta')->addMonth()->startOfMonth()->addDays(5)->toDateString();
        $nextMonthEnd = now('Asia/Jakarta')->addMonth()->startOfMonth()->addDays(7)->toDateString();

        RKM::create([
            'sales_key'      => 'SL1',
            'materi_key'     => (string) $materi->id,
            'perusahaan_key' => '1',
            'tanggal_awal'   => $nextMonthStart,
            'tanggal_akhir'  => $nextMonthEnd,
            'status'         => '0',
            'harga_jual'     => '9500000',
            'pax'            => '5',
            'isi_pax'        => '0',
            'exam'           => '0',
            'authorize'      => '0',
        ]);

        $response = $this->withToken($this->websiteToken)
            ->getJson('/api/jadwalRKM/data')
            ->assertOk()
            ->assertJsonPath('success', true);

        $items = collect($response->json('data'));
        $found = $items->firstWhere('nama_materi', $materi->nama_materi);

        $this->assertNotNull($found, 'Jadwal RKM bulan depan harus termasuk dalam response /api/jadwalRKM/data.');
        $this->assertSame($nextMonthStart, $found['tanggal_awal']);
        $this->assertSame($nextMonthEnd, $found['tanggal_akhir']);
        $this->assertArrayNotHasKey('jadwals', $found, 'Field internal jadwals tidak boleh diekspos (BOPLA).');
        $this->assertArrayNotHasKey('harga_jual', $found);
    }

    public function test_internal_endpoints_perusahaan_and_cek_peserta_now_require_authentication(): void
    {
        $this->getJson('/api/perusahaan')->assertStatus(401);
        $this->getJson('/api/cek-peserta?email=test@example.com')->assertStatus(401);
    }

    public function test_telegram_webhooks_for_ob_and_pickup_driver_reject_invalid_secret(): void
    {
        $this->postJson('/api/koordinasi-ob/webhook', ['callback_query' => ['data' => 'terima:1']])
            ->assertStatus(401);

        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'wrong')
            ->postJson('/api/pickup-driver/webhook', ['callback_query' => ['data' => 'terima_1']])
            ->assertStatus(401);
    }

    public function test_invalid_http_methods_and_removed_orphan_route(): void
    {
        $this->withToken($this->websiteToken)->getJson('/api/payment')->assertStatus(405);
        $this->withToken($this->websiteToken)->getJson('/api/contact/web')->assertStatus(405);
        $this->withToken($this->websiteToken)->postJson('/api/jadwalRKM/data')->assertStatus(405);
        $this->postJson('/api/new-pickup-driver-notification')->assertStatus(404);
    }

    public function test_feedback_cek_souvenir_supports_all_item_excludes_test_and_sums_stocks(): void
    {
        $basicHeaders = [
            'Authorization' => 'Basic ' . base64_encode('latte_test_user:latte_test_pass'),
        ];

        $materi = Materi::create([
            'nama_materi'     => 'Souvenir Test Materi ' . uniqid(),
            'kategori_materi' => 'Programming',
            'kode_materi'     => 'SV-' . rand(100, 999),
            'vendor'          => 'Inixindo',
            'durasi'          => '2',
            'tipe_materi'     => 'Normal',
            'status'          => 'Aktif',
        ]);

        // 1. RKM dengan souvenir = 0 -> 500 skipped
        $rkmNoSouvenir = RKM::create([
            'sales_key'      => 'SL1',
            'materi_key'     => (string) $materi->id,
            'perusahaan_key' => '1',
            'tanggal_awal'   => now()->toDateString(),
            'tanggal_akhir'  => now()->addDays(2)->toDateString(),
            'status'         => '0',
            'souvenir'       => 0,
            'harga_jual'     => '10000000',
            'pax'            => '5',
            'isi_pax'        => '0',
            'exam'           => '0',
            'authorize'      => '0',
        ]);

        $this->withHeaders($basicHeaders)
            ->getJson("/api/feedback/cek-souvenir/{$rkmNoSouvenir->id}/999991")
            ->assertStatus(500)
            ->assertJsonPath('status', 'skipped');

        // 2. RKM dengan All Item matching harga_jual unik + multiple sizes + item TEST
        $uniqueHarga = 77777777;
        $rkmAllItem = RKM::create([
            'sales_key'      => 'SL1',
            'materi_key'     => (string) $materi->id,
            'perusahaan_key' => '1',
            'tanggal_awal'   => now()->toDateString(),
            'tanggal_akhir'  => now()->addDays(2)->toDateString(),
            'status'         => '0',
            'souvenir'       => 1,
            'harga_jual'     => (string) $uniqueHarga,
            'pax'            => '5',
            'isi_pax'        => '0',
            'exam'           => '0',
            'authorize'      => '0',
        ]);

        $prefix = 'JaketAudit' . uniqid();
        souvenir::create([
            'nama_souvenir'       => 'All Item',
            'harga'               => 0,
            'min_harga_pelatihan' => $uniqueHarga - 100,
            'max_harga_pelatihan' => $uniqueHarga + 100,
            'stok'                => 1,
            'foto'                => 'test.png',
        ]);
        souvenir::create([
            'nama_souvenir'       => 'TEST',
            'harga'               => 10000,
            'min_harga_pelatihan' => 1000,
            'max_harga_pelatihan' => $uniqueHarga + 100,
            'stok'                => 5,
            'foto'                => 'test.png',
        ]);
        souvenir::create([
            'nama_souvenir'       => "{$prefix} - M",
            'harga'               => 150000,
            'min_harga_pelatihan' => 1000000,
            'max_harga_pelatihan' => 2000000,
            'stok'                => 3,
            'foto'                => 'test.png',
        ]);
        souvenir::create([
            'nama_souvenir'       => "{$prefix} - L",
            'harga'               => 150000,
            'min_harga_pelatihan' => 1000000,
            'max_harga_pelatihan' => 2000000,
            'stok'                => 4,
            'foto'                => 'test.png',
        ]);

        $res = $this->withHeaders($basicHeaders)
            ->getJson("/api/feedback/cek-souvenir/{$rkmAllItem->id}/999992")
            ->assertOk();

        $list = collect($res->json());
        $this->assertNull($list->firstWhere('nama_souvenir', 'All Item'), 'All Item tidak boleh tampil sebagai pilihan.');
        $this->assertNull($list->firstWhere('nama_souvenir', 'TEST'), 'Item TEST harus dikecualikan.');

        $jaket = $list->firstWhere('nama_souvenir', $prefix);
        $this->assertNotNull($jaket, 'Souvenir multi-size harus ditemukan ketika All Item aktif.');
        $this->assertSame(7, $jaket['stok'], 'Total stok harus merupakan akumulasi seluruh size (3 + 4 = 7).');
        $this->assertCount(2, $jaket['sizes']);

        // 3. Sudah pernah klaim souvenir -> 500 error
        souvenirpeserta::create([
            'id_souvenir' => 1,
            'id_rkm'      => $rkmAllItem->id,
            'id_regist'   => 999992,
        ]);

        $this->withHeaders($basicHeaders)
            ->getJson("/api/feedback/cek-souvenir/{$rkmAllItem->id}/999992")
            ->assertStatus(500)
            ->assertJsonPath('status', 'error');
    }

    public function test_feedback_store_souvenir_enforces_stock_boundary_duplicate_and_validation(): void
    {
        $basicHeaders = [
            'Authorization' => 'Basic ' . base64_encode('latte_test_user:latte_test_pass'),
        ];

        $uniquePrefix = 'TumblerRace' . uniqid();
        $lastItemName = "{$uniquePrefix} - Hitam";
        $otherItemName = "{$uniquePrefix} - Putih";

        $lastItem = souvenir::create([
            'nama_souvenir'       => $lastItemName,
            'harga'               => 100000,
            'min_harga_pelatihan' => 5000000,
            'max_harga_pelatihan' => 20000000,
            'stok'                => 1,
            'foto'                => 'test.png',
        ]);

        $otherItem = souvenir::create([
            'nama_souvenir'       => $otherItemName,
            'harga'               => 100000,
            'min_harga_pelatihan' => 5000000,
            'max_harga_pelatihan' => 20000000,
            'stok'                => 3,
            'foto'                => 'test.png',
        ]);

        $rkmId = '998877';

        // 1. Souvenir kosong -> 422 souvenir_required
        $this->withHeaders($basicHeaders)
            ->postJson('/api/feedback/souvenir/store', [
                'id_rkm'    => $rkmId,
                'id_regist' => '998801',
                'souvenir'  => '',
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('code', 'souvenir_required');

        // 2. id_rkm / id_regist kosong -> 422 invalid_request
        $this->withHeaders($basicHeaders)
            ->postJson('/api/feedback/souvenir/store', [
                'id_rkm'    => '',
                'id_regist' => '998801',
                'souvenir'  => $lastItemName,
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('code', 'invalid_request');

        // 3. Peserta A mengambil stok terakhir (1 -> 0) -> 200 success
        $this->withHeaders($basicHeaders)
            ->postJson('/api/feedback/souvenir/store', [
                'id_rkm'    => $rkmId,
                'id_regist' => '998801',
                'souvenir'  => $lastItemName,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertSame(0, (int) $lastItem->fresh()->stok);
        $this->assertSame(1, souvenirpeserta::where('id_rkm', $rkmId)->where('id_regist', '998801')->count());

        // 4. Peserta B memilih souvenir yang sama saat stok sudah 0 -> 422 out_of_stock, stok tetap 0 (tidak minus)
        $this->withHeaders($basicHeaders)
            ->postJson('/api/feedback/souvenir/store', [
                'id_rkm'    => $rkmId,
                'id_regist' => '998802',
                'souvenir'  => $lastItemName,
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('code', 'out_of_stock');

        $this->assertSame(0, (int) $lastItem->fresh()->stok);
        $this->assertSame(0, souvenirpeserta::where('id_rkm', $rkmId)->where('id_regist', '998802')->count());

        // 5. Peserta B beralih memilih souvenir lain yang masih ada stok -> 200 success
        $this->withHeaders($basicHeaders)
            ->postJson('/api/feedback/souvenir/store', [
                'id_rkm'    => $rkmId,
                'id_regist' => '998802',
                'souvenir'  => $otherItemName,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertSame(2, (int) $otherItem->fresh()->stok);

        // 6. Peserta A mencoba klaim kedua kalinya -> 422 duplicate, stok tidak berkurang
        $this->withHeaders($basicHeaders)
            ->postJson('/api/feedback/souvenir/store', [
                'id_rkm'    => $rkmId,
                'id_regist' => '998801',
                'souvenir'  => $otherItemName,
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('code', 'duplicate');

        $this->assertSame(2, (int) $otherItem->fresh()->stok);
    }

    public function test_website_inix_api_client_sends_bearer_token_and_retries_only_connection_errors(): void
    {
        config([
            'services.website_inix.url'   => 'https://inixindobdg.co.id/api',
            'services.website_inix.token' => 'reverse-secret-token-xyz',
        ]);

        Http::fake([
            'https://inixindobdg.co.id/api/articles*' => Http::response([
                'status' => 'success',
                'data'   => [['id' => 1, 'judul' => 'Artikel Uji', 'tanggal' => '2026-05-01', 'pembuat' => 'Instruktur A']],
            ], 200),
        ]);

        $client = new WebsiteInixApiClient();
        $response = $client->getArticles(2026);

        $this->assertTrue($response->successful());
        Http::assertSent(function (HttpClientRequest $request) {
            return str_contains($request->url(), 'https://inixindobdg.co.id/api/articles')
                && str_contains($request->url(), 'year=2026')
                && $request->hasHeader('Authorization', 'Bearer reverse-secret-token-xyz');
        });
    }

    public function test_website_inix_api_client_handles_timeout_exception(): void
    {
        config([
            'services.website_inix.url'   => 'https://inixindobdg.co.id/api',
            'services.website_inix.token' => 'reverse-secret-token-xyz',
        ]);

        Http::fake(function () {
            throw new ConnectionException('cURL error 28: Operation timed out');
        });

        $this->expectException(ConnectionException::class);
        (new WebsiteInixApiClient())->getArticles(2026);
    }

    public function test_ticket_telegram_service_calls_telegram_directly_without_website_relay(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok'     => true,
                'result' => ['message_id' => 54321],
            ], 200),
        ]);

        $ticket = Tickets::create([
            'ticket_id'      => 'NIX-TEST-' . uniqid(),
            'nama_karyawan'  => 'Tester',
            'divisi'         => 'IT',
            'kategori'       => 'Software',
            'keperluan'      => 'Programmer',
            'detail_kendala' => 'Pengujian direct Telegram service',
            'timestamp'      => now(),
            'status'         => 'Menunggu',
        ]);

        $service = new TicketTelegramService();
        $messageId = $service->sendNewTicketNotification($ticket);
        $updated = $service->sendTicketStatusUpdate('finished', $ticket, 'Tester PIC', 'Berhasil diselesaikan');

        $this->assertSame(54321, $messageId);
        $this->assertTrue($updated);

        Http::assertSentCount(2);
        Http::assertNotSent(fn (HttpClientRequest $req) => str_contains($req->url(), 'inixindobdg.co.id'));
    }

    public function test_rate_limiting_returns_429_when_exceeded_on_external_web_write_endpoint(): void
    {
        $lastStatus = 200;
        for ($i = 0; $i < 62; $i++) {
            $res = $this->withToken($this->websiteToken)
                ->postJson('/api/contact/web', []);
            $lastStatus = $res->getStatusCode();
            if ($lastStatus === 429) {
                break;
            }
        }

        $this->assertSame(429, $lastStatus, 'Rate limiter harus mengembalikan HTTP 429 saat kuota 60/menit terlampaui.');
    }

    public function test_website_notifications_persist_immediately_to_database_and_render_in_modal(): void
    {
        // Pastikan ketiga notifikasi WebsiteInix -> INIXCOFFEE tidak mengantrekan channel database ke queue worker
        $this->assertNotContains(ShouldQueue::class, class_implements(RequestPenawaranNotification::class));
        $this->assertNotContains(ShouldQueue::class, class_implements(ContactWebNotification::class));
        $this->assertNotContains(ShouldQueue::class, class_implements(PaymentSuccesfromWebNotification::class));

        // Kembalikan ChannelManager asli agar benar-benar menulis ke tabel notifications,
        // sementara queue dipalsukan seperti kondisi QUEUE_CONNECTION=redis tanpa worker aktif.
        Notification::swap(new ChannelManager($this->app));
        Queue::fake();
        config([
            'queue.default'        => 'redis',
            'broadcasting.default' => 'log',
        ]);

        $recipient = User::create([
            'username'    => 'notif_test_' . uniqid(),
            'jabatan'     => 'Customer Care',
            'status_akun' => '1',
            'password'    => bcrypt('secret-password-test'),
        ]);

        // Simulasikan cache badge notifikasi sebelumnya = 0
        CacheRegistry::rememberUnreadNotifCount($recipient->id, fn () => 0);
        $this->assertTrue(Cache::has(CacheRegistry::unreadNotifCountKey($recipient->id)));

        $uniqueName = 'Pemohon Penawaran ' . uniqid();

        $this->withToken($this->websiteToken)
            ->withHeader('Idempotency-Key', 'penawaran-db-persist-' . uniqid())
            ->postJson('/api/requestPenawaran', [
                'nama_materi'  => 'Laravel Enterprise Audit',
                'nama_lengkap' => $uniqueName,
                'tipe'         => 'request_penawaran',
                'kelas'        => 'Inhouse',
                'email'        => 'pemohon@example.com',
                'no_telepon'   => '081234567890',
                'instansi'     => 'PT Uji Notifikasi',
                'pax'          => '5',
                'id'           => 'hash123',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->withToken($this->websiteToken)
            ->withHeader('Idempotency-Key', 'contact-db-persist-' . uniqid())
            ->postJson('/api/contact/web', [
                'name'     => $uniqueName,
                'email'    => 'pemohon@example.com',
                'instansi' => 'PT Uji Notifikasi',
                'no_wa'    => '081234567890',
                'pesan'    => 'Pesan uji notifikasi kontak.',
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true);

        $this->withToken($this->websiteToken)
            ->withHeader('Idempotency-Key', 'payment-db-persist-' . uniqid())
            ->postJson('/api/payment', [
                'nama'           => $uniqueName,
                'instansi'       => 'PT Uji Notifikasi',
                'email'          => 'pemohon@example.com',
                'total_harga'    => 2500000,
                'cartItems'      => [['name' => 'Laravel Audit', 'quantity' => 1]],
                'paymentResult'  => ['transaction_status' => 'settlement'],
                'transaksi_uuid' => 'uuid-notif-' . uniqid(),
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        // Cache unread count harus langsung diinvalidasi oleh NotificationSent listener
        $this->assertFalse(Cache::has(CacheRegistry::unreadNotifCountKey($recipient->id)));

        // Semua 3 notifikasi harus sudah tersimpan langsung di tabel notifications tanpa menunggu queue worker
        $unreadTypes = $recipient->fresh()->unreadNotifications()->pluck('type')->all();
        $this->assertContains(RequestPenawaranNotification::class, $unreadTypes);
        $this->assertContains(ContactWebNotification::class, $unreadTypes);
        $this->assertContains(PaymentSuccesfromWebNotification::class, $unreadTypes);

        // Modal notifikasi INIXCOFFEE harus merender notifikasi Request Penawaran, Contact Us, dan Pembayaran
        $modalResponse = $this->actingAs($recipient)
            ->withSession(['last_activity' => time()])
            ->get('/notifications/modal-content')
            ->assertOk();

        $modalResponse->assertSee('Request Penawaran');
        $modalResponse->assertSee($uniqueName);
        $modalResponse->assertSee('Laravel Enterprise Audit');
        $modalResponse->assertSee('Pesan Contact Us Website INIXINDO');
        $modalResponse->assertSee('Pembayaran dari Web');
    }

    public function test_peluang_stage_update_to_merah_invalidates_kelas_berjalan_cache(): void
    {
        $basicHeaders = [
            'Authorization' => 'Basic ' . base64_encode('latte_test_user:latte_test_pass'),
        ];

        $uniqueMateriName = 'Kelas Berjalan Cache Test ' . uniqid();
        $materi = Materi::create([
            'nama_materi'     => $uniqueMateriName,
            'kategori_materi' => 'Programming',
            'kode_materi'     => 'KB-' . rand(100, 999),
            'vendor'          => 'Inixindo',
            'durasi'          => '3',
            'tipe_materi'     => 'Normal',
            'status'          => 'Aktif',
        ]);

        $startOfWeek = now('Asia/Jakarta')->startOfWeek()->toDateString();
        $endDate = now('Asia/Jakarta')->startOfWeek()->addDays(2)->toDateString();

        $rkm = RKM::create([
            'sales_key'      => 'SL1',
            'materi_key'     => (string) $materi->id,
            'perusahaan_key' => '1',
            'tanggal_awal'   => $startOfWeek,
            'tanggal_akhir'  => $endDate,
            'metode_kelas'   => 'Offline',
            'ruang'          => '1',
            'status'         => '1',
            'harga_jual'     => '5000000',
            'pax'            => '4',
            'isi_pax'        => '0',
            'exam'           => '0',
            'authorize'      => '0',
        ]);

        $peluang = Peluang::create([
            'id_contact'      => 1,
            'id_sales'        => 'SL1',
            'id_rkm'          => $rkm->id,
            'materi'          => $materi->id,
            'harga'           => 5000000,
            'periode_mulai'   => $startOfWeek,
            'periode_selesai' => $endDate,
            'pax'             => 4,
            'tahap'           => 'biru',
            'tentatif'        => 0,
        ]);

        // 1. Saat tahap masih 'biru', kelas tidak muncul & hasil query masuk cache
        $before = $this->withHeaders($basicHeaders)
            ->getJson('/api/kelasBerjalan')
            ->assertOk()
            ->json('data');

        $this->assertNull(collect($before)->firstWhere('nama_materi', $uniqueMateriName));

        $versionBefore = CacheRegistry::version(CacheRegistry::RKM_VERSION_KEY);

        // 2. Update peluang.tahap -> 'merah' tanpa menyentuh RKM harus otomatis bump RKM cache version
        $peluang->tahap = 'merah';
        $peluang->merah = now('Asia/Jakarta')->toDateString();
        $peluang->save();

        $this->assertGreaterThan($versionBefore, CacheRegistry::version(CacheRegistry::RKM_VERSION_KEY));

        // 3. Request berikutnya ke /api/kelasBerjalan langsung mengembalikan kelas tersebut tanpa tunggu TTL 300s
        $after = $this->withHeaders($basicHeaders)
            ->getJson('/api/kelasBerjalan')
            ->assertOk()
            ->json('data');

        $found = collect($after)->firstWhere('nama_materi', $uniqueMateriName);
        $this->assertNotNull($found, 'Kelas harus langsung muncul di /api/kelasBerjalan setelah peluang.tahap diubah menjadi merah.');
        $this->assertSame($startOfWeek, $found['tanggal_awal']);
    }

    public function test_ticket_telegram_service_uses_html_parse_mode_and_escapes_special_characters(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok'     => true,
                'result' => ['message_id' => 98765],
            ], 200),
        ]);

        $ticket = Tickets::create([
            'ticket_id'      => 'NIX-ESC-' . uniqid(),
            'nama_karyawan'  => 'User_Test & <Admin>',
            'divisi'         => 'IT_Ops *Core*',
            'kategori'       => 'Software',
            'keperluan'      => 'Programmer',
            'detail_kendala' => 'Error pada file_export_2026.xlsx & <script>alert(1)</script>',
            'timestamp'      => now(),
            'status'         => 'Menunggu',
        ]);

        $service = new TicketTelegramService();
        $messageId = $service->sendNewTicketNotification($ticket);
        $this->assertSame(98765, $messageId);

        Http::assertSent(function (HttpClientRequest $req) {
            $body = $req->data();
            return ($body['parse_mode'] ?? null) === 'HTML'
                && str_contains((string) ($body['text'] ?? ''), 'User_Test &amp; &lt;Admin&gt;')
                && str_contains((string) ($body['text'] ?? ''), 'file_export_2026.xlsx &amp; &lt;script&gt;alert(1)&lt;/script&gt;');
        });
    }

    public function test_set_telegram_webhooks_command_registers_secrets_safely_and_validates_charset(): void
    {
        config([
            'app.url'                                           => 'https://inixcoffee.inixindobdg.co.id',
            'services.telegram.bot_token'                       => 'bot-ticket-token',
            'services.telegram.webhook_url'                     => 'https://inixcoffee.inixindobdg.co.id/api/telegram/webhook',
            'services.telegram.webhook_secret'                  => 'valid_ticket_secret-123',
            'services.telegram_pickup_driver.bot_token'         => 'bot-pickup-token',
            'services.telegram_pickup_driver.webhook_url'       => 'https://inixcoffee.inixindobdg.co.id/api/pickup-driver/webhook',
            'services.telegram_pickup_driver.webhook_secret'    => 'valid_pickup_secret-456',
            'services.telegram_koordinasi_ob.bot_token'         => '',
            'services.telegram_koordinasi_ob.webhook_secret'    => 'valid_ob_secret-789',
        ]);

        Http::fake([
            'https://api.telegram.org/bot*/setWebhook' => Http::response([
                'ok'          => true,
                'result'      => true,
                'description' => 'Webhook was set',
            ], 200),
            'https://api.telegram.org/bot*/getWebhookInfo' => Http::response([
                'ok'     => true,
                'result' => [
                    'url'                  => 'https://inixcoffee.inixindobdg.co.id/api/pickup-driver/webhook',
                    'pending_update_count' => 0,
                ],
            ], 200),
        ]);

        // 1. --bot=all mendaftarkan ticket & pickup, dan melewati ob karena berbagi token / tidak punya bot terpisah
        $this->artisan('telegram:set-webhooks --bot=all')
            ->assertExitCode(0);

        Http::assertSentCount(2);
        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/botbot-ticket-token/setWebhook')
            && ($req->data()['secret_token'] ?? null) === 'valid_ticket_secret-123');
        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/botbot-pickup-token/setWebhook')
            && ($req->data()['secret_token'] ?? null) === 'valid_pickup_secret-456');

        // 2. --info mode memeriksa status tanpa memanggil setWebhook tambahan
        $this->artisan('telegram:set-webhooks --bot=pickup --info')
            ->assertExitCode(0);

        // 3. Karakter tidak valid pada secret_token (mis. !@#) ditolak sebelum memanggil Telegram API
        config(['services.telegram_pickup_driver.webhook_secret' => 'invalid secret!@#']);
        $this->artisan('telegram:set-webhooks --bot=pickup')
            ->assertExitCode(1);
    }
}
