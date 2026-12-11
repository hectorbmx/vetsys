@extends('layouts.client')

@section('content')
@php
    $showCustomerKpiCards = \App\Support\TenantKpiVisibility::isVisible(auth()->user()?->tenant, \App\Support\TenantKpiVisibility::CUSTOMER_SHOW);
@endphp
<div
    x-data="{
        tab: '{{ session('activeCustomerTab', request('tab', 'mascotas')) }}',
        hideCustomerKpis: false,
        animalModalOpen: false,
        animalSearch: '',
        paymentEditOpen: false,
        paymentSaving: false,
        paymentSavingText: '',
        paymentEdit: {
            action: '',
            amount: '',
            paidAt: '',
            paymentMethodId: '',
            reference: '',
            history: [],
        },
        init() {
            this.hideCustomerKpis = localStorage.getItem('customerProfile.hideCustomerKpis') === '1';
            if (@js($usesMonthlyCutoffBilling) && this.tab === 'configuracion') {
                this.tab = 'notas';
            }
        },
        toggleCustomerKpis() {
            this.hideCustomerKpis = !this.hideCustomerKpis;
            localStorage.setItem('customerProfile.hideCustomerKpis', this.hideCustomerKpis ? '1' : '0');
        },
        openPaymentEdit(payment) {
            this.paymentEdit = {
                action: @js(route('client.payments.update', ['payment' => '__PAYMENT__'])),
                amount: payment.amount,
                paidAt: payment.paidAt,
                paymentMethodId: payment.paymentMethodId,
                reference: payment.reference || '',
                history: payment.history || [],
            };
            this.paymentEdit.action = this.paymentEdit.action.replace('__PAYMENT__', payment.id);
            this.paymentEditOpen = true;
        },
        closePaymentEdit() {
            if (!this.paymentSaving) this.paymentEditOpen = false;
        },
        beginPaymentSave(event, message) {
            if (this.paymentSaving) { event.preventDefault(); return; }
            this.paymentSavingText = message;
            this.paymentSaving = true;
        },
        ...pagoModal({{ $customer->id }}, @js($usesMonthlyCutoffBilling), {{ (float) max($billingBalance ?? 0, 0) }}),
        ...statementModalState()
    }"
    class="-mt-10 p-4 max-w-[1500px] mx-auto space-y-3"
>
    {{-- FLASH --}}
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-5 py-3 rounded-2xl text-xs font-bold">
            &#10003; {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-5 py-3 rounded-2xl text-xs font-bold">{{ session('error') }}</div>
    @endif
    @include('client.customers.partials.activation-invite')
    @if(session('customer_payment_link_url') || session('payment_link_url'))
        @php $generatedPaymentUrl = session('customer_payment_link_url') ?? session('payment_link_url'); @endphp
        <div x-data="{ copied: false, url: @js($generatedPaymentUrl) }" class="bg-[#F4F3FF] border border-[#DAD7FE] rounded-2xl p-5">
            <p class="text-[10px] font-black uppercase tracking-widest text-[#635BFF]">Link Stripe generado</p>
            <div class="flex gap-3 mt-3">
                <input readonly :value="url" class="flex-1 bg-white border border-[#DAD7FE] rounded-xl px-4 py-2.5 text-xs font-semibold">
                <button type="button" @click="navigator.clipboard.writeText(url); copied = true; setTimeout(() => copied = false, 1800)" class="bg-[#635BFF] text-white px-4 py-2 rounded-xl text-[10px] font-black uppercase"><span x-text="copied ? 'Copiado' : 'Copiar'"></span></button>
            </div>
        </div>
    @endif

   {{-- ACCESO APP/WEB --}}
    @php
        $activePortalAccess = $customer->portalAccesses->firstWhere('status', 'active');
        $latestPortalAccess = $activePortalAccess ?? $customer->portalAccesses->sortByDesc('updated_at')->first();
        $portalUser = $latestPortalAccess?->user ?? $customer->portalUserLinks->first()?->user;
        $assignedPatientsCount = $customer->finalUserPatientAssignments->whereNull('revoked_at')->count();
    @endphp
    @if($showCustomerKpiCards)
    <div class="flex justify-end">
        <div class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white/80 p-1 shadow-sm">
            <button
                type="button"
                @click="toggleCustomerKpis()"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                :title="hideCustomerKpis ? 'Mostrar KPIs' : 'Ocultar KPIs'"
                :aria-label="hideCustomerKpis ? 'Mostrar KPIs' : 'Ocultar KPIs'"
            >
                <span x-text="hideCustomerKpis ? '\u25A6' : '\u25A4'"></span>
            </button>
        </div>
    </div>
    @endif

    @if($showCustomerKpiCards)
   {{-- KPIs dinamicos --}}
    <div x-show="!hideCustomerKpis" x-cloak>
        @if($usesMonthlyCutoffBilling)
            <div x-show="tab === 'mascotas'" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="group bg-gradient-to-br from-indigo-600 to-violet-700 border border-indigo-700 rounded-[24px] p-6 shadow-xl flex items-center justify-between text-white">
                    <div class="space-y-1">
                        <p class="text-[10px] font-black text-indigo-100 uppercase tracking-widest">Caballos registrados</p>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black tracking-tight">{{ $horsesTotal }}</span>
                            <span class="text-[10px] font-medium text-indigo-100">caballo(s)</span>
                        </div>
                        <p class="text-[10px] text-indigo-100 font-medium">{{ $horsesInactive }} inactivo(s)</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-xl">&#9679;</div>
                </div>

                <div class="group bg-gradient-to-br from-emerald-500 to-teal-600 border border-emerald-600 rounded-[24px] p-6 shadow-xl flex items-center justify-between text-white">
                    <div class="space-y-1">
                        <p class="text-[10px] font-black text-emerald-100 uppercase tracking-widest">Ultimo caballo atendido</p>
                        @if($lastHorseService)
                            <span class="block text-3xl font-black tracking-tight truncate max-w-[220px]">{{ $lastHorseService->animal->name ?? 'Sin paciente' }}</span>
                            <p class="text-[10px] text-emerald-100 font-medium">
                                {{ optional($lastHorseService->note?->date_at)->format('d/m/Y') ?? '--' }} &middot; {{ $lastHorseService->catalogItem->name ?? 'Servicio' }}
                            </p>
                        @else
                            <span class="block text-3xl font-black tracking-tight">Sin datos</span>
                            <p class="text-[10px] text-emerald-100 font-medium">Aun no hay servicios registrados</p>
                        @endif
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-xl">&#10003;</div>
                </div>

                <div class="group bg-gradient-to-br from-slate-800 to-slate-950 border border-slate-900 rounded-[24px] p-6 shadow-xl flex items-center justify-between text-white">
                    <div class="space-y-1">
                        <p class="text-[10px] font-black text-slate-200 uppercase tracking-widest">Servicios del mes</p>
                        <span class="block text-3xl font-black tracking-tight">{{ $monthlyHorseServicesCount }}</span>
                        <p class="text-[10px] text-slate-200 font-medium">${{ number_format($monthlyHorseServicesTotal, 2) }} acumulados</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-xl">&#36;</div>
                </div>
            </div>

            <div x-show="tab === 'notas'" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="group bg-gradient-to-br from-rose-500 to-red-600 border border-rose-600 rounded-[24px] p-6 shadow-xl flex items-center justify-between text-white">
                    <div class="space-y-1">
                        <p class="text-[10px] font-black text-rose-100 uppercase tracking-widest">Cargos acumulados</p>
                        <span class="block text-3xl font-black tracking-tight">${{ number_format($billingChargesTotal, 2) }}</span>
                        <p class="text-[10px] text-rose-100 font-medium">{{ $billingServiceCharges->count() }} servicios registrados</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-xl">!</div>
                </div>

                <div class="group bg-gradient-to-br from-emerald-500 to-teal-600 border border-emerald-600 rounded-[24px] p-6 shadow-xl flex items-center justify-between text-white">
                    <div class="space-y-1">
                        <p class="text-[10px] font-black text-emerald-100 uppercase tracking-widest">Cargos del mes</p>
                        <span class="block text-3xl font-black tracking-tight">${{ number_format($monthlyHorseServicesTotal, 2) }}</span>
                        <p class="text-[10px] text-emerald-100 font-medium">{{ $monthlyHorseServicesCount }} servicio(s) este mes</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-xl">&#36;</div>
                </div>

                <div class="group {{ $billingBalance > 0 ? 'bg-gradient-to-br from-rose-600 to-pink-700 border-rose-700' : 'bg-gradient-to-br from-slate-600 to-slate-800 border-slate-700' }} border rounded-[24px] p-6 shadow-xl flex items-center justify-between text-white">
                    <div class="space-y-1">
                        <p class="text-[10px] font-black text-white/80 uppercase tracking-widest">Balance actual</p>
                        <span class="block text-3xl font-black tracking-tight">${{ number_format($billingBalance, 2) }}</span>
                        <p class="text-[10px] text-white/80 font-medium">{{ $billingBalance > 0 ? 'Saldo pendiente' : 'Sin adeudo pendiente' }}</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-xl">&#9679;</div>
                </div>
            </div>

            <div x-show="tab === 'pagos'" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="group bg-gradient-to-br from-emerald-500 to-teal-600 border border-emerald-600 rounded-[24px] p-6 shadow-xl flex items-center justify-between text-white">
                    <div class="space-y-1">
                        <p class="text-[10px] font-black text-emerald-100 uppercase tracking-widest">Total abonado</p>
                        <span class="block text-3xl font-black tracking-tight">${{ number_format($billingPaymentsTotal, 2) }}</span>
                        <p class="text-[10px] text-emerald-100 font-medium">{{ $customer->payments->count() }} pago(s) registrados</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-xl">&#36;</div>
                </div>

                <div class="group bg-gradient-to-br from-cyan-500 to-teal-600 border border-cyan-600 rounded-[24px] p-6 shadow-xl flex items-center justify-between text-white">
                    <div class="space-y-1">
                        <p class="text-[10px] font-black text-cyan-100 uppercase tracking-widest">Abonos del mes</p>
                        <span class="block text-3xl font-black tracking-tight">${{ number_format($monthlyPaymentsTotal, 2) }}</span>
                        <p class="text-[10px] text-cyan-100 font-medium">{{ $monthlyPaymentsCount }} pago(s) este mes</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-xl">&#10003;</div>
                </div>

                <div class="group {{ $billingBalance > 0 ? 'bg-gradient-to-br from-rose-600 to-pink-700 border-rose-700' : 'bg-gradient-to-br from-slate-600 to-slate-800 border-slate-700' }} border rounded-[24px] p-6 shadow-xl flex items-center justify-between text-white">
                    <div class="space-y-1">
                        <p class="text-[10px] font-black text-white/80 uppercase tracking-widest">Balance actual</p>
                        <span class="block text-3xl font-black tracking-tight">${{ number_format($billingBalance, 2) }}</span>
                        <p class="text-[10px] text-white/80 font-medium">{{ $billingBalance > 0 ? 'Saldo pendiente' : 'Sin adeudo pendiente' }}</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-xl">&#9679;</div>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="group bg-gradient-to-br from-rose-500 to-red-600 border border-rose-600 rounded-[24px] p-6 shadow-xl flex items-center justify-between text-white">
                    <div class="space-y-1">
                        <p class="text-[10px] font-black text-rose-100 uppercase tracking-widest">Adeudo General</p>
                        <span class="block text-3xl font-black tracking-tight">${{ number_format($customer->outstanding_balance, 2) }}</span>
                        <p class="text-[10px] text-rose-100 font-medium">{{ $customer->saleNotes->filter(fn ($note) => $note->balance > 0)->count() }} nota(s) pendiente(s)</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-xl">!</div>
                </div>

                <div class="group bg-gradient-to-br from-emerald-500 to-teal-600 border border-emerald-600 rounded-[24px] p-6 shadow-xl flex items-center justify-between text-white">
                    <div class="space-y-1">
                        <p class="text-[10px] font-black text-emerald-100 uppercase tracking-widest">Ultimo Pago</p>
                        @php $lastPayment = $customer->payments->sortByDesc('created_at')->first(); @endphp
                        <span class="block text-3xl font-black tracking-tight">${{ number_format($lastPayment?->amount ?? 0, 2) }}</span>
                        <p class="text-[10px] text-emerald-100 font-medium">{{ $lastPayment ? $lastPayment->created_at->format('d/m/Y') : 'Sin pagos registrados' }}</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-xl">&#36;</div>
                </div>

                <div class="group bg-gradient-to-br from-indigo-600 to-violet-700 border-indigo-700 border rounded-[24px] p-6 shadow-xl flex items-center justify-between text-white">
                    <div class="space-y-1">
                        <p class="text-[10px] font-black text-indigo-100 uppercase tracking-widest">Caballos Registrados</p>
                        <span class="block text-3xl font-black tracking-tight">{{ $customer->animals->count() }}</span>
                        <p class="text-[10px] text-indigo-100 font-medium">caballo(s)</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-xl">&#9679;</div>
                </div>
            </div>
        @endif
    </div>
    @endif
    
        {{-- ============================================================
             MODAL DE PAGO
             ============================================================ --}}
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-sm"
            @keydown.escape.window="open = false"
            style="display: none"
        >
            <div
                @click.outside="open = false"
                class="bg-white rounded-[24px] shadow-2xl w-full max-w-md overflow-hidden"
            >
                {{-- Header modal --}}
                <div class="px-6 pt-6 pb-4 border-b border-slate-100 flex justify-between items-center">
                    <div>
                        <h2 class="text-base font-black theme-text-heading">{{ $usesMonthlyCutoffBilling ? 'Registrar Abono' : 'Registrar Pago' }}</h2>
                        <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-0.5">{{ $customer->full_name }}</p>
                    </div>
                    <button @click="open = false" class="text-slate-400 hover:text-slate-600 transition-colors text-xl font-light">&times;</button>
                </div>

                {{-- Formulario --}}
                <form method="POST" action="{{ route('client.customers.payments.store', $customer) }}" @submit="beginPaymentSave($event, 'Registrando pago...')">
                    @csrf
                    <div class="px-6 py-5 space-y-4">

                        {{-- Monto --}}
                        <div>
                            <label class="block text-[10px] text-slate-400 font-black uppercase tracking-widest mb-1.5">
                                {{ $usesMonthlyCutoffBilling ? 'Monto del abono' : 'Monto a pagar' }}
                            </label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-sm">$</span>
                                <input
                                    type="number"
                                    name="amount"
                                    min="0.01"
                                    step="0.01"
                                    placeholder="0.00"
                                    x-model="amount"
                                    @input.debounce.400ms="fetchPreview()"
                                    class="w-full pl-7 pr-4 py-3 border border-slate-200 rounded-xl text-sm font-bold focus:outline-none theme-input focus:ring-2 theme-ring-primary transition-all"
                                    required
                                />
                            </div>
                        </div>

                        {{-- Fecha del abono --}}
                        <div>
                            <label class="block text-[10px] text-slate-400 font-black uppercase tracking-widest mb-1.5">
                                {{ $usesMonthlyCutoffBilling ? 'Fecha del abono' : 'Fecha del pago' }}
                            </label>
                            <input
                                type="date"
                                name="paid_at"
                                value="{{ now()->toDateString() }}"
                                class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm font-bold text-slate-700 focus:outline-none theme-input focus:ring-2 theme-ring-primary transition-all"
                                required
                            />
                        </div>

                        {{-- Metodo de pago --}}
                        <div>
                            <label class="block text-[10px] text-slate-400 font-black uppercase tracking-widest mb-1.5">
                                Metodo de Pago
                            </label>
                            <select
                                name="payment_method_id"
                                x-model="paymentMethodId"
                                @change="isCard = $event.target.selectedOptions[0]?.dataset.card === '1'"
                                class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm font-bold text-slate-700 focus:outline-none theme-input focus:ring-2 theme-ring-primary transition-all bg-white"
                                required
                            >
                                <option value="">Seleccionar...</option>
                                @foreach($paymentMethods as $method)
                                    @php $isCardMethod = str_contains(str($method->slug . ' ' . $method->name)->lower()->ascii()->toString(), 'tarjeta') || str_contains(str($method->slug . ' ' . $method->name)->lower()->ascii()->toString(), 'tarteja') || str_contains(str($method->slug . ' ' . $method->name)->lower()->ascii()->toString(), 'card') || str_contains(str($method->slug . ' ' . $method->name)->lower()->ascii()->toString(), 'stripe'); @endphp
                                    <option value="{{ $method->id }}" data-card="{{ $isCardMethod ? '1' : '0' }}">{{ $method->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Referencia (opcional) --}}
                        <div x-show="!isCard">
                            <label class="block text-[10px] text-slate-400 font-black uppercase tracking-widest mb-1.5">
                                Referencia <span class="text-slate-300 normal-case font-normal">(opcional)</span>
                            </label>
                            <input
                                type="text"
                                name="reference"
                                placeholder="No. de transferencia, cheque, etc."
                                class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm font-medium focus:outline-none theme-input focus:ring-2 theme-ring-primary transition-all"
                            />
                        </div>

                        @if($usesMonthlyCutoffBilling)
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 px-4 py-3">
                            <div class="flex items-center justify-between gap-4">
                                <span class="text-[10px] font-black uppercase tracking-widest text-slate-400">Saldo actual</span>
                                <span class="text-sm font-black theme-text-heading">${{ number_format($billingBalance, 2) }}</span>
                            </div>
                            <p class="mt-2 text-[11px] font-semibold text-slate-400">
                                El abono se aplicara al saldo general del cliente.
                            </p>
                        </div>
                        @endif

                        {{-- PREVIEW FIFO --}}
                        <div
                            x-show="!isMonthlyMode && (distribution.length > 0 || leftover > 0)"
                            x-transition
                            class="bg-slate-50 border border-slate-200 rounded-2xl overflow-hidden"
                        >
                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 px-4 pt-4 pb-2">
                                Distribucion del pago
                            </p>
                            <div class="divide-y divide-slate-100">
                                <template x-for="row in distribution" :key="row.folio">
                                    <div class="flex items-center justify-between px-4 py-3">
                                        <div>
                                            <p class="text-xs font-black text-slate-700" x-text="row.folio"></p>
                                            <p class="text-[10px] text-slate-400">
                                                Saldo: $<span x-text="fmt(row.balance)"></span>
                                                &rarr; $<span x-text="fmt(row.new_balance)" :class="row.new_balance <= 0 ? 'text-emerald-500 font-black' : 'text-slate-500'"></span>
                                            </p>
                                        </div>
                                        <span class="text-xs font-black text-emerald-600">
                                            -$<span x-text="fmt(row.amount_applied)"></span>
                                        </span>
                                    </div>
                                </template>

                                {{-- Sobrante --}}
                                <div x-show="leftover > 0" class="flex items-center justify-between px-4 py-3 bg-amber-50">
                                    <p class="text-[10px] font-black uppercase tracking-widest text-amber-500">Sin aplicar</p>
                                    <span class="text-xs font-black text-amber-500">$<span x-text="fmt(leftover)"></span></span>
                                </div>
                            </div>
                        </div>

                        {{-- Estado de carga del preview --}}
                        <p x-show="loading && !isMonthlyMode" class="text-[10px] text-slate-400 text-center animate-pulse">
                            Calculando distribucion...
                        </p>

                    </div>

                    {{-- Footer modal --}}
                    <div class="px-6 pb-6 flex gap-3">
                        <button
                            type="button"
                            @click="open = false"
                            class="flex-1 py-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-black transition-all"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            class="flex-1 py-3 theme-button-primary disabled:bg-slate-200 disabled:text-slate-400 rounded-xl text-xs font-black transition-all"
                        >
                            {{ $usesMonthlyCutoffBilling ? 'Registrar abono / Generar link' : 'Registrar pago / Generar link' }}
                        </button>
                    </div>
                </form>
            </div>
            </div>

    {{-- CONTENIDO DE TABS --}}
    <div class="bg-white border border-slate-200 rounded-[24px] overflow-hidden">
        <div class="border-b border-slate-100 bg-slate-50/50 p-5">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-2xl font-black theme-text-heading">CLIENTE: {{ $customer->full_name }}</h1>
                    <p class="mt-1 text-xs font-bold uppercase tracking-widest {{ $billingBalance > 0 ? 'text-red-600' : 'text-slate-400' }}">
                        {{ $billingBalance < 0 ? 'Saldo a favor' : 'Saldo' }}: ${{ number_format(abs($billingBalance), 2) }}
                    </p>
                </div>
                <a href="{{ route('client.customers.index') }}"
                   class="inline-flex items-center justify-center rounded-xl bg-slate-100 px-4 py-2 text-xs font-black text-slate-700 transition-all hover:bg-slate-200">
                    &larr; Volver
                </a>
            </div>
        </div>
        <div class="border-b border-slate-100 bg-white p-4">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-wrap gap-2">
                    @include('client.customers.partials.tabs-nav')
                </div>
                <div x-show="tab === 'mascotas'" x-cloak class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-end">
                    <a href="{{ route('client.ventas.create', ['customer_id' => $customer->id]) }}"
                       class="inline-flex items-center justify-center theme-button-dark px-4 py-2.5 rounded-xl text-[11px] font-black uppercase tracking-widest transition-all shadow-sm">
                        Agregar servicios
                    </a>
                    <button
                        @click="animalModalOpen = true"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 theme-button-primary text-xs font-black rounded-xl transition-colors"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Agregar Caballo
                    </button>
                </div>
                <div x-show="tab === 'notas' || tab === 'pagos'" x-cloak class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-end">
                    @if($usesMonthlyCutoffBilling)
                        <button
                            x-show="tab === 'notas'"
                            x-cloak
                            type="button"
                            @click="openStatementModal({
                                id: {{ $customer->id }},
                                name: @js($customer->full_name),
                                previewUrl: @js(route('client.customers.statements.preview', $customer)),
                                storeUrl: @js(route('client.customers.statements.store-manual', $customer))
                            })"
                            class="theme-button-dark rounded-xl px-4 py-2.5 text-[10px] font-black uppercase tracking-widest shadow-sm transition-all"
                        >
                            Generar corte
                        </button>
                    @endif
                    <button type="button" @click="open = true" class="theme-button-primary rounded-xl px-4 py-2.5 text-[10px] font-black uppercase tracking-widest shadow-sm transition-all">
                        {{ $usesMonthlyCutoffBilling ? 'Registrar abono' : 'Registrar pago' }}
                    </button>
                </div>
            </div>
        </div>

        {{-- TAB: NOTAS / CUENTAS --}}
        <div x-show="tab === 'notas'" class="p-6">
            @if($usesMonthlyCutoffBilling)
            <div class="mb-5 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h2 class="text-sm font-black theme-text-heading uppercase tracking-widest">Cortes del cliente</h2>
                    <p class="text-[11px] text-slate-400 font-semibold mt-1">Resumen de estados de cuenta generados para este cliente.</p>
                </div>
                <div class="lg:min-w-[260px] text-left lg:text-right">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Balance total del cliente</p>
                    <p class="mt-1 text-xl font-black text-rose-600">${{ number_format((float) $billingBalance, 2) }}</p>
                </div>
                {{-- <a href="{{ route('client.ventas.create', ['customer_id' => $customer->id]) }}"
                   class="theme-button-dark px-4 py-2.5 rounded-xl text-[11px] font-black uppercase tracking-widest transition-all shadow-sm">
                    Agregar servicios
                </a> --}}
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-100">
            <table class="w-full min-w-[980px] table-fixed text-center">
                <thead>
                    <tr class="theme-surface-dark text-[10px] text-white uppercase tracking-widest">
                        <th class="px-6 py-4 font-black text-center">Fecha registro</th>
                        <th class="px-6 py-4 font-black text-center">Costo</th>
                        <th class="px-6 py-4 font-black text-center">Servicios</th>
                        <th class="px-6 py-4 font-black text-center">Desde</th>
                        <th class="px-6 py-4 font-black text-center">Hasta</th>
                        {{-- <th class="px-6 py-4 font-black text-center">Pagos del mes</th> --}}
                        {{-- Saldo final y estado se omiten aqui para evitar confundir balance del corte con saldo global del cliente. --}}
                        <th class="px-6 py-4 font-black text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customer->statements as $statement)
                        <tr class="odd:bg-white even:bg-slate-50/70 hover:bg-slate-100/70 transition-colors">
                            <td class="px-6 py-4 text-center text-xs font-bold text-slate-500">
                                {{ $statement->created_at?->format('d/m/Y') ?? '--' }}
                            </td>
                            <td class="px-6 py-4 text-center text-xs font-black theme-text-heading">${{ number_format((float) $statement->period_charges, 2) }}</td>
                            <td class="px-6 py-4 text-center text-xs font-black theme-text-heading">{{ number_format((int) ($statement->services_count ?? 0)) }}</td>
                            <td class="px-6 py-4 text-center text-xs font-bold theme-text-heading">
                                {{ $statement->period_start?->format('d/m/Y') ?? '--' }}
                                @if($statement->needs_recalculation ?? false)
                                    <span class="mt-1 inline-flex rounded-full bg-amber-50 px-2 py-1 text-[9px] font-black uppercase tracking-widest text-amber-700">
                                        Recalculo disponible
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center text-xs font-bold theme-text-heading">
                                {{ $statement->period_end?->format('d/m/Y') ?? '--' }}
                            </td>
                            {{-- <td class="px-6 py-4 text-center text-xs font-black text-emerald-600">${{ number_format((float) $statement->period_payments, 2) }}</td> --}}
                            <td class="px-6 py-4 text-center">
                                <div class="flex flex-wrap items-center justify-center gap-2">
                                    <a href="{{ route('client.customers.statements.show', [$customer, $statement]) }}"
                                       title="Abrir corte"
                                       aria-label="Abrir corte"
                                       class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 theme-text-primary transition hover:bg-slate-50 theme-hover-text-heading">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                    </a>
                                    @if($statement->pdf_path)
                                        <a href="{{ route('client.customers.statements.pdf', [$customer, $statement]) }}"
                                           target="_blank"
                                           title="Abrir PDF"
                                           aria-label="Abrir PDF"
                                           class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-rose-100 bg-rose-50 text-rose-600 transition hover:border-rose-200 hover:bg-rose-100 hover:text-rose-700">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"></path>
                                                <path d="M14 2v6h6"></path>
                                                <path d="M9 15h1"></path>
                                                <path d="M14 15h1"></path>
                                                <path d="M9 18h6"></path>
                                            </svg>
                                        </a>
                                    @endif
                                    <form action="{{ route('client.customers.statements.recalculate', [$customer, $statement]) }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                                title="Recalcular corte"
                                                aria-label="Recalcular corte"
                                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border transition {{ ($statement->needs_recalculation ?? false) ? 'border-amber-300 bg-amber-100 text-amber-800 shadow-sm hover:bg-amber-200' : 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 12a9 9 0 0 1 15-6.7"></path>
                                                <path d="M21 4v6h-6"></path>
                                                <path d="M21 12a9 9 0 0 1-15 6.7"></path>
                                                <path d="M3 20v-6h6"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-xs font-bold text-slate-400">
                                Aun no hay cortes generados para este cliente.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            @else
            <div class="flex justify-between items-center gap-4 mb-5">
                <div>
                    <h2 class="text-sm font-black theme-text-heading uppercase tracking-widest">Notas de Venta</h2>
                    <p class="text-[11px] text-slate-400 font-semibold mt-1">Ventas y saldos registrados para este cliente.</p>
                </div>
                <a href="{{ route('client.ventas.create', ['customer_id' => $customer->id]) }}"
                   class="theme-button-dark px-4 py-2.5 rounded-xl text-[11px] font-black uppercase tracking-widest transition-all shadow-sm">
                    Nueva nota
                </a>
            </div>

            <table class="w-full text-left">
                <thead>
                    <tr class="theme-surface-dark text-[10px] text-white uppercase tracking-widest">
                        <th class="px-6 py-4 font-black">Folio</th>
                        <th class="px-6 py-4 font-black">Fecha</th>
                        <th class="px-6 py-4 font-black">Total</th>
                        <th class="px-6 py-4 font-black">Saldo</th>
                        <th class="px-6 py-4 font-black">Estatus</th>
                        <th class="px-6 py-4 font-black text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($customer->saleNotes as $note)
                        <tr x-data="{ openPayment: false, paymentMethodId: '', isCard: false }">
                            <td class="py-4 text-xs font-bold">{{ $note->folio }}</td>
                            <td class="py-4 text-xs font-medium text-slate-600">{{ $note->date_at->format('d/m/Y') }}</td>
                            <td class="py-4 text-xs font-black">${{ number_format($note->total, 2) }}</td>
                            <td class="py-4 text-xs font-bold {{ $note->balance <= 0 ? 'text-emerald-500' : 'text-rose-600' }}">
                                ${{ number_format($note->balance ?? 0, 2) }}
                            </td>
                            <td class="py-4">
                                <span class="inline-flex px-2.5 py-1 rounded-full text-[9px] font-black uppercase tracking-widest {{ $note->balance <= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }}">
                                    {{ $note->balance <= 0 ? 'Pagada' : 'Pendiente' }}
                                </span>
                            </td>
                            <td class="py-4 text-right">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    @if($note->balance > 0)
                                        <button type="button" @click="openPayment = true" class="inline-flex items-center justify-center theme-button-primary px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all shadow-sm">Pagar</button>
                                    @endif
                                    <a href="{{ route('client.ventas.show', $note) }}"
                                       class="inline-flex items-center justify-center theme-button-dark px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all shadow-sm">
                                        Ver nota
                                    </a>

                                    @if($note->payments->isEmpty())
                                        <a href="{{ route('client.ventas.edit', $note) }}"
                                           class="inline-flex items-center justify-center rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[10px] font-black uppercase tracking-widest text-amber-700 transition-all hover:bg-amber-100">
                                            Editar
                                        </a>
                                        {{-- <form action="{{ route('client.ventas.destroy', $note) }}" method="POST" class="inline" onsubmit="return confirm('Eliminar esta nota? Esta accion no se puede deshacer.');"> --}}
                                        <form action="{{ route('client.ventas.destroy', ['note' => $note, 'redirect_to_customer' => $note->customer_id]) }}" method="POST" class="inline" onsubmit="return confirm('Eliminar esta nota? Esta accion no se puede deshacer.');">    
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[10px] font-black uppercase tracking-widest text-rose-700 transition-all hover:bg-rose-100">
                                                Eliminar
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                @if($note->balance > 0)
                                    <div x-show="openPayment" x-cloak class="fixed inset-0 z-50 flex items-center justify-center theme-overlay backdrop-blur-sm p-4" @keydown.escape.window="openPayment = false">
                                        <div class="bg-white rounded-[24px] shadow-2xl w-full max-w-md p-6 text-left" @click.outside="openPayment = false">
                                            <div class="flex justify-between items-start gap-4 mb-5">
                                                <div>
                                                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Cobrar nota</p>
                                                    <h3 class="text-lg font-black mt-1">{{ $note->folio }}</h3>
                                                    <p class="text-xs font-bold text-rose-500 mt-1">Saldo ${{ number_format($note->balance, 2) }}</p>
                                                </div>
                                                <button type="button" @click="openPayment = false" class="w-9 h-9 rounded-xl bg-slate-100 text-slate-500 font-black">x</button>
                                            </div>
                                            <form method="POST" action="{{ route('client.ventas.manual-payment', $note) }}" class="space-y-4" @submit="beginPaymentSave($event, 'Registrando pago...')">
                                                @csrf
                                                <input type="hidden" name="amount" value="{{ $note->balance }}">
                                                <div>
                                                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Metodo de pago</label>
                                                    <select name="payment_method_id" x-model="paymentMethodId" @change="isCard = $event.target.selectedOptions[0]?.dataset.card === '1'" required class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold bg-white">
                                                        <option value="">Seleccionar...</option>
                                                        @foreach($paymentMethods as $method)
                                                            @php $noteCardMethod = str_contains(str($method->slug . ' ' . $method->name)->lower()->ascii()->toString(), 'tarjeta') || str_contains(str($method->slug . ' ' . $method->name)->lower()->ascii()->toString(), 'tarteja') || str_contains(str($method->slug . ' ' . $method->name)->lower()->ascii()->toString(), 'card') || str_contains(str($method->slug . ' ' . $method->name)->lower()->ascii()->toString(), 'stripe'); @endphp
                                                            <option value="{{ $method->id }}" data-card="{{ $noteCardMethod ? '1' : '0' }}">{{ $method->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div x-show="!isCard">
                                                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Referencia opcional</label>
                                                    <input name="reference" class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm">
                                                </div>
                                                <button type="submit" class="w-full theme-bg-primary disabled:bg-slate-200 text-white disabled:text-slate-400 rounded-xl px-4 py-3 text-xs font-black uppercase tracking-widest">
                                                    Aplicar pago / Generar link
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endif

                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-4 text-xs text-slate-400">Sin notas registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            @endif
        </div>

        {{-- TAB: MASCOTAS --}}
<div x-show="tab === 'mascotas'" class="p-6">
  <div>
    {{-- MODAL: AGREGAR MASCOTA --}}
    <div 
        x-show="animalModalOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm"
        @keydown.escape.window="animalModalOpen = false"
    >
        <div
            class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 overflow-hidden"
            @click.outside="animalModalOpen = false"
        >
            {{-- Header --}}
            <div class="flex items-center justify-between bg-slate-700 px-6 py-4 text-white">
                <h3 class="text-sm font-black">Nuevo Caballo</h3>
                <button type="button" aria-label="Cerrar" @click="animalModalOpen = false" class="text-slate-200 hover:text-white transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Formulario --}}
            <form action="{{ route('client.animals.store') }}" method="POST" class="px-6 py-5 space-y-4">
                @csrf
                <input type="hidden" name="customer_id" value="{{ $customer->id }}">
                <input type="hidden" name="redirect_to" value="{{ route('client.customers.show', $customer) }}">

                {{-- Nombre + Tipo --}}
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-black theme-text-heading uppercase tracking-widest mb-1">Nombre *</label>
                        <input
                            type="text"
                            name="name"
                            required
                            placeholder="Ej. Firulais"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold theme-text-heading focus:outline-none focus:ring-2 theme-focus-ring-primary"
                        >
                    </div>
                    <div>
                        <label class="block text-[10px] font-black theme-text-heading uppercase tracking-widest mb-1">Especie *</label>
                        @php
                            $defaultAnimalTypeId = old('animal_type_id', optional($animalTypes->first())->id);
                        @endphp
                        <select
                            name="animal_type_id"
                            required
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold theme-text-heading focus:outline-none focus:ring-2 theme-focus-ring-primary"
                        >
                            <option value="" {{ blank($defaultAnimalTypeId) ? 'selected' : '' }}>Seleccionar...</option>
                            @foreach($animalTypes as $type)
                                <option value="{{ $type->id }}" {{ (string) $defaultAnimalTypeId === (string) $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Sexo + Fecha nacimiento --}}
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-black theme-text-heading uppercase tracking-widest mb-1">Sexo *</label>
                        <select
                            name="sex"
                            required
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold theme-text-heading focus:outline-none focus:ring-2 theme-focus-ring-primary"
                        >
                            <option value="">Seleccionar...</option>
                            <option value="male">Macho</option>
                            <option value="female">Hembra</option>
                            <option value="unknown">Desconocido</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black theme-text-heading uppercase tracking-widest mb-1">Fecha de nacimiento</label>
                        <input
                            type="date"
                            name="birthdate"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold theme-text-heading focus:outline-none focus:ring-2 theme-focus-ring-primary"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-black theme-text-heading uppercase tracking-widest mb-1">Club</label>
                    <select
                        name="club_id"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold theme-text-heading focus:outline-none focus:ring-2 theme-focus-ring-primary"
                    >
                        <option value="">Sin club</option>
                        @foreach($clubs as $club)
                            <option value="{{ $club->id }}">{{ $club->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Color + Peso --}}
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-black theme-text-heading uppercase tracking-widest mb-1">Color</label>
                        <input
                            type="text"
                            name="color"
                            placeholder="Ej. Cafe con blanco"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold theme-text-heading focus:outline-none focus:ring-2 theme-focus-ring-primary"
                        >
                    </div>
                    <div>
                        <label class="block text-[10px] font-black theme-text-heading uppercase tracking-widest mb-1">Peso (kg)</label>
                        <input
                            type="number"
                            name="weight"
                            step="0.01"
                            min="0"
                            placeholder="Ej. 4.50"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold theme-text-heading focus:outline-none focus:ring-2 theme-focus-ring-primary"
                        >
                    </div>
                </div>

                {{-- Microchip --}}
                <div>
                    <label class="block text-[10px] font-black theme-text-heading uppercase tracking-widest mb-1">Microchip</label>
                    <input
                        type="text"
                        name="microchip"
                        inputmode="numeric"
                        pattern="[0-9]{15}"
                        maxlength="15"
                        placeholder="15 digitos numericos"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold theme-text-heading focus:outline-none focus:ring-2 theme-focus-ring-primary"
                    >
                    <p class="mt-1 text-[10px] font-semibold text-slate-400">Solo se aceptan 15 numeros.</p>
                </div>

                {{-- Notas clinicas + alergias --}}
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="block text-[10px] font-black theme-text-heading uppercase tracking-widest mb-1">Notas clinicas</label>
                        <textarea
                            name="notes"
                            rows="3"
                            placeholder="Ej. Comportamiento nervioso, indicaciones generales..."
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold theme-text-heading focus:outline-none focus:ring-2 theme-focus-ring-primary resize-none"
                        ></textarea>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black theme-text-heading uppercase tracking-widest mb-1">Alergias</label>
                        <textarea
                            name="allergies"
                            rows="3"
                            placeholder="Ej. Penicilina, pollo, anestesia..."
                            class="w-full rounded-xl border border-amber-100 bg-amber-50/60 px-3 py-2 text-sm font-semibold theme-text-heading focus:outline-none focus:ring-2 focus:ring-amber-100 resize-none"
                        ></textarea>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="flex justify-end gap-3 pt-2">
                    <button
                        type="button"
                        @click="animalModalOpen = false"
                        class="px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-700 transition-colors"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2 theme-button-primary text-xs font-black rounded-xl transition-colors"
                    >
                        Guardar Caballo
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- CONTENIDO DEL TAB --}}
    <div>
        {{-- Tabla de mascotas --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="theme-surface-dark text-[10px] text-white uppercase tracking-widest">
                        <th class="px-6 py-3 font-black">
                            <div class="relative w-full max-w-xs">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 text-[10px]">🔍</span>
                                <input
                                    type="search"
                                    x-model.debounce.150ms="animalSearch"
                                    placeholder="Buscar caballo..."
                                    aria-label="Buscar caballo"
                                    class="w-full rounded-lg border border-white/10 bg-white py-2 pl-8 pr-8 text-[10px] font-bold text-slate-900 placeholder-slate-400 shadow-sm outline-none transition-all focus:border-white focus:ring-2 focus:ring-white/20"
                                >
                                <button
                                    type="button"
                                    x-show="animalSearch.length > 0"
                                    x-cloak
                                    @click="animalSearch = ''"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs font-black text-slate-400 hover:text-rose-500"
                                >
                                    x
                                </button>
                            </div>
                        </th>
                        <th class="px-6 py-4 font-black text-center">Historial</th>
                        <th class="px-6 py-4 font-black text-center">Vacunacion</th>
                        <th class="px-6 py-4 font-black">Sexo</th>
                        <th class="px-6 py-4 font-black">Edad</th>
                        <th class="px-6 py-4 font-black">Club</th>
                        <th class="px-6 py-4 font-black text-center">Alergias</th>
                        <th class="px-6 py-4 font-black">Estatus</th>
                        <th class="px-6 py-4 font-black text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" x-data="{ openShare: null }">
                    @forelse($customer->animals as $animal)
                        @php
                            $animalSearchText = str($animal->name . ' ' . $animal->sex . ' ' . ($animal->club?->name ?? '') . ' ' . ($animal->allergies ?? ''))->lower()->ascii();
                            $portalUserId = $activePortalAccess?->user_id;
                            $animalAssignment = $customer->finalUserPatientAssignments
                                ->where('animal_id', $animal->id)
                                ->where('user_id', $portalUserId)
                                ->first();
                            $animalVisibility = $customer->animalPortalVisibilitySettings
                                ->where('animal_id', $animal->id)
                                ->where('user_id', $portalUserId)
                                ->first();
                            $isShared = $animalAssignment && !$animalAssignment->revoked_at;
                            $portalSectionOptions = [
                                'show_profile' => 'Datos',
                                'show_history' => 'Historial',
                                'show_notes' => 'Notas',
                                'show_services' => 'Servicios',
                                'show_products' => 'Productos',
                                'show_files' => 'Archivos',
                                'show_videos' => 'Videos',
                                'show_radiology' => 'RX',
                                'show_statement' => 'Estado',
                                'show_vaccines' => 'Vacunas',
                                'show_appointments' => 'Citas',
                            ];
                        @endphp
                        <tr
                            x-show="animalSearch.trim() === '' || $el.dataset.search.includes(animalSearch.toLowerCase())"
                            data-search="{{ $animalSearchText }}"
                            class="bg-white hover:bg-slate-50/70 transition-colors"
                        >
                       <td class="px-4 py-4 border-l-4 theme-border-primary">
                            <a href="{{ route('client.animals.edit', ['animal' => $animal, 'tab' => 'historial']) }}" class="group block min-w-0 transition-all">
                                <div class="flex items-center gap-3">
                                    
                                    {{-- Inicial del Animal --}}
                                    <div class="w-11 h-11 rounded-2xl theme-bg-primary-soft theme-text-primary flex items-center justify-center font-black text-sm shadow-sm ring-1 ring-white transition-all group-hover:scale-105 group-hover:opacity-90">
                                        {{ substr($animal->name, 0, 1) }}
                                    </div>
                                    
                                    {{-- Nombre y Badge --}}
                                    <div class="min-w-0">
                                        <span class="block text-sm font-black theme-text-heading leading-tight transition-colors group-hover:text-[var(--theme-primary)] group-hover:underline decoration-2">
                                            {{ $animal->name }}
                                        </span>
                                        <span class="mt-1 inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-black uppercase tracking-widest text-slate-500 transition-colors group-hover:bg-slate-200">
                                            Caballo
                                        </span>
                                    </div>
                                    
                                </div>
                            </a>
                        </td>
                            <td class="px-4 py-4 text-center">
                                <a href="{{ route('client.animals.edit', ['animal' => $animal, 'tab' => 'historial']) }}"
                                   title="Ver historial de servicios"
                                   aria-label="Ver historial de servicios de {{ $animal->name }}"
                                   class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-base text-slate-500 shadow-sm transition-all hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700">
                                    &#128203;
                                </a>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <a href="{{ route('client.animals.edit', ['animal' => $animal, 'tab' => 'vacunacion']) }}"
                                   title="Ver cartas de vacunacion"
                                   aria-label="Ver cartas de vacunacion de {{ $animal->name }}"
                                   class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-base text-slate-500 shadow-sm transition-all hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700">
                                    &#128137;
                                </a>
                            </td>
                            <td class="px-4 py-4">
                                <span class="text-xs font-medium text-slate-600">
                                    {{ $animal->sex === 'male' ? 'Macho' : ($animal->sex === 'female' ? 'Hembra' : 'N/A') }}
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <span class="text-xs font-medium text-slate-600">
                                    {{ $animal->birthdate ? \Carbon\Carbon::parse($animal->birthdate)->age . ' anos' : 'N/A' }}
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                @if($animal->club)
                                    <a href="{{ route('client.clubes.edit', ['clube' => $animal->club, 'tab' => 'miembros']) }}"
                                       title="Ver miembros del club"
                                       class="inline-flex text-[9px] font-black uppercase tracking-widest theme-text-primary bg-teal-50 px-2.5 py-1 rounded-full transition-all hover:bg-teal-100 hover:shadow-sm">
                                        {{ $animal->club->name }}
                                    </a>
                                @else
                                    <span class="text-[10px] text-slate-400 font-bold uppercase">Sin club</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-center">
                                @if(filled($animal->allergies))
                                    <span
                                        title="{{ $animal->allergies }}"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-amber-200 bg-amber-50 text-base text-amber-600 shadow-sm"
                                        aria-label="Alergias: {{ $animal->allergies }}"
                                    >
                                        &#9888;
                                    </span>
                                @else
                                    <span title="Sin alergias registradas" class="text-[10px] font-black uppercase tracking-widest text-slate-300">N/A</span>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <form action="{{ route('client.animals.toggle', $animal->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="flex items-center gap-2 group focus:outline-none">
                                        <div class="w-8 h-5 flex items-center p-1 rounded-full transition-colors duration-300 {{ $animal->status === 'active' ? 'bg-emerald-500' : 'bg-slate-300' }}">
                                            <div class="w-3 h-3 bg-white rounded-full shadow-sm transition-transform duration-300 transform {{ $animal->status === 'active' ? 'translate-x-3' : 'translate-x-0' }}"></div>
                                        </div>
                                        <span class="text-[9px] font-black uppercase tracking-widest {{ $animal->status === 'active' ? 'text-emerald-600' : 'text-slate-400' }}">
                                            {{ $animal->status === 'active' ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button"
                                            @click="openShare = openShare === {{ $animal->id }} ? null : {{ $animal->id }}"
                                            :class="openShare === {{ $animal->id }} ? 'theme-bg-primary-soft theme-text-primary-strong theme-border-primary-soft' : 'bg-white text-slate-500 border-slate-200'"
                                            class="inline-flex items-center justify-center gap-2 rounded-lg border px-3 py-1.5 text-[9px] font-black uppercase tracking-widest transition-all hover:bg-slate-50">
                                        App/Web
                                        <span class="text-[10px]" x-text="openShare === {{ $animal->id }} ? '-' : '+'"></span>
                                    </button>
                                    <a href="{{ route('client.animals.edit', ['animal' => $animal, 'tab' => 'historial']) }}" class="inline-flex items-center justify-center theme-button-dark px-3 py-1.5 rounded-lg text-[9px] font-black uppercase tracking-widest transition-all">
                                        Detalles
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <tr x-show="openShare === {{ $animal->id }}" x-cloak class="bg-slate-50/80">
                            <td colspan="9" class="px-4 py-4">
                                <form action="{{ route('client.customers.portal-animals.update', $customer) }}" method="POST" class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="animal_id" value="{{ $animal->id }}">

                                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                                        <div>
                                            <label class="inline-flex items-center gap-3 cursor-pointer">
                                                <input type="checkbox" name="is_shared" value="1" @checked($isShared) class="rounded border-slate-300 theme-text-primary theme-focus-ring-primary">
                                                <span class="text-[10px] font-black uppercase tracking-widest {{ $isShared ? 'text-indigo-600' : 'text-slate-400' }}">
                                                    Compartir en app/web
                                                </span>
                                            </label>
                                            <p class="mt-1 text-[10px] font-semibold text-slate-400">Define que secciones vera este cliente para {{ $animal->name }}.</p>
                                        </div>

                                        <button type="submit" class="self-start lg:self-auto inline-flex items-center justify-center px-4 py-2 rounded-xl bg-white border border-slate-200 theme-text-heading text-[10px] font-black uppercase tracking-widest hover:bg-slate-100">
                                            Guardar visibilidad
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-6 gap-2">
                                        @foreach($portalSectionOptions as $field => $label)
                                            <label class="flex items-center justify-between gap-2 rounded-xl bg-white border border-slate-100 px-3 py-2">
                                                <span class="text-[10px] font-bold text-slate-500">{{ $label }}</span>
                                                <input type="checkbox" name="{{ $field }}" value="1" @checked(optional($animalVisibility)->{$field}) class="rounded border-slate-300 theme-text-primary theme-focus-ring-primary">
                                            </label>
                                        @endforeach
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-10 text-center text-xs font-semibold text-slate-400">
                                No hay mascotas registradas para este cliente.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>
        {{-- TAB: PAGOS --}}
        <div x-show="tab === 'pagos'" class="p-6">
            <table class="w-full text-left">
                <thead>
                    <tr class="theme-surface-dark text-[10px] text-white uppercase tracking-widest">
                        <th class="px-6 py-4 font-black">Fecha</th>
                        <th class="px-6 py-4 font-black">Referencia</th>
                        <th class="px-6 py-4 font-black">Metodo</th>
                        <th class="px-6 py-4 font-black text-right">Aplicado</th>
                        <th class="px-6 py-4 font-black text-right">Saldo a favor</th>
                        <th class="px-6 py-4 font-black text-right">Monto</th>
                        <th class="px-6 py-4 font-black text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($customer->payments ?? [] as $payment)
                        <tr>
                            <td class="py-4 text-xs font-bold text-slate-700">{{ $payment->created_at->format('d/m/Y') }}</td>
                            <td class="py-4 text-xs font-medium text-slate-600">{{ $payment->reference ?? 'Pago aplicado' }}</td>
                            <td class="py-4 text-xs font-bold text-slate-500">
                                <span class="px-2 py-1 bg-slate-100 rounded-lg">{{ $payment->paymentMethod->name ?? 'N/A' }}</span>
                            </td>
                            <td class="py-4 text-xs font-black text-slate-600 text-right">${{ number_format($payment->amount_applied, 2) }}</td>
                            <td class="py-4 text-xs font-black text-amber-600 text-right">${{ number_format($payment->unapplied_amount, 2) }}</td>
                            <td class="py-4 text-xs font-black text-emerald-600 text-right">+${{ number_format($payment->amount, 2) }}</td>
                            <td class="py-4 text-right">
                                @if($usesMonthlyCutoffBilling)
                                    <span class="inline-flex rounded-xl bg-slate-100 px-3 py-2 text-[9px] font-black uppercase tracking-widest text-slate-400">Solo modo Notas</span>
                                @elseif($payment->provider === 'stripe')
                                    <span class="inline-flex rounded-xl bg-slate-100 px-3 py-2 text-[9px] font-black uppercase tracking-widest text-slate-400">Stripe bloqueado</span>
                                @else
                                    <button
                                        type="button"
                                        @click="openPaymentEdit({
                                            id: {{ $payment->id }},
                                            amount: @js($payment->amount),
                                            paidAt: @js($payment->created_at->format('Y-m-d')),
                                            paymentMethodId: {{ $payment->payment_method_id }},
                                            reference: @js($payment->reference),
                                            history: @js($payment->editHistories->map(fn ($entry) => ['user' => $entry->user_name, 'date' => $entry->created_at->format('d/m/Y H:i'), 'before' => $entry->before, 'after' => $entry->after])),
                                        })"
                                        class="inline-flex items-center justify-center rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[10px] font-black uppercase tracking-widest text-amber-700 transition hover:bg-amber-100"
                                    >
                                        Editar
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-4 text-xs text-slate-400 text-center">Sin pagos registrados para este cliente.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- TAB: DATOS --}}
        <div x-show="tab === 'datos'" class="p-6" x-cloak>
            <form action="{{ route('client.customers.update', $customer) }}" method="POST" class="space-y-6">
                @csrf
                @method('PATCH')
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Nombre --}}
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Nombre(s) *</label>
                        <input type="text" name="name" value="{{ old('name', $customer->name) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold theme-text-heading focus:outline-none theme-input">
                    </div>

                    {{-- Apellidos --}}
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Apellidos</label>
                        <input type="text" name="last_name" value="{{ old('last_name', $customer->last_name) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold theme-text-heading focus:outline-none theme-input">
                    </div>

                    {{-- Correo --}}
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Correo Electronico</label>
                        <input type="email" name="email" value="{{ old('email', $customer->email) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold theme-text-heading focus:outline-none theme-input">
                    </div>

                    {{-- Telefono --}}
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Telefono Principal</label>
                        <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold theme-text-heading focus:outline-none theme-input">
                    </div>

                    {{-- Telefono Secundario --}}
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Telefono Secundario</label>
                        <input type="text" name="secondary_phone" value="{{ old('secondary_phone', $customer->secondary_phone) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold theme-text-heading focus:outline-none theme-input">
                    </div>

                    {{-- Direccion --}}
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Direccion</label>
                        <input type="text" name="address" value="{{ old('address', $customer->address) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold theme-text-heading focus:outline-none theme-input">
                    </div>

                    {{-- Notas --}}
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Notas / Observaciones</label>
                        <textarea name="notes" rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold theme-text-heading focus:outline-none theme-input resize-none">{{ old('notes', $customer->notes) }}</textarea>
                    </div>
                </div>

                {{-- Status Toggle --}}
                <div class="flex items-center justify-between gap-4 rounded-2xl border border-slate-100 bg-slate-50 px-6 py-4">
                    <div>
                        <p class="text-xs font-black theme-text-heading uppercase tracking-widest">Estatus del Cliente</p>
                        <p class="text-[11px] font-semibold text-slate-400 mt-0.5">Define si el cliente esta activo para realizar nuevas notas de venta.</p>
                    </div>
                    <div x-data="{ active: @js($customer->status === 'active') }" class="flex items-center">
                        <input type="hidden" name="status" :value="active ? 'active' : 'inactive'">
                        <button type="button" 
                                @click="active = !active" 
                                :class="active ? 'bg-emerald-500' : 'bg-slate-300'"
                                class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 theme-focus-ring-primary focus:ring-offset-2">
                            <span :class="active ? 'translate-x-5' : 'translate-x-0'"
                                  class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                        </button>
                        <span class="ml-3 text-xs font-bold text-slate-600" x-text="active ? 'Activo' : 'Inactivo'"></span>
                    </div>
                </div>

                <div class="flex flex-col gap-4 rounded-2xl border border-slate-100 bg-slate-50 px-6 py-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-2xl {{ $activePortalAccess ? 'bg-indigo-50 text-indigo-600' : 'bg-slate-100 text-slate-400' }} text-xs font-black">APP</span>
                            <div>
                                <p class="text-xs font-black theme-text-heading uppercase tracking-widest">Acceso App/Web del Cliente</p>
                                <p class="text-[11px] font-semibold text-slate-400 mt-0.5">
                                    {{ $activePortalAccess ? 'Activo para login del cliente final.' : 'Suspendido o no activado.' }}
                                    {{ $portalUser ? ' Usuario: '.$portalUser->email.'.' : ' Sin usuario vinculado.' }}
                                </p>
                            </div>
                        </div>
                        <p class="text-[11px] font-semibold text-slate-400 mt-3">
                            {{ $assignedPatientsCount }} paciente(s) preparado(s) para configuracion granular.
                        </p>
                    </div>

                    <button type="submit" form="customer-portal-access-form" class="inline-flex items-center justify-center px-5 py-3 rounded-xl text-[10px] font-black uppercase tracking-[0.2em] transition-all {{ $activePortalAccess ? 'bg-rose-50 text-rose-600 hover:bg-rose-100' : 'bg-indigo-600 text-white hover:bg-indigo-700' }}">
                        {{ $activePortalAccess ? 'Suspender acceso' : 'Activar acceso' }}
                    </button>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="theme-button-primary px-8 py-3 rounded-xl text-xs font-black uppercase tracking-widest transition-all shadow-sm">
                        Actualizar Datos
                    </button>
                </div>
            </form>

            <form id="customer-portal-access-form" action="{{ route('client.customers.portal-access.toggle', $customer) }}" method="POST" class="hidden">
                @csrf
                @method('PATCH')
            </form>
        </div>

        {{-- TAB: CONFIGURACION CONTABLE --}}
        @unless($usesMonthlyCutoffBilling)
        <div x-show="tab === 'configuracion'" class="p-6" x-cloak>
            @php
                $accountSetting = $customer->accountSetting;
            @endphp

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-1 bg-slate-50 border border-slate-100 rounded-2xl p-5">
                    <h3 class="text-sm font-black theme-text-heading uppercase tracking-widest">Cuenta Contable</h3>
                    <p class="text-[11px] font-semibold text-slate-400 mt-2">
                        Define como se cortaran y conservaran los estados mensuales de este cliente.
                    </p>

                    <div class="mt-5 space-y-3 text-xs">
                        <div class="flex justify-between gap-4">
                            <span class="font-bold text-slate-400">Corte</span>
                            <span class="font-black theme-text-heading">Dia {{ $accountSetting->cutoff_day ?? 1 }}</span>
                        </div>
                        <div class="flex justify-between gap-4">
                            <span class="font-bold text-slate-400">Credito</span>
                            <span class="font-black theme-text-heading">{{ $accountSetting->credit_days ?? 0 }} dias</span>
                        </div>
                        <div class="flex justify-between gap-4">
                            <span class="font-bold text-slate-400">Estados</span>
                            <span class="font-black {{ optional($accountSetting)->is_statement_enabled ? 'text-emerald-600' : 'text-slate-400' }}">
                                {{ optional($accountSetting)->is_statement_enabled ? 'Activos' : 'Inactivos' }}
                            </span>
                        </div>
                    </div>
                </div>

                <form action="{{ route('client.customers.account-settings.update', $customer) }}" method="POST" class="lg:col-span-2 bg-white border border-slate-100 rounded-2xl p-5 space-y-5">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Dia de Corte</label>
                            <input type="number" name="cutoff_day" min="1" max="31" value="{{ old('cutoff_day', $accountSetting->cutoff_day ?? 1) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-black theme-text-heading focus:outline-none theme-input">
                        </div>

                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Metodo Preferido</label>
                            <select name="preferred_payment_method_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold theme-text-heading focus:outline-none theme-input">
                                <option value="">Sin preferencia</option>
                                @foreach($paymentMethods as $method)
                                    <option value="{{ $method->id }}" @selected(old('preferred_payment_method_id', $accountSetting->preferred_payment_method_id ?? null) == $method->id)>
                                        {{ $method->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Dias de Credito</label>
                            <input type="number" name="credit_days" min="0" max="365" value="{{ old('credit_days', $accountSetting->credit_days ?? 0) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-black theme-text-heading focus:outline-none theme-input">
                        </div>
                    </div>

                    <label class="flex items-center justify-between gap-4 rounded-2xl border border-slate-100 bg-slate-50 px-4 py-3 cursor-pointer">
                        <div>
                            <p class="text-xs font-black theme-text-heading uppercase tracking-widest">Generacion mensual</p>
                            <p class="text-[11px] font-semibold text-slate-400 mt-0.5">Preparado para generar y guardar estados de cuenta por corte.</p>
                        </div>
                        <input type="checkbox" name="is_statement_enabled" value="1" @checked(old('is_statement_enabled', optional($accountSetting)->is_statement_enabled)) class="rounded border-slate-300 theme-text-primary theme-focus-ring-primary">
                    </label>

                    <div class="flex justify-end">
                        <button type="submit" class="theme-button-dark px-5 py-3 rounded-xl text-[10px] font-black uppercase tracking-[0.2em] shadow-sm">
                            Guardar Configuracion
                        </button>
                    </div>
                </form>
            </div>

        </div>
        @endunless
    </div>

    @if(!$usesMonthlyCutoffBilling)
        <div x-show="paymentEditOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 px-4 py-6" @keydown.escape.window="closePaymentEdit()">
            <div class="w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-[28px] bg-white shadow-2xl">
                <form :action="paymentEdit.action" method="POST" @submit="beginPaymentSave($event, 'Guardando cambios del pago...')">
                    @csrf
                    @method('PATCH')
                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Corrección de pago</p>
                            <h3 class="mt-1 text-xl font-black theme-text-heading">Editar pago manual</h3>
                            <p class="mt-1 text-xs font-semibold text-slate-400">La cuenta del cliente se recalculará con el nuevo monto.</p>
                        </div>
                        <button type="button" @click="closePaymentEdit()" class="text-2xl font-light text-slate-400 hover:text-slate-700" aria-label="Cerrar">&times;</button>
                    </div>

                    <div class="space-y-4 px-6 py-6">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <label class="block">
                                <span class="mb-1.5 block text-[10px] font-black uppercase tracking-widest text-slate-400">Monto</span>
                                <input type="number" name="amount" min="0.01" step="0.01" x-model="paymentEdit.amount" required class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-black theme-text-heading focus:outline-none theme-input">
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-[10px] font-black uppercase tracking-widest text-slate-400">Fecha del pago</span>
                                <input type="date" name="paid_at" x-model="paymentEdit.paidAt" required class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-black theme-text-heading focus:outline-none theme-input">
                            </label>
                        </div>

                        <label class="block">
                            <span class="mb-1.5 block text-[10px] font-black uppercase tracking-widest text-slate-400">Método de pago</span>
                            <select name="payment_method_id" x-model="paymentEdit.paymentMethodId" required class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold theme-text-heading focus:outline-none theme-input">
                                @foreach($paymentMethods as $method)
                                    <option value="{{ $method->id }}">{{ $method->name }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="block">
                            <span class="mb-1.5 block text-[10px] font-black uppercase tracking-widest text-slate-400">Referencia</span>
                            <input type="text" name="reference" x-model="paymentEdit.reference" maxlength="255" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-bold theme-text-heading focus:outline-none theme-input">
                        </label>
                        <div x-show="paymentEdit.history.length" class="rounded-xl bg-slate-50 p-4">
                            <h4 class="text-xs font-black text-slate-700">Historial de modificaciones</h4>
                            <div class="mt-3 max-h-48 space-y-3 overflow-y-auto">
                                <template x-for="(entry, index) in paymentEdit.history" :key="index">
                                    <div class="border-b border-slate-200 pb-2 text-xs text-slate-600">
                                        <p class="font-bold" x-text="'Modificado por: ' + (entry.user || 'Usuario no disponible')"></p>
                                        <p x-text="'Fecha de modificación: ' + entry.date"></p>
                                        <p x-text="'Monto: $' + entry.before.amount + ' → $' + entry.after.amount"></p>
                                        <p x-text="'Fecha: ' + entry.before.paid_at + ' → ' + entry.after.paid_at"></p>
                                        <p x-text="'Método: ' + (entry.before.payment_method || '—') + ' → ' + (entry.after.payment_method || '—')"></p>
                                        <p x-text="'Referencia: ' + (entry.before.reference || '—') + ' → ' + (entry.after.reference || '—')"></p>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 border-t border-slate-100 px-6 py-5">
                        <button type="button" @click="closePaymentEdit()" class="rounded-xl bg-slate-100 px-5 py-3 text-xs font-black text-slate-600 transition hover:bg-slate-200">Cancelar</button>
                        <button type="submit" :disabled="paymentSaving" class="theme-button-primary rounded-xl px-5 py-3 text-xs font-black shadow-sm disabled:opacity-60">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div x-show="paymentSaving" x-cloak class="fixed inset-0 z-[90] grid place-items-center theme-overlay backdrop-blur-md" role="status" aria-live="polite">
        <div class="rounded-3xl bg-white px-10 py-8 text-center shadow-2xl">
            <div class="mx-auto h-10 w-10 animate-spin rounded-full border-4 border-slate-200 border-t-teal-500"></div>
            <p class="mt-4 text-sm font-black theme-text-heading" x-text="paymentSavingText"></p>
            <p class="mt-1 text-xs text-slate-500">Espera un momento.</p>
        </div>
    </div>

    @include('client.customers.partials.statement-modal')
</div>

@endsection

@push('scripts')
    @include('client.customers.partials.statement-modal-script')
@endpush

