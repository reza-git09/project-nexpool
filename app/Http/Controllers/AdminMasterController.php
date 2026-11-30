<?php

namespace App\Http\Controllers;

use App\Models\AdminApplication;
use App\Models\HargaTiket;
use App\Models\KolamRenang;
use App\Models\PenarikanSaldo;
use App\Models\Reservasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminMasterController extends Controller
{
    public function index()
    {
        $kolam = KolamRenang::orderBy('nama_kolam')
            ->get(['pool_id', 'nama_kolam']);

        $totalPengunjung = User::where('role', 'pengunjung')->count();

        $totalAdmin = User::where('role', 'admin_pool')->count();

        $totalKolam = KolamRenang::count();

        $totalTransaksi = Reservasi::count();

        $totalReservasi = Reservasi::count();

        $totalHargaTiket = HargaTiket::count();

        $totalPengajuan = AdminApplication::where(
            'status',
            AdminApplication::STATUS_PENDING
        )->count();

        $pembayaranBerhasil = Reservasi::where(
            'status_pembayaran',
            'paid'
        )->count();

        $pembayaranPending = Reservasi::where(
            'status_pembayaran',
            'pending'
        )->count();

        $pembayaranGagal = Reservasi::whereIn(
            'status_pembayaran',
            ['failed', 'expire', 'expired', 'deny', 'cancel']
        )->count();

        $totalPendapatan = (float) Reservasi::query()
            ->where('status_pembayaran', 'paid')
            ->selectRaw('COALESCE(SUM(total_harga - admin_fee), 0) as pendapatan')
            ->value('pendapatan');

        $totalPenarikan = PenarikanSaldo::where(
            'status',
            PenarikanSaldo::STATUS_TERKONFIRMASI
        )->sum('amount');

        $totalPendapatan = max((float) $totalPendapatan - (float) $totalPenarikan, 0.0);

        return view('admin_master.dashboard', compact(
            'totalPengunjung',
            'totalAdmin',
            'totalKolam',
            'totalTransaksi',
            'totalReservasi',
            'totalHargaTiket',
            'totalPengajuan',
            'pembayaranBerhasil',
            'pembayaranPending',
            'pembayaranGagal',
            'totalPendapatan',
            'kolam'
        ));
    }

    public function grafikPendapatan(Request $request)
    {
        $validated = $request->validate([
            'pool_id' => ['nullable', 'string', 'exists:kolam_renang,pool_id'],
            'periode' => ['required', 'in:7_hari,30_hari,bulan_ini'],
        ]);

        $timezone = 'Asia/Jakarta';
        $appTimezone = config('app.timezone', 'UTC');
        $today = Carbon::now($timezone)->startOfDay();
        $start = match ($validated['periode']) {
            '7_hari' => $today->copy()->subDays(6),
            '30_hari' => $today->copy()->subDays(29),
            'bulan_ini' => $today->copy()->startOfMonth(),
        };
        $endExclusive = $today->copy()->addDay();

        // Batas waktu dalam zona waktu aplikasi (sama dengan zona waktu saat data disimpan).
        $startApp = $start->copy()->setTimezone($appTimezone);
        $endApp = $endExclusive->copy()->setTimezone($appTimezone);

        $table = (new Reservasi())->getTable();
        $hasPaidAt = Schema::hasColumn($table, 'paid_at');

        // Tanggal pendapatan = waktu pembayaran (paid_at) kalau ada, kalau tidak waktu dibuat.
        // Pengelompokan per hari dilakukan di PHP supaya tidak bergantung pada fungsi SQL
        // khusus MySQL/MariaDB (CONVERT_TZ, GROUP BY) yang berbeda antar server.
        $query = Reservasi::query()
            ->where('status_pembayaran', 'paid')
            ->where(function ($range) use ($hasPaidAt, $startApp, $endApp) {
                if ($hasPaidAt) {
                    $range->where(function ($paid) use ($startApp, $endApp) {
                        $paid->whereNotNull('paid_at')
                            ->where('paid_at', '>=', $startApp)
                            ->where('paid_at', '<', $endApp);
                    })->orWhere(function ($unpaidDate) use ($startApp, $endApp) {
                        $unpaidDate->whereNull('paid_at')
                            ->where('created_at', '>=', $startApp)
                            ->where('created_at', '<', $endApp);
                    });

                    return;
                }

                $range->where('created_at', '>=', $startApp)
                    ->where('created_at', '<', $endApp);
            });

        if (! empty($validated['pool_id'])) {
            $query->where('pool_id', $validated['pool_id']);
        }

        $columns = ['total_harga', 'admin_fee', 'created_at'];
        if ($hasPaidAt) {
            $columns[] = 'paid_at';
        }

        $perDay = [];
        $total = 0.0;
        $hasTransactions = false;

        foreach ($query->get($columns) as $row) {
            $rawDate = $hasPaidAt && $row->getRawOriginal('paid_at') !== null
                ? $row->getRawOriginal('paid_at')
                : $row->getRawOriginal('created_at');

            if ($rawDate === null) {
                continue;
            }

            $key = Carbon::parse($rawDate, $appTimezone)
                ->setTimezone($timezone)
                ->toDateString();
            $amount = (float) ($row->total_harga ?? 0) - (float) ($row->admin_fee ?? 0);

            $perDay[$key] = ($perDay[$key] ?? 0.0) + $amount;
            $total += $amount;
            $hasTransactions = true;
        }

        $labels = [];
        $values = [];
        for ($date = $start->copy(); $date->lt($endExclusive); $date->addDay()) {
            $key = $date->toDateString();
            $labels[] = $key;
            $values[] = (float) ($perDay[$key] ?? 0);
        }

        $poolName = empty($validated['pool_id'])
            ? 'Semua kolam'
            : KolamRenang::where('pool_id', $validated['pool_id'])->value('nama_kolam');
        $periodName = [
            '7_hari' => '7 hari terakhir',
            '30_hari' => '30 hari terakhir',
            'bulan_ini' => 'bulan ini',
        ][$validated['periode']];

        return response()->json([
            'labels' => $hasTransactions ? $labels : [],
            'values' => $hasTransactions ? $values : [],
            'total' => $total,
            'has_transactions' => $hasTransactions,
            'pool_name' => $poolName,
            'period_name' => $periodName,
        ]);
    }
}