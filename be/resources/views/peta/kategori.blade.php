@extends('layouts.app')

@section('title', 'Kategori Peta · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php use App\Models\PetaKategori; @endphp

@push('styles')
  <link href="{{ asset('assets/css/peta.css') }}?v={{ filemtime(public_path('assets/css/peta.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Kategori <span>Peta</span></h1>
            <p>Atur jenis bentuk, warna, dan ikon penanda setiap kategori objek Peta Desa.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('peta.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Peta Desa</a>
            @can('peta.tambah')
              <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#katModal"
                      data-action="{{ route('peta-kategori.store') }}" data-mode="tambah"><i class="bi bi-plus-lg"></i> Tambah Kategori</button>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3">
          @foreach (PetaKategori::JENIS as $j => [$labelJenis, $ikonJenis])
            <div class="col-lg-4">
              <div class="card h-100">
                <div class="card-header"><h2 class="card-title mb-0"><i class="bi {{ $ikonJenis }} text-success me-1"></i> {{ $labelJenis }}</h2></div>
                <ul class="list-group list-group-flush">
                  @forelse ($kategori->where('jenis', $j) as $k)
                    <li class="list-group-item d-flex align-items-center gap-2">
                      <span class="pd-legenda__simbol {{ $j === 'titik' ? '' : 'pd-legenda__simbol--'.$j }}" style="--pd-warna: {{ $k->warna }}">@if ($j === 'titik')<i class="bi bi-{{ $k->ikon }}" aria-hidden="true"></i>@endif</span>
                      <span class="flex-grow-1">{{ $k->nama }} <small class="text-muted-2 d-block">{{ $k->objek_count }} objek</small></span>
                      @can('peta.ubah')
                        <button type="button" class="btn btn-ghost btn-sm" title="Ubah" aria-label="Ubah kategori {{ $k->nama }}" data-bs-toggle="modal" data-bs-target="#katModal"
                                data-action="{{ route('peta-kategori.update', $k) }}" data-mode="ubah"
                                data-nama="{{ $k->nama }}" data-jenis="{{ $k->jenis }}" data-warna="{{ $k->warna }}" data-ikon="{{ $k->ikon }}" data-terkunci="{{ $k->objek_count ? 1 : 0 }}"><i class="bi bi-pencil text-warning"></i></button>
                      @endcan
                      @can('peta.hapus')
                        @if ($k->objek_count === 0)
                          <button type="button" class="btn btn-ghost btn-sm" title="Hapus" aria-label="Hapus kategori {{ $k->nama }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('peta-kategori.destroy', $k) }}" data-judul="{{ $k->nama }}"><i class="bi bi-trash text-danger"></i></button>
                        @endif
                      @endcan
                    </li>
                  @empty
                    <li class="list-group-item text-muted-2 small">Belum ada kategori.</li>
                  @endforelse
                </ul>
              </div>
            </div>
          @endforeach
        </div>
@endsection

@push('modals')
  <div class="modal fade" id="katModal" tabindex="-1" aria-labelledby="katModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" id="dataForm" method="post" action="{{ old('_aksi', route('peta-kategori.store')) }}" novalidate data-entity="Kategori Peta" data-title-html="Kategori Peta">
        @csrf
        <input type="hidden" name="_method" value="{{ old('_method', 'POST') }}" data-km-method />
        <input type="hidden" name="_aksi" value="{{ old('_aksi', route('peta-kategori.store')) }}" data-km-aksi />
        <div class="modal-header">
          <h5 class="modal-title" id="katModalLabel">Kategori Peta</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label req" for="kmNama">Nama Kategori</label>
            <input type="text" class="form-control @error('nama') is-invalid @enderror" id="kmNama" name="nama" value="{{ old('nama') }}" maxlength="60" required />
            <x-ferr for="nama" pesan="Nama kategori wajib diisi." />
          </div>
          <div class="mb-3">
            <label class="form-label req" for="kmJenis">Jenis Bentuk</label>
            <select class="form-select @error('jenis') is-invalid @enderror" id="kmJenis" name="jenis" data-search="false">
              @foreach (PetaKategori::JENIS as $j => [$labelJenis])
                <option value="{{ $j }}" @selected(old('jenis', 'titik') === $j)>{{ $labelJenis }}</option>
              @endforeach
            </select>
            <x-ferr for="jenis" />
            <div class="form-hint d-none" data-km-kunci>Jenis tidak bisa diubah karena kategori sudah dipakai objek.</div>
          </div>
          <div class="row g-3">
            <div class="col-4">
              <label class="form-label req" for="kmWarna">Warna</label>
              <input type="color" class="form-control form-control-color w-100 @error('warna') is-invalid @enderror" id="kmWarna" name="warna" value="{{ old('warna', '#198754') }}" />
              <x-ferr for="warna" />
            </div>
            <div class="col-8">
              <label class="form-label req" for="kmIkon">Ikon Penanda <small class="text-muted-2">(untuk titik)</small></label>
              <select class="form-select @error('ikon') is-invalid @enderror" id="kmIkon" name="ikon" data-search="false">
                @foreach (PetaKategori::IKON as $ik)
                  <option value="{{ $ik }}" @selected(old('ikon', 'geo-alt-fill') === $ik)>{{ $ik }}</option>
                @endforeach
              </select>
              <x-ferr for="ikon" />
            </div>
          </div>
          <div class="d-flex align-items-center gap-2 mt-3 small text-muted-2">Pratinjau: <span class="pd-legenda__simbol" data-km-pratinjau style="--pd-warna: {{ old('warna', '#198754') }}"><i class="bi bi-{{ old('ikon', 'geo-alt-fill') }}" aria-hidden="true"></i></span></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
        </div>
      </form>
    </div>
  </div>
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Kategori?', 'pesan' => 'akan dihapus permanen.'])
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  <script @nonce>
    document.addEventListener("DOMContentLoaded", function () {
      var m = document.getElementById("katModal");
      var f = document.getElementById("dataForm");
      var q = function (s) { return m.querySelector(s); };
      function setNilai(sel, v) {
        var el = q(sel);
        if (el.tomselect) el.tomselect.setValue(v, true); else el.value = v;
      }
      function pratinjau() {
        var p = q("[data-km-pratinjau]");
        p.style.setProperty("--pd-warna", q("#kmWarna").value);
        var jenis = q("#kmJenis").value;
        p.className = "pd-legenda__simbol" + (jenis === "titik" ? "" : " pd-legenda__simbol--" + jenis);
        p.innerHTML = jenis === "titik" ? '<i class="bi bi-' + q("#kmIkon").value.replace(/[^a-z0-9-]/g, "") + '" aria-hidden="true"></i>' : "";
      }
      m.addEventListener("show.bs.modal", function (ev) {
        var t = ev.relatedTarget;
        if (!t) return;
        var ubah = t.dataset.mode === "ubah";
        f.action = t.dataset.action;
        q("[data-km-aksi]").value = t.dataset.action;
        q("[data-km-method]").value = ubah ? "PUT" : "POST";
        q("#katModalLabel").textContent = ubah ? "Ubah Kategori Peta" : "Tambah Kategori Peta";
        f.dataset.mode = ubah ? "edit" : "create";
        q("#kmNama").value = ubah ? t.dataset.nama : "";
        setNilai("#kmJenis", ubah ? t.dataset.jenis : "titik");
        q("#kmWarna").value = ubah ? t.dataset.warna : "#198754";
        setNilai("#kmIkon", ubah ? t.dataset.ikon : "geo-alt-fill");
        var kunci = ubah && t.dataset.terkunci === "1";
        q("[data-km-kunci]").classList.toggle("d-none", !kunci);
        f.querySelectorAll(".is-invalid").forEach(function (el) { el.classList.remove("is-invalid"); });
        pratinjau();
      });
      ["#kmWarna", "#kmIkon", "#kmJenis"].forEach(function (s) { q(s).addEventListener("change", pratinjau); q(s).addEventListener("input", pratinjau); });
      @if ($errors->any())
        f.action = q("[data-km-aksi]").value;
        bootstrap.Modal.getOrCreateInstance(m).show();
      @endif
    });
  </script>
@endpush
