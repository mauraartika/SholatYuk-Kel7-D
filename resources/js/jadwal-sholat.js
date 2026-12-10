document.addEventListener('DOMContentLoaded', function () {
    const getLocationButton = document.getElementById('getLocation');
    const locationName = document.getElementById('locationName');
    const statusMessage = document.getElementById('statusMessage');
    const currentDate = document.getElementById('currentDate');

    if (!getLocationButton || !locationName || !statusMessage) {
        return;
    }

    const LAST_LOCATION_KEY = 'sholatyuk_last_location';

    // Menampilkan tanggal hari ini
    if (currentDate) {
        currentDate.textContent = new Date().toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
    }

    // ===== Izin notifikasi (dialog bawaan browser di pojok kiri atas) =====

    let notifAsked = false;

    // Meminta izin notifikasi satu kali per pemuatan halaman.
    // Hasil: 'granted' | 'denied' | 'default' | 'unsupported'
    async function mintaIzinNotifikasi() {
        if (!('Notification' in window)) return 'unsupported';

        // Sudah pernah dijawab pengguna: jangan tanya lagi.
        if (Notification.permission !== 'default') {
            return Notification.permission;
        }

        if (notifAsked) return Notification.permission;
        notifAsked = true;

        try {
            return await Notification.requestPermission();
        } catch (error) {
            console.error('Gagal meminta izin notifikasi:', error);
            return 'default';
        }
    }

    // ===== Lokasi terakhir =====

    function saveLastLocation(latitude, longitude, name) {
        try {
            localStorage.setItem(
                LAST_LOCATION_KEY,
                JSON.stringify({ latitude, longitude, name })
            );
        } catch (error) {
            console.error('Gagal menyimpan lokasi terakhir:', error);
        }
    }

    function getLastLocation() {
        try {
            const saved = JSON.parse(localStorage.getItem(LAST_LOCATION_KEY));

            if (
                saved &&
                typeof saved.latitude === 'number' &&
                typeof saved.longitude === 'number'
            ) {
                return saved;
            }
        } catch (error) {
            console.error('Data lokasi terakhir tidak valid:', error);
        }

        return null;
    }

    // Mengembalikan 'granted' | 'denied' | 'prompt' | 'unknown'
    async function getLocationPermissionState() {
        try {
            if (!navigator.permissions) return 'unknown';
            const status = await navigator.permissions.query({ name: 'geolocation' });
            return status.state;
        } catch (error) {
            return 'unknown';
        }
    }

    // ===== Popup notifikasi lokasi =====

    function showLocationPopup({
        title,
        message,
        showRetry = true,
        retryLabel = 'Coba Lagi',
        closeLabel = null,
        // Dipanggil saat popup ditutup (bukan lewat tombol coba lagi).
        // Default: lanjut meminta izin notifikasi.
        onClose = mintaIzinNotifikasi
    }) {
        document.getElementById('locationPopup')?.remove();

        if (!document.getElementById('locationPopupStyle')) {
            const style = document.createElement('style');
            style.id = 'locationPopupStyle';
            style.textContent = `
                #locationPopup {
                    position: fixed;
                    inset: 0;
                    z-index: 99999;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 20px;
                    background: rgba(10, 25, 18, .6);
                    backdrop-filter: blur(4px);
                    opacity: 0;
                    transition: opacity .25s ease;
                }
                #locationPopup.show { opacity: 1; }

                .lokasi-card {
                    width: 100%;
                    max-width: 360px;
                    padding: 34px 26px 26px;
                    border-radius: 28px;
                    background: #fff;
                    text-align: center;
                    font-family: var(--sans, 'DM Sans', Arial, sans-serif);
                    box-shadow: 0 30px 70px rgba(0, 0, 0, .35);
                    transform: translateY(20px) scale(.96);
                    transition: transform .3s cubic-bezier(.2, .9, .3, 1.2);
                    position: relative;
                    overflow: hidden;
                }
                #locationPopup.show .lokasi-card { transform: none; }

                .lokasi-card::before {
                    content: '';
                    position: absolute;
                    top: 0; left: 0; right: 0;
                    height: 5px;
                    background: linear-gradient(135deg, #315c46, #214633);
                }

                .lokasi-icon {
                    position: relative;
                    width: 76px;
                    height: 76px;
                    margin: 0 auto 18px;
                    border-radius: 50%;
                    display: grid;
                    place-items: center;
                    background: #e8eee7;
                    color: #315c46;
                }
                .lokasi-icon::after {
                    content: '';
                    position: absolute;
                    inset: 0;
                    border-radius: 50%;
                    border: 2px solid #315c46;
                    opacity: .35;
                    animation: lokasiPulse 2s ease-out infinite;
                }
                @keyframes lokasiPulse {
                    0%   { transform: scale(1);   opacity: .35; }
                    100% { transform: scale(1.6); opacity: 0; }
                }

                .lokasi-card h2 {
                    margin: 0 0 10px;
                    font: 600 24px/1.25 var(--serif, 'Playfair Display', Georgia, serif);
                    color: #315c46;
                }
                .lokasi-card p {
                    margin: 0 0 24px;
                    color: #68736b;
                    font-size: 14px;
                    line-height: 1.7;
                }

                .lokasi-actions { display: grid; gap: 10px; }
                .lokasi-btn {
                    width: 100%;
                    padding: 14px 24px;
                    border-radius: 30px;
                    font: 700 14px var(--sans, 'DM Sans', Arial, sans-serif);
                    cursor: pointer;
                    transition: transform .15s ease, background .2s ease;
                }
                .lokasi-btn:active { transform: scale(.97); }
                .lokasi-btn.primary {
                    border: none;
                    color: #fff;
                    background: linear-gradient(135deg, #315c46, #214633);
                    box-shadow: 0 8px 20px rgba(49, 92, 70, .3);
                }
                .lokasi-btn.ghost {
                    border: 1px solid #e4e7df;
                    color: #315c46;
                    background: #fff;
                }
                .lokasi-btn.ghost:hover { background: #e8eee7; }

                @media (prefers-reduced-motion: reduce) {
                    #locationPopup, .lokasi-card { transition: none; }
                    .lokasi-icon::after { animation: none; }
                }
            `;
            document.head.appendChild(style);
        }

        const popup = document.createElement('div');
        popup.id = 'locationPopup';
        popup.innerHTML = `
            <div class="lokasi-card" role="dialog" aria-modal="true" aria-labelledby="lokasiTitle">
                <div class="lokasi-icon" aria-hidden="true">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/>
                        <circle cx="12" cy="9.5" r="2.5"/>
                    </svg>
                </div>
                <h2 id="lokasiTitle"></h2>
                <p id="lokasiMessage"></p>
                <div class="lokasi-actions">
                    ${showRetry ? `<button type="button" class="lokasi-btn primary" id="lokasiRetry">${retryLabel}</button>` : ''}
                    <button type="button" class="lokasi-btn ${showRetry ? 'ghost' : 'primary'}" id="lokasiClose">
                        ${closeLabel || (showRetry ? 'Tutup' : 'Mengerti')}
                    </button>
                </div>
            </div>
        `;

        // textContent supaya aman dari injeksi HTML
        popup.querySelector('#lokasiTitle').textContent = title;
        popup.querySelector('#lokasiMessage').textContent = message;

        document.body.appendChild(popup);

        let closed = false;

        const close = (viaRetry = false) => {
            if (closed) return;
            closed = true;

            popup.classList.remove('show');
            document.removeEventListener('keydown', onKey);
            setTimeout(() => popup.remove(), 250);

            // Tutup biasa: lanjut ke dialog izin notifikasi.
            // Lewat "coba lagi": alur GPS yang akan melanjutkan sendiri.
            if (!viaRetry && typeof onClose === 'function') {
                onClose();
            }
        };
        const onKey = (e) => e.key === 'Escape' && close();

        popup.querySelector('#lokasiClose').addEventListener('click', () => close());
        popup.querySelector('#lokasiRetry')?.addEventListener('click', () => {
            close(true);
            getLocationButton.click();
        });
        popup.addEventListener('click', (e) => e.target === popup && close());
        document.addEventListener('keydown', onKey);

        requestAnimationFrame(() => popup.classList.add('show'));
        (popup.querySelector('#lokasiRetry') || popup.querySelector('#lokasiClose')).focus();
    }

    // ===== Jadwal sholat =====

    // Mengambil jadwal sholat hari ini. Mengembalikan true jika berhasil.
    async function getPrayerTimes(latitude, longitude) {
        try {
            statusMessage.textContent = 'Sedang mengambil jadwal sholat...';

            const response = await fetch(
                `https://api.aladhan.com/v1/timings?latitude=${latitude}&longitude=${longitude}&method=20&school=0`
            );

            if (!response.ok) {
                throw new Error('Gagal mengambil data jadwal.');
            }

            const result = await response.json();

            if (result.code !== 200) {
                throw new Error('Jadwal tidak tersedia.');
            }

            const timings = result.data.timings;

            // Simpan tanggal lokal saat jadwal diperoleh.
            const now = new Date();
            const scheduleDate = [
                now.getFullYear(),
                String(now.getMonth() + 1).padStart(2, '0'),
                String(now.getDate()).padStart(2, '0')
            ].join('-');

            const schedule = {
                date: scheduleDate,
                Fajr: timings.Fajr.split(' ')[0],
                Dhuhr: timings.Dhuhr.split(' ')[0],
                Asr: timings.Asr.split(' ')[0],
                Maghrib: timings.Maghrib.split(' ')[0],
                Isha: timings.Isha.split(' ')[0]
            };

            localStorage.setItem(
                'sholatyuk_prayer_times',
                JSON.stringify(schedule)
            );

            document.getElementById('fajr').textContent = schedule.Fajr;
            document.getElementById('dhuhr').textContent = schedule.Dhuhr;
            document.getElementById('asr').textContent = schedule.Asr;
            document.getElementById('maghrib').textContent = schedule.Maghrib;
            document.getElementById('isha').textContent = schedule.Isha;

            return true;

        } catch (error) {
            console.error(error);
            statusMessage.textContent = 'Gagal mengambil jadwal sholat. Silakan coba lagi.';
            return false;
        }
    }

    // Alternate flow: pakai lokasi terakhir yang tersimpan.
    // `reason` menjelaskan kenapa lokasi terakhir dipakai.
    // `popup: false` dipakai saat halaman baru dibuka (tanpa popup).
    async function useLastLocation(reason, { popup = true } = {}) {
        const last = getLastLocation();

        if (!last) {
            statusMessage.textContent =
                reason + ' Belum ada lokasi tersimpan, aktifkan GPS lalu tekan tombol lokasi.';

            if (popup) {
                showLocationPopup({
                    title: 'Lokasi tidak tersedia',
                    message: reason + ' Aktifkan GPS atau izinkan akses lokasi di browser, lalu coba lagi.'
                });
            } else {
                mintaIzinNotifikasi();
            }
            return false;
        }

        locationName.textContent = last.name + ' (lokasi terakhir)';

        // Jadwal tetap diambil untuk tanggal HARI INI, hanya koordinatnya yang lama.
        const success = await getPrayerTimes(last.latitude, last.longitude);

        if (success) {
            statusMessage.textContent =
                reason + ' Jadwal memakai lokasi terakhir yang tersimpan.';

            if (popup) {
                showLocationPopup({
                    title: 'Memakai lokasi terakhir',
                    message: reason + ' Jadwal sholat ditampilkan berdasarkan lokasi terakhir yang tersimpan.'
                });
            }
        } else if (popup) {
            // Jadwal gagal dimuat dan tidak ada popup lokasi: tetap lanjut ke izin notifikasi.
            mintaIzinNotifikasi();
        }

        return success;
    }

    // ===== Tombol GPS =====

    getLocationButton.addEventListener('click', function () {
        if (!navigator.geolocation) {
            useLastLocation('Browser tidak mendukung fitur lokasi.')
                .finally(() => { getLocationButton.disabled = false; });
            return;
        }

        statusMessage.textContent = 'Sedang mengambil lokasi...';
        getLocationButton.disabled = true;

        navigator.geolocation.getCurrentPosition(
            async function (position) {
                const latitude = position.coords.latitude;
                const longitude = position.coords.longitude;
                const name = `Lokasi terdeteksi (${latitude.toFixed(4)}, ${longitude.toFixed(4)})`;

                locationName.textContent = name;

                const success = await getPrayerTimes(latitude, longitude);

                if (success) {
                    // Simpan hanya jika jadwal berhasil diambil.
                    saveLastLocation(latitude, longitude, name);
                    statusMessage.textContent = 'Jadwal sholat berhasil dimuat!';
                }

                getLocationButton.disabled = false;

                // Lokasi beres: lanjut meminta izin notifikasi.
                mintaIzinNotifikasi();
            },

            async function (error) {
                let reason;

                if (error.code === error.PERMISSION_DENIED) {
                    reason = 'Izin lokasi ditolak.';
                } else if (error.code === error.POSITION_UNAVAILABLE) {
                    reason = 'Lokasi tidak tersedia.';
                } else {
                    reason = 'Gagal mengambil lokasi.';
                }

                // Popup di dalam useLastLocation akan meminta izin notifikasi saat ditutup.
                await useLastLocation(reason);

                getLocationButton.disabled = false;
            },

            {
                enableHighAccuracy: true,
                timeout: 15000,
                maximumAge: 0
            }
        );
    });

    // ===== Saat halaman dibuka =====
    (async function init() {
        const permission = await getLocationPermissionState();
        const last = getLastLocation();

        // 1. Izin sudah diberikan: ambil lokasi terbaru secara otomatis (tanpa popup).
        //    Kalau GPS gagal, otomatis jatuh ke lokasi terakhir.
        //    Setelah selesai, izin notifikasi diminta dari handler tombol.
        if (permission === 'granted') {
            getLocationButton.click();
            return;
        }

        // 2. Izin belum granted, tapi ada lokasi tersimpan: tampilkan jadwal dulu
        //    agar halaman tidak kosong, lalu lanjut ke popup di bawah.
        if (last) {
            useLastLocation('Menampilkan jadwal berdasarkan lokasi terakhir.', { popup: false });
        }

        // 3. Izin diblokir: dialog browser tidak akan muncul lagi,
        //    jadi pengguna perlu diberi petunjuk membuka blokir manual.
        if (permission === 'denied') {
            showLocationPopup({
                title: 'Akses lokasi diblokir',
                message: 'Klik ikon di sebelah kiri alamat situs, ubah izin Lokasi menjadi "Izinkan", lalu muat ulang halaman.',
                showRetry: false,
                closeLabel: 'Mengerti'
            });
            return;
        }

        // 4. Belum pernah ditanya: jelaskan dulu kenapa lokasi dibutuhkan.
        showLocationPopup({
            title: 'Izinkan akses lokasi',
            message: 'SholatYuk memakai lokasimu untuk menghitung jadwal sholat yang akurat di tempatmu. Lokasi hanya disimpan di perangkat ini.',
            retryLabel: 'Izinkan Lokasi',
            closeLabel: 'Nanti Saja'
        });
    })();
});
