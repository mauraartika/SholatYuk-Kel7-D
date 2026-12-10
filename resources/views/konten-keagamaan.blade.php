<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Konten Keagamaan | SholatYuk!</title>
<style>
body{font-family:system-ui,sans-serif;background:#f7f7f2;color:#18251e;max-width:560px;margin:auto;padding:16px}
a{color:#315c46} h2{font-size:1.1rem;margin-top:28px}
#hari{background:linear-gradient(135deg,#17352a,#315c46);color:#fff;border-radius:20px;padding:24px;font-size:1.6rem}
#ingat:not(:empty){background:#fff3cd;border-radius:12px;padding:12px;margin-top:10px}
.nav{display:flex;justify-content:space-between;align-items:center;margin:20px 0 10px}
.nav button{width:40px;height:40px;border:0;border-radius:50%;background:#e8eee7;font-size:1.2rem;cursor:pointer}
#grid{display:grid;grid-template-columns:repeat(7,1fr);gap:5px;text-align:center}
#grid div{background:#fff;border-radius:10px;padding:8px 0;font-weight:700}
#grid small{display:block;font-weight:400;font-size:.65rem;color:#68736b}
#grid .kepala{background:none;font-size:.75rem}
#grid .besar{background:#f8e3a6}
#grid .kini{background:#315c46;color:#fff} #grid .kini small{color:#fff}
li{display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px solid #e4e7df}
ul{list-style:none;padding:0}
select{width:100%;padding:12px;border-radius:12px;font-size:1rem}
.arab{direction:rtl;font-size:1.8rem;line-height:2.4;font-family:'Amiri','Traditional Arabic',serif}
article{background:#fff;border-radius:12px;padding:12px;margin-top:10px}
</style>
</head>
<body>
<p><a href="{{ route('home') }}">Kembali</a></p>
<div id="hari"></div>
<div id="ingat" role="status"></div>
<div class="nav">
<button type="button" id="mundur" aria-label="Bulan sebelumnya">‹</button>
<strong id="bulan"></strong>
<button type="button" id="maju" aria-label="Bulan berikutnya">›</button>
</div>
<div id="grid"></div>
<h2>Hari besar terdekat</h2>
<ul id="besar"></ul>
<small>Perhitungan kalender Umm al-Qura, bisa berbeda 1 hari dengan ketetapan pemerintah.</small>
<h2>Al-Qur’an</h2>
<select id="surat" aria-label="Pilih surat"><option value="">Pilih surat</option></select>
<div id="ayat"></div>
<script>
const $ = id => document.getElementById(id);
const EVENTS = {'1-1':'Tahun Baru Hijriah','10-1':'Hari Asyura','12-3':'Maulid Nabi','27-7':'Isra Mikraj',
  '15-8':'Nisfu Syakban','1-9':'Awal Ramadan','17-9':'Nuzululqur’an','1-10':'Idulfitri','9-12':'Hari Arafah','10-12':'Iduladha'};
const angka = new Intl.DateTimeFormat('en-u-ca-islamic-umalqura', {day:'numeric', month:'numeric'});
const kunci = d => { const p = Object.fromEntries(angka.formatToParts(d).map(x => [x.type, x.value])); return p.day + '-' + p.month; };

$('hari').textContent = new Intl.DateTimeFormat('id-u-ca-islamic-umalqura', {day:'numeric', month:'long', year:'numeric'}).format(new Date());

for (let i = 0, n = 0; i < 400 && n < 5; i++) {
  const d = new Date(); d.setHours(12); d.setDate(d.getDate() + i);
  const nama = EVENTS[kunci(d)];
  if (!nama) continue;
  n++;
  const kapan = i === 0 ? 'hari ini' : i + ' hari lagi';
  $('besar').insertAdjacentHTML('beforeend', `<li><span>${nama}</span><span>${d.toLocaleDateString('id-ID')} (${kapan})</span></li>`);
  if (i <= 7) $('ingat').insertAdjacentHTML('beforeend', `<div>Pengingat: ${nama} ${kapan}</div>`);
}

const geser = (d, n) => { const x = new Date(d); x.setDate(x.getDate() + n); return x; };
const hijri = d => Number(kunci(d).split('-')[0]);
const judul = new Intl.DateTimeFormat('id-u-ca-islamic-umalqura', {month:'long', year:'numeric'});
const kini = new Date(); kini.setHours(12, 0, 0, 0);
let awal = geser(kini, 1 - hijri(kini));

function gambar() {
  $('bulan').textContent = judul.format(awal);
  let html = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'].map(h => `<div class="kepala">${h}</div>`).join('');
  html += '<span></span>'.repeat(awal.getDay());
  let d = awal;
  do {
    const nama = EVENTS[kunci(d)];
    const kelas = d.toDateString() === kini.toDateString() ? 'kini' : nama ? 'besar' : '';
    html += `<div class="${kelas}" title="${nama || ''}">${hijri(d)}<small>${d.toLocaleDateString('id-ID', {day:'numeric', month:'short'})}</small></div>`;
    d = geser(d, 1);
  } while (hijri(d) !== 1);
  $('grid').innerHTML = html;
}
$('mundur').onclick = () => { const akhir = geser(awal, -1); awal = geser(akhir, 1 - hijri(akhir)); gambar(); };
$('maju').onclick = () => { let d = geser(awal, 28); while (hijri(d) !== 1) d = geser(d, 1); awal = d; gambar(); };
gambar();

const API = 'https://equran.id/api/v2/surat';
const ambil = async url => { const r = await fetch(url); if (!r.ok) throw new Error(); return (await r.json()).data; };
const gagal = () => $('ayat').textContent = 'Al-Qur’an gagal dimuat. Periksa koneksi lalu muat ulang halaman.';

ambil(API).then(list => list.forEach(s => $('surat').add(new Option(`${s.nomor}. ${s.namaLatin}`, s.nomor)))).catch(gagal);

$('surat').onchange = async e => {
  const no = e.target.value;
  if (!no) return $('ayat').textContent = '';
  $('ayat').textContent = 'Memuat…';
  try {
    const s = await ambil(`${API}/${no}`);
    if ($('surat').value !== no) return;
    $('ayat').innerHTML = s.ayat.map(a => `<article><p class="arab" lang="ar">${a.teksArab}</p><p>${a.nomorAyat}. ${a.teksIndonesia}</p></article>`).join('');
  } catch { gagal(); }
};
</script>
</body>
</html>
