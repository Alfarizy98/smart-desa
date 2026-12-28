@extends('layouts.app')

@section('title', 'Atur Section '.$s->nama.' — Smart Desa')

@php
  use App\Models\Media;
  use App\Models\WebSection;
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
  $o = fn (string $k) => old($k, $s->o($k));
  $k = $s->kunci;
  $baris = fn (string $kel) => old($kel, $s->o($kel)) ?: [];
  $kosong = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='320' height='200'><rect width='320' height='200' fill='%23f0f2f4'/><circle cx='120' cy='80' r='20' fill='%23c7ced6'/><path d='M60 170l70-60 50 40 40-30 80 50z' fill='%23c7ced6'/></svg>";
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Atur <span>{{ $s->nama }}</span></h1>
            <p>{{ $s->info(3) }}.</p>
          </div>
          <div class="d-flex gap-2">
            <a href="{{ route('section-beranda.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
            <a href="{{ $k === 'umkm' ? route('web.umkm') : route('web.beranda').'#sec-'.$k }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a>
          </div>
        </div>

        <form id="dataForm" method="post" action="{{ route('section-beranda.update', $k) }}" novalidate data-mode="edit" data-entity="Section {{ $s->nama }}">
          @csrf @method('PUT')
          <div class="form-layout">
            <nav class="form-nav" aria-label="Navigasi bagian form">
              <div class="form-nav__title">Bagian</div>
              <a href="#sec-tampilan" data-nav class="active"><i class="bi bi-type"></i> Judul &amp; Tampilan</a>
              <a href="#sec-isi" data-nav><i class="bi {{ $s->info(1) }}"></i> Isi Section</a>
            </nav>

            <div>
              {{-- ===== Judul & tampilan (semua jenis) ===== --}}
              <section class="card form-section mb-3" id="sec-tampilan">
                <div class="card-header">
                  <span class="form-section__icon {{ $s->info(2) }}"><i class="bi bi-type"></i></span>
                  <div class="form-section__meta"><strong>Judul &amp; Tampilan</strong><small>Kosongkan isian untuk memakai teks bawaan (terlihat sebagai contoh)</small></div>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <div class="col-12">
                      <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="fmAktif" name="aktif" value="1" @checked(old('aktif', $s->aktif)) />
                        <label class="form-check-label" for="fmAktif"><strong>Tampilkan section ini di beranda</strong></label>
                        @if ($k === 'umkm')<div class="form-hint">Produk selalu tampil di halaman <a href="{{ route('web.umkm') }}" target="_blank" rel="noopener">/umkm</a> (menu navbar bertipe UMKM), walau pilihan ini dimatikan.</div>@endif
                      </div>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label" for="fmAlis">Label Kecil (Alis)</label>
                      <input type="text" class="form-control {{ $err('alis') }}" id="fmAlis" name="alis" value="{{ old('alis', $s->alis) }}" maxlength="60" placeholder="{{ $s->info(5) }}" />
                      <x-ferr for="alis" />
                    </div>
                    <div class="col-md-8">
                      <label class="form-label" for="fmJudul">Judul Section</label>
                      <input type="text" class="form-control {{ $err('judul') }}" id="fmJudul" name="judul" value="{{ old('judul', $s->judul) }}" maxlength="120"
                             placeholder="{{ $k === 'tentang' ? 'Memakai judul sambutan: '.$s->judul_tampil : ($k === 'aparatur' ? 'Aparatur '.$desa->sebutan_desa : $s->info(4)) }}" />
                      <x-ferr for="judul" />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="fmDesk">{{ $k === 'tentang' ? 'Teks Pengantar' : 'Deskripsi Singkat' }}</label>
                      <textarea class="form-control {{ $err('deskripsi') }}" id="fmDesk" name="deskripsi" rows="2" maxlength="300"
                                placeholder="{{ $k === 'tentang' ? 'Kosong = memakai teks sambutan di Pengaturan Web' : 'Opsional, tampil di bawah judul' }}">{{ old('deskripsi', $s->deskripsi) }}</textarea>
                      <x-ferr for="deskripsi" />
                    </div>
                  </div>
                </div>
              </section>

              {{-- ===== Isi khusus per jenis ===== --}}
              <section class="card form-section mb-3" id="sec-isi">
                <div class="card-header">
                  <span class="form-section__icon {{ $s->info(2) }}"><i class="bi {{ $s->info(1) }}"></i></span>
                  <div class="form-section__meta"><strong>Isi Section</strong><small>{{ $s->info(3) }}</small></div>
                </div>
                <div class="card-body">
                  @switch($k)
                    @case('kabar')
                    @case('artikel')
                      <div class="row g-3">
                        <div class="col-md-4">
                          <label class="form-label req" for="fmJumlah">Jumlah Berita</label>
                          <select class="form-select {{ $err('jumlah') }}" id="fmJumlah" name="jumlah" required>
                            @foreach ($k === 'kabar' ? range(3, 8) : [6, 8, 10, 12] as $n)
                              <option value="{{ $n }}" @selected((int) $o('jumlah') === $n)>{{ $n }} berita</option>
                            @endforeach
                          </select>
                          <x-ferr for="jumlah" />
                        </div>
                        <div class="col-md-8 d-flex align-items-end">
                          <div class="sbe-info"><i class="bi bi-info-circle"></i> {{ $k === 'kabar' ? 'Jumlah item di daftar Terbaru dan Pengumuman. Slider memakai berita bertanda Utama (maks. 5).' : 'Jumlah berita terbaru yang bergeser (4 terlihat sekaligus), berlaku juga untuk tiap kategori.' }} Berita dikelola di <a href="{{ route('artikel.index') }}">Artikel</a>.</div>
                        </div>
                      </div>
                      @break

                    @case('tentang')
                      <div class="sbe-info"><i class="bi bi-info-circle"></i> Section ini menampilkan teks sambutan, kategori berita, dan ringkasan statistik penduduk. Teks sambutan dan tombol statistik diatur di <a href="{{ route('pengaturan-web.edit') }}#sec-beranda">Pengaturan Web → Isi Beranda</a>; angka statistik dihitung otomatis dari data kependudukan.</div>
                      @break

                    @case('aparatur')
                      <div class="sbe-info"><i class="bi bi-info-circle"></i> Daftar diambil otomatis dari perangkat berstatus aktif di <a href="{{ route('pemerintah-desa.index') }}">Pemerintah Desa</a> (urutan &amp; foto mengikuti modul tersebut). Section tidak tampil bila belum ada perangkat aktif.</div>
                      @break

                    @case('galeri')
                      @php $perFolder = Media::stats()['per_folder'] ?? []; @endphp
                      <div class="row g-3">
                        <div class="col-md-6">
                          <label class="form-label" for="fmFolder">Ambil Foto dari Folder</label>
                          <select class="form-select {{ $err('folder') }}" id="fmFolder" name="folder">
                            <option value="">Semua folder ({{ array_sum($perFolder) }} foto)</option>
                            @foreach (Media::FOLDER as $f)
                              <option value="{{ $f }}" @selected($o('folder') === $f)>{{ $f }} ({{ $perFolder[$f] ?? 0 }} foto)</option>
                            @endforeach
                          </select>
                          <x-ferr for="folder" />
                        </div>
                        <div class="col-md-6">
                          <label class="form-label req" for="fmJumlahFoto">Jumlah Foto</label>
                          <select class="form-select {{ $err('jumlah') }}" id="fmJumlahFoto" name="jumlah" required>
                            @foreach ([4, 6, 8, 12] as $n)
                              <option value="{{ $n }}" @selected((int) $o('jumlah') === $n)>{{ $n }} foto terbaru</option>
                            @endforeach
                          </select>
                          <x-ferr for="jumlah" />
                        </div>
                        <div class="col-12"><div class="sbe-info"><i class="bi bi-lightbulb"></i> Unggah foto kegiatan ke <a href="{{ route('media.index') }}">Media Library</a> (folder Kegiatan) — galeri otomatis menampilkan foto terbaru. Judul foto menjadi keterangan saat diperbesar.</div></div>
                      </div>
                      @break

                    @case('peta')
                      <div class="row g-3">
                        <div class="col-12">
                          @if ($desa->latitude && $desa->longitude)
                            <div class="sbe-info is-ok"><i class="bi bi-geo-alt-fill"></i> Koordinat kantor: <span class="mono">{{ (float) $desa->latitude }}, {{ (float) $desa->longitude }}</span> · ubah di <a href="{{ route('identitas-desa.edit') }}">Identitas Desa</a>.</div>
                          @else
                            <div class="sbe-info is-warn"><i class="bi bi-exclamation-triangle"></i> Koordinat desa belum diisi. Isi latitude &amp; longitude di <a href="{{ route('identitas-desa.edit') }}">Identitas Desa</a> agar peta tampil.</div>
                          @endif
                        </div>
                        <div class="col-md-6">
                          <label class="form-label d-block">Jarak Pandang Peta</label>
                          <div class="segmented" role="radiogroup">
                            @foreach (['dekat' => 'Dekat', 'sedang' => 'Sedang', 'jauh' => 'Jauh'] as $v => $l)
                              <input type="radio" name="zoom" id="fmZoom{{ $v }}" value="{{ $v }}" @checked($o('zoom') === $v) /><label for="fmZoom{{ $v }}">{{ $l }}</label>
                            @endforeach
                          </div>
                          <x-ferr for="zoom" />
                        </div>
                        <div class="col-md-6">
                          <label class="form-label d-block">Rekap Wilayah</label>
                          <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="fmWilayah" name="tampil_wilayah" value="1" @checked($o('tampil_wilayah')) />
                            <label class="form-check-label" for="fmWilayah">Tampilkan jumlah dusun/RW/RT &amp; penduduk per dusun</label>
                          </div>
                        </div>
                      </div>
                      @break

                    @case('apbdes')
                      @php $apbTerbit = \App\Models\KeuanganApbdes::terbit()->whereHas('anggaran')->orderByDesc('tahun')->first(); @endphp
                      <div class="alert {{ $apbTerbit ? 'alert-success' : 'alert-info' }} d-flex align-items-start gap-2 small" role="note">
                        <i class="bi bi-info-circle-fill mt-1"></i>
                        <div>
                          @if ($apbTerbit)
                            Section ini otomatis menampilkan <strong>APBDes {{ $apbTerbit->tahun }}</strong> dari modul Keuangan Desa (sudah ditandai terbit). Isian manual di bawah tidak dipakai selama ada APBDes terbit.
                          @else
                            Bila modul Keuangan Desa sudah berisi APBDes yang <strong>ditandai terbit</strong>, section ini otomatis memakai data tersebut. Isian manual di bawah hanya dipakai bila belum ada.
                          @endif
                          @can('keuangan.lihat') <a href="{{ route('keuangan.index') }}">Buka Keuangan Desa</a>@endcan
                        </div>
                      </div>
                      <div class="row g-3 mb-3">
                        <div class="col-md-3">
                          <label class="form-label" for="fmTahun">Tahun Anggaran</label>
                          <input type="number" class="form-control {{ $err('tahun') }}" id="fmTahun" name="tahun" value="{{ $o('tahun') }}" min="2000" max="2100" placeholder="{{ now()->year }}" />
                          <x-ferr for="tahun" />
                        </div>
                        <div class="col-md-9">
                          <label class="form-label" for="fmSumber">Sumber Data</label>
                          <input type="text" class="form-control {{ $err('sumber') }}" id="fmSumber" name="sumber" value="{{ $o('sumber') }}" maxlength="150" placeholder="mis. Perdes APBDes 2026 & laporan realisasi semester I" />
                          <x-ferr for="sumber" />
                        </div>
                      </div>
                      @foreach (['pendapatan' => ['Pendapatan', 'bi-arrow-down-left-circle', 'Dana Desa, ADD, PADes, bagi hasil pajak…'], 'belanja' => ['Belanja', 'bi-arrow-up-right-circle', 'Bidang penyelenggaraan pemerintahan, pembangunan, pembinaan…']] as $kel => [$label, $ikon, $contoh])
                        <div class="sbe-tabel mb-4" data-repeater="{{ $kel }}" data-maks="{{ \App\Http\Requests\WebSectionRequest::MAKS_BARIS_APBDES }}">
                          <div class="sbe-tabel__kepala">
                            <strong><i class="bi {{ $ikon }}"></i> {{ $label }}</strong>
                            <span class="sbe-total">Anggaran <b data-total="anggaran">Rp 0</b> · Realisasi <b data-total="realisasi">Rp 0</b> <span class="badge-soft is-info" data-total="persen">0%</span></span>
                          </div>
                          <div class="table-responsive">
                            <table class="table align-middle mb-0">
                              <thead><tr><th style="width: 42%">Uraian</th><th>Anggaran (Rp)</th><th>Realisasi (Rp)</th><th class="text-center" style="width: 64px">%</th><th style="width: 92px"></th></tr></thead>
                              <tbody data-baris>
                                @foreach ($baris($kel) as $i => $r)
                                  <tr>
                                    <td><input type="text" class="form-control form-control-sm {{ $err($kel.'.'.$i.'.uraian') }}" name="{{ $kel }}[{{ $i }}][uraian]" value="{{ $r['uraian'] ?? '' }}" maxlength="120" placeholder="{{ $contoh }}" /></td>
                                    <td><input type="text" class="form-control form-control-sm mono text-end {{ $err($kel.'.'.$i.'.anggaran') }}" name="{{ $kel }}[{{ $i }}][anggaran]" value="{{ isset($r['anggaran']) && $r['anggaran'] !== '' ? number_format((float) $r['anggaran'], 0, ',', '.') : '' }}" inputmode="numeric" data-uang="anggaran" placeholder="0" /></td>
                                    <td><input type="text" class="form-control form-control-sm mono text-end {{ $err($kel.'.'.$i.'.realisasi') }}" name="{{ $kel }}[{{ $i }}][realisasi]" value="{{ isset($r['realisasi']) && $r['realisasi'] !== '' && $r['realisasi'] !== null ? number_format((float) $r['realisasi'], 0, ',', '.') : '' }}" inputmode="numeric" data-uang="realisasi" placeholder="kosong = belum" /></td>
                                    <td class="text-center small text-muted-2" data-persen>–</td>
                                    <td class="text-end text-nowrap">
                                      <button type="button" class="btn btn-ghost btn-sm" data-naik aria-label="Naikkan baris"><i class="bi bi-arrow-up"></i></button>
                                      <button type="button" class="btn btn-ghost btn-sm text-danger" data-hapus aria-label="Hapus baris"><i class="bi bi-x-lg"></i></button>
                                    </td>
                                  </tr>
                                @endforeach
                              </tbody>
                            </table>
                          </div>
                          <button type="button" class="btn btn-soft btn-sm mt-2" data-tambah><i class="bi bi-plus-lg"></i> Tambah Baris {{ $label }}</button>
                          <template>
                            <tr>
                              <td><input type="text" class="form-control form-control-sm" name="{{ $kel }}[__i__][uraian]" maxlength="120" placeholder="{{ $contoh }}" /></td>
                              <td><input type="text" class="form-control form-control-sm mono text-end" name="{{ $kel }}[__i__][anggaran]" inputmode="numeric" data-uang="anggaran" placeholder="0" /></td>
                              <td><input type="text" class="form-control form-control-sm mono text-end" name="{{ $kel }}[__i__][realisasi]" inputmode="numeric" data-uang="realisasi" placeholder="kosong = belum" /></td>
                              <td class="text-center small text-muted-2" data-persen>–</td>
                              <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-ghost btn-sm" data-naik aria-label="Naikkan baris"><i class="bi bi-arrow-up"></i></button>
                                <button type="button" class="btn btn-ghost btn-sm text-danger" data-hapus aria-label="Hapus baris"><i class="bi bi-x-lg"></i></button>
                              </td>
                            </tr>
                          </template>
                        </div>
                      @endforeach
                      @if ($errors->has('pendapatan.*') || $errors->has('belanja.*'))
                        <div class="text-danger small"><i class="bi bi-x-circle"></i> Periksa baris yang ditandai merah: uraian dan anggaran wajib diisi.</div>
                      @endif
                      @break

                    @case('umkm')
                      <div class="sbe-umkm" data-repeater="item" data-maks="{{ \App\Http\Requests\WebSectionRequest::MAKS_UMKM }}">
                        <div class="sbe-umkm__daftar" data-baris>
                          @foreach ($baris('item') as $i => $p)
                            @php $g = $p['gambar'] ?? null; @endphp
                            <div class="sbe-produk">
                              <div class="sbe-produk__gambar">
                                <img src="{{ $g ? asset('storage/'.$g) : $kosong }}" alt="" data-pratinjau />
                                <input type="hidden" name="item[{{ $i }}][gambar]" value="{{ $g }}" data-gambar />
                                <div class="sbe-produk__tombol">
                                  <button type="button" class="btn btn-light btn-sm" data-pilih-gambar><i class="bi bi-image"></i> Pilih</button>
                                  <button type="button" class="btn btn-light btn-sm" data-buang-gambar aria-label="Hapus gambar"><i class="bi bi-x"></i></button>
                                </div>
                              </div>
                              <div class="sbe-produk__isi">
                                <div class="row g-2">
                                  <div class="col-sm-7"><input type="text" class="form-control form-control-sm {{ $err('item.'.$i.'.nama') }}" name="item[{{ $i }}][nama]" value="{{ $p['nama'] ?? '' }}" maxlength="80" placeholder="Nama produk *" /></div>
                                  <div class="col-sm-5"><input type="text" class="form-control form-control-sm" name="item[{{ $i }}][kategori]" value="{{ $p['kategori'] ?? '' }}" maxlength="40" placeholder="Kategori (Kuliner, Kerajinan…)" /></div>
                                  <div class="col-sm-7"><input type="text" class="form-control form-control-sm" name="item[{{ $i }}][pemilik]" value="{{ $p['pemilik'] ?? '' }}" maxlength="80" placeholder="Pemilik / nama usaha" /></div>
                                  <div class="col-sm-5"><input type="text" class="form-control form-control-sm" name="item[{{ $i }}][harga]" value="{{ $p['harga'] ?? '' }}" maxlength="40" placeholder="Harga, mis. Rp 25.000/pak" /></div>
                                  <div class="col-sm-7"><input type="text" class="form-control form-control-sm" name="item[{{ $i }}][deskripsi]" value="{{ $p['deskripsi'] ?? '' }}" maxlength="200" placeholder="Deskripsi singkat" /></div>
                                  <div class="col-sm-5"><input type="text" class="form-control form-control-sm {{ $err('item.'.$i.'.wa') }}" name="item[{{ $i }}][wa]" value="{{ $p['wa'] ?? '' }}" maxlength="20" inputmode="tel" placeholder="No. WhatsApp 08…" /></div>
                                </div>
                                @foreach (['nama', 'wa', 'gambar'] as $f)
                                  @error('item.'.$i.'.'.$f)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                @endforeach
                              </div>
                              <div class="sbe-produk__aksi">
                                <button type="button" class="btn btn-ghost btn-sm" data-naik aria-label="Naikkan produk"><i class="bi bi-arrow-up"></i></button>
                                <button type="button" class="btn btn-ghost btn-sm text-danger" data-hapus aria-label="Hapus produk"><i class="bi bi-trash"></i></button>
                              </div>
                            </div>
                          @endforeach
                        </div>
                        <div class="sbe-umkm__kosong" data-kosong @if ($baris('item')) hidden @endif><i class="bi bi-shop"></i> Belum ada produk. Tambahkan produk unggulan warga desa.</div>
                        <button type="button" class="btn btn-soft btn-sm mt-3" data-tambah><i class="bi bi-plus-lg"></i> Tambah Produk</button>
                        <template>
                          <div class="sbe-produk">
                            <div class="sbe-produk__gambar">
                              <img src="{{ $kosong }}" alt="" data-pratinjau />
                              <input type="hidden" name="item[__i__][gambar]" value="" data-gambar />
                              <div class="sbe-produk__tombol">
                                <button type="button" class="btn btn-light btn-sm" data-pilih-gambar><i class="bi bi-image"></i> Pilih</button>
                                <button type="button" class="btn btn-light btn-sm" data-buang-gambar aria-label="Hapus gambar"><i class="bi bi-x"></i></button>
                              </div>
                            </div>
                            <div class="sbe-produk__isi">
                              <div class="row g-2">
                                <div class="col-sm-7"><input type="text" class="form-control form-control-sm" name="item[__i__][nama]" maxlength="80" placeholder="Nama produk *" /></div>
                                <div class="col-sm-5"><input type="text" class="form-control form-control-sm" name="item[__i__][kategori]" maxlength="40" placeholder="Kategori (Kuliner, Kerajinan…)" /></div>
                                <div class="col-sm-7"><input type="text" class="form-control form-control-sm" name="item[__i__][pemilik]" maxlength="80" placeholder="Pemilik / nama usaha" /></div>
                                <div class="col-sm-5"><input type="text" class="form-control form-control-sm" name="item[__i__][harga]" maxlength="40" placeholder="Harga, mis. Rp 25.000/pak" /></div>
                                <div class="col-sm-7"><input type="text" class="form-control form-control-sm" name="item[__i__][deskripsi]" maxlength="200" placeholder="Deskripsi singkat" /></div>
                                <div class="col-sm-5"><input type="text" class="form-control form-control-sm" name="item[__i__][wa]" maxlength="20" inputmode="tel" placeholder="No. WhatsApp 08…" /></div>
                              </div>
                            </div>
                            <div class="sbe-produk__aksi">
                              <button type="button" class="btn btn-ghost btn-sm" data-naik aria-label="Naikkan produk"><i class="bi bi-arrow-up"></i></button>
                              <button type="button" class="btn btn-ghost btn-sm text-danger" data-hapus aria-label="Hapus produk"><i class="bi bi-trash"></i></button>
                            </div>
                          </div>
                        </template>
                      </div>
                      @break
                  @endswitch
                </div>
              </section>

              <div class="form-actionbar">
                <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Perubahan tampil di web setelah disimpan.</span>
                <div class="d-flex gap-2">
                  <a href="{{ route('section-beranda.index') }}" class="btn btn-ghost">Batal</a>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> Simpan Section</button>
                </div>
              </div>
            </div>
          </div>
        </form>
@endsection

@if ($k === 'umkm')
  @push('modals')
    @include('media._pemilih')
  @endpush
@endif

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  @if ($k === 'umkm')<script src="{{ asset('assets/js/media-pemilih.js') }}"></script>@endif
  <script src="{{ asset('assets/js/web-section.js') }}"></script>
@endpush
