<dialog id="syPopup" aria-labelledby="syTeks">
    <form method="dialog">
        <div class="sy-ikon" id="syIkon"></div>
        <p id="syTeks"></p>
        <div class="sy-aksi">
            <button value="tutup" id="syTutup" autofocus></button>
            <button value="ya" id="syYa"></button>
        </div>
    </form>
</dialog>

<style>
#syPopup{position:fixed;inset:0;margin:auto;width:min(390px,calc(100% - 40px));height:fit-content;border:0;border-radius:28px;padding:30px 26px;text-align:center;background:#fff;color:#18251e;font-family:"DM Sans",Arial,sans-serif;box-shadow:0 30px 80px #0006}
#syPopup[open]{animation:syMuncul .2s ease-out}
#syPopup::backdrop{background:#0f231999;backdrop-filter:blur(5px)}
#syPopup .sy-ikon{width:64px;height:64px;margin:0 auto 16px;border-radius:50%;display:grid;place-items:center;background:#fff3d6;color:#a97812;font-size:30px}
#syPopup p{margin:0 0 24px;font-size:16px;font-weight:600;line-height:1.6}
#syPopup .sy-aksi{display:flex;gap:10px}
#syPopup button{flex:1;margin:0;padding:13px;border-radius:999px;border:1px solid #e4e7df;background:#fff;color:#18251e;font:700 13px "DM Sans",Arial,sans-serif;cursor:pointer}
#syPopup #syYa{background:#315c46;border-color:#315c46;color:#fff}
#syPopup #syYa.bahaya{background:#b4483b;border-color:#b4483b}
@keyframes syMuncul{from{opacity:0;transform:scale(.9)}}
</style>

<script>
(() => {
    const $ = id => document.getElementById(id);
    const d = $('syPopup');
    let pemicu = null, diizinkan = false;

    function tampil(teks, tanya) {
        const batal = /batal|hapus/i.test(teks);
        $('syTeks').textContent = teks;
        $('syIkon').textContent = tanya ? '?' : '☾';
        $('syTutup').textContent = 'Tutup';
        $('syTutup').hidden = !tanya;
        $('syYa').textContent = !tanya ? 'Oke' : /batal/i.test(teks) ? 'Batalkan' : 'Ya, lanjut';
        $('syYa').className = tanya && batal ? 'bahaya' : '';
        d.returnValue = '';
        if (!d.open) d.showModal();
        return new Promise(selesai => d.onclose = () => selesai(d.returnValue === 'ya'));
    }

    // ingat tombol yang terakhir ditekan
    document.addEventListener('click', e => {
        if (!d.contains(e.target)) pemicu = e.target.closest('button, a, input, label, [onclick]') || e.target;
    }, true);

    // confirm(): tampilkan pop-up dulu, kalau disetujui tombolnya "ditekan ulang"
    window.confirm = teks => {
        if (diizinkan) { diizinkan = false; return true; }
        const el = pemicu;
        tampil(String(teks), true).then(ya => {
            if (!ya || !el) return;
            diizinkan = true;
            el.click();
            diizinkan = false;
        });
        return false;
    };

    // alert(): pesan tetap muncul walaupun halaman langsung dimuat ulang
    const simpan = t => { try { t ? sessionStorage.setItem('syPesan', t) : sessionStorage.removeItem('syPesan'); } catch {} };
    window.alert = teks => {
        simpan(String(teks));
        tampil(String(teks), false).then(() => simpan(''));
    };
    try {
        const sisa = sessionStorage.getItem('syPesan');
        if (sisa) window.alert(sisa);
    } catch {}
})();
</script>
