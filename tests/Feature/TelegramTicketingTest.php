<?php

namespace Tests\Feature;

use App\Models\karyawan;
use App\Models\RegistryFeature;
use App\Models\Tickets;
use App\Models\User;
use App\Services\TicketPicResolver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class TelegramTicketingTest extends TestCase
{
    use DatabaseTransactions;

    private string $webhookSecret = 'test_telegram_secret_token_123';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.bot_token'      => 'fake-ticket-bot-token',
            'services.telegram.group_id'       => '-100999888',
            'services.telegram.webhook_secret' => $this->webhookSecret,
            'services.telegram.webhook_url'    => '',
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok'     => true,
                'result' => ['message_id' => 77701],
            ], 200),
        ]);
    }

    private function postWebhook(array $payload, ?string $secret = null)
    {
        $secretToUse = $secret ?? $this->webhookSecret;

        return $this->withHeader('X-Telegram-Bot-Api-Secret-Token', $secretToUse)
            ->postJson('/api/telegram/webhook', $payload);
    }

    private function createTicket(string $ticketId, array $overrides = []): Tickets
    {
        return Tickets::create(array_merge([
            'ticket_id'      => $ticketId,
            'nama_karyawan'  => 'Telegram Test User',
            'divisi'         => 'IT',
            'kategori'       => 'Hardware',
            'keperluan'      => 'Technical Support',
            'detail_kendala' => 'Test ticket from Telegram',
            'timestamp'      => now(),
            'status'         => 'Menunggu',
        ], $overrides));
    }

    public function test_telegram_webhook_rejects_invalid_secret(): void
    {
        $this->postWebhook(['message' => ['text' => '/list']], 'wrong-secret')
            ->assertStatus(401);
    }

    public function test_telegram_command_accepts_ticket(): void
    {
        $ticket = $this->createTicket('TG-ACCEPT-'.uniqid());

        $response = $this->postWebhook([
            'message' => [
                'chat' => ['id' => -100999888],
                'from' => ['id' => 8019408343, 'first_name' => 'Telegram User'],
                'text' => '/terima '.$ticket->ticket_id,
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'text_processed')
            ->assertJsonPath('pic', 'Ravael')
            ->assertJsonPath('registered', true);

        $this->assertDatabaseHas('tickets', [
            'ticket_id' => $ticket->ticket_id,
            'status'    => 'Di Proses',
            'pic'       => 'Ravael',
        ]);
    }

    public function test_telegram_button_accepts_ticket_keeps_finish_buttons_and_prevents_double_accept(): void
    {
        $ticket = $this->createTicket('TG-BTN-ACC-'.uniqid(), [
            'telegram_message_id' => '55123',
        ]);

        // Klik tombol Terima oleh Stepanus (8433454495 -> kanonis 'Stefan')
        $response = $this->postWebhook([
            'callback_query' => [
                'id'      => 'cb-accept-'.uniqid(),
                'from'    => ['id' => 8433454495, 'first_name' => 'Stephan'],
                'data'    => 'accept:'.$ticket->ticket_id,
                'message' => [
                    'chat'       => ['id' => -100999888],
                    'message_id' => 55123,
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'callback_processed')
            ->assertJsonPath('pic', 'Stefan');

        $this->assertDatabaseHas('tickets', [
            'ticket_id' => $ticket->ticket_id,
            'status'    => 'Di Proses',
            'pic'       => 'Stefan',
        ]);

        // Pastikan editMessageText tetap menyertakan tombol Selesai & Tolak (tidak menghapus semua tombol)
        Http::assertSent(function (HttpClientRequest $req) use ($ticket) {
            if (!str_contains($req->url(), '/editMessageText')) {
                return false;
            }
            $data = $req->data();
            $markup = json_decode((string) ($data['reply_markup'] ?? '{}'), true);
            $buttons = collect($markup['inline_keyboard'] ?? [])->flatten(1)->pluck('callback_data')->all();

            return ($data['parse_mode'] ?? null) === 'HTML'
                && str_contains((string) ($data['text'] ?? ''), 'PIC: <b>Stefan</b>')
                && in_array("finish:{$ticket->ticket_id}", $buttons, true)
                && in_array("reject:{$ticket->ticket_id}", $buttons, true)
                && !in_array("accept:{$ticket->ticket_id}", $buttons, true);
        });

        // Klik tombol Terima kedua kalinya oleh Ardhan tidak boleh menimpa PIC 'Stefan'
        $second = $this->postWebhook([
            'callback_query' => [
                'id'      => 'cb-accept-dup-'.uniqid(),
                'from'    => ['id' => 2021670238, 'first_name' => 'Ardhan'],
                'data'    => 'accept:'.$ticket->ticket_id,
                'message' => [
                    'chat'       => ['id' => -100999888],
                    'message_id' => 55123,
                ],
            ],
        ]);

        $second->assertOk();
        $this->assertStringContainsString('sudah berstatus Di Proses oleh Stefan', (string) $second->json('message'));

        $this->assertDatabaseHas('tickets', [
            'ticket_id' => $ticket->ticket_id,
            'pic'       => 'Stefan',
        ]);
    }

    public function test_telegram_button_rejects_ticket_and_records_pic(): void
    {
        $ticket = $this->createTicket('TG-REJECT-'.uniqid());

        $response = $this->postWebhook([
            'callback_query' => [
                'id'      => 'callback-'.uniqid(),
                'from'    => ['id' => 2021670238, 'first_name' => 'Telegram User'],
                'data'    => 'reject:'.$ticket->ticket_id,
                'message' => [
                    'chat'       => ['id' => -100999888],
                    'message_id' => 10,
                ],
            ],
        ]);

        $response->assertOk()->assertJsonPath('status', 'callback_processed');
        $this->assertDatabaseHas('tickets', [
            'ticket_id' => $ticket->ticket_id,
            'status'    => 'Terkendala',
            'pic'       => 'Ardhan',
        ]);
    }

    public function test_telegram_command_finishes_ticket_and_records_pic(): void
    {
        $ticket = $this->createTicket('TG-FINISH-'.uniqid());

        $response = $this->postWebhook([
            'message' => [
                'chat' => ['id' => -100999888],
                'from' => ['id' => 1564401546, 'first_name' => 'Telegram User'],
                'text' => '/selesai '.$ticket->ticket_id.' Masalah sudah diperbaiki',
            ],
        ]);

        $response->assertOk()->assertJsonPath('status', 'text_processed');
        $this->assertDatabaseHas('tickets', [
            'ticket_id'  => $ticket->ticket_id,
            'status'     => 'Selesai',
            'pic'        => 'Ferdi',
            'keterangan' => 'Masalah sudah diperbaiki',
        ]);

        $ticket->refresh();
        $this->assertNotNull($ticket->tanggal_response);
        $this->assertNotNull($ticket->jam_response);
    }

    public function test_telegram_daftar_command_registers_active_itsm_and_prevents_takeover(): void
    {
        $uniqueCode = 'T'.random_int(10, 99);
        $uniqueUser = 'itsm_reg_'.uniqid();
        $karyawan = karyawan::create([
            'nama_lengkap'      => 'Staff Baru ITSM',
            'divisi'            => TicketPicResolver::ITSM_DIVISION,
            'jabatan'           => 'Programmer',
            'kode_karyawan'     => $uniqueCode,
            'status_aktif'      => '1',
            'telegram_pic_name' => 'StaffBaru',
        ]);
        User::create([
            'username'    => $uniqueUser,
            'jabatan'     => 'Programmer',
            'status_akun' => '1',
            'karyawan_id' => $karyawan->id,
            'password'    => Hash::make('secret123'),
        ]);

        $newTelegramId = '9911223344';

        // 1. Pendaftaran dari chat pribadi tanpa kode karyawan harus ditolak
        $this->postWebhook([
            'message' => [
                'chat'       => ['id' => 9911223344],
                'message_id' => 201,
                'from'       => ['id' => (int) $newTelegramId, 'first_name' => 'Anon'],
                'text'       => '/daftar '.$uniqueUser,
            ],
        ])->assertOk()->assertJsonPath('status', 'register_verification_required');

        // 2. Pendaftaran dari grup ITSM resmi cukup dengan username
        $this->postWebhook([
            'message' => [
                'chat'       => ['id' => -100999888],
                'message_id' => 202,
                'from'       => ['id' => (int) $newTelegramId, 'first_name' => 'Anon'],
                'text'       => '/daftar '.$uniqueUser,
            ],
        ])->assertOk()
            ->assertJsonPath('status', 'register_success')
            ->assertJsonPath('pic_name', 'StaffBaru');

        $this->assertDatabaseHas('karyawans', [
            'id'          => $karyawan->id,
            'telegram_id' => $newTelegramId,
        ]);

        // 3. Orang lain tidak boleh menimpa Telegram ID karyawan yang sudah terdaftar
        $this->postWebhook([
            'message' => [
                'chat'       => ['id' => -100999888],
                'message_id' => 203,
                'from'       => ['id' => 9988776655, 'first_name' => 'Penyusup'],
                'text'       => '/daftar '.$uniqueUser,
            ],
        ])->assertOk()->assertJsonPath('status', 'register_failed');

        // 4. Staf yang baru terdaftar menerima tiket -> PIC otomatis tercatat 'StaffBaru'
        $ticket = $this->createTicket('TG-NEWREG-'.uniqid());
        $this->postWebhook([
            'message' => [
                'chat' => ['id' => -100999888],
                'from' => ['id' => (int) $newTelegramId, 'first_name' => 'NicknameAcak'],
                'text' => '/terima '.$ticket->ticket_id,
            ],
        ])->assertOk()
            ->assertJsonPath('pic', 'StaffBaru')
            ->assertJsonPath('registered', true);

        $this->assertDatabaseHas('tickets', [
            'ticket_id' => $ticket->ticket_id,
            'status'    => 'Di Proses',
            'pic'       => 'StaffBaru',
        ]);
    }

    public function test_telegram_id_list_and_missing_ticket_reply_via_html(): void
    {
        $ticket = $this->createTicket('TG-LIST-'.uniqid(), [
            'detail_kendala' => 'Error_file <tag> & test',
        ]);

        // /id
        $this->postWebhook([
            'message' => [
                'chat'       => ['id' => -100999888],
                'message_id' => 301,
                'from'       => ['id' => 8019408343, 'first_name' => 'Ravael'],
                'text'       => '/id',
            ],
        ])->assertOk()->assertJsonPath('status', 'id_processed')->assertJsonPath('registered', true);

        // /list
        $this->postWebhook([
            'message' => [
                'chat'       => ['id' => -100999888],
                'message_id' => 302,
                'from'       => ['id' => 8019408343, 'first_name' => 'Ravael'],
                'text'       => '/list',
            ],
        ])->assertOk()->assertJsonPath('status', 'list_processed');

        Http::assertSent(function (HttpClientRequest $req) use ($ticket) {
            return str_contains($req->url(), '/sendMessage')
                && ($req->data()['parse_mode'] ?? null) === 'HTML'
                && str_contains((string) ($req->data()['text'] ?? ''), $ticket->ticket_id)
                && str_contains((string) ($req->data()['text'] ?? ''), 'Error_file &lt;tag&gt; &amp; test');
        });

        // /terima pada tiket tidak ditemukan -> membalas error ke chat Telegram
        $this->postWebhook([
            'message' => [
                'chat'       => ['id' => -100999888],
                'message_id' => 303,
                'from'       => ['id' => 8019408343, 'first_name' => 'Ravael'],
                'text'       => '/terima NIX-TIDAK-ADA-999',
            ],
        ])->assertOk()->assertJsonPath('status', 'text_processed');

        Http::assertSent(function (HttpClientRequest $req) {
            return str_contains($req->url(), '/sendMessage')
                && str_contains((string) ($req->data()['text'] ?? ''), 'tidak ditemukan');
        });
    }

    public function test_ticket_store_uses_html_parse_mode_and_web_accept_resolves_pic_fallback(): void
    {
        $karyawan = karyawan::create([
            'nama_lengkap'      => 'Stepanus Test Fallback',
            'divisi'            => TicketPicResolver::ITSM_DIVISION,
            'jabatan'           => 'Programmer',
            'kode_karyawan'     => 'SF'.random_int(10, 99),
            'status_aktif'      => '1',
            'telegram_pic_name' => 'Stefan',
        ]);
        $user = User::create([
            'username'    => 'stephan_test_'.uniqid(),
            'jabatan'     => 'Programmer',
            'status_akun' => '1',
            'karyawan_id' => $karyawan->id,
            'password'    => Hash::make('secret123'),
        ]);

        // 1. Store tiket dengan karakter khusus _ * & < > harus kirim HTML-escaped ke Telegram
        $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->post('/tickets', [
                'nama_karyawan'  => 'User_Special & <Tester>',
                'divisi'         => 'IT',
                'kategori'       => 'Error (Aplikasi)',
                'keperluan'      => 'Programming',
                'detail_kendala' => 'Gagal export_data_2026.xlsx *urgent* <tag>',
            ])
            ->assertRedirect(route('tickets.index'));

        Http::assertSent(function (HttpClientRequest $req) {
            return str_contains($req->url(), '/sendMessage')
                && ($req->data()['parse_mode'] ?? null) === 'HTML'
                && str_contains((string) ($req->data()['text'] ?? ''), 'User_Special &amp; &lt;Tester&gt;')
                && str_contains((string) ($req->data()['text'] ?? ''), 'export_data_2026.xlsx *urgent* &lt;tag&gt;');
        });

        $created = Tickets::where('nama_karyawan', 'User_Special & <Tester>')->latest('id')->firstOrFail();

        // 2. Accept via Web tanpa parameter 'pic' harus otomatis mengisi PIC kanonis dari user login ('Stefan')
        $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->post("/tickets/{$created->id}/accept", [
                'pic' => '',
            ])
            ->assertRedirect(route('tickets.index'));

        $this->assertDatabaseHas('tickets', [
            'id'     => $created->id,
            'status' => 'Di Proses',
            'pic'    => 'Stefan',
        ]);
    }

    public function test_itsm_receiver_management_endpoints_enforce_authorization_and_validation(): void
    {
        $itsmKaryawan = karyawan::create([
            'nama_lengkap'  => 'ITSM Admin Test',
            'divisi'        => TicketPicResolver::ITSM_DIVISION,
            'jabatan'       => 'Programmer',
            'kode_karyawan' => 'IA'.random_int(10, 99),
            'status_aktif'  => '1',
        ]);
        $itsmUser = User::create([
            'username'    => 'itsm_mgr_'.uniqid(),
            'jabatan'     => 'Programmer',
            'status_akun' => '1',
            'karyawan_id' => $itsmKaryawan->id,
            'password'    => Hash::make('secret123'),
        ]);

        $nonItsmKaryawan = karyawan::create([
            'nama_lengkap'  => 'HR Staff Test',
            'divisi'        => 'Human Resource',
            'jabatan'       => 'HRD',
            'kode_karyawan' => 'HR'.random_int(10, 99),
            'status_aktif'  => '1',
        ]);
        $nonItsmUser = User::create([
            'username'    => 'hr_user_'.uniqid(),
            'jabatan'     => 'HRD',
            'status_akun' => '1',
            'karyawan_id' => $nonItsmKaryawan->id,
            'password'    => Hash::make('secret123'),
        ]);

        // Non-ITSM ditolak (403)
        $this->actingAs($nonItsmUser)
            ->withSession(['last_activity' => time()])
            ->getJson('/tickets/telegram-receivers')
            ->assertStatus(403);

        // ITSM dapat membaca daftar penerima & mengupdate Telegram ID
        $this->actingAs($itsmUser)
            ->withSession(['last_activity' => time()])
            ->getJson('/tickets/telegram-receivers')
            ->assertOk()
            ->assertJsonPath('success', true);

        // Validasi telegram_id non-numerik -> 422
        $this->actingAs($itsmUser)
            ->withSession(['last_activity' => time()])
            ->putJson("/tickets/telegram-receivers/{$itsmKaryawan->id}", [
                'telegram_id' => 'bukan_angka',
            ])
            ->assertStatus(422);

        // Simpan valid -> 200
        $this->actingAs($itsmUser)
            ->withSession(['last_activity' => time()])
            ->putJson("/tickets/telegram-receivers/{$itsmKaryawan->id}", [
                'telegram_id'       => '7766554433',
                'telegram_pic_name' => 'AdminTest',
            ])
            ->assertOk()
            ->assertJsonPath('data.is_registered', true)
            ->assertJsonPath('data.pic_name', 'AdminTest');

        $this->assertDatabaseHas('karyawans', [
            'id'                => $itsmKaryawan->id,
            'telegram_id'       => '7766554433',
            'telegram_pic_name' => 'AdminTest',
        ]);
    }

    public function test_setwebhook_endpoint_falls_back_to_app_url_when_webhook_url_empty(): void
    {
        config([
            'app.url'                          => 'https://inixcoffee.inixindobdg.co.id',
            'services.telegram.webhook_url'    => '',
            'services.telegram.webhook_secret' => 'valid_secret_abc-123',
        ]);

        $devUser = User::create([
            'username'    => 'dev_wh_'.uniqid(),
            'jabatan'     => 'Programmer',
            'status_akun' => '1',
            'password'    => Hash::make('secret123'),
        ]);
        $perm = Permission::firstOrCreate(['name' => 'Akses Development', 'guard_name' => 'web']);
        $devUser->givePermissionTo($perm);

        $this->actingAs($devUser)
            ->withSession(['last_activity' => time()])
            ->postJson('/api/telegram/setwebhook')
            ->assertOk()
            ->assertJsonPath('target_url', 'https://inixcoffee.inixindobdg.co.id/api/telegram/webhook')
            ->assertJsonPath('secret_configured', true);

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/setWebhook')
            && ($req->data()['url'] ?? null) === 'https://inixcoffee.inixindobdg.co.id/api/telegram/webhook'
            && ($req->data()['secret_token'] ?? null) === 'valid_secret_abc-123');
    }

    public function test_pic_resolver_normalizes_historical_aliases_for_sla_and_kpi(): void
    {
        $resolver = app(TicketPicResolver::class);

        $stepanus = new karyawan([
            'nama_lengkap'      => 'Stepanus Berkat Sinaga',
            'telegram_pic_name' => 'Stefan',
        ]);
        $aliases = $resolver->picAliasesForKaryawan($stepanus);

        $this->assertContains('Stefan', $aliases);
        $this->assertContains('Stephan', $aliases);
        $this->assertContains('Stepanus Berkat Sinaga', $aliases);

        $ardhan = new karyawan([
            'nama_lengkap'      => 'Muhamad Ardhan H',
            'telegram_pic_name' => 'Ardhan',
        ]);
        $ardhanAliases = $resolver->picAliasesForKaryawan($ardhan);
        $this->assertContains('Ardhan', $ardhanAliases);
        $this->assertContains('dhan', $ardhanAliases);

        // Variasi nama berbeda tetap dinormalisasi ke 1 nama kanonis yang sama
        $this->assertSame('Stefan', $resolver->normalizePicLabel('Stefan'));
        $this->assertSame('Stefan', $resolver->normalizePicLabel('Stephan'));
        $this->assertSame('Stefan', $resolver->normalizePicLabel('Stepanus Berkat Sinaga'));
        $this->assertSame('Ardhan', $resolver->normalizePicLabel('dhan'));
        $this->assertSame('Ardhan', $resolver->normalizePicLabel('Muhamad Ardhan H'));
        $this->assertSame('Sergio', $resolver->normalizePicLabel('Sergio Moses Riyanto'));
        $this->assertSame('Valen', $resolver->normalizePicLabel('JONATHAN VALENTINO ADITYA'));
        $this->assertSame('Eurisko', $resolver->normalizePicLabel('EURISKO WAHYU'));

        $stefanFilterAliases = $resolver->aliasesForPicLabel('Stefan');
        $this->assertContains('Stephan', $stefanFilterAliases);
        $this->assertContains('Stepanus Berkat Sinaga', $stefanFilterAliases);
    }

    public function test_registry_feature_start_and_finish_sync_canonical_pic_telegram_and_preserve_sla_response(): void
    {
        $progKaryawan = karyawan::create([
            'nama_lengkap'      => 'Stepanus Registry Programmer',
            'divisi'            => TicketPicResolver::ITSM_DIVISION,
            'jabatan'           => 'Programmer',
            'kode_karyawan'     => 'RP'.random_int(10, 99),
            'status_aktif'      => '1',
            'telegram_pic_name' => 'Stefan',
        ]);
        $progUser = User::create([
            'username'    => 'prog_reg_'.uniqid(),
            'jabatan'     => 'Programmer',
            'status_akun' => '1',
            'karyawan_id' => $progKaryawan->id,
            'password'    => Hash::make('secret123'),
        ]);

        // Skenario 1: Tiket masih 'Menunggu' -> diterima lewat Registry Feature startTask
        $ticket1 = $this->createTicket('TG-RF-NEW-'.uniqid(), [
            'keperluan'           => 'Programming',
            'telegram_message_id' => '88101',
        ]);
        $tugas1 = RegistryFeature::create([
            'tugas'       => 'Fix Bug Laporan',
            'fitur'       => 'Laporan',
            'tipe'        => 'Error',
            'pemilik'     => 'HRD',
            'pengerja_id' => $progUser->id,
            'status'      => 'Belum dimulai',
            'fakta'       => 'Error 500',
            'harapan'     => 'Normal',
            'ticket_id'   => $ticket1->ticket_id,
        ]);

        $this->actingAs($progUser)
            ->withSession(['last_activity' => time()])
            ->patch("/registry/{$tugas1->id}/start", [
                'tanggal_mulai' => '2026-12-21 09:15:00',
            ])
            ->assertRedirect(route('registry.index'));

        $this->assertDatabaseHas('tickets', [
            'id'               => $ticket1->id,
            'status'           => 'Di Proses',
            'pic'              => 'Stefan',
            'tanggal_response' => '2026-12-21',
            'jam_response'     => '09:15:00',
        ]);

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/editMessageText')
            && str_contains((string) ($req->data()['text'] ?? ''), 'PIC: <b>Stefan</b>'));
        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/sendMessage')
            && str_contains((string) ($req->data()['text'] ?? ''), 'TICKET DITERIMA')
            && str_contains((string) ($req->data()['text'] ?? ''), 'PIC: Stefan'));

        // Finish lewat Registry Feature -> sync hapus tombol & kirim TICKET SELESAI
        $this->actingAs($progUser)
            ->withSession(['last_activity' => time()])
            ->patch("/registry/{$tugas1->id}/finish", [
                'tanggal_akhir' => '2026-12-21 11:30:00',
                'kesulitan'     => 'Moderate',
                'keterangan'    => 'Sudah diperbaiki di Registry',
                'penanganan'    => 'Patch query',
            ])
            ->assertRedirect(route('registry.index'));

        $this->assertDatabaseHas('tickets', [
            'id'                => $ticket1->id,
            'status'            => 'Selesai',
            'pic'               => 'Stefan',
            'tanggal_selesai'   => '2026-12-21',
            'jam_selesai'       => '11:30:00',
            'tingkat_kesulitan' => 'Moderate',
        ]);

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/sendMessage')
            && str_contains((string) ($req->data()['text'] ?? ''), 'TICKET SELESAI')
            && str_contains((string) ($req->data()['text'] ?? ''), 'PIC: Stefan'));

        // Skenario 2: Tiket SUDAH diterima sebelumnya lewat Telegram -> startTask TIDAK boleh menimpa waktu respons & PIC
        $ticket2 = $this->createTicket('TG-RF-EXIST-'.uniqid(), [
            'keperluan'        => 'Programming',
            'status'           => 'Di Proses',
            'pic'              => 'Ravael',
            'tanggal_response' => '2026-12-21',
            'jam_response'     => '08:05:00',
        ]);
        $tugas2 = RegistryFeature::create([
            'tugas'       => 'Follow Up Tiket Telegram',
            'fitur'       => 'Dashboard',
            'tipe'        => 'Request',
            'pemilik'     => 'Sales',
            'pengerja_id' => $progUser->id,
            'status'      => 'Belum dimulai',
            'fakta'       => 'Butuh filter',
            'harapan'     => 'Ada filter',
            'ticket_id'   => $ticket2->ticket_id,
        ]);

        $this->actingAs($progUser)
            ->withSession(['last_activity' => time()])
            ->patch("/registry/{$tugas2->id}/start", [
                'tanggal_mulai' => '2026-12-21 10:00:00',
            ])
            ->assertRedirect(route('registry.index'));

        $this->assertDatabaseHas('tickets', [
            'id'               => $ticket2->id,
            'status'           => 'Di Proses',
            'pic'              => 'Ravael',
            'tanggal_response' => '2026-12-21',
            'jam_response'     => '08:05:00',
        ]);
    }
}
