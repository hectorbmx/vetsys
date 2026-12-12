<div data-row-delete-notification-menu class="relative" x-data="{ notificationsOpen: false }">
    <button type="button"
            data-tour="notifications"
            @click="notificationsOpen = !notificationsOpen"
            class="relative inline-flex items-center gap-2 rounded-xl border px-3.5 py-2.5 transition-all outline-none {{ ($layoutUnreadNotificationsCount ?? 0) > 0 ? 'bg-rose-50 border-rose-200 text-rose-700 shadow-sm' : 'client-chrome-control bg-slate-50 hover:bg-slate-100 border-slate-200 text-slate-600' }}">
        <span class="text-base leading-none">&#128276;</span>
        {{-- <span class="hidden md:inline text-[10px] font-black uppercase tracking-widest">Notificaciones</span> --}}
        @if(($layoutUnreadNotificationsCount ?? 0) > 0)
            <span class="ml-1 min-w-[20px] h-5 rounded-full bg-rose-600 px-1.5 text-[10px] font-black text-white flex items-center justify-center">
                {{ $layoutUnreadNotificationsCount > 9 ? '9+' : $layoutUnreadNotificationsCount }}
            </span>
        @endif
    </button>

    <div x-show="notificationsOpen"
         @click.outside="notificationsOpen = false"
         x-transition
         x-cloak
         class="client-chrome-surface absolute right-0 mt-3 w-96 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl z-50">
        <div class="client-chrome-section px-4 py-3 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-black theme-text-heading uppercase tracking-widest">Notificaciones</p>
                <p class="client-chrome-muted text-[11px] font-semibold text-slate-400">{{ $layoutUnreadNotificationsCount ?? 0 }} sin leer</p>
            </div>
            <a href="{{ route('client.notifications.index') }}" class="text-[10px] font-black uppercase tracking-widest theme-link-primary">Ver todas</a>
        </div>

        <div class="max-h-96 overflow-y-auto divide-y divide-slate-100">
            @forelse(($layoutNotifications ?? collect()) as $notification)
                <a href="{{ route('client.notifications.open', $notification) }}" class="client-chrome-row block px-4 py-3 hover:bg-slate-50 transition-colors {{ $notification->read_at ? '' : 'theme-bg-primary-soft' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-black theme-text-heading">{{ $notification->title }}</p>
                            <p class="client-chrome-muted text-[11px] font-semibold text-slate-500 mt-1 leading-5">{{ $notification->body }}</p>
                            <p class="client-chrome-muted text-[10px] font-bold text-slate-400 mt-2">{{ $notification->created_at->diffForHumans() }}</p>
                        </div>
                        @if(!$notification->read_at)
                            <span class="mt-1 h-2 w-2 rounded-full theme-bg-primary flex-shrink-0"></span>
                        @endif
                    </div>
                </a>
            @empty
                <div class="px-4 py-8 text-center">
                    <p class="text-xs font-black theme-text-heading">Sin notificaciones</p>
                    <p class="client-chrome-muted text-[11px] font-semibold text-slate-400 mt-1">Aqui apareceran avisos de telemedicina y otros eventos.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>

