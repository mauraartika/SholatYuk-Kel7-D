
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Arah Kiblat - SholatYuk</title>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --green: #315c46;
            --dark: #1d3026;
            --cream: #f7f7f2;
            --white: #ffffff;
            --muted: #78847c;
            --line: #e8ebe5;
            --gold: #b18a54;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--dark);
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            padding: 50px 24px 75px;
        }

        .heading {
            text-align: center;
            margin-bottom: 35px;
        }

        .eyebrow {
            color: var(--gold);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 2px;
            margin-bottom: 13px;
        }

        h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(34px, 5vw, 48px);
            margin-bottom: 13px;
        }

        .subtitle {
            color: var(--muted);
            max-width: 570px;
            margin: auto;
            font-size: 14px;
            line-height: 1.8;
        }

        .compass-card {
            max-width: 720px;
            margin: auto;
            padding: 35px 25px;
            background: white;
            border: 1px solid var(--line);
            border-radius: 24px;
            text-align: center;
            box-shadow: 0 15px 45px rgba(30, 50, 38, .04);
        }

        .location-status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 15px;
            background: #edf3ed;
            color: var(--green);
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 30px;
        }

        .compass {
            width: min(310px, 75vw);
            aspect-ratio: 1;
            margin: 0 auto 30px;
            position: relative;
            border-radius: 50%;
            border: 10px solid #edf2eb;
            background:
                radial-gradient(circle, #ffffff 0 55%, #f5f7f1 56% 100%);
            box-shadow:
                0 0 0 1px #dfe7dc,
                0 15px 35px rgba(30, 50, 38, .09);
        }

        .compass::before {
            content: '';
            position: absolute;
            inset: 14px;
            border: 1px dashed #cbd7ca;
            border-radius: 50%;
        }

        .direction {
            position: absolute;
            font-size: 14px;
            font-weight: 800;
            color: var(--muted);
            z-index: 2;
        }

        .north {
            top: 13px;
            left: 50%;
            transform: translateX(-50%);
            color: #bd735b;
        }

        .south {
            bottom: 13px;
            left: 50%;
            transform: translateX(-50%);
        }

        .east {
            right: 13px;
            top: 50%;
            transform: translateY(-50%);
        }

        .west {
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
        }

        .needle {
            position: absolute;
            width: 100%;
            height: 100%;
            inset: 0;
            transform: rotate(0deg);
            transform-origin: center;
            z-index: 1;
            transition: transform 0.8s ease;
        }

        .needle::before {
            content: '';
            position: absolute;
            left: 50%;
            top: 18%;
            transform: translateX(-50%);
            width: 0;
            height: 0;
            border-left: 12px solid transparent;
            border-right: 12px solid transparent;
            border-bottom: 105px solid var(--green);
            filter: drop-shadow(0 3px 3px #0002);
        }

        .needle::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: var(--gold);
            border: 4px solid white;
            box-shadow: 0 2px 8px #0002;
        }

        .kaaba {
            position: absolute;
            left: 50%;
            top: 18%;
            transform: translate(-50%, -50%);
            font-size: 25px;
            z-index: 3;
        }

        .degree {
            font-family: 'Playfair Display', serif;
            font-size: 43px;
            color: var(--green);
            margin-bottom: 5px;
        }

        .degree-label {
            font-size: 13px;
            color: var(--muted);
            margin-bottom: 24px;
        }

        .main-btn {
            background: var(--green);
            color: white;
            border: none;
            padding: 14px 25px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .main-btn:hover {
            background: var(--dark);
            transform: translateY(-2px);
        }

        .main-btn:disabled {
            opacity: .6;
            cursor: not-allowed;
            transform: none;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            max-width: 720px;
            margin: 20px auto 0;
        }

        .info-card {
            background: white;
            border: 1px solid var(--line);
            border-radius: 17px;
            padding: 20px 15px;
            text-align: center;
        }

        .info-card .icon {
            font-size: 23px;
            margin-bottom: 9px;
        }

        .info-card h3 {
            font-size: 12px;
            color: var(--muted);
            margin-bottom: 7px;
        }

        .info-card p {
            font-size: 14px;
            font-weight: 800;
            color: var(--green);
        }

        .guide {
            max-width: 720px;
            margin: 28px auto 0;
            background: #edf3ed;
            padding: 22px;
            border-radius: 18px;
        }

        .guide h3 {
            font-size: 15px;
            margin-bottom: 12px;
        }

        .guide p {
            color: #617267;
            font-size: 13px;
            line-height: 1.8;
        }

        .message {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
            margin-top: 17px;
        }

        .footer {
            text-align: center;
            padding: 25px;
            color: var(--muted);
            font-size: 12px;
        }

        @media(max-width: 650px) {
            .container {
                padding: 35px 15px 55px;
            }

            .compass-card {
                padding: 28px 15px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    @include('partials.navbar')

    <main class="container">

        <section class="heading">
            <div class="eyebrow">Location Utilities</div>

            <h1>Temukan arah kiblatmu.</h1>

            <p class="subtitle">
                Ketahui arah Ka'bah dari lokasimu saat ini melalui kompas
                kiblat SholatYuk. Pastikan kamu mengaktifkan lokasi perangkat
                untuk mendapatkan hasil yang sesuai.
            </p>
        </section>

        <section class="compass-card">

            <div class="location-status">
                📍 <span id="locationText">Menunggu aktivasi</span>
            </div>

            <div class="compass">

                <span class="direction north">N</span>
                <span class="direction east">E</span>
                <span class="direction south">S</span>
                <span class="direction west">W</span>

                <div class="needle" id="needle"></div>

                <div class="kaaba">🕋</div>

            </div>

            <div class="degree" id="degree">--°</div>

            <div class="degree-label">
                Sudut simulasi kompas
            </div>

            <button class="main-btn" id="activateButton" onclick="getLocation()">
                Aktifkan Kompas Kiblat
            </button>

            <p class="message" id="message">
                Tekan tombol untuk mengambil lokasi GPS dan memulai simulasi kompas.
            </p>

        </section>

        <section class="info-grid">

            <div class="info-card">
                <div class="icon">🧭</div>
                <h3>Arah Simulasi</h3>
                <p id="directionValue">Belum tersedia</p>
            </div>

            <div class="info-card">
                <div class="icon">📍</div>
                <h3>Koordinat GPS</h3>
                <p id="coordinateValue">Belum tersedia</p>
            </div>

            <div class="info-card">
                <div class="icon">🕋</div>
                <h3>Tujuan Kiblat</h3>
                <p>Makkah, Arab Saudi</p>
            </div>

        </section>

        <section class="guide">

            <h3>✦ Cara menggunakan kompas kiblat</h3>

            <p>
                1. Tekan tombol "Aktifkan Kompas Kiblat".<br>
                2. Izinkan browser mengakses lokasi perangkat.<br>
                3. Sistem mengambil koordinat GPS dan menghitung arah kiblat aktual.<br>
                4. Klik kembali untuk melihat sudut simulasi berikutnya.
            </p>

        </section>

    </main>

    <footer class="footer">
        © {{ date('Y') }} SholatYuk — Temani perjalanan ibadahmu.
    </footer>

    @include('partials.bottomnav')

    <script>
        // Urutan sudut simulasi
        const demoAngles = [340, 270, 150, 90, 34];

        // Indeks untuk mengatur urutan klik
        let currentIndex = 0;

        // Menyimpan data lokasi dan hasil perhitungan
        let userLatitude = null;
        let userLongitude = null;
        let actualQiblaBearing = null;

        // Status untuk mengetahui apakah lokasi sudah berhasil diambil
        let locationReady = false;

        // Elemen halaman
        const locationText = document.getElementById('locationText');
        const degree = document.getElementById('degree');
        const directionValue = document.getElementById('directionValue');
        const coordinateValue = document.getElementById('coordinateValue');
        const message = document.getElementById('message');
        const needle = document.getElementById('needle');
        const activateButton = document.getElementById('activateButton');

        // Menentukan arah mata angin dari sudut
        function getDirection(degree) {

            const directions = [
                'Utara',
                'Timur Laut',
                'Timur',
                'Tenggara',
                'Selatan',
                'Barat Daya',
                'Barat',
                'Barat Laut'
            ];

            return directions[
                Math.round(degree / 45) % 8
            ];
        }

        // Mengambil lokasi GPS dari browser
        function getLocation() {

            // Jika lokasi sudah berhasil diperoleh,
            // klik berikutnya hanya menjalankan simulasi.
            if (locationReady) {
                runSimulation();
                return;
            }

            if (!navigator.geolocation) {
                locationText.textContent = 'GPS tidak didukung';
                message.textContent =
                    'Browser kamu tidak mendukung fitur Geolocation API.';
                return;
            }

            activateButton.disabled = true;
            activateButton.textContent = 'Mendeteksi lokasi...';

            locationText.textContent = 'Sedang mendeteksi lokasi...';

            message.textContent =
                'Mohon izinkan akses lokasi pada browser kamu.';

            // Meminta koordinat GPS perangkat
            navigator.geolocation.getCurrentPosition(

                // Jika lokasi berhasil diperoleh
                async function(position) {

                    userLatitude = position.coords.latitude;
                    userLongitude = position.coords.longitude;

                    try {

                        // Mengirim koordinat GPS ke Laravel Controller
                        const response = await fetch(
                            "{{ route('arah-kiblat.calculate') }}",
                            {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]'
                                    ).content
                                },
                                body: JSON.stringify({
                                    latitude: userLatitude,
                                    longitude: userLongitude
                                })
                            }
                        );

                        const result = await response.json();

                        if (!response.ok) {
                            throw new Error(
                                result.message || 'Gagal menghitung arah kiblat.'
                            );
                        }

                        if (!result.success) {
                            throw new Error('Perhitungan arah kiblat gagal.');
                        }

                        // Menyimpan hasil bearing aktual dari controller
                        actualQiblaBearing = result.qiblaBearing;

                        // Menampilkan koordinat GPS
                        coordinateValue.textContent =
                            userLatitude.toFixed(4) + ', ' +
                            userLongitude.toFixed(4);

                        locationText.textContent = 'Lokasi GPS berhasil ditemukan';

                        // Menandai lokasi sudah berhasil diambil
                        locationReady = true;

                        // Mengaktifkan kembali tombol
                        activateButton.disabled = false;
                        activateButton.textContent = 'Aktifkan Kompas Kiblat';

                        // Menjalankan sudut simulasi pertama
                        runSimulation();

                    } catch (error) {

                        locationText.textContent = 'Gagal memproses lokasi';

                        message.textContent =
                            'Terjadi kesalahan: ' + error.message;

                        activateButton.disabled = false;
                        activateButton.textContent = 'Coba Lagi';
                    }
                },

                // Jika GPS gagal mengambil lokasi
                function(error) {

                    activateButton.disabled = false;
                    activateButton.textContent = 'Coba Lagi';

                    switch (error.code) {

                        case error.PERMISSION_DENIED:
                            locationText.textContent = 'Izin lokasi ditolak';
                            message.textContent =
                                'Silakan izinkan akses lokasi pada pengaturan browser.';
                            break;

                        case error.POSITION_UNAVAILABLE:
                            locationText.textContent = 'Lokasi tidak tersedia';
                            message.textContent =
                                'Perangkat tidak dapat menemukan lokasi saat ini.';
                            break;

                        case error.TIMEOUT:
                            locationText.textContent = 'Waktu deteksi habis';
                            message.textContent =
                                'Pengambilan lokasi terlalu lama. Silakan coba lagi.';
                            break;

                        default:
                            locationText.textContent = 'Gagal mendeteksi lokasi';
                            message.textContent =
                                'Terjadi kesalahan saat mengambil lokasi GPS.';
                    }
                },

                {
                    enableHighAccuracy: true,
                    timeout: 20000,
                    maximumAge: 0
                }
            );
        }

        // Menggerakkan jarum berdasarkan urutan simulasi
        function runSimulation() {

            // Mengambil sudut berdasarkan urutan klik
            const targetAngle = demoAngles[currentIndex];

            // Menampilkan sudut simulasi
            degree.textContent = targetAngle + '°';

            // Menampilkan arah mata angin simulasi
            directionValue.textContent =
                getDirection(targetAngle);

            // Menggerakkan jarum kompas
            needle.style.transform =
                `rotate(${targetAngle}deg)`;

            // Menampilkan informasi simulasi dan bearing aktual
            message.textContent =
                'Sudut simulasi: ' + targetAngle + '° (' +
                getDirection(targetAngle) +
                '). Bearing kiblat aktual berdasarkan GPS: ' +
                actualQiblaBearing + '°.';

            // Pindah ke sudut selanjutnya
            currentIndex =
                (currentIndex + 1) % demoAngles.length;
        }
    </script>

</body>

</html>
