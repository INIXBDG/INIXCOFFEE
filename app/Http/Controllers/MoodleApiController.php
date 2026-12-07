<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MoodleApiController extends Controller
{
    /**
     * Mengambil data grades sharing knowledge langsung dari Moodle API
     * agar dapat dipanggil baik oleh endpoint HTTP maupun service internal tanpa loopback.
     */
    public function fetchGradesSharingKnowledgeData(): array
    {
        $apiUrl = (string) config('services.moodle.api_url', '');
        $apiUsername = (string) config('services.moodle.api_username', '');
        $apiPassword = (string) config('services.moodle.api_password', '');

        if ($apiUrl === '') {
            return [
                'ok' => false,
                'status' => 500,
                'message' => 'Konfigurasi Moodle API belum lengkap.',
                'data' => null,
            ];
        }

        $response = Http::withBasicAuth($apiUsername, $apiPassword)
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(15)
            ->get($apiUrl);

        if ($response->successful()) {
            return [
                'ok' => true,
                'status' => 200,
                'data' => $response->json(),
            ];
        }

        return [
            'ok' => false,
            'status' => $response->status(),
            'message' => 'API Request Failed',
            'data' => null,
        ];
    }

    public function fetchGradesSharingKnowledge()
    {
        try {
            $result = $this->fetchGradesSharingKnowledgeData();

            if ($result['ok']) {
                return response()->json([
                    'status' => 'success',
                    'source' => 'laravel_client',
                    'data' => $result['data'],
                ], 200);
            }

            return response()->json([
                'status' => 'error',
                'message' => $result['message'],
                'status_code' => $result['status'],
            ], $result['status'] ?: 502);
        } catch (Exception $e) {
            Log::error('MoodleApiController@fetchGradesSharingKnowledge error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Internal Server Error',
            ], 500);
        }
    }
}
