<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ContactWebNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class ContactwebController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255',
            'instansi' => 'required|string|max:255',
            'no_wa'    => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'pesan'    => 'required|string|max:5000',
        ]);

        $idempotencyHeader = trim((string) $request->header('Idempotency-Key', ''));
        $idempotencyKey = 'api:contact_web:' . ($idempotencyHeader !== ''
            ? hash('sha256', $idempotencyHeader)
            : hash('sha256', strtolower(trim($validated['email'])) . '|' . trim($validated['pesan'])));

        if (!Cache::add($idempotencyKey, true, now()->addSeconds(60))) {
            return response()->json([
                'success'   => true,
                'duplicate' => true,
                'message'   => 'Pesan sudah diterima sebelumnya.',
                'data'      => $validated,
            ], 200);
        }

        try {
            $users = User::query()
                ->select(['id', 'username', 'jabatan', 'status_akun'])
                ->where('status_akun', '1')
                ->whereIn('jabatan', ['Tim Digital', 'Customer Care', 'Project Administrator & Business Support'])
                ->get();

            if ($users->isEmpty()) {
                Log::warning('ContactwebController@store: tidak ada penerima notifikasi aktif.');
                return response()->json([
                    'success' => true,
                    'message' => 'Pesan diterima, tetapi tidak ada penerima notifikasi',
                ], 200);
            }

            $type = 'Pesan Contact Us Website INIXINDO';
            $path = 'https://inixindobdg.co.id';

            foreach ($users as $user) {
                NotificationFacade::send($user, new ContactWebNotification($validated, $path, $type, $user->id));
            }

            Log::info('ContactwebController@store: notifikasi kontak terkirim.', [
                'recipients_count' => $users->count(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Pesan berhasil dikirim!',
                'data'    => $validated,
            ], 201);
        } catch (\Throwable $e) {
            Cache::forget($idempotencyKey);
            Log::error('Error in ContactwebController@store', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error'   => 'Terjadi kesalahan server.',
            ], 500);
        }
    }
}
