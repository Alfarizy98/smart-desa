{{--
  Kepala section: alis (eyebrow) + judul + deskripsi dari pengaturan section.
  $s = WebSection, $kpJudul (opsional, menimpa), $kpDesk (opsional bawaan), $kpTengah (bool), $kpAksi (html opsional di kanan)
--}}
@php
  $judulS = $kpJudul ?? $s->judul_tampil;
  $deskS = $s->deskripsi ?: ($kpDesk ?? null);
@endphp
@if (! empty($kpAksi))
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4" data-animasi="naik">
    <div>
      <span class="ws-eyebrow"><i class="bi {{ $s->info(6) }}"></i> {{ $s->alis_tampil }}</span>
      <h2 class="ws-title mb-0">{{ $judulS }}</h2>
      @if ($deskS)<p class="ws-lead mt-2 mb-0">{{ $deskS }}</p>@endif
    </div>
    {!! $kpAksi !!}
  </div>
@else
  <div class="{{ ! empty($kpTengah) ? 'text-center' : '' }} mb-4" data-animasi="naik">
    <span class="ws-eyebrow"><i class="bi {{ $s->info(6) }}"></i> {{ $s->alis_tampil }}</span>
    <h2 class="ws-title {{ $deskS ? '' : 'mb-0' }}">{{ $judulS }}</h2>
    @if ($deskS)<p class="ws-lead {{ ! empty($kpTengah) ? 'mx-auto' : '' }} mb-0" style="max-width: 46rem">{{ $deskS }}</p>@endif
  </div>
@endif
