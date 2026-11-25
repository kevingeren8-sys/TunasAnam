@props(['days'])

{{--
  Grouped bar chart: omzet (series 1) and laba kotor (series 2) per day, one shared Rupiah axis.
  Colors are slots 1-2 of the validated reference palette. Hover a day for exact values.
--}}
@php
  use App\Support\Rupiah;

  $width = 760;
  $height = 240;
  $left = 72;
  $right = 8;
  $top = 12;
  $bottom = 28;
  $plotW = $width - $left - $right;
  $plotH = $height - $top - $bottom;

  $max = max(1, $days->max('omzet'), $days->max('profit'));
  $min = min(0, $days->min('profit'));

  // "Nice" tick step: 1, 2 or 5 x 10^n, about four gridlines.
  $raw = ($max - $min) / 4;
  $magnitude = 10 ** floor(log10(max($raw, 1)));
  $step = collect([1, 2, 5, 10])->map(fn ($m) => $m * $magnitude)->first(fn ($s) => $s >= $raw);
  $axisMax = ceil($max / $step) * $step;
  $axisMin = floor($min / $step) * $step;
  $range = max($axisMax - $axisMin, 1);

  $y = fn ($value) => $top + ($axisMax - $value) / $range * $plotH;
  $baseline = $y(0);

  $count = $days->count();
  $slot = $plotW / $count;
  $barW = min(10, max(3, ($slot - 6) / 2));
  $gap = 2;

  // Bar with 4px rounded data end, square at the baseline.
  $bar = function (float $x, float $value) use ($y, $baseline, $barW) {
      $end = $y($value);
      $h = abs($baseline - $end);
      if ($h < 0.5) {
          return '';
      }
      $r = min(4, $barW / 2, $h);
      $x2 = $x + $barW;
      return $value >= 0
          ? "M{$x},{$baseline} V".($end + $r)." Q{$x},{$end} ".($x + $r).",{$end} H".($x2 - $r)." Q{$x2},{$end} {$x2},".($end + $r)." V{$baseline} Z"
          : "M{$x},{$baseline} V".($end - $r)." Q{$x},{$end} ".($x + $r).",{$end} H".($x2 - $r)." Q{$x2},{$end} {$x2},".($end - $r)." V{$baseline} Z";
  };
@endphp

<div class="daily-chart position-relative" data-daily-chart>
  <style>
    .daily-chart {
      --series-1: #2a78d6;
      --series-2: #eb6834;
      --grid: color-mix(in srgb, var(--bs-body-color) 12%, transparent);
    }
    .daily-chart svg { display: block; width: 100%; height: auto; overflow: visible; }
    .daily-chart .axis-label { fill: var(--bs-secondary-color); font-size: 11px; }
    .daily-chart .hit { fill: transparent; cursor: default; }
    .daily-chart .hit:hover, .daily-chart .hit:focus { fill: color-mix(in srgb, var(--bs-body-color) 6%, transparent); outline: none; }
    .daily-chart .swatch { display: inline-block; width: 10px; height: 10px; border-radius: 2px; margin-right: 6px; vertical-align: -1px; }
    .daily-chart .chart-tooltip {
      position: absolute; pointer-events: none; z-index: 5; min-width: 11rem;
      background: var(--bs-paper-bg, #fff); color: var(--bs-body-color);
      border: 1px solid var(--bs-border-color); border-radius: 6px; padding: .5rem .75rem;
      box-shadow: 0 .25rem 1rem rgba(0, 0, 0, .12); font-size: .8125rem;
    }
  </style>

  <div class="d-flex gap-4 mb-2 small text-body-secondary" aria-hidden="true">
    <span><span class="swatch" style="background: var(--series-1)"></span>Omzet</span>
    <span><span class="swatch" style="background: var(--series-2)"></span>Laba kotor</span>
  </div>

  @if ($days->sum('transactions') === 0)
    <p class="text-center text-body-secondary py-8 mb-0">Belum ada penjualan di bulan ini.</p>
  @else
    <svg viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="Grafik omzet dan laba kotor harian">
      @for ($tick = $axisMin; $tick <= $axisMax + 0.5; $tick += $step)
        <line x1="{{ $left }}" x2="{{ $width - $right }}" y1="{{ $y($tick) }}" y2="{{ $y($tick) }}"
          stroke="{{ $tick == 0 ? 'var(--bs-secondary-color)' : 'var(--grid)' }}" stroke-width="1" />
        <text class="axis-label" x="{{ $left - 8 }}" y="{{ $y($tick) + 4 }}" text-anchor="end">{{ Rupiah::short((int) $tick) }}</text>
      @endfor

      @foreach ($days as $i => $day)
        @php
          $x0 = $left + $i * $slot;
          $center = $x0 + $slot / 2;
          $omzetX = $center - $barW - $gap / 2;
          $profitX = $center + $gap / 2;
        @endphp
        <path d="{{ $bar($omzetX, $day->omzet) }}" fill="var(--series-1)" />
        <path d="{{ $bar($profitX, $day->profit) }}" fill="var(--series-2)" />
        @if ($day->date->day === 1 || $day->date->day % 5 === 0)
          <text class="axis-label" x="{{ $center }}" y="{{ $height - 8 }}" text-anchor="middle">{{ $day->date->day }}</text>
        @endif
        <rect class="hit" x="{{ $x0 }}" y="{{ $top }}" width="{{ $slot }}" height="{{ $plotH }}" tabindex="0"
          data-date="{{ $day->date->locale('id')->translatedFormat('l, d F') }}"
          data-omzet="{{ Rupiah::format($day->omzet) }}" data-profit="{{ Rupiah::format($day->profit) }}"
          data-count="{{ $day->transactions }}"
          aria-label="{{ $day->date->format('d/m') }}: omzet {{ Rupiah::format($day->omzet) }}, laba {{ Rupiah::format($day->profit) }}" />
      @endforeach
    </svg>
    <div class="chart-tooltip d-none" role="status"></div>
  @endif
</div>

@once
  @push('scripts')
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-daily-chart]').forEach(chart => {
          const tip = chart.querySelector('.chart-tooltip');
          if (!tip) return;

          const show = target => {
            const d = target.dataset;
            tip.innerHTML = `<div class="fw-medium text-heading mb-1">${d.date}</div>`
              + `<div class="d-flex justify-content-between gap-4"><span><span class="swatch" style="background: var(--series-1)"></span>Omzet</span><span>${d.omzet}</span></div>`
              + `<div class="d-flex justify-content-between gap-4"><span><span class="swatch" style="background: var(--series-2)"></span>Laba kotor</span><span>${d.profit}</span></div>`
              + `<div class="text-body-secondary mt-1">${d.count} transaksi</div>`;
            tip.classList.remove('d-none');

            const box = chart.getBoundingClientRect();
            const r = target.getBoundingClientRect();
            const left = Math.min(r.left - box.left + r.width / 2 + 8, box.width - tip.offsetWidth);
            tip.style.left = Math.max(0, left) + 'px';
            tip.style.top = '24px';
          };
          const hide = () => tip.classList.add('d-none');

          chart.querySelectorAll('.hit').forEach(hit => {
            hit.addEventListener('mouseenter', () => show(hit));
            hit.addEventListener('focus', () => show(hit));
            hit.addEventListener('mouseleave', hide);
            hit.addEventListener('blur', hide);
          });
        });
      });
    </script>
  @endpush
@endonce
