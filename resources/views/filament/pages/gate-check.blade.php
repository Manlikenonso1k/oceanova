<x-filament-panels::page>
    {{-- A USB card reader types the card number and presses Enter. On Android, Chrome can read the card itself. --}}
    <div class="max-w-2xl space-y-6"
        x-data="{
            nfc: 'NDEFReader' in window, reading: false, problem: '',
            async read() {
                try {
                    const reader = new NDEFReader();
                    await reader.scan();
                    this.reading = true;
                    reader.onreading = (e) => $wire.check(e.serialNumber);
                } catch (e) { this.problem = 'This phone did not allow card reading. Turn on NFC and try again.'; }
            }
        }">
        <form wire:submit="check()" class="space-y-4">
            <div class="flex gap-3">
                <x-filament::button type="button" wire:click="$set('kind', 'entrance')" :color="$kind === 'entrance' ? 'primary' : 'gray'">Entrance</x-filament::button>
                <x-filament::button type="button" wire:click="$set('kind', 'swim')" :color="$kind === 'swim' ? 'primary' : 'gray'">Swimming</x-filament::button>
            </div>
            <label for="gate-code" class="block text-sm font-medium">Tap the card, or type a member number (OCN-...) or room booking (RM-...)</label>
            <div class="flex gap-3">
                <x-filament::input.wrapper class="flex-1"><x-filament::input id="gate-code" type="text" wire:model="code" autofocus autocomplete="off" /></x-filament::input.wrapper>
                <x-filament::button type="submit">Check</x-filament::button>
            </div>
            <div x-show="nfc" x-cloak>
                <x-filament::button type="button" color="gray" x-on:click="read()" x-show="!reading">Read cards with this phone</x-filament::button>
                <p x-show="reading" class="text-sm">Ready. Hold a card to the back of the phone.</p>
                <p x-show="problem" x-text="problem" class="text-sm text-danger-600"></p>
            </div>
        </form>

        @if ($result)
            <div role="status" class="rounded-xl p-6 text-white" style="background: {{ $result['allowed'] ? '#15803d' : '#b91c1c' }}">
                <p class="text-3xl font-bold">{{ $result['allowed'] ? 'Let in' : 'Do not let in' }}</p>
                <p class="mt-1 text-lg">{{ $result['message'] }}</p>
                @if ($result['name'])
                    <dl class="mt-4 grid grid-cols-2 gap-x-6 gap-y-2">
                        <dt>Name</dt><dd class="font-semibold">{{ $result['name'] }}</dd>
                        <dt>{{ $result['type'] === 'guest' ? 'Room' : 'Tier' }}</dt><dd class="font-semibold">{{ $result['plan'] }}</dd>
                        <dt>Valid until</dt><dd class="font-semibold">{{ $result['valid_until'] ? \Illuminate\Support\Carbon::parse($result['valid_until'])->format('j M Y') : 'Not started' }}</dd>
                        @if ($result['type'] === 'member')
                            <dt>Visits left this month</dt><dd class="font-semibold">{{ $result['unlimited'] ? 'Unlimited' : $result['visits_left'] }}</dd>
                            <dt>Off food and drinks</dt><dd class="font-semibold">{{ $result['food_discount'] }}%</dd>
                        @endif
                    </dl>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
