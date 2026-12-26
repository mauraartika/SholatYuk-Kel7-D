(() => {
    'use strict';

    const $ = id => document.getElementById(id);

    if (!$('sunnahApp')) return;

    const base = '/api/sunnah-personal';
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    let data = [];
    let summary = {};
    let draft = new Map();
    let editing = null;
    let busy = false;
    let catalogOpen = false;
    let toastTimer;

    const el = (tag, text, cls) => {
        const n = document.createElement(tag);

        if (text !== undefined) n.textContent = text;
        if (cls) n.className = cls;

        return n;
    };

    function button(text, cls, fn) {
        const b = el('button', text, cls);

        b.type = 'button';
        b.onclick = fn;
        b.disabled = busy;

        return b;
    }

    function toast(message) {
        $('snToast').textContent = message;
        $('snToast').hidden = false;

        clearTimeout(toastTimer);

        toastTimer = setTimeout(() => {
            $('snToast').hidden = true;
        }, 3000);
    }

    async function api(url, method = 'GET', body) {
        const res = await fetch(url, {
            method,
            cache: 'no-store',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            ...(body === undefined ? {} : {
                body: JSON.stringify(body)
            })
        });

        const d = await res.json().catch(() => ({}));

        if (!res.ok) {
            throw Error(d.message || 'Permintaan gagal (' + res.status + ').');
        }

        return d;
    }

    function title(item) {
        return /^sholat\s/i.test(item.nama_ibadah)
            ? item.nama_ibadah
            : 'Sholat ' + item.nama_ibadah;
    }

    function currentDraft() {
        return new Map(
            data.filter(i => i.dipilih).map(i => [
                Number(i.id),
                {
                    reminder_aktif: i.reminder_aktif,
                    jam_reminder: i.jam_reminder || ''
                }
            ])
        );
    }

    function renderGuide(item) {
        const details = el('details');

        details.append(el('summary', 'Lihat panduan ibadah'));

        if (!item.panduan) {
            details.append(
                el('p', item.keterangan || 'Panduan khusus belum tersedia.', 'small')
            );

            return details;
        }

        const dl = el('dl');

        for (const [label, key] of [
            ['Peruntukan', 'tujuan'],
            ['Waktu', 'waktu'],
            ['Jumlah rakaat', 'rakaat'],
            ['Tata cara', 'tata_cara']
        ]) {
            dl.append(
                el('dt', label),
                el('dd', item.panduan[key])
            );
        }

        details.append(dl);

        const ref = el('a', 'Baca referensi NU Online', 'reference');

        ref.href = item.panduan.referensi;
        ref.target = '_blank';
        ref.rel = 'noopener noreferrer';

        details.append(ref);

        return details;
    }

    function updateSelected() {
        $('snSelected').textContent = draft.size + ' jenis dipilih';
    }

    function renderCatalog() {
        const grid = $('snCatalogGrid');

        grid.replaceChildren();

        data.forEach(item => {
            const id = Number(item.id);

            const card = el(
                'article',
                undefined,
                'card' + (draft.has(id) ? ' selected' : '')
            );

            card.append(
                el('h3', title(item)),
                el(
                    'p',
                    item.panduan?.tujuan ||
                    item.keterangan ||
                    'Sholat sunnah pribadi',
                    'small'
                ),
                renderGuide(item)
            );

            const choice = el('label', undefined, 'choice fields');

            const check = el('input');

            check.type = 'checkbox';
            check.checked = draft.has(id);

            choice.append(
                check,
                document.createTextNode(' Pilih sebagai rutinitas')
            );

            const fields = el('div', undefined, 'fields');

            fields.hidden = !draft.has(id);

            const reminder = el('input');

            reminder.type = 'checkbox';
            reminder.checked = !!draft.get(id)?.reminder_aktif;

            const remLabel = el('label', undefined, 'choice');

            remLabel.append(
                reminder,
                document.createTextNode(' Reminder harian')
            );

            const timeRow = el('div', undefined, 'row');
            const timeBox = el('div');

            timeBox.hidden = !reminder.checked;

            const hour = el('select');
            const minute = el('select');

            const savedTime = String(draft.get(id)?.jam_reminder || '');
            const [savedHour, savedMinute] = savedTime.split(':');

            function fillTimeSelect(select, label, limit, saved) {
                select.setAttribute('aria-label', label + ' ' + title(item));

                select.style.cssText = `
                    font: inherit;
                    padding: 10px;
                    border: 1px solid var(--line);
                    border-radius: 9px;
                    color: var(--ink);
                    background: white;
                    min-width: 76px;
                `;

                const placeholder = el('option', label);

                placeholder.value = '';
                placeholder.disabled = true;

                select.append(placeholder);

                for (let i = 0; i < limit; i++) {
                    const value = String(i).padStart(2, '0');
                    const option = el('option', value);

                    option.value = value;

                    select.append(option);
                }

                select.value = Array.from(select.options)
                    .some(o => o.value === saved)
                    ? saved
                    : '';
            }

            fillTimeSelect(hour, 'Jam', 24, savedHour);
            fillTimeSelect(minute, 'Menit', 60, savedMinute);

            const getTime = () =>
                hour.value !== '' && minute.value !== ''
                    ? hour.value + ':' + minute.value
                    : '';

            timeRow.append(
                hour,
                el('span', ':'),
                minute,
                el('span', 'WIB', 'small')
            );

            timeBox.append(
                el('p', 'Jam pengingat (WIB)', 'small'),
                timeRow
            );

            fields.append(remLabel, timeBox);

            function updateTimeDraft() {
                if (draft.has(id)) {
                    draft.get(id).reminder_aktif = reminder.checked;
                    draft.get(id).jam_reminder = getTime();
                }
            }

            check.onchange = () => {
                if (check.checked) {
                    draft.set(id, {
                        reminder_aktif: reminder.checked,
                        jam_reminder: getTime()
                    });
                } else {
                    draft.delete(id);
                }

                fields.hidden = !check.checked;

                card.classList.toggle('selected', check.checked);

                updateSelected();
            };

            reminder.onchange = () => {
                timeBox.hidden = !reminder.checked;

                updateTimeDraft();
            };

            hour.onchange = updateTimeDraft;
            minute.onchange = updateTimeDraft;

            card.append(choice, fields);

            if (item.pribadi) {
                const row = el('div', undefined, 'row fields');

                row.append(
                    button('Edit', 'secondary', () => openForm(item)),
                    button('Hapus', 'danger', () => deleteCustom(item))
                );

                card.append(row);
            }

            grid.append(card);
        });

        updateSelected();
    }

    function renderHome() {
        $('snCount').textContent =
            summary.selesai + ' dari ' + summary.total + ' selesai';

        $('snFill').style.width = (
            summary.total
                ? summary.selesai / summary.total * 100
                : 0
        ) + '%';

        $('snNext').textContent = summary.mode_libur
            ? 'Reminder dijeda selama Mode Libur.'
            : summary.next
                ? 'Pengingat berikutnya: ' +
                  summary.next.nama + ' · ' +
                  summary.next.jam + ' WIB'
                : 'Tidak ada pengingat berikutnya hari ini.';

        $('snLibur').hidden = !summary.mode_libur;

        const list = $('snList');

        list.replaceChildren();

        data.filter(i => i.dipilih).forEach(item => {
            const card = el('article', undefined, 'card');
            const row = el('div', undefined, 'row space');
            const info = el('div');

            info.append(
                el('h3', title(item)),
                el(
                    'p',
                    item.reminder_aktif
                        ? 'Pengingat ' + item.jam_reminder + ' WIB'
                        : 'Tanpa reminder',
                    'small'
                )
            );

            if (item.selesai) {
                info.append(
                    el(
                        'p',
                        item.jam_catatan
                            ? 'Tercatat ' + item.jam_catatan + ' WIB'
                            : 'Jam catatan tidak tersedia',
                        'stamp'
                    )
                );
            }

            const b = button(
                item.selesai ? 'Selesai ✓' : 'Tandai',
                item.selesai ? 'primary' : 'secondary',
                () => toggle(item)
            );

            b.disabled = busy || summary.mode_libur;

            row.append(info, b);
            card.append(row, renderGuide(item));

            list.append(card);
        });
    }

    function showCatalog() {
        catalogOpen = true;
        draft = currentDraft();

        $('snHome').hidden = true;
        $('snCatalog').hidden = false;

        $('snCancel').hidden = !data.some(i => i.dipilih);

        renderCatalog();
    }

    function showHome() {
        catalogOpen = false;

        $('snCatalog').hidden = true;
        $('snCustomForm').hidden = true;
        $('snHome').hidden = false;

        renderHome();
    }

    async function load(keepDraft = false) {
        const d = await api(base);

        data = d.data;
        summary = d.ringkasan;

        $('snStatus').hidden = true;
        $('snRetry').hidden = true;

        if (keepDraft) {
            draft = new Map(
                [...draft].filter(([id]) =>
                    data.some(i => Number(i.id) === id)
                )
            );

            renderCatalog();

        } else if (data.some(i => i.dipilih)) {
            showHome();
        } else {
            showCatalog();
        }

        window.dispatchEvent(new Event('sunnah:changed'));
    }

    function setBusy(value) {
        busy = value;

        document.querySelectorAll('#sunnahApp button')
            .forEach(b => b.disabled = value);

        if (!value && !catalogOpen) {
            renderHome();
        }
    }

    async function run(task) {
        if (busy) return;

        setBusy(true);

        try {
            await task();
        } catch (e) {
            toast(e.message);
        } finally {
            setBusy(false);
        }
    }

    async function saveChoices() {
        const pilihan = [...draft].map(([id, p]) => ({
            jenis_ibadah_id: id,
            reminder_aktif: p.reminder_aktif,
            jam_reminder: p.reminder_aktif ? p.jam_reminder : null
        }));

        if (pilihan.some(p => p.reminder_aktif && !p.jam_reminder)) {
            return toast('Isi jam untuk setiap reminder aktif.');
        }

        await run(async () => {
            await api(base + '/pilihan', 'PUT', { pilihan });

            await load();

            toast('Personalisasi berhasil disimpan.');
        });
    }

    async function toggle(item) {
        if (summary.mode_libur) {
            return toast('Mode Libur aktif.');
        }

        if (
            item.selesai &&
            !confirm('Batalkan pencatatan ' + title(item) + '?')
        ) return;

        await run(async () => {
            await api('/api/ibadah', 'POST', {
                jenis_ibadah_id: Number(item.id),
                tanggal: summary.tanggal,
                status: item.selesai ? 'belum' : 'selesai'
            });

            await load();

            toast(
                item.selesai
                    ? 'Pencatatan dibatalkan.'
                    : 'Sholat berhasil dicatat!'
            );
        });
    }

    function openForm(item = null) {
        editing = item;

        $('snFormTitle').textContent = item
            ? 'Edit sholat sunnah pribadi'
            : 'Tambah sholat sunnah pribadi';

        $('snName').value = item?.nama_ibadah || '';
        $('snNote').value = item?.keterangan || '';

        $('snCustomForm').hidden = false;

        $('snName').focus();
    }

    function closeForm() {
        editing = null;

        $('snCustomForm').hidden = true;

        $('snForm').reset();
    }

    async function saveCustom(event) {
        event.preventDefault();

        const name = $('snName').value.trim();
        const note = $('snNote').value.trim();

        if (!name) {
            return toast('Nama sholat wajib diisi.');
        }

        if (
            data.some(i =>
                Number(i.id) !== Number(editing?.id) &&
                i.nama_ibadah.toLowerCase() === name.toLowerCase()
            )
        ) {
            return toast('Nama sholat sudah tersedia.');
        }

        const old = editing;

        await run(async () => {
            const result = await api(
                '/api/jenis-ibadah' + (old ? '/' + old.id : ''),
                old ? 'PUT' : 'POST',
                {
                    nama_ibadah: name,
                    keterangan: note || null
                }
            );

            if (!old) {
                draft.set(Number(result.data.id), {
                    reminder_aktif: false,
                    jam_reminder: ''
                });
            }

            closeForm();

            await load(true);

            toast(
                old
                    ? 'Jenis sunnah diperbarui.'
                    : 'Jenis sunnah ditambahkan. Simpan pilihan untuk mengaktifkannya.'
            );
        });
    }

    async function deleteCustom(item) {
        if (
            !confirm(
                'Hapus ' + title(item) +
                '? Jenis dengan riwayat ibadah tidak dapat dihapus.'
            )
        ) return;

        await run(async () => {
            await api('/api/jenis-ibadah/' + item.id, 'DELETE');

            draft.delete(Number(item.id));

            await load(true);

            toast('Jenis sunnah dihapus.');
        });
    }

    $('snEditChoice').onclick = showCatalog;
    $('snMore').onclick = showCatalog;

    $('snAdd').onclick = () => {
        showCatalog();
        openForm();
    };

    $('snAddCatalog').onclick = () => openForm();

    $('snFormCancel').onclick = closeForm;
    $('snForm').onsubmit = saveCustom;

    $('snSave').onclick = saveChoices;
    $('snCancel').onclick = showHome;

    async function initial() {
        try {
            await load();
        } catch (e) {
            $('snStatus').hidden = false;

            $('snStatus').classList.add('error');

            $('snStatus').textContent =
                'Gagal memuat data sunnah: ' + e.message;

            $('snRetry').hidden = false;
        }
    }

    $('snRetry').onclick = initial;

    initial();

})();
