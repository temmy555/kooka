<x-filament-panels::page>
    @php
        $dates = $this->getDates();
        $rows = $this->getRows();
        $summary = $this->getSummary();
        $rangeStart = \Illuminate\Support\Carbon::parse($dates[0]['date'])->translatedFormat('d M Y');
        $rangeEnd = \Illuminate\Support\Carbon::parse($dates[count($dates) - 1]['date'])->translatedFormat('d M Y');
    @endphp

    {{-- Toolbar navigasi + label rentang tanggal aktif, supaya jelas jendela 14 hari mana yang sedang dilihat tanpa harus menghitung dari kolom pertama tabel. --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <x-filament::button wire:click="previousWeek" color="gray" size="sm" icon="heroicon-o-chevron-left">
                Minggu sebelumnya
            </x-filament::button>
            <x-filament::button wire:click="resetWindow" color="primary" size="sm" icon="heroicon-o-calendar-days">
                Hari ini
            </x-filament::button>
            <x-filament::button wire:click="nextWeek" color="gray" size="sm" icon="heroicon-o-chevron-right" icon-position="after">
                Minggu berikutnya
            </x-filament::button>
        </div>
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
            {{ $rangeStart }} &ndash; {{ $rangeEnd }}
        </p>
    </div>

    {{-- Kartu ringkasan hari ini — jawab pertanyaan paling umum ("penuh atau tidak hari ini") tanpa perlu memindai seluruh grid. --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="fi-section rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Tipe kamar aktif</p>
            <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $summary['totalRooms'] }}</p>
        </div>
        <div class="fi-section rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Unit terpakai hari ini</p>
            <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $summary['bookedToday'] }}<span class="text-base font-normal text-gray-400"> / {{ $summary['totalUnits'] }}</span></p>
        </div>
        <div class="fi-section rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Sisa unit hari ini</p>
            <p class="mt-1 text-2xl font-semibold text-success-600 dark:text-success-400">{{ max($summary['totalUnits'] - $summary['bookedToday'], 0) }}</p>
        </div>
        <div class="fi-section rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Tipe kamar penuh hari ini</p>
            <p @class([
                'mt-1 text-2xl font-semibold',
                'text-danger-600 dark:text-danger-400' => $summary['fullyBookedRooms'] > 0,
                'text-gray-950 dark:text-white' => $summary['fullyBookedRooms'] === 0,
            ])>{{ $summary['fullyBookedRooms'] }}</p>
        </div>
    </div>

    <div class="fi-section overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-white/10">
                        <th class="sticky left-0 z-10 min-w-[10rem] bg-gray-50 p-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                            Tipe Kamar
                        </th>
                        @foreach ($dates as $col)
                            <th @class([
                                'p-2 text-center whitespace-nowrap min-w-[4.5rem] text-xs font-semibold uppercase tracking-wide',
                                'bg-primary-50 text-primary-700 dark:bg-primary-500/10 dark:text-primary-300' => $col['isToday'],
                                'bg-gray-50 text-gray-500 dark:bg-gray-800 dark:text-gray-400' => ! $col['isToday'] && $col['isWeekend'],
                                'text-gray-500 dark:text-gray-400' => ! $col['isToday'] && ! $col['isWeekend'],
                            ])>
                                <span class="block">{{ $col['day'] }}</span>
                                <span class="block text-sm font-bold {{ $col['isToday'] ? 'text-primary-700 dark:text-primary-300' : 'text-gray-700 dark:text-gray-200' }}">{{ $col['dayNum'] }}</span>
                                <span class="block font-normal normal-case">{{ $col['month'] }}</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="border-b border-gray-100 last:border-0 hover:bg-gray-50/60 dark:border-white/5 dark:hover:bg-white/5">
                            <td class="sticky left-0 z-10 bg-white p-3 font-medium whitespace-nowrap text-gray-950 dark:bg-gray-900 dark:text-white">
                                {{ $row['room']->name_id }}
                            </td>
                            @foreach ($dates as $col)
                                @php($cell = $row['cells'][$col['date']])
                                <td @class([
                                    'p-1.5 text-center align-middle',
                                    'bg-primary-50/40 dark:bg-primary-500/5' => $col['isToday'],
                                ])>
                                    <div @class([
                                        'mx-auto flex h-9 w-11 flex-col items-center justify-center rounded-lg text-sm font-semibold leading-none',
                                        'bg-danger-100 text-danger-700 dark:bg-danger-500/15 dark:text-danger-400' => $cell['percent'] >= 100,
                                        'bg-warning-100 text-warning-800 dark:bg-warning-500/15 dark:text-warning-300' => $cell['percent'] >= 70 && $cell['percent'] < 100,
                                        'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400' => $cell['percent'] < 70,
                                    ])
                                        title="{{ $cell['booked'] }} dari {{ $cell['total'] }} unit terpakai — sisa {{ $cell['remaining'] }}"
                                    >
                                        {{ $cell['remaining'] }}
                                    </div>
                                    <p class="mt-1 text-[11px] leading-none text-gray-400 dark:text-gray-500">{{ $cell['booked'] }}/{{ $cell['total'] }}</p>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="100%" class="p-6 text-center text-gray-500 dark:text-gray-400">
                                Belum ada tipe kamar aktif.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Legenda warna + penjelasan format sel, dipisah dari tabel supaya tabelnya sendiri tetap ringkas. --}}
    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-gray-500 dark:text-gray-400">
        <span class="flex items-center gap-1.5">
            <span class="h-2.5 w-2.5 rounded-full bg-success-500"></span> Tersedia lega
        </span>
        <span class="flex items-center gap-1.5">
            <span class="h-2.5 w-2.5 rounded-full bg-warning-500"></span> Hampir penuh (&ge;70%)
        </span>
        <span class="flex items-center gap-1.5">
            <span class="h-2.5 w-2.5 rounded-full bg-danger-500"></span> Penuh, tidak ada sisa unit
        </span>
        <span>Angka besar = sisa unit tersedia &middot; angka kecil = terpakai/total unit fisik.</span>
    </div>

    <p class="text-xs text-gray-400 dark:text-gray-500">
        Tanggal yang belum pernah dipesan dianggap penuh tersedia sesuai kolom "Unit fisik" tiap tipe kamar (Katalog &amp; Harga &rarr; Kamar). Baris/kolom ini murni baca — tidak membuat data baru di database.
    </p>
</x-filament-panels::page>
