<x-input name="name" label="Nama customer" :value="$customer?->name" required placeholder="mis. Bengkel Jaya Motor" />
<x-input name="phone" label="Telepon (opsional)" :value="$customer?->phone" />
<x-discount-select name="default_discount_bp" label="Diskon default dari HET" :options="config('pos.discounts.customer')"
  :value="$customer?->default_discount_bp ?? 4000" />
<x-input name="notes" label="Catatan (opsional)" :value="$customer?->notes" />
