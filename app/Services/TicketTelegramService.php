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
            $ticketId = e((string) $ticket->ticket_id);
            $namaKaryawan = e((string) ($ticket->nama_karyawan ?? '-'));
            $divisi = e((string) ($ticket->divisi ?? '-'));
            $kategori = e((string) ($ticket->kategori ?? '-'));
            $keperluan = e((string) ($ticket->keperluan ?? '-'));
            $detailKendala = e((string) ($ticket->detail_kendala ?? '-'));

            $telegramMessage = "🔔 <b>Ada Ticketing Masuk:</b>\n\n"
                ."ID Tiket: <code>{$ticketId}</code>\n"
                ."Nama: {$namaKaryawan}\n"
                ."Divisi: {$divisi}\n"
                ."Kategori: {$kategori}\n"
                ."Keperluan: {$keperluan}\n"
                ."Kendala: {$detailKendala}\n\n"
                ."Silahkan klik tombol di bawah atau balas dengan <code>/terima {$ticketId}</code>";

            $response = Http::withOptions($this->httpOptions())
                ->connectTimeout(5)
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$this->botToken}/sendMessage", [
                    'chat_id' => $this->groupId,
                    'text' => $telegramMessage,
                    'parse_mode' => 'HTML',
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
                    'description' => $response->json('description'),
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
            $ticketId = e((string) $ticket->ticket_id);
            $picName = e((string) ($pic ?? ($ticket->pic ?? '-')));
            $infoKeterangan = e((string) ($keterangan ?? '-'));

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
                    ."Keterangan: {$infoKeterangan}\n"
                    .'Status: Dibatalkan / Terkendala';
            }

            $response = Http::withOptions($this->httpOptions())
                ->connectTimeout(5)
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$this->botToken}/sendMessage", [
                    'chat_id' => $this->groupId,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                ]);

            if (!$response->successful()) {
                Log::warning('TicketTelegramService: gagal kirim status update tiket ke Telegram', [
                    'ticket_id' => $ticket->ticket_id,
                    'action' => $action,
                    'status' => $response->status(),
                    'description' => $response->json('description'),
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
