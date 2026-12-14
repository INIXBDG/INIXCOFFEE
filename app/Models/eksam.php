<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class eksam extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $casts = [
        'tanggal_pengajuan' => 'date:Y-m-d',
        'tanggal_mulai' => 'date:Y-m-d',
        'tanggal_selesai' => 'date:Y-m-d',
    ];

    protected $fillable = [
        'invoice',
        'file_invoice',
        'tanggal_pengajuan',
        'tanggal_mulai',
        'tanggal_selesai',
        'id_rkm',
        'materi',
        'perusahaan',
        'mata_uang',
        'harga',
        'biaya_admin',
        'harga_rupiah',
        'kurs',
        'kurs_dollar',
        'pax',
        'total',
        'kode_exam',
        'total_pax',
        'keterangan',
        'status',
        'kode_karyawan',
        'id_pengajuan_barang',
        'deleted_at',
        'deleted_by',
    ];

    public function rkm()
    {
        return $this->belongsTo(RKM::class, 'id_rkm', 'id');
    }

    public function karyawan()
    {
        return $this->belongsTo(karyawan::class, 'kode_karyawan', 'kode_karyawan');
    }
    public function sales()
    {
        return $this->belongsTo(karyawan::class, 'sales_key', 'kode_karyawan');
    }
    public function kodeeksam()
    {
        return $this->belongsTo(listexam::class, 'kode_exam', 'kode_exam');
    }
    public function registexam()
    {
        return $this->hasMany(registexam::class, 'id_exam', 'id');
    }
    public function approvalexam()
    {
        return $this->belongsTo(approvalexam::class, 'id', 'id_exam');
    }
    public function materi()
    {
        return $this->belongsTo(Materi::class, 'materi', 'id');
    }
    public function pengajuanBarang()
    {
        return $this->belongsTo(PengajuanBarang::class, 'id_pengajuan_barang');
    }

    public function perusahaan()
    {
        return $this->belongsTo(Perusahaan::class, 'perusahaan', 'id');
    }

    public function checklistEksam()
    {
        return $this->hasOne(ChecklistEksam::class, 'id_exam');
    }

    public function penilaianExam()
    {
        return $this->hasMany(PenilaianExam::class, 'id_exam', 'id');
    }

}
