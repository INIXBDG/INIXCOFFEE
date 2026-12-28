<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenilaianExam extends Model
{
    use HasFactory;

    protected $table = 'penilaian_exams';

    protected $fillable = [
        'id_rkm',
        'id_exam',
        'id_registexam',
        'nilai_emote',
        'komentar',
    ];

    protected $casts = [
        'id_rkm' => 'integer',
        'id_exam' => 'integer',
        'id_registexam' => 'integer',
        'nilai_emote' => 'integer',
    ];

    public function rkm()
    {
        return $this->belongsTo(RKM::class, 'id_rkm', 'id');
    }

    public function exam()
    {
        return $this->belongsTo(eksam::class, 'id_exam', 'id');
    }

    public function registexam()
    {
        return $this->belongsTo(registexam::class, 'id_registexam', 'id');
    }
}
