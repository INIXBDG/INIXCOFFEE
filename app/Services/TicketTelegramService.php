<?php

namespace App\Services;

use App\Models\Tickets;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TicketTelegramService
{
    private string $botToken;
    private string $groupId;

    public function __construct()
    {
        $this->botToken = (string) config('services.telegram.bot_token', '');
        $this->groupId = (string) config('services.telegram.group_id', '');
    }

    public function httpOptions(): array
    {
        $curl = [
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        ];

        $apiIp = trim((string) config('services.telegram.api_ip', ''));
        if ($apiIp !== '') {
            $curl[CURLOPT_RESOLVE] = ["api.telegram.org:443:{$apiIp}"];
        }

        return ['curl' => $curl];
    }

    public function formatTicketMessage(Tickets $ticket): string
    {
        $ticketId = e((string) $ticket->ticket_id);
        $namaKaryawan = e((string) ($ticket->nama_karyawan ?? '-'));
        $divisi = e((string) ($ticket->divisi ?? '-'));
        $kategori = e((string) ($ticket->kategori ?? '-'));
        $keperluan = e((string) ($ticket->keperluan ?? '-'));
        $detailKendala = e((string) ($ticket->detail_kendala ?? '-'));
        $status = trim((string) ($ticket->status ?? 'Menunggu'));
        $pic = trim((string) ($ticket->pic ?? ''));

        $header = match ($status) {
            'Di Proses'  => '🛠️ <b>Ticketing Sedang Diproses:</b>',
            'Selesai'    => '🏁 <b>Ticketing Selesai:</b>',
            'Terkendala' => '🚫 <b>Ticketing Terkendala / Ditolak:</b>',
            default      => '🔔 <b>Ada Ticketing Masuk:</b>',
        };

        $lines = [
            $header,
            '',
            "ID Tiket: <code>{$ticketId}</code>",
            "Nama: {$namaKaryawan}",
            "Divisi: {$divisi}",
            "Kategori: {$kategori}",
            "Keperluan: {$keperluan}",
            "Kendala: {$detailKendala}",
        ];

        if ($pic !== '') {
            $lines[] = 'PIC: <b>' . e($pic) . '</b>';
        }

        if (in_array($status, ['Di Proses', 'Selesai', 'Terkendala'], true)) {
            $lines[] = 'Status: ' . e($status);
        }

        if (in_array($status, ['Selesai', 'Terkendala'], true) && trim((string) ($ticket->keterangan ?? '')) !== '') {
            $lines[] = 'Keterangan: ' . e((string) $ticket->keterangan);
        }

        if ($status === 'Di Proses') {
            $lines[] = '';
            $lines[] = "Klik tombol di bawah atau balas <code>/selesai {$ticketId} [keterangan]</code>";
        } elseif (!in_array($status, ['Selesai', 'Terkendala'], true)) {
            $lines[] = '';
            $lines[] = "Silahkan klik tombol di bawah atau balas dengan <code>/terima {$ticketId}</code>";
        }

        return implode("\n", $lines);
    }

    /**
     * Susun inline keyboard sesuai status tiket saat ini:
     * - Menunggu: Terima, Tolak, Selesai
     * - Di Proses: Selesai, Tolak (agar tetap bisa diselesaikan via tombol)
     * - Selesai / Terkendala: kosong (tidak ada tombol aktif lagi)
     */
    public function buildInlineKeyboard(Tickets $ticket): array
    {
        $status = trim((string) ($ticket->status ?? 'Menunggu'));
        $ticketId = (string) $ticket->ticket_id;

        if ($status === 'Di Proses') {
            return [
                [
                    ['text' => '🏁 Selesai', 'callback_data' => "finish:{$ticketId}"],
                    ['text' => '❌ Tolak', 'callback_data' => "reject:{$ticketId}"],
                ],
            ];
        }

        if (in_array($status, ['Selesai', 'Terkendala'], true)) {
            return [];
        }

        return [
            [
                ['text' => '✅ Terima', 'callback_data' => "accept:{$ticketId}"],
                ['text' => '❌ Tolak', 'callback_data' => "reject:{$ticketId}"],
            ],
            [
                ['text' => '🏁 Selesai', 'callback_data' => "finish:{$ticketId}"],
            ],
        ];
    }

    public function sendNewTicketNotification(Tickets $ticket): ?int
    {
        if ($this->botToken === '' || $this->groupId === '') {
            Log::warning('TicketTelegramService: TELEGRAM_BOT_TOKEN atau TELEGRAM_GROUP_ID belum dikonfigurasi.');
            return null;
        }

        try {
            $telegramMessage = $this->formatTicketMessage($ticket);

            $response = Http::withOptions($this->httpOptions())
                ->connectTimeout(5)
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$this->botToken}/sendMessage", [
                    'chat_id'      => $this->groupId,
                    'text'         => $telegramMessage,
                    'parse_mode'   => 'HTML',
                    'reply_markup' => json_encode([
                        'inline_keyboard' => $this->buildInlineKeyboard($ticket),
                    ]),
                ]);

            if ($response->successful()) {
                $messageId = $response->json('result.message_id');
                if ($messageId) {
                    $ticket->telegram_message_id = $messageId;
                    $ticket->save();

                    return (int) $messageId;
                }
            } else {
                Log::warning('TicketTelegramService: gagal kirim tiket baru ke Telegram', [
                    'ticket_id'   => $ticket->ticket_id,
                    'status'      => $response->status(),
                    'description' => $response->json('description'),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('TicketTelegramService: exception saat kirim tiket baru ke Telegram', [
                'ticket_id' => $ticket->ticket_id,
                'error'     => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Perbarui pesan tiket asli di Telegram (teks + inline keyboard sesuai status terbaru).
     * Bila $fallbackSendNew bernilai true (mis. saat edit tiket lama) dan pesan lama gagal diedit,
     * kirim pesan baru sebagai fallback.
     */
    public function syncTicketMessage(
        Tickets $ticket,
        int|string|null $chatId = null,
        ?int $messageId = null,
        bool $fallbackSendNew = false
    ): bool {
        $targetChatId = (string) ($chatId ?? $this->groupId);
        $targetMessageId = $messageId ?? ($ticket->telegram_message_id ? (int) $ticket->telegram_message_id : null);

        if ($this->botToken === '' || $targetChatId === '') {
            return false;
        }

        $text = $this->formatTicketMessage($ticket);
        $replyMarkup = ['inline_keyboard' => $this->buildInlineKeyboard($ticket)];

        if ($targetMessageId) {
            try {
                $response = Http::withOptions($this->httpOptions())
                    ->connectTimeout(5)
                    ->timeout(10)
                    ->post("https://api.telegram.org/bot{$this->botToken}/editMessageText", [
                        'chat_id'      => $targetChatId,
                        'message_id'   => $targetMessageId,
                        'text'         => $text,
                        'parse_mode'   => 'HTML',
                        'reply_markup' => json_encode($replyMarkup),
                    ]);

                if ($response->successful()) {
                    return true;
                }

                $description = (string) ($response->json('description') ?? '');
                if (str_contains(strtolower($description), 'message is not modified')) {
                    return true;
                }

                Log::warning('TicketTelegramService: gagal edit pesan tiket Telegram', [
                    'ticket_id'   => $ticket->ticket_id,
                    'message_id'  => $targetMessageId,
                    'status'      => $response->status(),
                    'description' => $description,
                ]);
            } catch (\Throwable $e) {
                Log::error('TicketTelegramService: exception saat edit pesan tiket Telegram', [
                    'ticket_id' => $ticket->ticket_id,
                    'error'     => $e->getMessage(),
                ]);
            }
        }

        if ($fallbackSendNew) {
            return $this->sendNewTicketNotification($ticket) !== null;
        }

        return false;
    }

    public function sendTicketStatusUpdate(string $action, Tickets $ticket, ?string $pic = null, ?string $keterangan = null): bool
    {
        if ($this->botToken === '' || $this->groupId === '') {
            Log::warning('TicketTelegramService: TELEGRAM_BOT_TOKEN atau TELEGRAM_GROUP_ID belum dikonfigurasi.');
            return false;
        }

        try {
            $ticketId = e((string) $ticket->ticket_id);
            $picName = e((string) ($pic ?: ($ticket->pic ?: '-')));
            $infoKeterangan = e((string) ($keterangan ?: '-'));

            if ($action === 'accepted') {
                $text = "✅ <b>TICKET DITERIMA</b>\n\n"
                    ."ID: <code>{$ticketId}</code>\n"
                    ."PIC: {$picName}\n"
                    .'Status: Sedang Diproses';
            } elseif ($action === 'finished') {
                $text = "🏁 <b>TICKET SELESAI</b>\n\n"
                    ."ID: <code>{$ticketId}</code>\n"
                    ."PIC: {$picName}\n"
                    ."Keterangan: {$infoKeterangan}\n"
                    .'Status: Selesai';
            } else {
                $text = "🚫 <b>TICKET TERKENDALA / DITOLAK</b>\n\n"
                    ."ID: <code>{$ticketId}</code>\n"
                    ."PIC: {$picName}\n"
                    ."Keterangan: {$infoKeterangan}\n"
                    .'Status: Dibatalkan / Terkendala';
            }

            $response = Http::withOptions($this->httpOptions())
                ->connectTimeout(5)
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$this->botToken}/sendMessage", [
                    'chat_id'    => $this->groupId,
                    'text'       => $text,
                    'parse_mode' => 'HTML',
                ]);

            if (!$response->successful()) {
                Log::warning('TicketTelegramService: gagal kirim status update tiket ke Telegram', [
                    'ticket_id'   => $ticket->ticket_id,
                    'action'      => $action,
                    'status'      => $response->status(),
                    'description' => $response->json('description'),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('TicketTelegramService: exception saat kirim status update tiket ke Telegram', [
                'ticket_id' => $ticket->ticket_id,
                'action'    => $action,
                'error'     => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function sendHtmlMessage(
        int|string $chatId,
        string $htmlText,
        ?array $inlineKeyboard = null,
        ?int $replyToMessageId = null
    ): bool {
        if ($this->botToken === '' || (string) $chatId === '') {
            return false;
        }

        $payload = [
            'chat_id'    => $chatId,
            'text'       => $htmlText,
            'parse_mode' => 'HTML',
        ];

        if ($inlineKeyboard !== null) {
            $payload['reply_markup'] = json_encode(['inline_keyboard' => $inlineKeyboard]);
        }

        if ($replyToMessageId !== null) {
            $payload['reply_to_message_id'] = $replyToMessageId;
        }

        try {
            $response = Http::withOptions($this->httpOptions())
                ->connectTimeout(5)
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$this->botToken}/sendMessage", $payload);

            if (!$response->successful()) {
                Log::warning('TicketTelegramService: gagal kirim pesan Telegram', [
                    'chat_id'     => $chatId,
                    'status'      => $response->status(),
                    'description' => $response->json('description'),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('TicketTelegramService: exception saat kirim pesan Telegram', [
                'chat_id' => $chatId,
                'error'   => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function answerCallback(string $callbackId, string $message, bool $showAlert = false): bool
    {
        if ($this->botToken === '' || $callbackId === '') {
            return false;
        }

        try {
            $response = Http::withOptions($this->httpOptions())
                ->connectTimeout(5)
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$this->botToken}/answerCallbackQuery", [
                    'callback_query_id' => $callbackId,
                    'text'              => mb_substr($message, 0, 200),
                    'show_alert'        => $showAlert,
                ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::error('TicketTelegramService: exception saat answerCallbackQuery', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function editMessageReplyMarkup(int|string $chatId, int $messageId, array $inlineKeyboard = []): bool
    {
        if ($this->botToken === '' || (string) $chatId === '' || $messageId <= 0) {
            return false;
        }

        try {
            $response = Http::withOptions($this->httpOptions())
                ->connectTimeout(5)
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$this->botToken}/editMessageReplyMarkup", [
                    'chat_id'      => $chatId,
                    'message_id'   => $messageId,
                    'reply_markup' => json_encode(['inline_keyboard' => $inlineKeyboard]),
                ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::error('TicketTelegramService: exception saat editMessageReplyMarkup', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
