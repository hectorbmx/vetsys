@extends('layouts.client')

@section('title', 'Pacientes')

@section('contextual-tour', 'animals')

@push('styles')
    <style>
        .animal-table-shortcut {
            display: inline-flex;
            width: 2.25rem;
            height: 2.25rem;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            line-height: 1;
        }

        .animal-table-shortcut span {
            transition: filter 160ms ease;
        }

        .animal-table-shortcut:is(:hover, :focus-visible) span {
            filter: brightness(1.18) drop-shadow(0 0 6px var(--theme-primary, #38b2ac));
        }

        .animal-table-shortcut:focus-visible {
            outline: 2px solid var(--theme-focus, #0f766e);
            outline-offset: 2px;
            border-radius: 6px;
        }

        @media (prefers-reduced-motion: reduce) {
            .animal-table-shortcut span { transition: none; }
        }
    </style>
@endpush

@section('content')
@php
    $showKpiCards = \App\Support\TenantKpiVisibility::isVisible(auth()->user()?->tenant, \App\Support\TenantKpiVisibility::ANIMALS_INDEX);
@endphp
<div class="-mt-10 space-y-5" x-data="{ animalModal: false }">
    
    {{-- SISTEMA DE TOASTS FLOTANTES --}}
    <div class="fixed top-4 right-4 z-[99] space-y-3 min-w-[320px]">
        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition class="bg-white border-l-4 border-emerald-500 rounded-xl shadow-xl p-4 flex items-center justify-between border border-slate-100">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm font-bold">✓</span>
                    <div>
                        <p class="text-xs font-black theme-text-heading uppercase tracking-wider">Operación Exitosa</p>
                        <p class="text-[11px] text-slate-500 font-semibold mt-0.5">{{ session('success') }}</p>
                    </div>
                </div>
                <button @click="show = false" class="text-slate-400 hover:text-slate-600 text-xs ml-4">✕</button>
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition class="bg-white border-l-4 border-red-500 rounded-xl shadow-xl p-4 flex items-center justify-between border border-slate-100">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-full bg-red-50 text-red-500 flex items-center justify-center text-sm font-bold">✕</span>
                    <div>
                        <p class="text-xs font-black theme-text-heading uppercase tracking-wider">Error de Registro</p>
                        <p class="text-[11px] text-slate-500 font-semibold mt-0.5">
                            {{ session('error') ?? 'Por favor, verifica los campos obligatorios del formulario.' }}
                        </p>
                    </div>
                </div>
                <button @click="show = false" class="text-slate-400 hover:text-slate-600 text-xs ml-4">✕</button>
            </div>
        @endif
    </div>
    
    @if($showKpiCards)
    {{-- CARDS / TRES KPIS SUPERIORES CON HOVER Y OUTLINES PASTEL --}}
    {{-- CARDS / TRES KPIS SUPERIORES CON DEGRADADOS DINÁMICOS --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    
    {{-- KPI 1: TOTAL PACIENTES (VIOLETA OSCURO) --}}
    <div class="group theme-surface-dark border border-slate-900 rounded-[24px] p-6 shadow-xl flex items-center justify-between transition-all duration-300 hover:scale-[1.02] hover:shadow-2xl relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-32 h-32 rounded-full theme-bg-primary-soft"></div>
        <div class="absolute right-8 bottom-8 w-16 h-16 rounded-full bg-white/10"></div>
        <div class="relative z-10 flex items-center justify-between w-full">
            <div class="space-y-1">
                <p class="text-[10px] font-black text-slate-300 uppercase tracking-widest">Total Pacientes</p>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-black text-white tracking-tight">{{ $totalAnimals }}</span>
                </div>
                <p class="text-[10px] font-semibold text-slate-300">{{ $inactiveAnimals }} inactivos</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-white/10 text-white flex items-center justify-center text-xl group-hover:scale-110 transition-transform">🐕</div>
        </div>
    </div>

    {{-- KPI 2: REGISTROS (AMBAR / NARANJA) --}}
    <div class="group theme-gradient-primary theme-border-primary rounded-[24px] p-6 shadow-xl flex items-center justify-between transition-all duration-300 hover:scale-[1.02] hover:shadow-2xl relative overflow-hidden">
        <div class="absolute -right-8 -bottom-8 w-32 h-32 rounded-full bg-white/20"></div>
        <div class="absolute -left-4 -top-4 w-20 h-20 rounded-full bg-white/10"></div>
        <div class="relative z-10 flex items-center justify-between w-full">
            <div class="space-y-1">
                <p class="text-[10px] font-black text-white/80 uppercase tracking-widest">Registros esta Página</p>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-black text-white tracking-tight" data-live-search-count-label>{{ $animals->count() }}</span>
                    <span class="text-[10px] font-medium text-white/80">pacientes</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-white/20 text-white flex items-center justify-center text-xl group-hover:scale-110 transition-transform">⚡</div>
        </div>
    </div>

    {{-- KPI 3: ÚLTIMO PACIENTE (TURQUESA DE MARCA) --}}
    <div class="group theme-bg-primary-soft border theme-border-primary-soft rounded-[24px] p-6 shadow-xl flex items-center justify-between transition-all duration-300 hover:scale-[1.02] hover:shadow-2xl relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-32 h-32 rounded-full bg-white/15"></div>
        <div class="absolute left-8 bottom-8 w-16 h-16 rounded-full bg-white/10"></div>
        <div class="relative z-10 flex items-center justify-between w-full">
            <div class="space-y-1">
                <p class="text-[10px] font-black theme-text-primary-strong uppercase tracking-widest">Último Paciente</p>
                <div class="flex items-baseline gap-2">
                    <span class="text-sm font-bold theme-text-heading truncate max-w-[140px]">
                        {{ $animals->first()->name ?? 'Ninguno' }}
                    </span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-white/20 text-white flex items-center justify-center text-xl group-hover:scale-110 transition-transform">🐾</div>
        </div>
    </div>
</div>
    @endif

    {{-- CONTENEDOR DE BASE DE DATOS --}}
    @fragment('live-table-search')
    <div data-tour="animals-list" x-data="liveTableSearch(@js(request('q', '')))" class="bg-white border border-slate-200 rounded-[24px] shadow-sm overflow-hidden">
        
        <div class="p-5 border-b border-slate-100 bg-slate-50/50 space-y-3">
            
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-3xl font-black theme-text-heading tracking-tighter">Gestión de Caballos</h1>
                    {{-- <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mt-1">Administra los caballos de tu clínica y sus historiales.</p> --}}
                </div>
                <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-end">
                    <form method="GET" action="{{ route('client.animals.index') }}" class="flex items-center gap-2">
                        <input type="hidden" name="q" :value="appliedQuery" value="{{ request('q') }}">
                        <label for="animals-per-page" class="text-[10px] font-black uppercase tracking-widest text-slate-400">Mostrar</label>
                        <select id="animals-per-page" name="per_page" onchange="this.form.submit()" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold theme-text-heading outline-none theme-input">
                            @foreach([15, 30, 50, 100] as $option)
                                <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        <span class="text-[10px] font-bold text-slate-400">filas</span>
                    </form>

                    <button data-tour="add-animal" @click="animalModal = true" class="inline-flex items-center justify-center gap-2 theme-surface-dark px-5 py-3.5 rounded-xl font-black text-[10px] uppercase tracking-[0.2em] shadow-lg theme-shadow-primary hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 group whitespace-nowrap theme-button-outline">
                        <span class="flex items-center justify-center w-4 h-4 rounded-full theme-bg-primary text-white text-xs font-black transition-transform group-hover:scale-125 group-hover:rotate-90 duration-300">+</span>
                        Nuevo Caballo
                    </button>
                </div>
            </div>
        </div>

        {{-- TABLA DE MASCOTAS --}}
        <p x-show="searchMessage" x-text="searchMessage" x-cloak role="status" class="px-5 py-2 text-xs font-semibold text-slate-500"></p>
        <div class="overflow-x-auto" :aria-busy="searchLoading">
            <table class="w-full text-left">
                <thead>
                    <tr class="theme-surface-dark">
                        <th class="px-4 py-3 text-[10px] font-black text-white uppercase tracking-widest">
                            <form method="GET" action="{{ route('client.animals.index') }}" x-ref="liveSearchForm" @submit.prevent="queueSearch($refs.liveSearchInput.value, true)" class="relative w-full max-w-xs">
                                <input type="hidden" name="per_page" value="{{ $perPage }}">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 text-[10px]">🔍</span>
                                <input type="text" name="q" x-ref="liveSearchInput" @input="queueSearch($event.target.value)" value="{{ request('q') }}" placeholder="Buscar caballo..." aria-label="Buscar caballo" class="w-full rounded-lg border border-white/10 bg-white py-2 pl-8 pr-8 text-[10px] font-bold text-slate-900 placeholder-slate-400 shadow-sm outline-none transition-all focus:border-white focus:ring-2 focus:ring-white/20">
                                <button type="button" x-show="typedQuery !== ''" x-cloak @click="clearSearch()" aria-label="Limpiar búsqueda" class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs font-black text-slate-400 hover:text-rose-500">x</button>
                            </form>
                        </th>
                        <th class="px-4 py-3 pb-4 text-[10px] font-black text-white uppercase tracking-widest text-center">Historial</th>
                        <th class="px-4 py-3 pb-4 text-[10px] font-black text-white uppercase tracking-widest text-center">Vacunacion</th>
                        <th class="px-4 py-3 pb-4 text-[10px] font-black text-white uppercase tracking-widest">Cliente</th>
                        <th class="px-4 py-3 pb-4 text-[10px] font-black text-white uppercase tracking-widest">Club</th>
                        <th class="px-4 py-3 pb-4 text-[10px] font-black text-white uppercase tracking-widest">Peso</th>
                        <th class="px-4 py-3 pb-4 text-[10px] font-black text-white uppercase tracking-widest">Alergias</th>
                        <th class="px-4 py-3 pb-4 text-[10px] font-black text-white uppercase tracking-widest">Estatus</th>
                        <th class="px-4 py-3 pb-4 text-[10px] font-black text-white uppercase tracking-widest text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody data-live-search-results data-live-search-count="{{ $animals->count() }}" class="divide-y divide-slate-100">
                    @forelse($animals as $animal)
                        <tr class="bg-white theme-table-row transition-colors">
                            {{-- Info Básica del Animal --}}
                            <td class="px-4 py-4 text-center border-l-4 theme-border-primary">
                                <a href="{{ route('client.animals.edit', ['animal' => $animal, 'tab' => 'historial']) }}" class="block text-sm font-black theme-text-heading leading-tight theme-table-detail-link transition-colors">{{ $animal->name }}</a>
                            </td>

                            <td class="px-4 py-4 text-center">
                                <a href="{{ route('client.animals.edit', ['animal' => $animal, 'tab' => 'historial']) }}"
                                   title="Ver historial de servicios"
                                   aria-label="Ver historial de servicios de {{ $animal->name }}"
                                   class="animal-table-shortcut">
                                    <span aria-hidden="true">&#128203;</span>
                                </a>
                            </td>

                            <td class="px-4 py-4 text-center">
                                <a href="{{ route('client.animals.edit', ['animal' => $animal, 'tab' => 'vacunacion']) }}"
                                   title="Ver cartas de vacunacion"
                                   aria-label="Ver cartas de vacunacion de {{ $animal->name }}"
                                   class="animal-table-shortcut">
                                    <span aria-hidden="true">&#128137;</span>
                                </a>
                            </td>

                            {{-- Relación con el Dueño usando el Accessor full_name --}}
                            <td class="px-4 py-4">
                                @if($animal->customer)
                                    <a href="{{ route('client.customers.show', ['customer' => $animal->customer, 'tab' => 'mascotas']) }}" class="theme-table-detail-group inline-flex flex-col">
                                        <span class="text-xs font-black theme-text-heading theme-table-detail-link transition-colors">{{ $animal->customer->full_name }}</span>
                                        {{-- <span class="text-[10px] text-slate-400 mt-0.5">{{ $animal->customer->phone ?: 'Sin telefono' }}</span> --}}
                                    </a>
                                @else
                                    <span class="text-xs text-red-500 italic font-medium">Sin dueno asignado</span>
                                @endif
                            </td>

                            {{-- Peso --}}
                            <td class="px-4 py-4">
                                @if($animal->club)
                                    <a href="{{ route('client.clubes.edit', ['clube' => $animal->club, 'tab' => 'miembros']) }}"
                                       title="Ver miembros del club"
                                       class="inline-flex text-[9px] font-black uppercase tracking-widest theme-text-primary theme-table-detail-link bg-teal-50 px-2.5 py-1 rounded-full transition-all hover:bg-teal-100 hover:shadow-sm">
                                        {{ $animal->club->name }}
                                    </a>
                                @else
                                    <span class="text-[10px] text-slate-400 font-bold uppercase">Sin club</span>
                                @endif
                            </td>

                            {{-- Peso --}}
                            <td class="px-4 py-4 text-xs font-medium text-slate-600">
                                {{ $animal->weight ? $animal->weight . ' kg' : '--' }}
                            </td>

                            <td class="px-4 py-4 text-center">
                                @if(filled($animal->allergies))
                                    <span
                                        title="{{ $animal->allergies }}"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-amber-200 bg-amber-50 text-base text-amber-600 shadow-sm"
                                        aria-label="Alergias: {{ $animal->allergies }}"
                                    >
                                        &#9888;
                                    </span>
                                @else
                                    <span title="Sin alergias registradas" class="text-[10px] font-black uppercase tracking-widest text-slate-300">N/A</span>
                                @endif
                            </td>

                            {{-- Status Toggle Dinámico --}}
                            <td class="px-4 py-4">
                                <form action="{{ route('client.animals.toggle', $animal->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    @include('client.partials.table-status-switch', ['isActive' => $animal->status === 'active', 'statusName' => 'Estado de ' . $animal->name])
                                </form>
                            </td>

                            {{-- Acciones --}}
                            <td class="px-4 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('client.animals.edit', ['animal' => $animal, 'tab' => 'historial']) }}"
                                       class="inline-flex items-center justify-center theme-button-dark px-3 py-1.5 rounded-lg text-[9px] font-black uppercase tracking-widest transition-all">
                                        Detalles
                                    </a>
                                </div>
                            </td>
                             
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center">
                                <p class="text-sm font-bold text-slate-400">No hay caballos registrados para los criterios de búsqueda.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">
            <div data-live-search-pagination class="dynamic-pagination max-w-full overflow-x-auto">
                {{ $animals->links() }}
            </div>
        </div>

    </div>
    @endfragment

    @include('client.animals.partials.create-modal')

</div>
@endsection

