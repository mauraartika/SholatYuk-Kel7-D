@auth
    @php
        $u = Auth::user();
        $jenis = \App\Models\JenisIbadah::where('kategori', 'wajib')->pluck('id', 'nama_ibadah');
        $minggu = $u
            ->ibadahSholat()
            ->with('jenisIbadah')
            ->whereDate('tanggal', '>=', today()->subDays(6))
            ->where('status', 'selesai')
            ->get();
        $hariIni = $minggu->filter(fn($i) => \Carbon\Carbon::parse($i->tanggal)->isToday());
        $sudah = $hariIni->pluck('jenis_ibadah_id');
        $wajib = $sudah->intersect($jenis->values())->count();
        $sunnah = $hariIni->filter(fn($i) => $i->jenisIbadah->kategori === 'sunnah')->count();
        $streak = app(\App\Services\StreakService::class)->sync($u);
    @endphp

    <div class="db">
        <div class="db-hero">
            <div>
                <small>{{ now()->locale('id')->translatedFormat('l, d F Y') }} / <span id="dbHijri"></span></small>
                <p id="dbNext">Memuat jadwal…</p>
                <b id="dbCount">--:--:--</b>
                <small id="dbLokasi"></small>
            </div>
            <div class="db-ring" style="--p:{{ $wajib * 20 }}">
                <span><b>{{ $wajib }}/5</b>sholat wajib</span>
            </div>
        </div>

        @if ($u->mode_libur)
            <p class="db-info">Mode Libur aktif. Pencatatan dijeda dan streak-mu aman.</p>
        @endif

        <div class="db-times">
            @foreach (['Subuh' => 'Fajr', 'Dzuhur' => 'Dhuhr', 'Ashar' => 'Asr', 'Maghrib' => 'Maghrib', 'Isya' => 'Isha'] as $nama => $api)
                @php $ok = isset($jenis[$nama]) && $sudah->contains($jenis[$nama]); @endphp
                <button type="button" class="{{ $ok ? 'ok' : '' }}" data-nama="{{ $nama }}"
                    data-api="{{ $api }}" data-id="{{ $jenis[$nama] ?? '' }}"
                    aria-pressed="{{ $ok ? 'true' : 'false' }}">
                    <i>{{ $ok ? '✓' : '' }}</i>{{ $nama }}<time>--:--</time>
                </button>
            @endforeach
        </div>
        <p id="dbPesan" class="db-info" role="status" hidden></p>

        <div class="db-grid">
            <a href="{{ route('streak.index') }}">
                <b>🔥 {{ $streak['jumlah_hari'] }} hari</b>Streak sholat
            </a>
            <a href="{{ route('sholat-sunnah') }}">
                <b>☾ {{ $sunnah }}</b>Sunnah hari ini
            </a>
            <a href="{{ route('statistik-progres') }}" class="db-week">
                <div>
                    @for ($n = 6; $n >= 0; $n--)
                        @php
                            $tgl = today()->subDays($n);
                            $jml = $minggu
                                ->filter(
                                    fn($i) => \Carbon\Carbon::parse($i->tanggal)->isSameDay($tgl) &&
                                        $jenis->contains($i->jenis_ibadah_id),
                                )
                                ->count();
                        @endphp
                        <span><i style="height:{{ 4 + $jml * 8 }}px"></i>{{ $tgl->locale('id')->isoFormat('dd') }}</span>
                    @endfor
                </div>
                7 hari terakhir
            </a>
        </div>
    </div>

    <style>
        .db {
            margin-bottom: 40px
        }

        .db-hero {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
            flex-wrap: wrap;
            padding: 32px;
            border-radius: 28px;
            color: #fff;
            background: radial-gradient(circle at 85% -10%, #6f9a78, transparent 55%), linear-gradient(135deg, #17352a, #315c46)
        }

        .db-hero small {
            display: block;
            opacity: .8
        }

        .db-hero p {
            margin: 18px 0 0;
            font: 600 24px var(--serif)
        }

        .db-hero #dbCount {
            display: block;
            font-size: clamp(40px, 7vw, 68px);
            font-variant-numeric: tabular-nums
        }

        .db-ring {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: conic-gradient(#f2d58a calc(var(--p)*1%), #ffffff26 0)
        }

        .db-ring span {
            width: 132px;
            height: 132px;
            border-radius: 50%;
            background: #214633;
            display: grid;
            place-content: center;
            text-align: center;
            font-size: 12px
        }

        .db-ring b {
            font: 600 34px var(--serif)
        }

        .db-times {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            margin-top: 14px
        }

        .db-times button {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            padding: 16px 4px;
            border: 1px solid var(--line);
            border-radius: 18px;
            background: #fff;
            font: 600 13px var(--sans);
            color: var(--ink);
            cursor: pointer
        }

        .db-times button.next {
            border: 2px solid #d9a93f;
            background: #fff9e8
        }

        .db-times i {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 2px solid #b8c8b9;
            display: grid;
            place-items: center;
            font-style: normal
        }

        .db-times .ok i {
            background: var(--green);
            border-color: var(--green);
            color: #fff
        }

        .db-times time {
            color: var(--muted);
            font-weight: 400
        }

        .db-info {
            padding: 12px 16px;
            border-radius: 12px;
            background: #fff3cd;
            margin: 14px 0 0;
            font-size: 13px
        }

        .db-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 2fr;
            gap: 14px;
            margin-top: 14px
        }

        .db-grid a {
            padding: 20px;
            border: 1px solid var(--line);
            border-radius: 18px;
            background: #fff;
            font-size: 12px;
            color: var(--muted)
        }

        .db-grid a>b {
            display: block;
            font: 600 26px var(--serif);
            color: var(--green);
            margin-bottom: 6px
        }

        .db-week div {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            height: 64px;
            margin-bottom: 8px
        }

        .db-week span {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px
        }

        .db-week i {
            width: 14px;
            border-radius: 7px;
            background: var(--green)
        }

        @media(max-width:600px) {
            .db-hero {
                justify-content: center;
                text-align: center;
                padding: 24px
            }

            .db-times {
                gap: 5px
            }

            .db-times button {
                font-size: 11px
            }

            .db-grid {
                grid-template-columns: 1fr 1fr
            }

            .db-week {
                grid-column: 1/-1
            }
        }
    </style>

    <script>
        (() => {
            const $ = id => document.getElementById(id);
            const tombol = [...document.querySelectorAll('.db-times button')];
            const dua = n => String(n).padStart(2, '0');
            const pesan = t => {
                $('dbPesan').textContent = t;
                $('dbPesan').hidden = false;
            };
            const modeLibur = @json((bool) $u->mode_libur);
            const tanggalHalaman = @json(today()->toDateString());
            const urlLogin = @json(route('login'));
            let jadwal = [];

            $('dbHijri').textContent = new Intl.DateTimeFormat('id-u-ca-islamic-umalqura', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            }).format(new Date());

            function detik() {
                const now = new Date();
                let next = jadwal.find(j => j.waktu > now);
                // setelah Isya, hitung mundur ke Subuh besok (perkiraan dari jam hari ini)
                if (!next) next = {
                    ...jadwal[0],
                    waktu: new Date(+jadwal[0].waktu + 864e5)
                };
                const s = Math.floor((next.waktu - now) / 1000);
                $('dbNext').textContent = 'Menuju ' + next.nama;
                $('dbCount').textContent = [s / 3600, s % 3600 / 60, s % 60].map(x => dua(Math.floor(x))).join(':');
                tombol.forEach(b => b.classList.toggle('next', b.dataset.nama === next.nama));
            }

            async function muat(lat, lon, lokasi) {
                try {
                    const d = new Date();
                    const r = await fetch(
                        `https://api.aladhan.com/v1/timings/${dua(d.getDate())}-${dua(d.getMonth() + 1)}-${d.getFullYear()}?latitude=${lat}&longitude=${lon}&method=20`
                    );
                    const t = (await r.json()).data.timings;
                    jadwal = tombol.map(b => {
                        const jam = t[b.dataset.api].slice(0, 5);
                        b.querySelector('time').textContent = jam;
                        const waktu = new Date();
                        waktu.setHours(...jam.split(':').map(Number), 0, 0);
                        return {
                            nama: b.dataset.nama,
                            waktu
                        };
                    });
                    $('dbLokasi').textContent = lokasi;
                    detik();
                    setInterval(detik, 1000);
                } catch {
                    $('dbNext').textContent = 'Jadwal gagal dimuat';
                }
            }

            const surabaya = () => muat(-7.2575, 112.7521, 'Jadwal untuk Surabaya');
            navigator.geolocation ?
                navigator.geolocation.getCurrentPosition(
                    p => muat(p.coords.latitude, p.coords.longitude, 'Jadwal sesuai lokasimu'),
                    surabaya, {
                        timeout: 5000
                    }) :
                surabaya();

            // UC-04: tandai atau batalkan langsung dari Homepage
            tombol.forEach((b, i) => b.onclick = async () => {
                const ok = b.classList.contains('ok');

                // Alt 3: pencatatan tidak dapat dilakukan (hanya saat menandai)
                if (!ok) {
                    if (modeLibur)
                        return pesan('Pencatatan tidak dapat dilakukan karena Mode Libur sedang aktif.');
                    if (new Date().toDateString() !== new Date(tanggalHalaman + 'T00:00:00').toDateString())
                        return pesan(
                            'Pencatatan tidak dapat dilakukan karena hari sudah berganti. Muat ulang halaman.'
                        );
                    if (!jadwal[i])
                        return pesan('Pencatatan tidak dapat dilakukan karena jadwal sholat belum dimuat.');
                    if (jadwal[i].waktu > new Date())
                        return pesan('Pencatatan tidak dapat dilakukan karena waktu sholat belum tiba.');
                }

                // Alt 2: konfirmasi pembatalan
                if (ok && !confirm('Batalkan tanda sholat ' + b.dataset.nama + '?')) return;

                b.disabled = true;
                try {
                    const r = await fetch('/api/ibadah', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({
                            jenis_ibadah_id: b.dataset.id,
                            tanggal: tanggalHalaman,
                            status: ok ? 'belum' : 'selesai'
                        })
                    });

                    // Alt 1: sesi berakhir
                    if (r.status === 401 || r.status === 419) {
                        alert('Sesi kamu berakhir. Silakan login kembali.');
                        return location.href = urlLogin;
                    }

                    // Alt 3 dari sisi server: ditolak validasi (pesan dari server boleh ditampilkan)
                    if (r.status === 422) {
                        const d = await r.json().catch(() => ({}));
                        b.disabled = false;
                        return pesan(d.message || 'Pencatatan tidak dapat dilakukan.');
                    }

                    // Alt 4: gagal menyimpan (error server)
                    if (!r.ok) throw new Error('gagal');

                    location.reload();
                } catch (e) {
                    // Alt 4: gagal menyimpan (jaringan putus / error server)
                    b.disabled = false;
                    pesan('Gagal menyimpan. Periksa koneksi lalu coba lagi.');
                }
            });
        })();
    </script>
@endauth
