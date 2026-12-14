<div class="p-2 sm:p-4">
    <div class="grid grid-cols-7 gap-px rounded-xl border border-slate-200 bg-slate-200">
        @foreach(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $weekday)
            <div class="bg-slate-50 py-2 text-center text-[10px] font-bold theme-text-heading sm:text-xs">{{ $weekday }}</div>
        @endforeach
        @for($day = $start->startOfWeek(1); $day->lte($end->endOfWeek(0)); $day = $day->addDay())
            @if(!$day->isSameMonth($start))
                <div aria-hidden="true" class="bg-slate-50"></div>
            @else
                @php
                    $visits = $visitsByDate->get($day->toDateString(), collect())->whereNull('cancelled_at');
                    $count = $visits->count();
                    $tooltipId = 'visit-clients-' . $day->toDateString();
                    $tooltipPosition = $day->dayOfWeekIso <= 4 ? 'left-0' : 'right-0';
                @endphp
                <a href="{{ route('client.visit-planner.index', ['vista' => 'dia', 'fecha' => $day->toDateString()]) }}"
                   @if($day->isSameDay($today)) aria-current="date" @endif
                   aria-label="{{ $day->format('d/m/Y') }}, {{ $count }} {{ $count === 1 ? 'visita' : 'visitas' }}"
                   @if($count) aria-describedby="{{ $tooltipId }}" @endif
                   class="group relative min-h-14 min-w-0 bg-white p-1 text-center theme-table-row sm:min-h-20 sm:p-2 sm:text-left">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-xs font-black {{ $day->isSameDay($today) ? 'theme-button-primary' : 'theme-text-heading' }}">{{ $day->day }}</span>
                    @if($count)
                        <span class="block text-xs font-black leading-tight theme-text-primary sm:text-base">
                            {{ $count }}<span class="hidden sm:inline"> {{ $count === 1 ? 'visita' : 'visitas' }}</span>
                        </span>
                        <span id="{{ $tooltipId }}" role="tooltip"
                              class="pointer-events-none invisible absolute bottom-full z-20 w-32 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-left text-xs shadow-lg group-hover:visible group-focus-visible:visible sm:w-48 {{ $tooltipPosition }}">
                            @foreach($visits as $visit)
                                <span class="block break-words py-0.5 font-semibold theme-text-heading">{{ $visit->customer?->full_name ?? 'Cliente eliminado' }}</span>
                            @endforeach
                        </span>
                    @endif
                </a>
            @endif
        @endfor
    </div>
</div>
