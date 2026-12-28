<?php

namespace App\Http\Controllers;

use App\Models\eksam;
use App\Models\PenilaianExam;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RekapPenilaianExamController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'can:Fitur Penilaian Exam']);
    }

    public function indexRekap()
    {
        return view('rekappenilaianexam.index');
    }

    public function getRekapPenilaian(Request $request)
    {
        $tahun = (int) $request->get('tahun', now()->year);
        $bulan = (int) $request->get('bulan', now()->month);

        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = now()->year;
        }
        if ($bulan < 1 || $bulan > 12) {
            $bulan = now()->month;
        }

        $startOfMonth = Carbon::create($tahun, $bulan, 1)->toDateString();
        $endOfMonth = Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString();
        $startDateTime = $startOfMonth . ' 00:00:00';
        $endDateTime = $endOfMonth . ' 23:59:59';

        $exams = eksam::with([
            'materi:id,nama_materi',
            'perusahaan:id,nama_perusahaan',
            'rkm:id,materi_key,perusahaan_key,exam',
            'rkm.materi:id,nama_materi',
            'rkm.perusahaan:id,nama_perusahaan',
            'penilaianExam' => function ($query) {
                $query->orderByDesc('created_at');
            },
        ])
            ->withCount('registexam')
            ->whereHas('rkm')
            ->where(function ($query) use ($startOfMonth, $endOfMonth, $startDateTime, $endDateTime) {
                $query->where(function ($range) use ($startOfMonth, $endOfMonth) {
                    $range->whereNotNull('tanggal_mulai')
                        ->whereNotNull('tanggal_selesai')
                        ->whereDate('tanggal_mulai', '<=', $endOfMonth)
                        ->whereDate('tanggal_selesai', '>=', $startOfMonth);
                })->orWhere(function ($fallback) use ($startDateTime, $endDateTime) {
                    $fallback->whereNull('tanggal_mulai')
                        ->where(function ($inner) use ($startDateTime, $endDateTime) {
                            $inner->whereHas('penilaianExam', function ($pq) use ($startDateTime, $endDateTime) {
                                $pq->whereBetween('created_at', [$startDateTime, $endDateTime]);
                            })->orWhereHas('rkm.penilaianExam', function ($pq) use ($startDateTime, $endDateTime) {
                                $pq->whereNull('id_exam')
                                    ->whereBetween('created_at', [$startDateTime, $endDateTime]);
                            });
                        });
                });
            })
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        // Data historis penilaian_exams (sebelum kolom id_exam ada) dikelompokkan berdasarkan id_rkm
        $rkmIds = $exams->pluck('id_rkm')->filter()->unique()->values()->all();
        $legacyFeedbackByRkm = collect();
        $firstExamIdByRkm = [];

        if (!empty($rkmIds)) {
            $legacyFeedbackByRkm = PenilaianExam::whereNull('id_exam')
                ->whereIn('id_rkm', $rkmIds)
                ->orderByDesc('created_at')
                ->get()
                ->groupBy('id_rkm');

            // Hindari penghitungan ganda jika 1 RKM punya lebih dari 1 eksams:
            // tempelkan data legacy (id_exam IS NULL) pada eksam paling awal dari RKM tersebut.
            $firstExamIdByRkm = eksam::whereIn('id_rkm', $rkmIds)
                ->selectRaw('id_rkm, MIN(id) as first_exam_id')
                ->groupBy('id_rkm')
                ->pluck('first_exam_id', 'id_rkm')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $data = $exams->map(function (eksam $exam) use ($legacyFeedbackByRkm, $firstExamIdByRkm) {
            $penilaian = $exam->penilaianExam;

            $isPrimaryExamForRkm = isset($firstExamIdByRkm[$exam->id_rkm])
                && $firstExamIdByRkm[$exam->id_rkm] === (int) $exam->id;

            if ($isPrimaryExamForRkm && $legacyFeedbackByRkm->has($exam->id_rkm)) {
                $penilaian = $penilaian->concat($legacyFeedbackByRkm->get($exam->id_rkm));
            }

            $totalNilai = (int) $penilaian->sum('nilai_emote');
            $totalResponden = $penilaian->count();
            $pax = (int) $exam->pax;
            $pesertaDiassign = (int) ($exam->registexam_count ?? 0);
            $rataRata = $totalResponden > 0 ? round($totalNilai / $totalResponden, 2) : 0;

            // Komentar ditampilkan secara anonim tanpa nama peserta agar objektivitas tetap terjaga
            $komentarList = $penilaian
                ->filter(fn (PenilaianExam $p) => !empty(trim((string) $p->komentar)))
                ->map(fn (PenilaianExam $p) => [
                    'nilai_emote' => (int) $p->nilai_emote,
                    'komentar' => (string) $p->komentar,
                    'created_at' => $p->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-',
                ])
                ->values()
                ->all();

            $detailPenilaian = [
                'sangat_baik' => $penilaian->where('nilai_emote', 4)->count(),
                'baik' => $penilaian->where('nilai_emote', 3)->count(),
                'cukup' => $penilaian->where('nilai_emote', 2)->count(),
                'buruk' => $penilaian->where('nilai_emote', 1)->count(),
                'total_responden' => $totalResponden,
                'peserta_diassign' => $pesertaDiassign,
                'komentar_list' => $komentarList,
            ];

            $namaMateri = $exam->rkm?->materi?->nama_materi
                ?? ($exam->materi?->nama_materi ?? (is_string($exam->getRawOriginal('materi')) ? $exam->getRawOriginal('materi') : '-'));
            $namaPerusahaan = $exam->rkm?->perusahaan?->nama_perusahaan
                ?? ($exam->perusahaan?->nama_perusahaan ?? (is_string($exam->getRawOriginal('perusahaan')) ? $exam->getRawOriginal('perusahaan') : '-'));

            return [
                'id' => $exam->id,
                'id_rkm' => (int) $exam->id_rkm,
                'kode_exam' => $exam->kode_exam ?? '-',
                'nama_materi' => $namaMateri,
                'tanggal_pengajuan' => $exam->tanggal_pengajuan?->format('Y-m-d'),
                'tanggal_mulai' => $exam->tanggal_mulai?->format('Y-m-d'),
                'tanggal_selesai' => $exam->tanggal_selesai?->format('Y-m-d'),
                'nama_perusahaan' => $namaPerusahaan,
                'pax' => $pax,
                'peserta_diassign' => $pesertaDiassign,
                'total_responden' => $totalResponden,
                'rata_rata' => $rataRata,
                'total_nilai' => $totalNilai,
                'detail' => $detailPenilaian,
            ];
        })->values();

        return response()->json([
            'data' => $data,
        ]);
    }
}
