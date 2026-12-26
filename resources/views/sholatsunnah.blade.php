<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Sholat Sunnah - SholatYuk</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --paper: #f7f7f2;
            --ink: #18251e;
            --muted: #68736b;
            --green: #365746;
            --mint: #e8eee7;
            --line: #e4e7df;
            --sans: 'DM Sans', sans-serif;
            --serif: 'Playfair Display', Georgia, serif;
        }

        body {
            margin: 0;
            background: var(--paper);
            color: var(--ink);
            font-family: var(--sans);
            padding-bottom: 92px;
        }

        .sn * {
            box-sizing: border-box;
        }

        .sn {
            width: min(1060px, calc(100% - 36px));
            margin: 0 auto;
            padding: 40px 0 32px;
        }

        .sn [hidden] {
            display: none !important;
        }

        .sn h1 {
            font: 600 clamp(32px, 5vw, 44px) var(--serif);
            margin: 0 0 12px;
        }

        .sn h2 {
            font-size: 21px;
            margin: 0;
        }

        .sn h3 {
            font-size: 16px;
            margin: 0;
        }

        .sn p {
            color: var(--muted);
            line-height: 1.55;
            margin: 7px 0;
        }

        .sn .eyebrow {
            color: var(--green);
            font-size: 12px;
            letter-spacing: 1.3px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .sn button,
        .sn input,
        .sn textarea {
            font: inherit;
        }

        .sn button {
            cursor: pointer;
            border: 0;
            border-radius: 10px;
            padding: 10px 14px;
            font-weight: 600;
        }

        .sn button:disabled {
            opacity: .55;
            cursor: not-allowed;
        }

        .sn .primary {
            background: var(--green);
            color: white;
        }

        .sn .secondary {
            background: var(--mint);
            color: var(--green);
        }

        .sn .danger {
            background: #f7e9e6;
            color: #8b392e;
        }

        .sn .link {
            background: none;
            color: var(--green);
            padding: 6px 0;
            text-decoration: underline;
        }

        .sn .hero {
            background: linear-gradient(120deg, #273f32, #54735b);
            border-radius: 20px;
            color: #fff;
            padding: 24px;
            margin: 24px 0;
        }

        .sn .hero p {
            color: #dae4db;
        }

        .sn .hero h2 {
            font: 600 34px var(--serif);
            margin: 8px 0;
        }

        .sn .track {
            height: 8px;
            border-radius: 9px;
            background: #ffffff30;
            overflow: hidden;
            margin: 14px 0 8px;
        }

        .sn .fill {
            height: 100%;
            background: #e7d9a4;
            width: 0%;
            transition: width .2s;
        }

        .sn .heading {
            display: flex;
            gap: 12px;
            align-items: center;
            justify-content: space-between;
            margin: 26px 0 14px;
            flex-wrap: wrap;
        }

        .sn .grid {
            display: grid;
            grid-template-columns: repeat(
                auto-fit,
                minmax(min(100%, 300px), 1fr)
            );
            gap: 14px;
        }

        .sn .card {
            background: white;
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 18px;
            min-width: 0;
        }

        .sn .card.selected {
            border-color: #67846b;
        }

        .sn .row {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .sn .space {
            justify-content: space-between;
        }

        .sn .small {
            font-size: 13px;
        }

        .sn .muted {
            color: var(--muted);
        }

        .sn .stamp {
            color: var(--green);
            font-size: 12px;
            margin: 10px 0 0;
        }

        .sn .choice {
            display: flex;
            align-items: center;
            gap: 9px;
            color: var(--green);
            font-weight: 600;
        }

        .sn input[type=checkbox] {
            accent-color: var(--green);
            width: 17px;
            height: 17px;
        }

        .sn .fields {
            border-top: 1px solid var(--line);
            padding-top: 12px;
            margin-top: 12px;
        }

        .sn input[type=time],
        .sn input[type=text],
        .sn textarea {
            padding: 10px;
            border: 1px solid var(--line);
            border-radius: 9px;
            color: var(--ink);
            background: white;
        }

        .sn .custom-fields input,
        .sn .custom-fields textarea {
            width: 100%;
            margin: 6px 0 12px;
        }

        .sn details {
            margin-top: 12px;
        }

        .sn details summary {
            color: var(--green);
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
        }

        .sn dl {
            font-size: 13px;
            margin: 10px 0;
        }

        .sn dt {
            font-weight: 700;
            margin: 8px 0 2px;
        }

        .sn dd {
            margin: 0;
            color: var(--muted);
            line-height: 1.5;
        }

        .sn a.reference {
            color: var(--green);
            font-size: 12px;
        }

        .sn .notice {
            border-radius: 12px;
            background: var(--mint);
            padding: 13px 16px;
            color: var(--green);
            margin: 14px 0;
        }

        .sn .error {
            background: #f9e9e7;
            color: #8b392e;
        }

        .sn .toolbar {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
            margin: 18px 0;
        }

        .sn .toast {
            position: fixed;
            left: 50%;
            bottom: 86px;
            transform: translateX(-50%);
            background: #294333;
            color: white;
            padding: 13px 18px;
            border-radius: 12px;
            box-shadow: 0 7px 28px #0002;
            z-index: 9999;
            max-width: 90vw;
        }

        .sn .custom-fields {
            max-width: 580px;
            margin: 16px 0;
        }

        @media (max-width: 600px) {
            .sn {
                padding-top: 24px;
            }

            .sn .heading h2 {
                width: 100%;
            }

            .sn .hero {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

@include('partials.navbar')

<main class="sn" id="sunnahApp">

    <div class="eyebrow">CATATAN IBADAH</div>

    <h1>Sholat Sunnah</h1>

    <p>
        Susun rutinitas sunnahmu, atur pengingat pribadi,
        dan catat ibadah yang sudah kamu lakukan.
    </p>

    <div id="snStatus" class="notice" role="status">
        Memuat pilihan ibadah...
    </div>

    <button
        type="button"
        id="snRetry"
        class="secondary"
        hidden>
        Muat ulang
    </button>

    <section id="snHome" hidden>

        <div class="hero">

            <p>Progres sunnah pilihanmu hari ini</p>

            <h2 id="snCount">0 dari 0 selesai</h2>

            <div class="track">
                <div id="snFill" class="fill"></div>
            </div>

            <p id="snNext"></p>

        </div>

        <div class="heading">

            <h2>Rutinitas sunnahku</h2>

            <button id="snEditChoice" class="secondary">
                Personalisasi
            </button>

        </div>

        <div id="snLibur" class="notice" hidden>
            Mode Libur aktif.
            Pencatatan dan reminder dijeda.
        </div>

        <div id="snList" class="grid"></div>

        <div class="toolbar">

            <button id="snMore" class="secondary">
                + Pilih ibadah lainnya
            </button>

            <button id="snAdd" class="primary">
                + Tambah sendiri
            </button>

        </div>

    </section>

    <section id="snCatalog" hidden>

        <div class="heading">

            <h2>Personalisasi ibadahmu</h2>

            <button id="snAddCatalog" class="secondary">
                + Tambah sendiri
            </button>

        </div>

        <p>
            Pilih ibadah yang ingin ditampilkan.
            Kamu dapat mengaktifkan reminder harian
            untuk setiap pilihan.
        </p>

        <p class="small">
            Panduan merupakan ringkasan rujukan yang
            tercantum pada masing-masing kartu.
            Jam reminder merupakan pilihan pribadi (WIB),
            bukan penentu sahnya waktu sholat.
        </p>

        <div
            id="snCustomForm"
            class="card custom-fields"
            hidden>

            <h3 id="snFormTitle">
                Tambah sholat sunnah pribadi
            </h3>

            <form id="snForm">

                <label for="snName">
                    Nama sholat sunnah
                </label>

                <input
                    id="snName"
                    type="text"
                    maxlength="50"
                    required
                    placeholder="Contoh: Sholat Taubat">

                <label for="snNote">
                    Keterangan / panduan pribadi (opsional)
                </label>

                <textarea
                    id="snNote"
                    rows="3"
                    maxlength="500"
                    placeholder="Tujuan atau ketentuan ibadah"></textarea>

                <div class="row">

                    <button
                        class="primary"
                        type="submit">
                        Simpan jenis ibadah
                    </button>

                    <button
                        class="secondary"
                        type="button"
                        id="snFormCancel">
                        Batal
                    </button>

                </div>

            </form>

        </div>

        <div id="snCatalogGrid" class="grid"></div>

        <div class="toolbar">

            <strong id="snSelected">0 dipilih</strong>

            <button class="primary" id="snSave">
                Simpan pilihan ibadah
            </button>

            <button class="secondary" id="snCancel">
                Batal
            </button>

        </div>

    </section>

    <div
        id="snToast"
        class="toast"
        role="status"
        hidden>
    </div>

</main>

@include('partials.sunnah-history')
@include('partials.bottomnav')
@include('partials.sunnah-reminder')

<script defer src="{{ asset('js/sunnah-personal.js') }}"></script>

</body>
</html>
