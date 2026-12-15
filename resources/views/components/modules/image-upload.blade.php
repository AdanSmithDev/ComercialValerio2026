@props(['currentImage' => null])

<div x-data="{
    preview: null,
    filename: '',
    setPreview(file) {
        if (this.preview) URL.revokeObjectURL(this.preview);
        this.preview = file ? URL.createObjectURL(file) : null;
        this.filename = file?.name ?? '';
    }
}">
    <div class="d-flex flex-wrap align-items-center gap-3">
        <div class="mw-100">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="position-relative d-inline-flex">
                    <input class="product-image-input position-absolute top-0 start-0 w-100 h-100 opacity-0" id="image" name="image" type="file"
                        accept="image/jpeg,image/png,image/webp" aria-describedby="image-formats{{ $errors->has('image') ? ' image-error' : '' }}"
                        @error('image') aria-invalid="true" @enderror
                        x-init="setPreview($el.files[0])" x-on:change="setPreview($el.files[0])">
                    <label class="btn btn-outline-primary d-inline-flex align-items-center gap-2" for="image">
                        <i class="bi bi-image" aria-hidden="true"></i> {{ $currentImage ? 'Cambiar imagen' : 'Agregar imagen' }}
                    </label>
                </div>
                <span class="small text-body-secondary text-break" x-text="filename" aria-live="polite"></span>
            </div>
            @error('image')
                <div class="invalid-feedback d-block" id="image-error">{{ $message }}</div>
            @enderror
            <div class="form-text" id="image-formats">JPG, PNG o WebP. Hasta 5 MB.</div>
        </div>
        @if ($currentImage)
            <img class="rounded border object-fit-contain" src="{{ $currentImage }}" alt="Imagen actual" width="80" height="80" x-show="!preview">
        @endif
        <template x-if="preview">
            <img class="rounded border object-fit-contain" x-bind:src="preview" alt="Vista previa de la imagen" width="80" height="80">
        </template>
    </div>
</div>
