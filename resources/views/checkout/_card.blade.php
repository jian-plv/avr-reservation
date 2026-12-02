<article x-data="{ returning: false }"
         @class(['rounded-lg bg-white p-4 shadow-sm border-l-4', 'border-red-500' => $overdue, 'border-gold' => ! $overdue])>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="text-sm">
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="font-semibold text-navy">{{ $r->item->item_name }}@if ($r->quantity > 1) <span class="text-gray-500">× {{ $r->quantity }}</span>@endif</h3>
                <x-status-badge :status="$r->status" />
            </div>
            <p class="text-gray-600">
                @if ($overdue){{ $r->res_date->format('M j') }}, @endif{{ $r->time_range }} · {{ $r->user->name }} · {{ $r->section_name }}
            </p>
            @if ($r->checked_out_at)<p class="text-xs text-gray-500">Released {{ $r->checked_out_at->format('g:i A') }}</p>@endif
            @if ($r->status === 'Returned' && $r->condition_notes)<p class="text-xs text-gray-600">Notes: {{ $r->condition_notes }}</p>@endif
        </div>

        <div class="flex gap-2">
            @can('checkOut', $r)
                <form method="POST" action="{{ route('reservations.checkout', $r) }}">
                    @csrf @method('PATCH')
                    <x-primary-button>Check out</x-primary-button>
                </form>
            @endcan
            @can('returnItem', $r)
                <button type="button" @click="returning = !returning"
                        class="rounded-md bg-gold px-4 py-2 text-sm font-semibold text-navy hover:bg-gold-400">Return</button>
            @endcan
        </div>
    </div>

    @can('returnItem', $r)
        <form x-show="returning" x-cloak method="POST" action="{{ route('reservations.return', $r) }}" class="mt-3 space-y-2">
            @csrf @method('PATCH')
            <label for="notes-{{ $r->id }}" class="block text-sm font-medium text-gray-700">Condition on return (optional)</label>
            <textarea id="notes-{{ $r->id }}" name="condition_notes" rows="2" maxlength="500"
                      placeholder="e.g. Complete. Lens cap missing."
                      class="w-full rounded-md border-gray-300 text-sm focus:border-navy focus:ring-navy"></textarea>
            <x-primary-button>Confirm return</x-primary-button>
        </form>
    @endcan
</article>
