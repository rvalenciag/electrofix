<header
    @class([
        'sticky top-0 z-30 flex min-h-[77px] items-center justify-between border-b border-slate-200 bg-white px-5 sm:px-8',
        'pos-topbar' => request()->routeIs('vendedor.pos.*'),
    ])
>
    @hasSection('panel_heading')
        <h1 class="text-sm font-medium text-slate-500">
            Panel interno / @yield('panel_heading')
        </h1>
    @else
        <p class="text-sm font-medium text-slate-500">Panel interno / ElectroFix</p>
    @endif
    @if (request()->routeIs('vendedor.pos.*'))
        <label class="pos-global-search">
            <span class="sr-only">Buscar en el sistema</span>
            <input type="search" placeholder="Buscar en el sistema..." disabled>
        </label>
    @endif
    <div class="hidden items-center gap-3 sm:flex">
        <span class="flex size-9 items-center justify-center rounded-full bg-blue-50 font-bold text-blue-600">
            {{ mb_strtoupper(mb_substr(auth()->user()->nombres, 0, 1)) }}
        </span>
        <span class="text-[13px] font-semibold text-slate-900">
            {{ ucfirst(mb_strtolower(auth()->user()->rol)) }}
        </span>
    </div>
</header>
