{{--
  Bagan SOTK Pemerintah Desa (dipakai halaman admin SOTK & situs publik /sotk).
  $slot = Sotk::semua() (keyed by slot). Garis penghubung digambar sotk-bagan.js
  ke <svg id="connectorSvg"> dari posisi kartu [data-node-id].
  Butuh: assets/css/sotk.css + assets/js/sotk-bagan.js + Bootstrap (modal).
--}}
@php
  $k = fn (string $s) => view('sotk._kartu', ['s' => $slot[$s]])->render();
  $barisKadus = \App\Models\Sotk::barisKadus($slot);
  $jumlahKadus = collect($slot)->filter->isKadus()->count();
@endphp
<div class="sotk" id="sotk">
  <div class="sotk-alat" role="group" aria-label="Mode tampilan struktur organisasi">
    <button type="button" class="sotk-alat__btn is-aktif" data-sotk-mode="bagan" aria-pressed="true"><i class="bi bi-diagram-3" aria-hidden="true"></i> Bagan</button>
    <button type="button" class="sotk-alat__btn" data-sotk-mode="daftar" aria-pressed="false"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i> Daftar</button>
    <span class="sotk-alat__hint d-none d-md-inline"><i class="bi bi-arrows-expand-vertical" aria-hidden="true"></i> Geser ke samping untuk melihat bagan utuh · klik kartu untuk detail</span>
  </div>

  {{-- ============ MODE BAGAN (tree view) ============ --}}
  <div class="sotk-gulir" data-sotk-view="bagan">
    <div id="treeViewContainer" class="sotk-kanvas">
      <svg id="connectorSvg" class="sotk-garis" aria-hidden="true" focusable="false">
        <defs>
          <marker id="arrowNavy" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="5" markerHeight="5" orient="auto-start-reverse">
            <path d="M 0 0 L 10 5 L 0 10 z" fill="#1e3a5f" />
          </marker>
        </defs>
        <g id="connectorPaths"></g>
      </svg>

      <div id="treeContent" class="sotk-isi">
        {{-- Tingkat 1: Ketua BPD (kiri, turun) · Kepala Desa (tengah) --}}
        <div class="sotk-t1">
          <div class="sotk-t1__bpd">{!! $k('bpd') !!}</div>
          <div class="sotk-tengah">{!! $k('kades') !!}</div>
          <div></div>
        </div>

        {{-- Tingkat 2: Sekretaris Desa --}}
        <div class="sotk-t2">
          <div></div>
          <div class="sotk-t2__sekdes">{!! $k('sekdes') !!}</div>
        </div>

        {{-- Tingkat 3: Kasi + Staf (kiri) · Kaur + Cleaning Service (kanan) --}}
        <div class="sotk-t3">
          <div class="sotk-grid3">
            @foreach ([1, 2, 3] as $i)
              <div class="sotk-kolom">{!! $k("kasi_left_$i") !!}@foreach (collect($slot)->keys()->filter(fn ($s) => str_starts_with($s, "staff_left_$i")) as $staf){!! $k($staf) !!}@endforeach</div>
            @endforeach
          </div>
          <div class="sotk-sayap-kanan">
            <div class="sotk-grid3">{!! $k('kaur_right_1') !!}{!! $k('kaur_right_2') !!}{!! $k('kaur_right_3') !!}</div>
            <div class="sotk-grid3"><div class="sotk-kolom">@foreach (collect($slot)->keys()->filter(fn ($s) => str_starts_with($s, 'cleaning')) as $cs){!! $k($cs) !!}@endforeach</div><div></div><div></div></div>
          </div>
        </div>

        {{-- Kepala dusun: jumlah kartu mengikuti data, kiri & kanan seimbang (Sotk::barisKadus) --}}
        @if ($jumlahKadus)
          <div class="sotk-tengah">
            <div class="sotk-badge" data-node-id="badge_kadus">Pelaksana Kewilayahan ({{ $jumlahKadus }} Kepala Dusun)</div>
          </div>
          <div class="sotk-kadus">
            @foreach ($barisKadus as $b)
              <div class="sotk-kadus__baris" data-kadus-baris>
                <div class="sotk-kadus__sisi sotk-kadus__sisi--kiri">@foreach ($b['kiri'] as $s){!! $k($s->slot) !!}@endforeach</div>
                @if ($b['tengah']){!! $k($b['tengah']->slot) !!}@endif
                <div class="sotk-kadus__sisi">@foreach ($b['kanan'] as $s){!! $k($s->slot) !!}@endforeach</div>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </div>
  </div>

  {{-- ============ MODE DAFTAR (grid per kategori) ============ --}}
  <div class="sotk-daftar" data-sotk-view="daftar" hidden>
    @foreach (collect($slot)->groupBy('kategori') as $kategori => $isi)
      @php $jumlah = $isi->reject->isTersembunyi()->count(); @endphp
      <section class="sotk-daftar__grup" @if (! $jumlah) hidden @endif>
        <h3 class="sotk-daftar__judul">{{ $kategori }} <span>{{ $jumlah }}</span></h3>
        <div class="sotk-daftar__grid">
          @foreach ($isi as $s)@include('sotk._kartu', ['s' => $s, 'node' => false])@endforeach
        </div>
      </section>
    @endforeach
  </div>
</div>

{{-- Modal detail profil (read-only): isi dari data-detail kartu, diisi sotk-bagan.js --}}
<div class="modal fade sotk-modal" id="sotkDetail" tabindex="-1" aria-labelledby="sotkDetailJudul" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="sotk-modal__kepala">
        <span class="sotk-modal__jabatan" id="sotkDetailJabatan"></span>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body sotk-modal__badan">
        <img class="sotk-modal__foto" id="sotkDetailFoto" src="data:," alt="" />
        <div class="sotk-modal__info">
          <h2 class="sotk-modal__nama" id="sotkDetailJudul"></h2>
          <div class="sotk-modal__kategori" id="sotkDetailKategori"></div>
          <dl class="sotk-modal__dl">
            <div id="sotkDetailNipdBaris"><dt>NIPD</dt><dd class="font-monospace" id="sotkDetailNipd"></dd></div>
            <div id="sotkDetailHpBaris"><dt>No. HP / WhatsApp</dt><dd class="sotk-modal__hp" id="sotkDetailHp"></dd></div>
          </dl>
          <div class="sotk-modal__aksi" id="sotkDetailAksi">
            <button type="button" class="btn btn-sm btn-outline-secondary" id="sotkDetailSalin"><i class="bi bi-clipboard" aria-hidden="true"></i> <span>Salin No. HP</span></button>
            <a class="btn btn-sm btn-success" id="sotkDetailWa" href="#" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i> WhatsApp</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
