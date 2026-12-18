<?php

namespace App\Http\Controllers;

use App\Models\DokumentasiExam;
use App\Models\eksam;
use App\Models\PenilaianExam;
use App\Models\Perusahaan;
use App\Models\Peserta;
use App\Models\registexam;
use App\Models\Registrasi;
use App\Models\RKM;
use App\Services\InixlatteQrService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DaftarPesertaExamController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'can:Daftar Peserta Exam']);
    }

    public function operasionalIndex()
    {
        return view('daftarPesertaExam.operasional');
    }

    public function getOperasionalData(Request $request)
    {
        $statusFilter = (string) $request->get('status_filter', 'all');
        $hariIni = Carbon::today('Asia/Jakarta')->toDateString();

        $exams = eksam::with([
            'materi:id,nama_materi',
            'kodeeksam:kode_exam,nama_exam',
            'perusahaan:id,nama_perusahaan',
            'rkm:id,materi_key,perusahaan_key,pax,sales_key,status,tanggal_awal,tanggal_akhir,metode_kelas,exam',
            'rkm.materi:id,nama_materi',
            'rkm.perusahaan:id,nama_perusahaan',
            'approvalexam:id,id_exam,status,spv_sales,office_manager,technical_support',
            'registexam:id,id_exam,id_peserta,email',
            'registexam.peserta:id,nama,email',
        ])
            ->withCount(['registexam', 'penilaianExam'])
            ->whereHas('rkm')
            ->orderByRaw('CASE WHEN tanggal_mulai IS NULL OR tanggal_selesai IS NULL THEN 0 ELSE 1 END ASC')
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        // Hitung data legacy penilaian_exams (id_exam IS NULL) tanpa double counting untuk RKM multi-exam
        $rkmIds = $exams->pluck('id_rkm')->filter()->unique()->values()->all();
        $legacyCountByRkm = [];
        $firstExamIdByRkm = [];

        if (!empty($rkmIds)) {
            $legacyCountByRkm = PenilaianExam::whereNull('id_exam')
                ->whereIn('id_rkm', $rkmIds)
                ->selectRaw('id_rkm, COUNT(*) as cnt')
                ->groupBy('id_rkm')
                ->pluck('cnt', 'id_rkm')
                ->map(fn ($v) => (int) $v)
                ->all();

            $firstExamIdByRkm = eksam::whereIn('id_rkm', $rkmIds)
                ->selectRaw('id_rkm, MIN(id) as first_exam_id')
                ->groupBy('id_rkm')
                ->pluck('first_exam_id', 'id_rkm')
                ->map(fn ($v) => (int) $v)
                ->all();
        }

        $summary = [
            'total_exam' => 0,
            'belum_assign' => 0,
            'jadwal_belum_set' => 0,
            'aktif_hari_ini' => 0,
        ];

        $qrService = app(InixlatteQrService::class);

        $rows = $exams->map(function (eksam $exam) use ($hariIni, $legacyCountByRkm, $firstExamIdByRkm, $qrService, &$summary) {
            $pax = max(0, (int) $exam->pax);
            $rkmPax = (int) ($exam->rkm?->pax ?? 0);
            $assigned = (int) ($exam->registexam_count ?? 0);
            $tglMulai = $exam->tanggal_mulai?->format('Y-m-d');
            $tglSelesai = $exam->tanggal_selesai?->format('Y-m-d');

            $isPrimaryForRkm = isset($firstExamIdByRkm[$exam->id_rkm])
                && $firstExamIdByRkm[$exam->id_rkm] === (int) $exam->id;
            $feedbackCount = (int) ($exam->penilaian_exam_count ?? 0)
                + ($isPrimaryForRkm ? ($legacyCountByRkm[$exam->id_rkm] ?? 0) : 0);

            $hasSchedule = !empty($tglMulai) && !empty($tglSelesai);
            $isActiveToday = $hasSchedule && $hariIni >= $tglMulai && $hariIni <= $tglSelesai;

            $scheduleState = 'belum_diset';
            if ($hasSchedule) {
                if ($isActiveToday) {
                    $scheduleState = 'aktif';
                } elseif ($hariIni < $tglMulai) {
                    $scheduleState = 'akan_datang';
                } else {
                    $scheduleState = 'selesai';
                }
            }

            $isAssignIncomplete = $assigned < $pax || $assigned === 0;
            $needsAction = $isAssignIncomplete || !$hasSchedule;

            $summary['total_exam']++;
            if ($isAssignIncomplete) {
                $summary['belum_assign']++;
            }
            if (!$hasSchedule) {
                $summary['jadwal_belum_set']++;
            }
            if ($isActiveToday && $assigned > 0) {
                $summary['aktif_hari_ini']++;
            }

            $namaMateri = $exam->rkm?->materi?->nama_materi
                ?? ($exam->materi?->nama_materi ?? (is_string($exam->getRawOriginal('materi')) ? $exam->getRawOriginal('materi') : '-'));
            $namaPerusahaan = $exam->rkm?->perusahaan?->nama_perusahaan
                ?? ($exam->perusahaan?->nama_perusahaan ?? (is_string($exam->getRawOriginal('perusahaan')) ? $exam->getRawOriginal('perusahaan') : '-'));

            $pesertaNames = $exam->registexam
                ->map(fn ($reg) => $reg->peserta?->nama ?? $reg->email)
                ->filter()
                ->values()
                ->all();

            return [
                'id' => $exam->id,
                'id_rkm' => (int) $exam->id_rkm,
                'kode_exam' => $exam->kode_exam ?: '-',
                'nama_materi' => $namaMateri,
                'nama_perusahaan' => $namaPerusahaan,
                'tanggal_pengajuan' => $exam->tanggal_pengajuan?->format('Y-m-d'),
                'tanggal_mulai' => $tglMulai,
                'tanggal_selesai' => $tglSelesai,
                'pax' => $pax,
                'rkm_pax' => $rkmPax,
                'assigned_count' => $assigned,
                'feedback_count' => $feedbackCount,
                'peserta_names' => $pesertaNames,
                'tipe_exam' => $exam->status == '3' ? 'Exam Only' : 'Regular Exam',
                'approval_status' => $exam->approvalexam?->status ?? 'Belum Approval',
                'approval_ts' => (int) ($exam->approvalexam?->technical_support ?? 0),
                'schedule_state' => $scheduleState,
                'is_assign_incomplete' => $isAssignIncomplete,
                'has_schedule' => $hasSchedule,
                'is_active_today' => $isActiveToday,
                'needs_action' => $needsAction,
                'qr_payload' => $qrService->buildForExam($exam),
            ];
        });

        $filtered = $rows->filter(function (array $row) use ($statusFilter) {
            return match ($statusFilter) {
                'perlu_tindakan' => $row['needs_action'],
                'belum_assign' => $row['is_assign_incomplete'],
                'belum_jadwal' => !$row['has_schedule'],
                'aktif_hari_ini' => $row['is_active_today'],
                'lengkap' => !$row['needs_action'],
                default => true,
            };
        })->values();

        return response()->json([
            'success' => true,
            'summary' => $summary,
            'data' => $filtered,
        ]);
    }

    public function index()
    {
        return view('daftarPesertaExam.index');
    }

    public function getData()
    {
        try {
            $registExams = registexam::with([
                'peserta:id,nama',
                'exam.materi:id,nama_materi',
                'exam.rkm:id,materi_key,perusahaan_key',
                'exam.rkm.materi:id,nama_materi',
                'dokumentasiExam',
            ])
                ->whereHas('dokumentasiExam')
                ->latest()
                ->get();

            $data = $registExams->map(function ($item, $index) {
                $dokumen = $item->dokumentasiExam;

                return [
                    'no' => $index + 1,
                    'id' => $item->id,
                    'nama_peserta' => $item->peserta?->nama ?? '-',
                    'nama_materi' => $item->exam?->materi?->nama_materi ?? ($item->exam?->rkm?->materi?->nama_materi ?? '-'),
                    'nama_exam' => $dokumen?->nama_exam ?? '-',
                    'tanggal_pelaksanaan' => $dokumen?->tanggal_pelaksanaan ?? '-',
                    'skor' => $dokumen?->skor ?? '-',
                    'dokumentasi' => $dokumen?->dokumentasi,
                    'invoice' => $dokumen?->invoice ?? '-',
                    'keterangan_lulus' => $dokumen?->keterangan_lulus ?? 'Belum Exam',
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function isRegistrasiLocked(registexam $registrasi): bool
    {
        if ($registrasi->penilaianExam !== null) {
            return true;
        }

        $dokumen = $registrasi->dokumentasiExam;
        if (!$dokumen) {
            return false;
        }

        return !is_null($dokumen->skor)
            || !empty($dokumen->dokumentasi)
            || !empty($dokumen->invoice)
            || !empty($dokumen->keterangan_lulus);
    }

    public function create($id)
    {
        $exam = eksam::with([
            'materi',
            'rkm.materi',
            'rkm.perusahaan',
            'registexam.peserta',
            'registexam.dokumentasiExam',
            'registexam.penilaianExam',
        ])->findOrFail($id);

        $idPerusahaan = $exam->rkm ? $exam->rkm->perusahaan_key : null;
        if (!$idPerusahaan) {
            return redirect()->back()->with('error', 'Data RKM atau Perusahaan tidak ditemukan pada pengajuan exam ini.');
        }

        $perusahaan = Perusahaan::with(['peserta' => function ($query) {
            $query->orderBy('nama');
        }])->find($idPerusahaan);

        $pesertaRkm = collect();
        if ($exam->rkm) {
            $pesertaRkm = Registrasi::with('peserta')
                ->where('id_rkm', $exam->rkm->id)
                ->whereNull('deleted_at')
                ->get()
                ->pluck('peserta')
                ->filter()
                ->unique('id')
                ->sortBy('nama')
                ->values();
        }

        $rkmPesertaIds = $pesertaRkm->pluck('id')->map(fn ($v) => (int) $v)->all();

        $pesertaPerusahaan = $perusahaan ? $perusahaan->peserta : collect();
        $pesertaPerusahaanLain = $pesertaPerusahaan
            ->reject(fn ($p) => in_array((int) $p->id, $rkmPesertaIds, true))
            ->values();

        // Pastikan peserta yang sudah ter-assign tetap terlihat walau datanya di luar daftar perusahaan saat ini
        $existingDisplayedIds = array_merge(
            $rkmPesertaIds,
            $pesertaPerusahaanLain->pluck('id')->map(fn ($v) => (int) $v)->all()
        );
        $assignedExtra = $exam->registexam
            ->pluck('peserta')
            ->filter()
            ->reject(fn ($p) => in_array((int) $p->id, $existingDisplayedIds, true))
            ->unique('id')
            ->values();

        if ($assignedExtra->isNotEmpty()) {
            $pesertaPerusahaanLain = $assignedExtra->concat($pesertaPerusahaanLain)->values();
        }

        $pesertaTerdaftar = $exam->registexam
            ->pluck('id_peserta')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values()
            ->all();

        $pesertaTerkunci = [];
        foreach ($exam->registexam as $reg) {
            if ($this->isRegistrasiLocked($reg)) {
                $pesertaTerkunci[(int) $reg->id_peserta] = $reg->penilaianExam !== null
                    ? 'Sudah mengisi feedback exam'
                    : 'Sudah memiliki data dokumentasi/skor exam';
            }
        }

        return view('daftarPesertaExam.create', compact(
            'exam',
            'perusahaan',
            'pesertaRkm',
            'pesertaPerusahaanLain',
            'pesertaTerdaftar',
            'pesertaTerkunci'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_exam' => 'required|integer|exists:eksams,id',
            'peserta_id' => 'nullable|array',
            'peserta_id.*' => 'required|integer|distinct|exists:pesertas,id',
            'tanggal_mulai' => 'nullable|date|required_with:tanggal_selesai',
            'tanggal_selesai' => 'nullable|date|required_with:tanggal_mulai|after_or_equal:tanggal_mulai',
        ], [
            'peserta_id.array' => 'Data peserta tidak valid.',
            'tanggal_mulai.required_with' => 'Tanggal mulai exam wajib diisi jika tanggal selesai diisi.',
            'tanggal_selesai.required_with' => 'Tanggal selesai exam wajib diisi jika tanggal mulai diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai exam tidak boleh lebih awal dari tanggal mulai.',
        ]);

        DB::beginTransaction();

        try {
            $exam = eksam::with('rkm.materi')->lockForUpdate()->findOrFail($validated['id_exam']);
            $pesertaIds = array_values(array_unique(array_map('intval', $validated['peserta_id'] ?? [])));
            $maxPax = max(0, (int) $exam->pax);

            if (count($pesertaIds) > $maxPax) {
                DB::rollBack();

                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', 'Jumlah peserta yang dipilih (' . count($pesertaIds) . ') melebihi kuota pax exam (' . $maxPax . ').');
            }

            $existingRegistrations = registexam::with(['peserta', 'dokumentasiExam', 'penilaianExam'])
                ->where('id_exam', $exam->id)
                ->get();

            $existingPesertaIds = $existingRegistrations
                ->pluck('id_peserta')
                ->map(fn ($v) => (int) $v)
                ->all();

            // Validasi kepemilikan peserta baru (harus terdaftar di RKM ini atau milik perusahaan RKM)
            $rkmPesertaIds = $exam->rkm
                ? Registrasi::where('id_rkm', $exam->rkm->id)
                    ->whereNull('deleted_at')
                    ->pluck('id_peserta')
                    ->map(fn ($v) => (int) $v)
                    ->all()
                : [];

            $idPerusahaan = $exam->rkm?->perusahaan_key;
            $newPesertaIds = array_values(array_diff($pesertaIds, $existingPesertaIds));

            if (!empty($newPesertaIds) && $idPerusahaan) {
                $invalidPeserta = Peserta::whereIn('id', $newPesertaIds)
                    ->get()
                    ->filter(function (Peserta $peserta) use ($rkmPesertaIds, $idPerusahaan) {
                        return !in_array((int) $peserta->id, $rkmPesertaIds, true)
                            && (int) $peserta->perusahaan_key !== (int) $idPerusahaan;
                    });

                if ($invalidPeserta->isNotEmpty()) {
                    DB::rollBack();

                    return redirect()
                        ->back()
                        ->withInput()
                        ->with('error', 'Terdapat peserta yang bukan berasal dari kelas RKM maupun perusahaan terkait.');
                }
            }

            // Cek proteksi peserta terkunci sebelum uncheck
            $registrasiDihapus = $existingRegistrations->filter(
                fn (registexam $reg) => !in_array((int) $reg->id_peserta, $pesertaIds, true)
            );

            foreach ($registrasiDihapus as $registrasi) {
                if ($this->isRegistrasiLocked($registrasi)) {
                    DB::rollBack();
                    $namaPeserta = $registrasi->peserta?->nama ?? ('ID #' . $registrasi->id_peserta);
                    $alasan = $registrasi->penilaianExam !== null
                        ? 'sudah mengisi feedback exam'
                        : 'sudah memiliki data skor/dokumentasi exam';

                    return redirect()
                        ->back()
                        ->withInput()
                        ->with('error', "Peserta {$namaPeserta} tidak dapat di-uncheck karena {$alasan}.");
                }
            }

            // Opsional: perbarui tanggal pelaksanaan exam sekaligus dari halaman Assign Peserta
            if (!empty($validated['tanggal_mulai']) && !empty($validated['tanggal_selesai'])) {
                $exam->tanggal_mulai = $validated['tanggal_mulai'];
                $exam->tanggal_selesai = $validated['tanggal_selesai'];
            }

            $namaExam = $exam->materi?->nama_materi
                ?? ($exam->rkm?->materi?->nama_materi ?? (is_string($exam->getRawOriginal('materi')) ? $exam->getRawOriginal('materi') : ''));
            $defaultTanggalExam = $exam->tanggal_mulai?->format('Y-m-d') ?? now()->format('Y-m-d');

            $createdCount = 0;
            $skippedCount = 0;
            $deletedCount = 0;

            // 1. Hapus peserta yang di-uncheck (yang aman/tidak terkunci)
            foreach ($registrasiDihapus as $registrasi) {
                DokumentasiExam::where('id_registrasi', $registrasi->id)->delete();
                $registrasi->delete();
                $deletedCount++;
            }

            // 2. Proses peserta yang dicentang
            $existingByPeserta = $existingRegistrations->keyBy(fn (registexam $reg) => (int) $reg->id_peserta);

            foreach ($pesertaIds as $pesertaId) {
                $registExam = $existingByPeserta->get($pesertaId);

                if (!$registExam) {
                    $peserta = Peserta::findOrFail($pesertaId);

                    $registExam = registexam::create([
                        'id_exam' => $exam->id,
                        'id_peserta' => $pesertaId,
                        'email' => trim((string) $peserta->email),
                        'kode_exam' => $exam->kode_exam,
                        'tanggal_exam' => $defaultTanggalExam,
                        'pukul' => now()->format('H:i'),
                    ]);

                    DokumentasiExam::create([
                        'id_registrasi' => $registExam->id,
                        'nama_exam' => $namaExam,
                        'tanggal_pelaksanaan' => $defaultTanggalExam,
                    ]);

                    $createdCount++;
                } else {
                    if (!$registExam->dokumentasiExam) {
                        DokumentasiExam::create([
                            'id_registrasi' => $registExam->id,
                            'nama_exam' => $namaExam,
                            'tanggal_pelaksanaan' => $defaultTanggalExam,
                        ]);
                    }

                    $skippedCount++;
                }
            }

            // 3. Sinkronkan sisa kuota (total_pax) dengan jumlah peserta yang ter-assign
            $assignedCount = registexam::where('id_exam', $exam->id)->count();
            $exam->total_pax = max(0, $maxPax - $assignedCount);
            $exam->save();

            DB::commit();

            $message = "Berhasil menyimpan peserta exam ($createdCount baru didaftarkan, total $assignedCount/$maxPax pax)";

            if ($skippedCount > 0) {
                $message .= " | Tetap terdaftar: $skippedCount";
            }

            if ($deletedCount > 0) {
                $message .= " | Dihapus: $deletedCount";
            }

            return redirect()
                ->route('exam.operasional')
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal assign peserta exam: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function show(string $id)
    {
    }

    public function edit(string $id)
    {
        $registrasi = registexam::with([
            'peserta',
            'exam.materi',
            'exam.rkm' => function ($query) {
                $query->withTrashed();
            },
            'exam.rkm.perusahaan',
            'exam.rkm.instruktur',
        ])
        ->findOrFail($id);

        $perusahaan = $registrasi->exam?->rkm?->perusahaan ?? $registrasi->exam?->perusahaan;
        $instruktur = $registrasi->exam?->rkm?->instruktur ?? $registrasi->exam?->karyawan;

        $dokumentasi = DokumentasiExam::where('id_registrasi', $registrasi->id)->first();

        return view('daftarPesertaExam.edit', compact('registrasi', 'perusahaan', 'instruktur', 'dokumentasi'));
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'nama_exam' => 'required|string|max:255',
            'kategori_exam' => 'nullable|in:BNSP,Internasional,Inixcert,Authorize',
            'tanggal_pelaksanaan' => 'required|date',
            'jam_pelaksanaan' => 'required',
            'skor' => 'nullable|numeric',
            'dokumentasi' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'invoice' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'keterangan_lulus' => 'nullable|string|max:255',
        ], [
            'nama_exam.required' => 'Nama exam/kelas wajib diisi',
            'tanggal_pelaksanaan.required' => 'Tanggal pelaksanaan wajib diisi',
            'tanggal_pelaksanaan.date' => 'Format tanggal tidak valid',
            'skor.numeric' => 'Skor harus berupa angka',
            'dokumentasi.mimes' => 'Format file dokumentasi tidak didukung',
            'dokumentasi.max' => 'Ukuran file dokumentasi maksimal 10MB',
            'invoice.mimes' => 'Format file invoice tidak didukung',
            'invoice.max' => 'Ukuran file invoice maksimal 10MB',
        ]);

        try {
            $registrasi = registexam::findOrFail($id);
            $dokumentasi = DokumentasiExam::where('id_registrasi', $id)->first() ?? new DokumentasiExam();

            if ($request->hasFile('dokumentasi')) {
                if ($dokumentasi->dokumentasi && \Illuminate\Support\Facades\Storage::exists('public/' . $dokumentasi->dokumentasi)) {
                    \Illuminate\Support\Facades\Storage::delete('public/' . $dokumentasi->dokumentasi);
                }
                $file_dokumentasi = $request->file('dokumentasi');
                $path_dokumentasi = $file_dokumentasi->store('dokumentasi-exam', 'public');
                $validated['dokumentasi'] = $path_dokumentasi;
            } elseif ($dokumentasi->dokumentasi) {
                $validated['dokumentasi'] = $dokumentasi->dokumentasi;
            }

            if ($request->hasFile('invoice')) {
                if ($dokumentasi->invoice && \Illuminate\Support\Facades\Storage::exists('public/' . $dokumentasi->invoice)) {
                    \Illuminate\Support\Facades\Storage::delete('public/' . $dokumentasi->invoice);
                }
                $file_invoice = $request->file('invoice');
                $path_invoice = $file_invoice->store('invoice-exam', 'public');
                $validated['invoice'] = $path_invoice;
            } elseif ($dokumentasi->invoice) {
                $validated['invoice'] = $dokumentasi->invoice;
            }

            if ($dokumentasi->id) {
                $dokumentasi->update(array_merge($validated, [
                    'tanggal_pelaksanaan' => $validated['tanggal_pelaksanaan'],
                    'jam_pelaksanaan' => $validated['jam_pelaksanaan'],
                ]));
            } else {
                $dokumentasi->fill(array_merge($validated, [
                    'id_registrasi' => $registrasi->id,
                    'tanggal_pelaksanaan' => $validated['tanggal_pelaksanaan'],
                    'jam_pelaksanaan' => $validated['jam_pelaksanaan'],
                ]));
                $dokumentasi->save();
            }

            return redirect()
                ->route('daftar-peserta-exam.index')
                ->with('success', 'Data berhasil diperbarui');

        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function storePesertaAjax(Request $request)
    {
        $pesertaInput = collect($request->input('peserta', []))
            ->map(function ($row) {
                if (is_array($row) && isset($row['email'])) {
                    $row['email'] = strtolower(trim((string) $row['email']));
                }

                return $row;
            })
            ->all();

        $request->merge(['peserta' => $pesertaInput]);

        $validated = $request->validate([
            'id_perusahaan' => 'required|integer|exists:perusahaans,id',
            'peserta' => 'required|array|min:1',
            'peserta.*.nama' => 'required|string|max:255',
            'peserta.*.jenis_kelamin' => 'required|string|in:L,P',
            'peserta.*.email' => 'required|email|max:255|distinct|unique:pesertas,email',
            'peserta.*.no_hp' => 'required|string|max:20',
        ], [
            'peserta.*.email.distinct' => 'Terdapat email peserta yang duplikat pada form.',
            'peserta.*.email.unique' => 'Email peserta sudah terdaftar di database.',
        ]);

        try {
            $newPesertas = DB::transaction(function () use ($validated) {
                $created = [];
                foreach ($validated['peserta'] as $dataPeserta) {
                    $created[] = Peserta::create([
                        'nama' => Peserta::formatNama($dataPeserta['nama']),
                        'jenis_kelamin' => $dataPeserta['jenis_kelamin'],
                        'email' => $dataPeserta['email'],
                        'no_hp' => $dataPeserta['no_hp'],
                        'perusahaan_key' => $validated['id_perusahaan'],
                    ]);
                }

                return $created;
            });

            return response()->json([
                'success' => true,
                'data' => $newPesertas,
                'message' => 'Peserta berhasil ditambahkan.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }
}
