<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-navy">Utilization report</h1>
        <p class="text-sm text-gray-500">How much each room and item was booked in the selected period.</p>
    </x-slot>

    @php
        $totalRequests = $statusCounts->sum();
        $totalHours = $utilization->sum('hours_booked');
    @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <form method="GET" class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="from" class="block text-xs font-medium text-gray-600">From</label>
                    <input id="from" type="date" name="from" value="{{ $from }}" class="mt-1 rounded-md border-gray-300 text-sm focus:border-navy focus:ring-navy">
                </div>
                <div>
                    <label for="to" class="block text-xs font-medium text-gray-600">To</label>
                    <input id="to" type="date" name="to" value="{{ $to }}" class="mt-1 rounded-md border-gray-300 text-sm focus:border-navy focus:ring-navy">
                </div>
                <x-primary-button>Update</x-primary-button>
                <a href="{{ route('reports.export', ['from' => $from, 'to' => $to]) }}"
                   class="rounded-md bg-gold px-4 py-2 text-sm font-semibold text-navy hover:bg-gold-400">Download CSV</a>
            </form>
            <x-input-error :messages="$errors->get('to')" />

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-lg bg-white p-4 shadow-sm border-l-4 border-gold">
                    <div class="text-3xl font-bold text-navy">{{ $totalRequests }}</div><div class="text-sm text-gray-600">Requests</div>
                </div>
                <div class="rounded-lg bg-white p-4 shadow-sm border-l-4 border-gold">
                    <div class="text-3xl font-bold text-navy">{{ round($totalHours, 1) }}</div><div class="text-sm text-gray-600">Booked hours (approved)</div>
                </div>
                <div class="rounded-lg bg-white p-4 shadow-sm border-l-4 border-gold">
                    <div class="text-3xl font-bold text-navy">{{ ($statusCounts['Approved'] ?? 0) + ($statusCounts['Checked_Out'] ?? 0) + ($statusCounts['Returned'] ?? 0) }}</div><div class="text-sm text-gray-600">Approved</div>
                </div>
                <div class="rounded-lg bg-white p-4 shadow-sm border-l-4 border-gold">
                    <div class="text-3xl font-bold text-navy">{{ ($statusCounts['Rejected'] ?? 0) + ($statusCounts['Cancelled'] ?? 0) }}</div><div class="text-sm text-gray-600">Rejected or cancelled</div>
                </div>
            </div>

            <div class="rounded-lg bg-white shadow-sm overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Item</th>
                            <th class="px-4 py-3 font-semibold">Category</th>
                            <th class="px-4 py-3 font-semibold text-right">Requests</th>
                            <th class="px-4 py-3 font-semibold text-right">Approved</th>
                            <th class="px-4 py-3 font-semibold text-right">Cancelled</th>
                            <th class="px-4 py-3 font-semibold text-right">Rejected</th>
                            <th class="px-4 py-3 font-semibold text-right">Booked hours</th>
                            <th class="px-4 py-3 font-semibold text-right">Returned with notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($utilization as $row)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $row->item_name }}</td>
                                <td class="px-4 py-3">{{ str_replace('_', ' ', $row->category) }}</td>
                                <td class="px-4 py-3 text-right">{{ $row->total_requests }}</td>
                                <td class="px-4 py-3 text-right">{{ $row->fulfilled }}</td>
                                <td class="px-4 py-3 text-right">{{ $row->cancelled }}</td>
                                <td class="px-4 py-3 text-right">{{ $row->rejected }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-navy">{{ round($row->hours_booked, 1) }}</td>
                                <td class="px-4 py-3 text-right">{{ $row->with_notes }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-10 text-center text-gray-500">No reservations in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($topUsers->isNotEmpty())
                <section class="rounded-lg bg-white shadow-sm max-w-md">
                    <h2 class="px-5 py-3 border-b font-semibold text-navy">Most active teachers</h2>
                    <ul class="divide-y text-sm">
                        @foreach ($topUsers as $u)
                            <li class="flex justify-between px-5 py-2"><span>{{ $u->name }}</span><span class="font-semibold">{{ $u->total }}</span></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
