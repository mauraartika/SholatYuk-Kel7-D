(function () {
    const ENABLED_KEY = 'sholatyuk_notif_enabled';
    const TIMES_KEY = 'sholatyuk_prayer_times';
    const FIRED_KEY = 'sholatyuk_notif_fired';

    const CHECK_INTERVAL = 15000;
    const ALLOWED_DELAY_MINUTES = 1;

    const PREFERENCES_URL = '/api/notifikasi/preferences';
    const AUDIO_URL = '/api/suara-adzan';

    let timer = null;
    let currentAudio = null;

    // Mencegah pemeriksaan waktu yang sama berjalan bersamaan.
    const processingPrayers = new Set();

    const prayers = {
        Fajr: 'Subuh',
        Dhuhr: 'Dzuhur',
        Asr: 'Ashar',
        Maghrib: 'Maghrib',
        Isha: 'Isya'
    };

    // Menghasilkan tanggal lokal YYYY-MM-DD.
    function getLocalDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    function getSavedSchedule() {
        try {
            const savedTimes = localStorage.getItem(TIMES_KEY);

            if (!savedTimes) return null;

            const schedule = JSON.parse(savedTimes);

            if (!schedule || typeof schedule !== 'object') {
                return null;
            }

            // Ambil tanggal lokal hari ini.
            const today = getLocalDate(new Date());

            // Tolak jadwal yang berasal dari tanggal berbeda
            // atau jadwal lama yang belum memiliki metadata tanggal.
            if (schedule.date !== today) {
                console.warn(
                    'Jadwal sholat sudah kedaluwarsa. Silakan perbarui jadwal melalui GPS.'
                );
                return null;
            }

            return schedule;

        } catch (error) {
            console.error('Data jadwal sholat tidak valid:', error);
            return null;
        }
    }

    // Membaca notifikasi yang sudah diproses.
    function getFiredNotifications() {
        try {
            const saved = localStorage.getItem(FIRED_KEY);

            if (!saved) return {};

            const parsed = JSON.parse(saved);

            if (
                !parsed ||
                typeof parsed !== 'object' ||
                Array.isArray(parsed)
            ) {
                return {};
            }

            return parsed;
        } catch (error) {
            console.error('Data penanda notifikasi tidak valid:', error);
            return {};
        }
    }

    // Mengambil preferensi pengguna dari database.
    async function getUserPreferences() {
        const response = await fetch(PREFERENCES_URL, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json'
            }
        });

        if (!response.ok) {
            throw new Error(
                `Gagal membaca preferensi pengguna: HTTP ${response.status}`
            );
        }

        return await response.json();
    }

    // Mengambil audio yang dipilih pengguna.
    async function getSelectedAudio() {
        const response = await fetch(AUDIO_URL, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json'
            }
        });

        if (!response.ok) {
            throw new Error(
                `Gagal mengambil audio adzan: HTTP ${response.status}`
            );
        }

        const sounds = await response.json();

        if (!Array.isArray(sounds)) {
            throw new Error('Format daftar audio tidak valid.');
        }

        const selectedAudio = sounds.find(sound =>
            sound.is_selected === true &&
            sound.status === 'aktif' &&
            typeof sound.file_audio === 'string' &&
            sound.file_audio.length > 0
        );

        return selectedAudio || null;
    }

    // Menghentikan audio yang sedang diputar.
    function stopAudio() {
        if (currentAudio) {
            currentAudio.pause();
            currentAudio.currentTime = 0;
            currentAudio = null;
        }
    }

    // Memutar audio adzan pilihan pengguna.
    async function playSelectedAdzan() {
        try {
            const selectedAudio = await getSelectedAudio();

            if (!selectedAudio) {
                console.warn('Tidak ada audio adzan aktif yang dipilih.');
                return;
            }

            // Hentikan audio sebelumnya jika masih berjalan.
            stopAudio();

            const audio = new Audio(selectedAudio.file_audio);

            audio.preload = 'auto';

            currentAudio = audio;

            audio.addEventListener('ended', function () {
                if (currentAudio === audio) {
                    currentAudio = null;
                }
            });

            await audio.play();

            console.log(
                'Memutar audio adzan:',
                selectedAudio.nama_suara
            );

        } catch (error) {
            console.error(
                'Audio adzan gagal diputar:',
                error
            );

            if (error.name === 'NotAllowedError') {
                console.warn(
                    'Browser memblokir autoplay. ' +
                    'Pengguna perlu berinteraksi dengan halaman terlebih dahulu.'
                );
            }
        }
    }

    // Membuat tampilan popup.
        // Membuat tampilan popup.
    function createPopup() {
        if (document.getElementById('prayerPopup')) return;

        const style = document.createElement('style');

        style.textContent = `
            #prayerPopup {
                display: none;
                position: fixed;
                inset: 0;
                z-index: 99999;
                background: rgba(10, 25, 18, .6);
                backdrop-filter: blur(4px);
                align-items: center;
                justify-content: center;
                padding: 20px;
            }

            #prayerPopup.show {
                display: flex;
            }

            .prayer-popup-card {
                width: 100%;
                max-width: 360px;
                border-radius: 28px;
                overflow: hidden;
                background: #fff;
                text-align: center;
                color: #18251e;
                font-family: var(--sans, 'DM Sans', Arial, sans-serif);
                box-shadow: 0 30px 70px rgba(0, 0, 0, .4);
                animation: prayerMasuk .5s cubic-bezier(.2, .8, .2, 1);
            }

            /* ===== Bagian atas (hero hijau) ===== */
            .prayer-hero {
                position: relative;
                padding: 38px 24px 64px;
                color: #fff;
                background:
                    radial-gradient(circle at 85% -10%, #6f9a78, transparent 55%),
                    linear-gradient(135deg, #17352a, #315c46);
            }

            /* Siluet masjid di dasar hero */
            .prayer-hero::after {
                content: '';
                position: absolute;
                left: 0;
                right: 0;
                bottom: 0;
                height: 90px;
                opacity: .14;
                pointer-events: none;
                background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 160'%3E%3Cg fill='%23ffffff'%3E%3Crect y='120' width='400' height='40'/%3E%3Cpath d='M120 120A80 80 0 0 1 280 120Z'/%3E%3Crect x='198' y='20' width='4' height='20'/%3E%3Cpath d='M20 120A30 30 0 0 1 80 120ZM320 120A30 30 0 0 1 380 120Z'/%3E%3Crect x='92' y='45' width='14' height='80'/%3E%3Cpath d='M92 45L99 22L106 45Z'/%3E%3Crect x='294' y='45' width='14' height='80'/%3E%3Cpath d='M294 45L301 22L308 45Z'/%3E%3C/g%3E%3C/svg%3E") center bottom / 100% auto no-repeat;
            }

            .prayer-eyebrow {
                position: relative;
                z-index: 1;
                font-size: 10px;
                font-weight: 700;
                letter-spacing: 2.5px;
                text-transform: uppercase;
                color: #f2d58a;
                opacity: .9;
                margin-bottom: 22px;
            }

            .prayer-moon {
                position: relative;
                z-index: 1;
                width: 84px;
                height: 84px;
                margin: 0 auto;
                border-radius: 50%;
                display: grid;
                place-items: center;
                font-size: 42px;
                line-height: 1;
                color: #f2d58a;
                background: rgba(255, 255, 255, .08);
                border: 1px solid rgba(242, 213, 138, .45);
                box-shadow: 0 0 40px rgba(242, 213, 138, .25);
                animation: prayerMelayang 5s ease-in-out infinite;
            }

            /* Cincin berdenyut di sekitar bulan */
            .prayer-moon::before {
                content: '';
                position: absolute;
                inset: -1px;
                border-radius: 50%;
                border: 1px solid rgba(242, 213, 138, .6);
                animation: prayerGelombang 3s ease-out infinite;
            }

            .prayer-star {
                position: absolute;
                z-index: 1;
                color: #f2d58a;
                pointer-events: none;
                animation: prayerKedip 3.5s ease-in-out infinite;
            }
            .prayer-star.s1 { top: 22px; left: 28px; font-size: 14px; }
            .prayer-star.s2 { top: 46px; right: 32px; font-size: 20px; animation-delay: -1.2s; animation-duration: 4.5s; }
            .prayer-star.s3 { top: 110px; left: 22px; font-size: 12px; animation-delay: -2.2s; }
            .prayer-star.s4 { top: 100px; right: 24px; font-size: 11px; animation-delay: -.6s; animation-duration: 5s; }

            /* ===== Bagian bawah (putih) ===== */
            .prayer-body {
                position: relative;
                z-index: 2;
                margin-top: -28px;
                padding: 30px 26px 28px;
                border-radius: 28px 28px 0 0;
                background: #fff;
            }

            .prayer-popup-card h2 {
                margin: 0 0 12px;
                font: 600 30px/1.2 var(--serif, 'Playfair Display', Georgia, serif);
                color: #315c46;
            }

            .prayer-time-chip {
                display: inline-block;
                padding: 6px 16px;
                margin-bottom: 14px;
                border: 1.5px solid #d9a93f;
                border-radius: 30px;
                background: #fff9e8;
                color: #18251e;
                font-size: 13px;
                font-weight: 700;
                font-variant-numeric: tabular-nums;
                letter-spacing: .5px;
            }

            .prayer-time-chip:empty {
                display: none;
}

            .prayer-popup-card p {
                margin: 0 0 22px;
                color: #68736b;
                font-size: 14px;
                line-height: 1.7;
            }

            #closePrayerPopup {
                width: 100%;
                padding: 15px 28px;
                border: none;
                border-radius: 30px;
                background: linear-gradient(135deg, #315c46, #214633);
                color: #fff;
                font: inherit;
                font-weight: 700;
                font-size: 15px;
                cursor: pointer;
                box-shadow: 0 8px 20px rgba(49, 92, 70, .3);
                transition: transform .15s ease, box-shadow .15s ease;
            }
            #closePrayerPopup:hover {
                transform: translateY(-1px);
                box-shadow: 0 12px 26px rgba(49, 92, 70, .38);
            }
            #closePrayerPopup:active {
                transform: translateY(0);
            }

            @keyframes prayerMasuk {
                from { opacity: 0; transform: translateY(24px) scale(.95); }
                to   { opacity: 1; transform: none; }
            }
            @keyframes prayerMelayang {
                0%, 100% { transform: translateY(-5px); }
                50%      { transform: translateY(5px); }
            }
            @keyframes prayerGelombang {
                0%   { transform: scale(1);   opacity: .7; }
                100% { transform: scale(1.7); opacity: 0; }
            }
            @keyframes prayerKedip {
                0%, 100% { opacity: .35; transform: scale(.85); }
                50%      { opacity: 1;   transform: scale(1.1); }
            }

            @media (prefers-reduced-motion: reduce) {
                .prayer-popup-card,
                .prayer-moon,
                .prayer-moon::before,
                .prayer-star { animation: none; }
            }
        `;

        document.head.appendChild(style);

        const popup = document.createElement('div');

        popup.id = 'prayerPopup';

        popup.innerHTML = `
            <div class="prayer-popup-card" role="dialog" aria-modal="true" aria-labelledby="popupPrayerName">
                <div class="prayer-hero">
                    <span class="prayer-star s1" aria-hidden="true">✦</span>
                    <span class="prayer-star s2" aria-hidden="true">✦</span>
                    <span class="prayer-star s3" aria-hidden="true">✧</span>
                    <span class="prayer-star s4" aria-hidden="true">✦</span>

                    <div class="prayer-eyebrow">Waktu Ibadah</div>
                    <div class="prayer-moon" aria-hidden="true">☾</div>
                </div>

                <div class="prayer-body">
                    <h2 id="popupPrayerName">Waktu Sholat</h2>
                    <div class="prayer-time-chip" id="popupPrayerTime"></div>
                    <p>Waktu sholat telah tiba. Mari tunaikan ibadah sholat.</p>
                    <button id="closePrayerPopup" type="button">
                        Tutup
                    </button>
                </div>
            </div>
        `;

        document.body.appendChild(popup);

        const tutup = function () {
            popup.classList.remove('show');
            stopAudio();
        };

        document.getElementById('closePrayerPopup')
            .addEventListener('click', tutup);

        // Klik area gelap di luar kartu juga menutup popup.
        popup.addEventListener('click', function (e) {
            if (e.target === popup) tutup();
        });
    }

    // Menampilkan popup.
    function showPopup(prayerName) {
        createPopup();

        const title = document.getElementById('popupPrayerName');
        const time = document.getElementById('popupPrayerTime');
        const popup = document.getElementById('prayerPopup');

        if (!title || !popup) return;

        title.textContent = 'Waktu ' + prayerName;

        if (time) {
            const now = new Date();
            time.textContent =
                String(now.getHours()).padStart(2, '0') + ':' +
                String(now.getMinutes()).padStart(2, '0');
        }

        popup.classList.add('show');
    }

    // Memproses notifikasi ketika waktu sholat tiba.
    async function processPrayerTime(
        prayerKey,
        prayerName,
        firedId
    ) {
        if (processingPrayers.has(firedId)) return;

        processingPrayers.add(firedId);

        try {
            // Baca preferensi terbaru dari database.
            const preferences = await getUserPreferences();

            // Jika DND aktif, jangan tampilkan popup atau audio.
            if (preferences.dnd === true) {
                console.log(
                    'Notifikasi dilewati karena DND aktif:',
                    prayerName
                );

                markAsFired(firedId);
                return;
            }

            // Tandai agar tidak diproses berulang.
            markAsFired(firedId);

            // Tampilkan popup.
            showPopup(prayerName);

            // Audio hanya diputar jika diizinkan pengguna.
            if (preferences.notif_adzan_aktif === true) {
                await playSelectedAdzan();
            } else {
                console.log(
                    'Audio adzan dinonaktifkan oleh pengguna.'
                );
            }

        } catch (error) {
            console.error(
                `Gagal memproses notifikasi ${prayerName}:`,
                error
            );
        } finally {
            processingPrayers.delete(firedId);
        }
    }

    // Menyimpan penanda notifikasi yang sudah diproses.
    function markAsFired(firedId) {
        const fired = getFiredNotifications();

        fired[firedId] = true;

        // Hapus penanda tanggal lama agar localStorage tidak terus membesar.
        const today = getLocalDate(new Date());

        Object.keys(fired).forEach(key => {
            if (!key.startsWith(today + '_')) {
                delete fired[key];
            }
        });

        localStorage.setItem(
            FIRED_KEY,
            JSON.stringify(fired)
        );
    }

    // Memeriksa jadwal sholat.
    function checkPrayerTime() {
        try {
            if (localStorage.getItem(ENABLED_KEY) !== '1') {
                return;
            }

            const schedule = getSavedSchedule();

            if (!schedule) return;

            const now = new Date();
            const today = getLocalDate(now);

            const currentMinutes =
                now.getHours() * 60 + now.getMinutes();

            const fired = getFiredNotifications();

            Object.entries(prayers).forEach(([key, prayerName]) => {
                const prayerTime = schedule[key];

                if (
                    typeof prayerTime !== 'string' ||
                    !/^(?:[01]\d|2[0-3]):[0-5]\d$/.test(prayerTime)
                ) {
                    return;
                }

                const [hour, minute] = prayerTime.split(':').map(Number);

                const prayerMinutes = hour * 60 + minute;

                const difference = currentMinutes - prayerMinutes;

                // Hanya proses pada menit jadwal atau maksimal
                // satu menit setelahnya.
                if (
                    difference < 0 ||
                    difference > ALLOWED_DELAY_MINUTES
                ) {
                    return;
                }

                const firedId = `${today}_${key}`;

                if (fired[firedId]) return;

                processPrayerTime(
                    key,
                    prayerName,
                    firedId
                );
            });

        } catch (error) {
            console.error(
                'Terjadi kesalahan pemeriksaan waktu sholat:',
                error
            );
        }
    }

    // Menjalankan pemeriksaan berkala.
    function start() {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }

        createPopup();

        checkPrayerTime();

        timer = setInterval(
            checkPrayerTime,
            CHECK_INTERVAL
        );
    }

    // Antarmuka untuk halaman pengaturan notifikasi.
    window.PrayerNotif = {
        enableSystem: async function () {
            start();

            // Popup dan audio berjalan selama halaman aktif.
            // Belum merupakan notifikasi sistem/browser.
            return 'unsupported';
        },

        close: function () {
            if (timer) {
                clearInterval(timer);
                timer = null;
            }

            const popup = document.getElementById('prayerPopup');

            if (popup) {
                popup.classList.remove('show');
            }

            stopAudio();
        }
    };

    // Jalankan otomatis jika notifikasi sebelumnya aktif.
    document.addEventListener('DOMContentLoaded', function () {
        if (localStorage.getItem(ENABLED_KEY) === '1') {
            start();
        }
    });

})();
