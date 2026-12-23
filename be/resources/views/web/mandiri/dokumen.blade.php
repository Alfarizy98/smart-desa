{{-- Dokumen unggahan warga (KTP, KK, dll.): milik sendiri + yang dibagikan anggota satu KK. --}}
@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@section('title', 'Dokumen — Layanan Mandiri')

@section('isi')
  <div class="ws-surat-kepala">
    <h1 class="ws-judul-panel mb-0">Dokumen</h1>
    <a class="ws-btn ws-btn--primary" href="{{ route('web.mandiri.dokumen.tambah') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah</a>
  </div>

  @if ($data->isEmpty())
    <div class="ws-dok-kosong">
      <span class="ws-dok-kosong__ikon" aria-hidden="true"><i class="bi bi-folder2-open"></i></span>
      <strong>Belum ada dokumen</strong>
      <p>Unggah KTP, KK, atau berkas lain supaya pengajuan surat lebih cepat.</p>
    </div>
  @else
    <p class="ws-akun__ket">Dokumen hanya terlihat oleh Anda{{ $akun->penduduk?->no_kk ? ' dan anggota KK bila dibagikan' : '' }}. Petugas melihatnya hanya bila Anda melampirkannya pada permohonan surat.</p>
    <div class="ws-dok-daftar">
      @foreach ($data as $d)
        @php $milik = $d->milik($akun); @endphp
        <div class="ws-dok">
          <span class="ws-dok__ikon" aria-hidden="true"><i class="bi {{ $d->gambar() ? 'bi-file-earmark-image' : 'bi-file-earmark-pdf' }}"></i></span>
          <div class="ws-dok__isi">
            <strong>{{ $d->nama }}</strong>
            <span>{{ $d->jenis }} · {{ $d->ukuran_teks }} · {{ $d->created_at->translatedFormat('d F Y') }}</span>
            @if (! $milik)
              <span class="ws-dok__lencana"><i class="bi bi-people" aria-hidden="true"></i> Dari {{ \Illuminate\Support\Str::title(mb_strtolower($d->akun->nama)) }} (anggota KK)</span>
            @elseif ($d->untuk_keluarga)
              <span class="ws-dok__lencana"><i class="bi bi-people" aria-hidden="true"></i> Dibagikan ke anggota KK</span>
            @endif
          </div>
          <div class="ws-dok__aksi">
            <a href="{{ route('web.mandiri.dokumen.berkas', [$d->id, 'lihat']) }}" target="_blank" rel="noopener" data-pratinjau="{{ $d->nama }}" data-unduh-url="{{ route('web.mandiri.dokumen.berkas', [$d->id, 'unduh']) }}" title="Lihat"><i class="bi bi-eye" aria-hidden="true"></i><span class="visually-hidden">Lihat {{ $d->nama }}</span></a>
            <a href="{{ route('web.mandiri.dokumen.berkas', [$d->id, 'unduh']) }}" title="Unduh"><i class="bi bi-download" aria-hidden="true"></i><span class="visually-hidden">Unduh {{ $d->nama }}</span></a>
            @if ($milik)
              <form method="post" action="{{ route('web.mandiri.dokumen.hapus', $d->id) }}" data-layanan-form data-konfirmasi="Hapus dokumen {{ $d->nama }}?">
                @csrf @method('DELETE')
                <button type="submit" class="is-hapus" title="Hapus"><i class="bi bi-trash" aria-hidden="true"></i><span class="visually-hidden">Hapus {{ $d->nama }}</span></button>
              </form>
            @endif
          </div>
        </div>
      @endforeach
    </div>
    @if ($data->hasPages())<div class="mt-3">{{ $data->onEachSide(1)->links('pagination::bootstrap-5') }}</div>@endif

    <div class="modal fade ws-lihat-surat" id="wmPratinjau" tabindex="-1" aria-labelledby="wmPratinjauJudul" aria-hidden="true">
      <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-md-down">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title" id="wmPratinjauJudul">Pratinjau dokumen</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body p-0"><iframe title="Pratinjau dokumen" class="ws-lihat-surat__bingkai"></iframe></div>
          <div class="modal-footer">
            <span class="ws-lihat-surat__ket">Pratinjau tidak tampil di perangkat Anda? Unduh filenya.</span>
            <a class="ws-surat-item__unduh" href="#" data-unduh="diam"><i class="bi bi-download" aria-hidden="true"></i> Unduh</a>
          </div>
        </div>
      </div>
    </div>
  @endif
@endsection
