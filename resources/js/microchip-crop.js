export function microchipCrop(maxMegabytes = 10, filename = 'microchip') {
    return {
        source: '',
        preview: '',
        selection: null,
        origin: null,
        processing: false,
        error: '',

        open(file) {
            if (!file) return;
            this.releaseSource();
            this.error = '';
            this.selection = null;
            this.source = URL.createObjectURL(file);
            this.$refs.dialog.showModal();
        },

        releaseSource() {
            if (this.source) URL.revokeObjectURL(this.source);
            this.source = '';
            this.origin = null;
            if (this.$refs.picker) this.$refs.picker.value = '';
        },

        clearPreview() {
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.preview = '';
        },

        showPreview(file) {
            this.clearPreview();
            if (file) this.preview = URL.createObjectURL(file);
        },

        destroy() {
            if (this.source) URL.revokeObjectURL(this.source);
            if (this.preview) URL.revokeObjectURL(this.preview);
        },

        point(event) {
            const rect = this.$refs.image.getBoundingClientRect();
            return {
                x: Math.min(1, Math.max(0, (event.clientX - rect.left) / rect.width)),
                y: Math.min(1, Math.max(0, (event.clientY - rect.top) / rect.height)),
            };
        },

        start(event) {
            if (!event.isPrimary || !this.$refs.image.naturalWidth || this.processing) return;
            this.origin = this.point(event);
            this.selection = null;
            event.currentTarget.setPointerCapture(event.pointerId);
        },

        move(event) {
            if (!event.isPrimary || !this.origin) return;
            const point = this.point(event);
            this.selection = {
                x: Math.min(point.x, this.origin.x),
                y: Math.min(point.y, this.origin.y),
                width: Math.abs(point.x - this.origin.x),
                height: Math.abs(point.y - this.origin.y),
            };
        },

        finish(event) {
            if (!event.isPrimary) return;
            this.move(event);
            this.origin = null;
            if (this.selection?.width < 0.005 || this.selection?.height < 0.005) this.selection = null;
        },

        get outline() {
            const box = this.selection;
            return box ? {
                left: box.x * 100 + '%',
                top: box.y * 100 + '%',
                width: box.width * 100 + '%',
                height: box.height * 100 + '%',
            } : {};
        },

        async apply() {
            const image = this.$refs.image;
            if (!image.naturalWidth || this.processing) return;
            const source = this.source;
            const box = this.selection ?? { x: 0, y: 0, width: 1, height: 1 };
            const left = Math.floor(box.x * image.naturalWidth);
            const top = Math.floor(box.y * image.naturalHeight);
            const width = Math.min(image.naturalWidth - left, Math.max(1, Math.ceil(box.width * image.naturalWidth)));
            const height = Math.min(image.naturalHeight - top, Math.max(1, Math.ceil(box.height * image.naturalHeight)));
            const scale = Math.min(1, 2000 / Math.max(width, height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(width * scale));
            canvas.height = Math.max(1, Math.round(height * scale));
            this.processing = true;
            this.error = '';
            try {
                const context = canvas.getContext('2d');
                context.imageSmoothingQuality = 'high';
                context.drawImage(image, left, top, width, height, 0, 0, canvas.width, canvas.height);
                const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
                if (source !== this.source) return;
                if (!blob || blob.size > maxMegabytes * 1024 * 1024) throw new Error();

                const transfer = new DataTransfer();
                transfer.items.add(new File([blob], filename + '.png', { type: 'image/png' }));
                this.$refs.upload.files = transfer.files;
                this.showPreview(transfer.files[0]);
                this.$refs.dialog.close();
            } catch {
                this.error = 'No se pudo preparar la foto. Intenta con un recorte más pequeño.';
            } finally {
                this.processing = false;
            }
        },
    };
}
