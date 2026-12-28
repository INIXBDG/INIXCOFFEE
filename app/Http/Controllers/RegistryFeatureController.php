<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RegistryFeature;
use App\Models\User;
use App\Models\DailyActivity;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use App\Models\Tickets;
use App\Models\karyawan;
use App\Notifications\RegistryFeatureNotification;
use App\Services\TicketPicResolver;
use App\Services\TicketTelegramService;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class RegistryFeatureController extends Controller
{

    public function index()
    {
        return view('registry.index');
    }

    public function getRegistry(Request $request)
    {
        $query = RegistryFeature::with([
            'pengerja.karyawan',
        ])->orderBy('created_at', 'desc');

        if ($request->filled('tahun') && $request->tahun !== 'all') {
            $query->whereYear('created_at', $request->tahun);
        }
        if ($request->filled('bulan') && $request->bulan !== 'all' && is_numeric($request->bulan)) {
            $query->whereMonth('created_at', $request->bulan);
        }
        if ($request->filled('minggu') && $request->minggu !== 'all' && is_numeric($request->minggu)) {
            $m = (int)$request->minggu;
            $startDay = ($m - 1) * 7 + 1;
            $endDay = $m >= 5 ? 31 : $m * 7;
            $query->whereBetween(\Illuminate\Support\Facades\DB::raw('DAY(created_at)'), [$startDay, $endDay]);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('tipe') && $request->tipe !== 'all') {
            $query->where('tipe', $request->tipe);
        }

        $daftar_tugas = $query->get();

        return response()->json([
            'data' => $daftar_tugas
        ]);
    }

    public function getSummary(Request $request)
    {
        $tahun = $request->query('tahun', now()->year);
        $bulan = $request->query('bulan', 'all');
        $minggu = $request->query('minggu', 'all');
        $status = $request->query('status', 'all');
        $tipe = $request->query('tipe', 'all');

        $query = RegistryFeature::query();

        if ($tahun && $tahun !== 'all' && is_numeric($tahun)) {
            $query->whereYear('created_at', $tahun);
        }
        if ($bulan && $bulan !== 'all' && is_numeric($bulan)) {
            $query->whereMonth('created_at', $bulan);
        }
        if ($minggu && $minggu !== 'all' && is_numeric($minggu)) {
            $m = (int)$minggu;
            $startDay = ($m - 1) * 7 + 1;
            $endDay = $m >= 5 ? 31 : $m * 7;
            $query->whereBetween(\Illuminate\Support\Facades\DB::raw('DAY(created_at)'), [$startDay, $endDay]);
        }
        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }
        if ($tipe && $tipe !== 'all') {
            $query->where('tipe', $tipe);
        }

        $allData = $query->get();

        $totalTugas = $allData->count();
        $selesaiCount = $allData->where('status', 'Selesai')->count();
        $dalamProsesCount = $allData->where('status', 'Dalam proses')->count();
        $belumDimulaiCount = $allData->where('status', 'Belum dimulai')->count();

        $totalEstimasiMenit = $allData->sum(function ($item) {
            return is_numeric($item->waktu_perkiraan) ? (int)$item->waktu_perkiraan : 0;
        });
        $totalEstimasiJam = round($totalEstimasiMenit / 60, 1);

        $selesaiItems = $allData->filter(function ($item) {
            return $item->status === 'Selesai' && $item->tanggal_mulai && $item->tanggal_akhir;
        });

        $totalDurasiMenit = $selesaiItems->sum(function ($item) {
            return \Carbon\Carbon::parse($item->tanggal_akhir)->diffInMinutes(\Carbon\Carbon::parse($item->tanggal_mulai));
        });

        $avgDurasiMenit = $selesaiItems->count() > 0 ? round($totalDurasiMenit / $selesaiItems->count()) : 0;
        $days = floor($avgDurasiMenit / 1440);
        $remMinutes = $avgDurasiMenit % 1440;
        $hours = floor($remMinutes / 60);
        $mins = $remMinutes % 60;
        $avgDurasiHuman = ($days > 0 ? "{$days} Hari " : "") . ($hours > 0 ? "{$hours} Jam " : "") . "{$mins} Menit";
        if ($avgDurasiMenit == 0) $avgDurasiHuman = "0 Jam";

        $statusCounts = [
            'Selesai' => $selesaiCount,
            'Dalam proses' => $dalamProsesCount,
            'Belum dimulai' => $belumDimulaiCount,
        ];

        $tipeCounts = $allData->groupBy(fn($i) => $i->tipe ?: 'Lainnya')->map->count();
        $pemilikCounts = $allData->groupBy(fn($i) => $i->pemilik ?: 'Tanpa Pemilik')->map->count()->sortDesc()->take(10);
        
        $pengerjaCounts = $allData->load('pengerja.karyawan')->groupBy(function ($item) {
            if ($item->pengerja && $item->pengerja->karyawan && $item->pengerja->karyawan->kode_karyawan) {
                return $item->pengerja->karyawan->kode_karyawan;
            }
            return $item->pengerja?->name ?: 'Belum Ditugaskan';
        })->map->count()->sortDesc();

        $targetYear = ($tahun && $tahun !== 'all' && is_numeric($tahun)) ? (int)$tahun : (int)now()->year;
        $monthlyCreated = [];
        $monthlyCompleted = [];
        $monthsLabel = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        for ($m = 1; $m <= 12; $m++) {
            $createdQuery = RegistryFeature::whereYear('created_at', $targetYear)->whereMonth('created_at', $m);
            $completedQuery = RegistryFeature::where('status', 'Selesai')->whereYear('tanggal_akhir', $targetYear)->whereMonth('tanggal_akhir', $m);

            if ($status && $status !== 'all') {
                $createdQuery->where('status', $status);
            }
            if ($tipe && $tipe !== 'all') {
                $createdQuery->where('tipe', $tipe);
                $completedQuery->where('tipe', $tipe);
            }

            $monthlyCreated[] = $createdQuery->count();
            $monthlyCompleted[] = $completedQuery->count();
        }

        return response()->json([
            'kpi' => [
                'total' => $totalTugas,
                'selesai' => $selesaiCount,
                'dalam_proses' => $dalamProsesCount,
                'belum_dimulai' => $belumDimulaiCount,
                'total_estimasi_jam' => $totalEstimasiJam,
                'avg_durasi_human' => $avgDurasiHuman,
            ],
            'by_status' => [
                'labels' => array_keys($statusCounts),
                'values' => array_values($statusCounts)
            ],
            'by_tipe' => [
                'labels' => $tipeCounts->keys()->values()->all(),
                'values' => $tipeCounts->values()->values()->all()
            ],
            'by_pemilik' => [
                'labels' => $pemilikCounts->keys()->values()->all(),
                'values' => $pemilikCounts->values()->values()->all()
            ],
            'by_pengerja' => [
                'labels' => $pengerjaCounts->keys()->values()->all(),
                'values' => $pengerjaCounts->values()->values()->all()
            ],
            'monthly_trend' => [
                'year' => $targetYear,
                'labels' => $monthsLabel,
                'created' => $monthlyCreated,
                'completed' => $monthlyCompleted
            ]
        ]);
    }

    public function create()
    {
        $users = User::with('karyawan')
                     ->get()
                     ->sortBy('name');

        $permissions = Permission::all();
        $unwantedWords = ['Create', 'Delete', 'View', 'Edit'];

        $permissionFeatures = $permissions->pluck('name')->map(function ($name) use ($unwantedWords) {
            $cleanedName = str_replace($unwantedWords, '', $name);
            return trim($cleanedName);
        })->filter()->unique();

        $registryFeatures = RegistryFeature::whereNotNull('fitur')->pluck('fitur')->unique();

        $features = $permissionFeatures->merge($registryFeatures)->filter()->unique()->sort()->values();

        $jabatans = User::whereNotNull('jabatan')->pluck('jabatan')->unique()->sort()->values();

        $assignedTickets = RegistryFeature::whereNotNull('ticket_id')->pluck('ticket_id');

        $tickets = Tickets::select('ticket_id', 'detail_kendala', 'divisi', 'kategori')
            ->where('keperluan', 'Programming')
            ->whereNotIn('ticket_id', $assignedTickets)
            ->whereBetween('created_at', [
                now()->subWeek()->startOfWeek(),
                now()->endOfWeek()
            ])
            ->get();

        return view('registry.create', compact('users', 'features', 'tickets', 'jabatans'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tugas'           => 'required|string|max:255',
            'fitur'           => 'required|string|max:255',
            'tipe'            => 'required|string|max:100',
            'pengerja_id'     => 'nullable|exists:users,id',
            'catatan'         => 'nullable|string',
            'pemilik'         => 'required|string',
            'fakta'           => 'required|string',
            'harapan'         => 'required|string',
            'waktu_perkiraan' => 'nullable|integer|min:1',
            'ticket_id'       => 'nullable|string|exists:tickets,ticket_id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $validatedData = $validator->validated();
        $validatedData['status'] = 'Belum dimulai';

        $tugasBaru = RegistryFeature::create($validatedData);

        $dailyActivity = DailyActivity::create([
            'user_id'     => $tugasBaru->pengerja_id ?? auth()->id(),
            'id_task'     => $tugasBaru->id,
            'activity'    => $tugasBaru->tipe . ' - ' . $tugasBaru->fitur,
            'status'      => 'On Progres',
            'description' => $tugasBaru->tugas,
        ]);

        $tugasBaru->update([
            'daily_activity_id' => $dailyActivity->id
        ]);

        $koordinatorKaryawan = karyawan::where('jabatan', 'Koordinator ITSM')->first();
        if ($koordinatorKaryawan) {
            $userKoordinator = User::where('karyawan_id', $koordinatorKaryawan->id)->first();

            if ($userKoordinator) {
                $to = $koordinatorKaryawan->nama_lengkap;
                $path = route('registry.edit', $tugasBaru->id);
                $type = 'Mengajukan Tugas Baru (Registry Feature)';

                $notifData = [
                    'tanggal'   => now(),
                    'status'    => 'Menunggu Review Estimasi Waktu',
                    'ticket_id' => $tugasBaru->ticket_id ?? '-',
                    'tugas'     => $tugasBaru->tugas,
                    'fitur'     => $tugasBaru->fitur,
                    'tipe'      => $tugasBaru->tipe,
                    'pemilik'   => $tugasBaru->pemilik,
                    'fakta'     => $tugasBaru->fakta,
                    'harapan'   => $tugasBaru->harapan,
                ];

                NotificationFacade::send(
                    $userKoordinator,
                    new RegistryFeatureNotification($notifData, $path, $to, $type, $userKoordinator->id)
                );
            }
        }

        return redirect()->route('registry.index')
                         ->with('success', 'Tugas baru berhasil ditambahkan dan notifikasi review telah dikirim ke Koordinator ITSM.');
    }

    public function edit(RegistryFeature $tugas)
    {
        $users = User::with('karyawan')->get();

        $permissions = Permission::all();
        $unwantedWords = ['Create', 'Delete', 'View', 'Edit'];

        $features = $permissions->pluck('name')->map(function ($name) use ($unwantedWords) {
            $cleanedName = str_replace($unwantedWords, '', $name);
            return trim($cleanedName);
        })->filter()->unique()->sort()->values();

        return view('registry.edit', compact('tugas', 'users', 'features'));
    }

    public function update(Request $request, RegistryFeature $tugas)
    {
        $validator = Validator::make($request->all(), [
            'ticket_id'       => 'nullable|string',
            'tugas'           => 'required|string|max:255',
            'fitur'           => 'required|string|max:255',
            'tipe'            => 'required|string|max:100',
            'pemilik'         => 'required|string',
            'pengerja_id'     => 'nullable|exists:users,id',
            'fakta'           => 'required|string',
            'harapan'         => 'required|string',
            'waktu_perkiraan' => 'nullable|integer|min:1',
            'tanggal_mulai'   => 'nullable|date',
            'tanggal_akhir'   => 'nullable|date|after_or_equal:tanggal_mulai',
            'catatan'         => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $validatedData = $validator->validated();
        $tugas->update($validatedData);

        $jabatanPengguna = optional(auth()->user()->karyawan)->jabatan;

        if ($jabatanPengguna === 'Koordinator ITSM' && $tugas->pengerja_id) {

            $to = $tugas->pengerja->karyawan->nama_lengkap ?? $tugas->pengerja->name;
            $path = route('registry.index');
            $type = 'Tugas Telah Direview Koordinator ITSM';

            $notifData = [
                'tanggal'         => now(),
                'status'          => 'Telah direview',
                'ticket_id'       => $tugas->ticket_id ?? '-',
                'tugas'           => $tugas->tugas,
                'fitur'           => $tugas->fitur,
                'tipe'            => $tugas->tipe,
                'pemilik'         => $tugas->pemilik,
                'fakta'           => $tugas->fakta,
                'harapan'         => $tugas->harapan,
                'waktu_perkiraan' => $tugas->waktu_perkiraan,
                'catatan'         => $tugas->catatan,
            ];

            NotificationFacade::send(
                $tugas->pengerja,
                new RegistryFeatureNotification($notifData, $path, $to, $type, $tugas->pengerja->id)
            );
        }

        return redirect()->route('registry.index')
                         ->with('success', 'Tugas berhasil diperbarui.');
    }

    public function startTask(Request $request, RegistryFeature $tugas)
    {
        $request->validate([
            'tanggal_mulai' => 'required|date'
        ]);

        if ($tugas->status != 'Belum dimulai') {
            return redirect()->back()
                             ->with('error', 'Tugas ini tidak dapat dimulai (mungkin sudah berjalan atau selesai).');
        }

        $tugas->update([
            'status' => 'Dalam proses',
            'tanggal_mulai' => $request->tanggal_mulai
        ]);

        // Logika Pembaruan Start Date dan Status pada Daily Activity
        $dailyActivity = null;
        if ($tugas->daily_activity_id) {
            $dailyActivity = DailyActivity::find($tugas->daily_activity_id);
        } else {
            // Cadangan untuk data lama sebelum migrasi
            $dailyActivity = DailyActivity::where('id_task', $tugas->id)->first();
        }

        if ($dailyActivity) {
            $dailyActivity->start_date = $request->tanggal_mulai;
            $dailyActivity->updateStatus('On Progres'); // Memanggil fungsi kustom dari Model

            // Perbarui ID jika menggunakan mekanisme cadangan
            if (is_null($tugas->daily_activity_id)) {
                $tugas->update(['daily_activity_id' => $dailyActivity->id]);
            }
        }

        // Logika Pembaruan Status Ticket & Sinkronisasi Telegram
        if ($tugas->ticket_id) {
            $ticket = $this->findLinkedTicket($tugas->ticket_id);
            if ($ticket && !in_array($ticket->status, ['Selesai', 'Terkendala'], true)) {
                $waktuMulai = \Carbon\Carbon::parse($request->tanggal_mulai);
                $wasAlreadyInProgress = $ticket->status === 'Di Proses';
                $picName = $this->resolveRegistryTicketPic($tugas, $ticket->pic);

                $updatePayload = [
                    'penanganan' => $ticket->penanganan ?: 'Sedang Diperbaiki',
                    'status'     => 'Di Proses',
                    'pic'        => $picName,
                ];

                // Pertahankan waktu respons awal jika tiket sudah diterima sebelumnya (mis. via Telegram/Web)
                if (empty($ticket->tanggal_response)) {
                    $updatePayload['tanggal_response'] = $waktuMulai->toDateString();
                }
                if (empty($ticket->jam_response)) {
                    $updatePayload['jam_response'] = $waktuMulai->toTimeString();
                }

                $ticket->update($updatePayload);

                if (!$wasAlreadyInProgress) {
                    $telegram = app(TicketTelegramService::class);
                    $telegram->syncTicketMessage($ticket);
                    $telegram->sendTicketStatusUpdate('accepted', $ticket, $picName);
                }
            }
        }

        return redirect()->route('registry.index')
                         ->with('success', 'Tugas "' . $tugas->tugas . '" telah dimulai dan tiket diterima.');
    }

    private function findLinkedTicket(string|int $ticketRef): ?Tickets
    {
        $ref = trim((string) $ticketRef);
        if ($ref === '') {
            return null;
        }

        if (ctype_digit($ref)) {
            return Tickets::where('id', (int) $ref)->orWhere('ticket_id', $ref)->first();
        }

        return Tickets::where('ticket_id', $ref)->first();
    }

    private function resolveRegistryTicketPic(RegistryFeature $tugas, ?string $existingPic = null): ?string
    {
        if ($existingPic !== null && trim($existingPic) !== '') {
            return trim($existingPic);
        }

        $resolver = app(TicketPicResolver::class);
        $pengerja = $tugas->relationLoaded('pengerja') ? $tugas->pengerja : $tugas->pengerja()->with('karyawan')->first();
        if ($pengerja) {
            $fromPengerja = $resolver->canonicalNameForUser($pengerja);
            if ($fromPengerja !== null && trim($fromPengerja) !== '') {
                return trim($fromPengerja);
            }
        }

        return $resolver->canonicalNameForUser(auth()->user());
    }

    public function finishTask(Request $request, RegistryFeature $tugas)
    {
        $request->validate([
            'tanggal_akhir' => 'required|date',
            'kesulitan'     => 'nullable|string',
            'keterangan'    => 'nullable|string',
            'penanganan'    => 'nullable|string',
        ]);

        if (!is_null($tugas->tanggal_akhir)) {
            return redirect()->back()
                             ->with('error', 'Tugas ini sudah memiliki tanggal selesai.');
        }

        if (is_null($tugas->tanggal_mulai)) {
            return redirect()->back()
                             ->with('error', 'Tugas ini belum dimulai, tidak bisa ditandai selesai.');
        }

        $tugas->update([
            'status' => 'Selesai',
            'tanggal_akhir' => $request->tanggal_akhir
        ]);

        $dailyActivity = null;
        if ($tugas->daily_activity_id) {
            $dailyActivity = DailyActivity::find($tugas->daily_activity_id);
        } else {
            $dailyActivity = DailyActivity::where('id_task', $tugas->id)->first();
        }

        if ($dailyActivity) {
            $dailyActivity->end_date = $request->tanggal_akhir;
            $dailyActivity->updateStatus('Selesai');

            if (is_null($tugas->daily_activity_id)) {
                $tugas->update(['daily_activity_id' => $dailyActivity->id]);
            }
        }

        // Logika Pembaruan Ticket dan Webhook Telegram
        if ($tugas->ticket_id) {
            $ticket = $this->findLinkedTicket($tugas->ticket_id);
            if ($ticket && !in_array($ticket->status, ['Selesai', 'Terkendala'], true)) {
                $waktuAkhir = \Carbon\Carbon::parse($request->tanggal_akhir);
                $picName = $this->resolveRegistryTicketPic($tugas, $ticket->pic);

                $updatePayload = [
                    'status'            => 'Selesai',
                    'tanggal_selesai'   => $waktuAkhir->toDateString(),
                    'jam_selesai'       => $waktuAkhir->toTimeString(),
                    'tingkat_kesulitan' => $request->kesulitan,
                    'keterangan'        => $request->keterangan,
                    'penanganan'        => $request->penanganan,
                    'pic'               => $picName,
                ];

                if (empty($ticket->tanggal_response)) {
                    $updatePayload['tanggal_response'] = $waktuAkhir->toDateString();
                }
                if (empty($ticket->jam_response)) {
                    $updatePayload['jam_response'] = $waktuAkhir->toTimeString();
                }

                $ticket->update($updatePayload);

                $pembuatTiket = User::whereHas('karyawan', function ($query) use ($ticket) {
                    $query->whereRaw('LOWER(TRIM(nama_lengkap)) = ?', [strtolower(trim((string) $ticket->nama_karyawan))]);
                })->first();

                if ($pembuatTiket) {
                    \Illuminate\Support\Facades\Notification::send($pembuatTiket, new \App\Notifications\SurveyReminderNotification($ticket));
                }

                $telegram = app(TicketTelegramService::class);
                $telegram->syncTicketMessage($ticket);
                $telegram->sendTicketStatusUpdate(
                    'finished',
                    $ticket,
                    $picName,
                    $request->keterangan
                );
            }
        }

        return redirect()->route('registry.index')
                         ->with('success', 'Tugas "' . $tugas->tugas . '" telah ditandai Selesai dan tiket diselesaikan.');
    }

    public function destroy(RegistryFeature $tugas)
    {
        $tugas->delete();

        return redirect()->route('registry.index')
                         ->with('success', 'Tugas berhasil dihapus.');
    }
}

