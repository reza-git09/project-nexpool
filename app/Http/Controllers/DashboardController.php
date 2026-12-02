<?php

namespace App\Http\Controllers;

use App\Models\Reservasi;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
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

        $reservasiQuery = Reservasi::query()
            ->forAdminPool($poolId)
            ->where('status_pembayaran', 'paid');
        $totalReservasi = (clone $reservasiQuery)->count();

        $chartData = $this->buildChartData($poolId);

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
            'promoAktif',
            'reservasiTerbaru'
        ))->with($chartData);
    }

    public function chartData(): JsonResponse
    {
        $chartData = $this->buildChartData(session('admin_pool_id'));

        return response()
            ->json([
                'days' => array_map(
                    fn (array $day): array => [
                        'date' => $day['date_key'],
                        'label' => $day['label'].' '.$day['date'],
                        'all' => $day['total_tiket'],
                        'weekday' => $day['weekday_total_tiket'],
                        'weekend' => $day['weekend_total_tiket'],
                    ],
                    $chartData['chartDays'],
                ),
                'total_tickets' => $chartData['chartTotalTickets'],
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * @return array{
     *     chartDays: list<array{
     *         date_key: string,
     *         label: string,
     *         date: string,
     *         total_tiket: int,
     *         weekday_total_tiket: int,
     *         weekend_total_tiket: int
     *     }>,
     *     chartTotalTickets: int,
     *     chartMaxTickets: int
     * }
     */
    private function buildChartData(?string $poolId): array
    {
        $chartTimezone = 'Asia/Jakarta';
        $appTimezone = config('app.timezone', 'UTC');
        $chartEndDate = now($chartTimezone)->startOfDay();
        $chartStartDate = $chartEndDate->copy()->subDays(6);
        $chartStartAt = $chartStartDate->copy()->setTimezone($appTimezone);
        $chartEndAt = $chartEndDate->copy()->addDay()->setTimezone($appTimezone);

        $chartReservations = Reservasi::query()
            ->forAdminPool($poolId)
            ->where('status_pembayaran', 'paid')
            ->where('created_at', '>=', $chartStartAt)
            ->where('created_at', '<', $chartEndAt)
            ->get([
                'tanggal_kunjungan',
                'jumlah_dewasa',
                'jumlah_anak',
                'created_at',
            ]);

        $chartTicketTotalsByDate = [];

        foreach ($chartReservations as $reservation) {
            $bookingAt = Carbon::parse(
                $reservation->getRawOriginal('created_at'),
                $appTimezone,
            )->setTimezone($chartTimezone);
            $bookingDate = $bookingAt->toDateString();
            $bookingDayType = $bookingAt->isWeekend() ? 'weekend' : 'weekday';
            $ticketCount = (int) $reservation->jumlah_dewasa + (int) $reservation->jumlah_anak;

            $chartTicketTotalsByDate[$bookingDate] ??= [
                'all' => 0,
                'weekday' => 0,
                'weekend' => 0,
            ];
            $chartTicketTotalsByDate[$bookingDate]['all'] += $ticketCount;
            $chartTicketTotalsByDate[$bookingDate][$bookingDayType] += $ticketCount;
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
                'date_key' => $dateKey,
                'label' => $weekdayLabels[$date->dayOfWeekIso],
                'date' => $date->format('d/m'),
                'total_tiket' => $ticketTotals['all'],
                'weekday_total_tiket' => $ticketTotals['weekday'],
                'weekend_total_tiket' => $ticketTotals['weekend'],
            ];
        }

        $chartTotalTickets = array_sum(array_column($chartDays, 'total_tiket'));
        $chartMaxTickets = max(1, max(array_column($chartDays, 'total_tiket')));

        return compact('chartDays', 'chartTotalTickets', 'chartMaxTickets');
    }
}
