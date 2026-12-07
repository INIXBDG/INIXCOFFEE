<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PaymentSuccesfromWebNotification;
use App\Notifications\RequestPenawaranNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class PaymentSuccesController extends Controller
{
    public function receivePayment(Request $request)
    {
        $recive = $request->validate([
            'nama'           => 'required|string|max:255',
            'instansi'       => 'nullable|string|max:255',
            'email'          => 'required|email|max:255',
            'total_harga'    => 'required|numeric|min:0',
            'cartItems'      => 'required|array|min:1',
            'paymentResult'  => 'required|array',
            'transaksi_uuid' => 'required|string|max:100',
        ]);

        $idempotencyHeader = trim((string) $request->header('Idempotency-Key', ''));
        $idempotencyKey = 'api:payment_web:' . hash('sha256', $idempotencyHeader !== '' ? $idempotencyHeader : $recive['transaksi_uuid']);

        if (!Cache::add($idempotencyKey, true, now()->addHours(24))) {
            return response()->json([
                'success'   => true,
                'duplicate' => true,
                'message'   => 'Notifikasi pembayaran untuk transaksi ini sudah diproses.',
                'data'      => $recive,
            ], 200);
        }

        try {
            $recive['tanggal'] = now();
            $data = $recive;

            $users = User::query()
                ->select(['id', 'username', 'jabatan', 'status_akun'])
                ->where('status_akun', '1')
                ->whereIn('jabatan', ['Customer Care', 'Tim Digital', 'Project Administrator & Business Support'])
                ->get();

            if ($users->isEmpty()) {
                Log::warning('Penerima notifikasi receivePayment tidak ditemukan.', [
                    'transaksi_uuid' => $recive['transaksi_uuid'],
                ]);
            }

            $type = 'Pembayaran dari Web';
            $path = 'https://inixindobdg.co.id';

            foreach ($users as $user) {
                NotificationFacade::send($user, new PaymentSuccesfromWebNotification($data, $path, $type, $user->id));
            }

            Log::info('PaymentSuccesController@receivePayment: notifikasi pembayaran terkirim.', [
                'transaksi_uuid'   => $recive['transaksi_uuid'],
                'recipients_count' => $users->count(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data pembayaran diterima dengan sukses dan notifikasi telah dikirim',
                'data'    => $recive,
            ], 200);
        } catch (\Throwable $e) {
            Cache::forget($idempotencyKey);
            Log::error('Gagal memproses receivePayment', [
                'transaksi_uuid' => $recive['transaksi_uuid'] ?? null,
                'message'        => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error'   => 'Terjadi kesalahan server',
            ], 500);
        }
    }

    public function requestPenawaran(Request $request)
    {
        $validated = $request->validate([
            'nama_materi'  => 'required|string|max:255',
            'nama_lengkap' => 'nullable|string|max:255',
            'tipe'         => 'nullable|string|max:100',
            'kelas'        => 'nullable|string|max:100',
            'email'        => 'required|email|max:255',
            'no_telepon'   => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'instansi'     => 'required|string|max:255',
            'pax'          => 'required|numeric|min:1',
            'id'           => 'required|string|max:100',
        ]);

        $validated['pax'] = (string) $validated['pax'];

        $idempotencyHeader = trim((string) $request->header('Idempotency-Key', ''));
        $idempotencyKey = 'api:request_penawaran:' . ($idempotencyHeader !== ''
            ? hash('sha256', $idempotencyHeader)
            : hash('sha256', strtolower(trim($validated['email'])) . '|' . $validated['id'] . '|' . $validated['pax']));

        if (!Cache::add($idempotencyKey, true, now()->addSeconds(60))) {
            return response()->json([
                'success'   => true,
                'duplicate' => true,
                'message'   => 'Data permintaan penawaran sudah diterima sebelumnya.',
                'data'      => $validated,
            ], 200);
        }

        try {
            $validated['tanggal'] = now();
            $data = $validated;

            $users = User::query()
                ->select(['id', 'username', 'jabatan', 'status_akun'])
                ->where('status_akun', '1')
                ->whereIn('jabatan', ['Customer Care', 'Tim Digital', 'Project Administrator & Business Support'])
                ->get();

            if ($users->isEmpty()) {
                Log::warning('Penerima notifikasi requestPenawaran tidak ditemukan.');
            }

            $type = 'Request Penawaran';
            $path = 'https://inixindobdg.co.id';

            foreach ($users as $user) {
                NotificationFacade::send($user, new RequestPenawaranNotification($data, $path, $type, $user->id));
            }

            Log::info('PaymentSuccesController@requestPenawaran: notifikasi penawaran terkirim.', [
                'recipients_count' => $users->count(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data permintaan penawaran diterima dengan sukses dan notifikasi telah dikirim',
                'data'    => $validated,
            ], 200);
        } catch (\Throwable $e) {
            Cache::forget($idempotencyKey);
            Log::error('Gagal memproses requestPenawaran', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error'   => 'Terjadi kesalahan server',
            ], 500);
        }
    }
}
