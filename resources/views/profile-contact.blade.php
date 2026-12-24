<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sambungkan dengan Kontak - SholatYuk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600&display=swap');

        .font-serif-custom {
            font-family: 'Playfair Display', serif;
        }

        .font-sans-custom {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>

<body class="bg-[#f7f8f4] font-sans-custom min-h-screen text-gray-800 selection:bg-[#2a4d38] selection:text-white pb-12">

    <header class="w-full bg-white shadow-sm py-4 px-8 mb-8 flex justify-between items-center">
        <a href="{{ url('/home') }}" class="flex items-center gap-2 text-[#2a4d38] font-bold text-xl">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
            </svg>
            SholatYuk
        </a>
        <a href="{{ route('profile') }}"
            class="text-sm font-medium text-gray-500 hover:text-[#2a4d38] transition-colors">
            ← Kembali ke Profil
        </a>
    </header>

    <main class="max-w-2xl mx-auto px-4">

        <div class="mb-8">
            <h1 class="text-3xl font-serif-custom text-[#1a3023]">Allow connect to Contact</h1>
            <p class="text-gray-500 mt-2 text-sm leading-relaxed">
                Kami hanya mengakses informasi kontak perangkat atas persetujuanmu, dan data tersebut digunakan
                semata-mata untuk menghubungkanmu dengan pengguna sesama gender di platform <strong>SholatYuk</strong>.
            </p>
        </div>

        @if (session('success'))
            <div class="mb-6 p-4 bg-green-50 text-green-700 rounded-xl text-sm font-medium border border-green-200">
                ✓ {{ session('success') }}
            </div>
        @endif

        @if (session('info'))
            <div class="mb-6 p-4 bg-gray-100 text-gray-700 rounded-xl text-sm font-medium border border-gray-200">
                {{ session('info') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 p-4 bg-red-50 text-red-700 rounded-xl text-sm font-medium border border-red-200">
                ⚠ {{ session('error') }}
            </div>
        @endif

        <div class="bg-white p-8 rounded-3xl shadow-[0_4px_20px_-4px_rgba(0,0,0,0.05)] border border-gray-100">
            <h2 class="text-lg font-bold text-[#1a3023] mb-1">Izinkan SholatYuk mengakses kontakmu?</h2>
            <p class="text-xs text-gray-400 mb-6">Your contact privacy is secured with us.</p>

            <form action="{{ route('profile.contact.sync') }}" method="POST" class="space-y-4">
                @csrf

                <label
                    class="flex items-center justify-between p-4 rounded-2xl border cursor-pointer transition-colors {{ $user->sync_kontak ? 'border-[#2a4d38] bg-[#f7f8f4]' : 'border-gray-200 hover:border-gray-300' }}">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="consent" value="allow" {{ $user->sync_kontak ? 'checked' : '' }}
                            class="w-4 h-4 text-[#2a4d38] focus:ring-[#2a4d38]">
                        <div>
                            <div class="font-semibold text-[#1a3023] text-sm">Allow</div>
                            <div class="text-xs text-gray-500">Sinkronkan kontak dan tambahkan teman sesama gender
                                secara otomatis.</div>
                        </div>
                    </div>
                </label>

                <label
                    class="flex items-center justify-between p-4 rounded-2xl border cursor-pointer transition-colors {{ !$user->sync_kontak ? 'border-[#2a4d38] bg-[#f7f8f4]' : 'border-gray-200 hover:border-gray-300' }}">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="consent" value="dont_allow"
                            {{ !$user->sync_kontak ? 'checked' : '' }}
                            class="w-4 h-4 text-[#2a4d38] focus:ring-[#2a4d38]">
                        <div>
                            <div class="font-semibold text-[#1a3023] text-sm">Don't allow</div>
                            <div class="text-xs text-gray-500">Jangan akses kontak perangkat dan biarkan daftar
                                pertemanan tetap.</div>
                        </div>
                    </div>
                </label>

                <div class="pt-4 flex items-center justify-between gap-4">
                    <button type="submit"
                        class="bg-[#2a4d38] text-white px-6 py-2.5 rounded-full text-sm font-medium hover:bg-[#1f3a2a] transition-colors focus:ring-2 focus:ring-offset-2 focus:ring-[#2a4d38]">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>

            <div class="mt-6 pt-4 border-t border-gray-100 flex justify-between items-center">
                <span class="text-xs text-gray-400">Simulasi Pengujian (Alternate Flow):</span>
                <form action="{{ route('profile.contact.sync') }}" method="POST">
                    @csrf
                    <input type="hidden" name="consent" value="blocked_demo">
                    <button type="submit" class="text-xs text-gray-500 hover:text-red-600 underline transition-colors">
                        Simulasikan Izin Kontak Diblokir Perangkat
                    </button>
                </form>
            </div>
        </div>

        @if ($user->sync_kontak && count($syncedContacts) > 0)
            <div class="mt-8 bg-white p-8 rounded-3xl shadow-[0_4px_20px_-4px_rgba(0,0,0,0.05)] border border-gray-100">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h3 class="text-lg font-bold text-[#1a3023]">Kontak Perangkat Terdeteksi</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Filter otomatis sesama gender
                            ({{ $user->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}) diterapkan.</p>
                    </div>
                    <a href="{{ route('teman.index') }}" class="text-sm font-medium text-[#2a4d38] hover:underline">
                        Lihat Daftar Teman →
                    </a>
                </div>

                <div class="divide-y divide-gray-100">
                    @foreach ($syncedContacts as $item)
                        <div class="py-3.5 flex items-center justify-between gap-4">
                            <div>
                                <div class="font-semibold text-sm text-[#1a3023]">{{ $item['contact_name'] }}</div>
                                <div class="text-xs text-gray-400">{{ $item['phone'] }}</div>
                            </div>

                            @if ($item['status'] === 'connected')
                                <span
                                    class="px-3 py-1 rounded-full text-xs font-medium bg-green-50 text-[#2a4d38] border border-green-200">
                                    ✓ Terhubung di Pertemanan
                                </span>
                            @elseif ($item['status'] === 'different_gender')
                                <span
                                    class="px-3 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200"
                                    title="FR-04: Interaksi sosial dibatasi sesama gender">
                                    Beda Gender (Dilewati)
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-500">
                                    Belum Terdaftar
                                </span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </main>

    @vite('resources/js/app.js')

</body>

</html>
