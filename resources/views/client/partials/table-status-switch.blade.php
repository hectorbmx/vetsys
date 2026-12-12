<button type="submit" role="switch" aria-checked="{{ $isActive ? 'true' : 'false' }}"
        aria-label="{{ $statusName }}"
        title="{{ $isActive ? 'Desactivar' : 'Activar' }}"
        class="inline-flex items-center gap-2 rounded-lg text-[10px] font-bold uppercase tracking-wider theme-focus-primary">
    <span aria-hidden="true" class="theme-table-switch-track flex h-6 w-10 shrink-0 items-center rounded-full p-1 transition-colors {{ $isActive ? 'theme-bg-primary' : 'bg-slate-300' }}">
        <span class="theme-table-switch-thumb h-4 w-4 rounded-full bg-white shadow-sm transition-transform {{ $isActive ? 'translate-x-4' : 'translate-x-0' }}"></span>
    </span>
    <span aria-hidden="true" class="{{ $isActive ? 'theme-text-primary-strong' : 'text-slate-400' }}">
        {{ $isActive ? 'Activo' : 'Inactivo' }}
    </span>
</button>
