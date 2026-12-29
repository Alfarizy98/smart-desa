{{-- Tab Pengaturan TTE di Pengaturan Umum Surat --}}
@php
  $maskNik = fn (?string $n) => $n ? substr($n, 0, 6).'••••••'.substr($n, -4) : '';
@endphp
<div class="card-body">
  <form method="post" action="{{ route('pengaturan-surat.update') }}" class="border rounded p-3 mb-4">
    @csrf @method('PUT')
    <input type="hidden" name="bagian" value="tte" />
    <input type="hidden" name="tte_aktif" value="0" />
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
      <div class="form-check form-switch m-0">
        <input class="form-check-input" type="checkbox" role="switch" id="tteAktif" name="tte_aktif" value="1" @checked($pengaturan->tte_aktif) onchange="this.form.submit()" />
        <label class="form-check-label fw-semibold" for="tteAktif">Aktifkan TTE Web Desa</label>
        <div class="form-hint mt-1">Surat dapat ditandatangani elektronik dari halaman Arsip Layanan: QR verifikasi + tanda tangan digital desa, wajib passphrase TTE pejabat. Surat yang sudah ber-TTE tetap bisa diverifikasi meski fitur dinonaktifkan.</div>
      </div>
      <span class="badge-soft {{ $pengaturan->tte_aktif ? 'is-active' : 'is-inactive' }}">{{ $pengaturan->tte_aktif ? 'Aktif' : 'Nonaktif' }}</span>
    </div>
    <noscript><button class="btn btn-primary btn-sm mt-2" type="submit">Simpan</button></noscript>
  </form>

  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
    <h3 class="h6 fw-semibold m-0"><i class="bi bi-person-badge text-success me-1"></i> Pejabat Penanda Tangan</h3>
    <span class="small text-muted-2">{{ $jumlahTte }} surat ber-TTE sah · <a href="{{ route('web.verifikasi') }}" target="_blank" rel="noopener">Halaman verifikasi publik <i class="bi bi-box-arrow-up-right"></i></a></span>
  </div>
  <p class="small text-muted-2">Penanda tangan TTE adalah <strong>Kepala Desa</strong> dan <strong>Sekretaris Desa</strong> yang sedang menjabat (sesuai data Pemerintah Desa). Passphrase TTE dimasukkan setiap kali menandatangani, untuk TTE Web Desa maupun BSrE. Pejabat yang memiliki sertifikat elektronik BSrE-BSSN dapat didaftarkan NIK-nya agar bisa memakai TTE tersertifikasi BSrE.</p>
  <div class="table-wrap border rounded">
    <table class="table align-middle mb-0">
      <thead><tr><th scope="col">Pejabat</th><th scope="col">Passphrase TTE</th><th scope="col">TTE BSrE</th><th scope="col" class="text-end">Aksi</th></tr></thead>
      <tbody>
        @forelse ($pejabat as $p)
          @php $a = $aturTte[$p->id] ?? null; @endphp
          <tr>
            <td><span class="fw-semibold d-block">{{ $p->nama_lengkap }}</span><small class="text-muted-2">{{ $p->jabatan?->nama ?? '—' }}</small></td>
            <td>
              @if ($a?->terkunci())
                <span class="badge-soft is-inactive"><i class="bi bi-lock-fill"></i> Terkunci</span><small class="d-block text-muted-2">s.d. {{ $a->terkunci_sampai->format('H:i') }}</small>
              @elseif ($a?->wajib_ganti)
                <span class="badge-soft is-pending">Wajib diganti</span><small class="d-block text-muted-2">masih PIN lama</small>
              @elseif ($a?->punyaPin())
                <span class="badge-soft is-active"><i class="bi bi-check2"></i> Aktif</span><small class="d-block text-muted-2">diubah {{ $a->pin_diubah_pada?->translatedFormat('d M Y') }}</small>
              @else
                <span class="badge-soft is-pending">Belum diatur</span>
              @endif
            </td>
            <td>
              @if ($a?->bisaBsre())
                <span class="badge-soft is-info"><i class="bi bi-patch-check"></i> Terdaftar</span><small class="d-block text-muted-2 mono">{{ $maskNik($a->bsre_nik) }}</small>
              @else
                <span class="text-muted-2 small">Tidak</span>
              @endif
            </td>
            <td class="text-end text-nowrap">
              @can('surat_pengaturan.ubah')
                <button type="button" class="btn btn-sm btn-soft" data-bs-toggle="modal" data-bs-target="#pinModal"
                        data-action="{{ route('pengaturan-surat.tte.pin', $p) }}" data-nama="{{ $p->nama_lengkap }}" data-punya="{{ $a?->punyaPin() ? 1 : 0 }}"><i class="bi bi-key"></i> {{ $a?->punyaPin() ? 'Ganti Passphrase' : 'Atur Passphrase' }}</button>
                <button type="button" class="btn btn-sm btn-ghost" data-bs-toggle="modal" data-bs-target="#bsreModal"
                        data-action="{{ route('pengaturan-surat.tte.bsre', $p) }}" data-nama="{{ $p->nama_lengkap }}" data-nik="{{ $a?->bsre_nik ?? $p->nik }}" data-aktif="{{ $a?->bsre_aktif ? 1 : 0 }}"><i class="bi bi-patch-check"></i> BSrE</button>
              @endcan
            </td>
          </tr>
        @empty
          <tr><td colspan="4" class="text-center text-muted-2 py-4">Jabatan Kepala Desa dan Sekretaris Desa belum terisi di <a href="{{ route('pemerintah-desa.index') }}">Pemerintah Desa</a>.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="row g-3 mt-1">
    <div class="col-lg-6">
      <div class="border rounded p-3 h-100 small">
        <div class="fw-semibold mb-1"><i class="bi bi-patch-check text-primary me-1"></i> Layanan BSrE</div>
        @if ($bsreSiap)
          <span class="badge-soft is-active"><i class="bi bi-plug"></i> Terhubung</span>
        @else
          <span class="badge-soft is-pending"><i class="bi bi-plug"></i> Belum dikonfigurasi</span>
          <p class="text-muted-2 mt-2 mb-0">Isi <span class="mono">BSRE_URL</span>, <span class="mono">BSRE_USERNAME</span>, dan <span class="mono">BSRE_PASSWORD</span> di berkas <span class="mono">.env</span> server sesuai akses esign-client dari Pemda/Diskominfo. Passphrase sertifikat tidak pernah disimpan aplikasi.</p>
        @endif
      </div>
    </div>
    <div class="col-lg-6">
      <div class="border rounded p-3 h-100 small">
        <div class="fw-semibold mb-1"><i class="bi bi-braces text-success me-1"></i> Letak QR di surat</div>
        <p class="text-muted-2 mb-1">Sisipkan kode isian <code>[qr_tte]</code>, <code>[kode_tte]</code>, atau <code>[keterangan_tte]</code> di template surat (mis. di blok tanda tangan). Bila template tidak memuat <code>[qr_tte]</code>, kotak QR verifikasi ditambahkan otomatis di akhir surat.</p>
        <div class="text-muted-2">Sidik kunci publik desa: <span class="mono text-break">{{ $sidikKunci() }}</span></div>
      </div>
    </div>
  </div>
</div>
