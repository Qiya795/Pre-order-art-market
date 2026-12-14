@php
    $variantRows = old('variants', $product->exists
        ? $product->variants->map(fn ($variant) => [
            'id' => $variant->id,
            'name' => $variant->name,
            'is_active' => $variant->is_active,
        ])->all()
        : []);
    $variantIndex = $variantRows === [] ? 0 : max(array_keys($variantRows)) + 1;
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="product-name">Nama produk</label>
        <input id="product-name" class="form-control" name="name" value="{{ old('name', $product->name) }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="product-category">Kategori</label>
        <input id="product-category" class="form-control" name="category" value="{{ old('category', $product->category) }}" placeholder="Contoh: Keychain" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="period-id">Periode PO</label>
        <select id="period-id" class="form-select" name="preorder_period_id" required>
            <option value="">Pilih periode</option>
            @foreach ($periods as $period)
                <option value="{{ $period->id }}" @selected(old('preorder_period_id', $product->preorder_period_id) == $period->id)>{{ $period->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="base-price">Harga (Rp)</label>
        <input id="base-price" class="form-control" type="number" name="base_price" min="0" value="{{ old('base_price', $product->base_price) }}" required>
    </div>
    <div class="col-12">
        <label class="form-label" for="product-description">Deskripsi</label>
        <textarea id="product-description" class="form-control" name="description" rows="3">{{ old('description', $product->description) }}</textarea>
    </div>
    <div class="col-md-5">
        <span class="form-label d-block">Foto produk</span>
        <label for="product-image" class="btn btn-outline-dark">Pilih Foto</label>
        <input id="product-image" class="visually-hidden" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        <span id="photo-file-name" class="small text-muted ms-2">JPG, JPEG, PNG, WebP — maks. 2 MB</span>

        @if ($product->exists)
            <div class="form-check mt-3">
                <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remove-image" @checked(old('remove_image'))>
                <label class="form-check-label" for="remove-image">Hapus foto produk</label>
            </div>
        @endif
    </div>
    <div class="col-md-7">
        <div id="photo-preview" class="product-photo-preview">
            @if ($product->image_url && ! old('remove_image'))
                <img id="photo-preview-image" src="{{ $product->image_url }}" alt="Foto {{ $product->name }}">
                <span id="photo-placeholder" class="d-none">Foto belum tersedia</span>
            @else
                <img id="photo-preview-image" class="d-none" alt="Preview foto produk">
                <span id="photo-placeholder">Foto belum tersedia</span>
            @endif
        </div>
    </div>
    <div class="col-12">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is-active" @checked(old('is_active', $product->exists ? $product->is_active : true))>
            <label class="form-check-label" for="is-active">Produk aktif dan tampil di halaman publik</label>
        </div>
    </div>
</div>

<div class="mt-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div>
            <h5 class="mb-0">Varian produk</h5>
            <small class="text-muted">Baris yang dihapus dari formulir akan dinonaktifkan; riwayat pesanan tetap tersimpan.</small>
        </div>
        <button type="button" class="btn btn-outline-dark btn-sm" id="add-variant">Tambah Varian</button>
    </div>
    <div id="variant-list">
        @foreach ($variantRows as $index => $variant)
            <div class="row g-2 variant-row mb-2">
                @if (! empty($variant['id']))
                    <input type="hidden" name="variants[{{ $index }}][id]" value="{{ $variant['id'] }}">
                @endif
                <div class="col-md-7">
                    <input class="form-control" name="variants[{{ $index }}][name]" value="{{ $variant['name'] ?? '' }}" placeholder="Nama varian" required>
                </div>
                <div class="col-md-4 d-flex align-items-center">
                    <input type="hidden" name="variants[{{ $index }}][is_active]" value="0">
                    <input class="form-check-input" type="checkbox" name="variants[{{ $index }}][is_active]" value="1" title="Varian aktif" @checked($variant['is_active'] ?? true)>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-outline-danger w-100 remove-variant">Hapus</button>
                </div>
            </div>
        @endforeach
    </div>
</div>

<script>
let variantIndex = {{ $variantIndex }};
const variantList = document.getElementById('variant-list');
const imageInput = document.getElementById('product-image');
const imagePreview = document.getElementById('photo-preview-image');
const photoPlaceholder = document.getElementById('photo-placeholder');
const photoName = document.getElementById('photo-file-name');
const removeImage = document.getElementById('remove-image');

document.getElementById('add-variant').addEventListener('click', () => {
    const row = document.createElement('div');
    row.className = 'row g-2 variant-row mb-2';
    row.innerHTML = `
        <div class="col-md-7"><input class="form-control" name="variants[${variantIndex}][name]" placeholder="Nama varian" required></div>
        <div class="col-md-4 d-flex align-items-center"><input type="hidden" name="variants[${variantIndex}][is_active]" value="0"><input class="form-check-input" type="checkbox" name="variants[${variantIndex}][is_active]" value="1" title="Varian aktif" checked></div>
        <div class="col-md-1"><button type="button" class="btn btn-outline-danger w-100 remove-variant">Hapus</button></div>
    `;
    variantList.appendChild(row);
    variantIndex++;
});

variantList.addEventListener('click', (event) => {
    if (event.target.matches('.remove-variant')) {
        event.target.closest('.variant-row').remove();
    }
});

imageInput.addEventListener('change', () => {
    const file = imageInput.files[0];
    if (!file) return;

    photoName.textContent = file.name;
    imagePreview.src = URL.createObjectURL(file);
    imagePreview.classList.remove('d-none');
    photoPlaceholder.classList.add('d-none');
    if (removeImage) removeImage.checked = false;
});

if (removeImage) {
    removeImage.addEventListener('change', () => {
        if (removeImage.checked) {
            imageInput.value = '';
            imagePreview.removeAttribute('src');
            imagePreview.classList.add('d-none');
            photoPlaceholder.classList.remove('d-none');
        }
    });
}
</script>
