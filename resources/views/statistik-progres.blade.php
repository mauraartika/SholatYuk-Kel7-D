<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Statistik & Progres | SholatYuk</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --paper: #f7f7f2;
            --ink: #18251e;
            --muted: #68736b;
            --green: #315c46;
            --green-dark: #214633;
            --mint: #e8eee7;
            --line: #e4e7df;
            --white: #fff;
            --soft: #f2f5f0;
            --serif: "Playfair Display", Georgia, serif;
            --sans: "DM Sans", Arial, sans-serif;
            --sunnah: #d5a84c;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--paper);
            color: var(--ink);
            font-family: var(--sans);
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .wrap {
            width: min(1080px, calc(100% - 48px));
            margin: auto;
        }

        .topbar {
            height: 82px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--line);
        }

        .brand {
            color: var(--green);
            font-size: 23px;
            font-weight: 700;
            letter-spacing: -1px;
        }

        .brand span {
            color: var(--ink);
        }

        .back-link {
            color: var(--muted);
            font-size: 14px;
            font-weight: 600;
            transition: color .2s;
        }

        .back-link:hover {
            color: var(--green);
        }

        main {
            padding: 46px 0 64px;
        }

        .page-heading {
            margin-bottom: 30px;
        }

        .eyebrow {
            color: var(--green);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        h1 {
            font-family: var(--serif);
            font-size: clamp(30px, 5vw, 40px);
            font-weight: 600;
            letter-spacing: -.7px;
            margin: 0 0 10px;
        }

        .page-heading p {
            color: var(--muted);
            font-size: 14px;
            line-height: 1.7;
            margin: 0;
            max-width: 590px;
        }

        .section-label {
            font-size: 15px;
            font-weight: 700;
            margin: 0 0 15px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 28px;
        }

        .summary-card {
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 21px;
            min-height: 145px;
        }

        .summary-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: var(--mint);
            color: var(--green);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            margin-bottom: 15px;
        }

        .summary-title {
            color: var(--muted);
            font-size: 12px;
            margin-bottom: 5px;
        }

        .summary-value {
            font-size: 27px;
            font-weight: 700;
            letter-spacing: -.7px;
        }

        .summary-note {
            color: var(--muted);
            font-size: 11px;
            margin-top: 4px;
        }

        .panel {
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 25px;
            margin-bottom: 22px;
        }

        .panel-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 22px;
        }

        .panel-heading h2 {
            font-family: var(--serif);
            font-size: 22px;
            font-weight: 600;
            margin: 0 0 6px;
        }

        .panel-heading p {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
            margin: 0;
        }

        .period-tabs {
            display: flex;
            gap: 5px;
            background: var(--soft);
            padding: 4px;
            border-radius: 10px;
            flex-shrink: 0;
        }

        .period-tab {
            border: none;
            background: transparent;
            padding: 8px 12px;
            border-radius: 7px;
            color: var(--muted);
            font-family: var(--sans);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .period-tab.active {
            background: var(--green);
            color: var(--white);
        }

        .legend {
            display: flex;
            align-items: center;
            gap: 18px;
            margin-bottom: 23px;
            flex-wrap: wrap;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--muted);
            font-size: 12px;
        }

        .legend-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: var(--green);
        }

        .legend-dot.sunnah {
            background: var(--sunnah);
        }

        .chart-container {
            min-height: 210px;
        }

        .chart {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 12px;
            align-items: end;
            min-height: 210px;
            padding-top: 10px;
        }

        .chart-column {
            display: flex;
            flex-direction: column;
            align-items: center;
            min-width: 0;
            height: 210px;
        }

        .bar-values {
            display: flex;
            gap: 4px;
            align-items: end;
            justify-content: center;
            height: 174px;
            width: 100%;
            padding-bottom: 8px;
        }

        .bar {
            width: min(25px, 40%);
            min-height: 2px;
            border-radius: 5px 5px 2px 2px;
            transition: height .3s ease;
        }

        .bar.wajib {
            background: var(--green);
        }

        .bar.sunnah {
            background: var(--sunnah);
        }

        .chart-label {
            color: var(--muted);
            font-size: 10px;
            text-align: center;
            white-space: nowrap;
            margin-top: 8px;
        }

        .chart-empty {
            color: var(--muted);
            font-size: 13px;
            text-align: center;
            padding: 65px 10px;
        }

        .chart-caption {
            color: var(--muted);
            font-size: 11px;
            margin-top: 17px;
            line-height: 1.6;
        }

        .streak-panel {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            background: var(--mint);
            border: 1px solid #dce7dc;
            border-radius: 18px;
            padding: 25px;
        }

        .streak-content h2 {
            font-family: var(--serif);
            font-size: 22px;
            font-weight: 600;
            margin: 0 0 7px;
        }

        .streak-content p {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
            margin: 0;
            max-width: 490px;
        }

        .streak-number {
            color: var(--green);
            font-size: 34px;
            font-weight: 700;
            white-space: nowrap;
        }

        .streak-number small {
            display: block;
            font-size: 11px;
            font-weight: 500;
            text-align: center;
            color: var(--muted);
        }

        .streak-button {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 15px;
            border-radius: 9px;
            background: var(--green);
            color: var(--white);
            font-size: 12px;
            font-weight: 600;
            transition: background .2s;
        }

        .streak-button:hover {
            background: var(--green-dark);
        }

        .info-note {
            margin-top: 22px;
            padding: 16px 18px;
            border-left: 3px solid var(--green);
            background: var(--soft);
            border-radius: 0 10px 10px 0;
        }

        .info-note h3 {
            font-size: 12px;
            margin: 0 0 5px;
        }

        .info-note p {
            color: var(--muted);
            font-size: 11px;
            line-height: 1.7;
            margin: 0;
        }

        .loading,
        .error-message {
            color: var(--muted);
            font-size: 13px;
            text-align: center;
            padding: 35px 10px;
        }

        .error-message {
            color: #a34c43;
        }

        @media (max-width: 850px) {
            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .wrap {
                width: min(100% - 32px, 1080px);
            }

            .topbar {
                height: 70px;
            }

            main {
                padding-top: 32px;
            }

            .panel {
                padding: 18px;
            }

            .panel-heading {
                flex-direction: column;
            }

            .period-tabs {
                width: 100%;
            }

            .period-tab {
                flex: 1;
            }

            .chart {
                gap: 5px;
            }

            .chart-label {
                font-size: 9px;
            }

            .streak-panel {
                align-items: flex-start;
            }

            .streak-number {
                font-size: 28px;
            }
        }

        @media (max-width: 380px) {
            .summary-card {
                padding: 15px;
            }

            .summary-value {
                font-size: 23px;
            }

            .streak-panel {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <header class="wrap topbar">
        <a href="{{ route('home') }}" class="brand">Sholat<span>Yuk.</span></a>
        <a href="{{ route('home') }}" class="back-link">← Kembali ke Beranda</a>
    </header>

    <main class="wrap">
        <section class="page-heading">
            <div class="eyebrow">Perjalanan Ibadah</div>
            <h1>Statistik & Progres</h1>
            <p>
                Lihat catatan dan perkembangan ibadahmu dari waktu ke waktu.
                Setiap catatan menjadi bagian dari perjalanan untuk terus memperbaiki diri.
            </p>
        </section>

        <section>
            <h2 class="section-label">Ringkasan Ibadah</h2>

            <div id="summaryContainer" class="summary-grid">
                <div class="loading">Memuat ringkasan ibadah...</div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>Riwayat Ibadah</h2>
                    <p>Perbandingan jumlah sholat wajib dan sunnah yang telah diselesaikan.</p>
                </div>

                <div class="period-tabs">
                    <button class="period-tab active" data-period="harian">Harian</button>
                    <button class="period-tab" data-period="mingguan">Mingguan</button>
                    <button class="period-tab" data-period="bulanan">Bulanan</button>
                </div>
            </div>

            <div class="legend">
                <div class="legend-item">
                    <span class="legend-dot"></span>
                    Sholat wajib
                </div>
                <div class="legend-item">
                    <span class="legend-dot sunnah"></span>
                    Sholat sunnah
                </div>
            </div>

            <div id="chartContainer" class="chart-container">
                <div class="loading">Memuat grafik...</div>
            </div>

            <div class="chart-caption" id="chartCaption">
                Data berdasarkan catatan ibadah yang tersimpan.
            </div>
        </section>

        <section class="streak-panel">
            <div class="streak-content">
                <h2>Streak Pribadi</h2>
                <p id="streakDescription">
                    Lihat perkembangan konsistensi ibadah wajibmu melalui fitur streak pribadi.
                </p>
                <a href="{{ route('streak.index') }}" class="streak-button">
                    Lihat detail streak →
                </a>
            </div>

            <div class="streak-number">
                <span id="streakValue">0</span>
                <small>hari berturut-turut</small>
            </div>
        </section>

        <section class="info-note">
            <h3>Tentang perhitungan statistik</h3>
            <p>
                Persentase konsistensi dihitung berdasarkan jumlah sholat wajib
                yang selesai dibandingkan dengan target lima waktu pada setiap
                hari aktif sejak akun dibuat. Hari Mode Libur setelah tanggal
                mulai tidak dimasukkan ke dalam perhitungan target.
            </p>
        </section>
    </main>

    <script>
        const STATISTICS_URL = @json(route('api.statistik-ibadah'));

        let statisticsData = null;
        let activePeriod = 'harian';

        const summaryContainer = document.getElementById('summaryContainer');
        const chartContainer = document.getElementById('chartContainer');

        function formatNumber(value) {
            return new Intl.NumberFormat('id-ID').format(value ?? 0);
        }

        function renderSummary(data) {
            const summary = data.summary;
            const streak = data.streak;

            summaryContainer.innerHTML = `
                <article class="summary-card">
                    <div class="summary-icon">✓</div>
                    <div class="summary-title">Sholat Wajib Selesai</div>
                    <div class="summary-value">${formatNumber(summary.total_sholat_wajib)}</div>
                    <div class="summary-note">Total catatan selesai</div>
                </article>

                <article class="summary-card">
                    <div class="summary-icon">✦</div>
                    <div class="summary-title">Sholat Sunnah Selesai</div>
                    <div class="summary-value">${formatNumber(summary.total_sholat_sunnah)}</div>
                    <div class="summary-note">Total catatan selesai</div>
                </article>

                <article class="summary-card">
                    <div class="summary-icon">%</div>
                    <div class="summary-title">Konsistensi Ibadah</div>
                    <div class="summary-value">${formatNumber(summary.persentase_konsistensi)}%</div>
                    <div class="summary-note">${formatNumber(summary.hari_aktif)} hari aktif</div>
                </article>

                <article class="summary-card">
                    <div class="summary-icon">↗</div>
                    <div class="summary-title">Target Sholat Wajib</div>
                    <div class="summary-value">${formatNumber(summary.target_sholat_wajib)}</div>
                    <div class="summary-note">Target keseluruhan</div>
                </article>
            `;

            document.getElementById('streakValue').textContent =
                formatNumber(streak.jumlah_hari);

            const description = document.getElementById('streakDescription');

            if (streak.aktif) {
                description.textContent =
                    `Streak pribadi sedang aktif. Pertahankan konsistensi ibadah wajibmu.`;
            } else {
                description.textContent =
                    `Streak pribadi belum aktif. Progres aktivasi: ${streak.progres_aktivasi ?? 0} dari 3 hari.`;
            }
        }

        function renderChart(period) {
            if (!statisticsData) return;

            const chartData = statisticsData.charts[period] ?? [];

            if (chartData.length === 0) {
                chartContainer.innerHTML =
                    '<div class="chart-empty">Belum ada data untuk ditampilkan.</div>';
                return;
            }

            const maxValue = Math.max(
                1,
                ...chartData.map(item =>
                    Math.max(item.wajib_selesai, item.sunnah_selesai)
                )
            );

            const columns = chartData.map(item => {
                const wajibHeight = (item.wajib_selesai / maxValue) * 145;
                const sunnahHeight = (item.sunnah_selesai / maxValue) * 145;

                return `
                    <div class="chart-column">
                        <div class="bar-values">
                            <div
                                class="bar wajib"
                                style="height:${Math.max(2, wajibHeight)}px"
                                title="Wajib: ${item.wajib_selesai}"
                            ></div>
                            <div
                                class="bar sunnah"
                                style="height:${Math.max(2, sunnahHeight)}px"
                                title="Sunnah: ${item.sunnah_selesai}"
                            ></div>
                        </div>
                        <div class="chart-label">${item.label}</div>
                    </div>
                `;
            }).join('');

            chartContainer.innerHTML = `<div class="chart">${columns}</div>`;
        }

        async function loadStatistics() {
            try {
                const response = await fetch(STATISTICS_URL, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });

                if (!response.ok) {
                    throw new Error(
                        `Gagal mengambil data statistik. Status: ${response.status}`
                    );
                }

                statisticsData = await response.json();

                renderSummary(statisticsData);
                renderChart(activePeriod);

            } catch (error) {
                console.error('Statistik error:', error);

                summaryContainer.innerHTML = `
                    <div class="error-message">
                        Gagal memuat ringkasan ibadah. Silakan muat ulang halaman.
                    </div>
                `;

                chartContainer.innerHTML = `
                    <div class="error-message">
                        Data grafik belum dapat ditampilkan.
                    </div>
                `;
            }
        }

        document.querySelectorAll('.period-tab').forEach(button => {
            button.addEventListener('click', () => {
                document.querySelectorAll('.period-tab').forEach(tab => {
                    tab.classList.remove('active');
                });

                button.classList.add('active');
                activePeriod = button.dataset.period;

                renderChart(activePeriod);
            });
        });

        loadStatistics();
    </script>
</body>
</html>
