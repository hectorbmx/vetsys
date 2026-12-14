<div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 sm:px-6">
    <div class="space-y-1">
        <h2 class="text-sm font-black theme-text-heading">Google Calendar</h2>
        @if(!$configured)
            <p class="text-xs text-slate-500">La conexión todavía no está habilitada en VetSys.</p>
        @elseif($connection?->refresh_token)
            <p class="text-xs text-slate-500">Visitas VetSys · Se sincronizan las visitas que registraste.</p>
            @if($connection->sync_error)
                <p role="status" class="text-xs font-bold text-rose-600">{{ $connection->sync_error }}</p>
            @elseif($connection->last_synced_at)
                <p class="text-xs text-slate-500">Última sincronización {{ $connection->last_synced_at->diffForHumans() }}.</p>
            @endif
        @else
            <p class="text-xs text-slate-500">Copia tus visitas a un calendario privado de Google.</p>
        @endif
    </div>
    @if($configured)
        <div class="flex flex-wrap gap-2">
            @if($connection?->refresh_token)
                <form method="POST" action="{{ route('client.visit-planner.google.sync') }}">
                    @csrf
                    <input type="hidden" name="vista" value="{{ $view }}">
                    <input type="hidden" name="fecha" value="{{ $date->toDateString() }}">
                    <button type="submit" class="theme-button-primary rounded-xl px-3 py-2 text-xs font-bold">Sincronizar ahora</button>
                </form>
                <form method="POST" action="{{ route('client.visit-planner.google.disconnect') }}"
                      data-confirm="¿Desconectar Google Calendar? Los eventos publicados se conservan en Google.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl bg-slate-100 px-3 py-2 text-xs font-bold text-slate-600">Desconectar</button>
                </form>
            @endif
            @if($connection?->refresh_token && $connection->sync_error)
                <form method="POST" action="{{ route('client.visit-planner.google.connect') }}">
                    @csrf
                    <button type="submit" class="rounded-xl bg-slate-100 px-3 py-2 text-xs font-bold text-slate-600">
                        Volver a conectar
                    </button>
                </form>
            @endif
        </div>
    @endif
</div>
