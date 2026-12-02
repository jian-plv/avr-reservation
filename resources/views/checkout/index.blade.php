<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-navy">Checkout desk</h1>
        <p class="text-sm text-gray-500">{{ now()->format('l, F j, Y') }}. Release approved items and log what comes back.</p>
    </x-slot>


    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            @if ($overdue->isNotEmpty())
                <section>
                    <h2 class="mb-3 font-semibold text-red-700">Not returned from earlier days ({{ $overdue->count() }})</h2>
                    <div class="space-y-3">
                        @foreach ($overdue as $r)
                            @include('checkout._card', ['r' => $r, 'overdue' => true])
                        @endforeach
                    </div>
                </section>
            @endif

            <section>
                <h2 class="mb-3 font-semibold text-navy">Today's reservations ({{ $todayList->count() }})</h2>
                <div class="space-y-3">
                    @forelse ($todayList as $r)
                        @include('checkout._card', ['r' => $r, 'overdue' => false])
                    @empty
                        <div class="rounded-lg bg-white p-10 text-center text-gray-500 shadow-sm">No approved reservations for today.</div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
