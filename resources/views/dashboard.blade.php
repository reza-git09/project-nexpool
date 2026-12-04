
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.19.0/dist/tabler-icons.min.css">
    <title>Dashboard - NEXPOOL</title>

    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:Arial,Helvetica,sans-serif; }
        body { background:#f6f8fc; color:#172033; }
        a { text-decoration:none; }

        .sidebar {
            position:fixed; inset:0 auto 0 0; width:255px; height:100vh;
            background:linear-gradient(180deg,#101c36 0%,#14213d 55%,#101b32 100%);
            color:white; padding:24px 16px; z-index:1000;
            box-shadow:8px 0 30px rgba(15,23,42,.08);
            display:flex; flex-direction:column; overflow:hidden;
        }
        .logo { flex:0 0 auto; padding:6px 10px 28px; border-bottom:1px solid rgba(255,255,255,.08); margin-bottom:25px; text-align:center; }
        .logo h2 { font-size:22px; letter-spacing:1px; }
        .logo p { margin-top:4px; font-size:10px; color:#91a0b9; letter-spacing:1.3px; }
        .menu-title { flex:0 0 auto; padding:0 12px; margin-bottom:10px; font-size:10px; font-weight:bold; color:#73819b; letter-spacing:1.2px; text-transform:uppercase; }
        .menu { display:flex; flex:1 1 auto; flex-direction:column; gap:5px; min-height:0; overflow-x:hidden; overflow-y:auto; overscroll-behavior:contain; scrollbar-width:thin; scrollbar-color:rgba(148,163,184,.35) transparent; }
        .menu::-webkit-scrollbar { width:5px; }
        .menu::-webkit-scrollbar-thumb { background:rgba(148,163,184,.35); border-radius:8px; }
        .menu a {
            position:relative; display:flex; align-items:center; gap:12px;
            padding:12px 13px; border-radius:10px; color:#cbd5e1;
            flex:0 0 auto; font-size:13px; font-weight:500; transition:.2s;
        }
        .menu a i,.logout i { flex:0 0 24px; width:24px; height:20px; color:#9fb3d1; text-align:center; font-size:20px; line-height:1; }
        .menu a:hover i,.menu a.active i { color:#fff; }
        .logout i { color:#f2a3a3; }
        .menu a:hover { background:rgba(255,255,255,.07); color:white; transform:translateX(2px); }
        .menu a.active { background:linear-gradient(90deg,#2563eb,#1d4ed8); color:white; box-shadow:0 8px 20px rgba(37,99,235,.25); }
        .menu a.active::before { content:""; position:absolute; left:-16px; top:8px; width:3px; height:calc(100% - 16px); border-radius:0 5px 5px 0; background:#60a5fa; }
        .logout { flex:0 0 auto; margin-top:10px; padding-top:12px; border-top:1px solid rgba(255,255,255,.08); }
        .logout a { display:flex; align-items:center; gap:12px; padding:12px 13px; border-radius:10px; color:#f2a3a3; font-size:13px; }
        .logout a:hover { background:rgba(239,68,68,.12); color:#f2a3a3; }

        .main { margin-left:255px; min-height:100vh; }
        .header {
            height:76px; min-height:76px; box-sizing:border-box;
            background:rgba(255,255,255,.96); backdrop-filter:blur(10px);
            display:flex; align-items:center; justify-content:space-between; gap:20px;
            padding:0 32px; border-bottom:1px solid #e8ecf3;
            position:sticky; top:0; z-index:900;
        }
        .header-left h3 { font-size:18px; color:#111827; }
        .header-left p { margin-top:3px; font-size:11px; color:#8a94a6; }
        .admin-info { display:flex; align-items:center; gap:12px; }
        .admin-text { text-align:right; }
        .admin-text strong { display:block; font-size:13px; color:#172033; }
        .admin-text span { display:block; margin-top:3px; font-size:11px; color:#8a94a6; }
        .avatar {
            width:42px; height:42px; border-radius:12px; display:flex;
            align-items:center; justify-content:center;
            background:linear-gradient(135deg,#2563eb,#38bdf8);
            color:white; font-size:15px; font-weight:bold;
        }

        .content { padding:32px; max-width:1700px; }
        .page-header { display:flex; align-items:center; gap:20px; margin-bottom:25px; }
        .page-title-wrapper { display:flex; align-items:center; gap:14px; }
        .page-icon {
            width:48px; height:48px; flex-shrink:0; border-radius:13px;
            display:flex; align-items:center; justify-content:center;
            background:linear-gradient(135deg,#dbeafe,#eff6ff); color:#2563eb; font-size:19px;
        }
        .page-header h1 { font-size:25px; color:#111827; margin-bottom:6px; }
        .page-header p { color:#7b8494; font-size:13px; line-height:1.5; }

        .cards { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:20px; margin-bottom:22px; }
        .stat-card {
            background:white; border:1px solid #e8ecf3; border-radius:16px;
            padding:22px; box-shadow:0 3px 12px rgba(15,23,42,.025); transition:.2s;
        }
        .stat-card:hover { transform:translateY(-2px); box-shadow:0 8px 22px rgba(15,23,42,.06); }
        .card-top { display:flex; justify-content:space-between; align-items:center; gap:12px; }
        .card-title { color:#7b8494; font-size:12px; font-weight:600; }
        .card-icon { width:42px; height:42px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:16px; }
        .icon-blue { background:#dbeafe; color:#2563eb; }
        .icon-green { background:#d1fae5; color:#059669; }
        .icon-purple { background:#ede9fe; color:#7c3aed; }
        .stat-card h2 { font-size:28px; margin-top:15px; color:#172033; }
        .stat-card small { display:block; margin-top:7px; color:#16804f; font-size:11px; }

        .dashboard-grid { display:grid; grid-template-columns:minmax(0,1.7fr) minmax(270px,1fr); gap:20px; align-items:start; }
        .panel { background:white; border:1px solid #e8ecf3; border-radius:16px; padding:22px; margin-bottom:20px; box-shadow:0 3px 12px rgba(15,23,42,.025); min-width:0; }
        .panel-header { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:20px; }
        .panel-heading { display:flex; align-items:center; gap:9px; }
        .panel-icon { width:32px; height:32px; border-radius:9px; display:flex; align-items:center; justify-content:center; background:#eef4ff; color:#2563eb; font-size:12px; flex-shrink:0; }
        .panel-header h3 { font-size:14px; color:#172033; }
        .panel-header > span,.panel-link { color:#8a94a6; font-size:11px; white-space:nowrap; }
        .panel-link { color:#2563eb; font-weight:600; }

        .chart-summary { display:flex; align-items:baseline; gap:8px; margin:-5px 0 8px; }
        .chart-summary strong { font-size:24px; color:#172033; }
        .chart-summary span { font-size:11px; color:#16804f; }
        .chart-update-status { display:block; min-height:12px; color:#b91c1c; font-size:10px; }
        .chart-filters { display:flex; flex-wrap:wrap; gap:4px; padding:3px; border:1px solid #e8ecf3; border-radius:9px; background:#f8fafc; }
        .chart-filters button { padding:6px 9px; border:0; border-radius:6px; background:transparent; color:#64748b; font-size:10px; font-weight:600; cursor:pointer; }
        .chart-filters button[aria-pressed="true"] { background:#2563eb; color:#fff; box-shadow:0 2px 6px rgba(37,99,235,.2); }
        .chart-filters button:focus-visible { outline:2px solid #60a5fa; outline-offset:2px; }
        .chart { height:210px; display:flex; align-items:stretch; justify-content:space-around; gap:10px; padding:18px 5px 0; border-bottom:1px solid #e5eaf1; }
        .bar-wrapper { height:100%; flex:1; min-width:0; display:flex; flex-direction:column; justify-content:flex-end; align-items:center; gap:9px; }
        .bar-track { width:min(100%,38px); flex:1; display:flex; align-items:flex-end; background:#f1f5fb; border-radius:7px 7px 0 0; overflow:hidden; }
        .bar { width:100%; background:linear-gradient(180deg,#60a5fa,#2563eb); border-radius:6px 6px 0 0; min-height:8px; }
        .bar[data-zero="true"] { display:none; }
        .bar-wrapper span { font-size:10px; color:#8a94a6; padding-bottom:8px; }

        .reservation { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:14px 0; border-bottom:1px solid #eef1f5; }
        .reservation:last-child,.notification:last-child { border-bottom:none; padding-bottom:0; }
        .reservation-details { min-width:0; }
        .reservation-details strong { display:block; font-size:12px; color:#334155; overflow-wrap:anywhere; }
        .reservation-details span { display:block; margin-top:5px; font-size:10px; color:#8a94a6; }
        .reservation-reschedule { text-align:right; flex:0 0 auto; }
        .reservation-reschedule .badge { display:inline-flex; align-items:center; gap:5px; padding:6px 9px; border-radius:20px; font-size:10px; font-weight:700; white-space:nowrap; }
        .reservation-reschedule .badge-default { background:#f1f5f9; color:#475569; }
        .reservation-reschedule .badge-reschedule-pending { background:#fef2f2; color:#dc2626; }
        .reservation-reschedule .badge-reschedule-approved { background:#ecfdf5; color:#047857; }
        .reservation-reschedule .reschedule-dates { display:block; margin-top:5px; color:#64748b; font-size:10px; white-space:nowrap; }
        .status { padding:6px 10px; background:#dcfce7; color:#15803d; border-radius:20px; font-size:10px; font-weight:700; white-space:nowrap; }
        .notification { display:flex; gap:11px; padding:14px 0; border-bottom:1px solid #eef1f5; }
        .notification-icon { width:34px; height:34px; flex-shrink:0; display:flex; align-items:center; justify-content:center; border-radius:10px; background:#eff6ff; color:#2563eb; font-size:12px; }
        .notification strong { font-size:12px; color:#334155; }
        .notification p { font-size:11px; line-height:1.5; color:#8a94a6; margin-top:5px; }
        .pool-status { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px; border:1px solid #e8ecf3; border-radius:12px; background:#fbfdff; }
        .pool-status-info { display:flex; align-items:center; gap:10px; min-width:0; }
        .pool-status-icon { width:38px; height:38px; border-radius:11px; background:#dbeafe; color:#2563eb; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
        .pool-status strong { display:block; font-size:12px; color:#334155; overflow-wrap:anywhere; }
        .pool-status p { margin-top:4px; font-size:10px; color:#8a94a6; }
        .live-dot { display:inline-block; width:7px; height:7px; background:#22c55e; border-radius:50%; margin-right:5px; }

        @media(max-width:1100px) {
            .content { padding:25px; }
            .dashboard-grid { grid-template-columns:minmax(0,1.3fr) minmax(250px,1fr); gap:15px; }
            .cards { gap:14px; }
            .stat-card,.panel { padding:18px; }
        }
        @media(max-width:900px) {
            .dashboard-grid { grid-template-columns:1fr; }
            .cards { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .cards .stat-card:last-child { grid-column:1 / -1; }
        }
        @media(max-width:800px) {
            .sidebar { width:70px; padding:20px 10px 14px; }
            .logo { padding:6px 0 20px; }
            .logo h2,.logo p,.menu-title,.menu a span,.logout span { display:none; }
            .menu a,.logout a { justify-content:center; }
            .menu a { padding:13px 8px; }
            .menu a.active::before { left:-10px; }
            .main { margin-left:70px; }
            .header { padding:0 20px; }
            .content { padding:20px; }
            .admin-text { display:none; }
        }
        @media(max-width:520px) {
            .header { height:auto; min-height:76px; padding:12px 16px; }
            .header-left h3 { font-size:16px; }
            .header-left p { max-width:210px; line-height:1.4; }
            .content { padding:16px; }
            .page-header { align-items:flex-start; }
            .page-header h1 { font-size:21px; }
            .page-title-wrapper { align-items:flex-start; gap:11px; }
            .page-icon { width:42px; height:42px; border-radius:11px; }
            .cards { grid-template-columns:1fr; gap:12px; }
            .cards .stat-card:last-child { grid-column:auto; }
            .stat-card { padding:18px; }
            .panel { padding:17px; }
            .panel-header { align-items:flex-start; flex-wrap:wrap; }
            .chart { height:185px; gap:5px; }
            .bar-wrapper span { font-size:9px; }
            .chart-filters { margin-left:auto; }
        }
        @include('layout.partials.mobile-navigation-styles')
    </style>
</head>
<body>
    @php
        $adminPoolId = session('admin_pool_id') ?? '-';
    @endphp

    <aside id="admin-sidebar" class="sidebar" aria-label="Navigasi utama">
        <div class="logo">
            <h2>NEXPOOL</h2>
            <p>ADMINISTRATOR</p>
        </div>

        <div class="menu-title">Menu Utama</div>
        <nav class="menu">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="ti ti-layout-dashboard" aria-hidden="true"></i><span>Dashboard</span>
            </a>
            <a href="{{ route('harga-tiket.index') }}" class="{{ request()->routeIs('harga-tiket*') ? 'active' : '' }}">
                <i class="ti ti-ticket" aria-hidden="true"></i><span>Manajemen Tiket</span>
            </a>
            <a href="{{ route('fasilitas.index') }}" class="{{ request()->routeIs('fasilitas*') ? 'active' : '' }}">
                <i class="ti ti-pool" aria-hidden="true"></i><span>Fasilitas</span>
            </a>
            <a href="{{ route('reservasi.index') }}" class="{{ request()->routeIs('reservasi*') ? 'active' : '' }}">
                <i class="ti ti-calendar-check" aria-hidden="true"></i><span>Reservasi</span>
            </a>
            <a href="{{ route('promo.index') }}" class="{{ request()->routeIs('promo*') ? 'active' : '' }}">
                <i class="ti ti-discount-2" aria-hidden="true"></i><span>Promo</span>
            </a>
            <a href="{{ route('review.index') }}" class="{{ request()->routeIs('review*') ? 'active' : '' }}">
                <i class="ti ti-star" aria-hidden="true"></i><span>Review</span>
            </a>
            <a href="{{ route('admin.pool.applications.index') }}" class="{{ request()->routeIs('admin.pool.applications*') ? 'active' : '' }}">
                <i class="ti ti-user-plus" aria-hidden="true"></i><span>Tambah Admin</span>
            </a>
            <a href="{{ route('admin.laporan.penjualan') }}" class="{{ request()->routeIs('admin.laporan*') ? 'active' : '' }}">
                <i class="ti ti-chart-bar" aria-hidden="true"></i><span>Laporan Penjualan Tiket</span>
            </a>
            @include('layout.partials.penarikan-saldo-link')
        </nav>

        <div class="logout">
            <a href="{{ route('logout') }}">
                <i class="ti ti-logout" aria-hidden="true"></i><span>Logout</span>
            </a>
        </div>
    </aside>
    @include('layout.partials.mobile-navigation-backdrop')

    <main class="main">
        <header class="header">
            @include('layout.partials.mobile-navigation-toggle')
            <div class="header-left">
                <h3>Dashboard</h3>
                <p>Ringkasan aktivitas kolam renang</p>
            </div>
            @include('layout.partials.admin-pool-profile')
        </header>

        <section class="content">
            <div class="page-header">
                <div class="page-title-wrapper">
                    <div class="page-icon"><i class="fa-solid fa-gauge-high"></i></div>
                    <div>
                        <h1>Dashboard NEXPOOL</h1>
                        <p>Selamat datang! Pantau aktivitas dan pengelolaan kolam renang melalui ringkasan berikut.</p>
                    </div>
                </div>
            </div>

            <!-- Statistik -->
            <div class="cards">
                <div class="stat-card">
                    <div class="card-top">
                        <div class="card-title">Total Pengunjung</div>
                        <div class="card-icon icon-blue"><i class="fa-solid fa-users"></i></div>
                    </div>
                    <h2>{{ number_format($totalPengunjung ?? 0, 0, ',', '.') }}</h2>
                    <small><i class="fa-solid fa-database"></i> Data dari database</small>
                </div>

                <div class="stat-card">
                    <div class="card-top">
                        <div class="card-title">Total Reservasi</div>
                        <div class="card-icon icon-green"><i class="fa-solid fa-ticket"></i></div>
                    </div>
                    <h2 data-reservation-total>{{ number_format($totalReservasi ?? 0, 0, ',', '.') }}</h2>
                    <small><i class="fa-solid fa-database"></i> Jumlah data reservasi</small>
                </div>

                <div class="stat-card">
                    <div class="card-top">
                        <div class="card-title">Promo Aktif</div>
                        <div class="card-icon icon-purple"><i class="fa-solid fa-tags"></i></div>
                    </div>
                    <h2>{{ number_format($promoAktif ?? 0, 0, ',', '.') }}</h2>
                    <small><i class="fa-solid fa-circle-check"></i> Promo yang memenuhi filter controller</small>
                </div>
            </div>

            <div class="dashboard-grid">
                <div>
                    <!-- Grafik -->
                    <section class="panel">
                        <div class="panel-header">
                            <div class="panel-heading">
                                <div class="panel-icon"><i class="fa-solid fa-chart-column"></i></div>
                                <h3>Penjualan Tiket</h3>
                            </div>
                            <div class="chart-filters" role="group" aria-label="Filter grafik penjualan tiket">
                                <button type="button" data-chart-filter="all" aria-pressed="true">Semua</button>
                                <button type="button" data-chart-filter="weekday" aria-pressed="false">Weekday</button>
                                <button type="button" data-chart-filter="weekend" aria-pressed="false">Weekend</button>
                            </div>
                        </div>

                        <div class="chart-summary">
                            <strong data-chart-total>{{ number_format($chartTotalTickets, 0, ',', '.') }}</strong>
                            <span><i class="fa-solid fa-ticket"></i> Total tiket (<span data-chart-period>Semua hari</span>)</span>
                        </div>

                        <div class="chart" aria-label="Grafik jumlah tiket selama tujuh hari terakhir">
                            @foreach ($chartDays as $day)
                                @php
                                    $barHeight = $day['total_tiket'] > 0
                                        ? max(8, ($day['total_tiket'] / $chartMaxTickets) * 100)
                                        : 0;
                                @endphp
                                <div
                                    class="bar-wrapper"
                                    data-chart-day
                                    data-chart-label="{{ $day['label'] }} {{ $day['date'] }}"
                                    data-chart-date="{{ $day['date_key'] }}"
                                    data-ticket-count-all="{{ $day['total_tiket'] }}"
                                    data-ticket-count-weekday="{{ $day['weekday_total_tiket'] }}"
                                    data-ticket-count-weekend="{{ $day['weekend_total_tiket'] }}"
                                    title="{{ $day['label'] }} {{ $day['date'] }}: {{ $day['total_tiket'] }} tiket"
                                >
                                    <div class="bar-track">
                                        <div
                                            class="bar"
                                            @if ($day['total_tiket'] === 0) data-zero="true" @endif
                                            style="height: {{ $barHeight }}%"
                                        ></div>
                                    </div>
                                    <span data-chart-day-label>{{ $day['label'] }} {{ $day['date'] }}</span>
                                </div>
                            @endforeach
                        </div>
                        <small class="chart-update-status" data-chart-update-status role="status" aria-live="polite"></small>
                    </section>

                    <!-- Reservasi Terbaru -->
                    <section class="panel">
                        <div class="panel-header">
                            <div class="panel-heading">
                                <div class="panel-icon"><i class="fa-solid fa-calendar-check"></i></div>
                                <h3>Reservasi Terbaru</h3>
                            </div>
                            <a class="panel-link" href="{{ route('reservasi.index') }}">
                                Lihat Semua <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>

                        @forelse ($reservasiTerbaru ?? [] as $reservasi)
                            <div class="reservation">
                                <div class="reservation-details">
                                    <strong>
                                        {{ data_get($reservasi, 'kode_reservasi', 'Reservasi') }}
                                    </strong>
                                    <span>
                                        @php
                                            $tanggal = data_get($reservasi, 'tanggal_kunjungan')
                                                ?? data_get($reservasi, 'created_at');
                                        @endphp
                                        {{ $tanggal ? \Illuminate\Support\Carbon::parse($tanggal)->format('d M Y') : 'Tanggal tidak tersedia' }}
                                    </span>
                                    <span>
                                        {{ data_get($reservasi, 'nama_pengunjung', 'Pengunjung') }}
                                    </span>
                                </div>
                                <div class="reservation-reschedule">
                                    @include('reservasi.reschedule-badge', [
                                        'rescheduleRequest' => $reservasi->latestRescheduleRequest,
                                    ])
                                </div>
                            </div>
                        @empty
                            <p style="color:#8a94a6;font-size:12px;">
                                Belum ada data reservasi.
                            </p>
                        @endforelse
                    </section>
                </div>

                <div>
                    <!-- Notifikasi -->
                    <section class="panel">
                        <div class="panel-header">
                            <div class="panel-heading">
                                <div class="panel-icon"><i class="fa-solid fa-bell"></i></div>
                                <h3>Informasi</h3>
                            </div>
                            <span>NEXPOOL</span>
                        </div>

                        <div class="notification">
                            <div class="notification-icon"><i class="fa-solid fa-calendar-check"></i></div>
                            <div>
                                <strong>Reservasi terbaru</strong>
                                <p>
                                    @if (($totalReservasi ?? 0) > 0)
                                        Terdapat {{ number_format($totalReservasi, 0, ',', '.') }} data reservasi di dashboard.
                                    @else
                                        Belum terdapat data reservasi.
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="notification">
                            <div class="notification-icon"><i class="fa-solid fa-users"></i></div>
                            <div>
                                <strong>Data pengunjung</strong>
                                <p>
                                    Saat ini terdapat {{ number_format($totalPengunjung ?? 0, 0, ',', '.') }} data pengunjung yang dihitung controller.
                                </p>
                            </div>
                        </div>

                        <div class="notification">
                            <div class="notification-icon"><i class="fa-solid fa-tags"></i></div>
                            <div>
                                <strong>Informasi promo</strong>
                                <p>
                                    Terdapat {{ number_format($promoAktif ?? 0, 0, ',', '.') }} promo berdasarkan filter controller.
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- Status Kolam -->
                    <section class="panel">
                        <div class="panel-header">
                            <div class="panel-heading">
                                <div class="panel-icon"><i class="fa-solid fa-person-swimming"></i></div>
                                <h3>Status Kolam</h3>
                            </div>
                        </div>

                        <div class="pool-status">
                            <div class="pool-status-info">
                                <div class="pool-status-icon"><i class="fa-solid fa-water"></i></div>
                                <div>
                                    <strong>{{ session('admin_pool_nama') ?? $adminPoolId }}</strong>
                                    <p>Kolam yang dikelola</p>
                                </div>
                            </div>
                            <div class="status"><span class="live-dot"></span>Aktif</div>
                        </div>
                    </section>
                </div>
            </div>

            <p style="margin:2px 0 8px;color:#94a3b8;font-size:10px;">
                Grafik menghitung tiket dari reservasi yang sudah dibayar selama tujuh hari terakhir.
            </p>
        </section>
    </main>
    <script>
        const chartDataUrl = @json(route('dashboard.chart-data', [], false));
        const chartFilterButtons = document.querySelectorAll('[data-chart-filter]');
        const chartDays = document.querySelectorAll('[data-chart-day]');
        const chartTotal = document.querySelector('[data-chart-total]');
        const chartPeriod = document.querySelector('[data-chart-period]');
        const chartUpdateStatus = document.querySelector('[data-chart-update-status]');
        const chartPeriodLabels = {
            all: 'Semua hari',
            weekday: 'Weekday',
            weekend: 'Weekend',
        };
        const chartTicketCountAttributes = {
            all: 'ticketCountAll',
            weekday: 'ticketCountWeekday',
            weekend: 'ticketCountWeekend',
        };
        let activeChartFilter = 'all';
        let chartRequestInProgress = false;

        const applyChartFilter = (filter) => {
            activeChartFilter = filter;
            const ticketCountAttribute = chartTicketCountAttributes[filter];
            const ticketCounts = Array.from(
                chartDays,
                (day) => Number(day.dataset[ticketCountAttribute]),
            );
            const maxTicketCount = Math.max(...ticketCounts, 1);
            let ticketTotal = 0;

            chartFilterButtons.forEach((filterButton) => {
                filterButton.setAttribute(
                    'aria-pressed',
                    String(filterButton.dataset.chartFilter === filter),
                );
            });

            chartDays.forEach((day, index) => {
                const ticketCount = ticketCounts[index];
                const bar = day.querySelector('.bar');
                const barHeight = ticketCount > 0
                    ? Math.max(8, (ticketCount / maxTicketCount) * 100)
                    : 0;

                bar.style.height = `${barHeight}%`;
                if (ticketCount === 0) {
                    bar.dataset.zero = 'true';
                } else {
                    delete bar.dataset.zero;
                }

                day.title = `${day.dataset.chartLabel}: ${ticketCount} tiket`;
                ticketTotal += ticketCount;
            });

            chartTotal.textContent = new Intl.NumberFormat('id-ID').format(ticketTotal);
            chartPeriod.textContent = chartPeriodLabels[filter];
        };

        const refreshChart = async () => {
            if (document.visibilityState !== 'visible' || chartRequestInProgress) {
                return;
            }

            chartRequestInProgress = true;

            try {
                const response = await fetch(chartDataUrl, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error(`Permintaan grafik gagal dengan HTTP ${response.status}.`);
                }

                const chartData = await response.json();

                if (!Array.isArray(chartData.days) || chartData.days.length !== chartDays.length) {
                    throw new Error('Data grafik yang diterima tidak valid.');
                }

                chartData.days.forEach((day, index) => {
                    const chartDay = chartDays[index];
                    chartDay.dataset.chartDate = day.date;
                    chartDay.dataset.chartLabel = day.label;
                    chartDay.dataset.ticketCountAll = String(day.all);
                    chartDay.dataset.ticketCountWeekday = String(day.weekday);
                    chartDay.dataset.ticketCountWeekend = String(day.weekend);
                    chartDay.querySelector('[data-chart-day-label]').textContent = day.label;
                });

                applyChartFilter(activeChartFilter);
                chartUpdateStatus.textContent = '';
            } catch (error) {
                chartUpdateStatus.textContent = 'Grafik gagal diperbarui. Data terakhir tetap ditampilkan.';
                console.error('Gagal memperbarui grafik dashboard:', error);
            } finally {
                chartRequestInProgress = false;
            }
        };

        chartFilterButtons.forEach((button) => {
            button.addEventListener('click', () => {
                applyChartFilter(button.dataset.chartFilter);
            });
        });

        window.setInterval(refreshChart, 5000);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                refreshChart();
            }
        });
    </script>
    @include('layout.partials.mobile-navigation-script')
</body>
</html>
