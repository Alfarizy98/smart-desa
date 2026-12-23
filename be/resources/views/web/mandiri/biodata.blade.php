@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@section('title', 'Biodata — Layanan Mandiri')

@section('isi')
  <h1 class="ws-judul-panel">Biodata</h1>

  <div class="ws-biodata">
    {{-- Kiri: kartu bergaya E-KTP --}}
    <section class="ws-biodata__kartu" aria-label="Kartu data warga">
      @include('web.mandiri._kartu-warga')
      <p class="ws-biodata-kartu__ket"><i class="bi bi-info-circle" aria-hidden="true"></i> Tampilan data dari desa, bukan pengganti e-KTP.</p>
    </section>

    {{-- Kanan: Kartu Keluarga & koreksi data --}}
    <div class="ws-biodata__sisi">
      @if ($kk || $keluarga->isNotEmpty())
        <section class="ws-biodata-panel" aria-labelledby="bdKk">
          <div class="ws-biodata-panel__kepala">
            <span class="ws-ikon-kotak" aria-hidden="true"><i class="bi bi-people"></i></span>
            <div>
              <h2 id="bdKk">Kartu Keluarga</h2>
              @if ($kk)<span class="ws-biodata-panel__sub">No. KK {{ $kk['no_kk'] }}</span>@endif
            </div>
          </div>
          @if ($keluarga->isNotEmpty())
            <ul class="ws-biodata-anggota">
              @foreach ($keluarga as $k)
                <li>
                  <span class="ws-biodata-anggota__inisial" aria-hidden="true">{{ mb_strtoupper(mb_substr($k->nama, 0, 1)) }}</span>
                  <span><strong>{{ \Illuminate\Support\Str::title(mb_strtolower($k->nama)) }}</strong><small>{{ $k->shdk ?: 'Anggota KK' }} · NIK {{ \App\Models\Penduduk::samarkanNik($k->nik) ?? '-' }}</small></span>
                </li>
              @endforeach
            </ul>
            <p class="ws-biodata-panel__ket">Anda bisa mengajukan surat untuk anggota satu Kartu Keluarga.</p>
          @endif
          @if ($kk)
            <div class="ws-biodata-panel__aksi">
              <button type="button" class="ws-btn ws-btn--primary ws-btn--kecil" data-bs-toggle="modal" data-bs-target="#wmKk"><i class="bi bi-eye" aria-hidden="true"></i> Lihat Kartu Keluarga</button>
              <a class="ws-btn ws-btn--outline ws-btn--kecil" href="{{ route('web.mandiri.kk.pdf') }}" data-unduh><i class="bi bi-download" aria-hidden="true"></i> Unduh PDF</a>
            </div>
          @endif
        </section>
      @endif

      <section class="ws-biodata-panel" aria-labelledby="bdKoreksi">
        <div class="ws-biodata-panel__kepala">
          <span class="ws-ikon-kotak" aria-hidden="true"><i class="bi bi-pencil-square"></i></span>
          <div>
            <h2 id="bdKoreksi">Ada data yang salah?</h2>
            <span class="ws-biodata-panel__sub">Laporkan ke petugas. Data desa diubah setelah diperiksa.</span>
          </div>
        </div>
        <div class="ws-biodata-panel__aksi">
          <a class="ws-btn ws-btn--outline ws-btn--kecil" href="{{ route('web.mandiri.koreksi') }}">Ajukan Koreksi</a>
        </div>
      </section>
    </div>
  </div>

  @if ($kk)
    @include('web.mandiri._kartu-keluarga')
  @endif
@endsection
