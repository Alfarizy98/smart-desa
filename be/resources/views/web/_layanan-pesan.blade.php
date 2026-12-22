{{-- Pesan gagal di atas form layanan (kesalahan sistem, batas percobaan, atau ringkasan validasi) --}}
@if (session('gagal'))
  <div class="alert alert-danger" role="alert">{{ session('gagal') }}</div>
@elseif ($errors->has('situs_web'))
  <div class="alert alert-danger" role="alert">{{ $errors->first('situs_web') }}</div>
@elseif ($errors->any())
  <div class="alert alert-danger" role="alert">Belum terkirim. Periksa isian yang ditandai merah.</div>
@endif
