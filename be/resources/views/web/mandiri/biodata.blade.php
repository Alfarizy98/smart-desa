@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@section('title', 'Biodata — Layanan Mandiri')

@section('isi')
  <h1 class="ws-judul-panel">Biodata</h1>
  <div class="ws-dua">
    <div>
      @include('web.mandiri._kartu-warga')
      <p class="small text-muted mt-2 mb-0">Data diambil dari data desa dan bukan pengganti KTP.</p>
    </div>
    <div>
      <section class="ws-blok mt-0" aria-labelledby="bdKoreksi">
        <h2 id="bdKoreksi">Ada data yang salah?</h2>
        <p>Laporkan ke petugas. Data desa diubah setelah diperiksa.</p>
        <a class="ws-btn ws-btn--outline" href="{{ route('web.mandiri.koreksi') }}">Ajukan Koreksi</a>
      </section>
      @if ($keluarga->isNotEmpty())
        <section class="ws-blok" aria-labelledby="bdKk">
          <h2 id="bdKk">Anggota keluarga</h2>
          <p class="small text-muted">Anda bisa mengajukan surat untuk anggota satu Kartu Keluarga.</p>
          <div class="ws-daftar">
            @foreach ($keluarga as $k)
              <div class="ws-pesan">
                <span class="ws-ikon-kotak" aria-hidden="true"><i class="bi bi-person"></i></span>
                <span class="ws-pesan__isi"><strong>{{ $k->nama }}</strong><span>{{ $k->shdk ?: 'Anggota KK' }} · NIK {{ \App\Models\Penduduk::samarkanNik($k->nik) ?? '-' }}</span></span>
              </div>
            @endforeach
          </div>
        </section>
      @endif
    </div>
  </div>
@endsection
