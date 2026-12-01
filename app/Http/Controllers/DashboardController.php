<?php

namespace App\Http\Controllers;

use App\Models\Reservasi;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        // ID kolam renang milik admin yang sedang login
        $poolId = session('admin_pool_id');

        /*
        |--------------------------------------------------------------------------
        | TOTAL PENGUNJUNG
        |--------------------------------------------------------------------------
        */

        $pengunjungQuery = DB::table('pengunjung');

        if (
            $poolId &&
            Schema::hasColumn('pengunjung', 'pool_id')
        ) {
            $pengunjungQuery->where('pool_id', $poolId);
        }

        $totalPengunjung = $pengunjungQuery->count();

        /*
        |--------------------------------------------------------------------------
        | TOTAL RESERVASI / TIKET
        |--------------------------------------------------------------------------
        */

        $reservasiQuery = Reservasi::query()->forAdminPool($poolId);
        $totalReservasi = (clone $reservasiQuery)->count();

        /*
        |--------------------------------------------------------------------------
        | GRAFIK TIKET TUJUH HARI TERAKHIR
        |--------------------------------------------------------------------------
        */

        $chartTimezone = 'Asia/Jakarta';
        $appTimezone = config('app.timezone', 'UTC');
        $chartEndDate = now($chartTimezone)->startOfDay();
        $chartStartDate = $chartEndDate->copy()->subDays(6);
        $chartStartAt = $chartStartDate->copy()->setTimezone($appTimezone);
        $chartEndAt = $chartEndDate->copy()->addDay()->setTimezone($appTimezone);
        $reservasiTable = (new Reservasi)->getTable();
        $hasPaidAt = Schema::hasColumn($reservasiTable, 'paid_at');

        $chartReservationsQuery = (clone $reservasiQuery)
            ->where('status_pembayaran', 'paid');

        if ($hasPaidAt) {
            $chartReservationsQuery->where(function (Builder $query) use ($chartStartAt, $chartEndAt): void {
                $query->where(function (Builder $paidAtQuery) use ($chartStartAt, $chartEndAt): void {
                    $paidAtQuery
                        ->whereNotNull('paid_at')
                        ->where('paid_at', '>=', $chartStartAt)
                        ->where('paid_at', '<', $chartEndAt);
                })->orWhere(function (Builder $createdAtQuery) use ($chartStartAt, $chartEndAt): void {
                    $createdAtQuery
                        ->whereNull('paid_at')
                        ->where('created_at', '>=', $chartStartAt)
                        ->where('created_at', '<', $chartEndAt);
                });
            });
        } else {
            $chartReservationsQuery
                ->where('created_at', '>=', $chartStartAt)
                ->where('created_at', '<', $chartEndAt);
        }

        $chartColumns = [
            'tanggal_kunjungan',
            'jumlah_dewasa',
            'jumlah_anak',
            'created_at',
        ];
        if ($hasPaidAt) {
            $chartColumns[] = 'paid_at';
        }

        $chartTicketTotalsByDate = [];
        $chartReservations = $chartReservationsQuery->get($chartColumns);

        foreach ($chartReservations as $reservation) {
            $paidAt = $hasPaidAt ? $reservation->getRawOriginal('paid_at') : null;
            $rawSaleDate = $paidAt ?? $reservation->getRawOriginal('created_at');
            $saleDate = Carbon::parse($rawSaleDate, $appTimezone)
                ->setTimezone($chartTimezone)
                ->toDateString();
            $visitDate = Carbon::parse(
                $reservation->getRawOriginal('tanggal_kunjungan'),
                $chartTimezone,
            );
            $visitDayType = $visitDate->isWeekend() ? 'weekend' : 'weekday';
            $ticketCount = (int) $reservation->jumlah_dewasa + (int) $reservation->jumlah_anak;

            $chartTicketTotalsByDate[$saleDate] ??= [
                'all' => 0,
                'weekday' => 0,
                'weekend' => 0,
            ];
            $chartTicketTotalsByDate[$saleDate]['all'] += $ticketCount;
            $chartTicketTotalsByDate[$saleDate][$visitDayType] += $ticketCount;
        }

        $weekdayLabels = [
            1 => 'Sen',
            2 => 'Sel',
            3 => 'Rab',
            4 => 'Kam',
            5 => 'Jum',
            6 => 'Sab',
            7 => 'Min',
        ];

        $chartDays = [];

        for ($daysAgo = 0; $daysAgo < 7; $daysAgo++) {
            $date = $chartStartDate->copy()->addDays($daysAgo);
            $dateKey = $date->toDateString();
            $ticketTotals = $chartTicketTotalsByDate[$dateKey] ?? [
                'all' => 0,
                'weekday' => 0,
                'weekend' => 0,
            ];

            $chartDays[] = [
                'label' => $weekdayLabels[$date->dayOfWeekIso],
                'date' => $date->format('d/m'),
                'total_tiket' => $ticketTotals['all'],
                'weekday_total_tiket' => $ticketTotals['weekday'],
                'weekend_total_tiket' => $ticketTotals['weekend'],
            ];
        }

        $chartTotalTickets = array_sum(array_column($chartDays, 'total_tiket'));
        $chartMaxTickets = max(1, max(array_column($chartDays, 'total_tiket')));

        /*
        |--------------------------------------------------------------------------
        | TOTAL PROMO AKTIF
        |--------------------------------------------------------------------------
        */

        $promoQuery = DB::table('promos');

        // Filter berdasarkan kolam admin yang sedang login
        if (
            $poolId &&
            Schema::hasColumn('promos', 'pool_id')
        ) {
            $promoQuery->where('pool_id', $poolId);
        }

        // Status 1 berarti promo aktif
        if (Schema::hasColumn('promos', 'status')) {
            $promoQuery->where('status', 1);
        }

        // Hitung promo yang masih dalam periode berlaku
        if (
            Schema::hasColumn('promos', 'tanggal_mulai') &&
            Schema::hasColumn('promos', 'tanggal_selesai')
        ) {
            $tanggalHariIni = now('Asia/Jakarta')->toDateString();

            $promoQuery
                ->whereDate('tanggal_mulai', '<=', $tanggalHariIni)
                ->whereDate('tanggal_selesai', '>=', $tanggalHariIni);
        }

        $promoAktif = $promoQuery->count();

        /*
        |--------------------------------------------------------------------------
        | RESERVASI TERBARU
        |--------------------------------------------------------------------------
        */

        $reservasiTerbaru = (clone $reservasiQuery)
            ->with('latestRescheduleRequest')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | KIRIM DATA KE DASHBOARD
        |--------------------------------------------------------------------------
        */

        return view('dashboard', compact(
            'totalPengunjung',
            'totalReservasi',
            'chartDays',
            'chartMaxTickets',
            'chartTotalTickets',
            'promoAktif',
            'reservasiTerbaru'
        ));
    }
}
