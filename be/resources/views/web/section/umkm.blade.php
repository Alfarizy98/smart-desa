{{-- Produk UMKM warga: kartu produk + pesan via WhatsApp --}}
@use('App\Models\WebSection', 'WS')
<section class="ws-section ws-section--alt ws-latar ws-latar--umkm" id="sec-umkm">
  <div class="container">
    @include('web.section._kepala', ['kpTengah' => true, 'kpDesk' => 'Dukung usaha warga: pesan langsung ke pemiliknya lewat WhatsApp.'])
    <div class="row g-4" data-animasi-anak>
      @foreach ($d['item'] ?? $s->o('item') as $p)
        @php
          $wa = WS::nomorWa($p['wa'] ?? null);
          $pesan = 'Halo, saya tertarik dengan '.$p['nama'].' yang tampil di web '.strtolower($desa->sebutan_desa).' '.$desa->nama_desa.'.';
        @endphp
        <div class="col-sm-6 col-lg-3">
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
        </div>
      @endforeach
    </div>
  </div>
</section>
