<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
// use Maatwebsite\Excel\Concerns\Exportable;
class Nilaifeedback extends Model
{
    use HasFactory;
    // use Exportable;
    protected $fillable = [
        'id_regist',
        'id_rkm',
        'email',
        'M1',
        'M2',
        'M3',
        'M4',
        'P1',
        'P2',
        'P3',
        'P4',
        'P5',
        'P6',
        'P7',
        'P8',
        'F1',
        'F2',
        'F3',
        'F4',
        'F5',
        'I1',
        'I2',
        'I3',
        'I4',
        'I5',
        'I6',
        'I7',
        'I8',
        'I1b',
        'I2b',
        'I3b',
        'I4b',
        'I5b',
        'I6b',
        'I7b',
        'I8b',
        'I1as',
        'I2as',
        'I3as',
        'I4as',
        'I5as',
        'I6as',
        'I7as',
        'I8as',
        'U1',
        'U2',
        's1',
        's2',
        's3',
        's4',
        's5',
        's6',
        's7',
        'M',
        'TextM',
        'P',
        'TextP',
        'F',
        'TextF',
        'I',
        'TextI',
        'IB',
        'TextIB',
        'IAS',
        'TextIAS',
        'S',
        'TextS',
    ];
    public function rkm()
    {
        return $this->belongsTo(RKM::class, 'id_rkm');
    }

    public function regist()
    {
        return $this->belongsTo(Registrasi::class, 'id_regist', 'id');
    }

    public function komplainPeserta()
    {
        return $this->hasMany(KomplainPeserta::class, 'nilaifeedback_id');
    }

    /**
     * Pertanyaan P8 (Layanan Antar Jemput Peserta) hanya berlaku untuk Event = Kelas dan Metode Kelas = Offline.
     */
    public static function supportsP8(?RKM $rkm): bool
    {
        if (!$rkm) {
            return false;
        }

        return strtolower(trim((string) $rkm->event)) === 'kelas'
            && strtolower(trim((string) $rkm->metode_kelas)) === 'offline';
    }

    /**
     * Hitung rata-rata nilai numerik dengan mengabaikan nilai null atau string kosong.
     */
    public static function averageNumeric(array $values, int $precision = 1): ?float
    {
        $numeric = array_values(array_filter(
            $values,
            fn ($v) => !is_null($v) && $v !== '' && is_numeric($v)
        ));

        if (empty($numeric)) {
            return null;
        }

        return round(array_sum(array_map('floatval', $numeric)) / count($numeric), $precision);
    }
}
