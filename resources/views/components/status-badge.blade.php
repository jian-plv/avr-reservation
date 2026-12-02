@props(['status'])
@php
    $styles = [
        'Pending' => 'bg-yellow-100 text-yellow-800',
        'Approved' => 'bg-blue-100 text-blue-800',
        'Checked_Out' => 'bg-orange-100 text-orange-800',
        'Returned' => 'bg-green-100 text-green-800',
        'Cancelled' => 'bg-gray-100 text-gray-600',
        'Rejected' => 'bg-red-100 text-red-800',
        'Available' => 'bg-green-100 text-green-800',
        'Maintenance' => 'bg-orange-100 text-orange-800',
        'Retired' => 'bg-gray-200 text-gray-600',
    ];
@endphp
<span {{ $attributes->class(['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap', $styles[$status] ?? 'bg-gray-100 text-gray-700']) }}>
    {{ str_replace('_', ' ', $status) }}
</span>
