@php
    $user = auth()->user();

    // [label, route name, active-route pattern]
    $links = [['Dashboard', 'dashboard', 'dashboard'], ['Weekly schedule', 'schedule.index', 'schedule.*']];

    if ($user->isFaculty()) {
        $links[] = ['Book a room / item', 'reservations.create', 'reservations.create'];
        $links[] = ['My reservations', 'reservations.index', 'reservations.index'];
    }
    if ($user->isLabInCharge()) {
        $links[] = ['Approval queue', 'approvals.index', 'approvals.*'];
        $links[] = ['Checkout desk', 'checkout.index', 'checkout.*'];
        $links[] = ['All reservations', 'reservations.index', 'reservations.index'];
    }
    if ($user->isAdmin()) {
        $links[] = ['Facilities', 'facilities.index', 'facilities.*'];
        $links[] = ['Blackouts', 'blackouts.index', 'blackouts.*'];
        $links[] = ['Reservations', 'reservations.index', 'reservations.index'];
        $links[] = ['Reports', 'reports.index', 'reports.*'];
        $links[] = ['Users', 'users.index', 'users.*'];
    }
@endphp

<nav x-data="{ open: false }" class="bg-navy text-white shadow">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center gap-6">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 shrink-0">
                    <x-application-logo class="h-10 w-10" />
                    <span class="hidden sm:block leading-tight">
                        <span class="block font-bold text-gold">Lab &amp; AVR</span>
                        <span class="block text-xs text-blue-100">Reservation System</span>
                    </span>
                </a>

                <div class="hidden xl:flex xl:items-center xl:gap-1">
                    @foreach ($links as [$label, $routeName, $pattern])
                        <a href="{{ route($routeName) }}"
                           @class([
                               'px-3 py-2 rounded-md text-sm font-medium transition',
                               'bg-gold text-navy' => request()->routeIs($pattern),
                               'text-blue-50 hover:bg-navy-700' => ! request()->routeIs($pattern),
                           ])>{{ $label }}</a>
                    @endforeach
                </div>
            </div>

            <div class="hidden xl:flex xl:items-center xl:gap-2">
                <button type="button" data-theme-toggle aria-pressed="false" class="rounded-md border border-blue-100/30 px-3 py-2 text-sm font-medium text-blue-50 hover:bg-navy-700" aria-label="Switch to dark mode">Dark mode</button>
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium rounded-md text-blue-50 hover:bg-navy-700 focus:outline-none">
                            <span class="text-right leading-tight">
                                <span class="block">{{ $user->name }}</span>
                                <span class="block text-xs text-gold">{{ $user->role_label }}</span>
                            </span>
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                        </button>
                    </x-slot>
                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">Profile</x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Log out</x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="flex items-center gap-2 xl:hidden">
                <button type="button" data-theme-toggle aria-pressed="false" class="rounded-md border border-blue-100/30 px-3 py-2 text-xs font-medium text-blue-50 hover:bg-navy-700" aria-label="Switch to dark mode">Dark mode</button>
                <button @click="open = !open" class="p-2 rounded-md text-blue-50 hover:bg-navy-700 focus:outline-none" aria-label="Toggle menu" :aria-expanded="open">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{ 'hidden': open, 'inline-flex': !open }" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        <path :class="{ 'hidden': !open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile / tablet menu --}}
    <div x-show="open" x-cloak class="xl:hidden border-t border-navy-700">
        <div class="px-2 py-3 space-y-1">
            @foreach ($links as [$label, $routeName, $pattern])
                <a href="{{ route($routeName) }}"
                   @class([
                       'block px-3 py-2 rounded-md text-base font-medium',
                       'bg-gold text-navy' => request()->routeIs($pattern),
                       'text-blue-50 hover:bg-navy-700' => ! request()->routeIs($pattern),
                   ])>{{ $label }}</a>
            @endforeach
        </div>
        <div class="border-t border-navy-700 px-4 py-3">
            <div class="font-medium">{{ $user->name }}</div>
            <div class="text-sm text-gold">{{ $user->role_label }}</div>
            <div class="mt-3 space-y-1">
                <a href="{{ route('profile.edit') }}" class="block py-2 text-blue-50">Profile</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="block w-full text-left py-2 text-blue-50">Log out</button>
                </form>
            </div>
        </div>
    </div>
</nav>
