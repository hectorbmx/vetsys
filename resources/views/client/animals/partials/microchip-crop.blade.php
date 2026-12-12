<div x-data="microchipCrop" class="flex flex-wrap items-center gap-2">
    <input x-ref="picker" id="microchip-photo-picker" type="file" accept="image/jpeg,image/png,image/webp"
           class="peer sr-only" @change="open($event.target.files[0])">
    <label for="microchip-photo-picker" class="inline-flex cursor-pointer items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-[10px] font-black uppercase tracking-widest text-slate-600 hover:bg-slate-100 peer-focus-visible:ring-2">
        <span x-text="preview ? 'Cambiar foto' : 'Subir foto'">Subir foto</span>
    </label>
    <input x-ref="upload" type="file" name="microchip_image" hidden>
    <template x-if="preview">
        <img :src="preview" alt="Recorte listo para guardar" class="max-h-20 max-w-40 rounded-lg border border-slate-200 object-contain">
    </template>

    @include('client.animals.partials.image-crop-dialog', [
        'cropTitleId' => 'microchip-crop-title',
        'cropTitle' => 'Recortar foto del microchip',
    ])
</div>
