    <dialog x-ref="dialog" aria-labelledby="{{ $cropTitleId }}" @close="releaseSource()" @keydown.escape.stop
            class="m-auto max-h-[90dvh] w-11/12 max-w-xl overflow-y-auto rounded-2xl bg-white theme-text-heading backdrop:bg-black/70">
        <div class="theme-bg-primary px-4 py-3 text-[#0f172a]">
            <h2 id="{{ $cropTitleId }}" class="font-black">{{ $cropTitle }}</h2>
        </div>
        <div class="space-y-3 p-4">
            <p class="text-sm text-slate-600">Arrastra sobre la imagen para seleccionar el área que quieres guardar.</p>
            <div class="mx-auto w-fit max-w-full">
                <div class="relative touch-none select-none overflow-hidden rounded-xl"
                     @pointerdown="start($event)" @pointermove="move($event)" @pointerup="finish($event)" @pointercancel="origin = null">
                    <img x-ref="image" :src="source || null" alt="Foto para recortar" draggable="false"
                         x-on:error="if (source) error = 'No se pudo abrir la imagen. Elige otra foto.'"
                         class="block max-h-[50dvh] max-w-full">
                    <div x-cloak x-show="selection" :style="outline" aria-hidden="true"
                         class="pointer-events-none absolute border-2 border-white shadow-[0_0_0_9999px_rgba(0,0,0,0.55)]"></div>
                </div>
            </div>
            <p x-show="error" x-text="error" role="alert" class="text-sm font-semibold text-rose-600"></p>
            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" @click="$refs.dialog.close()" class="rounded-xl bg-slate-100 px-3 py-2 text-sm font-bold text-slate-600">Cancelar</button>
                <button type="button" x-show="selection" :disabled="processing" @click="selection = null" class="rounded-xl bg-slate-100 px-3 py-2 text-sm font-bold text-slate-600">Restablecer</button>
                <button type="button" :disabled="processing || error.startsWith('No se pudo abrir')" @click="apply()" class="theme-button-primary rounded-xl px-3 py-2 text-sm font-bold disabled:opacity-50"
                        x-text="processing ? 'Preparando…' : (selection ? 'Usar recorte' : 'Usar foto completa')">Usar foto completa</button>
            </div>
        </div>
    </dialog>
