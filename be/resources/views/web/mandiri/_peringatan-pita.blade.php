{{-- Pita peringatan dini di seluruh halaman akun warga. $p = PeringatanWarga paling genting. --}}
<a class="bm-pita bm-tk--{{ $p->tingkat }}" href="{{ route('web.mandiri.cuaca') }}" role="alert">
  <i class="bi {{ \App\Services\BmkgService::jenis($p->jenis)['ikon'] }}" aria-hidden="true"></i>
  <span><strong>{{ \App\Models\PeringatanWarga::TINGKAT[$p->tingkat] ?? 'Peringatan' }}: {{ $p->judul }}</strong>
    <small>Sampai {{ $p->berakhir_pada->translatedFormat('d F H.i') }} WIB{{ $lainnya > 0 ? " · {$lainnya} peringatan lain" : '' }}</small></span>
  <i class="bi bi-chevron-right" aria-hidden="true"></i>
</a>
