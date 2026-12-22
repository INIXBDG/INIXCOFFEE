<?php

namespace App\Http\Controllers\office;

use App\Exports\ModulPesertaExport;
use App\Exports\ExportRekapModul;
use App\Http\Controllers\Controller;
use App\Models\karyawan;
use App\Models\Materi;
use App\Models\Modul;
use App\Models\NomorModul;
use App\Models\Perusahaan;
use App\Models\PesertaModul;
use App\Models\User;
use App\Notifications\PersetujuanPreorder;
use App\Notifications\PreorderNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Maatwebsite\Excel\Facades\Excel;

class ModulController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:View PO Modul', ['only' => ['indexNomor', 'indexModul', 'rekapJson', 'rekapIndex', 'exportRekap']]);
        $this->middleware('permission:Store PO Modul', ['only' => ['storeModul', 'storeNomor', 'storePeserta']]);
        $this->middleware('permission:Update PO Modul', ['only' => ['updateModul', 'updateNomor', 'updatePeserta']]);
        $this->middleware('permission:Delete PO Modul', ['only' => ['deleteModul', 'deleteNomor', 'deletePeserta']]);
    }

    public function indexNomor()
    {
        $nomor = NomorModul::all();
        $monthNumber   = now()->format('m');
        $yearTwoDigit  = now()->format('y');
        $yearFull      = now()->year;

        $last = NomorModul::whereYear('created_at', $yearFull)
            ->orderBy('id', 'desc')
            ->first();

        if ($last) {
            $parts = explode('.', $last->no_modul);
            if (count($parts) > 0 && is_numeric($parts[0])) {
                $lastCode = intval($parts[0]);
                $newCode = str_pad($lastCode + 1, 3, '0', STR_PAD_LEFT);
            } else {
                $newCode = "000";
            }
        } else {
            $newCode = "000";
        }

        $noModul = "$newCode.M.BDG.$monthNumber.$yearTwoDigit";

        return view('office.nomorModul.index', compact('noModul', 'nomor'));
    }


    public function indexModul($id)
    {
        $nomor = NomorModul::findOrFail($id);
        $modul = Modul::with('materi')->where('no_modul', $id)->get();
        // dd($id, $nomor->toArray(), $modul->count(), $modul->toArray() ?? null);
        $materi = Materi::cachedAll();
        $perusahaan = Perusahaan::all();
        $peserta = PesertaModul::with('perusahaan')->where('no_modul', $id)->get();

        // $modul = $modul->map(function ($item) {
        //     // Gunakan closure untuk membungkus kondisi where dan orWhere
        //     $materi_asli = Materi::where(function ($query) use ($item) {
        //         $query->where('nama_materi', $item->nama_materi)
        //             ->orWhere('kode_materi', $item->kode_materi);
        //     })->first();

        //     $item->materi_id = $materi_asli ? $materi_asli->id : null;
        //     return $item;
        // });

        return view('office.modul.index', compact('nomor', 'modul', 'materi', 'perusahaan', 'peserta'));
    }

    public function storeModul(Request $request)
    {
        $request->validate([
            'no_modul'       => 'required',
            'materi_id'      => 'required',
            'awal_training'  => 'required|date',
            'akhir_training' => 'required|date|after_or_equal:awal_training',
            'jumlah'         => 'required|integer|min:1',
            'harga_satuan'   => 'required|numeric|min:0',
            'note'           => 'nullable',
        ]);

        $total   = $request->jumlah * $request->harga_satuan;
        $nomor   = NomorModul::findOrFail($request->no_modul);

        if ($nomor->type == 'Authorize') {
            $modulCount = Modul::where('no_modul', $request->no_modul)->count();

            if ($modulCount >= 1) {
                return back()->with('error', 'Modul untuk Authorize hanya boleh 1. Data sudah tersedia.');
            }
        }

        // 1. Ambil data materi berdasarkan ID yang dikirim dari form
        $materi = Materi::findOrFail($request->materi_id);

        // 2. Masukkan kode_materi dan nama_materi ke dalam create
        Modul::create([
            'no_modul'       => $request->no_modul,
            'id_materi'      => $request->materi_id,
            'kode_materi'    => $materi->kode_materi ?? '-', // Gunakan fallback '-' jika null di master materi
            'nama_materi'    => $materi->nama_materi ?? '-',
            'awal_training'  => $request->awal_training,
            'akhir_training' => $request->akhir_training,
            'jumlah'         => $request->jumlah,
            'harga_satuan'   => $request->harga_satuan,
            'total'          => $total,
            'note'           => $request->note,
        ]);

        return redirect()
            ->route('office.modul.detail', ['id' => $request->no_modul])
            ->with('success', 'Modul berhasil ditambahkan');
    }


    public function updateModul(Request $request, $id)
    {
        $request->validate([
            'materi_id'         => 'required',
            'awal_training'     => 'required|date',
            'akhir_training'    => 'required|date|after_or_equal:awal_training',
            'jumlah'            => 'required|integer|min:1',
            'harga_satuan'      => 'required|numeric|min:0',
            'note'              => 'nullable',
        ]);

        $modul = Modul::findOrFail($id);

        $total = $request->jumlah * $request->harga_satuan;

        $modul->update([
            'id_materi'        => $request->materi_id,
            'awal_training'    => $request->awal_training,
            'akhir_training'   => $request->akhir_training,
            'jumlah'           => $request->jumlah,
            'harga_satuan'     => $request->harga_satuan,
            'total'            => $total,
            'note'             => $request->note,
        ]);

        return redirect()->route('office.modul.detail', ['id' => $request->nomodul])->with('success', 'Modul berhasil diupdate');
    }

    public function deleteModul($id)
    {
        Modul::where('id', $id)->delete();
        PesertaModul::where('modul', $id)->delete();
        return back()->with('success', 'Modul dan data" terkait berhasil dihapus');
    }

    public function storeNomor(Request $request)
    {
        $request->validate([
            'no_modul' => 'required',
            'type'     => 'in:Regular,Authorize',
        ]);

        if (NomorModul::where('no_modul', $request->no_modul)->exists()) {
            return back()->with('error', 'Nomor modul sudah ada, silahkan gunakan nomor yang lain');
        }
        $nomor = NomorModul::create([
            'no_modul' => $request->no_modul,
            'type'     => $request->type,
        ]);

        $penerima = User::where('jabatan', 'Finance & Accounting') // Cek apakah seharusnya 'Accounting'?
            ->where('status_akun', '1')
            ->get();

        if ($penerima->isEmpty()) {
            Log::warning('Tidak ada penerima yang ditemukan untuk jabatan Finance & Accounting');
        }

        $senderName = auth()->user()->username ?? 'System';

        $data = [
            'no_modul'    => $request->no_modul,
            'type'        => $request->type,
            'pembuat'     => $senderName,
        ];

        $path = "/office/modul/detail/$nomor->id";

        Notification::send($penerima, new PreorderNotification($data, $path));

        return redirect()
            ->route('office.modul.index')
            ->with('success', 'Nomor Modul berhasil ditambahkan');
    }

    public function updateNomor(Request $request, $id)
    {
        $request->validate([
            'no_modul'  => 'required',
            'uploaded'  => 'nullable',
            'type'      => 'in:Regular,Authorize',
        ]);

        $nomor = NomorModul::findOrFail($id);

        $nomor->update([
            'no_modul' => $request->no_modul,
            'type' => $request->type,
            'uploaded' => $request->uploaded,
        ]);

        if ($request->type === 'Regular') {
            $peserta = PesertaModul::where('no_modul', $id)->get();
            if ($peserta->count() > 0) {
                PesertaModul::where('no_modul', $id)->delete();
            }
        }

        return redirect()->route('office.modul.index')->with('success', 'Nomor Modul berhasil diupdate');
    }


    public function deleteNomor($id)
    {
        $nomor = NomorModul::findOrFail($id);

        Modul::where('no_modul', $nomor->no_modul)->delete();
        PesertaModul::where('no_modul', $id)->delete();

        $nomor->delete();

        return redirect()
            ->route('office.modul.index')
            ->with('success', 'Nomor Modul beserta semua modul terkait berhasil dihapus');
    }

    public function updateStatus($id){
        $nomor = NomorModul::findOrFail($id);
        $nomor->status = 'Disetujui';
        $nomor->save();

        $penerima = User::where('jabatan', 'Admin Holding')->where('status_akun', '1')->get();
        $data = [
            'no_modul' => $nomor->no_modul,
            'type' => $nomor->type,
        ];

        $path = "/office/modul/detail/$nomor->id";

        Notification::send($penerima, new PersetujuanPreorder($data, $path));

        return back();
    }

    public function storePeserta(Request $request)
    {
        $request->validate([
            'no_modul'       => 'required',
            'modul'          => 'required',
            'nama_peserta'   => 'required|string|max:255',
            'email_peserta'  => 'nullable|email|max:255',
            'perusahaan_id'  => 'nullable',
            'awal_training'  => 'required|date',
            'akhir_training' => 'required|date|after_or_equal:awal_training',
        ]);

        // $materi = Materi::where('id', $request->modul)->first();
        $modul = NomorModul::where('id', $request->no_modul)->first();
        $jumlah = Modul::where('no_modul', $modul->id)->first();
        if (PesertaModul::where('no_modul', $modul->id)->count() >= $jumlah->jumlah) {
            return back()->with('error', 'Peserta sudah mencapat batas, silahkan periksa kembali.');
        }

        // if (!$materi) {
        //     return back()->with('error', 'Materi tidak ditemukan. Silakan pilih modul yang valid.');
        // }

        PesertaModul::create([
            'no_modul'       => $request->no_modul,
            'modul'          => $request->modul,
            'nama_peserta'   => $request->nama_peserta,
            'email'          => $request->email_peserta,
            'perusahaan_id'  => $request->perusahaan_id,
            'awal_training'  => $request->awal_training,
            'akhir_training' => $request->akhir_training,
        ]);

        return redirect()->route('office.modul.detail', $request->no_modul)->with('success', 'Peserta berhasil ditambahkan');
    }

    public function updatePeserta(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'nama_peserta'   => 'required|string|max:255',
                'email_peserta'  => 'nullable|email|max:255',
                'perusahaan_id'  => 'nullable',
                'awal_training'  => 'required|date',
                'akhir_training' => 'required|date|after_or_equal:awal_training',
            ]);
            Log::info('UpdatePeserta: validasi berhasil', $validated);
        } catch (\Exception $e) {
            Log::error('UpdatePeserta: validasi gagal', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }

        $peserta = PesertaModul::find($id);
        if (!$peserta) {
            Log::error('UpdatePeserta: peserta tidak ditemukan', [
                'peserta_id' => $request->peserta_id
            ]);
            return back()->with('error', 'Peserta tidak ditemukan');
        }

        Log::info('UpdatePeserta: peserta ditemukan', [
            'peserta' => $peserta
        ]);

        $updateData = [
            'nama_peserta'   => $request->nama_peserta,
            'email'          => $request->email_peserta,
            'perusahaan_id'  => $request->perusahaan_id,
            'awal_training'  => $request->awal_training,
            'akhir_training' => $request->akhir_training,
        ];

        Log::info('UpdatePeserta: data yang akan diupdate', $updateData);

        $peserta->update($updateData);

        Log::info('UpdatePeserta: update berhasil', [
            'peserta_id' => $peserta->id
        ]);

        return back()->with('success', 'Data peserta berhasil diperbarui');
    }

    public function uploaded(Request $request, $id){
        $nomor = NomorModul::findOrFail($id);
        $nomor->status = 'Uploaded';
        $nomor->uploaded = $request->uploaded;
        $nomor->delay = $request->delay;
        $nomor->keterangan = $request->keterangan;
        $nomor->save();

        return back()->with('success', 'Status uploaded berhasil diupdate');
    }

    public function updateSubscode(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:0,1',
            'tanggal_subscode_masuk' => 'nullable|date',
            'tanggal_tenggat' => 'nullable|date',
            'catatan' => 'nullable|string',
        ]);

        $modul = NomorModul::findOrFail($id);
        $modul->status_subscode = $request->status;
        $modul->tanggal_subscode_masuk = $request->tanggal_subscode_masuk;
        $modul->tanggal_tenggat = $request->tanggal_tenggat;
        $modul->catatan = $request->catatan;
        $modul->save();

        return redirect()->back()->with('success', 'Data subscode berhasil diupdate.');
    }

    public function deletePeserta(Request $request, $id)
    {
        PesertaModul::findOrFail($id)->delete();
        return back()->with('success', 'Data peserta berhasil dihapus');
    }

    public function pdfModul(Request $request, $id)
    {
        NomorModul::where('id', $id)->update([
            'note_modul' => $request->note,
        ]);

        $no = NomorModul::findOrFail($id);
        $modul = Modul::with('nomorModul')->where('no_modul', $id)->get();

        $ttd = karyawan::where('status_aktif', '1')->where('jabatan', 'Admin Holding')->first();

        $grandTotal = $modul->sum('total');
        Log::info('Data yg terikirim', [$modul, $no]);

        $pdf = Pdf::loadView('office.modul.pdf', compact('modul', 'grandTotal', 'no', 'ttd'));

        $pdf->setPaper('a4', 'landscape');

        return $pdf->download('PO_Materi' . $id . '.pdf');
    }

    public function pdfPeserta(Request $request, $id)
    {
        NomorModul::where('id', $id)->update([
            'note_peserta' => $request->note,
        ]);

        $no = NomorModul::findOrFail($id);

        $peserta = PesertaModul::with(['perusahaan', 'dataModul'])->where('no_modul', $id)->get();

        $ttd = karyawan::where('status_aktif', '1')->where('jabatan', 'Admin Holding')->first();

        $pdf = Pdf::loadView('office.modul.pdfPeserta', compact('no', 'peserta', 'ttd'));

        $pdf->setPaper('a4', 'portrait');

        return $pdf->download('Peserta_' . $id . '.pdf');
    }

    public function excelPeserta(Request $request, $id)
    {
        // 1. Update Note (Sama seperti PDF)
        // Jika request datang dari modal yang sama, logic ini tetap jalan
        if ($request->has('note')) {
            NomorModul::where('id', $id)->update([
                'note_peserta' => $request->note,
            ]);
        }

        // 2. Ambil Data (Sama seperti PDF)
        $no = NomorModul::findOrFail($id);
        $peserta = PesertaModul::with(['perusahaan', 'dataModul'])->where('no_modul', $id)->get();
        $ttd = karyawan::where('status_aktif', '1')->where('jabatan', 'Admin Holding')->first();

        // 3. Return Download Excel
        // Parameter constructor dikirim ke Class Export
        return Excel::download(new ModulPesertaExport($no, $peserta, $ttd), 'Peserta_' . $id . '.xlsx');
    }

    public function rekapJson(Request $request)
    {
        return response()->json($this->rekapData($request));
    }

    public function exportRekap(Request $request)
    {
        $request->validate([
            'tahun' => 'nullable|integer|min:1|max:9999',
            'bulan' => 'nullable|integer|between:1,12',
            'triwulan' => 'nullable|integer|between:1,4',
        ]);

        return Excel::download(
            new ExportRekapModul($this->rekapData($request), $request->only(['tahun', 'bulan', 'triwulan'])),
            'Rekap_Modul_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    private function rekapData(Request $request): array
    {
        $totalNomor     = NomorModul::count();
        $totalModul     = Modul::count();
        $totalRegular   = NomorModul::where('type', 'Regular')->count();
        $totalAuthorize = NomorModul::where('type', 'Authorize')->count();

        $query = Modul::query()->with(['materi', 'nomorModul']);
        $col = 'awal_training'; // sesuaikan kalau field tanggal acuannya beda

        // Filter tahun (select selalu punya value, default tahun berjalan)
        if ($tahun = $request->input('tahun')) {
            $query->whereYear($col, $tahun);
        }

        // Filter bulan (1-12), hanya aktif kalau tipe periode = bulan
        if ($bulan = $request->input('bulan')) {
            $query->whereMonth($col, $bulan);
        }

        // Filter triwulan (1-4), hanya aktif kalau tipe periode = triwulan
        if ($triwulan = $request->input('triwulan')) {
            $endMonth = $triwulan * 3;
            $startMonth = $endMonth - 2;
            $query->whereMonth($col, '>=', $startMonth)
                ->whereMonth($col, '<=', $endMonth);
        }

        $moduls = $query->get();

        // Fallback resolve materi untuk row yang id_materi-nya kosong (batch, bukan per-row)
        $needsFallback = $moduls->whereNull('id_materi')
            ->filter(fn ($m) => $m->nama_materi || $m->kode_materi);

        if ($needsFallback->isNotEmpty()) {
            $names = $needsFallback->pluck('nama_materi')->filter()->unique()->values();
            $codes = $needsFallback->pluck('kode_materi')->filter()->unique()->values();

            $candidates = Materi::where(function ($q) use ($names, $codes) {
                if ($names->isNotEmpty()) $q->whereIn('nama_materi', $names);
                if ($codes->isNotEmpty()) $q->orWhereIn('kode_materi', $codes);
            })->get();

            foreach ($needsFallback as $modul) {
                $match = $candidates->first(fn ($mat) =>
                    ($modul->nama_materi && $mat->nama_materi === $modul->nama_materi) ||
                    ($modul->kode_materi && $mat->kode_materi === $modul->kode_materi)
                );
                if ($match) {
                    $modul->setRelation('materi', $match);
                    $modul->id_materi = $match->id; // hanya key grouping, tidak disimpan ke DB
                }
            }
        }

        $dataRegular = $moduls
            ->filter(fn ($m) => optional($m->nomorModul)->type === 'Regular')
            ->groupBy(fn ($m) => $m->id_materi ?? $m->kode_materi ?? $m->nama_materi ?? 'unknown');

        $dataAuthorize = $moduls
            ->filter(fn ($m) => optional($m->nomorModul)->type === 'Authorize')
            ->groupBy(fn ($m) => $m->id_materi ?? $m->kode_materi ?? $m->nama_materi ?? 'unknown');

        return [
            'total_nomor'     => $totalNomor,
            'total_modul'     => $totalModul,
            'total_regular'   => $totalRegular,
            'total_authorize' => $totalAuthorize,
            'data_regular'    => $dataRegular,
            'data_authorize'  => $dataAuthorize,
        ];
    }

    public function rekapIndex(){
        return view('office.nomorModul.rekap');
    }
}
