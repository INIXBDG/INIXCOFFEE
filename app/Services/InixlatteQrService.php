<?php

namespace App\Services;

use App\Models\eksam;
use App\Models\RKM;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class InixlatteQrService
{
    public const VALID_TYPES = [
        'registrasi',
        'feedback',
        'registexam',
        'penilaian_exam',
    ];

    public function baseUrl(): string
    {
        $configured = trim((string) config('services.inixlatte.url', 'https://latte.inixindobdg.co.id'));
        if ($configured === '') {
            $configured = 'https://latte.inixindobdg.co.id';
        }

        return rtrim($configured, '/');
    }

    /**
     * Membuat kode URL id_baru untuk registrasi kelas INIXLATTE
     * sesuai format RegisApiController::kelasBerjalan() & index().
     */
    public function buildRegistrationClassId(RKM $rkm): ?string
    {
        $metodeRaw = trim((string) ($rkm->metode_kelas ?? ''));
        if (strcasecmp($metodeRaw, 'Exam Only') === 0) {
            return null;
        }

        if (empty($rkm->materi_key) || empty($rkm->tanggal_awal)) {
            return null;
        }

        try {
            $tgl = Carbon::parse($rkm->tanggal_awal, 'Asia/Jakarta');
        } catch (\Throwable) {
            return null;
        }

        $metode = strtolower(str_replace(' ', '', $metodeRaw));

        return $rkm->materi_key
            . 'ib' . $tgl->format('d')
            . 'ie' . $tgl->format('Y')
            . 'ie' . $tgl->format('m')
            . 'im' . $metode;
    }

    /**
     * Menyusun payload lengkap QR Code INIXLATTE untuk satu jadwal RKM.
     *
     * @return array<string, mixed>
     */
    public function buildForRkm(
        RKM $rkm,
        bool $hasExamOverride = false,
        ?eksam $exam = null,
        ?string $preferredDefault = null,
    ): array {
        return $this->buildForRkmGroup(collect([$rkm]), $hasExamOverride, $exam, $preferredDefault);
    }

    /**
     * Menyusun payload lengkap QR Code INIXLATTE untuk satu grup baris RKM (1 atau multi-perusahaan dalam kelas yang sama).
     *
     * @param Collection<int, RKM> $rkms
     * @return array<string, mixed>
     */
    public function buildForRkmGroup(
        Collection $rkms,
        bool $hasExamOverride = false,
        ?eksam $exam = null,
        ?string $preferredDefault = null,
    ): array {
        /** @var RKM $primary */
        $primary = $rkms->firstOrFail();

        $rkms->each(function (RKM $row) {
            $row->loadMissing(['materi:id,nama_materi', 'perusahaan:id,nama_perusahaan']);
        });

        $rkmIds = $rkms->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $rkmParam = implode(',', $rkmIds);
        if ($exam !== null) {
            $exam->loadMissing(['kodeeksam:kode_exam,nama_exam']);
        }
        $namaMateri = $this->resolveMateriName($primary, $exam);
        $namaExam = $this->resolveExamName($exam, $namaMateri);

        $perusahaanNames = $rkms
            ->map(fn (RKM $row) => trim((string) ($row->perusahaan?->nama_perusahaan ?? '')))
            ->filter(fn ($name) => $name !== '')
            ->unique()
            ->values();

        if ($perusahaanNames->isEmpty() && $exam) {
            $examPerusahaanRel = $exam->relationLoaded('perusahaan') ? $exam->getRelation('perusahaan') : null;
            $rawPerusahaan = is_object($examPerusahaanRel)
                ? ($examPerusahaanRel->nama_perusahaan ?? '')
                : (is_string($exam->getRawOriginal('perusahaan')) ? $exam->getRawOriginal('perusahaan') : '');
            $cleanPerusahaan = trim((string) $rawPerusahaan);
            if ($cleanPerusahaan !== '') {
                $perusahaanNames = collect([$cleanPerusahaan]);
            }
        }
        $namaPerusahaan = $perusahaanNames->implode(', ');

        $metodeKelas = trim((string) ($primary->metode_kelas ?? ''));
        $isExamOnly = strcasecmp($metodeKelas, 'Exam Only') === 0;
        $anyHasExamFlag = $rkms->contains(fn (RKM $row) => (string) ($row->exam ?? '0') !== '0' && !empty($row->exam));
        $hasExam = $exam !== null || $hasExamOverride || $isExamOnly || $anyHasExamFlag;

        $baseUrl = $this->baseUrl();
        $baseQuery = $this->buildQueryParams($rkmParam, $primary, $namaMateri);
        $examQuery = $this->buildQueryParams($rkmParam, $primary, $namaMateri, $exam);
        $penilaianExamQuery = $this->buildPenilaianExamQueryParams($rkmParam, $namaExam, $exam);

        $projectorExtraQuery = count($rkmIds) > 1 ? ['ids' => $rkmParam] : [];
        $rkmProjectorUrl = fn (string $t) => route('inixlatte.qr.rkm', array_merge(['rkm' => $primary->id, 'type' => $t], $projectorExtraQuery));

        $items = [];

        if (!$isExamOnly) {
            $idBaru = $this->buildRegistrationClassId($primary);
            if ($idBaru !== null) {
                $items['registrasi'] = [
                    'type' => 'registrasi',
                    'label' => 'Registrasi Kelas',
                    'badge' => 'REGISTRASI',
                    'title' => 'QR Registrasi Peserta',
                    'display_name' => $namaMateri !== '' ? $namaMateri : 'Materi Pelatihan',
                    'instruction' => 'Scan QR Code dengan kamera HP Anda, lalu masukkan alamat Email untuk mendaftar ke kelas ini.',
                    'url' => $baseUrl . '/cek-peserta/' . rawurlencode($idBaru) . '?' . http_build_query($baseQuery, '', '&', PHP_QUERY_RFC3986),
                    'projector_url' => $rkmProjectorUrl('registrasi'),
                ];
            }

            $items['feedback'] = [
                'type' => 'feedback',
                'label' => 'Feedback Kelas',
                'badge' => 'FEEDBACK',
                'title' => 'QR Feedback Pelatihan',
                'display_name' => $namaMateri !== '' ? $namaMateri : 'Materi Pelatihan',
                'instruction' => 'Scan QR Code dengan kamera HP Anda, lalu masukkan alamat Email terdaftar untuk mengisi evaluasi kelas ini.',
                'url' => $baseUrl . '/feedback?' . http_build_query($baseQuery, '', '&', PHP_QUERY_RFC3986),
                'projector_url' => $rkmProjectorUrl('feedback'),
            ];
        }

        if ($hasExam) {
            $projectorExamRoute = ($exam && count($rkmIds) === 1)
                ? fn (string $t) => route('inixlatte.qr.exam', ['exam' => $exam->id, 'type' => $t])
                : $rkmProjectorUrl;

            $items['penilaian_exam'] = [
                'type' => 'penilaian_exam',
                'label' => 'Penilaian Exam',
                'badge' => 'PENILAIAN EXAM',
                'title' => 'QR Penilaian Pelayanan Exam',
                'display_name' => $namaExam !== '' ? $namaExam : 'Materi Exam',
                'instruction' => 'Scan QR Code dengan kamera HP Anda, lalu masukkan alamat Email peserta exam untuk memberikan penilaian.',
                'url' => $baseUrl . '/penilaian-exam?' . http_build_query($penilaianExamQuery, '', '&', PHP_QUERY_RFC3986),
                'projector_url' => $projectorExamRoute('penilaian_exam'),
            ];

            $items['registexam'] = [
                'type' => 'registexam',
                'label' => 'Registrasi Exam',
                'badge' => 'REGISTRASI EXAM',
                'title' => 'QR Registrasi Exam',
                'display_name' => $namaMateri !== '' ? $namaMateri : ($namaExam !== '' ? $namaExam : 'Materi Exam'),
                'instruction' => 'Scan QR Code dengan kamera HP Anda, lalu masukkan alamat Email terdaftar untuk melengkapi data exam.',
                'url' => $baseUrl . '/registexam?' . http_build_query($examQuery, '', '&', PHP_QUERY_RFC3986),
                'projector_url' => $projectorExamRoute('registexam'),
            ];
        }

        $defaultType = ($preferredDefault !== null && isset($items[$preferredDefault]))
            ? $preferredDefault
            : (array_key_first($items) ?? 'feedback');

        return [
            'id_rkm' => (int) $primary->id,
            'id_rkms' => $rkmIds,
            'id_exam' => $exam ? (int) $exam->id : null,
            'kode_exam' => $exam?->kode_exam ?: null,
            'nama_materi' => $namaMateri !== '' ? $namaMateri : 'Materi Pelatihan',
            'nama_exam' => $namaExam !== '' ? $namaExam : ($namaMateri !== '' ? $namaMateri : 'Materi Exam'),
            'nama_perusahaan' => $namaPerusahaan !== '' ? $namaPerusahaan : '-',
            'metode_kelas' => $metodeKelas !== '' ? $metodeKelas : '-',
            'periode' => $this->formatPeriodeGroup($rkms, $exam),
            'default_type' => $defaultType,
            'items' => $items,
        ];
    }

    /**
     * Menyusun payload QR Code INIXLATTE khusus dari record Exam (Operasional Exam).
     *
     * @return array<string, mixed>
     */
    public function buildForExam(eksam $exam): array
    {
        $exam->loadMissing([
            'rkm:id,materi_key,perusahaan_key,tanggal_awal,tanggal_akhir,metode_kelas,exam',
            'rkm.materi:id,nama_materi',
            'rkm.perusahaan:id,nama_perusahaan',
            'materi:id,nama_materi',
            'kodeeksam:kode_exam,nama_exam',
        ]);

        if ($exam->rkm) {
            return $this->buildForRkm($exam->rkm, true, $exam, 'penilaian_exam');
        }

        $namaMateri = $this->resolveMateriName(null, $exam);
        $namaExam = $this->resolveExamName($exam, $namaMateri);
        $namaPerusahaan = is_string($exam->getRawOriginal('perusahaan'))
            ? trim($exam->getRawOriginal('perusahaan'))
            : '-';

        $baseUrl = $this->baseUrl();
        $query = array_filter([
            'rkm' => $exam->id_rkm ? (int) $exam->id_rkm : null,
            'materi' => $namaMateri !== '' ? $namaMateri : null,
            'exam' => (int) $exam->id,
        ], fn ($v) => $v !== null && $v !== '');

        $penilaianQuery = array_filter([
            'rkm' => $exam->id_rkm ? (int) $exam->id_rkm : null,
            'nama_exam' => $namaExam !== '' ? $namaExam : null,
            'exam' => (int) $exam->id,
        ], fn ($v) => $v !== null && $v !== '');

        $items = [
            'penilaian_exam' => [
                'type' => 'penilaian_exam',
                'label' => 'Penilaian Exam',
                'badge' => 'PENILAIAN EXAM',
                'title' => 'QR Penilaian Pelayanan Exam',
                'display_name' => $namaExam !== '' ? $namaExam : 'Materi Exam',
                'instruction' => 'Scan QR Code dengan kamera HP Anda, lalu masukkan alamat Email peserta exam untuk memberikan penilaian.',
                'url' => $baseUrl . '/penilaian-exam?' . http_build_query($penilaianQuery, '', '&', PHP_QUERY_RFC3986),
                'projector_url' => route('inixlatte.qr.exam', ['exam' => $exam->id, 'type' => 'penilaian_exam']),
            ],
            'registexam' => [
                'type' => 'registexam',
                'label' => 'Registrasi Exam',
                'badge' => 'REGISTRASI EXAM',
                'title' => 'QR Registrasi Exam',
                'display_name' => $namaMateri !== '' ? $namaMateri : ($namaExam !== '' ? $namaExam : 'Materi Exam'),
                'instruction' => 'Scan QR Code dengan kamera HP Anda, lalu masukkan alamat Email terdaftar untuk melengkapi data exam.',
                'url' => $baseUrl . '/registexam?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986),
                'projector_url' => route('inixlatte.qr.exam', ['exam' => $exam->id, 'type' => 'registexam']),
            ],
        ];

        return [
            'id_rkm' => $exam->id_rkm ? (int) $exam->id_rkm : null,
            'id_rkms' => $exam->id_rkm ? [(int) $exam->id_rkm] : [],
            'id_exam' => (int) $exam->id,
            'kode_exam' => $exam->kode_exam ?: null,
            'nama_materi' => $namaMateri !== '' ? $namaMateri : 'Materi Exam',
            'nama_exam' => $namaExam !== '' ? $namaExam : ($namaMateri !== '' ? $namaMateri : 'Materi Exam'),
            'nama_perusahaan' => $namaPerusahaan !== '' ? $namaPerusahaan : '-',
            'metode_kelas' => 'Exam',
            'periode' => $this->formatPeriode(null, $exam),
            'default_type' => 'penilaian_exam',
            'items' => $items,
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function buildQueryParams(string $rkmParam, RKM $rkm, string $namaMateri, ?eksam $exam = null): array
    {
        $params = [
            'rkm' => $rkmParam !== '' ? $rkmParam : (string) $rkm->id,
        ];

        if ($namaMateri !== '') {
            $params['materi'] = $namaMateri;
        } elseif (!empty($rkm->materi_key)) {
            $params['materi'] = (string) $rkm->materi_key;
        }

        if ($exam !== null) {
            $params['exam'] = (int) $exam->id;
        }

        return $params;
    }

    /**
     * @return array<string, int|string>
     */
    private function buildPenilaianExamQueryParams(string $rkmParam, string $namaExam, ?eksam $exam = null): array
    {
        $params = [
            'rkm' => $rkmParam,
        ];

        if ($namaExam !== '') {
            $params['nama_exam'] = $namaExam;
        }

        if ($exam !== null) {
            $params['exam'] = (int) $exam->id;
        }

        return $params;
    }

    private function resolveExamName(?eksam $exam, string $fallbackMateri): string
    {
        if ($exam !== null) {
            $kodeExamRel = $exam->relationLoaded('kodeeksam') ? $exam->getRelation('kodeeksam') : null;
            $fromListExam = is_object($kodeExamRel) ? trim((string) ($kodeExamRel->nama_exam ?? '')) : '';
            if ($fromListExam !== '') {
                return $fromListExam;
            }
        }

        return trim($fallbackMateri);
    }

    private function resolveMateriName(?RKM $rkm, ?eksam $exam): string
    {
        $examMateriRel = ($exam && $exam->relationLoaded('materi')) ? $exam->getRelation('materi') : null;
        $candidates = [
            $rkm?->materi?->nama_materi,
            is_object($examMateriRel) ? ($examMateriRel->nama_materi ?? null) : null,
            $exam && is_string($exam->getRawOriginal('materi')) ? $exam->getRawOriginal('materi') : null,
        ];

        foreach ($candidates as $candidate) {
            $clean = trim((string) ($candidate ?? ''));
            if ($clean !== '') {
                return $clean;
            }
        }

        return '';
    }

    /**
     * @param Collection<int, RKM> $rkms
     */
    private function formatPeriodeGroup(Collection $rkms, ?eksam $exam): string
    {
        if ($exam && ($exam->tanggal_mulai || $exam->tanggal_selesai)) {
            return $this->formatPeriode($rkms->first(), $exam);
        }

        $starts = $rkms->pluck('tanggal_awal')->filter()->sort();
        $ends = $rkms->pluck('tanggal_akhir')->filter()->sort();

        $start = $starts->first();
        $end = $ends->last();

        return $this->formatDateRange($start, $end);
    }

    private function formatPeriode(?RKM $rkm, ?eksam $exam): string
    {
        $start = $exam?->tanggal_mulai ?: $rkm?->tanggal_awal;
        $end = $exam?->tanggal_selesai ?: $rkm?->tanggal_akhir;

        return $this->formatDateRange($start, $end);
    }

    private function formatDateRange(mixed $start, mixed $end): string
    {
        if (!$start && !$end) {
            return '-';
        }

        try {
            $startText = $start ? Carbon::parse($start)->locale('id')->translatedFormat('d F Y') : null;
            $endText = $end ? Carbon::parse($end)->locale('id')->translatedFormat('d F Y') : null;

            if ($startText && $endText) {
                return $startText === $endText ? $startText : "{$startText} - {$endText}";
            }

            return $startText ?: ($endText ?: '-');
        } catch (\Throwable) {
            return '-';
        }
    }
}
