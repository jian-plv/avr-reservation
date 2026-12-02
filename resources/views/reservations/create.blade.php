<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-navy">Book a room or equipment</h1>
        <p class="text-sm text-gray-500">Availability is checked automatically as you fill in the date and time.</p>
    </x-slot>

    @php
        $field = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-navy focus:ring-navy';
        $groups = $items->groupBy('category');
    @endphp

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('reservations.store') }}"
                  x-data="reservationForm({
                      items: @js($items),
                      old: @js(array_merge($prefill, old())),
                      checkUrl: '{{ route('slots.check') }}',
                  })"
                  class="rounded-lg bg-white p-5 sm:p-6 shadow-sm space-y-5">
                @csrf

                <div>
                    <x-input-label for="item_id" value="Room or equipment" />
                    <select id="item_id" name="item_id" x-model="form.item_id" required class="{{ $field }}">
                        <option value="">Choose one…</option>
                        @foreach ($groups as $category => $group)
                            <optgroup label="{{ str_replace('_', ' ', $category) }}">
                                @foreach ($group as $i)
                                    <option value="{{ $i->id }}">{{ $i->item_name }}@if ($i->category !== 'Room') ({{ $i->total_qty }} in stock)@endif</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('item_id')" class="mt-2" />
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <x-input-label for="res_date" value="Date" />
                        <input id="res_date" type="date" name="res_date" x-model="form.res_date" required
                               min="{{ now()->toDateString() }}" max="{{ now()->addDays(config('reservation.max_advance_days'))->toDateString() }}"
                               class="{{ $field }}"
                               :class="status === 'conflict' || status === 'error' ? '!border-red-500 !ring-1 !ring-red-500 bg-red-50' : ''">
                        <x-input-error :messages="$errors->get('res_date')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="start_time" value="Start time" />
                        <input id="start_time" type="time" name="start_time" x-model="form.start_time" required step="900"
                               min="{{ config('reservation.open_time') }}" max="{{ config('reservation.close_time') }}"
                               class="{{ $field }}"
                               :class="status === 'conflict' || status === 'error' ? '!border-red-500 !ring-1 !ring-red-500 bg-red-50' : ''">
                        <x-input-error :messages="$errors->get('start_time')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="end_time" value="End time" />
                        <input id="end_time" type="time" name="end_time" x-model="form.end_time" required step="900"
                               min="{{ config('reservation.open_time') }}" max="{{ config('reservation.close_time') }}"
                               class="{{ $field }}"
                               :class="status === 'conflict' || status === 'error' ? '!border-red-500 !ring-1 !ring-red-500 bg-red-50' : ''">
                        <x-input-error :messages="$errors->get('end_time')" class="mt-2" />
                    </div>
                </div>

                {{-- Quantity only applies to equipment; rooms are always a single unit. --}}
                <div x-show="item && !isRoom" x-cloak>
                    <x-input-label for="quantity" value="How many units?" />
                    <input id="quantity" type="number" name="quantity" x-model.number="form.quantity" min="1" :max="item?.total_qty"
                           class="{{ $field }} sm:w-40"
                           :class="status === 'conflict' ? '!border-red-500 !ring-1 !ring-red-500 bg-red-50' : ''">
                    <p class="mt-1 text-xs text-gray-500" x-text="item ? 'The school has ' + item.total_qty + ' in total.' : ''"></p>
                    <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
                </div>

                {{-- Live availability panel --}}
                <div x-show="status !== 'idle'" x-cloak role="status" aria-live="polite" class="rounded-md border p-4 text-sm"
                     :class="{
                         'border-gray-300 bg-gray-50 text-gray-700': status === 'checking',
                         'border-green-300 bg-green-50 text-green-800': status === 'ok',
                         'border-red-400 bg-red-50 text-red-800': status === 'conflict' || status === 'error',
                     }">
                    <p x-show="status === 'checking'">Checking availability…</p>

                    <p x-show="status === 'ok'" class="font-medium">
                        ✔ Available for this time<span x-show="item && !isRoom" x-text="' (' + remaining + ' of ' + item.total_qty + ' free)'"></span>.
                    </p>

                    <ul x-show="status === 'conflict' || status === 'error'" class="list-disc list-inside space-y-1 font-medium">
                        <template x-for="m in messages" :key="m"><li x-text="m"></li></template>
                    </ul>

                    <div x-show="conflicts.length" class="mt-3 border-t border-red-200 pt-2">
                        <p class="text-xs font-semibold mb-1">Already booked during this time:</p>
                        <ul class="space-y-1 text-xs">
                            <template x-for="c in conflicts" :key="c.time + c.section + c.teacher">
                                <li><span class="font-semibold" x-text="c.time"></span> · <span x-text="c.section"></span> (<span x-text="c.teacher"></span>, <span x-text="c.status"></span><span x-show="c.quantity > 1" x-text="', ' + c.quantity + ' units'"></span>)</li>
                            </template>
                        </ul>
                    </div>
                </div>

                <div>
                    <x-input-label for="section_name" value="Class section or club" />
                    <x-text-input id="section_name" name="section_name" :value="old('section_name')" class="mt-1 block w-full" placeholder="e.g. Grade 9 – Newton" required maxlength="100" />
                    <x-input-error :messages="$errors->get('section_name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="purpose" value="Purpose" />
                    <textarea id="purpose" name="purpose" rows="3" required maxlength="500" class="{{ $field }}" placeholder="What will the class do?">{{ old('purpose') }}</textarea>
                    <x-input-error :messages="$errors->get('purpose')" class="mt-2" />
                </div>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                    <a href="{{ route('schedule.index') }}" class="text-center text-sm text-navy underline">See the weekly schedule</a>
                    <x-primary-button x-bind:disabled="!canSubmit">Submit reservation</x-primary-button>
                </div>
                <p x-show="!canSubmit && status !== 'idle'" x-cloak class="text-right text-xs text-gray-500">
                    You can submit once the selected time is available.
                </p>
            </form>
        </div>
    </div>
</x-app-layout>
