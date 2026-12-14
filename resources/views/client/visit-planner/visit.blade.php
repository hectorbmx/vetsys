<li class="space-y-2 rounded-xl border border-slate-200 bg-white p-3">
    <div class="space-y-1 break-words">
        <p class="text-xs font-bold text-slate-500">{{ $visit->visit_time ? substr($visit->visit_time, 0, 5) : 'Sin hora' }}</p>
        <p class="text-sm font-black theme-text-heading">{{ $visit->customer?->full_name ?? 'Cliente eliminado' }}</p>
        @if($visit->location)
            <p class="text-sm text-slate-500">{{ $visit->location }}</p>
        @endif
        @if($visit->animals->isNotEmpty())
            <p class="text-xs text-slate-600">{{ $visit->animals->pluck('name')->join(', ') }}</p>
        @endif
    </div>
    {{-- Tareas ocultas temporalmente en el Planificador.
    <a href="{{ route('client.visit-planner.tasks', $visit) }}" class="inline-block text-xs font-bold theme-link-primary">
        Tareas · {{ $visit->completed_tasks_count }} de {{ $visit->tasks_count }}
    </a>
    --}}
    @isset($calendarStatus[$visit->id])
        @if($calendarStatus[$visit->id] === 'Sincronizada')
            <span class="inline-flex align-middle" title="Sincronizada con Google Calendar">
                <svg viewBox="0 0 24 24" class="h-4 w-4" role="img" aria-label="Sincronizada con Google Calendar">
                    <path fill="#fff" d="M5 5h14v14H5z"/>
                    <path fill="#4285f4" d="M2 0h20a2 2 0 0 1 2 2v3H0V2a2 2 0 0 1 2-2z"/>
                    <path fill="#1967d2" d="M0 5h5v14H0z"/>
                    <path fill="#188038" d="M0 19h5v5H2a2 2 0 0 1-2-2z"/>
                    <path fill="#34a853" d="M5 19h14v5H5z"/>
                    <path fill="#fbbc04" d="M19 5h5v14h-5z"/>
                    <path fill="#ea4335" d="M19 19h5l-5 5z"/>
                    <path fill="none" stroke="#4285f4" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.4"
                          d="M7.8 9.5a2 2 0 0 1 1.6-.7c2.3 0 2.4 3.2 0 3.2 2.4 0 2.3 3.2 0 3.2-.7 0-1.2-.3-1.7-.8m6-4 1.9-1.5v6.3"/>
                </svg>
            </span>
        @else
            <p class="text-xs text-slate-500">{{ $calendarStatus[$visit->id] }}</p>
        @endif
    @endisset
    @if($visit->cancelled_at)
        <span class="inline-block rounded-lg bg-slate-100 px-2 py-1 text-xs font-bold text-slate-600">Cancelada</span>
    @else
        <div class="flex flex-wrap items-center gap-2">
            @if(!$visit->visit_time && ($canMoveUp || $canMoveDown))
                <form method="POST" action="{{ route('client.visit-planner.reorder', $visit) }}" class="flex gap-1">
                    @csrf
                    @method('PATCH')
                    <button type="submit" name="direction" value="up" @disabled(!$canMoveUp)
                            aria-label="Subir visita de {{ $visit->customer?->full_name }}" class="rounded-lg bg-slate-100 px-2 py-1 text-slate-600 disabled:opacity-40">↑</button>
                    <button type="submit" name="direction" value="down" @disabled(!$canMoveDown)
                            aria-label="Bajar visita de {{ $visit->customer?->full_name }}" class="rounded-lg bg-slate-100 px-2 py-1 text-slate-600 disabled:opacity-40">↓</button>
                </form>
            @endif
            <a href="{{ route('client.visit-planner.edit', $visit) }}" class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-bold text-slate-600">Editar</a>
            <form method="POST" action="{{ route('client.visit-planner.cancel', $visit) }}" data-confirm="¿Cancelar esta visita?" data-confirm-danger>
                @csrf
                @method('PATCH')
                <button type="submit" class="rounded-lg bg-rose-50 px-2 py-1 text-xs font-bold text-rose-600">Cancelar</button>
            </form>
        </div>
    @endif
</li>
