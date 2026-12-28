<?php

namespace App\Http\Controllers;

use App\Models\Aktivitas;
use App\Models\Peluang;
use App\Models\Perusahaan;
use App\Models\RKM;
use App\Models\User;
use App\Models\eksam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PerpindahanDBController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:View CRM Perpindahan DB', ['only' => ['index', 'getDataPerusahaan', 'getDataRKM']]);
        $this->middleware('permission:Transfer CRM Perpindahan Perusahaan', ['only' => ['transferPerusahaan']]);
        $this->middleware('permission:Transfer CRM Perpindahan RKM', ['only' => ['transferRKM']]);
    }

    public function index()
    {
        return view('crm.perpindahandb');
    }

    public function getDataPerusahaan(Request $request)
    {
        $query = Perusahaan::query();
        $total = (clone $query)->count();
        $search = trim((string) $request->input('search.value', ''));

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_perusahaan', 'like', "%{$search}%")
                    ->orWhere('kategori_perusahaan', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%")
                    ->orWhere('sales_key', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%");
            });
        }

        $filtered = $search === '' ? $total : (clone $query)->count();
        $start = max(0, (int) $request->input('start', 0));
        $length = max(1, min(100, (int) $request->input('length', 10)));

        $data = $query->select([
            'id', 'nama_perusahaan', 'kategori_perusahaan', 'lokasi',
            'sales_key', 'status', 'history_sales', 'created_at',
        ])->orderByDesc('created_at')->orderByDesc('id')
            ->offset($start)->limit($length)->get();

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $data,
        ]);
    }

    public function getDataRKM(Request $request)
    {
        $now = now('Asia/Jakarta');
        $tahun = $request->input('tahun', $now->format('Y'));
        $bulan = $request->input('bulan', $now->format('m'));
        $request->validate([
            'tahun' => ['sometimes', 'regex:/^(all|[0-9]{4})$/'],
            'bulan' => ['sometimes', 'regex:/^(all|0[1-9]|1[0-2])$/'],
        ]);

        $query = \App\Models\RKM::query()->where('status', '0');
        // Assumes tanggal_awal is a database DATE or local WIB DATETIME.
        if ($tahun !== 'all' && $bulan !== 'all') {
            $awal = \Carbon\Carbon::create((int) $tahun, (int) $bulan, 1, 0, 0, 0, 'Asia/Jakarta');
            $query->where('tanggal_awal', '>=', $awal->toDateString())
                ->where('tanggal_awal', '<', $awal->copy()->addMonth()->toDateString());
        } elseif ($tahun !== 'all') {
            $awal = \Carbon\Carbon::create((int) $tahun, 1, 1, 0, 0, 0, 'Asia/Jakarta');
            $query->where('tanggal_awal', '>=', $awal->toDateString())
                ->where('tanggal_awal', '<', $awal->copy()->addYear()->toDateString());
        } elseif ($bulan !== 'all') {
            $query->whereMonth('tanggal_awal', (int) $bulan);
        }

        $total = (clone $query)->count();
        $search = trim((string) $request->input('search.value', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('sales_key', 'like', "%{$search}%")
                    ->orWhere('metode_kelas', 'like', "%{$search}%")
                    ->orWhereHas('perusahaan', fn ($p) => $p->where('nama_perusahaan', 'like', "%{$search}%"))
                    ->orWhereHas('materi', fn ($m) => $m->where('nama_materi', 'like', "%{$search}%"))
                    ->orWhereHas('sales', fn ($s) => $s->where('nama_lengkap', 'like', "%{$search}%"));
            });
        }
        $filtered = $search === '' ? $total : (clone $query)->count();
        $data = $query->with([
            'perusahaan:id,nama_perusahaan',
            'materi:id,nama_materi',
            'sales:kode_karyawan,nama_lengkap',
        ])->select([
            'id', 'sales_key', 'materi_key', 'perusahaan_key', 'harga_jual',
            'pax', 'tanggal_awal', 'tanggal_akhir', 'metode_kelas', 'ruang',
            'status', 'history_sales', 'created_at',
        ])->orderByDesc('tanggal_awal')->orderByDesc('id')
            ->offset(max(0, (int) $request->input('start', 0)))
            ->limit(max(1, min(100, (int) $request->input('length', 10))))
            ->get();

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $data,
        ]);
    }

    public function getSalesList()
    {
        $sales = User::with('karyawan:id,kode_karyawan,nama_lengkap')
            ->where('status_akun', '1')
            ->where(function ($q) {
                $q->where('jabatan', 'Sales')
                    ->orWhere('role', 'sales');
            })
            ->get()
            ->map(function ($user) {
                return [
                    'kode_karyawan' => $user->karyawan->kode_karyawan ?? null,
                    'nama_lengkap' => $user->karyawan->nama_lengkap ?? '-'
                ];
            })
            ->filter(fn($s) => $s['kode_karyawan'] !== null) // penting
            ->values();

        return response()->json(['sales' => $sales]);
    }

    public function transferPerusahaan(Request $request)
    {
        $request->validate([
            'perusahaan_id' => 'required|exists:perusahaans,id',
            'sales_baru' => 'required|string',
            'alasan' => 'nullable|string|max:500',
        ]);

        $perusahaan = Perusahaan::findOrFail($request->perusahaan_id);

        $salesLama = $perusahaan->sales_key;
        $salesBaru = $request->sales_baru;

        // ambil history lama
        $history = [];

        if (!empty($perusahaan->history_sales)) {
            $decoded = json_decode($perusahaan->history_sales, true);
            if (is_array($decoded)) {
                $history = $decoded;
            }
        }

        // tambah history baru
        $history[] = [
            'tanggal' => now()->format('Y-m-d H:i:s'),
            'dari' => $salesLama,
            'ke' => $salesBaru,
            'oleh' => Auth::user()->name,
            'alasan' => $request->alasan
        ];

        // update
        $perusahaan->update([
            'sales_key' => $salesBaru,
            'history_sales' => json_encode($history)
        ]);

        DB::beginTransaction();
        try {
            $perusahaan->update([
                'sales_key' => $salesBaru,
                'history_sales' => json_encode($history, JSON_UNESCAPED_UNICODE)
            ]);

            DB::commit();
            return back()->with('success', 'Transfer berhasil.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    public function transferRKM(Request $request)
    {
        $request->validate([
            'rkm_id' => 'required|exists:r_k_m_s,id',
            'sales_baru' => 'required|string',
            'alasan' => 'nullable|string|max:500',
        ]);

        $rkm = RKM::findOrFail($request->rkm_id);
        $peluang = Peluang::where('id_rkm', $rkm->id)->with('aktivitas')->first();
        $exam = eksam::where('id_rkm', $rkm->id)->with('approvalexam')->first();

        $salesLama = $rkm->sales_key;
        $salesBaru = $request->sales_baru;

        // ambil history lama
        $history = [];

        if (!empty($rkm->history_sales)) {
            $decoded = json_decode($rkm->history_sales, true);
            if (is_array($decoded)) {
                $history = $decoded;
            }
        }

        // tambah history baru
        $history[] = [
            'tanggal' => now()->format('Y-m-d H:i:s'),
            'dari' => $salesLama,
            'ke' => $salesBaru,
            'oleh' => Auth::user()->karyawan->nama_lengkap ?? Auth::user()->username,
            'alasan' => $request->alasan
        ];

        // update
        DB::beginTransaction();
        try {
            $rkm->update([
                'sales_key' => $salesBaru,
                'history_sales' => json_encode($history, JSON_UNESCAPED_UNICODE)
            ]);

            if ($peluang) {
                $peluang->update(['id_sales' => $salesBaru]);
            }

            foreach ($peluang->aktivitas as $act) {
                $act->update(['id_sales' => $salesBaru]);
            }

            if ($exam) {
                $exam->approvalexam()->update(['sales' => $salesBaru]);
            }

            DB::commit();
            return back()->with('success', 'Transfer berhasil.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }
    
    public function exportHistory($id)
    {
        $perusahaan = Perusahaan::findOrFail($id);
        $history = json_decode($perusahaan->history_sales ?? '[]', true);

        return response()->json([
            'perusahaan' => $perusahaan->nama_perusahaan,
            'history' => is_array($history) ? $history : []
        ]);
    }
}
