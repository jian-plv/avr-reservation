<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-semibold text-navy">Add facility or equipment</h1></x-slot>
    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('facilities.store') }}" class="rounded-lg bg-white p-6 shadow-sm space-y-5">
                @csrf
                @include('facilities._form')
                <div class="flex justify-end gap-3">
                    <a href="{{ route('facilities.index') }}" class="px-4 py-2 text-sm text-gray-600 hover:underline">Cancel</a>
                    <x-primary-button>Add to catalog</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
