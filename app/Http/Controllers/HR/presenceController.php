<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\absensi_noRecord;
use App\Models\AbsensiKaryawan;
use App\Models\HariLibur;
use App\Models\izinTigaJam;
use App\Models\karyawan;
use App\Models\pengajuancuti;
use App\Models\SuratPerjalanan;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class presenceController extends Controller
{
    protected const CODES = [
        'hadir' => 'H',
        'telat' => 'L',
        'cuti' => 'C',
        'cuti_lainnya' => 'O',
        'sakit' => 'S',
        'izin_cuti' => 'Z',
        'izin' => 'I',
        'spj' => 'J',
        'pending' => 'P',
        'tidak_hadir' => 'T',
    ];

    protected const LEAVE_STATUSES = ['cuti', 'cuti_lainnya', 'sakit', 'izin_cuti'];

    protected const OFFICE_BOY_WEEKEND_WAJIB = false;

    protected const LABELS = [
        'hadir' => 'Tepat Waktu',
        'telat' => 'Telat',
        'izin' => 'Izin 3 Jam',
        'cuti' => 'Cuti',
        'cuti_lainnya' => 'Cuti Lainnya',
        'sakit' => 'Sakit',
        'izin_cuti' => 'Izin',
        'spj' => 'SPJ',
        'pending' => 'Menunggu Persetujuan',
        'tidak_hadir' => 'Tanpa Keterangan',
    ];

    public function index()
    {
        return view('HR.presence.index');
    }

    protected function failure($message, $code = 500)
    {
        return response()->json(['success' => false, 'message' => $message], $code);
    }

    protected function jabatanKey($jabatan)
    {
        return strtolower(trim((string) $jabatan));
    }

    protected function isOfficeBoy($jabatan)
    {
        return $this->jabatanKey($jabatan) === 'office boy';
    }

    protected function isExpectedToWork(Carbon $d, $jabatan)
    {
        $key = $this->jabatanKey($jabatan);
        if ($d->isWeekend()) {
            if ($key === 'office boy') {
                return self::OFFICE_BOY_WEEKEND_WAJIB;
            }
            return $d->isSaturday() && $key === 'technical support';
        }
        return true;
    }

    protected function classifyKeterangan($record)
    {
        if (!$record) {
            return null;
        }
        $t = strtolower(trim((string) ($record->keterangan ?? '')));
        if ($t === '') {
            return null;
        }
        if (str_contains($t, 'cuti')) {
            return 'cuti';
        }
        if (str_contains($t, 'sakit')) {
            return 'sakit';
        }
        if (str_contains($t, 'telat') || str_contains($t, 'terlambat')) {
            return 'telat';
        }
        if (str_contains($t, 'izin') || str_contains($t, 'ijin')) {
            return 'izin';
        }
        if (str_contains($t, 'spj')) {
            return 'spj';
        }
        if (str_contains($t, 'tidak masuk') || str_contains($t, 'alpa')) {
            return null;
        }
        if (str_contains($t, 'masuk')) {
            return 'masuk';
        }
        return null;
    }

    protected function isPresentRecord($absen)
    {
        if (!$absen) {
            return false;
        }
        if (!empty($absen->jam_masuk)) {
            return true;
        }
        return in_array($this->classifyKeterangan($absen), ['masuk', 'telat', 'spj'], true);
    }

    public function approvalState($value)
    {
        $v = strtolower(trim((string) $value));
        if (in_array($v, ['1', 'approved', 'disetujui', 'setuju', 'acc', 'true', 'ya'], true)) {
            return 'approved';
        }
        if (in_array($v, ['', '0', 'pending', 'menunggu', 'null'], true)) {
            return 'pending';
        }
        return 'rejected';
    }

    protected function leaveStatusFromTipe($tipe)
    {
        $t = strtolower(trim((string) $tipe));
        if ($t === 'sakit') {
            return 'sakit';
        }
        if ($t === 'izin') {
            return 'izin_cuti';
        }
        if (str_contains($t, 'berduka') || str_contains($t, 'menikah') || str_contains($t, 'hamil') || str_contains($t, 'melahirkan')) {
            return 'cuti_lainnya';
        }
        return 'cuti';
    }

    protected function leaveStatusFromText($text)
    {
        return $this->leaveStatusFromTipe(preg_match('/berduka|menikah|hamil|melahirkan/i', (string) $text) ? 'menikah' : 'cuti');
    }

    protected function explainNoReason($absen, $rejected, $izinOther)
    {
        if ($rejected) {
            return 'Pengajuan ' . strtolower($rejected['label'] ?: 'cuti') . ' ditolak manager, sehingga tidak dihitung sebagai ketidakhadiran sah';
        }
        if ($izinOther) {
            return $izinOther['approval'] === 4 ? 'Pengajuan izin 3 jam ditolak' : 'Pengajuan izin 3 jam belum disetujui HRD';
        }
        if ($absen) {
            $ket = trim((string) $absen->keterangan);
            return 'Ada data absen tanpa jam masuk' . ($ket !== '' ? " (keterangan: {$ket})" : '');
        }
        return 'Tidak ada absen masuk, cuti, sakit, izin, maupun SPJ pada tanggal ini';
    }

    protected function activeEmployeeQuery()
    {
        return karyawan::where('status_aktif', '1')
            ->whereNot('jabatan', 'Outsource')
            ->where('kode_karyawan', 'NOT LIKE', 'OL%')
            ->whereNot('jabatan', 'Pilih Jabatan')
            ->whereNotNull('nip')
            ->whereNot('divisi', 'Direksi')
            ->whereNot('jabatan', 'GM');
    }

    protected function startDateOf($emp)
    {
        if (!$emp->awal_probation) {
            return null;
        }
        try {
            return Carbon::parse($emp->awal_probation)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function parseLateSeconds($waktu)
    {
        if (!$waktu || $waktu === '00:00:00') {
            return 0;
        }
        $p = explode(':', (string) $waktu);
        return ((int) $p[0]) * 3600 + ((int) ($p[1] ?? 0)) * 60 + (int) ($p[2] ?? 0);
    }

    protected function formatSeconds($seconds)
    {
        $seconds = (int) $seconds;
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;
        $text = '';
        if ($h > 0) {
            $text .= $h . ' jam ';
        }
        if ($m > 0) {
            $text .= $m . ' menit ';
        }
        if ($s > 0) {
            $text .= $s . ' detik';
        }
        return trim($text) ?: '0 detik';
    }

    protected function lateText($seconds, $count)
    {
        if ($seconds >= 3600) {
            return 'Terlambat ' . intdiv($seconds, 3600) . ' jam ' . intdiv($seconds % 3600, 60) . ' menit';
        }
        if ($seconds > 0) {
            return 'Terlambat ' . max(1, intdiv($seconds, 60)) . ' menit';
        }
        if ($count > 0) {
            return 'Terlambat ' . $count . ' kali';
        }
        return 'Tidak pernah terlambat';
    }

    protected function shiftStart(Carbon $d, $jabatan)
    {
        $weekend = $d->isWeekend();
        if ($this->jabatanKey($jabatan) === 'technical support') {
            return Carbon::parse($weekend ? '09:00:00' : '08:00:00')->setDateFrom($d);
        }
        return $weekend ? null : Carbon::parse('08:00:00')->setDateFrom($d);
    }

    protected function expectedLateSeconds($absen, $emp, Carbon $d, $izinRec)
    {
        if (!$absen || empty($absen->jam_masuk)) {
            return 0;
        }
        $ket = strtolower((string) $absen->keterangan);
        if (str_contains($ket, 'spj') || str_contains($ket, 'inhouse bandung')) {
            return 0;
        }
        $masuk = Carbon::parse($absen->jam_masuk)->setDateFrom($d);

        if ($izinRec !== null && $izinRec['jam_mulai'] <= '12:00:00') {
            $limit = Carbon::parse($izinRec['jam_mulai'])->setDateFrom($d)->addHours(3);
            return max(0, $masuk->timestamp - $limit->timestamp);
        }
        if ($this->isOfficeBoy($emp->jabatan)) {
            return 0;
        }
        $start = $this->shiftStart($d, $emp->jabatan);
        if (!$start) {
            return 0;
        }
        $diff = $masuk->timestamp - $start->timestamp;
        return $diff > 59 ? $diff : 0;
    }

    protected function resolveLate($absen, $emp, $izinRec, $claims, $expected)
    {
        $ket = strtolower((string) $absen->keterangan);
        $exempt = str_contains($ket, 'spj') || str_contains($ket, 'inhouse bandung');
        $recordedSeconds = $this->parseLateSeconds($absen->waktu_keterlambatan ?? null);
        $recorded = !$exempt && ($this->classifyKeterangan($absen) === 'telat' || $recordedSeconds > 0);
        $claim = isset($claims[(string) $absen->id]);
        $late = $recorded && !$claim;
        $izinMorning = $izinRec !== null && $izinRec['jam_mulai'] <= '12:00:00';

        if ($late && $expected === 0 && !$izinMorning && !$this->isOfficeBoy($emp->jabatan) && !empty($absen->jam_masuk)) {
            $late = false;
        }

        return [
            'recorded' => $recorded,
            'late' => $late,
            'claim' => $claim,
            'seconds' => $late ? ($recordedSeconds ?: $expected) : 0,
        ];
    }

    protected function primaryRecord(array $records)
    {
        if (!$records) {
            return null;
        }
        usort($records, function ($a, $b) {
            return [empty($a->jam_masuk) ? 1 : 0, (string) $a->jam_masuk, $a->id] <=> [empty($b->jam_masuk) ? 1 : 0, (string) $b->jam_masuk, $b->id];
        });
        return $records[0];
    }

    protected function buildKonteks($status, $jenis, $hasIzin, $isLate, $noCheckout, $unflagged)
    {
        $label = self::LABELS[$status];
        if ($status === 'cuti_lainnya' && $jenis) {
            $label .= ' (' . $jenis . ')';
        }
        $items = [['k' => $status, 'l' => $label]];
        if ($hasIzin && $status !== 'izin') {
            $items[] = ['k' => 'izin', 'l' => 'Izin 3 Jam'];
        }
        if ($unflagged) {
            $items[] = ['k' => 'belum_tercatat', 'l' => 'Telat Belum Tercatat'];
        }
        if ($noCheckout) {
            $items[] = ['k' => 'tanpa_pulang', 'l' => ($isLate || $unflagged) ? 'Telat & Tanpa Absen Pulang' : 'Tanpa Absen Pulang'];
        }
        return $items;
    }

    protected function resolvePeriod(Request $request)
    {
        $now = now();
        $year = $request->filled('year') ? (int) $request->input('year') : null;
        $month = $request->filled('month') ? (int) $request->input('month') : null;
        $quarter = $request->filled('quarter') ? (int) $request->input('quarter') : null;

        if ($year === null && $month === null && $quarter === null) {
            $year = $now->year;
            $month = $now->month;
        }

        $yearUsed = $year ?? $now->year;

        if ($quarter !== null && $quarter >= 1 && $quarter <= 4) {
            $start = Carbon::create($yearUsed, ($quarter - 1) * 3 + 1, 1)->startOfDay();
            $end = $start->copy()->addMonths(2)->endOfMonth()->startOfDay();
            $label = "Triwulan {$quarter} {$yearUsed}";
            $type = 'quarter';
            $month = null;
        } elseif ($month !== null && $month >= 1 && $month <= 12) {
            $start = Carbon::create($yearUsed, $month, 1)->startOfDay();
            $end = $start->copy()->endOfMonth()->startOfDay();
            $label = $start->copy()->locale('id')->translatedFormat('F Y');
            $type = 'month';
            $quarter = null;
        } else {
            $start = Carbon::create($yearUsed, 1, 1)->startOfDay();
            $end = Carbon::create($yearUsed, 12, 31)->startOfDay();
            $label = "Tahun {$yearUsed}";
            $type = 'year';
            $month = null;
            $quarter = null;
        }

        return [
            'start' => $start,
            'end' => $end,
            'label' => $label,
            'type' => $type,
            'year' => $yearUsed,
            'month' => $month,
            'quarter' => $quarter,
        ];
    }

    protected function periodPayload($period)
    {
        return [
            'type' => $period['type'],
            'month' => $period['month'],
            'year' => $period['year'],
            'quarter' => $period['quarter'],
            'display' => $period['label'],
            'start' => $period['start']->toDateString(),
            'end' => $period['end']->toDateString(),
        ];
    }

    protected function getHolidayMap(Carbon $start, Carbon $end)
    {
        return HariLibur::whereDate('tanggal', '>=', $start->toDateString())
            ->whereDate('tanggal', '<=', $end->toDateString())
            ->get()
            ->mapWithKeys(fn($h) => [Carbon::parse($h->tanggal)->toDateString() => ['nama' => $h->nama, 'tipe' => $h->tipe ?? 'nasional']])
            ->toArray();
    }

    protected function buildLeaveMap($ids, Carbon $start, Carbon $end)
    {
        $map = ['approved' => [], 'pending' => [], 'rejected' => []];

        $records = pengajuancuti::whereIn('id_karyawan', $ids)
            ->whereDate('tanggal_awal', '<=', $end->toDateString())
            ->whereDate('tanggal_akhir', '>=', $start->toDateString())
            ->get();

        foreach ($records as $c) {
            $state = $this->approvalState($c->approval_manager);

            $from = Carbon::parse($c->tanggal_awal)->startOfDay();
            $to = Carbon::parse($c->tanggal_akhir)->startOfDay();
            if ($from->lt($start)) {
                $from = $start->copy();
            }
            if ($to->gt($end)) {
                $to = $end->copy();
            }

            $entry = [
                'status' => $this->leaveStatusFromTipe($c->tipe),
                'label' => trim((string) $c->tipe),
                'alasan' => $c->alasan ?? ($c->keterangan ?? '-'),
            ];

            $bucket = $state === 'approved' ? 'approved' : ($state === 'pending' ? 'pending' : 'rejected');

            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $key = $d->toDateString();
                if ($bucket === 'approved' || !isset($map[$bucket][$c->id_karyawan][$key])) {
                    $map[$bucket][$c->id_karyawan][$key] = $entry;
                }
            }
        }

        return $map;
    }

    protected function buildSpjMap($ids, Carbon $start, Carbon $end)
    {
        $map = [];

        $records = SuratPerjalanan::whereIn('id_karyawan', $ids)
            ->whereDate('tanggal_berangkat', '<=', $end->toDateString())
            ->whereDate('tanggal_pulang', '>=', $start->toDateString())
            ->where('approval_hrd', '1')
            ->get();

        foreach ($records as $s) {
            $from = Carbon::parse($s->tanggal_berangkat)->startOfDay();
            $to = Carbon::parse($s->tanggal_pulang)->startOfDay();
            if ($from->lt($start)) {
                $from = $start->copy();
            }
            if ($to->gt($end)) {
                $to = $end->copy();
            }
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $map[$s->id_karyawan][$d->toDateString()] = ['tipe' => 'SPJ' . ($s->tipe ? ' (' . $s->tipe . ')' : '')];
            }
        }

        return $map;
    }

    protected function buildIzinMap($ids, Carbon $start, Carbon $end)
    {
        $map = [];

        $records = izinTigaJam::whereIn('id_karyawan', $ids)
            ->whereDate('tanggal_pengajuan', '>=', $start->toDateString())
            ->whereDate('tanggal_pengajuan', '<=', $end->toDateString())
            ->where('approval', 2)
            ->get();

        foreach ($records as $i) {
            $key = Carbon::parse($i->tanggal_pengajuan)->toDateString();
            if (isset($map[$i->id_karyawan][$key])) {
                continue;
            }
            $map[$i->id_karyawan][$key] = [
                'jam_mulai' => $i->jam_mulai ? Carbon::parse($i->jam_mulai)->format('H:i:s') : '00:00:00',
                'jam_selesai' => $i->jam_selesai ? Carbon::parse($i->jam_selesai)->format('H:i:s') : '',
                'alasan' => $i->alasan ?: '-',
            ];
        }

        return $map;
    }

    protected function buildIzinOtherMap($ids, Carbon $start, Carbon $end)
    {
        $map = [];

        $records = izinTigaJam::whereIn('id_karyawan', $ids)
            ->whereDate('tanggal_pengajuan', '>=', $start->toDateString())
            ->whereDate('tanggal_pengajuan', '<=', $end->toDateString())
            ->whereIn('approval', [0, 1, 4])
            ->get();

        foreach ($records as $i) {
            $key = Carbon::parse($i->tanggal_pengajuan)->toDateString();
            if (!isset($map[$i->id_karyawan][$key])) {
                $map[$i->id_karyawan][$key] = ['approval' => (int) $i->approval];
            }
        }

        return $map;
    }

    protected function buildClaimMap($ids)
    {
        if (!$ids) {
            return [];
        }
        return array_flip(array_map('strval', absensi_noRecord::where('approval', 1)->whereIn('id_karyawan', $ids)->pluck('id_absen')->all()));
    }

    public function buildDailyStatus(Carbon $start, Carbon $end, $divisi = null, $idKaryawan = null)
    {
        $employees = $this->activeEmployeeQuery()
            ->when($divisi && $divisi !== 'all', fn($q) => $q->where('divisi', $divisi))
            ->when($idKaryawan, fn($q) => $q->where('id', $idKaryawan))
            ->get(['id', 'nama_lengkap', 'jabatan', 'divisi', 'foto', 'awal_probation']);

        $holidays = $this->getHolidayMap($start, $end);
        $today = now()->startOfDay();
        $last = $end->lt($today) ? $end->copy() : $today->copy();

        if ($start->gt($last) || $employees->isEmpty()) {
            return ['rows' => collect(), 'employees' => $employees, 'holidays' => $holidays];
        }

        $ids = $employees->pluck('id')->all();

        $attMap = [];
        $attendance = AbsensiKaryawan::whereIn('id_karyawan', $ids)
            ->whereDate('tanggal', '>=', $start->toDateString())
            ->whereDate('tanggal', '<=', $last->toDateString())
            ->orderBy('id')
            ->get();
        foreach ($attendance as $a) {
            $attMap[$a->id_karyawan][Carbon::parse($a->tanggal)->toDateString()][] = $a;
        }

        $leave = $this->buildLeaveMap($ids, $start, $last);
        $izinMap = $this->buildIzinMap($ids, $start, $last);
        $izinOther = $this->buildIzinOtherMap($ids, $start, $last);
        $spjMap = $this->buildSpjMap($ids, $start, $last);
        $claims = $this->buildClaimMap($ids);
        $todayStr = $today->toDateString();
        $afterWorkHours = now()->hour >= 17;

        $rows = [];

        foreach ($employees as $emp) {
            $from = $start->copy();
            $join = $this->startDateOf($emp);
            if ($join && $join->gt($from)) {
                $from = $join;
            }
            $isOb = $this->isOfficeBoy($emp->jabatan);

            for ($d = $from->copy(); $d->lte($last); $d->addDay()) {
                $date = $d->toDateString();
                $records = $attMap[$emp->id][$date] ?? [];
                $absen = $this->primaryRecord($records);
                $present = $this->isPresentRecord($absen);

                $izinRec = $izinMap[$emp->id][$date] ?? null;
                $spj = $spjMap[$emp->id][$date] ?? null;
                $approved = $leave['approved'][$emp->id][$date] ?? null;
                $pending = $leave['pending'][$emp->id][$date] ?? null;
                $rejected = $leave['rejected'][$emp->id][$date] ?? null;

                if (!$present) {
                    if (isset($holidays[$date])) {
                        continue;
                    }
                    $hasSubmission = $approved !== null || $pending !== null || $spj !== null || $izinRec !== null;
                    $workDay = $this->isExpectedToWork($d, $emp->jabatan) || ($isOb && $d->isWeekend() && $hasSubmission);
                    if (!$workDay) {
                        continue;
                    }
                }

                $ket = $this->classifyKeterangan($absen);
                $hasIzin = $izinRec !== null || $ket === 'izin';
                $izinMorning = $izinRec !== null && $izinRec['jam_mulai'] <= '12:00:00';
                $izinAlasan = $izinRec['alasan'] ?? ($ket === 'izin' ? (trim((string) $absen->keterangan) ?: '-') : null);

                $status = 'tidak_hadir';
                $jenis = null;
                $alasan = null;
                $penjelasan = null;
                $late = ['recorded' => false, 'late' => false, 'claim' => false, 'seconds' => 0];
                $expected = 0;

                if ($spj) {
                    $status = 'spj';
                    $alasan = $spj['tipe'];
                } elseif ($present) {
                    $expected = $this->expectedLateSeconds($absen, $emp, $d, $izinRec);
                    $late = $this->resolveLate($absen, $emp, $izinRec, $claims, $expected);
                    $status = $late['late'] ? 'telat' : (($izinMorning || $ket === 'izin') ? 'izin' : 'hadir');
                    $alasan = $hasIzin ? $izinAlasan : null;
                } elseif ($approved) {
                    $status = $approved['status'];
                    $jenis = $approved['label'];
                    $alasan = $approved['alasan'];
                } elseif ($ket === 'cuti' || $ket === 'sakit') {
                    $text = trim((string) $absen->keterangan);
                    $status = $ket === 'sakit' ? 'sakit' : $this->leaveStatusFromText($text);
                    $jenis = $text;
                    $alasan = $text;
                } elseif ($hasIzin) {
                    $status = 'izin';
                    $alasan = $izinAlasan;
                } elseif ($pending) {
                    $status = 'pending';
                    $jenis = $pending['label'];
                    $alasan = $pending['alasan'];
                }

                if ($status === 'tidak_hadir') {
                    $penjelasan = $this->explainNoReason($absen, $rejected, $izinOther[$emp->id][$date] ?? null);
                }

                if ($date === $todayStr && !$afterWorkHours && in_array($status, ['tidak_hadir', 'pending'], true)) {
                    continue;
                }

                $jamKeluar = collect($records)->pluck('jam_keluar')->filter()->first();
                $ketPulang = collect($records)->pluck('keterangan_pulang')->filter()->first();
                $noCheckout = $present && $status !== 'spj' && !$jamKeluar && $d->lt($today);
                $unflagged = $present && $status !== 'spj' && !$late['recorded'] && !$late['claim'] && $expected > 0;

                $issues = [];
                if (count($records) > 1) {
                    $issues[] = 'duplikat';
                }
                if ($noCheckout) {
                    $issues[] = 'tanpa_pulang';
                }
                if ($unflagged) {
                    $issues[] = 'telat_belum_tercatat';
                }

                $rows[] = [
                    'id' => $emp->id,
                    'nama' => $emp->nama_lengkap,
                    'jabatan' => $emp->jabatan,
                    'divisi' => $emp->divisi ?: 'Tanpa Divisi',
                    'foto' => $emp->foto,
                    'tanggal' => $date,
                    'status' => $status,
                    'jenis' => $jenis,
                    'penjelasan' => $penjelasan,
                    'alasan' => $alasan,
                    'has_izin' => $hasIzin,
                    'izin' => $izinRec,
                    'jam_masuk' => $absen?->jam_masuk,
                    'jam_keluar' => $jamKeluar,
                    'keterangan' => $absen?->keterangan,
                    'keterangan_pulang' => $ketPulang,
                    'waktu_keterlambatan' => $absen?->waktu_keterlambatan,
                    'late_seconds' => $late['seconds'],
                    'late_minutes' => round($late['seconds'] / 60, 1),
                    'expected_late_minutes' => round($expected / 60, 1),
                    'record_ids' => array_map(fn($r) => $r->id, $records),
                    'duplicate_count' => count($records),
                    'no_checkout' => $noCheckout,
                    'late_unflagged' => $unflagged,
                    'issues' => $issues,
                    'konteks' => $this->buildKonteks($status, $jenis, $hasIzin, $late['late'], $noCheckout, $unflagged),
                ];
            }
        }

        return ['rows' => collect($rows), 'employees' => $employees, 'holidays' => $holidays];
    }

    protected function calculateLeaveRecap($rows, $employees)
    {
        $emp = $employees->keyBy('id');
        $recap = [];

        foreach ($rows->groupBy('id') as $id => $items) {
            $n = fn($s) => $items->where('status', $s)->count();
            $cuti = $n('cuti');
            $lainnya = $n('cuti_lainnya');
            $sakit = $n('sakit');
            $izinCuti = $n('izin_cuti');
            $izin = $items->where('has_izin', true)->count();
            $pending = $n('pending');
            $total = $cuti + $lainnya + $sakit + $izinCuti + $izin;

            if ($total + $pending === 0) {
                continue;
            }

            $details = [];
            foreach ($items->sortBy('tanggal') as $r) {
                $s = $r['status'];
                if (in_array($s, self::LEAVE_STATUSES, true)) {
                    $jenis = self::LABELS[$s];
                    if ($s === 'cuti_lainnya' && $r['jenis']) {
                        $jenis .= ' (' . $r['jenis'] . ')';
                    }
                    $details[] = ['tanggal' => $r['tanggal'], 'key' => $s, 'jenis' => $jenis, 'alasan' => $r['alasan'] ?: '-'];
                } elseif ($s === 'pending') {
                    $details[] = ['tanggal' => $r['tanggal'], 'key' => 'pending', 'jenis' => ($r['jenis'] ?: 'Cuti') . ' (Menunggu Persetujuan)', 'alasan' => $r['alasan'] ?: '-'];
                }
                if ($r['has_izin']) {
                    $jam = $r['izin'] ? substr($r['izin']['jam_mulai'], 0, 5) . ' - ' . substr($r['izin']['jam_selesai'], 0, 5) : '';
                    $details[] = ['tanggal' => $r['tanggal'], 'key' => 'izin', 'jenis' => 'Izin 3 Jam' . ($jam ? " ({$jam})" : ''), 'alasan' => ($r['izin']['alasan'] ?? $r['alasan']) ?: '-'];
                }
            }

            $e = $emp->get($id);
            $recap[] = [
                'id' => $id,
                'nama' => optional($e)->nama_lengkap,
                'divisi' => optional($e)->divisi,
                'jabatan' => optional($e)->jabatan,
                'foto' => optional($e)->foto,
                'cuti' => $cuti,
                'cuti_lainnya' => $lainnya,
                'sakit' => $sakit,
                'izin_cuti' => $izinCuti,
                'izin' => $izin,
                'total' => $total,
                'pending' => $pending,
                'details' => $details,
            ];
        }

        return collect($recap)->sortByDesc('total')->values()->toArray();
    }

    public function calculateAttendanceSummary($rows, $employees, $recap)
    {
        $c = fn($s) => $rows->where('status', $s)->count();

        $hadir = $c('hadir');
        $telat = $c('telat');
        $izin = $c('izin');
        $cuti = $c('cuti');
        $cutiLainnya = $c('cuti_lainnya');
        $sakit = $c('sakit');
        $izinCuti = $c('izin_cuti');
        $spj = $c('spj');
        $pending = $c('pending');
        $tidakHadir = $c('tidak_hadir');

        $total = $rows->count();
        $denominator = $total - $cuti - $cutiLainnya - $sakit - $izinCuti;
        $attended = $hadir + $telat + $izin + $spj;
        $lateSeconds = $rows->where('status', 'telat')->sum('late_seconds');
        $onTime = $hadir + $izin;

        return [
            'total_hari_kerja' => $rows->pluck('tanggal')->unique()->count(),
            'total_karyawan' => $employees->count(),
            'hadir' => $hadir,
            'telat' => $telat,
            'izin' => $izin,
            'cuti' => $cuti,
            'cuti_lainnya' => $cutiLainnya,
            'izin_cuti' => $izinCuti,
            'sakit' => $sakit,
            'spj' => $spj,
            'pending' => $pending,
            'tidak_hadir' => $tidakHadir,
            'attendance_rate' => $denominator > 0 ? round(($attended / $denominator) * 100, 1) : 0,
            'punctuality_rate' => $onTime + $telat > 0 ? round(($onTime / ($onTime + $telat)) * 100, 1) : 100,
            'total_late_minutes' => (int) round($lateSeconds / 60),
            'avg_late_minutes' => $telat > 0 ? round($lateSeconds / 60 / $telat, 1) : 0,
            'total_cuti_sakit_izin' => collect($recap)->where('total', '>', 0)->count(),
            'no_checkout' => $rows->where('no_checkout', true)->count(),
            'duplikat' => $rows->where('duplicate_count', '>', 1)->count(),
            'telat_belum_tercatat' => $rows->where('late_unflagged', true)->count(),
            'audit_total' => $rows->filter(fn($r) => !empty($r['issues']))->count(),
        ];
    }

    protected function calculateDivisionLateness($rows)
    {
        return $rows->groupBy('divisi')->map(function ($items, $divisi) {
            $late = $items->where('status', 'telat');
            $n = $late->count();
            $attended = $items->whereIn('status', ['hadir', 'telat', 'izin'])->count();
            return [
                'divisi' => $divisi,
                'late_count' => $n,
                'attended' => $attended,
                'late_percentage' => $attended > 0 ? round($n / $attended * 100, 1) : 0,
                'avg_late_minutes' => $n > 0 ? round($late->sum('late_seconds') / 60 / $n, 1) : 0,
            ];
        })->filter(fn($d) => $d['attended'] > 0)->sortByDesc('late_percentage')->values()->toArray();
    }

    protected function calculateDistribution($rows)
    {
        $labels = [
            'hadir' => 'Hadir Tepat Waktu',
            'telat' => 'Terlambat',
            'izin' => 'Izin 3 Jam',
            'spj' => 'SPJ',
            'cuti' => 'Cuti',
            'cuti_lainnya' => 'Cuti Lainnya',
            'sakit' => 'Sakit',
            'izin_cuti' => 'Izin',
            'pending' => 'Menunggu Persetujuan',
            'tidak_hadir' => 'Tanpa Keterangan',
        ];
        $total = $rows->count();
        $items = [];
        foreach ($labels as $key => $label) {
            $count = $rows->where('status', $key)->count();
            $items[] = ['key' => $key, 'label' => $label, 'count' => $count, 'percentage' => $total > 0 ? round($count / $total * 100, 1) : 0];
        }
        return ['total' => $total, 'items' => $items];
    }

    protected function calculateDivisionAttendance($rows)
    {
        return $rows->groupBy('divisi')->map(function ($items, $divisi) {
            $total = max(1, $items->count());
            $pct = fn($s) => round($items->where('status', $s)->count() / $total * 100, 1);
            return [
                'divisi' => $divisi,
                'hadir' => $pct('hadir'),
                'terlambat' => $pct('telat'),
                'izin' => $pct('izin'),
                'cuti' => $pct('cuti'),
                'cuti_lainnya' => $pct('cuti_lainnya'),
                'sakit' => $pct('sakit'),
                'izin_cuti' => $pct('izin_cuti'),
            ];
        })->sortBy('divisi')->values()->toArray();
    }

    protected function calculateLateNotification($rows)
    {
        $level = function ($pct) {
            if ($pct === null) {
                return 'none';
            }
            if ($pct > 70) {
                return 'danger';
            }
            if ($pct > 50) {
                return 'warning';
            }
            return 'safe';
        };

        $latePct = function ($items) {
            $sum = 0;
            $days = 0;
            foreach ($items->groupBy('tanggal') as $day) {
                $den = $day->whereIn('status', ['hadir', 'telat', 'izin'])->count();
                if ($den > 0) {
                    $sum += $day->where('status', 'telat')->count() / $den * 100;
                    $days++;
                }
            }
            return $days > 0 ? round($sum / $days, 1) : null;
        };

        $overall = $latePct($rows);

        $divisions = $rows->groupBy('divisi')
            ->map(function ($items, $divisi) use ($latePct, $level) {
                $pct = $latePct($items);
                return [
                    'divisi' => $divisi,
                    'percentage' => $pct,
                    'status' => $level($pct),
                    'late_count' => $items->where('status', 'telat')->count(),
                ];
            })
            ->filter(fn($d) => in_array($d['status'], ['danger', 'warning'], true))
            ->sortByDesc('percentage')
            ->values()
            ->toArray();

        return [
            'percentage' => $overall,
            'status' => $level($overall),
            'total_late' => $rows->where('status', 'telat')->count(),
            'divisions' => $divisions,
            'thresholds' => ['danger' => 70, 'warning' => 50],
        ];
    }

    protected function monthRate(Carbon $monthStart, $divisi, $idKaryawan)
    {
        $key = 'att_rate_' . md5($monthStart->format('Y-m') . '|' . $divisi . '|' . $idKaryawan);

        return Cache::remember($key, 600, function () use ($monthStart, $divisi, $idKaryawan) {
            $end = $monthStart->copy()->endOfMonth()->startOfDay();
            $rows = $this->buildDailyStatus($monthStart->copy(), $end, $divisi, $idKaryawan)['rows'];
            $total = $rows->count();
            if ($total === 0) {
                return null;
            }
            $den = $total - $rows->whereIn('status', self::LEAVE_STATUSES)->count();
            if ($den <= 0) {
                return null;
            }
            $attended = $rows->whereIn('status', ['hadir', 'telat', 'izin', 'spj'])->count();
            return round($attended / $den * 100, 1);
        });
    }

    protected function generatePredictions($period, $divisi, $idKaryawan, $currentRate)
    {
        $anchor = $period['end']->copy()->min(now()->startOfDay())->startOfMonth();
        $rates = [];
        for ($i = 2; $i >= 0; $i--) {
            $rate = $this->monthRate($anchor->copy()->subMonthsNoOverflow($i), $divisi, $idKaryawan);
            if ($rate !== null) {
                $rates[] = $rate;
            }
        }

        $n = count($rates);
        $clamp = fn($v) => round(max(0, min(100, $v)), 1);
        $projections = [
            'next_month' => ['estimated_rate' => null, 'confidence' => 'data belum cukup'],
            'next_quarter' => ['estimated_rate' => null, 'confidence' => 'data belum cukup'],
            'next_year' => ['estimated_rate' => null, 'confidence' => 'data belum cukup'],
        ];

        if ($n >= 2) {
            $last = end($rates);
            $slope = ($last - $rates[0]) / ($n - 1);
            $projections = [
                'next_month' => ['estimated_rate' => $clamp($last + $slope), 'confidence' => $n >= 3 ? 'sedang' : 'rendah'],
                'next_quarter' => ['estimated_rate' => $clamp($last + $slope * 1.5), 'confidence' => 'rendah'],
                'next_year' => ['estimated_rate' => $clamp(array_sum($rates) / $n), 'confidence' => 'sangat rendah'],
            ];
        }

        $targets = [
            95 => ['timeline' => '3 bulan', 'actions' => ['Pengingat absen otomatis', 'Evaluasi jam masuk']],
            97 => ['timeline' => '6 bulan', 'actions' => ['Tindak lanjut keterlambatan berulang', 'Rapikan data absen pulang']],
            99 => ['timeline' => '12 bulan', 'actions' => ['Audit data berkala', 'Evaluasi beban kerja dan transportasi']],
        ];
        $milestones = [];
        foreach ($targets as $target => $info) {
            if ($target > $currentRate) {
                $milestones[] = ['target' => $target] + $info;
            }
        }

        return [
            'current_rate' => $currentRate,
            'history' => $rates,
            'projections' => $projections,
            'milestones' => $milestones,
        ];
    }

    protected function generateOpportunities($summary, $notification)
    {
        $items = [];

        if ($summary['tidak_hadir'] > 0) {
            $items[] = ['priority' => 'high', 'title' => 'Konfirmasi Ketidakhadiran Tanpa Keterangan', 'description' => $summary['tidak_hadir'] . ' hari kerja belum memiliki cuti, sakit, atau izin. Minta karyawan atau atasan melengkapi pengajuan.', 'impact' => 'Data kehadiran lebih akurat', 'effort' => 'rendah', 'timeline' => '1 minggu'];
        }
        if ($summary['telat_belum_tercatat'] > 0) {
            $items[] = ['priority' => 'high', 'title' => 'Periksa Keterlambatan Belum Tercatat', 'description' => $summary['telat_belum_tercatat'] . ' absen masuk melewati batas waktu tetapi tidak tercatat terlambat. Cek di tab Audit.', 'impact' => 'Perhitungan keterlambatan akurat', 'effort' => 'rendah', 'timeline' => '1 minggu'];
        }
        if ($summary['no_checkout'] > 0) {
            $items[] = ['priority' => 'medium', 'title' => 'Lengkapi Absen Pulang', 'description' => $summary['no_checkout'] . ' hari kerja tidak memiliki absen pulang. Cek di tab Audit.', 'impact' => 'Jam kerja terekam lengkap', 'effort' => 'rendah', 'timeline' => '1 minggu'];
        }
        if ($summary['duplikat'] > 0) {
            $items[] = ['priority' => 'medium', 'title' => 'Rapikan Data Absen Ganda', 'description' => $summary['duplikat'] . ' hari kerja memiliki lebih dari satu data absen.', 'impact' => 'Tidak ada data ganda', 'effort' => 'rendah', 'timeline' => '1 minggu'];
        }
        if ($summary['pending'] > 0) {
            $items[] = ['priority' => 'medium', 'title' => 'Percepat Persetujuan Cuti', 'description' => $summary['pending'] . ' hari kerja masih menunggu persetujuan manager.', 'impact' => 'Tidak ada pengajuan menggantung', 'effort' => 'rendah', 'timeline' => '1 minggu'];
        }
        if ($summary['attendance_rate'] < 90 && $summary['total_hari_kerja'] > 0) {
            $items[] = ['priority' => 'high', 'title' => 'Tingkatkan Kehadiran', 'description' => 'Tingkat kehadiran ' . $summary['attendance_rate'] . '% di bawah target 90%.', 'impact' => 'Kehadiran mencapai target', 'effort' => 'sedang', 'timeline' => '1-2 bulan'];
        }
        if ($summary['avg_late_minutes'] > 15) {
            $items[] = ['priority' => 'medium', 'title' => 'Tinjau Pola Keterlambatan', 'description' => 'Rata-rata keterlambatan ' . $summary['avg_late_minutes'] . ' menit sekali terlambat.', 'impact' => 'Durasi keterlambatan menurun', 'effort' => 'sedang', 'timeline' => '1-2 bulan'];
        }
        if (in_array($notification['status'], ['danger', 'warning'], true)) {
            $items[] = ['priority' => $notification['status'] === 'danger' ? 'high' : 'medium', 'title' => 'Tindak Lanjut Keterlambatan Divisi', 'description' => 'Rata-rata keterlambatan harian ' . $notification['percentage'] . '% melewati batas ' . ($notification['status'] === 'danger' ? '70%' : '50%') . '.', 'impact' => 'Keterlambatan divisi menurun', 'effort' => 'sedang', 'timeline' => '1-2 bulan'];
        }

        $weight = ['high' => 3, 'medium' => 2, 'low' => 1];
        return collect($items)->sortByDesc(fn($o) => $weight[$o['priority']] ?? 0)->values()->toArray();
    }

    protected function buildAnalytics(Request $request, $data = null, $period = null)
    {
        $period ??= $this->resolvePeriod($request);
        $divisi = $request->input('divisi', 'all');
        $idKaryawan = $request->input('id_karyawan');
        $data ??= $this->buildDailyStatus($period['start'], $period['end'], $divisi, $idKaryawan);
        $rows = $data['rows'];

        $recap = $this->calculateLeaveRecap($rows, $data['employees']);
        $summary = $this->calculateAttendanceSummary($rows, $data['employees'], $recap);
        $notification = $this->calculateLateNotification($rows);
        $summary['leave_recap'] = $recap;

        $activeEmployees = $this->activeEmployeeQuery()->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'divisi']);

        return [
            'success' => true,
            'summary' => $summary,
            'charts' => [
                'late_division' => $this->calculateDivisionLateness($rows),
                'distribution' => $this->calculateDistribution($rows),
                'division_attendance' => $this->calculateDivisionAttendance($rows),
                'late_notification' => $notification,
            ],
            'predictions' => $this->generatePredictions($period, $divisi, $idKaryawan, $summary['attendance_rate']),
            'opportunities' => $this->generateOpportunities($summary, $notification),
            'period' => $this->periodPayload($period),
            'filters' => [
                'divisions' => $activeEmployees->pluck('divisi')->filter()->unique()->sort()->values()->toArray(),
                'employees' => $activeEmployees->map(fn($e) => ['id' => $e->id, 'nama' => $e->nama_lengkap, 'divisi' => $e->divisi])->values()->toArray(),
            ],
        ];
    }

    public function getAttendanceAnalytics(Request $request)
    {
        try {
            return response()->json($this->buildAnalytics($request));
        } catch (\Throwable $e) {
            return $this->failure('Gagal memuat analytics: ' . $e->getMessage());
        }
    }

    protected function matrixDaily($data, $period)
    {
        $start = $period['start'];
        $n = $start->daysInMonth;
        $today = now()->startOfDay();

        $days = [];
        for ($i = 1; $i <= $n; $i++) {
            $c = $start->copy()->day($i);
            $key = $c->toDateString();
            $days[] = [
                'day' => $i,
                'date' => $key,
                'weekend' => $c->isWeekend(),
                'holiday' => isset($data['holidays'][$key]),
                'future' => $c->gt($today),
            ];
        }

        $byEmp = $data['rows']->groupBy('id')->map(fn($g) => $g->keyBy('tanggal'));
        $rows = [];

        foreach ($data['employees'] as $emp) {
            $mine = $byEmp->get($emp->id, collect());
            $cells = [];

            foreach ($days as $day) {
                $r = $mine->get($day['date']);
                if ($r) {
                    $tip = collect($r['konteks'])->pluck('l')->implode(' · ');
                    $tip .= ' | Masuk ' . ($r['jam_masuk'] ?: '-') . ' · Pulang ' . ($r['jam_keluar'] ?: '-');
                    $cells[] = [
                        'code' => self::CODES[$r['status']],
                        'text' => $r['status'] === 'telat' ? (string) max(1, (int) round($r['late_minutes'])) : ($r['status'] === 'hadir' ? '✓' : self::CODES[$r['status']]),
                        'status' => $r['status'],
                        'nc' => $r['no_checkout'],
                        'tip' => $tip,
                    ];
                } elseif ($day['holiday']) {
                    $cells[] = ['code' => 'B'];
                } elseif ($day['future']) {
                    $cells[] = ['code' => ''];
                } elseif (!$this->isExpectedToWork($start->copy()->day($day['day']), $emp->jabatan)) {
                    $cells[] = ['code' => 'X'];
                } else {
                    $cells[] = ['code' => '-'];
                }
            }

            $rows[] = [
                'id' => $emp->id,
                'nama' => $emp->nama_lengkap,
                'divisi' => $emp->divisi ?: '-',
                'jabatan' => $emp->jabatan ?: '-',
                'cells' => $cells,
                'totals' => [
                    'hadir' => $mine->where('status', 'hadir')->count(),
                    'telat' => $mine->where('status', 'telat')->count(),
                    'cuti' => $mine->where('status', 'cuti')->count(),
                    'cuti_lainnya' => $mine->where('status', 'cuti_lainnya')->count(),
                    'sakit' => $mine->where('status', 'sakit')->count(),
                    'izin_cuti' => $mine->where('status', 'izin_cuti')->count(),
                    'izin' => $mine->where('has_izin', true)->count(),
                    'spj' => $mine->where('status', 'spj')->count(),
                    'pending' => $mine->where('status', 'pending')->count(),
                    'tidak_hadir' => $mine->where('status', 'tidak_hadir')->count(),
                    'tanpa_pulang' => $mine->where('no_checkout', true)->count(),
                ],
            ];
        }

        return ['mode' => 'matrix_daily', 'days' => $days, 'rows' => $rows];
    }

    protected function matrixMonthly($data, $period)
    {
        $cursor = $period['type'] === 'quarter' ? $period['start']->copy() : Carbon::create($period['year'], 1, 1)->startOfDay();
        $count = $period['type'] === 'quarter' ? 3 : 12;

        $months = [];
        for ($i = 0; $i < $count; $i++) {
            $m = $cursor->copy()->addMonthsNoOverflow($i);
            $months[] = ['key' => $m->format('Y-m'), 'label' => $m->copy()->locale('id')->translatedFormat('F')];
        }

        $byEmp = $data['rows']->groupBy('id')->map(fn($g) => $g->groupBy(fn($r) => substr($r['tanggal'], 0, 7)));
        $rows = [];

        foreach ($data['employees'] as $emp) {
            $mine = $byEmp->get($emp->id, collect());
            $cells = [];
            $totalSeconds = 0;
            $totalCount = 0;

            foreach ($months as $m) {
                $items = $mine->get($m['key']);
                if (!$items || $items->isEmpty()) {
                    $cells[] = ['state' => 'none', 'text' => 'Tidak ada data', 'seconds' => 0, 'count' => 0];
                    continue;
                }
                $late = $items->where('status', 'telat');
                $seconds = (int) $late->sum('late_seconds');
                $cnt = $late->count();
                $totalSeconds += $seconds;
                $totalCount += $cnt;
                $cells[] = [
                    'state' => $cnt > 0 || $seconds > 0 ? 'late' : 'ok',
                    'text' => $this->lateText($seconds, $cnt),
                    'seconds' => $seconds,
                    'count' => $cnt,
                ];
            }

            $rows[] = [
                'id' => $emp->id,
                'nama' => $emp->nama_lengkap,
                'divisi' => $emp->divisi ?: '-',
                'jabatan' => $emp->jabatan ?: '-',
                'cells' => $cells,
                'totals' => ['late_count' => $totalCount, 'late_minutes' => (int) round($totalSeconds / 60)],
            ];
        }

        return ['mode' => 'matrix_monthly', 'months' => $months, 'rows' => $rows];
    }

    protected function buildMatrix($data, $period)
    {
        return $period['type'] === 'month' ? $this->matrixDaily($data, $period) : $this->matrixMonthly($data, $period);
    }

    protected function flattenMatrix(array $m)
    {
        if ($m['mode'] === 'matrix_daily') {
            $headers = ['Nama', 'Divisi', 'Jabatan'];
            foreach ($m['days'] as $d) {
                $headers[] = $d['day'];
            }
            array_push($headers, 'Total Hadir', 'Total Telat', 'Total Cuti', 'Total Cuti Lainnya', 'Total Sakit', 'Total Izin', 'Total Izin 3 Jam', 'Total SPJ', 'Total Menunggu', 'Total Tanpa Keterangan', 'Total Tanpa Absen Pulang');

            $rows = [];
            foreach ($m['rows'] as $r) {
                $row = [$r['nama'], $r['divisi'], $r['jabatan']];
                foreach ($r['cells'] as $c) {
                    $row[] = $c['code'];
                }
                $t = $r['totals'];
                array_push($row, $t['hadir'], $t['telat'], $t['cuti'], $t['cuti_lainnya'], $t['sakit'], $t['izin_cuti'], $t['izin'], $t['spj'], $t['pending'], $t['tidak_hadir'], $t['tanpa_pulang']);
                $rows[] = $row;
            }
            return ['headers' => $headers, 'rows' => $rows];
        }

        $headers = ['Nama', 'Divisi', 'Jabatan'];
        foreach ($m['months'] as $mo) {
            $headers[] = $mo['label'];
        }
        array_push($headers, 'Total Telat (kali)', 'Total Telat (menit)');

        $rows = [];
        foreach ($m['rows'] as $r) {
            $row = [$r['nama'], $r['divisi'], $r['jabatan']];
            foreach ($r['cells'] as $c) {
                $row[] = $c['text'];
            }
            $row[] = $r['totals']['late_count'];
            $row[] = $r['totals']['late_minutes'];
            $rows[] = $row;
        }
        return ['headers' => $headers, 'rows' => $rows];
    }

    protected function employeePayload($data)
    {
        $emp = $data['employees']->first();
        $items = $data['rows']->sortByDesc('tanggal')->values();
        $c = fn($s) => $items->where('status', $s)->count();

        return [
            'mode' => 'employee',
            'employee' => $emp ? ['id' => $emp->id, 'nama' => $emp->nama_lengkap, 'jabatan' => $emp->jabatan, 'divisi' => $emp->divisi, 'foto' => $emp->foto] : null,
            'items' => $items->all(),
            'summary' => [
                'hadir' => $c('hadir'),
                'telat' => $c('telat'),
                'izin' => $items->where('has_izin', true)->count(),
                'cuti' => $c('cuti'),
                'cuti_lainnya' => $c('cuti_lainnya'),
                'izin_cuti' => $c('izin_cuti'),
                'sakit' => $c('sakit'),
                'spj' => $c('spj'),
                'tidak_hadir' => $c('tidak_hadir'),
                'tanpa_pulang' => $items->where('no_checkout', true)->count(),
                'total_keterlambatan' => $this->formatSeconds($items->where('status', 'telat')->sum('late_seconds')),
            ],
        ];
    }

    protected function datesPayload($data)
    {
        $dates = $data['rows']
            ->groupBy('tanggal')
            ->map(function ($items, $date) use ($data) {
                return [
                    'date' => $date,
                    'holiday' => $data['holidays'][$date]['nama'] ?? null,
                    'rows' => $items->sortBy('nama')->values()->all(),
                ];
            })
            ->sortKeysDesc()
            ->values()
            ->all();

        return ['mode' => 'dates', 'dates' => $dates];
    }

    public function getAttendanceRecords(Request $request)
    {
        try {
            $period = $this->resolvePeriod($request);
            $idKaryawan = $request->input('id_karyawan');
            $view = $request->input('view', 'list');

            $data = $this->buildDailyStatus($period['start'], $period['end'], $request->input('divisi', 'all'), $idKaryawan);

            if ($view === 'list' && $idKaryawan) {
                $payload = $this->employeePayload($data);
            } elseif ($view === 'list' && $period['type'] === 'month') {
                $payload = $this->datesPayload($data);
            } else {
                $payload = $this->buildMatrix($data, $period);
            }

            return response()->json(['success' => true, 'period' => $this->periodPayload($period)] + $payload);
        } catch (\Throwable $e) {
            return $this->failure('Gagal memuat rekap: ' . $e->getMessage());
        }
    }

    public function getAttendanceAudit(Request $request)
    {
        try {
            $period = $this->resolvePeriod($request);
            $data = $this->buildDailyStatus($period['start'], $period['end'], $request->input('divisi', 'all'), $request->input('id_karyawan'));
            $rows = $data['rows'];

            $isLate = fn($r) => $r['status'] === 'telat' || $r['late_unflagged'];

            $summary = [
                'total_temuan' => $rows->filter(fn($r) => !empty($r['issues']))->count(),
                'duplikat' => $rows->where('duplicate_count', '>', 1)->count(),
                'tanpa_pulang' => $rows->where('no_checkout', true)->count(),
                'telat_belum_tercatat' => $rows->where('late_unflagged', true)->count(),
                'kombinasi' => $rows->filter(fn($r) => $r['no_checkout'] && $r['late_unflagged'])->count(),
                'telat_tanpa_pulang' => $rows->filter(fn($r) => $r['no_checkout'] && $isLate($r))->count(),
            ];

            $kategori = $request->input('kategori', 'temuan');
            $temuan = $request->input('temuan', 'semua');

            $filtered = $rows->filter(function ($r) use ($kategori, $temuan, $isLate) {
                $okKategori = match ($kategori) {
                    'temuan' => !empty($r['issues']),
                    'telat' => $isLate($r),
                    'izin' => $r['has_izin'],
                    'cuti' => in_array($r['status'], self::LEAVE_STATUSES, true),
                    'telat_tanpa_pulang' => $r['no_checkout'] && $isLate($r),
                    default => true,
                };
                if (!$okKategori) {
                    return false;
                }
                return match ($temuan) {
                    'duplikat' => $r['duplicate_count'] > 1,
                    'tanpa_pulang' => $r['no_checkout'],
                    'telat_belum_tercatat' => $r['late_unflagged'],
                    'kombinasi' => $r['no_checkout'] && $r['late_unflagged'],
                    default => true,
                };
            });

            $sorted = $filtered->sort(function ($a, $b) {
                return [$b['tanggal'], $a['nama']] <=> [$a['tanggal'], $b['nama']];
            })->values();

            $limit = 1500;
            $items = $sorted->take($limit)->map(fn($r) => [
                'id' => $r['id'],
                'nama' => $r['nama'],
                'jabatan' => $r['jabatan'],
                'divisi' => $r['divisi'],
                'tanggal' => $r['tanggal'],
                'status' => $r['status'],
                'jam_masuk' => $r['jam_masuk'],
                'jam_keluar' => $r['jam_keluar'],
                'keterangan' => $r['keterangan'],
                'keterangan_pulang' => $r['keterangan_pulang'],
                'waktu_keterlambatan' => $r['waktu_keterlambatan'],
                'expected_late_minutes' => $r['expected_late_minutes'],
                'duplicate_count' => $r['duplicate_count'],
                'record_ids' => $r['record_ids'],
                'izin' => $r['izin'],
                'alasan' => $r['alasan'],
                'issues' => $r['issues'],
                'konteks' => $r['konteks'],
            ])->all();

            return response()->json([
                'success' => true,
                'period' => $this->periodPayload($period),
                'summary' => $summary,
                'total' => $sorted->count(),
                'truncated' => $sorted->count() > $limit,
                'items' => $items,
            ]);
        } catch (\Throwable $e) {
            return $this->failure('Gagal memuat audit: ' . $e->getMessage());
        }
    }

    public function getAttendanceCalendar(Request $request)
    {
        try {
            $bulan = (int) $request->input('month', now()->month);
            $tahun = (int) $request->input('year', now()->year);

            $start = Carbon::create($tahun, $bulan, 1)->startOfDay();
            $end = $start->copy()->endOfMonth()->startOfDay();

            $data = $this->buildDailyStatus($start, $end, $request->input('divisi', 'all'), $request->input('id_karyawan'));
            $byDate = $data['rows']->groupBy('tanggal');
            $holidays = $data['holidays'];
            $today = now()->startOfDay();

            $calendar = [];
            $totals = array_fill_keys(['telat', 'cuti', 'cuti_lainnya', 'sakit', 'izin_cuti', 'izin', 'spj', 'pending', 'tidak_hadir', 'tanpa_pulang', 'libur', 'weekend'], 0);

            for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                $dateStr = $d->toDateString();
                $items = $byDate->get($dateStr, collect());
                $isHoliday = isset($holidays[$dateStr]);
                $isWeekend = $d->isWeekend();

                $counts = [
                    'telat' => $items->where('status', 'telat')->count(),
                    'cuti' => $items->where('status', 'cuti')->count(),
                    'cuti_lainnya' => $items->where('status', 'cuti_lainnya')->count(),
                    'sakit' => $items->where('status', 'sakit')->count(),
                    'izin_cuti' => $items->where('status', 'izin_cuti')->count(),
                    'izin' => $items->where('has_izin', true)->count(),
                    'spj' => $items->where('status', 'spj')->count(),
                    'pending' => $items->where('status', 'pending')->count(),
                    'tidak_hadir' => $items->where('status', 'tidak_hadir')->count(),
                    'tanpa_pulang' => $items->where('no_checkout', true)->count(),
                ];

                foreach ($counts as $k => $v) {
                    $totals[$k] += $v;
                }
                if ($isHoliday) {
                    $totals['libur']++;
                } elseif ($isWeekend) {
                    $totals['weekend']++;
                }

                $calendar[] = [
                    'date' => $dateStr,
                    'day' => $d->day,
                    'is_weekend' => $isWeekend,
                    'is_holiday' => $isHoliday,
                    'holiday_name' => $holidays[$dateStr]['nama'] ?? null,
                    'holiday_type' => $holidays[$dateStr]['tipe'] ?? null,
                    'is_future' => $d->gt($today),
                    'counts' => $counts,
                ];
            }

            return response()->json([
                'success' => true,
                'calendar' => $calendar,
                'totals' => $totals,
                'month' => $bulan,
                'year' => $tahun,
            ]);
        } catch (\Throwable $e) {
            return $this->failure('Gagal memuat kalender: ' . $e->getMessage());
        }
    }

    public function getDailyAttendanceDetails(Request $request)
    {
        try {
            $tanggal = $request->input('date');
            if (!$tanggal) {
                return $this->failure('Tanggal tidak valid', 400);
            }

            $date = Carbon::parse($tanggal)->startOfDay();
            $data = $this->buildDailyStatus($date, $date, $request->input('divisi', 'all'), $request->input('id_karyawan'));

            $order = ['telat' => 1, 'tidak_hadir' => 2, 'pending' => 3, 'cuti' => 4, 'cuti_lainnya' => 5, 'sakit' => 6, 'izin_cuti' => 7, 'izin' => 8, 'spj' => 9, 'hadir' => 10];
            $rows = $data['rows']->sortBy(fn($r) => [$order[$r['status']] ?? 11, $r['nama']])->values();
            $c = fn($s) => $rows->where('status', $s)->count();

            return response()->json([
                'success' => true,
                'date' => $date->copy()->locale('id')->translatedFormat('d F Y'),
                'day_name' => $date->copy()->locale('id')->translatedFormat('l'),
                'is_weekend' => $date->isWeekend(),
                'is_holiday' => count($data['holidays']) > 0,
                'holiday_names' => array_values(array_column($data['holidays'], 'nama')),
                'statistics' => [
                    'total' => $rows->count(),
                    'hadir' => $c('hadir'),
                    'telat' => $c('telat'),
                    'izin' => $c('izin'),
                    'cuti' => $c('cuti'),
                    'cuti_lainnya' => $c('cuti_lainnya'),
                    'sakit' => $c('sakit'),
                    'izin_cuti' => $c('izin_cuti'),
                    'spj' => $c('spj'),
                    'pending' => $c('pending'),
                    'tidak_hadir' => $c('tidak_hadir'),
                    'tanpa_pulang' => $rows->where('no_checkout', true)->count(),
                ],
                'rows' => $rows->all(),
            ]);
        } catch (\Throwable $e) {
            return $this->failure('Gagal memuat detail: ' . $e->getMessage());
        }
    }

    public function getDivisionDailyStats(Request $request)
    {
        $period = $this->resolvePeriod($request);
        $data = $this->buildDailyStatus($period['start'], $period['end'], $request->input('divisi', 'all'), $request->input('id_karyawan'));

        $result = $data['rows']
            ->groupBy('tanggal')
            ->map(function ($items, $date) {
                $divisions = $items->groupBy('divisi')->map(function ($g) {
                    $total = $g->count();
                    $attended = $g->whereIn('status', ['hadir', 'telat', 'izin', 'spj'])->count();
                    $onLeave = $g->whereIn('status', self::LEAVE_STATUSES)->count();
                    return [
                        'total' => $total,
                        'hadir' => $g->where('status', 'hadir')->count(),
                        'telat' => $g->where('status', 'telat')->count(),
                        'cuti' => $g->where('status', 'cuti')->count(),
                        'cuti_lainnya' => $g->where('status', 'cuti_lainnya')->count(),
                        'sakit' => $g->where('status', 'sakit')->count(),
                        'izin_cuti' => $g->where('status', 'izin_cuti')->count(),
                        'izin' => $g->where('has_izin', true)->count(),
                        'spj' => $g->where('status', 'spj')->count(),
                        'pending' => $g->where('status', 'pending')->count(),
                        'tidak_hadir' => $g->where('status', 'tidak_hadir')->count(),
                        'rate' => $total - $onLeave > 0 ? round(($attended / ($total - $onLeave)) * 100, 1) : 100,
                    ];
                });
                return ['date' => $date, 'day' => (int) substr($date, 8, 2), 'divisions' => $divisions];
            })
            ->sortKeys()
            ->values();

        return response()->json(['success' => true, 'data' => $result]);
    }

    public function getTopLateEmployees(Request $request)
    {
        $period = $this->resolvePeriod($request);
        $limit = (int) $request->input('limit', 10);

        $data = $this->buildDailyStatus($period['start'], $period['end'], $request->input('divisi', 'all'));
        $employees = $data['employees']->keyBy('id');

        $top = $data['rows']
            ->where('status', 'telat')
            ->groupBy('id')
            ->map(function ($items, $id) use ($employees) {
                $e = $employees->get($id);
                $minutes = $items->sum('late_seconds') / 60;
                $count = $items->count();
                return [
                    'id' => $id,
                    'nama' => optional($e)->nama_lengkap,
                    'jabatan' => optional($e)->jabatan,
                    'divisi' => optional($e)->divisi,
                    'foto' => optional($e)->foto,
                    'late_count' => $count,
                    'total_late_minutes' => round($minutes),
                    'avg_late_minutes' => $count > 0 ? round($minutes / $count, 1) : 0,
                ];
            })
            ->sortByDesc('total_late_minutes')
            ->take($limit)
            ->values();

        return response()->json(['success' => true, 'data' => $top]);
    }

    public function exportAttendanceReport(Request $request)
    {
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        try {
            $format = $request->input('format', 'pdf');
            $period = $this->resolvePeriod($request);
            $data = $this->buildDailyStatus($period['start'], $period['end'], $request->input('divisi', 'all'), $request->input('id_karyawan'));

            // Hanya hitung yang dipakai export (tanpa prediksi 3 bulan dan filter dropdown)
            $recap = $this->calculateLeaveRecap($data['rows'], $data['employees']);
            $summary = $this->calculateAttendanceSummary($data['rows'], $data['employees'], $recap);
            $matrix = $this->buildMatrix($data, $period);

            if (in_array($format, ['xlsx', 'csv'], true)) {
                return $this->exportAttendanceExcel(['summary' => $summary], $this->flattenMatrix($matrix), $period);
            }

            return $this->exportAttendancePdf($summary, $matrix, $period);
        } catch (\Throwable $e) {
            report($e);
            return $this->failure('Gagal export: ' . $e->getMessage());
        }
    }

    protected function exportAttendancePdf($summary, $matrix, $period)
    {
        $pdf = Pdf::loadView('HR.exports.attendance_pdf', [
            'summary' => $summary,
            'matrix' => $matrix,
            'period' => $period['label'],
            'generated_at' => now()->format('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $canvas->page_text($canvas->get_width() - 80, $canvas->get_height() - 22, 'Hal. {PAGE_NUM} / {PAGE_COUNT}', $font, 7, [0.5, 0.5, 0.5]);

        return $pdf->download('Laporan_Attendance_' . Str::slug($period['label'], '_') . '.pdf');
    }

    protected function exportAttendanceExcel($analytics, $matrix, $period)
    {
        $isDaily = $period['type'] === 'month';
        $ref = fn($col, $row) => Coordinate::stringFromColumnIndex($col) . $row;

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Attendance');

        $sheet->mergeCells('A1:C1');
        $sheet->setCellValue('A1', 'LAPORAN KEHADIRAN KARYAWAN');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:C2');
        $sheet->setCellValue('A2', 'Periode: ' . $period['label']);
        $sheet->mergeCells('A3:C3');
        $sheet->setCellValue('A3', 'Tipe: ' . ($isDaily ? 'HARIAN' : 'REKAP'));
        $sheet->mergeCells('A4:C4');
        $sheet->setCellValue('A4', 'Dicetak: ' . now()->format('d F Y H:i'));
        $sheet->getRowDimension(4)->setRowHeight(15);
        $sheet->getRowDimension(5)->setRowHeight(5);

        $col = 1;
        foreach ($matrix['headers'] as $header) {
            $cell = $ref($col, 6);
            $sheet->setCellValue($cell, $header);
            $style = $sheet->getStyle($cell);
            $style->getFont()->setBold(true)->setSize(8);
            $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF2C3E50');
            $style->getFont()->getColor()->setARGB('FFFFFFFF');
            $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

            $letter = Coordinate::stringFromColumnIndex($col);
            if ($col === 1) {
                $sheet->getColumnDimension($letter)->setWidth(22);
            } elseif ($col <= 3) {
                $sheet->getColumnDimension($letter)->setWidth(18);
            } elseif (is_int($header)) {
                $sheet->getColumnDimension($letter)->setWidth(2.8);
            } else {
                $sheet->getColumnDimension($letter)->setWidth($isDaily ? 13 : 22);
            }
            $col++;
        }
        $sheet->getRowDimension(6)->setRowHeight($isDaily ? 30 : 36);

        $display = ['H' => '✓', 'L' => 'L', 'C' => 'C', 'O' => 'O', 'S' => 'S', 'Z' => 'Z', 'I' => 'I', 'J' => 'J', 'P' => 'P', 'T' => 'T', 'B' => 'B', 'X' => '•', '-' => ''];
        $fills = ['L' => 'FFFEE2E2', 'C' => 'FFE0F2FE', 'O' => 'FFCFFAFE', 'S' => 'FFEDE9FE', 'Z' => 'FFFEF9C3', 'I' => 'FFCCFBF1', 'J' => 'FFE0E7FF', 'P' => 'FFFFEDD5', 'T' => 'FFE5E7EB', 'B' => 'FFFEF3C7', 'X' => 'FFF3F4F6'];
        $fontColors = ['L' => 'FFDC2626', 'C' => 'FF0284C7', 'O' => 'FF0891B2', 'S' => 'FF7C3AED', 'Z' => 'FFA16207', 'I' => 'FF0D9488', 'J' => 'FF4F46E5', 'P' => 'FFF97316', 'T' => 'FF374151', 'B' => 'FFD97706', 'X' => 'FF999999'];

        $startRow = 7;
        foreach ($matrix['rows'] as $rIdx => $dataRow) {
            $row = $startRow + $rIdx;
            $col = 1;
            foreach ($dataRow as $cIdx => $value) {
                $isDayCell = $isDaily && $col > 3 && is_int($matrix['headers'][$cIdx] ?? null);
                $shown = $isDayCell && is_string($value) ? ($display[$value] ?? $value) : $value;

                $cell = $ref($col, $row);
                $sheet->setCellValue($cell, $shown);
                $style = $sheet->getStyle($cell);
                $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $style->getFont()->setSize(8);
                $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                if ($col <= 3) {
                    $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    if ($col === 1) {
                        $style->getFont()->setBold(true);
                    }
                }

                if ($isDayCell && is_string($value) && isset($fills[$value])) {
                    $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($fills[$value]);
                    $style->getFont()->getColor()->setARGB($fontColors[$value]);
                    if (in_array($value, ['L', 'T'], true)) {
                        $style->getFont()->setBold(true);
                    }
                }
                $col++;
            }
            $sheet->getRowDimension($row)->setRowHeight(18);
        }

        if ($isDaily) {
            $legendRow = $startRow + count($matrix['rows']) + 2;
            $sheet->setCellValue("A{$legendRow}", 'KETERANGAN:');
            $sheet->getStyle("A{$legendRow}")->getFont()->setBold(true)->setSize(9);

            $legend = [['✓', 'Hadir tepat waktu'], ['L', 'Terlambat'], ['C', 'Cuti disetujui'], ['O', 'Cuti lainnya (Berduka, Menikah, Hamil & Melahirkan)'], ['S', 'Sakit disetujui'], ['Z', 'Izin disetujui'], ['I', 'Izin 3 jam disetujui'], ['J', 'SPJ disetujui'], ['P', 'Cuti/sakit menunggu persetujuan'], ['T', 'Tidak hadir tanpa keterangan'], ['B', 'Libur nasional'], ['•', 'Akhir pekan']];
            foreach ($legend as $i => $item) {
                $sheet->setCellValue($ref(1, $legendRow + 1 + $i), $item[0]);
                $sheet->setCellValue($ref(2, $legendRow + 1 + $i), $item[1]);
                $sheet->getStyle($ref(1, $legendRow + 1 + $i))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }

        $sheet->freezePane('D7');
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(6, 6);
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.5)->setRight(0.3)->setBottom(0.5)->setLeft(0.3);
        $sheet->getPageSetup()->setHorizontalCentered(true);

        $filename = 'Laporan_Attendance_' . Str::slug($period['label'], '_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}