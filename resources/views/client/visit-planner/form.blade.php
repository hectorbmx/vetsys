@extends('layouts.client')

@section('title', $visit->exists ? 'Editar visita' : 'Nueva visita')

@section('content')
<section class="mx-auto max-w-3xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 p-6">
        <h1 class="text-2xl font-black theme-text-heading">{{ $visit->exists ? 'Editar visita' : 'Nueva visita' }}</h1>
        <a href="{{ route('client.visit-planner.index') }}" class="text-sm font-bold theme-link-primary">Volver al Planificador</a>
    </div>
    <form method="POST" action="{{ $visit->exists ? route('client.visit-planner.update', $visit) : route('client.visit-planner.store') }}"
          class="space-y-5 p-6" x-data="{
              customer: @js((string) $selectedCustomer?->id),
              customerName: @js($selectedCustomer?->full_name ?? ''),
              customerQuery: '',
              customerResults: [],
              searchState: '',
              searchEndpoint: @js(route('client.api.buscar-clientes')),
              async searchCustomers() {
                  const query = this.customerQuery.trim();
                  if (query.length < 3 || this.customer) return;
                  this.searchState = 'loading';
                  try {
                      const response = await fetch(this.searchEndpoint + '?q=' + encodeURIComponent(query), {
                          headers: { Accept: 'application/json' },
                      });
                      if (!response.ok) throw new Error();
                      const results = await response.json();
                      if (this.customer || query !== this.customerQuery.trim()) return;
                      this.customerResults = results;
                      this.searchState = results.length ? 'results' : 'empty';
                  } catch {
                      if (!this.customer && query === this.customerQuery.trim()) this.searchState = 'error';
                  }
              },
              selectCustomer(result) {
                  this.customer = String(result.id);
                  this.customerName = result.full_name;
                  this.customerQuery = '';
                  this.customerResults = [];
                  this.searchState = '';
                  this.selected = [];
                  this.loadAnimals();
              },
              changeCustomer() {
                  this.selectCustomer({ id: '', full_name: '' });
                  this.$nextTick(() => this.$refs.customerSearch.focus());
              },
              selected: @js(array_map('strval', array_filter((array) old('animal_ids', $errors->any() ? [] : $animalIds), 'is_scalar'))),
              endpoint: @js(route('client.visit-planner.customer-animals', ['customer' => '__customer__'])),
              animals: [],
              requestVersion: 0,
              loading: false,
              saving: false,
              failed: false,
              async loadAnimals() {
                  const version = ++this.requestVersion;
                  this.animals = [];
                  this.failed = false;
                  this.loading = Boolean(this.customer);
                  if (!this.customer) return;
                  try {
                      const response = await fetch(this.endpoint.replace('__customer__', encodeURIComponent(this.customer)), {
                          headers: { Accept: 'application/json' },
                      });
                      if (!response.ok) throw new Error();
                      const animals = await response.json();
                      if (version === this.requestVersion) this.animals = animals;
                  } catch {
                      if (version === this.requestVersion) this.failed = true;
                  } finally {
                      if (version === this.requestVersion) this.loading = false;
                  }
              },
          }" x-init="loadAnimals()" @pageshow.window="saving = false"
          @submit="if (!customer || loading || failed || saving) $event.preventDefault(); else saving = true">
        @csrf
        @if($visit->exists)
            @method('PATCH')
        @endif

        @if($errors->any())
            <ul role="alert" class="space-y-1 rounded-xl bg-rose-50 p-3 text-sm text-rose-600">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <div class="space-y-1">
            <label for="visit-customer-search" class="block text-sm font-bold theme-text-heading">Cliente</label>
            <input type="hidden" name="customer_id" :value="customer">
            <div x-show="customer" x-cloak class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                <span x-text="customerName" class="text-sm font-bold theme-text-heading"></span>
                <button type="button" @click="changeCustomer()" class="text-xs font-bold theme-link-primary">Cambiar cliente</button>
            </div>
            <div x-show="!customer" class="relative">
                <input id="visit-customer-search" x-ref="customerSearch" type="search" autocomplete="off"
                       placeholder="Buscar por nombre, apellido o teléfono…"
                       x-model="customerQuery"
                       @input="customerResults = []; searchState = ''"
                       @input.debounce.300ms="searchCustomers()"
                       @keydown.enter.prevent="if (customerResults.length === 1) selectCustomer(customerResults[0])"
                       @keydown.escape="customerResults = []; searchState = ''"
                       class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm theme-input">
                <p x-show="customerQuery.trim().length < 3" class="mt-1 text-xs text-slate-500">Escribe al menos 3 caracteres.</p>
                <p x-show="searchState === 'loading'" x-cloak role="status" class="mt-1 text-xs text-slate-500">Buscando clientes…</p>
                <p x-show="searchState === 'empty'" x-cloak role="status" class="mt-1 text-xs text-slate-500">No encontramos clientes.</p>
                <p x-show="searchState === 'error'" x-cloak role="alert" class="mt-1 text-xs text-rose-600">
                    No se pudo buscar. <button type="button" class="underline" @click="searchCustomers()">Reintentar</button>
                </p>
                <ul x-show="customerResults.length" x-cloak aria-label="Clientes encontrados"
                    class="mt-2 max-h-56 divide-y divide-slate-100 overflow-y-auto rounded-xl border border-slate-200 bg-white">
                    <template x-for="result in customerResults" :key="result.id">
                        <li>
                            <button type="button" @click="selectCustomer(result)" class="flex w-full flex-wrap justify-between gap-2 px-3 py-2 text-left text-sm hover:bg-slate-100 focus-visible:bg-slate-100">
                                <span x-text="result.full_name" class="font-bold theme-text-heading"></span>
                                <span x-text="result.phone" class="text-xs text-slate-500"></span>
                            </button>
                        </li>
                    </template>
                </ul>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block space-y-1 text-sm font-bold theme-text-heading">
                <span>Fecha</span>
                <input type="date" name="visit_date" value="{{ old('visit_date', $visit->visit_date?->format('Y-m-d') ?? today()->toDateString()) }}" required
                       class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 theme-input">
            </label>
            <label class="block space-y-1 text-sm font-bold theme-text-heading">
                <span>Hora (opcional)</span>
                <input type="time" name="visit_time" value="{{ old('visit_time', substr($visit->visit_time ?? '', 0, 5)) }}"
                       class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 theme-input">
            </label>
        </div>

        <label class="block space-y-1 text-sm font-bold theme-text-heading">
            <span>Lugar (opcional)</span>
            <input type="text" name="location" maxlength="255" value="{{ old('location', $visit->location) }}" placeholder="Club, establo o dirección"
                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 theme-input">
        </label>

        <fieldset x-show="customer" x-cloak class="space-y-2">
            <legend class="text-sm font-bold theme-text-heading">Caballos</legend>
            <p x-show="loading" role="status" class="text-sm text-slate-500">Cargando caballos…</p>
            <p x-show="failed" role="alert" class="text-sm text-rose-600">
                No se pudieron cargar los caballos.
                <button type="button" @click="loadAnimals()" class="font-bold underline">Reintentar</button>
            </p>
            <p x-show="!loading && !failed && !animals.length" class="text-sm text-slate-500">Este cliente no tiene caballos registrados.</p>
            <div class="flex flex-wrap gap-2">
                <template x-for="animal in animals" :key="animal.id">
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm font-semibold theme-text-heading">
                        <input type="checkbox" name="animal_ids[]" :value="String(animal.id)" x-model="selected">
                        <span x-text="animal.name"></span>
                    </label>
                </template>
            </div>
        </fieldset>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <a x-show="!saving" href="{{ route('client.visit-planner.index', ['fecha' => $visit->visit_date?->toDateString()]) }}"
               class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-bold text-slate-600 hover:outline hover:outline-2 hover:outline-rose-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-rose-500">Cancelar</a>
            <button type="submit" :disabled="!customer || loading || failed || saving"
                    class="theme-button-primary rounded-xl px-5 py-2 text-sm font-bold disabled:opacity-50">Guardar visita</button>
        </div>

        <template x-teleport="body">
            <div x-show="saving" x-cloak role="status" aria-live="polite"
                 class="fixed inset-0 z-[130] grid place-items-center theme-overlay px-4 backdrop-blur-sm">
                <div class="rounded-2xl border border-slate-200 p-6 text-center shadow-2xl"
                     style="background-color: var(--theme-surface, #fff); color: var(--theme-heading, #0f172a)">
                    <div aria-hidden="true" class="mx-auto h-8 w-8 animate-spin rounded-full border-4 theme-border-primary-soft theme-spinner-primary"></div>
                    <p class="mt-3 text-sm font-black">Guardando visita…</p>
                </div>
            </div>
        </template>
    </form>
</section>
@endsection
