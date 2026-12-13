@extends('layouts.app')

@section('title', 'Smart Desa — Daftar Persyaratan Surat')

@php
  // Modal Tambah dibuka ulang otomatis bila validasi gagal (old input); Ubah → form_mode=ubah
  $modeLama = old('form_mode');
  $actionLama = $modeLama === 'ubah' && old('syarat_id')
      ? route('persyaratan-surat.update', (int) old('syarat_id'))
      : route('persyaratan-surat.store');
@endphp

@section('content')

        <!-- Header -->
        <div class="page-head">
          <div>
            <h1>Daftar <span>Persyaratan</span></h1>
            <p>Kelola dokumen persyaratan yang dibutuhkan untuk penerbitan surat.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('jenis-surat.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
              <i class="bi bi-arrow-left"></i> Kembali ke Pengaturan Surat
            </a>
            <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="button"
                    data-bs-toggle="modal" data-bs-target="#persyaratanModal" data-mode="tambah">
              <i class="bi bi-plus-lg"></i> Tambah Persyaratan
            </button>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <!-- ===== MINI STATS ===== -->
        <div class="row g-3 mb-4">
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-green"><i class="bi bi-file-earmark-check-fill"></i></span>
              <div><div class="stat-chip__value">{{ $stats['total'] }}</div><div class="stat-chip__label">Total Persyaratan</div></div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-rose"><i class="bi bi-exclamation-circle-fill"></i></span>
              <div><div class="stat-chip__value">{{ $stats['wajib'] }}</div><div class="stat-chip__label">Wajib</div></div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-blue"><i class="bi bi-check-circle-fill"></i></span>
              <div><div class="stat-chip__value">{{ $stats['aktif'] }}</div><div class="stat-chip__label">Aktif</div></div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-amber"><i class="bi bi-slash-circle"></i></span>
              <div><div class="stat-chip__value">{{ $stats['nonaktif'] }}</div><div class="stat-chip__label">Nonaktif</div></div>
            </div>
          </div>
        </div>

        <!-- ===== TABLE CARD ===== -->
        <div class="card">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-file-earmark-check text-success me-1"></i> Daftar Persyaratan ({{ $syarat->count() }})</h2>
            <span class="text-muted-2 small">Dipakai di {{ $jumlahJenisDipakai }} jenis surat</span>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0" id="persyaratanTable">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Nama Persyaratan</th>
                  <th scope="col">Kode</th>
                  <th scope="col">Digunakan Untuk</th>
                  <th scope="col">Sifat</th>
                  <th scope="col">Status</th>
                  <th scope="col" class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody id="persyaratanBody">
                @forelse ($syarat as $s)
                  @php
                    $data = ['id' => $s->id, 'action' => route('persyaratan-surat.update', $s), 'nama' => $s->nama, 'kode' => $s->kode,
                      'keterangan' => $s->keterangan, 'wajib' => $s->wajib ? '1' : '0', 'status' => $s->aktif ? 'Aktif' : 'Nonaktif',
                      'jenis_surat' => $s->jenisSurat->pluck('id')->all()];
                  @endphp
                <tr>
                  <td class="text-muted-2">{{ $loop->iteration }}</td>
                  <td>
                    <div class="fw-semibold">{{ $s->nama }}</div>
                    @if ($s->keterangan)<div class="text-muted-2 small">{{ $s->keterangan }}</div>@endif
                  </td>
                  <td class="mono">{{ $s->kode }}</td>
                  <td>
                    @if ($s->jenisSurat->isEmpty())
                      <span class="text-soft">-</span>
                    @else
                      <span class="badge-soft is-moved" title="{{ $s->jenisSurat->pluck('nama')->implode(', ') }}">{{ $s->jenisSurat->count() }} jenis surat</span>
                    @endif
                  </td>
                  <td><span class="badge-soft {{ $s->wajib ? 'is-active' : 'is-inactive' }}">{{ $s->wajib ? 'Wajib' : 'Opsional' }}</span></td>
                  <td><span class="badge-soft {{ $s->aktif ? 'is-active' : 'is-inactive' }}">{{ $s->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                  <td class="text-end">
                    <div class="row-actions">
                      <button type="button" class="btn btn-ghost" title="Ubah" aria-label="Ubah persyaratan {{ $s->nama }}"
                              data-bs-toggle="modal" data-bs-target="#persyaratanModal" data-mode="ubah" data-syarat='@json($data)'><i class="bi bi-pencil text-warning"></i></button>
                      <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus persyaratan {{ $s->nama }}"
                              data-bs-toggle="modal" data-bs-target="#deletePersyaratanModal"
                              data-action="{{ route('persyaratan-surat.destroy', $s) }}" data-nama="{{ $s->nama }}"><i class="bi bi-trash text-danger"></i></button>
                    </div>
                  </td>
                </tr>
                @empty
                <tr><td colspan="7">
                  <div class="empty-state"><i class="bi bi-file-earmark-x"></i><p>Belum ada persyaratan. Tambahkan yang pertama.</p></div>
                </td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
@endsection

@push('modals')
  <!-- Tambah / Ubah Persyaratan (satu modal, diisi JS dari data-syarat) -->
  <div class="modal fade" id="persyaratanModal" tabindex="-1" aria-labelledby="persyaratanLabel" aria-hidden="true"
       data-store="{{ route('persyaratan-surat.store') }}" data-kode-baru="{{ $kodeBerikutnya }}"
       @if ($modeLama) data-buka-ulang="{{ $modeLama }}" @endif>
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="persyaratanLabel">
            <i class="bi bi-file-earmark-plus text-success"></i> <span>Tambah Persyaratan</span>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form method="post" action="{{ $actionLama }}" novalidate id="persyaratanForm">
          @csrf
          <input type="hidden" name="_method" value="{{ $modeLama === 'ubah' ? 'PUT' : 'POST' }}" />
          <input type="hidden" name="form_mode" value="{{ $modeLama ?? 'tambah' }}" />
          <input type="hidden" name="syarat_id" value="{{ old('syarat_id') }}" />
          <div class="modal-body">
            <div class="row g-3 mb-3">
              <div class="col-8">
                <label class="form-label req" for="amNama">Nama Persyaratan</label>
                <input type="text" class="form-control @error('nama') is-invalid @enderror" id="amNama" name="nama" value="{{ old('nama') }}"
                       placeholder="mis. Fotokopi KTP Pemohon" maxlength="150" required />
                <x-ferr for="nama" pesan="Nama persyaratan wajib diisi." />
              </div>
              <div class="col-4">
                <label class="form-label req" for="amKode">Kode</label>
                <input type="text" class="form-control mono @error('kode') is-invalid @enderror" id="amKode" name="kode" value="{{ old('kode', $kodeBerikutnya) }}"
                       placeholder="PS-09" maxlength="20" required />
                <x-ferr for="kode" pesan="Kode wajib diisi." />
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label" for="amKeterangan">Keterangan</label>
              <textarea class="form-control" id="amKeterangan" name="keterangan" rows="2" maxlength="255"
                        placeholder="Deskripsi singkat persyaratan (opsional).">{{ old('keterangan') }}</textarea>
            </div>
            <div class="mb-3">
              <label class="form-label req d-block">Sifat</label>
              <div class="segmented" role="radiogroup" aria-label="Sifat persyaratan">
                <input type="radio" name="wajib" id="amWajib" value="1" @checked(old('wajib', '1') === '1') />
                <label for="amWajib"><i class="bi bi-exclamation-circle"></i> Wajib</label>
                <input type="radio" name="wajib" id="amOpsional" value="0" @checked(old('wajib') === '0') />
                <label for="amOpsional"><i class="bi bi-circle"></i> Opsional</label>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label" for="amStAktif">Status</label>
              <div class="segmented" role="radiogroup" aria-label="Status persyaratan">
                <input type="radio" name="status" id="amStAktif" value="Aktif" @checked(old('status', 'Aktif') === 'Aktif') />
                <label for="amStAktif"><i class="bi bi-check-circle"></i> Aktif</label>
                <input type="radio" name="status" id="amStNonaktif" value="Nonaktif" @checked(old('status') === 'Nonaktif') />
                <label for="amStNonaktif"><i class="bi bi-slash-circle"></i> Nonaktif</label>
              </div>
            </div>
            <div class="mb-1">
              <label class="form-label d-block">Digunakan untuk Jenis Surat</label>
              @php $terpilih = array_map('intval', old('jenis_surat', [])); @endphp
              <div class="row g-2">
                @foreach ($jenisList->chunk((int) ceil(max(1, $jenisList->count()) / 2)) as $kolom)
                  <div class="col-6">
                    @foreach ($kolom as $j)
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="jenis_surat[]" value="{{ $j->id }}" id="amJs{{ $j->id }}" @checked(in_array($j->id, $terpilih, true)) />
                        <label class="form-check-label small" for="amJs{{ $j->id }}">{{ $j->nama }}@if (! $j->aktif) <span class="text-soft">(nonaktif)</span>@endif</label>
                      </div>
                    @endforeach
                  </div>
                @endforeach
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Persyaratan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Hapus Persyaratan -->
  <div class="modal fade" id="deletePersyaratanModal" tabindex="-1" aria-labelledby="deletePersyaratanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1" id="deletePersyaratanLabel">Hapus Persyaratan?</h5>
          <p class="text-muted-2 mb-4" id="deleteNama">Persyaratan akan dihapus dari semua jenis surat.</p>
          <form method="post" action="#" id="deleteForm" class="d-flex gap-2 justify-content-center">
            @csrf @method('DELETE')
            <button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-danger px-4"><i class="bi bi-trash"></i> Hapus</button>
          </form>
        </div>
      </div>
    </div>
  </div>
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/surat-persyaratan.js') }}?v={{ filemtime(public_path('assets/js/surat-persyaratan.js')) }}"></script>
@endpush
