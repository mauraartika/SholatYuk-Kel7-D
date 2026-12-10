<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Konten Keagamaan | SholatYuk!</title>
<style>
body{font-family:system-ui,sans-serif;background:#f4f7fd;color:#17305c;max-width:480px;margin:auto;padding:16px}
a{color:#2f6fca} h2{font-size:1.1rem;margin-top:28px}
#hari{background:#2f6fca;color:#fff;border-radius:20px;padding:20px;font-size:1.5rem}
#ingat:not(:empty){background:#fff3cd;border-radius:12px;padding:12px;margin-top:10px}
li{display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px solid #d5e0f3}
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
