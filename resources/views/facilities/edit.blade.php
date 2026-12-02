<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-semibold text-navy">Edit {{ $item->item_name }}</h1></x-slot>
    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('facilities.update', $item) }}" class="rounded-lg bg-white p-6 shadow-sm space-y-5">
                @csrf @method('PUT')
                @include('facilities._form')
                <p class="text-sm text-gray-500">Currently {{ $item->total_qty - $item->available_qty }} unit(s) checked out, {{ $item->available_qty }} on the shelf.</p>
                <div class="flex justify-end gap-3">
                    <a href="{{ route('facilities.index') }}" class="px-4 py-2 text-sm text-gray-600 hover:underline">Cancel</a>
                    <x-primary-button>Save changes</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
