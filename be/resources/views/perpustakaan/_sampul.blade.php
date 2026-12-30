{{-- Sampul buku; tanpa gambar → sampul berjudul. $b = PerpustakaanBuku. --}}
<span class="pp-sampul {{ $kelas ?? '' }}">
  @if ($b->sampul_url)
    <img src="{{ $b->sampul_url }}" alt="" loading="lazy" />
  @else
    <span class="pp-sampul__teks" aria-hidden="true"><i class="bi bi-book"></i><span>{{ \Illuminate\Support\Str::limit($b->judul, 60) }}</span></span>
  @endif
</span>
