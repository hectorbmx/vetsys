<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'VetSys Panel')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        .sidebar-transition { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
    </style>
</head>
@php
    $layoutTenant = auth()->user()?->tenant;
    $layoutThemePalette = \App\Support\TenantThemePalettes::normalize($layoutTenant?->theme_palette);
    $layoutContentPalette = $__env->hasSection('preserve-content-palette') ? 'ocean' : $layoutThemePalette;
    $nextThemePalette = $layoutThemePalette === 'dark' ? 'ocean' : 'dark';
    $nextThemeLabel = $nextThemePalette === 'dark' ? 'Cambiar a modo oscuro' : 'Cambiar a modo claro';
    $layoutTenantLogoUrl = $layoutTenant?->logoUrl();
@endphp
<body class="client-panel bg-slate-50 min-h-screen text-slate-900"
      data-theme-palette="{{ $layoutThemePalette }}"
      data-theme-sync
      x-data="{ sidebarOpen: false }"
      @hasSection('contextual-tour') data-contextual-tour="@yield('contextual-tour')" @endif>
{{-- Toast de Notificacion Global --}}
@if(session('success'))
    <div x-data="{ show: true }" 
         x-init="setTimeout(() => show = false, 3000)" 
         x-show="show" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:leave="transition ease-in duration-200"
         class="fixed bottom-5 right-5 z-[100] theme-surface-dark px-6 py-4 rounded-2xl shadow-2xl flex items-center gap-3 border border-slate-700">
        <span class="text-xl">&#10003;</span>
        <p class="text-[10px] font-black uppercase tracking-widest">{{ session('success') }}</p>
    </div>
@endif
@if(session('error') || $errors->any())
    <div x-data="{ show: true }"
         x-show="show"
         class="fixed bottom-5 right-5 z-[100] max-w-md bg-rose-600 text-white px-6 py-4 rounded-2xl shadow-2xl flex items-start gap-3 border border-rose-500">
        <span class="text-xl">!</span>
        <div>
            <p class="text-[10px] font-black uppercase tracking-widest">No se pudo completar la operacion</p>
            <p class="text-xs font-semibold mt-1">{{ session('error') ?: $errors->first() }}</p>
        </div>
        <button type="button" @click="show = false" class="ml-2 text-white/80 hover:text-white font-black">&times;</button>
    </div>
@endif
<div class="min-h-screen flex">

    {{-- Sidebar Estilo Premium Admin --}}
    <aside 
        :class="sidebarOpen ? 'w-64' : 'w-20'"
        class="sidebar-transition theme-bg-sidebar flex flex-col fixed inset-y-0 left-0 z-50 shadow-2xl">
        
        {{-- Logo Section --}}
    <a href="{{ route('client.profile.index') }}" class="block">
    <div class="px-4 py-5 border-b border-white/5 flex items-center overflow-hidden theme-bg-sidebar theme-bg-sidebar-hover transition-colors cursor-pointer">
        <div class="flex items-center gap-3 min-w-[200px]">
            {{-- Identidad visual del tenant --}}
            @if($layoutTenantLogoUrl)
                <img src="{{ $layoutTenantLogoUrl }}"
                     alt="{{ $layoutTenant->name ?? 'Tenant' }}"
                     class="flex-shrink-0 w-10 h-10 rounded-xl bg-white/95 object-contain p-1 theme-shadow-primary">
            @else
                <div class="flex-shrink-0 w-10 h-10 rounded-xl theme-bg-primary theme-text-primary-ink flex items-center justify-center font-black theme-shadow-primary">
                    {{ substr($layoutTenant->name ?? 'V', 0, 1) }}
                </div>
            @endif

            <div x-show="sidebarOpen" x-transition.opacity>
                <h1 class="font-bold text-lg leading-none text-white tracking-tight truncate max-w-[140px]">
                    {{ $layoutTenant->name ?? 'VetSys' }}
                </h1>

                <p class="text-[10px] uppercase tracking-widest theme-text-primary mt-1 font-black">
                    Panel Cliente
                </p>
            </div>
        </div>
    </div>
</a>

        {{-- Nav Links --}}
        <nav data-tour="main-navigation" class="flex-1 px-3 py-6 space-y-1 overflow-visible custom-scrollbar">
                @php
                    $visibleMenuModules = \App\Support\TenantMenuModules::normalize(auth()->user()->tenant?->visible_menu_modules);
                    $links = [
                        ['module' => 'dashboard', 'route' => 'client.dashboard', 'icon' => '&#9638;', 'label' => 'Dashboard'],
                        
                        ['module' => 'customers', 'route' => 'client.customers.index', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
  <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
</svg>
', 'label' => 'Clientes'],
                        ['module' => 'animals', 'route' => 'client.animals.index', 'icon' => '🐎', 'label' => 'Caballos'],
                        ['module' => 'clubs', 'route' => 'client.clubes.index', 'icon' => '&#127943;', 'label' => 'Clubes'],
                        ['module' => 'sales', 'route' => 'client.ventas.index', 'icon' => '&#128722;', 'label' => 'Ventas'],
                        ['module' => 'budgets', 'route' => 'client.budgets.index', 'active' => 'client.budgets.*', 'icon' => '&#128196;', 'label' => 'Presupuestos'],
                        ['module' => 'services', 'route' => 'client.servicios.index', 'icon' => '&#128137;', 'label' => 'Servicios'],
                        ['route' => 'client.mi-configuracion.index', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
  <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
</svg>
', 'label' => 'Configuracion'],
                    ];

                    if (auth()->user()->can('view-appointments')) {
                        array_splice($links, 3, 0, [[
                            'module' => 'agenda',
                            'route' => 'client.agenda.index',
                            'active' => 'client.agenda.*',
                            'icon' => '&#128467;&#65039;',
                            'label' => 'Agenda',
                        ]]);
                    }

                    if (auth()->user()->can('view-visit-planner')) {
                        array_splice($links, -1, 0, [[
                            'route' => 'client.visit-planner.index',
                            'active' => 'client.visit-planner.*',
                            'icon' => '&#128197;',
                            'label' => 'Planificador',
                        ]]);
                    }

                    $links = array_values(array_filter($links, function ($link) use ($visibleMenuModules) {
                        return ! isset($link['module']) || in_array($link['module'], $visibleMenuModules, true);
                    }));
                @endphp
    @foreach ($links as $link)
        @php
            $isActive = request()->routeIs($link['active'] ?? $link['route']);
        @endphp

        <a href="{{ route($link['route']) }}"
           title="{{ $link['label'] }}"
           aria-label="{{ $link['label'] }}"
           class="group relative flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200
                  {{ $isActive ? 'theme-nav-active' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
            @if($isActive)
                <span class="absolute -left-3 top-1/2 h-8 w-1 -translate-y-1/2 rounded-r-full theme-bg-primary"></span>
            @endif
            
            <span class="flex-shrink-0 w-8 h-8 flex items-center justify-center text-lg transition-transform group-hover:scale-110 {{ $isActive ? 'theme-text-primary' : 'text-slate-400 group-hover:text-white' }}">
                {!! $link['icon'] !!}
            </span>

            <span x-show="sidebarOpen" x-transition.opacity class="font-medium text-sm whitespace-nowrap">
                {{ $link['label'] }}
            </span>

            <span x-show="!sidebarOpen"
                  x-cloak
                  class="pointer-events-none absolute left-full top-1/2 ml-3 hidden -translate-y-1/2 rounded-lg bg-slate-950 px-3 py-2 text-xs font-bold text-white shadow-2xl ring-1 ring-white/10 group-hover:block">
                {{ $link['label'] }}
            </span>
        </a>
    @endforeach
        </nav>

        {{-- Footer Sidebar con Datos de Sesion del Cliente --}}
        <div class="px-3 py-4 border-t border-white/5 theme-bg-sidebar-footer">
            <div class="flex items-center gap-3 px-3 py-2 overflow-hidden mb-2">
                <div class="w-8 h-8 rounded-lg theme-bg-primary flex-shrink-0 flex items-center justify-center text-xs font-black theme-text-primary-ink">
                    {{ substr(auth()->user()->name, 0, 1) }}
                </div>
                <div x-show="sidebarOpen" x-transition.opacity class="min-w-0">
                    <p class="text-xs font-bold text-white truncate">{{ auth()->user()->name }}</p>
                    <p class="text-[10px] theme-text-primary truncate opacity-80">
                        {{ auth()->user()->tenant->plan->name ?? 'Sin plan' }}
                    </p>
                </div>
            </div>

            {{-- Formulario de Cierre de Sesion Seguro --}}
            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-slate-400 hover:bg-red-500/10 hover:text-red-400 transition-all group text-left">
                    <span class="flex-shrink-0 w-8 h-8 flex items-center justify-center group-hover:rotate-12 transition-transform">&rarr;</span>
                    <span x-show="sidebarOpen" x-transition.opacity class="font-medium text-sm">Cerrar sesion</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Content Space --}}
    <div 
        :class="sidebarOpen ? 'ml-64' : 'ml-20'"
        class="sidebar-transition flex-1 flex flex-col min-w-0">

        {{-- Topbar con Blur y Boton Toggle --}}
        <header class="client-topbar min-h-16 bg-white/80 backdrop-blur-md border-b border-slate-200 flex flex-wrap items-center justify-between gap-y-2 px-3 py-2 sticky top-0 z-40 sm:px-6 2xl:h-16 2xl:flex-nowrap 2xl:py-0">
            <div class="flex items-center gap-4">
                {{-- BOTON DE COLAPSO (TOGGLE) --}}
                <button
                    type="button"
                    @click="sidebarOpen = !sidebarOpen"
                    :aria-label="sidebarOpen ? 'Cerrar menu lateral' : 'Abrir menu lateral'"
                    :title="sidebarOpen ? 'Cerrar menu lateral' : 'Abrir menu lateral'"
                    class="client-chrome-control inline-flex h-10 items-center gap-2 rounded-xl bg-slate-50 px-3 border border-slate-200 text-slate-600 hover:bg-slate-100 transition-all outline-none theme-focus-primary">
                    <svg x-show="sidebarOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                    </svg>
                    <svg x-show="!sidebarOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-cloak>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7" />
                    </svg>
                    <span class="hidden sm:inline text-[10px] font-black uppercase tracking-widest" x-text="sidebarOpen ? 'Cerrar menu' : 'Abrir menu'"></span>
                </button>
                
                {{-- Breadcrumb Dinamico --}}
                <nav class="client-chrome-muted flex text-xs font-medium text-slate-400 uppercase tracking-widest" aria-label="Breadcrumb">
                    <span>Panel</span>
                    <span class="mx-2">/</span>
                    <span class="client-chrome-heading text-slate-900">@yield('title', 'Dashboard')</span>
                </nav>
            </div>

            <nav aria-label="Accesos rápidos superiores"
                 class="order-last flex w-full min-w-0 items-center gap-2 overflow-x-auto py-1 whitespace-nowrap md:justify-center 2xl:order-none 2xl:mx-3 2xl:w-auto 2xl:overflow-visible">
                @include('client.partials.navigation-shortcuts')
            </nav>

            {{-- Informacion de usuario en el costado derecho --}}
            <div class="flex items-center gap-3">
                @can('manage-tenant-appearance')
                    <form method="POST" action="{{ route('client.mi-configuracion.appearance.switch') }}" data-theme-switch class="relative">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="theme_palette" value="{{ $nextThemePalette }}">
                        <button type="submit" title="{{ $nextThemeLabel }}" aria-label="{{ $nextThemeLabel }}"
                                class="client-chrome-control inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 transition-colors theme-focus-primary">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <g data-theme-icon="dark" @if($nextThemePalette !== 'dark') style="display: none" @endif>
                                    <path d="M20.99 13.34A9 9 0 0 1 10.66 3.01 9 9 0 1 0 20.99 13.34Z"/>
                                </g>
                                <g data-theme-icon="ocean" @if($nextThemePalette !== 'ocean') style="display: none" @endif>
                                    <circle cx="12" cy="12" r="4"/>
                                    <path d="M12 2v2m0 16v2M2 12h2m16 0h2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42m0-14.14-1.42 1.42M6.35 17.65l-1.42 1.42"/>
                                </g>
                            </svg>
                        </button>
                        <p data-theme-error hidden role="alert" class="client-chrome-surface absolute right-0 top-full z-50 mt-2 w-48 rounded-lg border border-slate-200 bg-white p-2 text-xs font-semibold text-slate-700 shadow-md"></p>
                    </form>
                @endcan
                <button type="button"
                        data-tour-launch
                        hidden
                        class="inline-flex h-10 items-center gap-2 rounded-xl border theme-border-primary-soft theme-bg-primary-soft px-3.5 py-2.5 theme-text-primary-strong transition-all theme-bg-primary-soft-hover theme-focus-primary"
                        aria-label="Abrir guia de la pantalla"
                        title="Abrir guia de la pantalla">
                    <span class="flex h-4 w-4 items-center justify-center rounded-full border border-current text-[10px] font-black">?</span>
                    <span class="hidden md:inline text-[10px] font-black uppercase tracking-widest">Guia</span>
                </button>

                @include('client.partials.notification-menu')

                <div class="flex items-center gap-2.5" x-data="{ uploadingAvatar: false }">
                    <form method="POST" action="{{ route('client.mi-configuracion.own-avatar.update') }}" enctype="multipart/form-data" @submit="uploadingAvatar = true">
                        @csrf
                        <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" x-ref="avatarFile" class="hidden" @change="if ($event.target.files.length) $el.form.requestSubmit()">
                        <button type="button" @click="$refs.avatarFile.click()" :disabled="uploadingAvatar" title="Cambiar imagen de perfil" aria-label="Cambiar imagen de perfil" class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full theme-bg-primary-soft theme-text-primary font-black text-xs ring-2 ring-white shadow-sm hover:ring-teal-400 disabled:opacity-50">
                        @if(auth()->user()->avatar)
                            <img src="{{ route('client.mi-configuracion.users.avatar', auth()->user()) }}" alt="Imagen de {{ auth()->user()->name }}" class="h-full w-full object-cover">
                        @else
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        @endif
                        </button>
                    </form>
                    <div x-show="uploadingAvatar" x-cloak class="fixed inset-0 z-[90] grid place-items-center theme-overlay backdrop-blur-md" role="status" aria-live="polite">
                        <div class="client-chrome-surface rounded-3xl bg-white px-10 py-8 text-center shadow-2xl">
                            <div class="mx-auto h-10 w-10 animate-spin rounded-full border-4 border-slate-200 border-t-teal-500"></div>
                            <p class="mt-4 text-sm font-black theme-text-heading">Actualizando imagen...</p>
                        </div>
                    </div>
                    <div class="text-right hidden sm:block">
                        <p class="client-chrome-heading text-xs font-bold text-slate-900 leading-none">{{ auth()->user()->name }}</p>
                        <p class="text-[10px] mt-1 uppercase tracking-wider font-semibold theme-text-primary">
                            {{ auth()->user()->tenant->name ?? '' }}
                        </p>
                    </div>
                </div>
            </div>
        </header>

        {{-- Contenedor Principal de Vistas --}}
        <main class="client-content app-tables flex-1 @hasSection('compact-content-top') px-8 pb-8 pt-3 @else p-8 @endif" data-theme-palette="{{ $layoutContentPalette }}" @unless($__env->hasSection('preserve-content-palette')) data-theme-sync @endunless>
            <div class="max-w-7xl mx-auto">
                @yield('content')
            </div>
        </main>
    </div>

</div>

@stack('scripts')
</body>
</html>
