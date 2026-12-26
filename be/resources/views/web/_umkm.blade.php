{{-- Kartu produk UMKM: $p = produk (WebSection umkm), $desa = identitas desa. Pesan lewat WhatsApp. --}}
@php
  $wa = \App\Models\WebSection::nomorWa($p['wa'] ?? null);
  $pesan = 'Halo, saya tertarik dengan '.$p['nama'].' yang tampil di web '.strtolower($desa->sebutan_desa).' '.$desa->nama_desa.'.';
@endphp
<article class="ws-umkm">
  <div class="ws-umkm__gambar">
    @if (! empty($p['gambar']))
      <img src="{{ asset('storage/'.$p['gambar']) }}" alt="{{ $p['nama'] }}" loading="lazy" />
    @else
      <span class="ws-umkm__kosong"><i class="bi bi-basket2"></i></span>
    @endif
    @if (! empty($p['kategori']))<span class="ws-umkm__kat">{{ $p['kategori'] }}</span>@endif
  </div>
  <div class="ws-umkm__isi">
    <h3>{{ $p['nama'] }}</h3>
    @if (! empty($p['pemilik']))<small class="ws-umkm__pemilik"><i class="bi bi-person"></i> {{ $p['pemilik'] }}</small>@endif
    @if (! empty($p['deskripsi']))<p>{{ $p['deskripsi'] }}</p>@endif
    <div class="ws-umkm__kaki">
      @if (! empty($p['harga']))<strong>{{ $p['harga'] }}</strong>@endif
      @if ($wa)
        <a class="ws-umkm__wa" href="https://wa.me/{{ $wa }}?text={{ rawurlencode($pesan) }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> Pesan</a>
      @endif
    </div>
  </div>
</article>
