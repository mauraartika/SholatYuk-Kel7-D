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
    function createPopup() {
        if (document.getElementById('prayerPopup')) return;

        const style = document.createElement('style');

        style.textContent = `
            #prayerPopup {
                display: none;
                position: fixed;
                inset: 0;
                z-index: 99999;
                background: rgba(0, 0, 0, .45);
                align-items: center;
                justify-content: center;
                padding: 20px;
            }

            #prayerPopup.show {
                display: flex;
            }

            .prayer-popup-card {
                background: #fff;
                width: 100%;
                max-width: 360px;
                padding: 30px 24px;
                border-radius: 20px;
                text-align: center;
                color: #18251e;
                font-family: inherit;
                box-shadow: 0 10px 40px rgba(0, 0, 0, .15);
            }

            .prayer-popup-icon {
                font-size: 38px;
                margin-bottom: 12px;
            }

            .prayer-popup-card h2 {
                margin: 0 0 10px;
                color: #315c46;
            }

            .prayer-popup-card p {
                color: #68736b;
                font-size: 14px;
                line-height: 1.6;
            }

            #closePrayerPopup {
                background: #315c46;
                color: white;
                border: none;
                border-radius: 30px;
                padding: 12px 28px;
                margin-top: 12px;
                cursor: pointer;
                font: inherit;
                font-weight: 600;
            }
        `;

        document.head.appendChild(style);

        const popup = document.createElement('div');

        popup.id = 'prayerPopup';

        popup.innerHTML = `
            <div class="prayer-popup-card">
                <div class="prayer-popup-icon">☾</div>
                <h2 id="popupPrayerName">Waktu Sholat</h2>
                <p>Waktu sholat telah tiba. Mari tunaikan ibadah sholat.</p>
                <button id="closePrayerPopup" type="button">
                    Tutup
                </button>
            </div>
        `;

        document.body.appendChild(popup);

        document.getElementById('closePrayerPopup')
            .addEventListener('click', function () {
                popup.classList.remove('show');
                stopAudio();
            });
    }

    // Menampilkan popup.
    function showPopup(prayerName) {
        createPopup();

        const title = document.getElementById('popupPrayerName');
        const popup = document.getElementById('prayerPopup');

        if (!title || !popup) return;

        title.textContent = 'Waktu ' + prayerName;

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
