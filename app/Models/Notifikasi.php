<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

class Notifikasi extends Model
{
    protected $table = 'notifikasis';

    protected $fillable = [
        'no_hp',
        'pool_id',
        'jenis',
        'judul',
        'isi',
        'referensi',
        'dedupe_key',
    ];

    /**
     * Simpan notifikasi secara idempoten tanpa mengganggu aksi utama.
     *
     * @param  array{
     *     no_hp: ?string,
     *     pool_id: ?string,
     *     jenis: string,
     *     judul: string,
     *     isi: string,
     *     referensi: ?string,
     *     dedupe_key: string
     * }  $data
     */
    public static function buat(array $data): ?self
    {
        try {
            if ($data['no_hp'] !== null) {
                $data['no_hp'] = self::normalisasiNomorHp($data['no_hp']);
            }

            return self::firstOrCreate(
                ['dedupe_key' => $data['dedupe_key']],
                $data,
            );
        } catch (Throwable $exception) {
            try {
                Log::error('Gagal menyimpan notifikasi aplikasi.', [
                    'dedupe_key' => $data['dedupe_key'] ?? null,
                    'message' => $exception->getMessage(),
                ]);
            } catch (Throwable) {
            }

            return null;
        }
    }

    public static function normalisasiNomorHp(string $noHp): string
    {
        $digits = preg_replace('/\D+/', '', $noHp) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }
}
