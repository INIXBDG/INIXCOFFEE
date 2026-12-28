<?php

namespace App\Services;

use App\Models\karyawan;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class TicketPicResolver
{
    public const ITSM_DIVISION = 'IT Service Management';

    /**
     * Fallback legacy Telegram ID -> nama PIC kanonis (untuk ID lama yang tidak ada di tabel karyawans
     * atau sebelum migrasi dijalankan).
     */
    private const LEGACY_TELEGRAM_MAP = [
        '6284939842' => 'Juli',
        '2021670238' => 'Ardhan',
        '1564401546' => 'Ferdi',
        '1050252661' => 'Eggi',
        '5004624382' => 'Sergio',
        '6619591483' => 'Valen',
        '8433454495' => 'Stefan',
        '7219122230' => 'Eurisko',
        '5831857683' => 'Vicky',
        '8261377656' => 'Yendra',
        '8019408343' => 'Ravael',
    ];

    /**
     * Override nama panggilan kanonis berdasarkan nama depan/nama lengkap agar konsisten
     * dengan data historis tiket, SLA, dan KPI.
     */
    private const CANONICAL_BY_FULLNAME_LOWER = [
        'julietta siti refqa herliansyah' => 'Juli',
        'muhamad ardhan h'                => 'Ardhan',
        'stepanus berkat sinaga'          => 'Stefan',
        'jonathan valentino aditya'       => 'Valen',
        'mariorie queency melanesia moay' => 'Queency',
    ];

    /**
     * Daftar variasi nama PIC historis yang pernah tercatat di tabel tickets.
     */
    private const HISTORICAL_ALIASES = [
        'stefan'   => ['Stefan', 'Stephan', 'Stepanus', 'Stepanus Berkat Sinaga'],
        'stepanus' => ['Stefan', 'Stephan', 'Stepanus', 'Stepanus Berkat Sinaga'],
        'ardhan'   => ['Ardhan', 'dhan', 'Muhamad Ardhan H'],
        'muhamad'  => ['Ardhan', 'dhan', 'Muhamad Ardhan H'],
        'juli'     => ['Juli', 'Julietta', 'Julietta Siti Refqa Herliansyah'],
        'julietta' => ['Juli', 'Julietta', 'Julietta Siti Refqa Herliansyah'],
        'valen'    => ['Valen', 'Jonathan', 'JONATHAN VALENTINO ADITYA'],
        'jonathan' => ['Valen', 'Jonathan', 'JONATHAN VALENTINO ADITYA'],
        'queency'  => ['Queency', 'Mariorie', 'Mariorie Queency Melanesia Moay'],
        'mariorie' => ['Queency', 'Mariorie', 'Mariorie Queency Melanesia Moay'],
        'sergio'   => ['Sergio', 'Sergio Moses Riyanto'],
        'vicky'    => ['Vicky', 'Vicky Ryandy Saputra Isa'],
        'ferdi'    => ['Ferdi', 'Ferdi Ardiansyah'],
        'eggi'     => ['Eggi', 'Eggi Herlambang'],
        'donna'    => ['Donna', 'Donna Zahrah H'],
        'ravael'   => ['Ravael', 'Ravael Asarya Rompas'],
        'yendra'   => ['Yendra', 'Yendra Kana Kaha'],
        'aimee'    => ['Aimee', 'Aimee Clarissa Adyanugraha Salim'],
        'aryani'   => ['Aryani', 'Aryani Meitasari'],
        'naufal'   => ['Naufal', 'Naufal Hatta'],
        'eurisko'  => ['Eurisko', 'EURISKO WAHYU'],
    ];

    /** @var array<string, string>|null */
    private ?array $aliasToCanonicalMap = null;

    public function canonicalNameForKaryawan(?karyawan $karyawan): ?string
    {
        if (!$karyawan) {
            return null;
        }

        $configured = trim((string) ($karyawan->telegram_pic_name ?? ''));
        if ($configured !== '') {
            return $configured;
        }

        $fullName = trim((string) ($karyawan->nama_lengkap ?? ''));
        if ($fullName === '') {
            return null;
        }

        $fullLower = strtolower($fullName);
        if (isset(self::CANONICAL_BY_FULLNAME_LOWER[$fullLower])) {
            return self::CANONICAL_BY_FULLNAME_LOWER[$fullLower];
        }

        $parts = preg_split('/\s+/', $fullName);
        $first = trim((string) ($parts[0] ?? ''));
        if ($first === '') {
            return $fullName;
        }

        // Rapikan nama ALL CAPS menjadi Title Case (contoh: JONATHAN -> Jonathan)
        if ($first === strtoupper($first) && strlen($first) > 2) {
            $first = ucfirst(strtolower($first));
        }

        return $first;
    }

    public function canonicalNameForUser(?User $user): ?string
    {
        if (!$user) {
            return null;
        }

        $karyawan = $user->relationLoaded('karyawan') ? $user->karyawan : $user->karyawan()->first();
        $fromKaryawan = $this->canonicalNameForKaryawan($karyawan);
        if ($fromKaryawan !== null && $fromKaryawan !== '') {
            return $fromKaryawan;
        }

        $username = trim((string) ($user->username ?? ''));
        return $username !== '' ? $username : null;
    }

    /**
     * Mengembalikan seluruh variasi nama PIC (kanonis + historis + nama lengkap)
     * agar query SLA dan KPI tidak memecah data tiket lama dan baru.
     *
     * @return array<int, string>
     */
    public function picAliasesForKaryawan(karyawan $karyawan): array
    {
        $aliases = [];

        $canonical = $this->canonicalNameForKaryawan($karyawan);
        if ($canonical) {
            $aliases[] = $canonical;
            $key = strtolower($canonical);
            if (isset(self::HISTORICAL_ALIASES[$key])) {
                $aliases = array_merge($aliases, self::HISTORICAL_ALIASES[$key]);
            }
        }

        $fullName = trim((string) ($karyawan->nama_lengkap ?? ''));
        if ($fullName !== '') {
            $aliases[] = $fullName;
            $firstWord = explode(' ', $fullName)[0] ?? '';
            if ($firstWord !== '') {
                $aliases[] = $firstWord;
                $firstKey = strtolower($firstWord);
                if (isset(self::HISTORICAL_ALIASES[$firstKey])) {
                    $aliases = array_merge($aliases, self::HISTORICAL_ALIASES[$firstKey]);
                }
            }
        }

        return array_values(array_unique(array_filter(array_map('trim', $aliases), fn ($v) => $v !== '')));
    }

    /**
     * Kumpulkan seluruh variasi nama PIC untuk daftar karyawan ID (dipakai KPI & SLA).
     *
     * @param  array<int, int|string>  $karyawanIds
     * @return array<int, string>
     */
    public function picAliasesForKaryawanIds(array $karyawanIds): array
    {
        if (empty($karyawanIds)) {
            return [];
        }

        $aliases = [];
        $karyawans = karyawan::whereIn('id', $karyawanIds)->get();
        foreach ($karyawans as $karyawan) {
            $aliases = array_merge($aliases, $this->picAliasesForKaryawan($karyawan));
        }

        return array_values(array_unique($aliases));
    }

    /**
     * Bangun peta lowercase(variasi nama) -> nama PIC kanonis dari tabel karyawans ITSM + alias historis.
     *
     * @return array<string, string>
     */
    private function getAliasToCanonicalMap(): array
    {
        if ($this->aliasToCanonicalMap !== null) {
            return $this->aliasToCanonicalMap;
        }

        $map = [];

        foreach (self::HISTORICAL_ALIASES as $aliases) {
            $canonical = $aliases[0] ?? '';
            if ($canonical === '') {
                continue;
            }
            foreach ($aliases as $alias) {
                $map[strtolower(trim($alias))] = $canonical;
            }
        }

        $itsmKaryawans = karyawan::where('divisi', self::ITSM_DIVISION)->get();
        foreach ($itsmKaryawans as $karyawan) {
            $canonical = $this->canonicalNameForKaryawan($karyawan);
            if (!$canonical) {
                continue;
            }
            foreach ($this->picAliasesForKaryawan($karyawan) as $alias) {
                $map[strtolower(trim($alias))] = $canonical;
            }
        }

        $this->aliasToCanonicalMap = $map;

        return $map;
    }

    /**
     * Normalisasi label PIC mentah dari tabel tickets menjadi 1 nama kanonis
     * agar agregasi KPI, SLA, dan Rekap tidak memecah 1 orang ke beberapa baris.
     */
    public function normalizePicLabel(?string $rawPic, string $emptyFallback = '-'): string
    {
        $trimmed = trim((string) ($rawPic ?? ''));
        if ($trimmed === '') {
            return $emptyFallback;
        }

        $map = $this->getAliasToCanonicalMap();
        return $map[strtolower($trimmed)] ?? $trimmed;
    }

    /**
     * Kembalikan seluruh variasi nama PIC di database yang termasuk ke satu label kanonis
     * (dipakai untuk filter PIC di halaman Rekap Ticketing).
     *
     * @return array<int, string>
     */
    public function aliasesForPicLabel(string $picLabel): array
    {
        $canonical = $this->normalizePicLabel($picLabel, '');
        if ($canonical === '') {
            return [];
        }

        $aliases = [$picLabel, $canonical];
        $canonicalLower = strtolower($canonical);

        foreach ($this->getAliasToCanonicalMap() as $aliasLower => $mappedCanonical) {
            if (strtolower($mappedCanonical) === $canonicalLower) {
                $aliases[] = $aliasLower;
            }
        }

        // Sertakan juga ejaan aslinya dari HISTORICAL_ALIASES & karyawans
        if (isset(self::HISTORICAL_ALIASES[$canonicalLower])) {
            $aliases = array_merge($aliases, self::HISTORICAL_ALIASES[$canonicalLower]);
        }

        $itsmKaryawans = karyawan::where('divisi', self::ITSM_DIVISION)->get();
        foreach ($itsmKaryawans as $karyawan) {
            if (strtolower((string) $this->canonicalNameForKaryawan($karyawan)) === $canonicalLower) {
                $aliases = array_merge($aliases, $this->picAliasesForKaryawan($karyawan));
            }
        }

        return array_values(array_unique(array_filter(array_map('trim', $aliases), fn ($v) => $v !== '')));
    }

    /**
     * Resolve identitas penerima tiket dari pengirim Telegram.
     *
     * @return array{karyawan: ?karyawan, pic_name: string, registered: bool}
     */
    public function resolveFromTelegram(
        int|string|null $telegramId,
        ?string $firstName = null,
        ?string $lastName = null,
        ?string $username = null
    ): array {
        $tgIdStr = $telegramId !== null ? trim((string) $telegramId) : '';

        // 1. Cari langsung berdasarkan kolom karyawans.telegram_id
        if ($tgIdStr !== '' && Schema::hasColumn('karyawans', 'telegram_id')) {
            $karyawan = karyawan::where('telegram_id', $tgIdStr)->first();
            if ($karyawan) {
                return [
                    'karyawan'   => $karyawan,
                    'pic_name'   => $this->canonicalNameForKaryawan($karyawan) ?? trim((string) $karyawan->nama_lengkap),
                    'registered' => true,
                ];
            }
        }

        // 2. Fallback mapping legacy (untuk ID historis yang tidak memiliki baris di karyawans)
        if ($tgIdStr !== '' && isset(self::LEGACY_TELEGRAM_MAP[$tgIdStr])) {
            return [
                'karyawan'   => null,
                'pic_name'   => self::LEGACY_TELEGRAM_MAP[$tgIdStr],
                'registered' => true,
            ];
        }

        // 3. Coba cocokkan username Telegram dengan users.username untuk staf ITSM aktif
        $cleanUsername = ltrim(trim((string) $username), '@');
        if ($cleanUsername !== '') {
            $karyawanByUser = karyawan::where('divisi', self::ITSM_DIVISION)
                ->where('status_aktif', '1')
                ->whereHas('user', fn ($q) => $q->whereRaw('LOWER(username) = ?', [strtolower($cleanUsername)]))
                ->first();

            if ($karyawanByUser) {
                return [
                    'karyawan'   => $karyawanByUser,
                    'pic_name'   => $this->canonicalNameForKaryawan($karyawanByUser) ?? $karyawanByUser->nama_lengkap,
                    'registered' => false,
                ];
            }
        }

        // 4. Coba cocokkan nama lengkap Telegram dengan karyawans.nama_lengkap untuk staf ITSM aktif
        $displayName = trim(trim((string) $firstName) . ' ' . trim((string) $lastName));
        if ($displayName !== '') {
            $karyawanByName = karyawan::where('divisi', self::ITSM_DIVISION)
                ->where('status_aktif', '1')
                ->whereRaw('LOWER(TRIM(nama_lengkap)) = ?', [strtolower($displayName)])
                ->first();

            if ($karyawanByName) {
                return [
                    'karyawan'   => $karyawanByName,
                    'pic_name'   => $this->canonicalNameForKaryawan($karyawanByName) ?? $karyawanByName->nama_lengkap,
                    'registered' => false,
                ];
            }
        }

        // 5. Fallback nama tampilan Telegram agar tidak pernah kosong
        $fallback = $displayName !== '' ? $displayName : (trim((string) $firstName) ?: 'User');

        return [
            'karyawan'   => null,
            'pic_name'   => $fallback,
            'registered' => false,
        ];
    }

    /**
     * Daftarkan Telegram ID secara mandiri melalui perintah `/daftar` pada bot Telegram.
     * Hanya mengizinkan staf aktif divisi IT Service Management dan mencegah takeover akun
     * yang sudah tertaut ke Telegram ID berbeda.
     *
     * @return array{ok: bool, message: string, karyawan: ?karyawan, pic_name: ?string}
     */
    public function registerTelegramId(
        string $identifier,
        int|string $telegramId,
        ?string $kodeVerifikasi = null
    ): array {
        $tgIdStr = trim((string) $telegramId);
        $cleanId = ltrim(trim($identifier), '@');

        if ($tgIdStr === '' || !preg_match('/^\d{5,20}$/', $tgIdStr)) {
            return ['ok' => false, 'message' => 'Telegram ID tidak valid.', 'karyawan' => null, 'pic_name' => null];
        }

        if ($cleanId === '') {
            return ['ok' => false, 'message' => 'Format: /daftar <username_atau_kode_karyawan>', 'karyawan' => null, 'pic_name' => null];
        }

        if (!Schema::hasColumn('karyawans', 'telegram_id')) {
            return ['ok' => false, 'message' => 'Kolom telegram_id belum tersedia. Jalankan migrasi terlebih dahulu.', 'karyawan' => null, 'pic_name' => null];
        }

        // Cek apakah pengirim sudah terdaftar pada karyawan lain
        $existingOwner = karyawan::where('telegram_id', $tgIdStr)->first();

        $lower = strtolower($cleanId);
        $target = karyawan::with('user')
            ->where('divisi', self::ITSM_DIVISION)
            ->where('status_aktif', '1')
            ->where(function ($query) use ($lower) {
                $query->whereRaw('LOWER(TRIM(kode_karyawan)) = ?', [$lower])
                    ->orWhereRaw('LOWER(TRIM(nama_lengkap)) = ?', [$lower])
                    ->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(TRIM(username)) = ?', [$lower]));
            })
            ->first();

        if (!$target) {
            return [
                'ok'       => false,
                'message'  => "Data staf ITSM aktif untuk \"{$cleanId}\" tidak ditemukan. Gunakan username INIXCOFFEE atau kode karyawan Anda.",
                'karyawan' => null,
                'pic_name' => null,
            ];
        }

        if ($kodeVerifikasi !== null) {
            $expectedKode = strtolower(trim((string) ($target->kode_karyawan ?? '')));
            if ($expectedKode === '' || strtolower(trim($kodeVerifikasi)) !== $expectedKode) {
                return [
                    'ok'       => false,
                    'message'  => 'Verifikasi kode karyawan tidak cocok. Untuk pendaftaran dari chat pribadi gunakan: /daftar <username> <kode_karyawan>',
                    'karyawan' => null,
                    'pic_name' => null,
                ];
            }
        }

        if ($existingOwner && $existingOwner->id !== $target->id) {
            $ownerPic = $this->canonicalNameForKaryawan($existingOwner) ?? $existingOwner->nama_lengkap;
            return [
                'ok'       => false,
                'message'  => "Akun Telegram Anda sudah terdaftar atas nama {$ownerPic} ({$existingOwner->nama_lengkap}). Hubungi tim ITSM jika perlu mengubahnya.",
                'karyawan' => $existingOwner,
                'pic_name' => $ownerPic,
            ];
        }

        if (!empty($target->telegram_id) && (string) $target->telegram_id !== $tgIdStr) {
            return [
                'ok'       => false,
                'message'  => "Karyawan {$target->nama_lengkap} sudah tertaut dengan Telegram ID lain. Perubahan harus dilakukan melalui halaman Ticketing INIXCOFFEE.",
                'karyawan' => $target,
                'pic_name' => $this->canonicalNameForKaryawan($target),
            ];
        }

        $picName = $this->canonicalNameForKaryawan($target) ?? $target->nama_lengkap;
        $target->telegram_id = $tgIdStr;
        if (empty($target->telegram_pic_name)) {
            $target->telegram_pic_name = $picName;
        }
        $target->save();

        return [
            'ok'       => true,
            'message'  => "Berhasil terdaftar sebagai {$picName} ({$target->nama_lengkap}). Nama Anda kini otomatis tercatat saat memproses tiket di Telegram.",
            'karyawan' => $target,
            'pic_name' => $picName,
        ];
    }

    /**
     * Daftar staf aktif ITSM beserta status pendaftaran Telegram ID-nya.
     */
    public function itsmReceivers(): Collection
    {
        return karyawan::with('user')
            ->where('divisi', self::ITSM_DIVISION)
            ->where('status_aktif', '1')
            ->orderBy('nama_lengkap')
            ->get()
            ->map(function (karyawan $k) {
                return [
                    'id'                => $k->id,
                    'kode_karyawan'     => $k->kode_karyawan,
                    'nama_lengkap'      => $k->nama_lengkap,
                    'jabatan'           => $k->jabatan,
                    'username'          => $k->user?->username,
                    'telegram_id'       => $k->telegram_id,
                    'telegram_pic_name' => $k->telegram_pic_name,
                    'pic_name'          => $this->canonicalNameForKaryawan($k),
                    'is_registered'     => !empty($k->telegram_id),
                ];
            });
    }
}
