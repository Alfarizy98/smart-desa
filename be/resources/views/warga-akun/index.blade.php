@extends('layouts.app')

@section('title', 'Smart Desa — Akun Warga')

@php
  use App\Models\WargaAkun;
  $bolehUbah = auth()->user()?->can('warga_akun.ubah');
  // status sekarang => [status tujuan, label tombol, perlu konfirmasi]
  $aksi = [
      WargaAkun::MENUNGGU => [WargaAkun::DITOLAK, 'Tolak', 'Tolak pendaftaran ini? Warga boleh mendaftar lagi.'],
      WargaAkun::AKTIF => [WargaAkun::DIBLOKIR, 'Blokir', 'Blokir akun ini? Warga langsung keluar dan tidak bisa masuk.'],
      WargaAkun::DIBLOKIR => [WargaAkun::AKTIF, 'Buka blokir', null],
  ];
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Akun <span>Warga</span></h1>
            <p>Akun Layanan Mandiri. Berikan kode OTP hanya setelah identitas pemintanya dipastikan.</p>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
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
              <thead><tr><th scope="col">Warga</th><th scope="col">Status</th>@if ($bolehUbah)<th scope="col">Kode OTP</th>@endif<th scope="col">Masuk terakhir</th>@if ($bolehUbah)<th scope="col">Aksi</th>@endif</tr></thead>
              <tbody>
                @forelse ($akun as $a)
                  <tr>
                    <td>@include('warga-akun._identitas')</td>
                    <td><span class="badge-soft {{ WargaAkun::STATUS[$a->status][0] }}">{{ $a->status }}</span>
                      @if ($a->status === WargaAkun::AKTIF && $a->pinTerkunci())<div class="text-danger small mt-1">Terkunci: salah PIN {{ WargaAkun::MAKS_PIN_GAGAL }}×</div>@endif</td>
                    @if ($bolehUbah)<td>@include('warga-akun._kode')</td>@endif
                    <td class="text-muted-2 text-nowrap">{{ $a->login_terakhir?->translatedFormat('d M Y H:i') ?? 'Belum pernah' }}</td>
                    @if ($bolehUbah)
                      <td>
                        @isset($aksi[$a->status])
                          @php [$ke, $label, $tanya] = $aksi[$a->status]; @endphp
                          <form method="post" action="{{ route('warga-akun.status', $a) }}" @if ($tanya) onsubmit="return confirm(@js($tanya))" @endif>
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
