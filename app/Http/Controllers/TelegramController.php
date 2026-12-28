<?php

namespace App\Http\Controllers;

use App\Models\Tickets;
use App\Services\TicketPicResolver;
use App\Services\TicketTelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramController extends Controller
{
    private string $botToken;

    public function __construct(
        private readonly TicketTelegramService $telegram,
        private readonly TicketPicResolver $picResolver
    ) {
        $this->botToken = (string) config('services.telegram.bot_token', '');
    }

    private function internalTicketToken(): string
    {
        $configured = (string) config('services.internal_api.ticket_token', '');
        if ($configured !== '') {
            return $configured;
        }

        return hash_hmac('sha256', 'internal-ticket-token', (string) config('app.key'));
    }

    /**
     * Entry point Webhook Telegram (Menerima klik tombol & perintah chat)
     */
    public function webhook(Request $request)
    {
        $webhookSecret = (string) config('services.telegram.webhook_secret', '');
        $providedSecret = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');

        if ($webhookSecret === '') {
            if (app()->isProduction()) {
                Log::error('TELEGRAM_WEBHOOK_SECRET belum dikonfigurasi pada production.');
                return response()->json(['message' => 'Webhook secret not configured'], 500);
            }
        } elseif (!hash_equals($webhookSecret, $providedSecret)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $update = $request->all();
        Log::info('Telegram Webhook Masuk:', [
            'update_id'     => $update['update_id'] ?? null,
            'has_callback'  => isset($update['callback_query']),
            'has_message'   => isset($update['message']['text']),
        ]);

        // ---------------------------------------------------
        // KASUS 1: JIKA DARI KLIK TOMBOL (Callback Query)
        // ---------------------------------------------------
        if (isset($update['callback_query'])) {
            $callback   = $update['callback_query'];
            $from       = $callback['from'] ?? [];
            $telegramId = $from['id'] ?? null;
            $firstName  = $from['first_name'] ?? 'User';
            $lastName   = $from['last_name'] ?? null;
            $username   = $from['username'] ?? null;
            $data       = (string) ($callback['data'] ?? '');

            $resolved = $this->picResolver->resolveFromTelegram($telegramId, $firstName, $lastName, $username);
            $picName  = $resolved['pic_name'];

            $parts    = explode(':', $data, 2);
            $action   = trim((string) ($parts[0] ?? ''));
            $ticketId = trim((string) ($parts[1] ?? ''));

            Log::info("Aksi Tombol: {$action} | Ticket ID: {$ticketId} | PIC: {$picName} | Registered: " . ($resolved['registered'] ? 'yes' : 'no'));

            if (!in_array($action, ['accept', 'reject', 'finish'], true) || $ticketId === '') {
                $this->telegram->answerCallback((string) ($callback['id'] ?? ''), 'Aksi tombol tidak dikenali.', true);
                return response()->json(['status' => 'callback_ignored']);
            }

            $keterangan = match ($action) {
                'reject' => 'Ditolak via Telegram',
                'finish' => 'Diselesaikan via Telegram',
                default  => null,
            };

            $result = $this->processTicketUpdate($action, $ticketId, $picName, $keterangan);
            $resultData = method_exists($result, 'getData') ? $result->getData(true) : [];
            $success = method_exists($result, 'getStatusCode') && $result->getStatusCode() < 300;
            $callbackMessage = (string) ($resultData['message'] ?? ($success ? 'Tiket berhasil diproses.' : 'Tiket gagal diproses.'));

            if ($success && !$resolved['registered']) {
                $callbackMessage .= ' (Ketik /daftar <username> agar akun tertaut)';
            }

            // Beritahu Telegram agar loading di tombol berhenti (tampilkan alert jika gagal/konflik)
            $this->telegram->answerCallback((string) ($callback['id'] ?? ''), $callbackMessage, !$success);

            // Pastikan pesan tombol ter-update sesuai status terbaru (termasuk tiket lama tanpa telegram_message_id)
            if (isset($callback['message']['chat']['id'], $callback['message']['message_id'])) {
                $cbChatId = $callback['message']['chat']['id'];
                $cbMessageId = (int) $callback['message']['message_id'];
                $ticket = Tickets::where('ticket_id', $ticketId)->first();

                if ($ticket) {
                    $alreadySynced = $success && ((int) $ticket->telegram_message_id === $cbMessageId);
                    if (!$ticket->telegram_message_id) {
                        $ticket->telegram_message_id = (string) $cbMessageId;
                        $ticket->save();
                    }

                    if (!$alreadySynced) {
                        $this->telegram->syncTicketMessage($ticket, $cbChatId, $cbMessageId);
                    }
                }
            }

            return response()->json([
                'status'     => 'callback_processed',
                'message'    => $callbackMessage,
                'pic'        => $picName,
                'registered' => $resolved['registered'],
            ]);
        }

        // ---------------------------------------------------
        // KASUS 2: JIKA DARI PESAN TEKS MANUAL
        // ---------------------------------------------------
        if (isset($update['message']['text'])) {
            $message    = $update['message'];
            $text       = trim((string) $message['text']);
            $chatId     = $message['chat']['id'] ?? null;
            $messageId  = isset($message['message_id']) ? (int) $message['message_id'] : null;
            $from       = $message['from'] ?? [];
            $telegramId = $from['id'] ?? null;
            $firstName  = $from['first_name'] ?? 'User';
            $lastName   = $from['last_name'] ?? null;
            $username   = $from['username'] ?? null;

            // Perintah /id atau /whoami untuk cek Telegram ID & status registrasi
            if (preg_match('/^\/(id|whoami)(?:@[A-Za-z0-9_]+)?$/iu', $text)) {
                $resolved = $this->picResolver->resolveFromTelegram($telegramId, $firstName, $lastName, $username);
                $tgIdSafe = e((string) ($telegramId ?? '-'));
                $picSafe = e($resolved['pic_name']);

                if ($resolved['registered']) {
                    $karyawanNama = e((string) ($resolved['karyawan']?->nama_lengkap ?? $resolved['pic_name']));
                    $reply = "ℹ️ <b>Status Registrasi Telegram Ticketing</b>\n\n"
                        . "Telegram ID: <code>{$tgIdSafe}</code>\n"
                        . "Status: ✅ Terdaftar\n"
                        . "Karyawan: {$karyawanNama}\n"
                        . "Nama PIC: <b>{$picSafe}</b>";
                } else {
                    $reply = "ℹ️ <b>Status Registrasi Telegram Ticketing</b>\n\n"
                        . "Telegram ID: <code>{$tgIdSafe}</code>\n"
                        . "Status: ⚠️ Belum terdaftar\n\n"
                        . 'Daftarkan akun Anda dengan perintah: <code>/daftar &lt;username_inixcoffee&gt;</code>';
                }

                if ($chatId !== null) {
                    $this->telegram->sendHtmlMessage($chatId, $reply, null, $messageId);
                }

                return response()->json(['status' => 'id_processed', 'registered' => $resolved['registered']]);
            }

            // Perintah /daftar <username|kode_karyawan> [kode_karyawan]
            if (preg_match('/^\/daftar(?:@[A-Za-z0-9_]+)?(?:\s+(\S+)(?:\s+(\S+))?)?$/iu', $text, $matches)) {
                $identifier = trim((string) ($matches[1] ?? ''));
                $secondToken = isset($matches[2]) ? trim((string) $matches[2]) : null;
                $configuredGroupId = trim((string) config('services.telegram.group_id', ''));
                $isOfficialGroup = $configuredGroupId !== '' && (string) $chatId === $configuredGroupId;

                if ($identifier === '') {
                    $helpMsg = $isOfficialGroup
                        ? '⚠️ Format pendaftaran: <code>/daftar &lt;username_atau_kode_karyawan&gt;</code>'
                        : '⚠️ Format pendaftaran dari chat pribadi: <code>/daftar &lt;username&gt; &lt;kode_karyawan&gt;</code>';

                    if ($chatId !== null) {
                        $this->telegram->sendHtmlMessage($chatId, $helpMsg, null, $messageId);
                    }

                    return response()->json(['status' => 'register_invalid_format']);
                }

                // Di luar grup ITSM resmi, wajib menyertakan kode_karyawan sebagai verifikasi tambahan
                if ($configuredGroupId !== '' && !$isOfficialGroup && ($secondToken === null || $secondToken === '')) {
                    $msg = '⚠️ Untuk mendaftar dari chat pribadi, sertakan kode karyawan: <code>/daftar &lt;username&gt; &lt;kode_karyawan&gt;</code>';
                    if ($chatId !== null) {
                        $this->telegram->sendHtmlMessage($chatId, $msg, null, $messageId);
                    }

                    return response()->json(['status' => 'register_verification_required']);
                }

                $reg = $this->picResolver->registerTelegramId(
                    $identifier,
                    (string) ($telegramId ?? ''),
                    $isOfficialGroup ? null : $secondToken
                );

                $prefix = $reg['ok'] ? '✅ ' : '❌ ';
                if ($chatId !== null) {
                    $this->telegram->sendHtmlMessage($chatId, $prefix . e($reg['message']), null, $messageId);
                }

                return response()->json([
                    'status'   => $reg['ok'] ? 'register_success' : 'register_failed',
                    'message'  => $reg['message'],
                    'pic_name' => $reg['pic_name'],
                ]);
            }

            // Perintah /list untuk melihat daftar tiket yang masih terbuka
            if (preg_match('/^\/list(?:@[A-Za-z0-9_]+)?$/iu', $text)) {
                $openTickets = Tickets::whereNotIn('status', ['Selesai', 'Terkendala'])
                    ->whereBetween('created_at', [now()->startOfYear(), now()->endOfYear()])
                    ->orderBy('created_at', 'desc')
                    ->limit(10)
                    ->get(['ticket_id', 'nama_karyawan', 'detail_kendala', 'status', 'pic']);

                if ($openTickets->isEmpty()) {
                    $reply = '✅ Tidak ada tiket terbuka saat ini.';
                } else {
                    $lines = ['📂 <b>Daftar Tiket Terbuka (Terbaru):</b>', ''];
                    foreach ($openTickets as $t) {
                        $tId = e((string) $t->ticket_id);
                        $pelapor = e((string) ($t->nama_karyawan ?? '-'));
                        $status = e((string) ($t->status ?? 'Menunggu'));
                        $pic = e((string) ($t->pic ?: '-'));
                        $kendala = e(mb_strimwidth((string) ($t->detail_kendala ?? '-'), 0, 120, '...'));

                        $lines[] = "🎫 <code>{$tId}</code> ({$status})";
                        $lines[] = "👤 {$pelapor} | PIC: <b>{$pic}</b>";
                        $lines[] = "🛠 {$kendala}";
                        $lines[] = '──────────────────';
                    }
                    $reply = implode("\n", $lines);
                }

                if ($chatId !== null) {
                    $this->telegram->sendHtmlMessage($chatId, $reply, null, $messageId);
                }

                return response()->json(['status' => 'list_processed', 'count' => $openTickets->count()]);
            }

            // Perintah /terima, /tolak, /selesai
            if (preg_match('/^\/(terima|tolak|selesai)(?:@[A-Za-z0-9_]+)?\s+(\S+)(?:\s+(.+))?$/isu', $text, $matches)) {
                $resolved = $this->picResolver->resolveFromTelegram($telegramId, $firstName, $lastName, $username);
                $picName = $resolved['pic_name'];

                $command = strtolower($matches[1]);
                $action = [
                    'terima'  => 'accept',
                    'tolak'   => 'reject',
                    'selesai' => 'finish',
                ][$command];
                $ticketId = trim($matches[2]);
                $rawNote = trim((string) ($matches[3] ?? ''));
                $keterangan = match ($action) {
                    'accept' => null,
                    'reject' => $rawNote !== '' ? $rawNote : 'Ditolak via Telegram',
                    'finish' => $rawNote !== '' ? $rawNote : 'Diselesaikan via Telegram',
                };

                $result = $this->processTicketUpdate($action, $ticketId, $picName, $keterangan);
                $resultData = method_exists($result, 'getData') ? $result->getData(true) : [];
                $success = method_exists($result, 'getStatusCode') && $result->getStatusCode() < 300;
                $resultMessage = (string) ($resultData['message'] ?? 'Perintah diproses.');

                if (!$success && $chatId !== null) {
                    $this->telegram->sendHtmlMessage($chatId, '⚠️ ' . e($resultMessage), null, $messageId);
                } elseif ($success && !$resolved['registered'] && $chatId !== null) {
                    $tip = 'ℹ️ Tiket diproses dengan nama Telegram <b>' . e($picName) . '</b>. '
                        . 'Ketik <code>/daftar &lt;username_inixcoffee&gt;</code> agar akun Telegram Anda tertaut resmi ke data karyawan.';
                    $this->telegram->sendHtmlMessage($chatId, $tip, null, $messageId);
                }

                return response()->json([
                    'status'     => 'text_processed',
                    'message'    => $resultMessage,
                    'pic'        => $picName,
                    'registered' => $resolved['registered'],
                ]);
            }

            return response()->json(['status' => 'text_ignored']);
        }

        return response()->json(['status' => 'ignored']);
    }

    /**
     * Memanggil fungsi update tiket internal di TicketController.
     */
    private function processTicketUpdate(string $action, string $ticketId, string $picName, ?string $keterangan = null)
    {
        $payload = [
            'action'    => $action,
            'ticket_id' => $ticketId,
            'pic_name'  => $picName,
        ];

        if ($keterangan !== null) {
            $payload['keterangan'] = $keterangan;
        }

        $internalReq = new Request($payload);
        $internalReq->headers->set('X-Internal-Token', $this->internalTicketToken());

        return app(TicketController::class)->handleInternalUpdate($internalReq);
    }

    /**
     * Helper untuk Set Webhook langsung (Admin / Development only).
     */
    public function setWebhook(Request $request)
    {
        $appUrl = rtrim((string) config('app.url', ''), '/');
        $webhookUrl = trim((string) config('services.telegram.webhook_url', ''))
            ?: ($appUrl !== '' ? "{$appUrl}/api/telegram/webhook" : '');
        $webhookSecret = trim((string) config('services.telegram.webhook_secret', ''));

        if ($this->botToken === '' || $webhookUrl === '') {
            return response()->json([
                'message' => 'TELEGRAM_BOT_TOKEN dan TELEGRAM_WEBHOOK_URL (atau APP_URL) wajib diisi.',
            ], 422);
        }

        if (!str_starts_with($webhookUrl, 'https://')) {
            return response()->json([
                'message' => "URL webhook Telegram harus menggunakan HTTPS: {$webhookUrl}",
            ], 422);
        }

        if ($webhookSecret === '' && app()->isProduction()) {
            return response()->json([
                'message' => 'TELEGRAM_WEBHOOK_SECRET wajib diisi pada environment production.',
            ], 422);
        }

        if ($webhookSecret !== '' && !preg_match('/^[A-Za-z0-9_-]{1,256}$/', $webhookSecret)) {
            return response()->json([
                'message' => "TELEGRAM_WEBHOOK_SECRET tidak valid: hanya boleh huruf, angka, '-', dan '_' (1-256 karakter).",
            ], 422);
        }

        $payload = [
            'url'             => $webhookUrl,
            'allowed_updates' => ['message', 'callback_query'],
        ];
        if ($webhookSecret !== '') {
            $payload['secret_token'] = $webhookSecret;
        }

        $response = Http::withOptions($this->telegram->httpOptions())
            ->connectTimeout(5)
            ->timeout(10)
            ->post("https://api.telegram.org/bot{$this->botToken}/setWebhook", $payload);

        return response()->json([
            'target_url'        => $payload['url'],
            'secret_configured' => $webhookSecret !== '',
            'telegram_response' => $response->json(),
        ], $response->successful() ? 200 : 502);
    }
}
