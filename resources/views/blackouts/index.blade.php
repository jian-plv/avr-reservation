<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-navy">Maintenance blackout dates</h1>
        <p class="text-sm text-gray-500">Dates when a room or item cannot be booked (repairs, inventory, school events).</p>
    </x-slot>

    @php $field = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-navy focus:ring-navy'; @endphp

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-6 lg:grid-cols-5">
            <form method="POST" action="{{ route('blackouts.store') }}" class="lg:col-span-2 rounded-lg bg-white p-5 shadow-sm space-y-4 self-start">
                @csrf
                <h2 class="font-semibold text-navy">Add a blackout</h2>
                <div>
                    <x-input-label for="item_id" value="Applies to" />
                    <select id="item_id" name="item_id" class="{{ $field }}">
                        <option value="">Everything (school-wide)</option>
                        @foreach ($items as $i)
                            <option value="{{ $i->id }}" @selected(old('item_id') == $i->id)>{{ $i->item_name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('item_id')" class="mt-2" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-input-label for="start_date" value="From" />
                        <input id="start_date" type="date" name="start_date" value="{{ old('start_date') }}" min="{{ now()->toDateString() }}" required class="{{ $field }}">
                        <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="end_date" value="Until" />
                        <input id="end_date" type="date" name="end_date" value="{{ old('end_date') }}" min="{{ now()->toDateString() }}" required class="{{ $field }}">
                        <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                    </div>
                </div>
                <div>
                    <x-input-label for="reason" value="Reason" />
                    <x-text-input id="reason" name="reason" :value="old('reason')" class="mt-1 block w-full" placeholder="e.g. Aircon repair" required />
                    <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                </div>
                <x-primary-button class="w-full">Save blackout</x-primary-button>
            </form>

            <section class="lg:col-span-3 rounded-lg bg-white shadow-sm">
                <h2 class="px-5 py-3 border-b font-semibold text-navy">Current and upcoming</h2>
                <ul class="divide-y">
                    @forelse ($blackouts as $b)
                        <li class="flex items-start justify-between gap-3 px-5 py-3 text-sm">
                            <div>
                                <div class="font-medium">{{ $b->item->item_name ?? 'Everything (school-wide)' }}</div>
                                <div class="text-gray-500">
                                    {{ $b->start_date->format('M j') }}@if (! $b->start_date->eq($b->end_date)) – {{ $b->end_date->format('M j') }}@endif, {{ $b->end_date->format('Y') }} · {{ $b->reason }}
                                </div>
                            </div>
                            <form method="POST" action="{{ route('blackouts.destroy', $b) }}" onsubmit="return confirm('Remove this blackout?')">
                                @csrf @method('DELETE')
                                <button class="font-semibold text-red-700 hover:underline">Remove</button>
                            </form>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-gray-500">No blackout dates are set.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-app-layout>
