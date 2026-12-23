{{-- Kerangka halaman Layanan Mandiri. $tahap + $langkahnya = indikator langkah; $lebar = true (katalog) / 'dasbor'.
     Warga yang sedang masuk melihatnya di dalam panel bersidebar; tamu di dalam situs publik. --}}
@extends(\Illuminate\Support\Facades\Auth::guard('warga')->user()?->bisaMasuk() ? 'web.mandiri._panel' : 'layouts.web')

@push('meta')<meta name="robots" content="noindex" />@endpush

@section('content')
  <div @class(['container' => ! \Illuminate\Support\Facades\Auth::guard('warga')->check()])>
    <div @class(['ws-akun', 'ws-akun--lebar' => isset($lebar), 'ws-akun--dasbor' => ($lebar ?? null) === 'dasbor'])>
      @isset($tahap)
        <ol class="ws-tahap" aria-label="Langkah">
          @foreach ($langkahnya ?? ['NIK', 'Data diri', 'Kode OTP'] as $i => $nama)
            <li @class(['is-lewat' => $i + 1 < $tahap, 'is-kini' => $i + 1 === $tahap]) @if ($i + 1 === $tahap) aria-current="step" @endif>{{ $i + 1 }}. {{ $nama }}</li>
          @endforeach
        </ol>
      @endisset
      @if (session('sukses'))<div class="alert alert-success" role="status">{{ session('sukses') }}</div>@endif
      @if (session('gagal'))<div class="alert alert-danger" role="alert">{{ session('gagal') }}</div>@endif
      @yield('isi')
    </div>
  </div>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/web-layanan.js') }}?v={{ filemtime(public_path('assets/js/web-layanan.js')) }}"></script>
@endpush
