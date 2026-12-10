<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Streak Pribadi - SholatYuk</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --paper: #f7f7f2;
            --ink: #18251e;
            --muted: #68736b;
            --green: #315c46;
            --green-dark: #214633;
            --mint: #e8eee7;
            --line: #e4e7df;
            --white: #ffffff;
            --soft: #f2f5f0;
            --serif: 'Playfair Display', Georgia, serif;
            --sans: 'DM Sans', Arial, sans-serif;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 0 0 100px;
            background: var(--paper);
            color: var(--ink);
            font-family: var(--sans);
            -webkit-font-smoothing: antialiased;
        }

        @media (min-width: 768px) {
            body {
                padding-bottom: 70px;
            }
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .container {
            width: 100%;
            max-width: 760px;
            margin: 36px auto 0;
            padding: 0 22px;
        }

        .card {
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 30px;
            margin-bottom: 18px;
            box-shadow: 0 5px 18px rgba(24, 37, 30, .025);
        }

        .eyebrow {
            margin: 0 0 10px;
            color: var(--green);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        h1 {
            margin: 0 0 10px;
            color: var(--ink);
            font-family: var(--serif);
            font-size: clamp(30px, 5vw, 38px);
            font-weight: 600;
            line-height: 1.2;
        }

        .description {
            max-width: 590px;
            margin: 0;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
        }

        .streak-summary {
            display: flex;
            align-items: flex-end;
            gap: 12px;
            margin-top: 25px;
        }

        .streak-number {
            color: var(--green);
            font-family: var(--serif);
            font-size: 68px;
            font-weight: 700;
            line-height: 1;
        }

        .streak-unit {
            padding-bottom: 8px;
            color: var(--muted);
            font-size: 13px;
        }

        .status {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 17px;
            padding: 7px 12px;
            border-radius: 30px;
            background: var(--mint);
            color: var(--green);
            font-size: 11px;
            font-weight: 700;
        }

        .status::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #a0aa9e;
        }

        .status.is-active {
            background: #e4f2e7;
            color: #286b40;
        }

        .status.is-active::before {
            background: #3b9b58;
        }

        .progress-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-top: 28px;
        }

        .progress-heading strong {
            font-size: 12px;
            font-weight: 700;
        }

        .progress-heading span {
            color: var(--muted);
            font-size: 11px;
        }

        .progress {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin: 13px 0 0;
        }

        .progress-item {
            min-width: 0;
        }

        .step {
            width: 100%;
            height: 9px;
            border-radius: 20px;
            background: #e8ebe6;
            transition: background .25s ease;
        }

        .step.active {
            background: var(--green);
        }

        .progress-label {
            display: block;
            margin-top: 9px;
            color: var(--muted);
            font-size: 10px;
            text-align: center;
        }

        .step.active+.progress-label {
            color: var(--green);
            font-weight: 700;
        }

        .progress-message {
            margin: 17px 0 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;
        }

        h3 {
            margin: 0;
            color: var(--ink);
            font-family: var(--sans);
            font-size: 15px;
            font-weight: 700;
        }

        .details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-top: 20px;
        }

        .detail {
            padding: 17px;
            border: 1px solid transparent;
            border-radius: 13px;
            background: var(--soft);
        }

        .detail span {
            display: block;
            color: var(--muted);
            font-size: 11px;
        }

        .detail strong {
            display: block;
            margin-top: 8px;
            color: var(--ink);
            font-size: 15px;
            font-weight: 700;
        }

        .guide-intro {
            margin: 9px 0 20px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;
        }

        .guide-list {
            display: grid;
            gap: 15px;
            margin: 0 0 23px;
            padding: 0;
            list-style: none;
        }

        .guide-list li {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.8;
        }

        .guide-number {
            display: flex;
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
            width: 25px;
            height: 25px;
            border-radius: 50%;
            background: var(--mint);
            color: var(--green);
            font-size: 11px;
            font-weight: 700;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 12px 19px;
            border: 1px solid var(--green);
            border-radius: 10px;
            background: var(--green);
            color: var(--white);
            font-family: var(--sans);
            font-size: 12px;
            font-weight: 700;
            transition: .2s ease;
        }

        .button:hover {
            border-color: var(--green-dark);
            background: var(--green-dark);
            transform: translateY(-2px);
        }

        .button:focus-visible {
            outline: 3px solid #9ab6a1;
            outline-offset: 4px;
        }

        @media (max-width: 600px) {
            .container {
                margin-top: 24px;
                padding: 0 16px;
            }

            .card {
                padding: 23px 20px;
                border-radius: 16px;
            }

            .streak-number {
                font-size: 60px;
            }

            .details {
                gap: 10px;
            }
        }

        @media (max-width: 420px) {
            .details {
                grid-template-columns: 1fr;
            }

            .progress {
                gap: 8px;
            }

            .progress-heading {
                align-items: flex-start;
                flex-direction: column;
                gap: 5px;
            }
        }
    </style>
</head>

<body>

    @include('partials.navbar')

    <div class="container">

        <!-- MAIN STREAK CARD -->
        <section class="card">

            <p class="eyebrow">SholatYuk · Sosial Gamifikasi</p>

            <h1>Streak Pribadi</h1>

            <p class="description">
                Bangun konsistensi ibadah dengan menyelesaikan lima sholat wajib
                setiap hari selama tiga hari berturut-turut.
            </p>

            <div class="streak-summary">
                <div class="streak-number" id="jumlahHari">0</div>
                <div class="streak-unit">Hari streak</div>
            </div>

            <span class="status" id="statusStreak" aria-live="polite">
                Memuat status...
            </span>

            <div class="progress-heading">
                <strong>Progres aktivasi</strong>
                <span id="progresAngka">0 dari 3 hari</span>
            </div>

            <div class="progress" id="progress">

                <div class="progress-item">
                    <div class="step"></div>
                    <span class="progress-label">Hari 1</span>
                </div>

                <div class="progress-item">
                    <div class="step"></div>
                    <span class="progress-label">Hari 2</span>
                </div>

                <div class="progress-item">
                    <div class="step"></div>
                    <span class="progress-label">Hari 3</span>
                </div>

            </div>

            <p class="progress-message" id="pesanProgres" aria-live="polite">
                Memuat progres...
            </p>

        </section>

        <!-- STREAK INFORMATION -->
        <section class="card">

            <h3>Informasi Streak</h3>

            <div class="details">

                <div class="detail">
                    <span>Tanggal mulai</span>
                    <strong id="tanggalMulai">-</strong>
                </div>

                <div class="detail">
                    <span>Terakhir aktif</span>
                    <strong id="terakhirAktif">-</strong>
                </div>

            </div>

        </section>

        <!-- ACTIVATION GUIDE -->
        <section class="card">

            <h3>Bagaimana cara mengaktifkan?</h3>

            <p class="guide-intro">
                Ikuti tiga langkah berikut untuk membangun kebiasaan
                ibadah yang konsisten.
            </p>

            <ol class="guide-list">

                <li>
                    <span class="guide-number">1</span>
                    <span>
                        Catat sholat Subuh, Dzuhur, Ashar, Maghrib, dan Isya.
                    </span>
                </li>

                <li>
                    <span class="guide-number">2</span>
                    <span>
                        Selesaikan kelima sholat tersebut selama tiga hari
                        berturut-turut.
                    </span>
                </li>

                <li>
                    <span class="guide-number">3</span>
                    <span>
                        Setelah memenuhi syarat, streak pribadi akan aktif
                        dengan nilai awal tiga hari.
                    </span>
                </li>

            </ol>

            <a href="/pelacakan-ibadah" class="button">
                Buka Catatan Ibadah
                <span>→</span>
            </a>

        </section>

    </div>

    @include('partials.bottomnav')

    <script>
        async function loadStreak() {
            try {
                const response = await fetch('/api/streak', {
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error('Gagal mengambil data streak.');
                }

                const data = await response.json();

                document.getElementById('jumlahHari').textContent =
                    data.jumlah_hari ?? 0;

                const statusStreak =
                    document.getElementById('statusStreak');

                statusStreak.textContent =
                    data.aktif ? 'Streak aktif' : 'Belum aktif';

                statusStreak.classList.toggle(
                    'is-active',
                    Boolean(data.aktif)
                );

                document.getElementById('tanggalMulai').textContent =
                    data.tanggal_mulai ?? '-';

                document.getElementById('terakhirAktif').textContent =
                    data.tgl_terakhir_aktif ?? '-';

                const progres = Number(data.progres_aktivasi ?? 0);
                const progresAman = Math.max(0, Math.min(3, progres));

                const steps = document.querySelectorAll('.step');

                steps.forEach((step, index) => {
                    step.classList.toggle('active', index < progresAman);
                });

                document.getElementById('progresAngka').textContent =
                    `${progresAman} dari 3 hari`;

                document.getElementById('pesanProgres').textContent =
                    data.aktif ?
                    'Pertahankan konsistensi ibadahmu!' :
                    `Progres aktivasi: ${progresAman} dari 3 hari berturut-turut.`;

            } catch (error) {
                console.error(error);

                const statusStreak =
                    document.getElementById('statusStreak');

                statusStreak.textContent = 'Gagal memuat data';
                statusStreak.classList.remove('is-active');

                document.getElementById('pesanProgres').textContent =
                    'Silakan muat ulang halaman.';

            }
        }

        loadStreak();
    </script>

</body>

</html>
