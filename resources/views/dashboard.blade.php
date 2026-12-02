<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-navy">Welcome, {{ auth()->user()->name }}</h1>
        <p class="text-sm text-gray-500">{{ now()->format('l, F j, Y') }} · {{ auth()->user()->role_label }}</p>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (auth()->user()->isFaculty())
                <a href="{{ route('reservations.create') }}"
                   class="flex items-center justify-between rounded-lg bg-navy px-5 py-4 text-white hover:bg-navy-700 transition">
                    <span>
                        <span class="block text-lg font-semibold text-gold">Need a lab, the AVR, or equipment?</span>
                        <span class="block text-sm text-blue-100">Check what is free and book it in a minute.</span>
                    </span>
                    <span class="rounded-md bg-gold px-4 py-2 font-semibold text-navy">Book now</span>
                </a>
            @endif

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4" x-data="dashboardStats(@js($stats))" data-stats-url="{{ route('dashboard.stats') }}">
                @foreach ($stats as $index => [$label, $value, $url])
                    <a href="{{ $url }}" aria-label="{{ $label }}: {{ $value }}. Open details"
                       class="group block rounded-lg bg-white p-4 shadow-sm border-l-4 border-gold transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md active:translate-y-0 active:scale-[0.99] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold focus-visible:ring-offset-2">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <div class="text-3xl font-bold text-navy" x-text="stats[{{ $index }}][1]">{{ $value }}</div>
                                <div class="text-sm text-gray-600">{{ $label }}</div>
                            </div>
                            <svg aria-hidden="true" class="h-5 w-5 shrink-0 text-gray-400 opacity-60 transition group-hover:translate-x-1 group-hover:opacity-100 group-focus-visible:translate-x-1 group-focus-visible:opacity-100" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7M4 12h12" />
                            </svg>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <section class="rounded-lg bg-white shadow-sm">
                    <h2 class="px-5 py-3 border-b font-semibold text-navy">Today in the labs</h2>
                    <ul class="divide-y">
                        @forelse ($todayBookings as $r)
                            <li class="px-5 py-3 flex items-start justify-between gap-3 text-sm">
                                <div>
                                    <div class="font-medium">{{ $r->item->item_name }}@if ($r->quantity > 1) <span class="text-gray-500">× {{ $r->quantity }}</span>@endif</div>
                                    <div class="text-gray-500">{{ $r->time_range }} · {{ $r->section_name }} · {{ $r->user->name }}</div>
                                </div>
                                <x-status-badge :status="$r->status" />
                            </li>
                        @empty
                            <li class="px-5 py-6 text-sm text-gray-500">Nothing is booked for today.</li>
                        @endforelse
                    </ul>
                </section>

                <section class="rounded-lg bg-white shadow-sm">
                    <h2 class="px-5 py-3 border-b font-semibold text-navy">{{ $queueTitle }}</h2>
                    <ul class="divide-y">
                        @forelse ($queue as $r)
                            <li class="px-5 py-3 flex items-start justify-between gap-3 text-sm">
                                <div>
                                    <div class="font-medium">{{ $r->item->item_name }}@if ($r->quantity > 1) <span class="text-gray-500">× {{ $r->quantity }}</span>@endif</div>
                                    <div class="text-gray-500">
                                        {{ $r->res_date->format('D, M j') }}, {{ $r->time_range }}
                                        @unless (auth()->user()->isFaculty()) · {{ $r->user->name }} @endunless
                                    </div>
                                </div>
                                <x-status-badge :status="$r->status" />
                            </li>
                        @empty
                            <li class="px-5 py-6 text-sm text-gray-500">Nothing here yet.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
