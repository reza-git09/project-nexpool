<?php

namespace App\Http\Controllers;

use App\Models\KolamRenang;
use App\Models\Notifikasi;
use App\Models\Reservasi;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReviewController extends Controller
{
    /**
     * Menampilkan review hanya milik pool admin yang sedang login.
     */
    public function index()
    {
        $review = Review::where('pool_id', session('admin_pool_id'))
            ->orderBy('created_at', 'desc')
            ->get();

        return view('review.index', compact('review'));
    }

    /**
     * Menampilkan detail review.
     */
    public function show(Review $review)
    {
        // Pastikan review hanya bisa dilihat oleh
        // admin dari pool yang sesuai.
        if ($review->pool_id !== session('admin_pool_id')) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        return view('review.show', compact('review'));
    }

    /**
     * Menampilkan form untuk membalas review.
     */
    public function edit(Review $review)
    {
        // Pastikan review milik pool admin yang login.
        if ($review->pool_id !== session('admin_pool_id')) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        return view('review.edit', compact('review'));
    }

    /**
     * Menyimpan balasan admin terhadap review.
     */
    public function update(Request $request, Review $review)
    {
        // Pastikan review milik pool admin yang login.
        if ($review->pool_id !== session('admin_pool_id')) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $request->validate([
            'balasan_admin' => 'required|string',
        ]);

        $review->update([
            'balasan_admin' => $request->balasan_admin,
            'status' => 'Dibalas',
        ]);

        try {
            $reservasi = Reservasi::query()
                ->where('midtrans_order_id', $review->reservation_order_id)
                ->first();

            if ($reservasi !== null && filled($reservasi->no_hp)) {
                $namaKolam = KolamRenang::query()
                    ->where('pool_id', $review->pool_id)
                    ->value('nama_kolam') ?? 'kolam renang';

                Notifikasi::buat([
                    'no_hp' => $reservasi->no_hp,
                    'pool_id' => $review->pool_id,
                    'jenis' => 'ulasan_dibalas',
                    'judul' => 'Ulasanmu Dibalas',
                    'isi' => "Admin {$namaKolam} membalas ulasan Anda.",
                    'referensi' => (string) $review->getKey(),
                    'dedupe_key' => 'ulasan_dibalas:'.$review->getKey().':'.md5($review->balasan_admin),
                ]);
            }
        } catch (Throwable $exception) {
            Log::error('Gagal menyiapkan notifikasi balasan ulasan.', [
                'review_id' => $review->getKey(),
                'message' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('review.index')
            ->with('success', 'Balasan review berhasil disimpan.');
    }
}
