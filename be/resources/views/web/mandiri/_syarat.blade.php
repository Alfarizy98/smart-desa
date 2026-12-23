@if ($syarat->isNotEmpty())
  <div class="ws-syarat mb-4">
    <strong>Dokumen yang perlu disiapkan:</strong>
    <ul>@foreach ($syarat as $s)<li>{{ $s->nama }}@if (! $s->wajib) (opsional)@endif</li>@endforeach</ul>
    <p class="mt-2 mb-0 text-muted">Tidak perlu diunggah. Petugas menghubungi Anda bila perlu melihatnya.</p>
  </div>
@endif
