<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardChartTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('pengunjung', function (Blueprint $table): void {
            $table->id();
            $table->string('pool_id');
        });

        Schema::create('reservasis', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_reservasi');
            $table->string('pool_id');
            $table->string('nama_pengunjung');
            $table->string('no_hp');
            $table->date('tanggal_kunjungan');
            $table->unsignedInteger('jumlah_dewasa')->default(0);
            $table->unsignedInteger('jumlah_anak')->default(0);
            $table->string('status_reservasi');
            $table->string('status_pembayaran');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('promos', function (Blueprint $table): void {
            $table->id();
            $table->string('pool_id');
            $table->boolean('status');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
        });

        Schema::create('reschedule_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reservasi_id');
            $table->date('tanggal_lama');
            $table->date('tanggal_baru');
            $table->string('status');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_dashboard_chart_classifies_ticket_sales_by_booking_day_not_visit_day(): void
    {
        $this->travelTo('2026-11-12 12:00:00');

        DB::table('reservasis')->insert([
            $this->reservation('PAID-WAITING', 'pool_id_01', '2026-12-04', 4, 0, 'Menunggu', 'paid', '2026-11-12 09:00:00', '2026-11-12 09:00:00'),
            $this->reservation('WEEKDAY-BOOKING-WEEKEND-VISIT', 'pool_id_01', '2026-11-14', 2, 0, 'Selesai', 'paid', '2026-11-09 09:00:00', '2026-11-09 09:00:00'),
            $this->reservation('WEEKEND-BOOKING-WEEKDAY-VISIT', 'pool_id_01', '2026-11-09', 1, 2, 'Dikonfirmasi', 'paid', '2026-11-07 09:00:00', '2026-11-07 09:00:00'),
            $this->reservation('UNPAID', 'pool_id_01', '2026-11-11', 50, 0, 'Dikonfirmasi', 'pending', '2026-11-11 09:00:00', '2026-11-11 09:00:00'),
            $this->reservation('OTHER-POOL', 'pool_id_02', '2026-11-08', 70, 0, 'Menunggu', 'paid', '2026-11-08 09:00:00', '2026-11-08 09:00:00'),
            $this->reservation('OUTSIDE-RANGE', 'pool_id_01', '2026-10-31', 80, 0, 'Dikonfirmasi', 'paid', '2026-10-31 09:00:00', '2026-10-31 09:00:00'),
            $this->reservation('CREATED-AT-FALLBACK', 'pool_id_01', '2026-11-10', 1, 0, 'Menunggu', 'paid', null, '2026-11-10 09:00:00'),
        ]);

        $response = $this->withSession([
            'admin_id' => 1,
            'admin_role' => 'admin_pool',
            'admin_pool_id' => 'pool_id_01',
        ])->get('/dashboard');

        $response->assertOk()
            ->assertSee('chartDataUrl', false)
            ->assertSee('grafik-data', false)
            ->assertSee('setInterval(refreshChart, 5000)', false)
            ->assertSee('data-chart-filter="all"', false)
            ->assertSee('data-chart-filter="weekday"', false)
            ->assertSee('data-chart-filter="weekend"', false)
            ->assertSee('data-chart-total>10</strong>', false)
            ->assertSee('data-ticket-count-all="4"', false)
            ->assertSee('data-ticket-count-weekday="2"', false)
            ->assertSee('data-ticket-count-weekend="3"', false)
            ->assertDontSee('data-ticket-count-all="50"', false)
            ->assertDontSee('data-ticket-count-all="70"', false)
            ->assertDontSee('data-ticket-count-all="80"', false);

        $chartDays = $response->getOriginalContent()->getData()['chartDays'];
        $this->assertSame(10, array_sum(array_column($chartDays, 'total_tiket')));
        $this->assertSame(7, array_sum(array_column($chartDays, 'weekday_total_tiket')));
        $this->assertSame(3, array_sum(array_column($chartDays, 'weekend_total_tiket')));
    }

    public function test_dashboard_chart_shows_zero_tickets_when_no_sales_exist(): void
    {
        $this->travelTo('2026-11-12 12:00:00');

        $response = $this->withSession([
            'admin_id' => 1,
            'admin_role' => 'admin_pool',
            'admin_pool_id' => 'pool_id_01',
        ])->get('/dashboard');

        $response->assertOk()
            ->assertSee('data-chart-total>0</strong>', false)
            ->assertSee('data-ticket-count-all="0"', false)
            ->assertSee('data-ticket-count-weekday="0"', false)
            ->assertSee('data-ticket-count-weekend="0"', false);
    }

    public function test_dashboard_chart_falls_back_to_created_at_without_a_paid_at_column(): void
    {
        $this->travelTo('2026-11-12 12:00:00');

        Schema::table('reservasis', function (Blueprint $table): void {
            $table->dropColumn('paid_at');
        });

        $reservation = $this->reservation(
            'CREATED-AT-SALE',
            'pool_id_01',
            '2026-11-14',
            2,
            1,
            'Menunggu',
            'paid',
            null,
            '2026-11-12 09:00:00',
        );
        unset($reservation['paid_at']);
        DB::table('reservasis')->insert($reservation);

        $response = $this->withSession([
            'admin_id' => 1,
            'admin_role' => 'admin_pool',
            'admin_pool_id' => 'pool_id_01',
        ])->get('/dashboard');

        $response->assertOk()
            ->assertSee('data-chart-total>3</strong>', false)
            ->assertSee('data-ticket-count-all="3"', false)
            ->assertSee('data-ticket-count-weekday="3"', false)
            ->assertDontSee('data-ticket-count-weekend="3"', false);
    }

    public function test_dashboard_uses_the_reservation_page_pool_scope_and_only_shows_reschedule_badges(): void
    {
        $this->travelTo('2026-12-01 12:00:00');

        $rescheduledId = DB::table('reservasis')->insertGetId(
            $this->reservation(
                'POOL-RESCHEDULED',
                'pool_id_01',
                '2026-12-05',
                2,
                0,
                'Menunggu',
                'paid',
                '2026-11-30 09:00:00',
                '2026-11-30 09:00:00',
            ),
        );
        DB::table('reservasis')->insert([
            $this->reservation(
                'POOL-NO-RESCHEDULE',
                'pool_id_01',
                '2026-12-05',
                1,
                0,
                'Dikonfirmasi',
                'paid',
                '2026-11-29 09:00:00',
                '2026-11-29 09:00:00',
            ),
            $this->reservation(
                'OTHER-POOL-LATEST',
                'pool_id_02',
                '2026-12-05',
                1,
                0,
                'Menunggu',
                'paid',
                '2026-12-01 11:00:00',
                '2026-12-01 11:00:00',
            ),
        ]);
        DB::table('reschedule_requests')->insert([
            'reservasi_id' => $rescheduledId,
            'tanggal_lama' => '2026-11-30',
            'tanggal_baru' => '2026-12-05',
            'status' => 'berhasil',
            'expires_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $session = [
            'admin_id' => 1,
            'admin_role' => 'admin_pool',
            'admin_pool_id' => 'pool_id_01',
        ];
        $dashboardResponse = $this->withSession($session)->get('/dashboard');
        $reservationResponse = $this->withSession($session)->get('/reservasi');

        $dashboardResponse->assertOk()
            ->assertSee('data-reservation-total>2</h2>', false)
            ->assertSee('Terdapat 2 data reservasi di dashboard.')
            ->assertSee('POOL-RESCHEDULED')
            ->assertSee('POOL-NO-RESCHEDULE')
            ->assertDontSee('OTHER-POOL-LATEST')
            ->assertSee('Reschedule · Berhasil')
            ->assertSee('30-11-2026')
            ->assertSee('05-12-2026')
            ->assertDontSee('Menunggu');

        $this->assertSame(1, substr_count($dashboardResponse->getContent(), 'class="badge '));
        $reservationResponse->assertOk()
            ->assertSee('POOL-RESCHEDULED')
            ->assertSee('POOL-NO-RESCHEDULE')
            ->assertDontSee('OTHER-POOL-LATEST');
        $this->assertSame(
            $dashboardResponse->getOriginalContent()->getData()['totalReservasi'],
            $reservationResponse->getOriginalContent()->getData()['reservasi']->count(),
        );
    }

    public function test_dashboard_counts_and_shows_only_paid_reservations(): void
    {
        $this->travelTo('2026-12-01 12:00:00');

        DB::table('reservasis')->insert([
            $this->reservation(
                'PAID-DASHBOARD-RESERVATION',
                'pool_id_01',
                '2026-12-05',
                1,
                0,
                'Menunggu',
                'paid',
                '2026-12-01 09:00:00',
                '2026-12-01 09:00:00',
            ),
            $this->reservation(
                'PENDING-DASHBOARD-RESERVATION',
                'pool_id_01',
                '2026-12-05',
                1,
                0,
                'Menunggu',
                'pending',
                null,
                '2026-12-01 10:00:00',
            ),
            $this->reservation(
                'FAILED-DASHBOARD-RESERVATION',
                'pool_id_01',
                '2026-12-05',
                1,
                0,
                'Menunggu',
                'failed',
                null,
                '2026-12-01 11:00:00',
            ),
        ]);

        $response = $this->withSession([
            'admin_id' => 1,
            'admin_role' => 'admin_pool',
            'admin_pool_id' => 'pool_id_01',
        ])->get('/dashboard');

        $response->assertOk()
            ->assertSee('data-reservation-total>1</h2>', false)
            ->assertSee('PAID-DASHBOARD-RESERVATION')
            ->assertDontSee('PENDING-DASHBOARD-RESERVATION')
            ->assertDontSee('FAILED-DASHBOARD-RESERVATION');
    }

    public function test_chart_data_endpoint_refreshes_paid_bookings_for_the_logged_in_pool(): void
    {
        $this->travelTo('2026-12-01 12:00:00');

        DB::table('reservasis')->insert([
            $this->reservation('PAID-WEEKDAY', 'pool_id_01', '2026-12-02', 3, 0, 'Menunggu', 'paid', null, '2026-12-01 09:00:00'),
            $this->reservation('PAID-WEEKEND', 'pool_id_01', '2026-12-05', 2, 0, 'Menunggu', 'paid', null, '2026-12-01 09:30:00'),
            $this->reservation('JAKARTA-DATE-BOUNDARY', 'pool_id_01', '2026-12-02', 1, 0, 'Menunggu', 'paid', null, '2026-11-30 20:00:00'),
            $this->reservation('WIB-WEEKEND-BOUNDARY', 'pool_id_01', '2026-11-23', 1, 0, 'Menunggu', 'paid', null, '2026-11-27 17:00:00'),
            $this->reservation('UNPAID', 'pool_id_01', '2026-12-02', 40, 0, 'Menunggu', 'pending', null, '2026-12-01 10:00:00'),
            $this->reservation('OTHER-POOL', 'pool_id_02', '2026-12-05', 70, 0, 'Menunggu', 'paid', null, '2026-12-01 10:30:00'),
        ]);

        $session = [
            'admin_id' => 1,
            'admin_role' => 'admin_pool',
            'admin_pool_id' => 'pool_id_01',
        ];
        $route = route('dashboard.chart-data');
        $firstResponse = $this->withSession($session)->getJson($route);

        $firstResponse->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('total_tickets', 7)
            ->assertJsonPath('days.6.date', '2026-12-01')
            ->assertJsonPath('days.6.all', 6)
            ->assertJsonPath('days.6.weekday', 6)
            ->assertJsonPath('days.6.weekend', 0)
            ->assertJsonPath('days.3.date', '2026-11-28')
            ->assertJsonPath('days.3.all', 1)
            ->assertJsonPath('days.3.weekday', 0)
            ->assertJsonPath('days.3.weekend', 1);

        DB::table('reservasis')->insert(
            $this->reservation(
                'NEW-PAID-BOOKING',
                'pool_id_01',
                '2026-12-06',
                4,
                0,
                'Menunggu',
                'paid',
                null,
                '2026-12-01 11:00:00',
            ),
        );

        $this->withSession($session)
            ->getJson($route)
            ->assertOk()
            ->assertJsonPath('total_tickets', 11)
            ->assertJsonPath('days.6.all', 10)
            ->assertJsonPath('days.6.weekday', 10)
            ->assertJsonPath('days.6.weekend', 0)
            ->assertJsonPath('days.3.weekend', 1);

        $this->withSession([
            'admin_id' => 2,
            'admin_role' => 'admin_master',
        ])->getJson($route)->assertForbidden();
    }

    /**
     * @return array<string, int|string|null>
     */
    private function reservation(
        string $code,
        string $poolId,
        string $visitDate,
        int $adultTickets,
        int $childTickets,
        string $status,
        string $paymentStatus,
        ?string $paidAt,
        ?string $createdAt = null,
    ): array {
        return [
            'kode_reservasi' => $code,
            'pool_id' => $poolId,
            'nama_pengunjung' => 'Pengunjung '.$code,
            'no_hp' => '081234567890',
            'tanggal_kunjungan' => $visitDate,
            'jumlah_dewasa' => $adultTickets,
            'jumlah_anak' => $childTickets,
            'status_reservasi' => $status,
            'status_pembayaran' => $paymentStatus,
            'paid_at' => $paidAt,
            'created_at' => $createdAt ?? now(),
            'updated_at' => now(),
        ];
    }
}
