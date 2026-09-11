<div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
    <div class="panel overflow-hidden p-6 space-y-4">
        <h3 class="font-medium">История объекта</h3>
        <x-input-error :messages="$errors->get('scan')" />

        <form method="GET" action="{{ route('clients.edit', $client) }}" class="space-y-3">
            @if ($client->sites->count() > 1)
                <div>
                    <x-input-label for="site_id" value="Адрес" />
                    <select
                        id="site_id"
                        name="site_id"
                        class="mt-1 block w-full rounded-xl border-navy-200 text-sm"
                        onchange="this.form.submit()"
                    >
                        @foreach ($client->sites as $siteOption)
                            <option value="{{ $siteOption->id }}" @selected($selectedSite->id === $siteOption->id)>
                                {{ $siteOption->address }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @else
                <p class="text-sm text-navy-700">{{ $selectedSite->address }}</p>
            @endif

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <x-input-label for="from" value="С" />
                    <input
                        id="from"
                        type="date"
                        name="from"
                        value="{{ $filters->from }}"
                        class="mt-1 block w-full rounded-xl border-navy-200 text-sm"
                        onchange="this.form.submit()"
                    >
                </div>
                <div>
                    <x-input-label for="to" value="По" />
                    <input
                        id="to"
                        type="date"
                        name="to"
                        value="{{ $filters->to }}"
                        class="mt-1 block w-full rounded-xl border-navy-200 text-sm"
                        onchange="this.form.submit()"
                    >
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <x-input-label for="q" value="Поиск" />
                    <input
                        id="q"
                        type="search"
                        name="q"
                        value="{{ $filters->q }}"
                        placeholder="Тип работ, мастер, № акта"
                        class="mt-1 block w-full rounded-xl border-navy-200 text-sm"
                    >
                </div>
                <div>
                    <x-input-label for="sort" value="Сортировка" />
                    <select
                        id="sort"
                        name="sort"
                        class="mt-1 block w-full rounded-xl border-navy-200 text-sm"
                        onchange="this.form.submit()"
                    >
                        <option value="desc" @selected($filters->sort === 'desc')>Сначала новые</option>
                        <option value="asc" @selected($filters->sort === 'asc')>Сначала старые</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="sr-only">Найти</button>
        </form>

        @if ($entries->isEmpty())
            <p class="text-sm text-navy-600">
                {{ $filters->from || $filters->to || $filters->q ? 'Ничего не найдено.' : 'Закрытых заявок пока нет.' }}
            </p>
        @else
            <div
                class="divide-y divide-navy-100"
                x-data="{
                    next: {{ \Illuminate\Support\Js::from($nextUrl) }},
                    loading: false,
                    async loadMore() {
                        if (!this.next || this.loading) return;
                        this.loading = true;
                        const response = await fetch(this.next, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                        });
                        if (!response.ok) {
                            this.loading = false;
                            return;
                        }
                        const tmp = document.createElement('div');
                        tmp.innerHTML = await response.text();
                        const nextEl = tmp.querySelector('[data-history-next]');
                        this.next = nextEl?.getAttribute('data-history-next') || '';
                        tmp.querySelectorAll('[data-history-entry]').forEach((el) => this.$refs.list.appendChild(el));
                        this.loading = false;
                    },
                    init() {
                        const observer = new IntersectionObserver((entries) => {
                            if (entries[0].isIntersecting) this.loadMore();
                        });
                        if (this.$refs.sentinel) observer.observe(this.$refs.sentinel);
                    },
                }"
            >
                <div x-ref="list">
                    @include('office.clients.partials.history-entries')
                </div>
                <div x-ref="sentinel" class="h-4" x-show="next"></div>
                <p class="py-3 text-center text-sm text-navy-500" x-show="loading">Загрузка…</p>
            </div>
        @endif
    </div>
</div>
