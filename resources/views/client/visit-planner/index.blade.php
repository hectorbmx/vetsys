@extends('layouts.client')

@section('title', 'Planificador')

@section('content')
<section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
    <div class="space-y-4 border-b border-slate-200 p-4 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-black theme-text-heading">Planificador de visitas</h1>
            <div class="flex flex-wrap items-center gap-2">
                @unless($connection?->refresh_token)
                    @if($configured)
                        <form method="POST" action="{{ route('client.visit-planner.google.connect') }}">
                            @csrf
                            <button type="submit" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-bold theme-text-heading hover:bg-slate-100">
                                Conectar Google Calendar
                            </button>
                        </form>
                    @else
                        @include('client.visit-planner.google-setup')
                    @endif
                @endunless
                <a href="{{ route('client.visit-planner.create', ['fecha' => $date->toDateString()]) }}" class="theme-button-primary rounded-xl px-4 py-2 text-sm font-bold">Nueva visita</a>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <nav aria-label="Vista del planificador" class="flex flex-wrap gap-2 text-sm font-bold">
                <a href="{{ route('client.visit-planner.index', ['fecha' => $date->toDateString()]) }}" @if($view === 'semana') aria-current="page" @endif
                   class="rounded-xl px-3 py-2 {{ $view === 'semana' ? 'theme-button-primary' : 'bg-slate-100 text-slate-600' }}">Semana</a>
                <a href="{{ route('client.visit-planner.index', ['vista' => 'dia']) }}" @if($dayView && $date->isSameDay($today)) aria-current="page" @endif
                   class="rounded-xl px-3 py-2 {{ $dayView ? 'theme-button-primary' : 'bg-slate-100 text-slate-600' }}">Hoy</a>
                <a href="{{ route('client.visit-planner.index', ['vista' => 'mes', 'fecha' => $date->toDateString()]) }}" @if($monthView) aria-current="page" @endif
                   class="rounded-xl px-3 py-2 {{ $monthView ? 'theme-button-primary' : 'bg-slate-100 text-slate-600' }}">Mes</a>
            </nav>
            <nav aria-label="Cambiar fecha" class="flex flex-wrap items-center gap-2 text-sm font-bold">
                <a href="{{ route('client.visit-planner.index', ['vista' => $view, 'fecha' => $previous->toDateString()]) }}"
                   class="rounded-xl bg-slate-100 px-3 py-2 text-slate-600" aria-label="{{ $monthView ? 'Mes anterior' : ($dayView ? 'Día anterior' : 'Semana anterior') }}">←</a>
                <span class="theme-text-heading">{{ $monthView ? ucfirst($start->locale('es')->translatedFormat('F Y')) : ($dayView ? $date->format('d/m/Y') : $start->format('d/m/Y') . ' – ' . $end->format('d/m/Y')) }}</span>
                <a href="{{ route('client.visit-planner.index', ['vista' => $view, 'fecha' => $next->toDateString()]) }}"
                   class="rounded-xl bg-slate-100 px-3 py-2 text-slate-600" aria-label="{{ $monthView ? 'Mes siguiente' : ($dayView ? 'Día siguiente' : 'Semana siguiente') }}">→</a>
            </nav>
        </div>
    </div>

    @include('client.visit-planner.google-calendar')

    @if($monthView)
        @include('client.visit-planner.month')
    @else
        <div class="grid gap-3 p-4 {{ $dayView ? '' : 'md:grid-cols-2 2xl:grid-cols-7' }}">
            @for($day = $start; $day->lte($end); $day = $day->addDay())
                @php
                    $dayVisits = $visitsByDate->get($day->toDateString(), collect());
                    $unscheduled = $dayVisits->whereNull('visit_time')->whereNull('cancelled_at')->values();
                @endphp
                <section class="min-w-0 rounded-2xl border border-slate-200 bg-slate-50">
                    <div class="flex items-center justify-between gap-1 border-b border-slate-200 px-3 py-2">
                        <h2 class="text-sm font-black capitalize theme-text-heading">
                            <a class="theme-link-primary" href="{{ route('client.visit-planner.index', ['vista' => 'dia', 'fecha' => $day->toDateString()]) }}">
                                {{ $day->locale('es')->translatedFormat('D d') }}
                            </a>
                        </h2>
                        <a href="{{ route('client.visit-planner.create', ['fecha' => $day->toDateString()]) }}"
                           class="rounded-lg px-2 py-1 font-black theme-link-primary" aria-label="Nueva visita el {{ $day->format('d/m/Y') }}">+</a>
                    </div>
                    <ul class="space-y-2 p-2">
                        @forelse($dayVisits as $visit)
                            @include('client.visit-planner.visit', ['canMoveUp' => $dayView && $unscheduled->first()?->id !== $visit->id, 'canMoveDown' => $dayView && $unscheduled->last()?->id !== $visit->id])
                        @empty
                            <li class="p-2 text-sm text-slate-500">Sin visitas</li>
                        @endforelse
                    </ul>
                </section>
            @endfor
        </div>
    @endif
</section>
@endsection
