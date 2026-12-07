<?php

namespace App\Http\Controllers;

use App\Models\StockOpname;
use App\Models\karyawan;
use App\Models\StockOpnameLog;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\StockOpnameExport;
use App\Exports\StockOpnameLogExport;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Support\BuktiImage;

class StockOpnameController extends Controller
{
    private const BUKTI_RULE = 'image|mimes:jpg,jpeg,png,webp|max:4096';

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:View StockOpname', ['only' => ['index', 'getData', 'getNotaKeluar', 'notaPdf']]);
        $this->middleware('permission:Store StockOpname', ['only' => ['store']]);
        $this->middleware('permission:Update StockOpname', ['only' => ['update']]);
        $this->middleware('permission:Delete StockOpname', ['only' => ['delete']]);
        $this->middleware('permission:CleanLog StockOpname', ['only' => ['cleanLog']]);
        $this->middleware('permission:SyncBaseline StockOpname', ['only' => ['syncBaseline']]);
        $this->middleware('permission:StoreKeluar StockOpname', ['only' => ['storeKeluar']]);
        $this->middleware('permission:InlineUpdate StockOpname', ['only' => ['inlineUpdate']]);
    }

    public function index()
    {
        $barang = StockOpname::latest()->get();
        $karyawan = karyawan::whereIn('jabatan', ['HRD', 'Office Boy'])
            ->whereNotNull('NIP')
            ->where('status_aktif', '1')
            ->get();

        return view('office.stockopname.index', compact('barang', 'karyawan'));
    }

    public function getLog()
    {
        $dataLog = StockOpnameLog::with(['barang', 'karyawan'])
            ->latest()
            ->get();
        return response()->json($dataLog);
    }

    private function catatLog(StockOpname $barang, string $jenis, int $sebelum, int $sesudah, ?string $notes, string $bukti, ?string $noNota = null): void
    {
        $karyawan = karyawan::where('id', Auth::id())->first();

        StockOpnameLog::create([
            'barang_id' => $barang->id,
            'tanggal' => now()->toDateString(),
            'jenis_transaksi' => $jenis,
            'stock_sebelumnya' => $sebelum,
            'stock_hari_ini' => $sesudah,
            'selisih' => $sesudah - $sebelum,
            'notes' => $notes,
            'bukti' => $bukti,
            'no_nota' => $noNota,
            'updated_by' => $karyawan?->kode_karyawan,
        ]);
    }
    public function getData()
    {
        $barang = StockOpname::with('latestBukti')
            ->latest()
            ->get()
            ->map(function ($b) {
                $arr = $b->toArray();
                $arr['bukti_url'] = $b->latestBukti?->bukti_url;
                return $arr;
            });

        return response()->json($barang);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_barang' => 'required',
            'stock_awal' => 'required|integer|min:0',
            'kategori' => 'required',
            'satuan' => 'required',
            'bukti' => 'required|' . self::BUKTI_RULE,
        ]);

        DB::transaction(function () use ($request) {
            $path = $request->file('bukti')->store('stock-opname/bukti', 'public');

            $barang = StockOpname::create([
                'kode_barang' => 'BRG-' . time(),
                'nama_barang' => $request->nama_barang,
                'kategori' => $request->kategori,
                'satuan' => $request->satuan,
                'stock_awal' => $request->stock_awal,
                'stock_masuk' => 0,
                'stock_keluar' => 0,
                'stock_sekarang' => $request->stock_awal,
                'pic' => $request->pic,
            ]);

            $this->catatLog($barang, 'awal', 0, (int) $request->stock_awal, 'Stock awal', $path);
        });

        return response()->json(['success' => true, 'message' => 'Barang berhasil ditambahkan']);
    }

    public function inlineUpdate(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:stock_opnames,id',
            'field' => 'required|in:nama_barang,stock_masuk,kategori,satuan,notes',
            'value' => 'required',
            'bukti' => 'required_if:field,stock_masuk|nullable|' . self::BUKTI_RULE,
        ]);

        $barang = StockOpname::findOrFail($request->id);

        if ($request->field === 'stock_masuk') {
            $newValue = (int) $request->value;
            if ($newValue < 0) {
                return response()->json(['error' => 'Stock masuk tidak boleh negatif'], 400);
            }

            $oldValue = (int) $barang->stock_masuk;
            $path = $request->file('bukti')->store('stock-opname/bukti', 'public');

            $barang->stock_masuk = $newValue;
            $this->catatLog($barang, 'masuk', $oldValue, $newValue, $barang->notes, $path);
        } else {
            $barang->{$request->field} = $request->value;
        }

        $barang->stock_sekarang = $barang->stock_awal + $barang->stock_masuk - $barang->stock_keluar;
        $barang->save();

        return response()->json(['success' => true, 'stock_sekarang' => $barang->stock_sekarang]);
    }

    public function storeKeluar(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:stock_opnames,id',
            'items.*.qty_keluar' => 'required|integer|min:1',
            'items.*.notes_keluar' => 'nullable|string|max:255',
            'items.*.bukti' => 'required|' . self::BUKTI_RULE,
        ]);

        $noNota = 'NK-' . now()->format('YmdHis') . '-' . Auth::id();

        try {
            DB::transaction(function () use ($request, $noNota) {
                foreach ($request->items as $i => $item) {
                    $barang = StockOpname::lockForUpdate()->findOrFail($item['barang_id']);
                    $qty = (int) $item['qty_keluar'];
                    $oldKeluar = (int) $barang->stock_keluar;
                    $newKeluar = $oldKeluar + $qty;
                    $sekarang = $barang->stock_awal + $barang->stock_masuk - $newKeluar;

                    if ($sekarang < 0) {
                        throw new \RuntimeException("Stock {$barang->nama_barang} tidak mencukupi");
                    }

                    $path = $request->file("items.$i.bukti")->store('stock-opname/bukti', 'public');

                    $this->catatLog(
                        $barang,
                        'keluar',
                        $oldKeluar,
                        $newKeluar,
                        $item['notes_keluar'] ?? null,
                        $path,
                        $noNota
                    );

                    $barang->update([
                        'stock_keluar' => $newKeluar,
                        'stock_sekarang' => $sekarang,
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $processed = count($request->items);

        return response()->json([
            'success' => true,
            'message' => "Nota {$noNota}: {$processed} barang berhasil dicatat",
            'processed' => $processed,
            'no_nota' => $noNota,
        ]);
    }

    public function syncBaseline(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:stock_opnames,id',
            'stock_awal' => 'required|integer|min:0',
            'bukti' => 'required|' . self::BUKTI_RULE,
        ]);

        $barang = StockOpname::findOrFail($request->id);
        $lama = (int) $barang->stock_awal;
        $path = $request->file('bukti')->store('stock-opname/bukti', 'public');

        $barang->stock_awal = (int) $request->stock_awal;
        $barang->stock_sekarang = $barang->stock_awal + $barang->stock_masuk - $barang->stock_keluar;
        $barang->save();

        $this->catatLog($barang, 'awal', $lama, (int) $request->stock_awal, 'Sync baseline', $path);

        return response()->json(['success' => true]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:stock_opnames,id',
            'nama_barang' => 'required',
            'stock_awal' => 'required|integer|min:0',
            'kategori' => 'required',
            'satuan' => 'required',
        ]);

        $barang = StockOpname::findOrFail($request->id);
        $stockAwalLama = (int) $barang->stock_awal;
        $berubah = (int) $request->stock_awal !== $stockAwalLama;

        // bukti hanya wajib jika stock awal diubah
        if ($berubah) {
            $request->validate(['bukti' => 'required|' . self::BUKTI_RULE]);
        }

        $barang->update([
            'kode_barang' => $request->kode_barang,
            'nama_barang' => $request->nama_barang,
            'stock_awal' => $request->stock_awal,
            'kategori' => $request->kategori,
            'satuan' => $request->satuan,
            'notes' => $request->notes,
            'pic' => $request->pic,
        ]);

        $barang->stock_sekarang = $barang->stock_awal + $barang->stock_masuk - $barang->stock_keluar;
        $barang->save();

        if ($berubah) {
            $path = $request->file('bukti')->store('stock-opname/bukti', 'public');
            $this->catatLog($barang, 'awal', $stockAwalLama, (int) $request->stock_awal, 'Perubahan stock awal', $path);
        }

        return response()->json(['success' => true, 'message' => 'Data berhasil diupdate']);
    }

    public function cleanLog(Request $request)
    {
        $query = StockOpnameLog::query();

        if ($request->tanggal) {
            $query->whereDate('created_at', $request->tanggal);
        }
        if ($request->bulan) {
            $query->whereMonth('created_at', $request->bulan);
        }
        if ($request->tahun) {
            $query->whereYear('created_at', $request->tahun);
        }

        $total = $query->count();
        Storage::disk('public')->delete((clone $query)->whereNotNull('bukti')->pluck('bukti')->all());
        $query->delete();

        return response()->json(['success' => true, 'message' => $total . ' log berhasil dihapus']);
    }

    public function delete($id)
    {
        StockOpname::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Barang berhasil dihapus']);
    }

    public function exportExcel()
    {
        return Excel::download(new StockOpnameExport(), 'stock-opname-' . now()->format('Y-m-d') . '.xlsx');
    }

    public function exportPdf()
    {
        $barang = StockOpname::with(['latestBukti', 'picData'])->latest()->get();
        $pdf = Pdf::loadView('office.stockopname.pdf', compact('barang'))->setPaper('a4', 'landscape');
        return $pdf->download('stock-opname-' . now()->format('Y-m-d') . '.pdf');
    }

    public function exportLogExcel()
    {
        return Excel::download(new StockOpnameLogExport(), 'stock-opname-log-' . now()->format('Y-m-d') . '.xlsx');
    }

    public function exportLogPdf()
    {
        $dataLog = StockOpnameLog::with(['barang', 'karyawan'])
            ->latest()
            ->get();
        $pdf = Pdf::loadView('office.stockopname.pdf-log', compact('dataLog'))->setPaper('a4', 'landscape');
        return $pdf->download('stock-opname-log-' . now()->format('Y-m-d') . '.pdf');
    }

    private function notaKey($l): string
    {
        return $l->no_nota ?? 'NT-' . $l->updated_by . '-' . $l->created_at->format('YmdHi');
    }

    private function logsByNota(string $noNota)
    {
        $q = StockOpnameLog::with(['barang', 'karyawan'])->where('jenis_transaksi', 'keluar');

        if (!str_starts_with($noNota, 'NT-')) {
            return $q->where('no_nota', $noNota)->orderBy('id')->get();
        }

        return $q->whereNull('no_nota')->orderBy('id')->get()
            ->filter(fn($l) => $this->notaKey($l) === $noNota)->values();
    }

    public function getNotaKeluar()
    {
        $logs = StockOpnameLog::with(['barang', 'karyawan'])
            ->where('jenis_transaksi', 'keluar')
            ->orderBy('id')
            ->get();

        $notas = $logs->groupBy(fn($l) => $this->notaKey($l))->map(function ($items, $key) {
            $first = $items->first();
            return [
                'no_nota'    => $key,
                'tanggal'    => $first->created_at->toIso8601String(),
                'pic'        => $first->karyawan?->nama_lengkap,
                'total_item' => $items->count(),
                'total_qty'  => (int) $items->sum('selisih'),
                'items'      => $items->map(fn($l) => [
                    'kode'     => $l->barang?->kode_barang,
                    'nama'     => $l->barang?->nama_barang,
                    'kategori' => $l->barang?->kategori,
                    'satuan'   => $l->barang?->satuan,
                    'qty'      => (int) $l->selisih,
                    'notes'    => $l->notes,
                    'bukti_url'=> $l->bukti_url,
                ])->values(),
            ];
        })->sortByDesc('tanggal')->values();

        return response()->json($notas);
    }

    public function notaPdf($noNota)
    {
        $logs = $this->logsByNota($noNota);
        abort_if($logs->isEmpty(), 404);

        $pdf = Pdf::loadView('office.stockopname.pdf-nota', [
            'noNota' => $noNota,
            'logs'   => $logs,
            'first'  => $logs->first(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('nota-keluar-' . $noNota . '.pdf');
    }
}
