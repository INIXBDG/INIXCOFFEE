<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\eksam;
use App\Models\PenilaianExam;
use App\Models\registexam;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenilaianExamApiController extends Controller
{
    public function cekPesertaExam(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = $this->normalizeEmail($validated['email']);
        $hariIni = Carbon::today('Asia/Jakarta')->toDateString();

        $registrations = registexam::with([
            'peserta:id,nama,email',
            'exam.rkm:id,materi_key,perusahaan_key',
            'exam.rkm.materi:id,nama_materi',
            'exam.rkm.perusahaan:id,nama_perusahaan',
            'exam.materi:id,nama_materi',
            'exam.kodeeksam:kode_exam,nama_exam',
            'dokumentasiExam:id,id_registrasi,nama_exam,tanggal_pelaksanaan,jam_pelaksanaan',
            'penilaianExam:id,id_registexam',
        ])
            ->where(function ($query) use ($email) {
                $query->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                    ->orWhereRaw('LOWER(TRIM(COALESCE(email_exam, ""))) = ?', [$email])
                    ->orWhereHas('peserta', function ($pesertaQuery) use ($email) {
                        $pesertaQuery->whereRaw('LOWER(TRIM(COALESCE(email, ""))) = ?', [$email]);
                    });
            })
            ->whereHas('exam', function ($examQuery) {
                $examQuery->whereHas('rkm');
            })
            ->latest('id')
            ->get();

        $eligible = [];
        $alreadySubmittedCount = 0;
        $quotaFullCount = 0;
        $pesertaNama = null;

        foreach ($registrations as $reg) {
            $exam = $reg->exam;
            $rkm = $exam?->rkm;

            if (!$exam || !$rkm) {
                continue;
            }

            if (!$this->isExamActiveToday($reg, $exam, $hariIni)) {
                continue;
            }

            if ($pesertaNama === null && $reg->peserta?->nama) {
                $pesertaNama = $reg->peserta->nama;
            }

            if ($reg->penilaianExam !== null) {
                $alreadySubmittedCount++;
                continue;
            }

            $paxBatas = max(0, (int) $exam->pax);
            if ($paxBatas > 0 && $this->countExistingFeedbackForExam($exam) >= $paxBatas) {
                $quotaFullCount++;
                continue;
            }

            $namaMateri = $rkm->materi?->nama_materi
                ?? ($exam->materi?->nama_materi
                    ?? ($reg->dokumentasiExam?->nama_exam
                        ?? (is_string($exam->getRawOriginal('materi')) ? $exam->getRawOriginal('materi') : 'Materi Exam')));

            $namaExam = trim((string) ($exam->kodeeksam?->nama_exam ?? '')) ?: $namaMateri;

            $eligible[] = [
                'id_registexam' => (int) $reg->id,
                'id_exam' => (int) $exam->id,
                'id_rkm' => (int) $rkm->id,
                'kode_exam' => $exam->kode_exam ?: '-',
                'nama_exam' => $namaExam,
                'nama_materi' => $namaMateri,
                'nama_perusahaan' => $rkm->perusahaan?->nama_perusahaan ?? '-',
                'tanggal_mulai' => $exam->tanggal_mulai?->format('Y-m-d'),
                'tanggal_selesai' => $exam->tanggal_selesai?->format('Y-m-d'),
                'tanggal_pelaksanaan' => $reg->dokumentasiExam?->tanggal_pelaksanaan
                    ? Carbon::parse($reg->dokumentasiExam->tanggal_pelaksanaan)->format('Y-m-d')
                    : null,
            ];
        }

        if (!empty($eligible)) {
            return response()->json([
                'success' => true,
                'message' => 'Daftar sesi exam aktif yang tersedia untuk penilaian.',
                'peserta_nama' => $pesertaNama,
                'data' => $eligible,
            ], 200);
        }

        if ($alreadySubmittedCount > 0) {
            return response()->json([
                'success' => false,
                'code' => 'already_submitted',
                'message' => 'Anda sudah mengisi penilaian untuk sesi exam aktif hari ini. Terima kasih!',
                'data' => [],
            ], 409);
        }

        if ($quotaFullCount > 0) {
            return response()->json([
                'success' => false,
                'code' => 'quota_full',
                'message' => 'Kuota penilaian untuk sesi exam ini sudah terpenuhi.',
                'data' => [],
            ], 403);
        }

        return response()->json([
            'success' => false,
            'code' => 'not_found',
            'message' => 'Email Anda tidak terdaftar pada sesi exam aktif hari ini. Pastikan email sesuai dengan data peserta exam atau hubungi Technical Support.',
            'data' => [],
        ], 404);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'id_registexam' => 'required|integer|exists:registexams,id',
            'nilai_emote' => 'required|integer|min:1|max:4',
            'komentar' => 'nullable|string|max:1000',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'id_registexam.required' => 'Sesi exam wajib dipilih.',
            'id_registexam.exists' => 'Data peserta exam tidak ditemukan.',
            'nilai_emote.required' => 'Silakan pilih nilai penilaian terlebih dahulu.',
            'nilai_emote.min' => 'Nilai penilaian harus di antara 1 sampai 4.',
            'nilai_emote.max' => 'Nilai penilaian harus di antara 1 sampai 4.',
            'komentar.max' => 'Komentar maksimal 1000 karakter.',
        ]);

        $email = $this->normalizeEmail($validated['email']);
        $komentar = trim((string) ($validated['komentar'] ?? ''));
        $komentar = $komentar === '' ? null : $komentar;
        $hariIni = Carbon::today('Asia/Jakarta')->toDateString();

        try {
            $result = DB::transaction(function () use ($validated, $email, $komentar, $hariIni) {
                $registExam = registexam::with(['peserta:id,nama,email', 'dokumentasiExam:id,id_registrasi,tanggal_pelaksanaan,jam_pelaksanaan'])
                    ->find($validated['id_registexam']);

                if (!$registExam) {
                    return ['status' => 404, 'code' => 'not_found', 'message' => 'Data pendaftaran exam tidak ditemukan.'];
                }

                if (!$this->matchesParticipantEmail($registExam, $email)) {
                    return ['status' => 403, 'code' => 'email_mismatch', 'message' => 'Data pendaftaran exam tidak sesuai dengan email Anda.'];
                }

                $exam = eksam::with('rkm')->lockForUpdate()->find($registExam->id_exam);
                if (!$exam || !$exam->rkm) {
                    return ['status' => 404, 'code' => 'exam_not_found', 'message' => 'Data exam atau kelas tidak ditemukan.'];
                }

                if (!$this->isExamActiveToday($registExam, $exam, $hariIni)) {
                    return ['status' => 403, 'code' => 'outside_schedule', 'message' => 'Penilaian exam hanya dapat diisi pada tanggal pelaksanaan exam yang aktif.'];
                }

                if (PenilaianExam::where('id_registexam', $registExam->id)->exists()) {
                    return ['status' => 409, 'code' => 'already_submitted', 'message' => 'Anda sudah mengisi penilaian untuk sesi exam ini.'];
                }

                $paxBatas = max(0, (int) $exam->pax);
                if ($paxBatas > 0 && $this->countExistingFeedbackForExam($exam) >= $paxBatas) {
                    return ['status' => 403, 'code' => 'quota_full', 'message' => 'Batas penilaian untuk exam ini sudah terpenuhi.'];
                }

                PenilaianExam::create([
                    'id_rkm' => $exam->rkm->id,
                    'id_exam' => $exam->id,
                    'id_registexam' => $registExam->id,
                    'nilai_emote' => (int) $validated['nilai_emote'],
                    'komentar' => $komentar,
                ]);

                return [
                    'status' => 200,
                    'code' => 'ok',
                    'message' => 'Penilaian exam berhasil disimpan. Terima kasih atas masukan Anda!',
                ];
            }, 3);
        } catch (QueryException $e) {
            if ($this->isDuplicateEntryException($e)) {
                return response()->json([
                    'success' => false,
                    'code' => 'already_submitted',
                    'message' => 'Anda sudah mengisi penilaian untuk sesi exam ini.',
                ], 409);
            }

            throw $e;
        }

        if ($result['status'] !== 200) {
            return response()->json([
                'success' => false,
                'code' => $result['code'],
                'message' => $result['message'],
            ], $result['status']);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
        ], 200);
    }

    private function normalizeEmail(?string $email): string
    {
        return strtolower(trim((string) $email));
    }

    private function matchesParticipantEmail(registexam $registExam, string $normalizedEmail): bool
    {
        $candidates = array_filter([
            $this->normalizeEmail($registExam->email),
            $this->normalizeEmail($registExam->email_exam),
            $this->normalizeEmail($registExam->peserta?->email),
        ], fn (string $value) => $value !== '');

        return in_array($normalizedEmail, $candidates, true);
    }

    private function isExamActiveToday(registexam $registExam, eksam $exam, string $hariIni): bool
    {
        $mulai = $exam->tanggal_mulai?->format('Y-m-d');
        $selesai = $exam->tanggal_selesai?->format('Y-m-d');

        if ($mulai && $selesai && $hariIni >= $mulai && $hariIni <= $selesai) {
            return true;
        }

        // Hanya izinkan jadwal individual dokumentasi_exams jika sudah dijadwalkan eksplisit (punya jam_pelaksanaan)
        $dokumen = $registExam->dokumentasiExam;
        if ($dokumen && !empty($dokumen->jam_pelaksanaan) && !empty($dokumen->tanggal_pelaksanaan)) {
            $tglDokumen = Carbon::parse($dokumen->tanggal_pelaksanaan)->format('Y-m-d');

            return $tglDokumen === $hariIni;
        }

        return false;
    }

    private function countExistingFeedbackForExam(eksam $exam): int
    {
        $examCountForRkm = eksam::where('id_rkm', $exam->id_rkm)->count();

        return PenilaianExam::where(function ($query) use ($exam, $examCountForRkm) {
            $query->where('id_exam', $exam->id);

            if ($examCountForRkm <= 1 && !empty($exam->id_rkm)) {
                $query->orWhere(function ($legacy) use ($exam) {
                    $legacy->whereNull('id_exam')->where('id_rkm', $exam->id_rkm);
                });
            }
        })->count();
    }

    private function isDuplicateEntryException(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000' && $driverCode === 1062;
    }
}
