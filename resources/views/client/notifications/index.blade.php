@extends('layouts.client')

@section('title', 'Notificaciones')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-3xl font-black theme-text-heading tracking-tighter">Notificaciones</h1>
        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mt-1">Avisos internos de telemedicina y eventos del sistema.</p>
    </div>

    <div data-row-delete-list>
        <p data-row-delete-status hidden tabindex="-1" role="status" class="mb-3 text-sm font-semibold theme-text-heading"></p>
        @include('client.notifications.list')
    </div>
</div>
@endsection
