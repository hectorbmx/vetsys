<div x-show="animalModal"
     x-cloak
     @keydown.escape.window="if (!loading) animalModal = false"
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 overflow-y-auto"
     style="display: none;"
     x-data="{
        loading: false,
        @unless($fixedCustomer ?? null)
        customerQuery: '',
        selectedCustomer: null,
        customerSuggestions: [],
        searchCustomerUrl: '{{ route('client.api.buscar-clientes') }}',
        searchCustomers() {
            if (this.selectedCustomer || this.customerQuery.length < 2) {
                this.customerSuggestions = [];
                return;
            }

            fetch(`${this.searchCustomerUrl}?q=${encodeURIComponent(this.customerQuery)}`)
                .then(response => response.json())
                .then(data => { this.customerSuggestions = data; });
        },
        selectCustomer(customer) {
            this.selectedCustomer = customer;
            this.customerQuery = customer.full_name;
            this.customerSuggestions = [];
        },
        removeCustomer() {
            this.selectedCustomer = null;
            this.customerQuery = '';
            this.customerSuggestions = [];
        }
        @endunless
     }">

    <div class="flex items-center justify-center min-h-screen px-4 py-4 text-center sm:py-8">
        <div class="fixed inset-0 transition-opacity theme-overlay backdrop-blur-sm" @click="if(!loading) animalModal = false"></div>

        <div class="inline-block overflow-hidden text-left align-middle transition-all transform bg-white rounded-2xl shadow-2xl w-full max-w-lg relative"
             role="dialog" aria-modal="true" aria-labelledby="register-animal-title"
             x-show="animalModal"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 scale-95 translate-y-4"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0">

            {{-- SPINNER DE CARGA --}}
            <div x-show="loading" class="absolute inset-0 bg-white/80 backdrop-blur-md z-50 flex flex-col items-center justify-center gap-4" style="display: none;">
                <div class="w-10 h-10 border-4 border-slate-200 theme-spinner-primary rounded-full animate-spin"></div>
                <p class="text-[10px] font-black theme-text-heading uppercase tracking-[0.2em] animate-pulse">Guardando Caballo...</p>
            </div>

            {{-- Formulario --}}
            <form action="{{ route('client.animals.store') }}" method="POST" @submit="@unless($fixedCustomer ?? null) if (!selectedCustomer) { $event.preventDefault(); return; } @endunless loading = true">
                @csrf

                <div class="flex items-center justify-between bg-slate-700 px-6 py-4 text-white">
                    <h3 id="register-animal-title" class="text-sm font-black">Nuevo Caballo</h3>
                    <button type="button" @click="animalModal = false" :disabled="loading" aria-label="Cerrar" class="text-slate-200 hover:text-white transition-colors">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="px-6 py-5 space-y-4">
                    @if($fixedCustomer ?? null)
                        <input type="hidden" name="customer_id" value="{{ $fixedCustomer->id }}">
                        <input type="hidden" name="redirect_to" value="{{ route('client.customers.show', $fixedCustomer) }}">
                    @else
                        {{-- Buscador del propietario --}}
                        <div class="space-y-1 relative">
                            <label class="block text-[10px] font-black theme-text-heading uppercase tracking-widest">Propietario / Dueño *</label>
                            <div class="relative">
                                <input type="text"
                                       x-model="customerQuery"
                                       @input.debounce.300ms="searchCustomers()"
                                       placeholder="Escribe nombre, apellido o telefono..."
                                       :disabled="selectedCustomer !== null"
                                       required
                                       class="w-full bg-slate-50/80 border border-slate-200 rounded-xl px-3 py-2 pr-28 text-sm font-semibold theme-text-heading placeholder-slate-400 focus:bg-white theme-input focus:ring-4 theme-ring-primary transition-all outline-none shadow-inner">

                                <template x-if="selectedCustomer">
                                    <button type="button"
                                            @click="removeCustomer()"
                                            class="absolute right-2 top-1.5 px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 text-[10px] font-black uppercase tracking-widest hover:bg-rose-100">
                                        Cambiar
                                    </button>
                                </template>
                            </div>

                            <input type="hidden" name="customer_id" :value="selectedCustomer ? selectedCustomer.id : ''">

                            <div x-show="customerSuggestions.length > 0"
                                 x-cloak
                                 class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 shadow-xl rounded-xl overflow-hidden divide-y divide-slate-100">
                                <template x-for="customer in customerSuggestions" :key="customer.id">
                                    <button type="button"
                                            @click="selectCustomer(customer)"
                                            class="w-full p-3 hover:bg-slate-50 transition-colors flex justify-between items-center text-left">
                                        <span>
                                            <span class="text-xs font-bold theme-text-heading block" x-text="customer.full_name"></span>
                                            <span class="text-[10px] text-slate-400 font-medium" x-text="customer.phone || 'Sin telefono'"></span>
                                        </span>
                                        <span class="text-[9px] theme-bg-primary-soft theme-text-primary font-black px-2 py-1 rounded-full uppercase tracking-wider" x-text="customer.animals.length + ' mascotas'"></span>
                                    </button>
                                </template>
                            </div>

                            <p x-show="customerQuery.length > 0 && customerQuery.length < 2 && !selectedCustomer" x-cloak class="text-[11px] text-slate-400 font-semibold">
                                Escribe al menos 2 caracteres para buscar.
                            </p>
                        </div>
                    @endif

                    {{-- Nombre + Tipo --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                            @if($animalTypes->isEmpty())
                                <p class="mt-1 text-[11px] font-medium text-amber-600">
                                    Agrega una especie en <a href="{{ route('client.mi-configuracion.index') }}" class="font-bold underline">Configuración</a>.
                                </p>
                            @endif
                        </div>
                    </div>

                    {{-- Sexo + Fecha nacimiento --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                                    max="999.99"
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
                            @click="animalModal = false"
                            :disabled="loading"
                            class="px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-700 transition-colors"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="loading"
                            class="px-5 py-2 theme-button-primary text-xs font-black rounded-xl transition-colors"
                        >
                            Guardar Caballo
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

