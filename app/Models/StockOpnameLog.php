<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockOpnameLog extends Model
{
    protected $fillable = [
        'barang_id',
        'tanggal',
        'jenis_transaksi',
        'stock_sebelumnya',
        'stock_hari_ini',
        'selisih',
        'notes',
        'bukti',
        'updated_by',
    ];

    protected $appends = ['bukti_url'];

    public function barang()
    {
        return $this->belongsTo(StockOpname::class);
    }

    public function karyawan()
    {
        return $this->belongsTo(karyawan::class, 'updated_by', 'kode_karyawan');
    }

    public function getBuktiUrlAttribute()
    {
        return $this->bukti ? asset('storage/' . $this->bukti) : null;
    }
}
