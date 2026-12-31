@extends('layouts.app')

@section('title', 'Smart Desa — Akun Warga')

@php
  use App\Models\WargaAkun;
  $bolehUbah = auth()->user()?->can('warga_akun.ubah');
  // status sekarang => [status tujuan, label tombol, perlu konfirmasi]; Menunggu Verifikasi punya tombol sendiri
  $aksi = [
      WargaAkun::AKTIF => [WargaAkun::DIBLOKIR, 'Blokir', 'Warga langsung keluar dan tidak bisa masuk.'],
      WargaAkun::DIBLOKIR => [WargaAkun::AKTIF, 'Buka blokir', null],
  ];
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Akun <span>Warga</span></h1>
            <p>Periksa pendaftar yang datanya tidak cocok{{ $lewatPetugas ? ', dan teruskan kode OTP hanya setelah identitas pemintanya dipastikan' : '' }}.</p>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        @if ($errors->any())
          <div class="alert alert-danger d-flex align-items-center gap-2" role="alert"><i class="bi bi-exclamation-triangle-fill"></i> {{ $errors->first() }}</div>
        @endif

        <div class="row g-3 mb-4">
          @foreach (WargaAkun::STATUS as $status => [$badge, $ikon, $tint])
            <div class="col-6 col-md-3">
              <a class="stat-chip text-reset text-decoration-none" href="{{ route('warga-akun.index', ['status' => $status]) }}">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div><div class="stat-chip__value">{{ $stats[$status] }}</div><div class="stat-chip__label">{{ $status }}</div></div>
              </a>
            </div>
          @endforeach
        </div>

        @include('warga-akun._pengajuan-data')

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('warga-akun.index') }}" role="search">
                @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}" />@endif
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama atau NIK…" aria-label="Cari akun warga" />
              </form>
              @if (request()->hasAny(['q', 'status']))<a class="btn btn-ghost btn-sm" href="{{ route('warga-akun.index') }}">Tampilkan semua</a>@endif
            </div>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead><tr><th scope="col">Warga</th><th scope="col">Status</th>@if ($bolehUbah && $lewatPetugas)<th scope="col">Kode OTP</th>@endif<th scope="col">Masuk terakhir</th>@if ($bolehUbah)<th scope="col">Aksi</th>@endif</tr></thead>
              <tbody>
                @forelse ($akun as $a)
                  <tr>
                    <td>@include('warga-akun._identitas')</td>
                    <td><span class="badge-soft {{ WargaAkun::STATUS[$a->status][0] }}">{{ $a->status }}</span>
                      @unless ($a->terdaftar())<div class="text-muted-2 small mt-1">Belum memasukkan OTP</div>@endunless
                      @if ($a->status === WargaAkun::MENUNGGU && $a->terdaftar())<div class="text-muted-2 small mt-1">{{ $a->verifikasi_diajukan_at ? 'Mengajukan verifikasi '.$a->verifikasi_diajukan_at->translatedFormat('d M Y H:i') : 'Belum mengajukan verifikasi' }}</div>@endif
                      @if ($a->alasan_tolak)<div class="text-muted-2 small mt-1">{{ $a->alasan_tolak }}</div>@endif</td>
                    @if ($bolehUbah && $lewatPetugas)<td>@include('warga-akun._kode')</td>@endif
                    <td class="text-muted-2 text-nowrap">{{ $a->login_terakhir?->translatedFormat('d M Y H:i') ?? 'Belum pernah' }}</td>
                    @if ($bolehUbah)
                      <td>
                        @if ($a->status === WargaAkun::MENUNGGU && $a->terdaftar())
                          <div class="d-flex gap-1">
                            <form method="post" action="{{ route('warga-akun.status', $a) }}" data-confirm="Setujui akun ini?" data-pesan="Pastikan KTP dan KK sudah dicocokkan.">
                              @csrf @method('PUT')
                              <input type="hidden" name="status" value="{{ WargaAkun::AKTIF }}" />
                              <button type="submit" class="btn btn-primary btn-sm">Setujui</button>
                            </form>
                            <button type="button" class="btn btn-ghost btn-sm text-danger" data-bs-toggle="modal" data-bs-target="#tolakModal" data-action="{{ route('warga-akun.status', $a) }}" data-nama="{{ $a->nama }}">Tolak</button>
                          </div>
                        @endif
                        @isset($aksi[$a->status])
                          @php [$ke, $label, $tanya] = $aksi[$a->status]; @endphp
                          <form method="post" action="{{ route('warga-akun.status', $a) }}" @if ($tanya) data-confirm="Blokir akun ini?" data-pesan="{{ $tanya }}" data-danger @endif>
                            @csrf @method('PUT')
                            <input type="hidden" name="status" value="{{ $ke }}" />
                            <button type="submit" class="btn btn-ghost btn-sm {{ $tanya ? 'text-danger' : '' }}">{{ $label }}</button>
                          </form>
                        @endisset
                      </td>
                    @endif
                  </tr>
                @empty
                  <tr><td colspan="5"><div class="empty-state"><i class="bi bi-person-badge"></i><p>{{ request()->hasAny(['q', 'status']) ? 'Tidak ada akun yang cocok.' : 'Belum ada warga yang mendaftar Layanan Mandiri.' }}</p></div></td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          @if ($akun->hasPages())<div class="table-foot"><nav aria-label="Navigasi halaman">{{ $akun->onEachSide(1)->links('pagination::bootstrap-5') }}</nav></div>@endif
        </div>
@endsection

@push('modals')
  <div class="modal fade" id="tolakModal" tabindex="-1" aria-labelledby="tolakLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" method="post" id="tolakForm">
        @csrf @method('PUT')
        <input type="hidden" name="status" value="{{ WargaAkun::DITOLAK }}" />
        <div class="modal-header">
          <h5 class="modal-title" id="tolakLabel">Tolak pendaftaran <span id="tolakNama"></span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <label class="form-label req" for="tolakAlasan">Alasan</label>
          <textarea class="form-control" id="tolakAlasan" name="alasan" rows="3" maxlength="255" required placeholder="mis. Nama di KTP berbeda dengan pemilik NIK"></textarea>
          <div class="form-hint">Alasan ini ditampilkan ke warga. Warga boleh mendaftar ulang.</div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger">Tolak</button>
        </div>
      </form>
    </div>
  </div>
@endpush

@push('scripts')
  <script @nonce>
    document.querySelectorAll('form[data-confirm]').forEach((f) => f.addEventListener('submit', async (e) => {
      e.preventDefault();
      const bahaya = 'danger' in f.dataset;
      const ok = await window.SD.confirm({
        title: f.dataset.confirm, message: f.dataset.pesan, confirmText: f.querySelector('[type=submit]').textContent.trim(),
        icon: bahaya ? 'bi-slash-circle' : 'bi-check-circle', tint: bahaya ? 'tint-rose' : 'tint-green',
      });
      if (ok) f.submit();
    }));
    document.getElementById('tolakModal')?.addEventListener('show.bs.modal', (e) => {
      document.getElementById('tolakForm').action = e.relatedTarget.dataset.action;
      document.getElementById('tolakNama').textContent = e.relatedTarget.dataset.nama;
      document.getElementById('tolakAlasan').value = '';
    });
  </script>
@endpush
