@props(['amount'])

<span {{ $attributes->merge(['class' => 'text-nowrap']) }}>{{ \App\Support\Rupiah::format((int) $amount) }}</span>
