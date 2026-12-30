{{-- Satu peringatan/kejadian dari BMKG. $k = kejadian ternormalisasi, $terkirim = [kunci => id siaran]. --}}
<article class="bm-item bm-tk--{{ $k['tingkat'] }}">
  <div class="bm-item__ikon" aria-hidden="true"><i class="bi {{ \App\Services\BmkgService::jenis($k['jenis'])['ikon'] }}"></i></div>
  <div class="bm-item__isi">
    <h3>{{ $k['judul'] }}</h3>
    <p class="bm-item__tanda">
      <span class="bm-lencana bm-tk--{{ $k['tingkat'] }}">{{ \App\Models\PeringatanWarga::TINGKAT[$k['tingkat']] }}</span>
      @if ($k['terdampak'])<span class="bm-lencana bm-lencana--dekat"><i class="bi bi-geo-alt-fill"></i> {{ in_array($k['jenis'], ['gempa', 'tsunami'], true) ? 'Dekat desa' : ($k['jenis'] === 'cuaca' ? 'Desa/kecamatan terdampak' : 'Perairan dipantau') }}</span>@endif
      @if ($k['mulai'])<small>{{ \Illuminate\Support\Carbon::parse($k['mulai'])->timezone(config('app.timezone'))->translatedFormat('d M Y H.i') }}@if ($k['berakhir']) – {{ \Illuminate\Support\Carbon::parse($k['berakhir'])->timezone(config('app.timezone'))->translatedFormat('d M H.i') }}@endif WIB</small>@endif
    </p>
    <p class="bm-item__teks">{{ $k['isi'] }}</p>
    @if ($k['rincian'])
      <p class="bm-item__rinci">@foreach ($k['rincian'] as $l => $v)<span>{{ $l }}: <strong>{{ $v }}</strong></span>@endforeach</p>
    @endif
  </div>
  <div class="bm-item__aksi">
    @if ($k['poligon'] || $k['titik'])
      <button type="button" class="btn btn-ghost btn-sm" data-fokus="{{ $k['kunci'] }}"><i class="bi bi-geo"></i> Lihat di peta</button>
    @endif
    @if ($k['gambar'])
      <a class="btn btn-ghost btn-sm" href="{{ $k['gambar'] }}" target="_blank" rel="noopener"><i class="bi bi-image"></i> {{ $k['jenis'] === 'cuaca' ? 'Infografik' : 'Peta guncangan' }}</a>
    @endif
    @if ($terkirim->has($k['kunci']))
      <span class="badge-soft is-active">Sudah dikirim</span>
    @else
      @can('bmkg.tambah')
        <button type="button" class="btn btn-primary btn-sm" data-kirim="{{ $k['kunci'] }}"><i class="bi bi-send"></i> Kirim ke Warga</button>
      @endcan
    @endif
  </div>
</article>
