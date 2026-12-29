@extends('layouts.app')

@section('title', ($surat->no_surat ?? 'Surat').' — Smart Desa')

@section('content')

        <div class="page-head">
          <div>
            <h1>{{ $surat->nama_surat }}</h1>
            <p><span class="mono">{{ $surat->no_surat ?? 'Belum bernomor' }}</span> · {{ $surat->nama_pemohon }}
              · {{ $surat->tanggal->translatedFormat('j F Y') }}
              <span class="badge-soft {{ $surat->status === 'Selesai' ? 'is-active' : 'is-pending' }}">{{ $surat->status }}</span></p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('surat.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Arsip Layanan</a>
            <a href="{{ route('cetak-surat.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-file-earmark-plus"></i> Cetak Surat Lain</a>
            @if ($surat->isi_html || $surat->file_pdf)
              <a href="{{ route('surat.pdf', $surat) }}" class="btn btn-soft d-inline-flex align-items-center gap-2"><i class="bi bi-file-earmark-pdf"></i> Unduh PDF{{ $surat->file_pdf ? ' (bertanda tangan)' : '' }}</a>
            @endif
            @if ($surat->isi_html)
              <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
            @endif
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <div class="row g-3">
          <div class="col-xl-8 order-2 order-xl-1">
            {{-- isi_html = hasil merge (nilai sudah di-escape) + suntingan admin di TinyMCE --}}
            @if ($surat->isi_html)
              <article class="letter-sheet mx-auto">{!! \App\Support\Tte\IsianTte::isi(\App\Support\HtmlBersih::suratAman($surat->isi_html), $tte) !!}</article>
            @elseif ($surat->file_pdf)
              <iframe src="{{ route('surat.pdf', [$surat, 'inline' => 1]) }}" title="PDF surat" style="width:100%;height:80vh;border:0;"></iframe>
            @else
              <div class="card"><div class="card-body">
                <div class="empty-state">
                  <i class="bi bi-file-earmark-x"></i>
                  <p>Isi surat ini tidak tersimpan (data arsip lama/impor). Unggah PDF-nya melalui menu <a href="{{ route('surat.index') }}">Arsip Layanan</a>.</p>
                </div>
              </div></div>
            @endif
          </div>
          <div class="col-xl-4 order-1 order-xl-2">
            <div class="card">
              <div class="card-header"><h2 class="card-title"><i class="bi bi-info-circle text-success me-1"></i> Rincian Surat</h2></div>
              <div class="card-body">
                <dl class="row mb-0 small">
                  <dt class="col-5 text-muted-2 fw-normal">Nomor</dt><dd class="col-7 mono">{{ $surat->no_surat ?? '—' }}</dd>
                  <dt class="col-5 text-muted-2 fw-normal">Jenis</dt><dd class="col-7">{{ $surat->nama_surat }}</dd>
                  <dt class="col-5 text-muted-2 fw-normal">Pemohon</dt>
                  <dd class="col-7">
                    @if ($surat->penduduk)
                      <a href="{{ route('penduduk.show', $surat->penduduk) }}">{{ $surat->nama_pemohon }}</a>
                      @if ($surat->penduduk->isNonWarga()) <span class="badge-soft is-pending">Non-warga</span> @endif
                    @else
                      {{ $surat->nama_pemohon }}
                    @endif
                    <div class="mono text-muted-2">{{ $surat->nik_pemohon ?? 'tanpa NIK' }}</div>
                  </dd>
                  <dt class="col-5 text-muted-2 fw-normal">Tanggal</dt><dd class="col-7">{{ $surat->tanggal->translatedFormat('j F Y') }}</dd>
                  <dt class="col-5 text-muted-2 fw-normal">Keperluan</dt><dd class="col-7">{{ $surat->keperluan ?? '—' }}</dd>
                  <dt class="col-5 text-muted-2 fw-normal">Penanda tangan</dt>
                  <dd class="col-7">{{ $surat->penandatangan ?? '—' }}<div class="text-muted-2">{{ $surat->jabatan_penandatangan }}</div></dd>
                  @foreach ($surat->isian_manual ?? [] as $kode => $nilai)
                    <dt class="col-5 text-muted-2 fw-normal mono">[{{ $kode }}]</dt><dd class="col-7">{{ $nilai }}</dd>
                  @endforeach
                </dl>
              </div>
            </div>

            {{-- Tanda Tangan Elektronik --}}
            @if ($fiturTte)
            <div class="card mt-3">
              <div class="card-header"><h2 class="card-title"><i class="bi bi-qr-code text-success me-1"></i> Tanda Tangan Elektronik</h2></div>
              <div class="card-body">
                @if ($tte)
                  <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge-soft is-active"><i class="bi bi-patch-check-fill"></i> Sah</span>
                    <span class="badge-soft {{ $tte->jenis === \App\Models\TteDokumen::BSRE ? 'is-info' : 'is-active' }}">{{ \App\Models\TteDokumen::JENIS[$tte->jenis] }}</span>
                  </div>
                  <dl class="row mb-3 small">
                    <dt class="col-5 text-muted-2 fw-normal">Kode</dt><dd class="col-7 mono fw-semibold">{{ $tte->kode }}</dd>
                    <dt class="col-5 text-muted-2 fw-normal">Oleh</dt><dd class="col-7">{{ $tte->penandatangan }}</dd>
                    <dt class="col-5 text-muted-2 fw-normal">Waktu</dt><dd class="col-7">{{ $tte->ditandatangani_pada->translatedFormat('j M Y, H:i') }}</dd>
                  </dl>
                  <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('surat.pdf', [$surat, 'inline' => 1]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-soft d-inline-flex align-items-center gap-1"><i class="bi bi-file-earmark-pdf"></i> PDF ber-TTE</a>
                    <a href="{{ $tte->url_verifikasi }}" target="_blank" rel="noopener" class="btn btn-sm btn-ghost d-inline-flex align-items-center gap-1"><i class="bi bi-qr-code-scan"></i> Verifikasi</a>
                    @can('surat_arsip.hapus')
                      <button type="button" class="btn btn-sm btn-ghost text-danger d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#cabutTteModal" data-action="{{ route('surat.tte.cabut', $tte) }}" data-judul="{{ $tte->kode }}"><i class="bi bi-shield-x"></i> Cabut</button>
                    @endcan
                  </div>
                @elseif ($kendalaTte)
                  <p class="small text-muted-2 mb-2"><i class="bi bi-info-circle me-1"></i>{{ $kendalaTte }}</p>
                  @if ($pejabatTte)
                    @can('surat_pengaturan.ubah')<a href="{{ route('pengaturan-surat.edit', ['tab' => 'tte']) }}" class="btn btn-sm btn-soft"><i class="bi bi-gear"></i> Pengaturan TTE</a>@endcan
                  @endif
                @else
                  <p class="small text-muted-2 mb-3">Bubuhkan QR verifikasi ke PDF surat dan tandatangani atas nama <strong>{{ $pejabatTte->nama_lengkap }}</strong> dengan passphrase TTE-nya{{ in_array('bsre', $jenisTte, true) ? (in_array('web', $jenisTte, true) ? ', atau dengan sertifikat BSrE' : ' dan sertifikat BSrE') : '' }}.</p>
                  @can('surat_arsip.ubah')
                    <button type="button" class="btn btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-2" data-bs-toggle="modal" data-bs-target="#tteModal"><i class="bi bi-pen"></i> Tanda Tangani Elektronik</button>
                  @endcan
                @endif
                @if ($riwayatTte->isNotEmpty())
                  <div class="border-top mt-3 pt-2 small">
                    <div class="text-muted-2 mb-1">Riwayat dicabut</div>
                    @foreach ($riwayatTte as $r)
                      <div><span class="mono">{{ $r->kode }}</span> · {{ $r->dicabut_pada?->translatedFormat('j M Y') }} — <span class="text-muted-2">{{ $r->alasan_cabut }}</span></div>
                    @endforeach
                  </div>
                @endif
              </div>
            </div>
            @endif
          </div>
        </div>
@endsection

@push('modals')
  @if ($tte) @include('surat._modal-cabut-tte') @endif
  @if (! $tte && ! $kendalaTte)
    @php $jenisLama = old('jenis', $jenisTte[0] ?? 'web'); @endphp
    <div class="modal fade" id="tteModal" tabindex="-1" aria-labelledby="tteModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="{{ route('surat.tte', $surat) }}" novalidate>
          @csrf
          <div class="modal-header">
            <h5 class="modal-title" id="tteModalLabel"><i class="bi bi-pen text-success me-1"></i> Tanda Tangani Elektronik</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="small mb-3">
              <span class="mono">{{ $surat->no_surat }}</span> · {{ $surat->nama_surat }} a.n. {{ $surat->nama_pemohon }}<br>
              Penanda tangan: <strong>{{ $pejabatTte->nama_lengkap }}</strong> <span class="text-muted-2">({{ $surat->jabatan_penandatangan }})</span>
            </div>
            <div class="form-label">Jenis TTE</div>
            <div class="d-grid gap-2 mb-3">
              @if (in_array('web', $jenisTte, true))
                <label class="border rounded p-2 d-flex gap-2 align-items-start">
                  <input class="form-check-input mt-1" type="radio" name="jenis" value="web" @checked($jenisLama === 'web') data-tte-jenis />
                  <span><strong>TTE Web Desa</strong><small class="d-block text-muted-2">QR verifikasi + tanda tangan digital desa. Cukup passphrase TTE.</small></span>
                </label>
              @endif
              @if (in_array('bsre', $jenisTte, true))
                <label class="border rounded p-2 d-flex gap-2 align-items-start">
                  <input class="form-check-input mt-1" type="radio" name="jenis" value="bsre" @checked($jenisLama === 'bsre') data-tte-jenis />
                  <span><strong>TTE Tersertifikasi BSrE</strong><small class="d-block text-muted-2">Sertifikat elektronik BSSN; perlu passphrase TTE + passphrase BSrE.</small></span>
                </label>
              @endif
            </div>
            <label class="form-label req" for="ttePin">Passphrase TTE {{ $pejabatTte->nama_lengkap }}</label>
            <input type="password" class="form-control @error('passphrase_tte') is-invalid @enderror" id="ttePin" name="passphrase_tte" maxlength="64" autocomplete="off" required />
            <x-ferr for="passphrase_tte" />
            <div class="mt-3" data-tte-passphrase @if($jenisLama !== 'bsre') hidden @endif>
              <label class="form-label req" for="ttePass">Passphrase sertifikat BSrE</label>
              <input type="password" class="form-control @error('passphrase') is-invalid @enderror" id="ttePass" name="passphrase" autocomplete="off" />
              <x-ferr for="passphrase" />
              <div class="form-hint">Diteruskan ke BSrE, tidak disimpan aplikasi.</div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-pen"></i> Tanda Tangani</button>
          </div>
        </form>
      </div>
    </div>
  @endif
@endpush

@push('scripts')
  <script>
    document.addEventListener("DOMContentLoaded", function () {
      var m = document.getElementById("tteModal");
      if (!m) return;
      var blok = m.querySelector("[data-tte-passphrase]");
      m.querySelectorAll("[data-tte-jenis]").forEach(function (r) {
        r.addEventListener("change", function () { blok.hidden = m.querySelector("[data-tte-jenis]:checked").value !== "bsre"; });
      });
      @if ($errors->hasAny(['passphrase_tte', 'passphrase', 'jenis']))
        bootstrap.Modal.getOrCreateInstance(m).show();
      @endif
    });
  </script>
@endpush
