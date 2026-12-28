<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class WebsiteInixApiClient
{
    private string $baseUrl;
    private string $token;
    private int $connectTimeout;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.website_inix.url', 'https://inixindobdg.co.id/api'), '/');
        $this->token = (string) config('services.website_inix.token', '');
        $this->connectTimeout = (int) config('services.website_inix.connect_timeout', 5);
        $this->timeout = (int) config('services.website_inix.timeout', 10);
    }

    private function baseClient(): PendingRequest
    {
        $client = Http::baseUrl($this->baseUrl)
            ->acceptJson()
            ->withHeaders([
                'Accept-Encoding' => 'gzip, deflate',
                'Connection' => 'keep-alive',
            ])
            ->withOptions([
                'decode_content' => true,
            ])
            ->connectTimeout($this->connectTimeout)
            ->timeout($this->timeout);

        if ($this->token !== '') {
            $client = $client->withToken($this->token);
        }

        return $client;
    }

    /**
     * Request GET idempotent dengan retry ringan khusus ConnectionException.
     */
    public function get(string $path, array $query = []): Response
    {
        return $this->baseClient()
            ->retry(2, 150, fn ($exception) => $exception instanceof ConnectionException, throw: false)
            ->get($path, $query);
    }

    public function getArticles(?int $year = null): Response
    {
        $query = $year !== null ? ['year' => $year] : [];

        return $this->get('/articles', $query);
    }
}
