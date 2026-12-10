<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - SholatYuk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet">
    <style>
        .font-serif-custom {
            font-family: 'Playfair Display', Georgia, serif;
        }

        .font-sans-custom {
            font-family: 'DM Sans', Arial, sans-serif;
        }
    </style>
</head>

<body
    class="bg-[#f7f7f2] font-sans-custom min-h-screen text-[#18251e] selection:bg-[#315c46] selection:text-white pb-28 md:pb-12">

    @include('partials.navbar')

    <main class="max-w-3xl mx-auto px-4 mt-8">

        <div class="mb-8">
            <h1 class="text-3xl font-serif-custom font-semibold text-[#18251e]">Pengaturan Profil</h1>
            <p class="text-[#68736b] mt-2">Kelola informasi pribadi dan preferensi ibadahmu.</p>
        </div>

        @if (session('success'))
            <div class="mb-6 p-4 bg-[#e8eee7] text-[#214633] rounded-xl text-sm font-medium border border-[#d5e0d4]">
                ✓ {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

            <!-- Kolom Kiri: Informasi Pribadi -->
            <div class="md:col-span-1">
                <div
                    class="bg-white p-6 rounded-3xl shadow-[0_4px_20px_-4px_rgba(24,37,30,0.05)] border border-[#e4e7df] flex flex-col items-center text-center">
                    <div
                        class="w-24 h-24 bg-[#315c46] text-white rounded-full flex items-center justify-center text-4xl font-bold mb-4 shadow-md">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>
                    <h2 class="text-xl font-bold text-[#18251e]">{{ Auth::user()->name }}</h2>
                    <p class="text-sm text-[#68736b] mb-4">{{ Auth::user()->email }}</p>

                    <span
                        class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-[#f7f7f2] text-[#315c46] border border-[#e4e7df] capitalize">
                        Gender: {{ Auth::user()->gender ?? 'Belum diatur' }}
                    </span>

                    <!-- Tombol Logout -->
                    <div class="w-full mt-4 pt-6 border-t border-[#e4e7df]">
                        <form action="{{ url('/logout') }}" method="POST" class="w-full">
                            @csrf
                            <button type="submit"
                                class="w-full flex items-center justify-center gap-2 text-red-600 font-medium text-sm py-2.5 px-4 rounded-xl hover:bg-red-50 transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                Keluar Akun
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Pengaturan Notifikasi & Preferensi -->
            <div class="md:col-span-2">
                <div
                    class="bg-white p-8 rounded-3xl shadow-[0_4px_20px_-4px_rgba(24,37,30,0.05)] border border-[#e4e7df]">
                    <h3 class="text-lg font-bold text-[#18251e] mb-6">Preferensi Notifikasi & Mode</h3>

                    <!-- Form untuk update toggle -->
                    <form action="{{ url('/profile/update-preferences') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="space-y-6">

                            <!-- Toggle Mode DnD -->
                            <div class="flex items-center justify-between border-b border-[#e4e7df] pb-4">
                                <div>
                                    <div class="font-medium text-[#18251e]">Do Not Disturb</div>
                                    <div class="text-sm text-[#68736b]">Nonaktifkan semua notifikasi.</div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="dnd" id="toggle-dnd" value="1"
                                        class="sr-only peer" {{ Auth::user()->dnd ? 'checked' : '' }}>
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-[#315c46]/50 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#315c46]">
                                    </div>
                                </label>
                            </div>

                            @if (Auth::user()->gender === 'P')
                                <!-- Toggle Mode Libur khusus perempuan -->
                                <div class="flex items-center justify-between border-b border-[#e4e7df] pb-4">
                                    <div>
                                        <div class="font-medium text-[#18251e]">
                                            Mode Libur (Haid/Nifas)
                                        </div>
                                        <div class="text-sm text-[#68736b]">
                                            Jeda pencatatan sholat wajib dan perhitungan streak
                                            selama masa haid atau nifas.
                                        </div>
                                    </div>

                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" name="mode_libur" id="toggle-libur" value="1"
                                            class="sr-only peer" {{ Auth::user()->mode_libur ? 'checked' : '' }}>
                                        <div
                                            class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-[#315c46]/50 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#315c46]">
                                        </div>
                                    </label>
                                </div>
                            @endif

                            <!-- Toggle Notif Adzan -->
                            <div class="flex items-center justify-between border-b border-[#e4e7df] pb-4">
                                <div>
                                    <div class="font-medium text-[#18251e]">Notifikasi Adzan</div>
                                    <div class="text-sm text-[#68736b]">Putar suara adzan saat waktu sholat tiba.</div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="notif_adzan_aktif" id="toggle-adzan" value="1"
                                        class="sr-only peer" {{ Auth::user()->notif_adzan_aktif ? 'checked' : '' }}>
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-[#315c46]/50 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#315c46]">
                                    </div>
                                </label>
                            </div>

                            <!-- Toggle Notif Dalil -->
                            <div class="flex items-center justify-between pb-2">
                                <div>
                                    <div class="font-medium text-[#18251e]">Notifikasi Dalil Harian</div>
                                    <div class="text-sm text-[#68736b]">Terima kutipan ayat atau hadits inspiratif
                                        setiap
                                        pagi.</div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="notif_dalil_aktif" id="toggle-dalil" value="1"
                                        class="sr-only peer" {{ Auth::user()->notif_dalil_aktif ? 'checked' : '' }}>
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-[#315c46]/50 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#315c46]">
                                    </div>
                                </label>
                            </div>

                        </div>

                        <div class="mt-8 flex justify-end">
                            <button type="submit"
                                class="bg-[#315c46] text-white px-6 py-2.5 rounded-full font-medium hover:bg-[#214633] transition-colors focus:ring-2 focus:ring-offset-2 focus:ring-[#315c46]">
                                Simpan Preferensi
                            </button>
                        </div>
                    </form>

                </div>

                <!-- Kartu Sinkronisasi Kontak (UC-03) -->
                <div
                    class="mt-6 bg-white p-8 rounded-3xl shadow-[0_4px_20px_-4px_rgba(24,37,30,0.05)] border border-[#e4e7df] flex items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-lg font-bold text-[#18251e]">Sambungkan dengan Kontak</h3>
                            <span
                                class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ Auth::user()->sync_kontak ? 'bg-[#e8eee7] text-[#315c46] border border-[#d5e0d4]' : 'bg-gray-100 text-[#68736b]' }}">
                                {{ Auth::user()->sync_kontak ? 'Aktif (Allow)' : 'Nonaktif' }}
                            </span>
                        </div>
                        <p class="text-sm text-[#68736b] mt-1">
                            Temukan teman sesama gender dari daftar kontak perangkatmu secara otomatis.
                        </p>
                    </div>

                    <a href="{{ route('profile.contact') }}"
                        class="shrink-0 bg-[#f7f7f2] hover:bg-[#315c46] text-[#315c46] hover:text-white border border-[#315c46]/20 px-5 py-2.5 rounded-full text-sm font-medium transition-colors">
                        Atur Kontak →
                    </a>
                </div>
            </div>
        </div>
    </main>

    @include('partials.bottomnav')

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const dndToggle = document.getElementById('toggle-dnd');
            const adzanToggle = document.getElementById('toggle-adzan');
            const dalilToggle = document.getElementById('toggle-dalil');

            if (dndToggle && adzanToggle && dalilToggle) {
                dndToggle.addEventListener('change', function() {
                    if (this.checked) {
                        adzanToggle.checked = false;
                        dalilToggle.checked = false;
                    }
                });

                const turnOffDnd = function() {
                    if (this.checked) {
                        dndToggle.checked = false;
                    }
                };

                adzanToggle.addEventListener('change', turnOffDnd);
                dalilToggle.addEventListener('change', turnOffDnd);
            }
        });
    </script>

</body>

</html>
