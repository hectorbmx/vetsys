<div x-data>
    <button type="button" @click="$refs.setup.showModal()" aria-haspopup="dialog"
            class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-bold theme-text-heading hover:bg-slate-100">
        Conectar Google Calendar
    </button>

    <dialog x-ref="setup" aria-labelledby="visit-google-setup-title"
            class="m-auto max-h-[90dvh] w-11/12 max-w-lg overflow-auto rounded-2xl bg-white p-5 theme-text-heading backdrop:bg-black/70">
        <h2 id="visit-google-setup-title" class="text-lg font-black">Google Calendar aún no está disponible</h2>
        <p class="mt-2 text-sm text-slate-600">VetSys todavía debe habilitar la conexión. Cuando esté disponible, podrás elegir tu cuenta de Google y autorizarla desde este mismo botón.</p>
        <div class="mt-5 flex justify-end">
            <button type="button" autofocus @click="$refs.setup.close()" class="theme-button-primary rounded-xl px-3 py-2 text-sm font-bold">Cerrar</button>
        </div>
    </dialog>
</div>
