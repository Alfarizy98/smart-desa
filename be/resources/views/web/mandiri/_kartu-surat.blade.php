{{-- Daftar jenis surat. $jenisList --}}
<div class="ws-katalog">
  @foreach ($jenisList as $j)
    <a class="ws-katalog__item" href="{{ route('web.mandiri.surat.detail', $j->id) }}">
      <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
      <span><strong>{{ $j->nama }}</strong><small>{{ $j->estimasi ? 'Estimasi '.$j->estimasi : 'Estimasi ditanyakan ke petugas' }}@if ($j->biaya) · Rp{{ number_format($j->biaya, 0, ',', '.') }}@endif</small></span>
      <i class="bi bi-chevron-right" aria-hidden="true"></i>
    </a>
  @endforeach
</div>
