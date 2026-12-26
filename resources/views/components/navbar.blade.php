@php
    $linkClasses = 'rounded-md px-3 py-2 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white';
    $activeClasses = 'bg-blue-600 text-white';
    $inactiveClasses = 'text-gray-300 hover:bg-gray-700 hover:text-white';
@endphp

<nav class="bg-gray-900 text-white shadow-sm">
    <div class="mx-auto flex w-full flex-col gap-3 px-4 py-4 md:max-w-6xl md:flex-row md:items-center md:justify-between md:px-6 lg:px-8">
        <a href="{{ auth()->check() ? route('courses.index') : route('login') }}" class="text-lg font-bold tracking-tight text-white md:text-xl">Training Institute</a>

        <div class="flex flex-wrap items-center gap-2">
            @guest
                <a href="{{ route('register') }}"
                   @if(request()->routeIs('register')) aria-current="page" @endif
                   class="{{ $linkClasses }} {{ request()->routeIs('register') ? $activeClasses : $inactiveClasses }}">Register</a>
                <a href="{{ route('login') }}"
                   @if(request()->routeIs('login')) aria-current="page" @endif
                   class="{{ $linkClasses }} {{ request()->routeIs('login') ? $activeClasses : $inactiveClasses }}">Login</a>
            @endguest

            @auth
                <a href="{{ route('courses.index') }}"
                   @if(request()->routeIs('courses.*')) aria-current="page" @endif
                   class="{{ $linkClasses }} {{ request()->routeIs('courses.*') ? $activeClasses : $inactiveClasses }}">Courses</a>
                <a href="{{ route('students.index') }}"
                   @if(request()->routeIs('students.*')) aria-current="page" @endif
                   class="{{ $linkClasses }} {{ request()->routeIs('students.*') ? $activeClasses : $inactiveClasses }}">Students</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="{{ $linkClasses }} {{ $inactiveClasses }} cursor-pointer">Log Out</button>
                </form>
            @endauth
        </div>
    </div>
</nav>
