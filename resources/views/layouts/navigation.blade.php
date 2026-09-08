<nav x-data="{ open: false }" class="relative z-50 border-b border-navy-100/80 bg-white/90">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center gap-2">
                    <a href="{{ Auth::user()->role->isOffice() ? route('dashboard') : route('field.today') }}" class="inline-flex items-center gap-2">
                        <x-application-logo class="block h-8 w-auto" />
                        <span class="hidden sm:inline font-display text-lg text-navy-800">FieldService</span>
                    </a>
                </div>

                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    @if (Auth::user()->role->isOffice())
                        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                            Дашборд
                        </x-nav-link>
                        <x-nav-link :href="route('tickets.index')" :active="request()->routeIs('tickets.*')">
                            Заявки
                        </x-nav-link>
                        <x-nav-link :href="route('calendar')" :active="request()->routeIs('calendar')">
                            Календарь
                        </x-nav-link>
                        <x-nav-link :href="route('clients.index')" :active="request()->routeIs('clients.*')">
                            Клиенты
                        </x-nav-link>
                        @can('viewAny', App\Models\User::class)
                            <x-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                                Сотрудники
                            </x-nav-link>
                        @endcan
                    @endif
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-full text-navy-600 bg-transparent hover:text-navy-800 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            Профиль
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-start text-sm leading-5 text-navy-700 hover:bg-navy-50 focus:outline-none focus:bg-navy-50 transition duration-150 ease-in-out">Выйти</button>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-full text-navy-400 hover:text-navy-600 hover:bg-navy-50 focus:outline-none focus:bg-navy-50 focus:text-navy-600 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            @if (Auth::user()->role->isOffice())
                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    Дашборд
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('tickets.index')" :active="request()->routeIs('tickets.*')">
                    Заявки
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('calendar')" :active="request()->routeIs('calendar')">
                    Календарь
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('clients.index')" :active="request()->routeIs('clients.*')">
                    Клиенты
                </x-responsive-nav-link>
                @can('viewAny', App\Models\User::class)
                    <x-responsive-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                        Сотрудники
                    </x-responsive-nav-link>
                @endcan
            @endif
        </div>

        <div class="pt-4 pb-1 border-t border-navy-100">
            <div class="px-4">
                <div class="font-medium text-base text-navy-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-navy-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    Профиль
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-navy-600 hover:text-navy-900 hover:bg-navy-50 hover:border-navy-200">Выйти</button>
                </form>
            </div>
        </div>
    </div>
</nav>
