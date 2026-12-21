<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SetTelegramWebhooksCommand extends Command
{
    protected $signature = 'telegram:set-webhooks
        {--bot=all : Target bot: all, ticket, pickup, atau ob}
        {--info : Hanya cek getWebhookInfo tanpa mengubah webhook}
        {--drop-pending : Hapus pending updates lama di Telegram saat setWebhook}';

    protected $description = 'Mendaftarkan atau memeriksa status webhook Telegram (beserta secret_token) untuk bot Ticketing, Pickup Driver, dan Koordinasi OB.';

    private function httpOptions(): array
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

    public function handle(): int
    {
        $target = strtolower(trim((string) $this->option('bot')));
        $infoOnly = (bool) $this->option('info');
        $dropPending = (bool) $this->option('drop-pending');

        $validTargets = ['all', 'ticket', 'pickup', 'ob'];
        if (!in_array($target, $validTargets, true)) {
            $this->error('Nilai --bot tidak valid. Gunakan salah satu dari: all, ticket, pickup, ob.');
            return self::FAILURE;
        }

        $appUrl = rtrim((string) config('app.url', 'https://inixcoffee.inixindobdg.co.id'), '/');
        $ticketToken = trim((string) config('services.telegram.bot_token', ''));
        $pickupToken = trim((string) config('services.telegram_pickup_driver.bot_token', ''));
        $obDedicatedToken = trim((string) config('services.telegram_koordinasi_ob.bot_token', ''));

        $definitions = [
            'ticket' => [
                'label'  => 'Ticketing Bot',
                'token'  => $ticketToken,
                'url'    => trim((string) config('services.telegram.webhook_url', '')) ?: "{$appUrl}/api/telegram/webhook",
                'secret' => trim((string) config('services.telegram.webhook_secret', '')),
                'env_secret' => 'TELEGRAM_WEBHOOK_SECRET',
            ],
            'pickup' => [
                'label'  => 'Pickup Driver Bot',
                'token'  => $pickupToken,
                'url'    => trim((string) config('services.telegram_pickup_driver.webhook_url', '')) ?: "{$appUrl}/api/pickup-driver/webhook",
                'secret' => trim((string) config('services.telegram_pickup_driver.webhook_secret', '')),
                'env_secret' => 'TELEGRAM_PICKUP_WEBHOOK_SECRET',
            ],
            'ob' => [
                'label'  => 'Koordinasi OB Bot',
                'token'  => $obDedicatedToken !== '' ? $obDedicatedToken : ($target === 'ob' ? $ticketToken : ''),
                'url'    => trim((string) config('services.telegram_koordinasi_ob.webhook_url', '')) ?: "{$appUrl}/api/koordinasi-ob/webhook",
                'secret' => trim((string) config('services.telegram_koordinasi_ob.webhook_secret', '')),
                'env_secret' => 'TELEGRAM_KOORDINASI_OB_WEBHOOK_SECRET',
            ],
        ];

        $botsToProcess = $target === 'all' ? ['ticket', 'pickup', 'ob'] : [$target];
        $hasFailure = false;
        $registeredTokens = [];

        foreach ($botsToProcess as $key) {
            $cfg = $definitions[$key];
            $this->line("=== {$cfg['label']} ({$key}) ===");

            if ($cfg['token'] === '') {
                if ($key === 'ob' && $target === 'all') {
                    $this->warn('Dilewati: TELEGRAM_KOORDINASI_OB_BOT_TOKEN tidak diset (berbagi bot dengan Ticketing; 1 bot Telegram hanya bisa memakai 1 webhook URL).');
                } else {
                    $this->warn("Dilewati: bot token untuk {$cfg['label']} belum dikonfigurasi.");
                }
                continue;
            }

            if ($target === 'all' && isset($registeredTokens[$cfg['token']])) {
                $this->warn("Dilewati: bot token {$cfg['label']} sama dengan {$registeredTokens[$cfg['token']]} (mencegah overwrite webhook). Jalankan --bot={$key} secara eksplisit jika memang ingin menimpa.");
                continue;
            }

            if ($infoOnly) {
                $ok = $this->inspectWebhook($cfg['token']);
                if (!$ok) {
                    $hasFailure = true;
                }
                $registeredTokens[$cfg['token']] = $cfg['label'];
                continue;
            }

            if (!str_starts_with($cfg['url'], 'https://')) {
                $this->error("URL webhook harus HTTPS: {$cfg['url']}");
                $hasFailure = true;
                continue;
            }

            if ($cfg['secret'] === '' && app()->isProduction()) {
                $this->error("{$cfg['env_secret']} wajib diisi pada environment production sebelum menjalankan setWebhook.");
                $hasFailure = true;
                continue;
            }

            if ($cfg['secret'] !== '' && !preg_match('/^[A-Za-z0-9_-]{1,256}$/', $cfg['secret'])) {
                $this->error("{$cfg['env_secret']} tidak valid: Telegram hanya mengizinkan huruf, angka, '-', dan '_' (1-256 karakter).");
                $hasFailure = true;
                continue;
            }

            $payload = [
                'url' => $cfg['url'],
            ];

            if ($cfg['secret'] !== '') {
                $payload['secret_token'] = $cfg['secret'];
            }

            if ($dropPending) {
                $payload['drop_pending_updates'] = true;
            }

            try {
                $response = Http::withOptions($this->httpOptions())
                    ->connectTimeout(5)
                    ->timeout(10)
                    ->post("https://api.telegram.org/bot{$cfg['token']}/setWebhook", $payload);

                $json = $response->json();
                if ($response->successful() && ($json['ok'] ?? false)) {
                    $secretStatus = $cfg['secret'] !== '' ? 'dengan secret_token' : 'tanpa secret_token (non-production)';
                    $this->info("OK: Webhook terdaftar ke {$cfg['url']} ({$secretStatus}).");
                    $registeredTokens[$cfg['token']] = $cfg['label'];
                } else {
                    $desc = is_array($json) ? ($json['description'] ?? 'Unknown error') : 'HTTP ' . $response->status();
                    $this->error("GAGAL setWebhook (HTTP {$response->status()}): {$desc}");
                    $hasFailure = true;
                }
            } catch (\Throwable $e) {
                $this->error('Exception saat memanggil Telegram setWebhook: ' . $e->getMessage());
                $hasFailure = true;
            }
        }

        return $hasFailure ? self::FAILURE : self::SUCCESS;
    }

    private function inspectWebhook(string $token): bool
    {
        try {
            $response = Http::withOptions($this->httpOptions())
                ->connectTimeout(5)
                ->timeout(10)
                ->get("https://api.telegram.org/bot{$token}/getWebhookInfo");

            $json = $response->json();
            if (!$response->successful() || !($json['ok'] ?? false)) {
                $desc = is_array($json) ? ($json['description'] ?? 'Unknown error') : 'HTTP ' . $response->status();
                $this->error("GAGAL getWebhookInfo (HTTP {$response->status()}): {$desc}");
                return false;
            }

            $result = $json['result'] ?? [];
            $this->line('  URL             : ' . ($result['url'] ?: '(kosong)'));
            $this->line('  IP address      : ' . ($result['ip_address'] ?? '-'));
            $this->line('  Pending updates : ' . ($result['pending_update_count'] ?? 0));
            if (!empty($result['last_error_message'])) {
                $this->warn('  Last error      : ' . $result['last_error_message']);
            } else {
                $this->info('  Last error      : (tidak ada error)');
            }

            return true;
        } catch (\Throwable $e) {
            $this->error('Exception saat memanggil getWebhookInfo: ' . $e->getMessage());
            return false;
        }
    }
}
