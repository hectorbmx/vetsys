<div data-row-delete-content
     @if($serviceHistory->currentPage() > $serviceHistory->lastPage()) data-row-delete-page="{{ $serviceHistory->appends(['tab' => 'historial'])->url($serviceHistory->lastPage()) }}" @endif>
    <div class="overflow-hidden border border-slate-100 rounded-2xl">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="theme-surface-dark text-[10px] text-white uppercase tracking-widest">
                    <th class="px-6 py-4 font-black">Fecha</th>

                    <th class="px-6 py-4 font-black">Servicio / Producto</th>
                    <th class="px-6 py-4 font-black text-right">Cant.</th>
                    <th class="px-6 py-4 font-black text-right">Subtotal</th>
                    <th class="px-6 py-4 font-black text-center">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($serviceHistory as $detail)
                    <tr data-row-key="{{ $detail->id }}" class="theme-table-row transition-colors">
                        <td class="px-4 py-3 text-xs font-bold theme-text-heading">{{ optional($detail->note?->date_at)->format('d/m/Y') ?? '--' }}</td>

                        <td class="px-4 py-3 text-xs font-bold theme-text-heading">{{ $detail->catalogItem->name ?? 'Concepto eliminado' }}</td>
                        <td class="px-4 py-3 text-xs font-bold text-right text-slate-500">{{ $detail->quantity }}</td>
                        <td class="px-4 py-3 text-xs font-black text-right theme-text-heading">${{ number_format($detail->subtotal, 2) }}</td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center gap-2">


                                @if($usesMonthlyCutoffBilling)
                                    <form action="{{ route('client.animals.service-details.destroy', [$animal, $detail]) }}" method="POST" data-confirm="¿Eliminar este servicio del historial? Se recalcularán la nota interna y los cortes que incluyen el servicio." data-confirm-danger data-async-row-delete class="inline-flex">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600 transition-colors hover:bg-rose-100 theme-focus-primary"
                                                title="Eliminar servicio" aria-label="Eliminar servicio">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18"/>
                                                <path d="M8 6V4h8v2"/>
                                                <path d="M19 6l-1 14H6L5 6"/>
                                                <path d="M10 11v5"/>
                                                <path d="M14 11v5"/>
                                            </svg>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-xs font-bold text-slate-400">No hay servicios registrados para los filtros seleccionados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">
        {{ $serviceHistory->appends(['tab' => 'historial'])->links() }}
    </div>
</div>
