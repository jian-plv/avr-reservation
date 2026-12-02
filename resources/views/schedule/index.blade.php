<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-navy">Weekly schedule</h1>
        <p class="text-sm text-gray-500">See what is free and what is taken. Click an open slot to book it.</p>
    </x-slot>

    @php
        $prev = $weekStart->copy()->subWeek()->toDateString();
        $next = $weekStart->copy()->addWeek()->toDateString();
        $weekEnd = $weekStart->copy()->addDays(5);
        $cellStyle = [
            'open' => 'bg-green-50 text-green-800 hover:bg-green-100',
            'partial' => 'bg-gold-200 text-navy',
            'full' => 'bg-navy text-white',
            'blackout' => 'bg-gray-300 text-gray-700',
        ];
    @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">

            {{-- Controls (hidden when printing) --}}
            <form method="GET" class="flex flex-wrap items-end gap-3 print:hidden">
                <div>
                    <label for="item_id" class="block text-xs font-medium text-gray-600">Room / item</label>
                    <select id="item_id" name="item_id" onchange="this.form.submit()" class="mt-1 rounded-md border-gray-300 text-sm focus:border-navy focus:ring-navy">
                        @foreach ($items->groupBy('category') as $category => $group)
                            <optgroup label="{{ str_replace('_', ' ', $category) }}">
                                @foreach ($group as $i)
                                    <option value="{{ $i->id }}" @selected($item && $item->id === $i->id)>{{ $i->item_name }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('schedule.index', ['item_id' => $item?->id, 'week' => $prev]) }}" class="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm">← Previous</a>
                    <a href="{{ route('schedule.index', ['item_id' => $item?->id]) }}" class="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm">This week</a>
                    <a href="{{ route('schedule.index', ['item_id' => $item?->id, 'week' => $next]) }}" class="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm">Next →</a>
                </div>
                <button type="button" onclick="window.print()" class="ml-auto rounded-md bg-navy px-4 py-2 text-sm font-semibold text-white hover:bg-navy-700">Print board</button>
            </form>

            {{-- Print-only heading --}}
            <div class="hidden print:flex items-center gap-3 border-b-2 border-navy pb-2">
                <x-application-logo class="h-12 w-12" />
                <div>
                    <div class="text-lg font-bold text-navy">{{ config('reservation.school_name') }}</div>
                    <div class="text-sm">Weekly schedule · {{ $item?->item_name }}</div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold text-navy">{{ $item?->item_name }} · {{ $weekStart->format('M j') }} – {{ $weekEnd->format('M j, Y') }}</h2>
                <ul class="flex flex-wrap gap-3 text-xs">
                    <li class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded bg-green-100 border border-green-300"></span> Open</li>
                    <li class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded bg-gold-200 border border-gold-600"></span> Partly booked</li>
                    <li class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded bg-navy"></span> Fully booked</li>
                    <li class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded bg-gray-300"></span> Maintenance blackout</li>
                </ul>
            </div>

            @if ($item)
                <div class="rounded-lg bg-white shadow-sm overflow-x-auto print:shadow-none">
                    <table class="min-w-[720px] w-full table-fixed border-collapse text-xs">
                        <thead>
                            <tr class="bg-navy text-white">
                                <th class="w-20 px-2 py-2 text-left font-semibold">Time</th>
                                @foreach ($days as $day)
                                    <th class="px-2 py-2 text-left font-semibold {{ $day->isToday() ? 'bg-gold text-navy' : '' }}">
                                        {{ $day->format('D') }} <span class="font-normal">{{ $day->format('M j') }}</span>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($hours as $h)
                                <tr class="border-t border-gray-200">
                                    <th scope="row" class="px-2 py-2 text-left font-medium text-gray-600 align-top whitespace-nowrap">
                                        {{ \Carbon\Carbon::createFromTime($h)->format('g A') }}
                                    </th>
                                    @foreach ($days as $day)
                                        @php $cell = $cells[$day->toDateString()][$h]; @endphp
                                        <td class="align-top border-l border-gray-200 p-0">
                                            @php
                                                $bookUrl = route('reservations.create', [
                                                    'item_id' => $item->id, 'res_date' => $day->toDateString(),
                                                    'start_time' => sprintf('%02d:00', $h), 'end_time' => sprintf('%02d:00', $h + 1),
                                                ]);
                                                $canBook = $cell['state'] === 'open' && auth()->user()->isFaculty() && $item->isBookable() && ! $day->lt(today());
                                            @endphp

                                            @if ($canBook)
                                                <a href="{{ $bookUrl }}" class="block min-h-[2.75rem] px-2 py-1.5 {{ $cellStyle['open'] }}" aria-label="Book {{ $day->format('D M j') }} {{ $h }}:00">Open</a>
                                            @else
                                                <div class="min-h-[2.75rem] px-2 py-1.5 {{ $cellStyle[$cell['state']] }}">
                                                    @if ($cell['state'] === 'blackout')
                                                        <span class="font-medium">Closed:</span> {{ $cell['note'] }}
                                                    @elseif ($cell['state'] === 'open')
                                                        Open
                                                    @else
                                                        @if ($item->total_qty > 1)
                                                            <div class="font-semibold">{{ $cell['booked'] }} of {{ $item->total_qty }} booked</div>
                                                        @endif
                                                        @foreach ($cell['entries'] as $e)
                                                            <div class="leading-tight {{ $e['status'] === 'Pending' ? 'italic opacity-80' : '' }}">
                                                                {{ $e['label'] }}@if ($e['status'] === 'Pending') (pending)@endif
                                                            </div>
                                                        @endforeach
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="rounded-lg bg-white p-10 text-center text-gray-500 shadow-sm">No rooms or equipment have been added yet.</div>
            @endif
        </div>
    </div>
</x-app-layout>
