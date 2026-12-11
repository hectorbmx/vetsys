@if($date)
    <time datetime="{{ $date->toIso8601String() }}" class="inline-block whitespace-nowrap">
        <span class="block">{{ $date->format('d/m/Y') }}</span>
        <span class="block text-[10px] font-medium text-slate-500">{{ $date->copy()->locale('es')->translatedFormat('F') }}</span>
        @if($showTime ?? false)
            <span class="block text-[10px] font-medium text-slate-500">{{ $date->format('H:i') }}</span>
        @endif
    </time>
@else
    —
@endif
