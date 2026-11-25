<x-input name="name" label="Nama supplier" :value="$supplier?->name" required />
<x-input name="phone" label="Telepon (opsional)" :value="$supplier?->phone" />
<div class="mb-4">
  <label class="form-label" for="address">Alamat (opsional)</label>
  <textarea id="address" name="address" rows="2" class="form-control @error('address') is-invalid @enderror">{{ old('address', $supplier?->address) }}</textarea>
  @error('address')
    <div class="invalid-feedback">{{ $message }}</div>
  @enderror
</div>
<x-input name="npwp" label="NPWP (opsional)" :value="$supplier?->npwp" />
