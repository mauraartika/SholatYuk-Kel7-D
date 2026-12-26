(() => {
    'use strict';

    if (window.__sunnahReminderStarted) return;

    window.__sunnahReminderStarted = true;

    const csrf =
        document.currentScript?.dataset.csrf ||
        document.querySelector('meta[name="csrf-token"]')?.content;

    const base = '/api/sunnah-personal';

    let loading = false;

    const queue = [];

    function showNext() {

        if (
            !queue.length ||
            document.getElementById('sunnah-reminder-pop')
        ) return;

        const item = queue.shift();

        const popup = document.createElement('aside');

        popup.id = 'sunnah-reminder-pop';

        popup.setAttribute('role', 'status');

        popup.setAttribute('aria-live', 'polite');

        const mobile = window.matchMedia(
            '(max-width: 768px)'
        ).matches;

        popup.style.cssText = `
            position: fixed;
            right: 20px;
            bottom: ${mobile ? '90px' : '24px'};
            width: min(340px, calc(100vw - 40px));
            box-sizing: border-box;
            background: #ffffff;
            color: #18251e;
            padding: 18px;
            border: 1px solid #dce4db;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.16);
            font-family: system-ui, sans-serif;
            z-index: 99999;
        `;

        // Header notifikasi.
        const header = document.createElement('div');

        header.style.cssText = `
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 12px;
            margin-bottom: 14px;
            border-bottom: 1px solid #e8eee7;
        `;

        const icon = document.createElement('div');

        icon.textContent = '🔔';

        icon.style.cssText = `
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e8eee7;
            border-radius: 10px;
            font-size: 19px;
            flex-shrink: 0;
        `;

        // Identitas aplikasi.
        const brand = document.createElement('div');

        brand.style.flex = '1';

        const brandName = document.createElement('strong');

        brandName.textContent = 'SholatYuk';

        brandName.style.cssText = `
            display: block;
            font-size: 14px;
            color: #365746;
        `;

        const subtitle = document.createElement('span');

        subtitle.textContent =
            'Pengingat pribadi · Sekarang';

        subtitle.style.cssText = `
            font-size: 11px;
            color: #68736b;
        `;

        brand.append(brandName, subtitle);

        // Tombol tutup.
        const close = document.createElement('button');

        close.type = 'button';

        close.textContent = '×';

        close.setAttribute(
            'aria-label',
            'Tutup pengingat'
        );

        close.style.cssText = `
            background: transparent;
            border: none;
            color: #68736b;
            font-size: 25px;
            cursor: pointer;
            padding: 0 5px;
        `;

        close.onclick = () => {

            popup.remove();

            showNext();

        };

        header.append(icon, brand, close);

        // Judul pengingat sholat.
        const title = document.createElement('h3');

        const nama = String(
            item.nama || 'Sholat Sunnah'
        );

        const namaSholat = /^sholat\s/i.test(nama)
            ? nama
            : 'Sholat ' + nama;

        title.textContent =
            'Waktunya ' + namaSholat;

        title.style.cssText = `
            margin: 0 0 8px;
            font-size: 17px;
            color: #18251e;
            font-weight: 700;
        `;

        // Isi pesan reminder.
        const text = document.createElement('p');

        text.textContent =
            'Jadwal ibadah sunnahmu pukul ' +
            item.jam +
            ' WIB. Yuk, jaga konsistensi ibadahmu!';

        text.style.cssText = `
            margin: 0 0 16px;
            font-size: 13px;
            line-height: 1.6;
            color: #68736b;
        `;

        // Tombol menuju halaman sunnah.
        const link = document.createElement('a');

        link.href = '/sholat-sunnah';

        link.textContent = 'Lihat ibadah';

        link.style.cssText = `
            display: block;
            text-align: center;
            background: #365746;
            color: white;
            border-radius: 9px;
            padding: 11px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        `;

        popup.append(
            header,
            title,
            text,
            link
        );

        document.body.append(popup);
    }

    function showSummary(data) {

        const count = document.querySelector(
            '[data-sunnah-summary]'
        );

        const next = document.querySelector(
            '[data-sunnah-next]'
        );

        if (count) {

            count.textContent =
                '☾ ' +
                data.selesai +
                '/' +
                data.total;

        }

        if (next) {

            next.textContent = data.mode_libur

                ? 'Mode Libur aktif'

                : data.next

                    ? 'Berikutnya: ' +
                      data.next.nama +
                      ' · ' +
                      data.next.jam +
                      ' WIB'

                    : data.total

                        ? 'Tidak ada reminder berikutnya'

                        : 'Pilih rutinitas sunnahmu';

        }
    }

    async function refresh() {

        // Jangan menjalankan request ganda.
        // Reminder internal hanya diperiksa
        // ketika halaman sedang aktif.
        if (
            loading ||
            document.visibilityState !== 'visible'
        ) return;

        loading = true;

        try {

            // Prioritaskan pemeriksaan reminder
            // agar pop-up lebih cepat muncul.
            if (csrf) {

                const reminderResponse = await fetch(
                    base + '/reminder',
                    {
                        method: 'POST',
                        cache: 'no-store',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrf
                        }
                    }
                );

                if (reminderResponse.ok) {

                    const data =
                        await reminderResponse.json();

                    queue.push(
                        ...(data.data || [])
                    );

                    showNext();

                }
            }

            // Perbarui ringkasan setelah
            // pemeriksaan reminder selesai.
            const response = await fetch(
                base + '/ringkasan',
                {
                    method: 'GET',
                    headers: {
                        Accept: 'application/json'
                    },
                    cache: 'no-store'
                }
            );

            if (response.ok) {

                const data = await response.json();

                showSummary(data);

            }

        } catch (error) {

            // Jangan mengganggu UC lain
            // ketika terjadi gangguan koneksi.

            console.warn(
                'Reminder sunnah gagal:',
                error.message
            );

        } finally {

            loading = false;

        }
    }

    document.addEventListener(
        'visibilitychange',
        refresh
    );

    window.addEventListener(
        'sunnah:changed',
        refresh
    );

    // Pemeriksaan saat halaman pertama dibuka.

    refresh();

    function scheduleRefresh() {

        // Interval pengecekan 10 detik.
        const interval = 10000;

        // Selaraskan pengecekan dengan detik
        // 00, 10, 20, 30, 40, dan 50.
        const delay =
            interval -
            (Date.now() % interval) +
            200;

        setTimeout(() => {

            refresh();

            scheduleRefresh();

        }, delay);

    }

    scheduleRefresh();

})();
