{{--
  Miniatur web desa untuk kartu tema & pratinjau langsung penyesuaian.
  Warna/font/radius lewat variabel CSS → bisa diubah JS (data-mock) tanpa render ulang.
  $nilai = ['warna' => [...], 'font' => [...], 'radius' => n], $tema = objek Tema (untuk petunjuk miniatur)
--}}
@php
  $w = $nilai['warna'];
  $gaya = "--m-u: {$w['utama']}; --m-u2: {$w['utama_2']}; --m-g: {$w['gelap']}; --m-a: {$w['aksen']}; --m-l: {$w['latar']}; --m-r: {$nilai['radius']}px; --m-fi: '{$nilai['font']['isi']}'; --m-fj: '{$nilai['font']['judul']}';";
@endphp
<div class="tm-mock {{ isset($tema) ? $tema->kelasMiniatur() : '' }}" style="{{ $gaya }}" @isset($id) id="{{ $id }}" @endisset aria-hidden="true">
  <div class="tm-mock__nav"><b></b><span></span><span></span><span></span><span></span></div>
  <div class="tm-mock__hero">
    <i class="tm-mock__logo"></i>
    <strong class="tm-mock__judul">Desa Sukamaju</strong>
    <i class="tm-mock__cari"></i>
    <div class="tm-mock__pintas"><i></i><i></i><i></i><i></i><i></i></div>
  </div>
  <div class="tm-mock__isi">
    <small class="tm-mock__alis">KABAR DESA</small>
    <strong class="tm-mock__h">Berita Terbaru</strong>
    <div class="tm-mock__kartu">
      @foreach ([1, 2, 3] as $_)
        <div><i></i><span></span><span></span></div>
      @endforeach
    </div>
    <span class="tm-mock__tombol">Lihat Semua</span>
  </div>
  <div class="tm-mock__kaki"><span></span><span></span></div>
</div>
