@extends('layouts.app')

@section('title', 'Section Beranda — Smart Desa')

@php $bolehUbah = auth()->user()?->can('web_menu.ubah'); @endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Section <span>Beranda</span></h1>
            <p>Susun halaman depan web desa: nyalakan atau matikan section, seret untuk mengubah urutan, lalu atur isi tiap section.</p>
          </div>
          <a href="{{ route('web.beranda') }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat Beranda</a>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-4">
          <div class="col-xl-8">
            <form class="card" method="post" action="{{ route('section-beranda.simpan') }}" id="sbForm">
              @csrf @method('PUT')
              <div class="card-header d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                  <span class="form-section__icon tint-green"><i class="bi bi-layout-text-window-reverse"></i></span>
                  <div class="form-section__meta"><strong>Susunan Halaman Depan</strong><small>{{ $section->where('aktif', true)->count() }} dari {{ $section->count() }} section aktif</small></div>
                </div>
                <span class="badge-soft is-pending d-none" id="sbBelum"><i class="bi bi-pencil"></i> Belum disimpan</span>
              </div>
              <div class="card-body">
                <div class="sb-tetap"><i class="bi bi-pin-angle"></i><div><strong>Hero, pencarian & pintasan</strong><small>Selalu di paling atas · atur di <a href="{{ route('pengaturan-web.edit') }}">Pengaturan Web</a></small></div></div>

                <ol class="sb-daftar" id="sbDaftar">
                  @foreach ($section as $s)
                    @php $kurang = $s->perluIsi(); @endphp
                    <li class="sb-baris {{ $s->aktif ? '' : 'is-mati' }}" data-kunci="{{ $s->kunci }}" @if ($bolehUbah) draggable="true" @endif>
                      <input type="hidden" name="urutan[]" value="{{ $s->kunci }}" />
                      @if ($bolehUbah)<span class="sb-pegangan" title="Seret untuk memindah" aria-hidden="true"><i class="bi bi-grip-vertical"></i></span>@endif
                      <span class="sb-nomor">{{ $loop->iteration }}</span>
                      <span class="sb-ikon {{ $s->info(2) }}"><i class="bi {{ $s->info(1) }}"></i></span>
                      <div class="sb-teks">
                        <strong>{{ $s->judul_tampil }}</strong>
                        <small>@if ($s->judul_tampil !== $s->nama){{ $s->nama }} · @endif{{ $s->ringkasanIsi() }}</small>
                        @if ($kurang && $s->aktif)<span class="sb-catatan"><i class="bi bi-exclamation-triangle"></i> {{ $kurang }} Belum tampil di web.</span>@endif
                      </div>
                      <div class="sb-aksi">
                        @if ($bolehUbah)
                          <button type="button" class="btn btn-ghost btn-sm" data-geser="-1" aria-label="Naikkan {{ $s->nama }}"><i class="bi bi-arrow-up"></i></button>
                          <button type="button" class="btn btn-ghost btn-sm" data-geser="1" aria-label="Turunkan {{ $s->nama }}"><i class="bi bi-arrow-down"></i></button>
                          <div class="form-check form-switch m-0" title="Tampilkan di beranda">
                            <input class="form-check-input" type="checkbox" role="switch" name="aktif[]" value="{{ $s->kunci }}" id="sbAktif-{{ $s->kunci }}" @checked($s->aktif) aria-label="Tampilkan {{ $s->nama }}" />
                          </div>
                          <a href="{{ route('section-beranda.edit', $s->kunci) }}" class="btn btn-soft btn-sm"><i class="bi bi-sliders"></i> Atur</a>
                        @else
                          <span class="badge-soft {{ $s->aktif ? 'is-active' : 'is-inactive' }}">{{ $s->aktif ? 'Tampil' : 'Disembunyikan' }}</span>
                        @endif
                      </div>
                    </li>
                  @endforeach
                </ol>

                <div class="sb-tetap"><i class="bi bi-pin-angle"></i><div><strong>Footer: kontak, peta kantor & media sosial</strong><small>Selalu di paling bawah</small></div></div>
              </div>
              @if ($bolehUbah)
                <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2">
                  <small class="text-muted-2"><i class="bi bi-info-circle"></i> Section tanpa isi (mis. APBDes kosong) otomatis tidak ditampilkan.</small>
                  <div class="d-flex gap-2">
                    <a href="{{ route('section-beranda.index') }}" class="btn btn-ghost">Batalkan</a>
                    <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> Simpan Susunan</button>
                  </div>
                </div>
              @endif
            </form>
          </div>

          <div class="col-xl-4">
            <div class="card sb-peta">
              <div class="card-header"><div class="form-section__meta"><strong><i class="bi bi-phone"></i> Peta Halaman</strong><small>Gambaran urutan section di beranda</small></div></div>
              <div class="card-body">
                <div class="sb-mini" id="sbMini" aria-hidden="true">
                  <div class="sb-mini__hero"><i></i><b></b><span></span></div>
                  @foreach ($section as $s)
                    <div class="sb-mini__blok sb-mini--{{ $s->kunci }} {{ $s->aktif ? '' : 'is-mati' }}" data-kunci="{{ $s->kunci }}"><i class="bi {{ $s->info(1) }}"></i> {{ $s->judul_tampil }}</div>
                  @endforeach
                  <div class="sb-mini__kaki"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/web-section.js') }}"></script>
@endpush
