<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Models\Pengunjung;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class NotifikasiApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'no_hp' => ['sometimes', 'string', 'max:20'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ], [
            'no_hp.string' => 'Nomor HP harus berupa teks.',
            'no_hp.max' => 'Nomor HP maksimal 20 karakter.',
            'limit.integer' => 'Jumlah notifikasi harus berupa angka.',
            'limit.min' => 'Jumlah notifikasi minimal 1.',
            'limit.max' => 'Jumlah notifikasi maksimal 100.',
        ]);

        $phone = null;
        $requestedPhone = $validated['no_hp'] ?? null;
        $user = $request->user('sanctum');

        if ($requestedPhone !== null && $user !== null) {
            if (! $user instanceof Pengunjung) {
                throw new HttpException(403, 'Akses notifikasi pribadi ditolak.');
            }

            $phone = Notifikasi::normalisasiNomorHp($requestedPhone);
            $accountPhone = Notifikasi::normalisasiNomorHp((string) $user->no_hp);

            if ($phone !== $accountPhone || ! $user->currentAccessToken()?->can('notifications:read')) {
                throw new HttpException(403, 'Akses notifikasi pribadi ditolak.');
            }
        }

        $notifikasis = Notifikasi::query()
            ->where(function (Builder $query) use ($phone): void {
                $query->whereNull('no_hp');

                if ($phone !== null) {
                    $query->orWhere('no_hp', $phone);
                }
            })
            ->latest()
            ->limit($validated['limit'] ?? 50)
            ->get()
            ->map(static fn (Notifikasi $notifikasi): array => [
                'id' => $notifikasi->id,
                'jenis' => $notifikasi->jenis,
                'judul' => $notifikasi->judul,
                'isi' => $notifikasi->isi,
                'referensi' => $notifikasi->referensi,
                'pool_id' => $notifikasi->pool_id,
                'created_at' => $notifikasi->created_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $notifikasis,
        ]);
    }
}
