@extends('web.mandiri._tata', ['tahap' => 4, 'langkahnya' => ['Pemohon', 'Data surat', 'Tinjau', 'Kirim']])

@section('title', 'Pengajuan Terkirim')

@section('isi')
  <h1>Pengajuan terkirim</h1>
  <p class="ws-akun__ket">{{ $p->nama_surat }} atas nama {{ $p->nama_pemohon }}</p>
  <div class="ws-tiket mb-4">
    <div><small>Nomor pengajuan</small><strong>{{ $p->no_antrean }}</strong></div>
    <div><small>Status</small><span class="ws-status is-{{ \Illuminate\Support\Str::slug($p->status_warga) }}">{{ $p->status_warga }}</span></div>
  </div>
  @php $syarat = $p->jenisSurat?->syarat()->where('aktif', true)->get(); @endphp
  @if ($syarat?->isNotEmpty())
    <div class="ws-syarat mb-4"><strong>Dibawa saat mengambil surat:</strong><ul>@foreach ($syarat as $s)<li>{{ $s->nama }}@if (! $s->wajib) (opsional)@endif</li>@endforeach</ul></div>
  @endif
  <a class="ws-btn ws-btn--primary w-100" href="{{ route('web.mandiri.beranda') }}">Ke Dashboard</a>
@endsection
