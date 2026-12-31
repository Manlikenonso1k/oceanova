<x-filament-panels::page>
    <div class="flex flex-wrap items-center gap-3">
        <x-filament::button color="gray" wire:click="move(-14)">Earlier</x-filament::button>
        <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="from" aria-label="Start date" /></x-filament::input.wrapper>
        <x-filament::button color="gray" wire:click="move(14)">Later</x-filament::button>
    </div>

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <table class="w-full text-sm">
            <thead>
                <tr>
                    <th class="px-4 py-3 text-start font-semibold">Room or tent</th>
                    @foreach ($days as $day)
                        <th class="px-2 py-3 text-center font-medium">{{ $day->format('D') }}<br>{{ $day->format('j M') }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr class="border-t border-gray-200 dark:border-white/10">
                        <th class="whitespace-nowrap px-4 py-3 text-start font-medium">{{ $row['name'] }}</th>
                        @foreach ($row['free'] as $free)
                            <td class="px-2 py-3 text-center">
                                <x-filament::badge :color="$free ? 'success' : 'danger'">{{ $row['room'] ? ($free ?: 'Full') : ($free ? 'Free' : 'Taken') }}</x-filament::badge>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
