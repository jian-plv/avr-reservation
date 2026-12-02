<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-navy">Approval queue</h1>
        <p class="text-sm text-gray-500">{{ $pending->count() }} request(s) waiting for review, oldest date first.</p>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @forelse ($pending as $r)
                <article x-data="{ rejecting: false }" class="rounded-lg bg-white p-5 shadow-sm border-l-4 border-gold">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="space-y-1 text-sm">
                            <h2 class="text-base font-semibold text-navy">
                                {{ $r->item->item_name }}@if ($r->quantity > 1) <span class="text-gray-500">× {{ $r->quantity }}</span>@endif
                            </h2>
                            <p class="font-medium">{{ $r->res_date->format('l, F j, Y') }} · {{ $r->time_range }}</p>
                            <p class="text-gray-600">{{ $r->user->name }} · {{ $r->section_name }}</p>
                            <p class="text-gray-600">{{ $r->purpose }}</p>
                            @unless ($r->item->isBookable())
                                <p class="font-medium text-red-700">This item is currently under {{ $r->item->status }} status.</p>
                            @endunless
                        </div>

                        <div class="flex gap-2 sm:flex-col sm:items-stretch">
                            <form method="POST" action="{{ route('reservations.approve', $r) }}">
                                @csrf @method('PATCH')
                                <x-primary-button class="w-full">Approve</x-primary-button>
                            </form>
                            <button type="button" @click="rejecting = !rejecting"
                                    class="rounded-md border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Reject</button>
                        </div>
                    </div>

                    <form x-show="rejecting" x-cloak method="POST" action="{{ route('reservations.reject', $r) }}" class="mt-4 flex flex-col gap-2 sm:flex-row">
                        @csrf @method('PATCH')
                        <input type="text" name="rejection_reason" maxlength="255" placeholder="Reason (optional, shown to the teacher)"
                               class="flex-1 rounded-md border-gray-300 text-sm focus:border-navy focus:ring-navy">
                        <button class="rounded-md bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800">Confirm rejection</button>
                    </form>
                </article>
            @empty
                <div class="rounded-lg bg-white p-10 text-center text-gray-500 shadow-sm">All caught up. There are no pending requests.</div>
            @endforelse
        </div>
    </div>
</x-app-layout>
