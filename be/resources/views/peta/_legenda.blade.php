{{-- Legenda peta desa: centang = tampil (peta-desa.js membaca [data-pd-lapisan]). $lapisan dari PetaDesa::data(). --}}
<aside class="pd-legenda" aria-label="Legenda peta">
  <div class="pd-legenda__judul">Lapisan Peta</div>
  @forelse ($lapisan as $l)
    <label class="pd-legenda__item">
      <input type="checkbox" data-pd-lapisan="{{ $l['id'] }}" checked />
      <span class="pd-legenda__simbol {{ $l['jenis'] === 'titik' ? '' : 'pd-legenda__simbol--'.$l['jenis'] }}" style="--pd-warna: {{ $l['warna'] }}">@if ($l['jenis'] === 'titik')<i class="bi bi-{{ $l['ikon'] }}" aria-hidden="true"></i>@endif</span>
      <span class="pd-legenda__nama">{{ $l['nama'] }}</span>
      <span class="pd-legenda__n">{{ $l['jumlah'] }}</span>
    </label>
  @empty
    <p class="small text-muted mb-0">Belum ada objek di peta.</p>
  @endforelse
</aside>
