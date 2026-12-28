{{-- Tab Kode Isian di Pengaturan Umum Surat: kode kustom (CRUD lewat KodeIsianController) + rujukan kode sistem --}}
@php
  $sumber = ['penduduk' => \App\Models\KodeIsian::SUMBER_PENDUDUK, 'desa' => \App\Models\KodeIsian::SUMBER_DESA];
  $tipeBadge = ['penduduk' => 'is-active', 'desa' => 'is-inactive', 'manual' => 'is-pending'];
  $jmlDipakai = fn (string $kode) => count($dipakai[$kode] ?? []);
  $judulDipakai = fn (string $kode) => implode(', ', $dipakai[$kode] ?? []);
@endphp
<div class="card-body">
        <p class="small text-muted-2">Kode <span class="mono">[kode]</span> di template surat diganti data nyata saat surat dicetak. Tambahkan kode sendiri bila kode bawaan belum mencukupi.</p>
        <!-- ===== MINI STATS ===== -->
        <div class="row g-3 mb-4">
          <div class="col-6 col-lg-4">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-blue"><i class="bi bi-lock-fill"></i></span>
              <div><div class="stat-chip__value">{{ $statsKode['sistem'] }}</div><div class="stat-chip__label">Kode Sistem</div></div>
            </div>
          </div>
          <div class="col-6 col-lg-4">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-green"><i class="bi bi-braces"></i></span>
              <div><div class="stat-chip__value">{{ $statsKode['kustom'] }}</div><div class="stat-chip__label">Kode Kustom</div></div>
            </div>
          </div>
          <div class="col-6 col-lg-4">
            <div class="stat-chip">
              <span class="stat-chip__icon tint-amber"><i class="bi bi-keyboard"></i></span>
              <div><div class="stat-chip__value">{{ $statsKode['manual'] }}</div><div class="stat-chip__label">Isian Manual</div></div>
            </div>
          </div>
        </div>

        <!-- ===== KODE KUSTOM ===== -->
        <div class="border rounded mb-4">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="d-flex flex-wrap gap-2 align-items-center flex-grow-1" method="get" action="{{ route('pengaturan-surat.edit') }}" role="search">
                <input type="hidden" name="tab" value="kode-isian" />
                <div class="search-inline" style="min-width:240px">
                  <i class="bi bi-search" aria-hidden="true"></i>
                  <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari kode atau keterangan…" aria-label="Cari kode isian" />
                </div>
                <div style="width:200px">
                <select class="form-select" name="tipe" aria-label="Filter tipe" data-search="false" onchange="this.form.submit()">
                  <option value="">Semua tipe</option>
                  @foreach ($tipeKode as $k => $label)
                    <option value="{{ $k }}" @selected(request('tipe') === $k)>{{ $label }}</option>
                  @endforeach
                </select>
                </div>
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small">{{ $kustom->count() }} kode kustom</span>
                <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="modal" data-bs-target="#addKodeModal"><i class="bi bi-plus-lg"></i> Tambah Kode</button>
              </div>
            </div>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">Aksi</th>
                  <th scope="col">Kode</th>
                  <th scope="col">Keterangan</th>
                  <th scope="col">Tipe</th>
                  <th scope="col">Sumber Data</th>
                  <th scope="col">Dipakai</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($kustom as $k)
                  <tr data-kode="{{ $k->kode }}">
                    <td class="text-nowrap">
                      <div class="row-actions">
                        <button class="btn btn-ghost" type="button" title="Ubah" aria-label="Ubah [{{ $k->kode }}]"
                                data-bs-toggle="modal" data-bs-target="#editKodeModal"
                                data-action="{{ route('kode-isian.update', $k) }}"
                                data-kode-isian="{{ json_encode(['id' => $k->id, 'kode' => $k->kode, 'keterangan' => $k->keterangan, 'tipe' => $k->tipe, 'sumber_field' => $k->sumber_field, 'jenis_input' => $k->jenis_input, 'pilihan' => $k->pilihan, 'petunjuk' => $k->petunjuk]) }}"><i class="bi bi-pencil text-warning"></i></button>
                        <button class="btn btn-ghost" type="button" title="Hapus" aria-label="Hapus [{{ $k->kode }}]"
                                data-bs-toggle="modal" data-bs-target="#deleteKodeModal"
                                data-action="{{ route('kode-isian.destroy', $k) }}" data-nama="[{{ $k->kode }}]"
                                data-dipakai="{{ $jmlDipakai($k->kode) }}"><i class="bi bi-trash text-danger"></i></button>
                      </div>
                    </td>
                    <td class="mono fw-semibold">[{{ $k->kode }}]</td>
                    <td>{{ $k->keterangan }}</td>
                    <td class="text-nowrap"><span class="badge-soft {{ $tipeBadge[$k->tipe] ?? '' }}">{{ $k->tipe_label }}</span></td>
                    <td class="text-muted-2 small">{{ $k->sumber_label ?? 'Diisi warga/operator · '.(\App\Models\KodeIsian::INPUT[$k->jenis_input] ?? 'Teks singkat') }}</td>
                    <td class="small" @if ($jmlDipakai($k->kode)) title="{{ $judulDipakai($k->kode) }}" @endif>
                      {{ $jmlDipakai($k->kode) ? $jmlDipakai($k->kode).' template' : '—' }}
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="6">
                    <div class="empty-state"><i class="bi bi-braces"></i><p>Belum ada kode isian kustom{{ request()->hasAny(['q', 'tipe']) ? ' yang cocok dengan filter' : '' }}.</p></div>
                  </td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

        <!-- ===== KODE SISTEM (rujukan, hanya-baca) ===== -->
        <div class="border rounded">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-lock-fill text-success me-1"></i> Kode Bawaan Sistem</h2>
            <span class="text-muted-2 small">Selalu tersedia, tidak dapat diubah</span>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr><th scope="col">Kelompok</th><th scope="col">Kode</th><th scope="col">Keterangan</th><th scope="col">Dipakai</th></tr>
              </thead>
              <tbody>
                @foreach ($sistem as $kelompok => $daftar)
                  @foreach ($daftar as $kode => $ket)
                    <tr>
                      <td class="text-muted-2 small">{{ $loop->first ? $kelompok : '' }}</td>
                      <td class="mono">[{{ $kode }}]</td>
                      <td>{{ $ket }}</td>
                      <td class="small" @if ($jmlDipakai($kode)) title="{{ $judulDipakai($kode) }}" @endif>
                        {{ $jmlDipakai($kode) ? $jmlDipakai($kode).' template' : '—' }}
                      </td>
                    </tr>
                  @endforeach
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
</div>
