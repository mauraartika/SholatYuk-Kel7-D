<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Streak Pribadi - SholatYuk</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 30px 18px;
            background: #f7f7f2;
            color: #183b2e;
            font-family: Arial, sans-serif;
        }
        .container { max-width: 650px; margin: 0 auto; }
        a { color: #286348; text-decoration: none; }
        .back { display: inline-block; margin-bottom: 28px; }
        .card {
            background: white;
            border: 1px solid #e1e8e0;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 18px;
        }
        h1 { margin: 0 0 8px; font-family: Georgia, serif; }
        .muted { color: #718078; font-size: 14px; line-height: 1.6; }
        .streak-number {
            font-size: 58px;
            font-weight: bold;
            margin: 20px 0 5px;
            color: #286348;
        }
        .progress {
            display: flex;
            gap: 9px;
            margin: 22px 0 12px;
        }
        .step {
            flex: 1;
            height: 10px;
            border-radius: 20px;
            background: #e5ebe5;
        }
        .step.active { background: #286348; }
        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            background: #e8f0e9;
            font-size: 13px;
            font-weight: bold;
        }
        .details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 20px;
        }
        .detail {
            background: #f6f8f5;
            border-radius: 10px;
            padding: 14px;
        }
        .detail strong {
            display: block;
            margin-top: 7px;
            font-size: 15px;
        }
        button {
            background: #286348;
            color: white;
            border: 0;
            border-radius: 9px;
            padding: 12px 18px;
            cursor: pointer;
            font-weight: bold;
        }
        button:hover { background: #1d4d37; }
        @media (max-width: 480px) {
            .details { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="container">
    <a href="/home" class="back">← Kembali ke Home</a>

    <div class="card">
        <p class="muted">SHOLATYUK · SOSIAL GAMIFIKASI</p>
        <h1>Streak Pribadi</h1>
        <p class="muted">
            Bangun konsistensi ibadah dengan menyelesaikan lima sholat wajib
            setiap hari selama tiga hari berturut-turut.
        </p>

        <div class="streak-number" id="jumlahHari">0</div>
        <div class="muted">Hari streak</div>

        <p><span class="status" id="statusStreak">Memuat status...</span></p>

        <div class="progress" id="progress">
            <div class="step"></div>
            <div class="step"></div>
            <div class="step"></div>
        </div>

        <p class="muted" id="pesanProgres">Memuat progres...</p>
    </div>

    <div class="card">
        <h3>Informasi Streak</h3>
        <div class="details">
            <div class="detail">
                <span class="muted">Tanggal mulai</span>
                <strong id="tanggalMulai">-</strong>
            </div>
            <div class="detail">
                <span class="muted">Terakhir aktif</span>
                <strong id="terakhirAktif">-</strong>
            </div>
        </div>
    </div>

    <div class="card">
        <h3>Bagaimana cara mengaktifkan?</h3>
        <p class="muted">
            1. Catat sholat Subuh, Dzuhur, Ashar, Maghrib, dan Isya.
        </p>
        <p class="muted">
            2. Selesaikan kelima sholat tersebut selama tiga hari berturut-turut.
        </p>
        <p class="muted">
            3. Setelah memenuhi syarat, streak pribadi akan aktif dengan nilai awal tiga hari.
        </p>
        <a href="/pelacakan-ibadah">
            <button type="button">Buka Catatan Ibadah</button>
        </a>
    </div>
</div>

<script>
async function loadStreak() {
    try {
        const response = await fetch('/api/streak', {
            headers: { 'Accept': 'application/json' }
        });

        if (!response.ok) {
            throw new Error('Gagal mengambil data streak.');
        }

        const data = await response.json();

        document.getElementById('jumlahHari').textContent =
            data.jumlah_hari ?? 0;

        document.getElementById('statusStreak').textContent =
            data.aktif ? 'Streak aktif' : 'Belum aktif';

        document.getElementById('tanggalMulai').textContent =
            data.tanggal_mulai ?? '-';

        document.getElementById('terakhirAktif').textContent =
            data.tgl_terakhir_aktif ?? '-';

        const progres = data.progres_aktivasi ?? 0;
        const steps = document.querySelectorAll('.step');

        steps.forEach((step, index) => {
            step.classList.toggle('active', index < progres);
        });

        document.getElementById('pesanProgres').textContent =
            data.aktif
                ? 'Pertahankan konsistensi ibadahmu!'
                : `Progres aktivasi: ${progres} dari 3 hari berturut-turut.`;

    } catch (error) {
        console.error(error);
        document.getElementById('statusStreak').textContent =
            'Gagal memuat data';
        document.getElementById('pesanProgres').textContent =
            'Silakan muat ulang halaman.';
    }
}

loadStreak();
</script>
</body>
</html>
