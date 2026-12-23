@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@section('title', 'Biodata — Layanan Mandiri')

@section('isi')
  <h1 class="ws-judul-panel">Biodata</h1>

  <section class="ws-biodata-kartu" aria-label="Kartu data warga">
    @include('web.mandiri._kartu-warga')
    <div class="ws-biodata-kartu__bawah">
      <p class="ws-biodata-kartu__ket"><i class="bi bi-info-circle" aria-hidden="true"></i> Tampilan data dari desa, bukan pengganti e-KTP.</p>
      @if ($kk)
        <button type="button" class="ws-btn ws-btn--primary ws-btn--kecil" data-bs-toggle="modal" data-bs-target="#wmKk"><i class="bi bi-people-fill" aria-hidden="true"></i> Lihat Kartu Keluarga</button>
      @endif
    </div>
  </section>
  @if ($kk)
    @include('web.mandiri._kartu-keluarga')
  @endif

  <div class="ws-dua">
    <section class="ws-blok mt-0" aria-labelledby="bdKoreksi">
      <h2 id="bdKoreksi">Ada data yang salah?</h2>
      <p>Laporkan ke petugas. Data desa diubah setelah diperiksa.</p>
      <a class="ws-btn ws-btn--outline" href="{{ route('web.mandiri.koreksi') }}">Ajukan Koreksi</a>
    </section>
    @if ($keluarga->isNotEmpty())
      <section class="ws-blok mt-0" aria-labelledby="bdKk">
        <h2 id="bdKk">Anggota keluarga</h2>
        @if ($kk)<p class="small mb-1">No. KK {{ $kk['no_kk'] }} · <button type="button" class="ws-tautan-tombol" data-bs-toggle="modal" data-bs-target="#wmKk">Lihat Kartu Keluarga</button></p>@endif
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
@endsection
