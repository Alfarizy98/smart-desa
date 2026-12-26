{{-- Produk UMKM warga: kartu produk + pesan via WhatsApp --}}
<section class="ws-section ws-section--alt" id="sec-umkm">
  <div class="container">
    @include('web.section._kepala', ['kpTengah' => true, 'kpDesk' => 'Dukung usaha warga: pesan langsung ke pemiliknya lewat WhatsApp.'])
    <div class="row g-4">
      @foreach ($d['item'] ?? $s->o('item') as $p)
        <div class="col-sm-6 col-lg-3">@include('web._umkm', ['p' => $p])</div>
      @endforeach
    </div>
  </div>
</section>
