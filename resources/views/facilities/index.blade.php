<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-semibold text-navy">Facilities &amp; equipment</h1>
            <a href="{{ route('facilities.create') }}" class="rounded-md bg-navy px-4 py-2 text-sm font-semibold text-white hover:bg-navy-700">Add item</a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <form method="GET" class="flex items-center gap-2">
                <label for="category" class="text-sm text-gray-600">Category</label>
                <select id="category" name="category" onchange="this.form.submit()" class="rounded-md border-gray-300 text-sm focus:border-navy focus:ring-navy">
                    <option value="">All</option>
                    @foreach (\App\Models\FacilityEquipment::CATEGORIES as $c)
                        <option value="{{ $c }}" @selected(request('category') === $c)>{{ str_replace('_', ' ', $c) }}</option>
                    @endforeach
                </select>
            </form>

            <div class="rounded-lg bg-white shadow-sm overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Name</th>
                            <th class="px-4 py-3 font-semibold">Category</th>
                            <th class="px-4 py-3 font-semibold">On shelf / total</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($items as $item)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $item->item_name }}</td>
                                <td class="px-4 py-3">{{ $item->category_label }}</td>
                                <td class="px-4 py-3">{{ $item->available_qty }} / {{ $item->total_qty }}</td>
                                <td class="px-4 py-3"><x-status-badge :status="$item->status" /></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('facilities.edit', $item) }}" class="font-semibold text-navy hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('facilities.destroy', $item) }}" class="inline"
                                          onsubmit="return confirm('Delete {{ addslashes($item->item_name) }}? This cannot be undone.')">
                                        @csrf @method('DELETE')
                                        <button class="ml-3 font-semibold text-red-700 hover:underline">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-gray-500">No items yet. Add the first one.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $items->links() }}
        </div>
    </div>
</x-app-layout>
