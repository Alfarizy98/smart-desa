{{-- Daftar jenis surat. $jenisList, $akun. Akun aktif langsung ke isian (info surat ada di langkah 1). --}}
<div class="ws-katalog">
  @foreach ($jenisList as $j)
    <a class="ws-katalog__item" href="{{ ($akun ?? null)?->isAktif() ? route('web.mandiri.surat.ajukan', ['jenis' => $j->id]) : route('web.mandiri.surat.detail', $j->id) }}">
      <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
      <span><strong>{{ $j->nama }}</strong>@if ($j->estimasi || $j->biaya)<small>{{ implode(' · ', array_filter([$j->estimasi ? 'Estimasi '.$j->estimasi : null, $j->biaya ? 'Rp'.number_format($j->biaya, 0, ',', '.') : null])) }}</small>@endif</span>
      <i class="bi bi-chevron-right" aria-hidden="true"></i>
    </a>
  @endforeach
</div>
