@extends('layouts.client')

@section('title', 'Tareas de la visita')

@section('content')
<section class="mx-auto max-w-3xl space-y-5 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-black theme-text-heading">{{ $visit->customer?->full_name ?? 'Cliente eliminado' }}</h1>
            <p class="text-sm text-slate-500">{{ $visit->visit_date->format('d/m/Y') }} · {{ $visit->visit_time ? substr($visit->visit_time, 0, 5) : 'Sin hora' }}</p>
        </div>
        <a href="{{ route('client.visit-planner.index', ['vista' => 'dia', 'fecha' => $visit->visit_date->toDateString()]) }}" class="text-sm font-bold theme-link-primary">Volver al día</a>
    </header>

    @if($errors->any())
        <ul role="alert" class="space-y-1 rounded-xl bg-rose-50 p-3 text-sm text-rose-600">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @php
        $completed = $visit->tasks->whereNotNull('completed_at')->count();
        $pendingCount = $visit->tasks->count() - $completed;
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-black theme-text-heading">Tareas</h2>
        <p class="text-sm font-bold text-slate-600">{{ $completed }} de {{ $visit->tasks->count() }} completadas</p>
    </div>

    @if($visit->cancelled_at)
        <p class="rounded-xl bg-slate-100 p-3 text-sm font-bold text-slate-600">Visita cancelada</p>
    @endif

    <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
        @forelse($visit->tasks->sortBy('id') as $task)
            <li class="flex flex-wrap items-center justify-between gap-2 p-3">
                <div class="min-w-0 break-words">
                    <p class="font-bold theme-text-heading">{{ $task->title }}</p>
                    <p class="text-xs text-slate-500">{{ $task->animal?->name ?? 'Visita general' }} · {{ $task->completed_at ? 'Completada' : 'Pendiente' }}</p>
                </div>
                @unless($visit->cancelled_at)
                    <form method="POST" action="{{ route('client.visit-planner.tasks.update', [$visit, $task]) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" name="completed" value="{{ $task->completed_at ? '0' : '1' }}"
                                class="rounded-lg px-3 py-2 text-xs font-bold {{ $task->completed_at ? 'bg-slate-100 text-slate-600' : 'theme-button-primary' }}">
                            {{ $task->completed_at ? 'Reabrir' : 'Completar' }}
                        </button>
                    </form>
                @endunless
            </li>
        @empty
            <li class="p-3 text-sm text-slate-500">Aún no hay tareas.</li>
        @endforelse
    </ul>

    @unless($visit->cancelled_at)
        <form action="{{ route('client.visit-planner.tasks.store', $visit) }}" method="POST" class="grid gap-3 rounded-xl border border-slate-200 p-3 sm:grid-cols-2">
            @csrf
            <label class="space-y-1 text-sm font-bold theme-text-heading">
                <span>Nueva tarea</span>
                <input name="title" required maxlength="255" value="{{ old('title') }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 theme-input">
            </label>
            <label class="space-y-1 text-sm font-bold theme-text-heading">
                <span>Asignar a</span>
                <select name="animal_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 theme-input">
                    <option value="">Visita general</option>
                    @foreach($visit->animals as $animal)
                        <option value="{{ $animal->id }}" @selected(in_array(old('animal_id'), [$animal->id, (string) $animal->id], true))>{{ $animal->name }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="justify-self-start rounded-xl px-4 py-2 text-sm font-bold theme-button-primary">Agregar tarea</button>
        </form>

        @if($pendingCount)
            <form action="{{ route('client.visit-planner.tasks.reschedule', $visit) }}" method="POST" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 p-3">
                @csrf
                <label class="space-y-1 text-sm font-bold theme-text-heading">
                    <span>Nueva fecha para pendientes</span>
                    <input type="date" name="new_date" required value="{{ old('new_date') }}" class="block rounded-xl border border-slate-200 bg-white px-3 py-2 theme-input">
                </label>
                <button type="submit" class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-bold text-slate-600">Reprogramar pendientes</button>
            </form>
        @endif
    @endunless
</section>
@endsection
