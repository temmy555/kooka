<x-filament-widgets::widget>
    @php
        $data = $this->getViewData();
        $needCheckIn = $data['needCheckIn'];
        $needCheckOut = $data['needCheckOut'];
        $upcomingCheckIns = $data['upcomingCheckIns'];
    @endphp

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 mb-4">
        <x-filament::section heading="Perlu Check-in Hari Ini">
            @if ($needCheckIn->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">Tidak ada booking yang perlu check-in hari ini.</p>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-white/10">
                    @foreach ($needCheckIn as $booking)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <div>
                                <p class="text-sm font-medium text-gray-950 dark:text-white">{{ $booking->guest_name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $booking->code }}</p>
                            </div>
                            <x-filament::badge color="primary">{{ ucfirst($booking->status) }}</x-filament::badge>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>

        <x-filament::section heading="Perlu Check-out Hari Ini">
            @if ($needCheckOut->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">Tidak ada booking yang perlu check-out hari ini.</p>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-white/10">
                    @foreach ($needCheckOut as $booking)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <div>
                                <p class="text-sm font-medium text-gray-950 dark:text-white">{{ $booking->guest_name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $booking->code }}</p>
                            </div>
                            <x-filament::badge color="warning">Checked-in</x-filament::badge>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
    </div>

    {{-- Persiapan check-in 3 hari ke depan (H+1 s/d H+3) — supaya Front Desk/
         Owner bisa follow-up tamu atau menyiapkan kamar SEBELUM hari-H,
         bukan cuma reaktif di hari kedatangan. --}}
    <x-filament::section heading="Persiapan Check-in — 3 Hari ke Depan">
        @if ($upcomingCheckIns->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">Tidak ada booking yang check-in dalam 3 hari ke depan.</p>
        @else
            <ul class="divide-y divide-gray-100 dark:divide-white/10">
                @foreach ($upcomingCheckIns as $row)
                    <li class="flex items-center justify-between gap-3 py-2">
                        <div>
                            <p class="text-sm font-medium text-gray-950 dark:text-white">{{ $row['booking']->guest_name }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $row['booking']->code }}
                                @if ($row['roomNames'])
                                    &middot; {{ $row['roomNames'] }}
                                @endif
                                &middot; {{ $row['booking']->guest_phone }}
                            </p>
                        </div>
                        <div class="text-right">
                            <x-filament::badge color="gray">H+{{ $row['daysAway'] }}</x-filament::badge>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ \Illuminate\Support\Carbon::parse($row['checkin'])->translatedFormat('d M Y') }}
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
