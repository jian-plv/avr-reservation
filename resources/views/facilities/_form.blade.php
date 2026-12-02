@php $field = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-navy focus:ring-navy'; @endphp

<div x-data="{ category: '{{ old('category', $item->category ?? 'Room') }}' }" class="space-y-5">
    <div>
        <x-input-label for="item_name" value="Name" />
        <x-text-input id="item_name" name="item_name" :value="old('item_name', $item->item_name ?? '')" class="mt-1 block w-full" required />
        <x-input-error :messages="$errors->get('item_name')" class="mt-2" />
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="category" value="Category" />
            <select id="category" name="category" x-model="category" class="{{ $field }}">
                @foreach (\App\Models\FacilityEquipment::CATEGORIES as $c)
                    <option value="{{ $c }}">{{ str_replace('_', ' ', $c) }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('category')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="status" value="Status" />
            <select id="status" name="status" class="{{ $field }}">
                @foreach (\App\Models\FacilityEquipment::STATUSES as $s)
                    <option value="{{ $s }}" @selected(old('status', $item->status ?? 'Available') === $s)>{{ $s }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('status')" class="mt-2" />
        </div>
    </div>

    <div x-show="category !== 'Room'" x-cloak>
        <x-input-label for="total_qty" value="Total quantity owned" />
        <input id="total_qty" type="number" name="total_qty" min="1" max="1000" value="{{ old('total_qty', $item->total_qty ?? 1) }}"
               class="{{ $field }} sm:w-40" :disabled="category === 'Room'">
        <x-input-error :messages="$errors->get('total_qty')" class="mt-2" />
    </div>
    <p x-show="category === 'Room'" class="text-sm text-gray-500">A room is always one bookable unit.</p>
</div>
