@if (Auth::user()->gender === 'P')

    @php
        $liburAktif = (bool) Auth::user()->mode_libur;
        $mulaiLibur = Auth::user()->tgl_mulai_libur;
        $jumlahHariLibur = 0;

        if ($liburAktif && $mulaiLibur) {
            $jumlahHariLibur = max(
                1,
                (int) \Carbon\Carbon::parse($mulaiLibur)
                    ->startOfDay()
                    ->diffInDays(\Carbon\Carbon::today()) + 1
            );
        }
    @endphp

    <div class="border-b border-[#e4e7df] pb-4">

        <div class="flex items-center justify-between gap-4">

            <div>
                <div class="font-medium text-[#18251e]">
                    Mode Libur (Haid/Nifas)
                </div>

                <div class="text-sm text-[#68736b]">
                    Jeda pencatatan sholat dan reminder pribadi
                    selama masa haid atau nifas.
                </div>
            </div>

            <label class="relative inline-flex items-center cursor-pointer shrink-0">

                <input
                    type="checkbox"
                    name="mode_libur"
                    id="toggle-libur"
                    value="1"
                    aria-label="Mode Libur"
                    class="sr-only peer"
                    {{ $liburAktif ? 'checked' : '' }}>

                <div class="w-11 h-6 bg-gray-200
                    peer-focus:outline-none
                    peer-focus:ring-2
                    peer-focus:ring-[#315c46]/50
                    rounded-full peer
                    peer-checked:after:translate-x-full
                    peer-checked:after:border-white
                    after:content-['']
                    after:absolute
                    after:top-[2px]
                    after:left-[2px]
                    after:bg-white
                    after:border-gray-300
                    after:border
                    after:rounded-full
                    after:h-5
                    after:w-5
                    after:transition-all
                    peer-checked:bg-[#315c46]">
                </div>

            </label>

        </div>

        @if ($liburAktif)

            <div class="mt-4 px-4 py-3 rounded-xl
                bg-[#e8eee7] border border-[#d5e0d4]">

                <p class="text-sm font-semibold text-[#365746]">
                    Mode Libur aktif

                    @if ($jumlahHariLibur > 0)
                        · Hari ke-{{ $jumlahHariLibur }}
                    @endif
                </p>

                @if ($mulaiLibur)

                    <p class="text-sm text-[#365746] mt-1">
                        Mulai:
                        {{ \Carbon\Carbon::parse($mulaiLibur)
                            ->locale('id')
                            ->translatedFormat('d F Y') }}
                    </p>

                @endif

                <p class="text-xs text-[#68736b] mt-2">
                    Pencatatan ibadah dan reminder pribadi dijeda.
                </p>

            </div>

        @endif

    </div>

@endif
