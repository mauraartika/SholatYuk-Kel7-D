<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catatan Ibadah - SholatYuk</title>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background: #f7f7f2;
            color: #18251e;
            font-family: "DM Sans", Arial, sans-serif;
        }

        .container {
            max-width: 1000px;
            margin: 48px auto;
            padding: 0 24px;
        }

        .eyebrow {
            color: #68816f;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        h1 {
            font-family: "Playfair Display", Georgia, serif;
            font-size: 38px;
            margin: 10px 0;
        }

        .intro {
            color: #68736b;
            line-height: 1.7;
            margin-bottom: 28px;
        }

        .date-label {
            color: #68736b;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-bottom: 32px;
        }

        .summary-card {
            background: white;
            border: 1px solid #e4e7df;
            border-radius: 15px;
            padding: 22px;
        }

        .summary-card p {
            color: #68736b;
            font-size: 13px;
        }

        .summary-card h2 {
            color: #315c46;
            font-size: 30px;
            margin: 8px 0;
        }

        .summary-card small {
            color: #68736b;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }

        .section-heading h2 {
            font-size: 20px;
        }

        .prayer-list {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 13px;
        }

        .prayer-item {
            background: white;
            border: 1px solid #e4e7df;
            border-radius: 13px;
            padding: 17px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .prayer-item h3 {
            font-size: 15px;
            margin-bottom: 5px;
        }

        .prayer-item p {
            color: #68736b;
            font-size: 12px;
        }

        .action-button {
            border: 0;
            border-radius: 9px;
            padding: 10px 13px;
            background: #e8eee7;
            color: #315c46;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }

        .action-button.active {
            background: #315c46;
            color: white;
        }

        .sunnah-card {
            margin-top: 30px;
            background: #e8eee7;
            border-radius: 16px;
            padding: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
        }

        .sunnah-card h2 {
            color: #214633;
            font-size: 19px;
            margin-bottom: 7px;
        }

        .sunnah-card p {
            color: #526b59;
            font-size: 13px;
            line-height: 1.6;
        }

        .sunnah-card a {
            background: #315c46;
            color: white;
            text-decoration: none;
            padding: 12px 17px;
            border-radius: 9px;
            font-weight: 700;
            font-size: 13px;
            white-space: nowrap;
        }

        .progress-track {
            width: 100%;
            height: 8px;
            background: #e8eee7;
            border-radius: 20px;
            overflow: hidden;
            margin-top: 10px;
        }

        .progress-fill {
            height: 100%;
            width: 0%;
            background: #315c46;
            border-radius: 20px;
            transition: width .25s ease;
        }

        .toast {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -40%);
            background: #214633;
            color: white;
            padding: 20px 28px;
            border-radius: 16px;
            font-size: 15px;
            box-shadow: 0 20px 60px #0004;
            opacity: 0;
            pointer-events: none;
            transition: .25s ease;
            z-index: 200;
            text-align: center;
            width: max-content;
            max-width: calc(100% - 32px);
        }

        .toast.show {
            opacity: 1;
            transform: translate(-50%, -50%);
        }

        @media (max-width: 768px) {
            body {
                padding-bottom: 100px;
            }

            .toast {
                bottom: 95px;
            }
        }

        @media (max-width: 650px) {
            h1 {
                font-size: 30px;
            }

            .summary-grid,
            .prayer-list {
                grid-template-columns: 1fr;
            }

            .sunnah-card {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        /* Navigasi tanggal riwayat, khusus halaman Catatan Ibadah. */
        .history-date-nav {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
        }

        .history-date-nav button,
        .history-date-nav input,
        .history-retry {
            font: 600 13px "DM Sans", Arial, sans-serif;
            color: #315c46;
            background: white;
            border: 1px solid #e4e7df;
            border-radius: 9px;
            min-height: 38px;
            padding: 8px 12px;
        }

        .history-date-nav button,
        .history-retry {
            cursor: pointer;
        }

        .history-date-nav button:disabled,
        .history-date-nav input:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        .history-date-nav .history-today {
            background: #e8eee7;
        }

        .history-note {
            color: #68736b;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .history-retry {
            margin-bottom: 18px;
        }

        .prayer-list .action-button:disabled {
            cursor: default;
        }

        /* Jam catatan hanya muncul pada riwayat yang sudah selesai. */
        .prayer-item .history-waktu {
            margin-top: 6px;
            color: #526b59;
            font-size: 12px;
            line-height: 1.5;
        }

        /* Pop-up 5/5, hanya pada halaman Catatan Ibadah. */
        .wajib-complete-dialog {
            position: fixed;
            inset: 0;
            margin: auto;
            width: min(390px, calc(100% - 32px));
            max-height: calc(100% - 32px);
            overflow: auto;
            padding: 30px 25px 25px;
            background: white;
            border: 1px solid #e4e7df;
            border-radius: 22px;
            color: #18251e;
            text-align: center;
            box-shadow: 0 20px 65px #0003;
            z-index: 210;
        }

        .wajib-complete-dialog::backdrop {
            background: rgba(24, 37, 30, .5);
        }

        .wajib-complete-dialog .wajib-complete-icon {
            width: 62px;
            height: 62px;
            margin: 0 auto 15px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #e8eee7;
            color: #315c46;
            font-size: 32px;
            font-weight: 700;
        }

        .wajib-complete-dialog h2 {
            font-family: "Playfair Display", Georgia, serif;
            font-size: 28px;
            color: #214633;
            margin-bottom: 10px;
        }

        .wajib-complete-dialog p {
            font-size: 14px;
            line-height: 1.6;
            color: #526b59;
        }

        .wajib-complete-dialog .wajib-complete-count {
            display: block;
            margin: 17px 0 8px;
            font-size: 30px;
            font-weight: 700;
            color: #315c46;
        }

        .wajib-complete-dialog .wajib-complete-progress {
            height: 8px;
            border-radius: 20px;
            background: #315c46;
            margin: 0 0 15px;
        }

        .wajib-complete-dialog .wajib-complete-close {
            width: 100%;
            margin-top: 22px;
            padding: 12px 16px;
            border: 0;
            border-radius: 10px;
            background: #315c46;
            color: white;
            font: 700 14px "DM Sans", Arial, sans-serif;
            cursor: pointer;
        }
    </style>
</head>

<body>
    @include('partials.navbar')

    <main class="container">
        <span class="eyebrow">DASHBOARD IBADAH</span>
        <h1>Catatan Ibadah</h1>
        <p class="intro">
            Pantau perjalanan ibadah harianmu dan bangun kebiasaan
            baik dengan mencatat sholat yang telah dikerjakan.
        </p>

        <p class="date-label" id="today" aria-live="polite"></p>

        <div class="history-date-nav" aria-label="Pilih tanggal catatan ibadah">
            <button type="button" id="historyPrev" aria-label="Hari sebelumnya">←</button>
            <input type="date" id="historyDate" aria-label="Tanggal catatan ibadah" required>
            <button type="button" id="historyNext" aria-label="Hari berikutnya">→</button>
            <button type="button" class="history-today" id="historyToday">Hari ini</button>
        </div>
        <p class="history-note" id="historyNote" role="status" hidden></p>
        <button type="button" class="history-retry" id="historyRetry" hidden>Muat ulang catatan</button>

        <section class="summary-grid">
            <div class="summary-card">
                <p>Progress Sholat Wajib</p>
                <h2 id="wajibCount">0 dari 5</h2>
                <small id="wajibMessage">Yuk, mulai catat ibadah wajibmu hari ini.</small>
                <div class="progress-track">
                    <div class="progress-fill" id="wajibProgress"></div>
                </div>
            </div>

            <div class="summary-card">
                <p>Progress Sholat Sunnah</p>
                <h2 id="sunnahCount">0 tercatat</h2>
                <small id="sunnahMessage">Catat sholat sunnah yang sudah kamu kerjakan.</small>
                <div class="progress-track">
                    <div class="progress-fill" id="sunnahProgress"></div>
                </div>
            </div>
        </section>

        <section>
            <div class="section-heading">
                <h2 id="wajibHeading">Ibadah Wajib Hari Ini</h2>
            </div>

            <div class="prayer-list">
                <div class="prayer-item">
                    <div>
                        <h3>Subuh</h3>
                        <p>Sholat wajib 2 rakaat</p>
                        <p class="history-waktu" hidden></p>
                    </div>
                    <button class="action-button" onclick="toggleWajib(this, 'Subuh')">Tandai</button>
                </div>

                <div class="prayer-item">
                    <div>
                        <h3>Dzuhur</h3>
                        <p>Sholat wajib 4 rakaat</p>
                        <p class="history-waktu" hidden></p>
                    </div>
                    <button class="action-button" onclick="toggleWajib(this, 'Dzuhur')">Tandai</button>
                </div>

                <div class="prayer-item">
                    <div>
                        <h3>Ashar</h3>
                        <p>Sholat wajib 4 rakaat</p>
                        <p class="history-waktu" hidden></p>
                    </div>
                    <button class="action-button" onclick="toggleWajib(this, 'Ashar')">Tandai</button>
                </div>

                <div class="prayer-item">
                    <div>
                        <h3>Maghrib</h3>
                        <p>Sholat wajib 3 rakaat</p>
                        <p class="history-waktu" hidden></p>
                    </div>
                    <button class="action-button" onclick="toggleWajib(this, 'Maghrib')">Tandai</button>
                </div>

                <div class="prayer-item">
                    <div>
                        <h3>Isya</h3>
                        <p>Sholat wajib 4 rakaat</p>
                        <p class="history-waktu" hidden></p>
                    </div>
                    <button class="action-button" onclick="toggleWajib(this, 'Isya')">Tandai</button>
                </div>
            </div>
        </section>

        <section class="sunnah-card">
            <div>
                <h2>Progress Sholat Sunnah</h2>
                <p>Lihat dan catat berbagai sholat sunnah yang telah kamu kerjakan.</p>
            </div>
            <a href="{{ route('sholat-sunnah') }}">Lihat Catatan →</a>
        </section>
    </main>

    <div class="toast" id="toast"></div>

    <dialog class="wajib-complete-dialog" id="wajibCompleteDialog" aria-labelledby="wajibCompleteTitle">
        <div class="wajib-complete-icon" aria-hidden="true">✓</div>
        <h2 id="wajibCompleteTitle">Alhamdulillah!</h2>
        <p>Kelima sholat wajib hari ini sudah tercatat.</p>
        <strong class="wajib-complete-count">5/5</strong>
        <div class="wajib-complete-progress" aria-hidden="true"></div>
        <p>Semoga istiqamah dalam menjaga ibadahmu.</p>
        <form method="dialog">
            <button class="wajib-complete-close" type="submit" autofocus>Alhamdulillah</button>
        </form>
    </dialog>

    @include('partials.bottomnav')

    <script>
        let toastTimer;

        const jenisIbadahId = {
            'Subuh': 1,
            'Dzuhur': 2,
            'Ashar': 3,
            'Maghrib': 4,
            'Isya': 5
        };

        // Tanggal yang dipilih hanya memengaruhi tampilan halaman ini.
        let tanggalTerpilih = getTanggalHariIni();
        let sedangMemuat = false;
        let sedangMenyimpan = false;
        let catatanTersedia = false;

        const dateInput = document.getElementById('historyDate');
        const prevButton = document.getElementById('historyPrev');
        const nextButton = document.getElementById('historyNext');
        const todayButton = document.getElementById('historyToday');
        const retryButton = document.getElementById('historyRetry');
        const historyNote = document.getElementById('historyNote');

        function getTanggalCatatan(tanggalString) {
            if (!tanggalString) return '';
            return String(tanggalString).substring(0, 10);
        }

        function getTanggalHariIni() {
            const tanggal = new Date();

            return [
                tanggal.getFullYear(),
                String(tanggal.getMonth() + 1).padStart(2, '0'),
                String(tanggal.getDate()).padStart(2, '0')
            ].join('-');
        }

        function tanggalLokal(tanggalString) {
            const [tahun, bulan, hari] = tanggalString.split('-').map(Number);
            return new Date(tahun, bulan - 1, hari, 12, 0, 0);
        }

        function formatTanggalLokal(tanggal) {
            return [
                tanggal.getFullYear(),
                String(tanggal.getMonth() + 1).padStart(2, '0'),
                String(tanggal.getDate()).padStart(2, '0')
            ].join('-');
        }

        function sedangMelihatRiwayat() {
            return tanggalTerpilih !== getTanggalHariIni();
        }

        function sinkronKontrolTanggal() {
            const hariIni = getTanggalHariIni();
            const sibuk = sedangMemuat || sedangMenyimpan;
            const riwayat = sedangMelihatRiwayat();

            dateInput.max = hariIni;
            dateInput.value = tanggalTerpilih;
            dateInput.disabled = sibuk;
            prevButton.disabled = sibuk;
            nextButton.disabled = sibuk || tanggalTerpilih >= hariIni;
            todayButton.disabled = sibuk || (!riwayat && catatanTersedia);
            retryButton.disabled = sibuk;

            document.getElementById('today').textContent =
                tanggalLokal(tanggalTerpilih).toLocaleDateString('id-ID', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                });

            document.getElementById('wajibHeading').textContent = riwayat ?
                'Ibadah Wajib pada Tanggal Ini' :
                'Ibadah Wajib Hari Ini';

            document.querySelectorAll('.prayer-item button').forEach(button => {
                button.disabled = sibuk || riwayat || !catatanTersedia;
            });
        }

        function pilihTanggal(tanggal) {
            if (sedangMemuat || sedangMenyimpan) return;

            const valid = typeof tanggal === 'string' &&
                /^\d{4}-\d{2}-\d{2}$/.test(tanggal) &&
                formatTanggalLokal(tanggalLokal(tanggal)) === tanggal &&
                tanggal <= getTanggalHariIni();

            if (!valid) {
                sinkronKontrolTanggal();
                return;
            }

            tanggalTerpilih = tanggal;
            loadTodayPrayers();
        }

        function geserTanggal(jumlahHari) {
            const tanggal = tanggalLokal(tanggalTerpilih);
            tanggal.setDate(tanggal.getDate() + jumlahHari);
            pilihTanggal(formatTanggalLokal(tanggal));
        }

        // Gunakan timestamp dari server, bukan waktu perkiraan dari browser.
        function formatJamCatatan(timestamp) {
            if (typeof timestamp !== 'string' || !timestamp.trim()) return null;

            let value = timestamp.trim().replace(' ', 'T');
            if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/.test(value)) return null;

            // Timestamp tanpa zona waktu dari database memakai WIB
            // sesuai konfigurasi Asia/Jakarta aplikasi.
            if (/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?$/.test(value)) {
                value += '+07:00';
            }

            const waktu = new Date(value);
            if (Number.isNaN(waktu.getTime())) return null;

            const jam = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23'
            }).format(waktu);

            const bagianTanggal = new Intl.DateTimeFormat('en-CA', {
                timeZone: 'Asia/Jakarta',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit'
            }).formatToParts(waktu);

            const bagian = jenis => bagianTanggal.find(item => item.type === jenis)?.value;
            const tanggalWib = [bagian('year'), bagian('month'), bagian('day')].join('-');

            // Jika terakhir diperbarui pada tanggal berbeda, tampilkan juga tanggalnya.
            if (tanggalWib !== tanggalTerpilih) {
                const tanggal = new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Jakarta',
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric'
                }).format(waktu);

                return tanggal + ', ' + jam + ' WIB';
            }

            return jam + ' WIB';
        }

        function tampilkanJamRiwayat(button, catatan, riwayat) {
            const label = button.closest('.prayer-item')
                .querySelector('.history-waktu');

            if (!label) return;

            label.hidden = true;
            label.textContent = '';

            if (catatan?.status !== 'selesai') return;

            const jam = formatJamCatatan(catatan.updated_at);

            label.textContent = jam ?
                'Tercatat pukul ' + jam :
                'Jam pencatatan tidak tersedia';

            label.hidden = false;
        }

        function tampilkanPopupWajibLengkap() {
            const dialog = document.getElementById('wajibCompleteDialog');

            if (!dialog || dialog.open) return;

            // Hilangkan toast biasa agar tidak menutupi pop-up 5/5.
            clearTimeout(toastTimer);
            document.getElementById('toast').classList.remove('show');

            if (typeof dialog.showModal === 'function') {
                try {
                    dialog.showModal();
                    return;
                } catch (error) {
                    console.warn('Pop-up tidak dapat ditampilkan:', error);
                }
            }

            showToast('Alhamdulillah! Kelima sholat wajib hari ini sudah tercatat.');
        }

        function showToast(message) {
            const toast = document.getElementById('toast');

            toast.textContent = message;
            toast.classList.add('show');

            clearTimeout(toastTimer);

            toastTimer = setTimeout(() => {
                toast.classList.remove('show');
            }, 2500);
        }

        function updateWajibProgress() {
            const total = document.querySelectorAll(
                '.prayer-item button.active'
            ).length;

            document.getElementById('wajibCount').textContent =
                total + ' dari 5';

            document.getElementById('wajibProgress').style.width =
                (total / 5 * 100) + '%';

            document.getElementById('wajibMessage').textContent =
                sedangMelihatRiwayat() ?
                'Catatan sholat wajib pada tanggal yang dipilih.' :
                total === 5 ?
                'Alhamdulillah, semua sholat wajib sudah tercatat!' :
                'Terus jaga konsistensi ibadah wajibmu.';
        }

        // Membaca riwayat milik pengguna melalui endpoint yang sudah tersedia.
        async function loadTodayPrayers() {
            if (sedangMemuat || sedangMenyimpan) return;

            sedangMemuat = true;
            catatanTersedia = false;
            retryButton.hidden = true;
            historyNote.hidden = false;
            historyNote.textContent = 'Memuat catatan ibadah…';
            sinkronKontrolTanggal();

            // Jangan menampilkan data tanggal lama saat tanggal baru sedang dimuat.
            document.getElementById('wajibCount').textContent = '—';
            document.getElementById('sunnahCount').textContent = '—';
            document.getElementById('wajibProgress').style.width = '0%';
            document.getElementById('sunnahProgress').style.width = '0%';
            document.getElementById('wajibMessage').textContent = 'Memuat catatan…';
            document.getElementById('sunnahMessage').textContent = 'Memuat catatan…';
            document.querySelectorAll('.prayer-item button').forEach(button => {
                button.classList.remove('active');
                button.textContent = 'Memuat…';
                tampilkanJamRiwayat(button, null, false);
            });

            try {
                const response = await fetch('/api/ibadah', {
                    headers: {
                        'Accept': 'application/json'
                    },
                    cache: 'no-store'
                });

                const data = await response.json();

                if (!response.ok || !Array.isArray(data.data)) {
                    throw new Error(data.message || 'Gagal mengambil riwayat ibadah.');
                }

                const riwayat = sedangMelihatRiwayat();
                const catatanTanggal = data.data.filter(item =>
                    getTanggalCatatan(item.tanggal) === tanggalTerpilih
                );

                const totalSunnah = catatanTanggal.filter(item =>
                    item.status === 'selesai' && item.jenis_ibadah?.kategori === 'sunnah'
                ).length;

                updateSunnahProgress(totalSunnah);
                document.getElementById('sunnahMessage').textContent = riwayat ?
                    'Sholat sunnah tercatat pada tanggal yang dipilih.' :
                    'Catat sholat sunnah yang sudah kamu kerjakan.';

                document.querySelectorAll('.prayer-item button').forEach(button => {
                    const nama = button.getAttribute('onclick').match(/'([^']+)'/)[1];
                    const catatan = catatanTanggal.find(item =>
                        Number(item.jenis_ibadah_id) === jenisIbadahId[nama]
                    );
                    const selesai = catatan?.status === 'selesai';

                    button.classList.toggle('active', selesai);
                    tampilkanJamRiwayat(button, catatan, riwayat);

                    if (selesai) {
                        button.textContent = '✓ ' + nama + ' tercatat';
                    } else if (riwayat) {
                        button.textContent = catatan?.status === 'libur' ?
                            'Libur' :
                            'Belum tercatat';
                    } else {
                        button.textContent = 'Tandai ' + nama;
                    }
                });

                updateWajibProgress();
                catatanTersedia = true;

                historyNote.hidden = !riwayat;
                historyNote.textContent = riwayat ?
                    'Riwayat hanya dapat dilihat. Lihat Catatan Sunnah membuka catatan hari ini.' :
                    '';

            } catch (error) {
                console.error('Gagal memuat ibadah:', error);
                historyNote.hidden = false;
                historyNote.textContent = 'Catatan ibadah gagal dimuat. Silakan muat ulang.';
                retryButton.hidden = false;
                document.getElementById('wajibMessage').textContent = 'Catatan tidak tersedia.';
                document.getElementById('sunnahMessage').textContent = 'Catatan tidak tersedia.';
                document.querySelectorAll('.prayer-item button').forEach(button => {
                    button.textContent = 'Tidak tersedia';
                });
                showToast('Riwayat ibadah gagal dimuat.');
            } finally {
                sedangMemuat = false;
                sinkronKontrolTanggal();
            }
        }

        // Menyimpan atau membatalkan catatan ibadah
        async function toggleWajib(button, nama) {
            // Riwayat tidak boleh mengirim request penyimpanan.
            if (sedangMelihatRiwayat()) {
                showToast('Riwayat hanya dapat dilihat.');
                sinkronKontrolTanggal();
                return;
            }
            if (sedangMemuat || sedangMenyimpan || !catatanTersedia) return;

            const sudahDitandai = button.classList.contains('active');

            if (sudahDitandai) {
                const yakin = confirm(
                    `Apakah kamu yakin ingin membatalkan penandaan sholat ${nama}?`
                );

                if (!yakin) return;
            }

            const statusBaru = sudahDitandai ? 'belum' : 'selesai';
            const jumlahSebelum = document.querySelectorAll('.prayer-item button.active').length;

            sedangMenyimpan = true;
            sinkronKontrolTanggal();

            try {
                const response = await fetch('/api/ibadah', {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content
                    },

                    body: JSON.stringify({
                        jenis_ibadah_id: jenisIbadahId[nama],
                        tanggal: getTanggalHariIni(),
                        status: statusBaru
                    })
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Gagal menyimpan catatan ibadah.');
                }

                if (statusBaru === 'selesai') {
                    button.classList.add('active');
                    button.textContent = '✓ ' + nama + ' tercatat';

                    showToast(`Sholat ${nama} berhasil dicatat!`);
                } else {
                    button.classList.remove('active');
                    button.textContent = 'Tandai ' + nama;

                    showToast(`Penandaan sholat ${nama} berhasil dibatalkan.`);
                }

                updateWajibProgress();

                // Hanya tampil setelah penyimpanan berhasil dan berubah dari 4/5 ke 5/5.
                // Tidak muncul saat memuat ulang halaman atau melihat riwayat.
                const jumlahSesudah = document.querySelectorAll('.prayer-item button.active').length;

                if (
                    statusBaru === 'selesai' &&
                    jumlahSebelum === 4 &&
                    jumlahSesudah === 5 &&
                    !sedangMelihatRiwayat()
                ) {
                    tampilkanPopupWajibLengkap();
                }

            } catch (error) {
                console.error('Gagal menyimpan ibadah:', error);
                showToast(error.message || 'Terjadi kesalahan saat menyimpan data.');

            } finally {
                sedangMenyimpan = false;
                sinkronKontrolTanggal();
            }
        }

        // Memperbarui progress sholat sunnah dari database
        function updateSunnahProgress(total) {
            document.getElementById('sunnahCount').textContent =
                total + ' tercatat';

            document.getElementById('sunnahProgress').style.width =
                (Math.min(total, 4) / 4 * 100) + '%';
        }

        // Navigasi tanggal. Tidak mengirim POST saat melihat hari sebelumnya.
        prevButton.addEventListener('click', () => geserTanggal(-1));
        nextButton.addEventListener('click', () => geserTanggal(1));
        todayButton.addEventListener('click', () => pilihTanggal(getTanggalHariIni()));
        dateInput.addEventListener('change', () => pilihTanggal(dateInput.value));
        retryButton.addEventListener('click', loadTodayPrayers);

        // Inisialisasi halaman pada tanggal hari ini.
        sinkronKontrolTanggal();
        loadTodayPrayers();
    </script>
</body>

</html>
