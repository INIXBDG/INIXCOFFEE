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

    private function httpOptions(): array
    {
        return [
            'curl' => [
                CURLOPT_RESOLVE => ['api.telegram.org:443:149.154.166.110'],
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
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
            $telegramMessage = "🔔 *Ada Ticketing Masuk:*\n\n"
                ."ID Tiket: `{$ticket->ticket_id}`\n"
                ."Nama: {$ticket->nama_karyawan}\n"
                ."Divisi: {$ticket->divisi}\n"
                ."Kategori: {$ticket->kategori}\n"
                ."Keperluan: {$ticket->keperluan}\n"
                ."Kendala: {$ticket->detail_kendala}\n\n"
                ."Silahkan klik tombol di bawah atau balas dengan `/terima {$ticket->ticket_id}`";

            $response = Http::withOptions($this->httpOptions())
                ->connectTimeout(5)
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$this->botToken}/sendMessage", [
                    'chat_id' => $this->groupId,
                    'text' => $telegramMessage,
                    'parse_mode' => 'Markdown',
                    'reply_markup' => json_encode([
                        'inline_keyboard' => [
                            [
                                ['text' => '✅ Terima', 'callback_data' => "accept:{$ticket->ticket_id}"],
                                ['text' => '❌ Tolak', 'callback_data' => "reject:{$ticket->ticket_id}"],
                            ],
                            [
                                ['text' => '🏁 Selesai', 'callback_data' => "finish:{$ticket->ticket_id}"],
                            ],
                        ],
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
                    'ticket_id' => $ticket->ticket_id,
                    'status' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('TicketTelegramService: exception saat kirim tiket baru ke Telegram', [
                'ticket_id' => $ticket->ticket_id,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    public function sendTicketStatusUpdate(string $action, Tickets $ticket, ?string $pic = null, ?string $keterangan = null): bool
    {
        if ($this->botToken === '' || $this->groupId === '') {
            Log::warning('TicketTelegramService: TELEGRAM_BOT_TOKEN atau TELEGRAM_GROUP_ID belum dikonfigurasi.');
            return false;
        }

        try {
            $picName = $pic ?? ($ticket->pic ?? '-');
            $infoKeterangan = $keterangan ?? '-';

            if ($action === 'accepted') {
                $text = "✅ *TICKET DITERIMA*\n\n"
                    ."ID: `{$ticket->ticket_id}`\n"
                    ."PIC: {$picName}\n"
                    .'Status: Sedang Diproses';
            } elseif ($action === 'finished') {
                $text = "🏁 *TICKET SELESAI*\n\n"
                    ."ID: `{$ticket->ticket_id}`\n"
                    ."PIC: {$picName}\n"
                    ."Keterangan: {$infoKeterangan}\n"
                    .'Status: Selesai';
            } else {
                $text = "🚫 *TICKET TERKENDALA / DITOLAK*\n\n"
                    ."ID: `{$ticket->ticket_id}`\n"
                    ."Keterangan: {$infoKeterangan}\n"
                    .'Status: Dibatalkan / Terkendala';
            }

            $response = Http::withOptions($this->httpOptions())
                ->connectTimeout(5)
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$this->botToken}/sendMessage", [
                    'chat_id' => $this->groupId,
                    'text' => $text,
                    'parse_mode' => 'Markdown',
                ]);

            if (!$response->successful()) {
                Log::warning('TicketTelegramService: gagal kirim status update tiket ke Telegram', [
                    'ticket_id' => $ticket->ticket_id,
                    'action' => $action,
                    'status' => $response->status(),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('TicketTelegramService: exception saat kirim status update tiket ke Telegram', [
                'ticket_id' => $ticket->ticket_id,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
