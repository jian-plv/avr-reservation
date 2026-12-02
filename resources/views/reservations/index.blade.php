<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-semibold text-navy">{{ auth()->user()->isFaculty() ? 'My reservations' : 'All reservations' }}</h1>
            @if (auth()->user()->isFaculty())
                <a href="{{ route('reservations.create') }}" class="rounded-md bg-navy px-4 py-2 text-sm font-semibold text-white hover:bg-navy-700">New reservation</a>
            @endif
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <label for="status" class="text-sm text-gray-600">Status</label>
                <select id="status" name="status" onchange="this.form.submit()" class="rounded-md border-gray-300 text-sm focus:border-navy focus:ring-navy">
                    <option value="">All</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ str_replace('_', ' ', $s) }}</option>
                    @endforeach
                </select>
                <noscript><button class="text-sm underline">Filter</button></noscript>
            </form>

            <div class="rounded-lg bg-white shadow-sm overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3 font-semibold">When</th>
                            <th class="px-4 py-3 font-semibold">Item</th>
                            <th class="px-4 py-3 font-semibold">Section / purpose</th>
                            @unless (auth()->user()->isFaculty())<th class="px-4 py-3 font-semibold">Teacher</th>@endunless
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($reservations as $r)
                            <tr class="align-top">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-medium">{{ $r->res_date->format('D, M j, Y') }}</div>
                                    <div class="text-gray-500">{{ $r->time_range }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    {{ $r->item->item_name }}
                                    @if ($r->quantity > 1)<span class="text-gray-500">× {{ $r->quantity }}</span>@endif
                                </td>
                                <td class="px-4 py-3 max-w-xs">
                                    <div class="font-medium">{{ $r->section_name }}</div>
                                    <div class="text-gray-500">{{ $r->purpose }}</div>
                                    @if ($r->rejection_reason)<div class="mt-1 text-red-700">Reason: {{ $r->rejection_reason }}</div>@endif
                                    @if ($r->condition_notes)<div class="mt-1 text-gray-600">Return notes: {{ $r->condition_notes }}</div>@endif
                                </td>
                                @unless (auth()->user()->isFaculty())<td class="px-4 py-3">{{ $r->user->name }}</td>@endunless
                                <td class="px-4 py-3"><x-status-badge :status="$r->status" /></td>
                                <td class="px-4 py-3 text-right">
                                    @can('cancel', $r)
                                        <form method="POST" action="{{ route('reservations.cancel', $r) }}" onsubmit="return confirm('Cancel this reservation?')">
                                            @csrf @method('PATCH')
                                            <button class="text-sm font-semibold text-red-700 hover:underline">Cancel</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-gray-500">No reservations found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $reservations->links() }}
        </div>
    </div>
</x-app-layout>
