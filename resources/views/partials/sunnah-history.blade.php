<style>
    #snHistory {
        padding-top: 0;
    }

    #snHistory .history-navigation {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin: 18px 0;
    }

    #snHistory .history-navigation input {
        padding: 11px 14px;
        border: 1px solid #e4e7df;
        border-radius: 10px;
        background: white;
        color: #365746;
        font-weight: 600;
    }

    #snHistory .history-list {
        display: grid;
        gap: 12px;
    }

    #snHistory .history-item {
        display: flex;
        align-items: center;
        gap: 14px;
        background: white;
        border: 1px solid #e4e7df;
        border-radius: 14px;
        padding: 18px;
    }

    #snHistory .history-icon {
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #e8eee7;
        color: #365746;
        font-size: 19px;
        font-weight: bold;
    }

    #snHistory .history-info {
        flex: 1;
    }

    #snHistory .history-info h3 {
        margin: 0 0 5px;
        font-size: 16px;
    }

    #snHistory .history-info p {
        margin: 0;
        font-size: 13px;
        color: #68736b;
    }

    #snHistory .history-badge {
        padding: 7px 12px;
        border-radius: 8px;
        background: #e8eee7;
        color: #365746;
        font-size: 12px;
        font-weight: 600;
    }

    #snHistory .history-empty {
        padding: 30px 18px;
        text-align: center;
        background: white;
        border: 1px dashed #d5dcd4;
        border-radius: 14px;
        color: #68736b;
    }

    #snHistory .history-count {
        color: #365746;
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 14px;
    }
</style>

<section class="sn" id="snHistory">

    <div class="heading" style="margin-top: 0;">
        <h2>Riwayat Sholat Sunnah</h2>
    </div>

    <p>
        Lihat kembali catatan sholat sunnah
        yang telah kamu kerjakan.
    </p>

    <div class="history-navigation">

        <button
            type="button"
            class="secondary"
            id="snHistoryPrev"
            aria-label="Hari sebelumnya">
            ←
        </button>

        <input
            type="date"
            id="snHistoryDate"
            aria-label="Tanggal riwayat">

        <button
            type="button"
            class="secondary"
            id="snHistoryNext"
            aria-label="Hari berikutnya">
            →
        </button>

        <button
            type="button"
            class="secondary"
            id="snHistoryToday">
            Hari ini
        </button>

    </div>

    <div
        class="history-count"
        id="snHistoryCount"
        aria-live="polite">
    </div>

    <div
        class="history-list"
        id="snHistoryList"
        aria-live="polite">

        <div class="history-empty">
            Memuat riwayat sholat sunnah...
        </div>

    </div>

</section>

<script>
(() => {
    'use strict';

    const section = document.getElementById('snHistory');

    if (!section) return;

    const dateInput = document.getElementById('snHistoryDate');
    const prevBtn = document.getElementById('snHistoryPrev');
    const nextBtn = document.getElementById('snHistoryNext');
    const todayBtn = document.getElementById('snHistoryToday');
    const list = document.getElementById('snHistoryList');
    const count = document.getElementById('snHistoryCount');

    const timezone = 'Asia/Jakarta';

    let records = [];
    let loading = true;
    let failed = false;
    let requestId = 0;

    // Mengambil tanggal hari ini berdasarkan WIB.
    function getToday() {
        const parts = new Intl.DateTimeFormat('en-CA', {
            timeZone: timezone,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        }).formatToParts(new Date());

        const values = Object.fromEntries(
            parts.map(part => [part.type, part.value])
        );

        return `${values.year}-${values.month}-${values.day}`;
    }

    // Menggeser tanggal tanpa masalah perubahan zona waktu.
    function shiftDate(date, days) {
        const result = new Date(date + 'T00:00:00Z');

        result.setUTCDate(result.getUTCDate() + days);

        return result.toISOString().slice(0, 10);
    }

    // Mengambil jam terakhir pencatatan dari updated_at.
    function formatJam(value) {
        if (!value) return null;

        const date = new Date(value);

        if (Number.isNaN(date.getTime())) {
            return null;
        }

        return new Intl.DateTimeFormat('id-ID', {
            timeZone: timezone,
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23'
        }).format(date) + ' WIB';
    }

    function makeElement(tag, className, text) {
        const element = document.createElement(tag);

        if (className) {
            element.className = className;
        }

        if (text !== undefined) {
            element.textContent = text;
        }

        return element;
    }

    // Menampilkan pesan ketika riwayat kosong atau gagal dimuat.
    function showMessage(message) {
        list.replaceChildren(
            makeElement('div', 'history-empty', message)
        );
    }

    // Menampilkan riwayat sesuai tanggal pilihan pengguna.
    function renderHistory() {
        list.replaceChildren();

        const today = getToday();

        dateInput.max = today;

        if (!dateInput.value || dateInput.value > today) {
            dateInput.value = today;
        }

        const selectedDate = dateInput.value;

        nextBtn.disabled = selectedDate >= today;
        todayBtn.disabled = selectedDate === today;

        if (loading) {
            count.textContent = '';
            showMessage('Memuat riwayat sholat sunnah...');
            return;
        }

        if (failed) {
            count.textContent = '';
            showMessage(
                'Riwayat gagal dimuat. Silakan muat ulang halaman.'
            );
            return;
        }

        const filtered = records.filter(item => {
            return String(item.tanggal).slice(0, 10) === selectedDate;
        });

        count.textContent =
            filtered.length + ' sholat sunnah tercatat';

        if (filtered.length === 0) {
            showMessage(
                'Belum ada catatan sholat sunnah pada tanggal ini.'
            );
            return;
        }

        filtered.sort((a, b) => {
            return String(a.updated_at || '').localeCompare(
                String(b.updated_at || '')
            );
        });

        filtered.forEach(item => {
            const jenis = item.jenis_ibadah;

            let nama = jenis.nama_ibadah;

            if (!/^sholat\s/i.test(nama)) {
                nama = 'Sholat ' + nama;
            }

            const jam = formatJam(item.updated_at);

            const card = makeElement('div', 'history-item');

            const icon = makeElement(
                'div',
                'history-icon',
                '✓'
            );

            const info = makeElement('div', 'history-info');

            const title = makeElement('h3', '', nama);

            const time = makeElement(
                'p',
                '',
                jam
                    ? 'Tercatat pukul ' + jam
                    : 'Jam pencatatan tidak tersedia'
            );

            const badge = makeElement(
                'span',
                'history-badge',
                'Selesai'
            );

            info.append(title, time);
            card.append(icon, info, badge);
            list.append(card);
        });
    }

    // Menggunakan endpoint riwayat ibadah yang sudah ada.
    async function loadHistory() {
        const currentRequest = ++requestId;

        loading = true;
        failed = false;

        renderHistory();

        try {
            const response = await fetch('/api/ibadah', {
                method: 'GET',
                cache: 'no-store',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Gagal mengambil riwayat.');
            }

            const result = await response.json();

            if (!Array.isArray(result.data)) {
                throw new Error('Format data tidak sesuai.');
            }

            if (currentRequest !== requestId) return;

            // Hanya mengambil sholat sunnah berstatus selesai.
            records = result.data.filter(item => {
                return item.jenis_ibadah?.kategori === 'sunnah'
                    && item.status === 'selesai';
            });

        } catch (error) {
            if (currentRequest !== requestId) return;

            records = [];
            failed = true;

        } finally {
            if (currentRequest === requestId) {
                loading = false;
                renderHistory();
            }
        }
    }

    // Navigasi tanggal sebelumnya.
    prevBtn.addEventListener('click', () => {
        dateInput.value = shiftDate(
            dateInput.value,
            -1
        );

        renderHistory();
    });

    // Navigasi tanggal berikutnya.
    nextBtn.addEventListener('click', () => {
        const nextDate = shiftDate(
            dateInput.value,
            1
        );

        if (nextDate <= getToday()) {
            dateInput.value = nextDate;
            renderHistory();
        }
    });

    // Kembali ke tanggal hari ini.
    todayBtn.addEventListener('click', () => {
        dateInput.value = getToday();
        renderHistory();
    });

    dateInput.addEventListener('change', renderHistory);

    // Memperbarui riwayat setelah pencatatan sunnah berubah.
    window.addEventListener('sunnah:changed', loadHistory);

    // Pengaturan awal.
    dateInput.value = getToday();
    dateInput.max = getToday();

    loadHistory();

})();
</script>
