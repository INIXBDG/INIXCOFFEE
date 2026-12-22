<?php

namespace App\Http\Controllers;

use App\Models\Tickets;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardItsmController extends Controller
{
    /**
     * Helper untuk menambahkan filter bulan ke query Eloquent (sargable untuk index created_at).
     */
    private function applyMonthFilter($query, $month)
    {
        if ($month && $month !== 'all') {
            if (preg_match('/^(\d{4})-(\d{2})$/', (string) $month, $matches)) {
                $start = Carbon::create((int) $matches[1], (int) $matches[2], 1)->startOfMonth();
                $query->whereBetween('created_at', [
                    $start->toDateTimeString(),
                    $start->copy()->endOfMonth()->toDateTimeString(),
                ]);
            } else {
                $query->whereRaw("DATE_FORMAT(created_at, '%Y-%m') = ?", [$month]);
            }
        }
        return $query;
    }

    /**
     * Mengambil daftar bulan unik dari data tiket.
     */
    public function getListBulan()
    {
        $bulanList = Tickets::selectRaw("DISTINCT DATE_FORMAT(created_at, '%Y-%m') as bulan_tahun")
            ->whereNotNull('created_at')
            ->orderBy('bulan_tahun', 'desc')
            ->pluck('bulan_tahun');

        return response()->json($bulanList);
    }

    /**
     * 1. Jumlah Permintaan (Ticketing) per Divisi.
     */
    public function getJumlahPermintaan(Request $request)
    {
        $query = Tickets::select('divisi', DB::raw('COUNT(*) as total'))
            ->groupBy('divisi');

        $this->applyMonthFilter($query, $request->query('filterMonth'));

        $result = $query->pluck('total', 'divisi');

        return response()->json([
            'labels' => $result->keys(),
            'values' => $result->values()
        ]);
    }

    /**
     * Menghitung jumlah tiket berdasarkan kategori PIC dari kolom 'keperluan'.
     */
    public function getJumlahPIC(Request $request)
    {
        $query = Tickets::selectRaw("
                CASE
                    WHEN LOWER(keperluan) LIKE '%programming%' THEN 'Programming'
                    WHEN LOWER(keperluan) LIKE '%digital%' THEN 'Digital'
                    WHEN LOWER(keperluan) LIKE '%technical support%' THEN 'Technical Support'
                    ELSE 'Lainnya'
                END as pic_category,
                COUNT(*) as total
            ")
            ->groupBy('pic_category');

        $this->applyMonthFilter($query, $request->query('filterMonth'));

        $result = $query->get()
            ->where('pic_category', '!=', 'Lainnya')
            ->pluck('total', 'pic_category');

        $picCountByCategory = [
            'Programming' => $result->get('Programming', 0),
            'Digital' => $result->get('Digital', 0),
            'Technical Support' => $result->get('Technical Support', 0),
        ];

        return response()->json([
            'labels' => array_keys($picCountByCategory),
            'values' => array_values($picCountByCategory)
        ]);
    }

    /**
     * Menghitung Rata-rata Durasi Pengerjaan per Keperluan (dalam detik).
     */
    public function getRerataDurasi(Request $request)
    {
        // PERUBAHAN 2: Menggunakan CONCAT untuk menggabungkan tanggal dan jam selesai
        $query = Tickets::select(
            'keperluan',
            DB::raw('AVG(TIMESTAMPDIFF(SECOND, created_at, CONCAT(tanggal_selesai, " ", jam_selesai))) as avg_duration')
        )
            // Pastikan 'tanggal_selesai' tidak null
            ->whereNotNull('tanggal_selesai')
            ->whereNotNull('jam_selesai')
            ->groupBy('keperluan');

        $this->applyMonthFilter($query, $request->query('filterMonth'));

        $result = $query->pluck('avg_duration', 'keperluan');

        return response()->json([
            'labels' => $result->keys(),
            'values' => $result->values()->map(fn($val) => round($val))
        ]);
    }

    /**
     * 4. Jumlah Permintaan Per Bulan (total semua tiket per bulan).
     */
    public function getJumlahPermintaanPerBulan()
    {
        $result = Tickets::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as bulan_tahun, COUNT(*) as total")
            ->groupBy('bulan_tahun')
            ->orderBy('bulan_tahun', 'asc')
            ->pluck('total', 'bulan_tahun');

        return response()->json([
            'labels' => $result->keys(),
            'values' => $result->values(),
        ]);
    }

    /**
     * 5. Rata-rata Ketepatan (Kecepatan) Respon per Keperluan (dalam detik).
     */
    public function getRerataKetepatanResponse(Request $request)
    {
        // Ambil parameter filter
        $tahun = (int) $request->query('tahun', now()->year);
        $bulan = $request->query('filterMonthKetepatan', 'all');

        if ($bulan !== 'all' && is_numeric($bulan) && (int) $bulan >= 1 && (int) $bulan <= 12) {
            $start = Carbon::create($tahun, (int) $bulan, 1)->startOfMonth();
            $range = [$start->toDateTimeString(), $start->copy()->endOfMonth()->toDateTimeString()];
        } elseif ($bulan !== 'all' && preg_match('/^(\d{4})-(\d{2})$/', (string) $bulan, $matches)) {
            $start = Carbon::create((int) $matches[1], (int) $matches[2], 1)->startOfMonth();
            $range = [$start->toDateTimeString(), $start->copy()->endOfMonth()->toDateTimeString()];
        } else {
            $range = [
                sprintf('%04d-01-01 00:00:00', $tahun),
                sprintf('%04d-12-31 23:59:59', $tahun),
            ];
        }

        // Query: hitung rata-rata response time dalam detik, group by keperluan
        $query = Tickets::select(
            'keperluan',
            DB::raw('AVG(TIMESTAMPDIFF(SECOND, timestamp, CAST(CONCAT(tanggal_response, " ", jam_response) AS DATETIME))) as avg_response_seconds')
        )
            ->whereNotNull('tanggal_response')
            ->whereNotNull('jam_response')
            ->whereNotNull('timestamp')
            ->whereBetween('timestamp', $range)
            ->groupBy('keperluan');

        $result = $query->pluck('avg_response_seconds', 'keperluan');

        // Format: konversi detik ke HH:MM:SS, filter null
        $formattedValues = $result->map(function ($val) {
            if ($val === null) return null;

            $totalSeconds = round($val);

            // Konversi detik ke HH:MM:SS
            $hours = floor($totalSeconds / 3600);
            $minutes = floor(($totalSeconds % 3600) / 60);
            $seconds = $totalSeconds % 60;

            return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
        })->filter();

        return response()->json([
            'labels' => $formattedValues->keys()->values(),
            'values' => $formattedValues->values(),
            'tahun' => (int) $tahun,
            'bulan' => $bulan
        ]);
    }

    /**
     * Menghitung kategori permintaan yang paling sering diajukan.
     */
    public function getPermintaanSeringDiajukan(Request $request)
    {
        $result = Tickets::select('kategori', DB::raw('COUNT(*) as total'))
            ->whereNotNull('kategori')
            ->groupBy('kategori')
            ->orderByDesc('total')
            ->pluck('total', 'kategori');

        return response()->json([
            'labels' => $result->keys(),
            'values' => $result->values()
        ]);
    }
}
