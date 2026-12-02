<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-semibold text-navy">Edit {{ $user->name }}</h1></x-slot>
    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('users.update', $user) }}" class="rounded-lg bg-white p-6 shadow-sm space-y-5">
                @csrf @method('PUT')
                @include('users._form')
                <div class="flex justify-end gap-3">
                    <a href="{{ route('users.index') }}" class="px-4 py-2 text-sm text-gray-600 hover:underline">Cancel</a>
                    <x-primary-button>Save changes</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
