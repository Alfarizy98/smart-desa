{{-- Prakiraan 3 hari (tiap 3 jam). $prakiraan = BmkgService::prakiraan(). Dipakai admin & warga. --}}
@if (empty($prakiraan['hari']))
  <p class="bm-kosong">Prakiraan cuaca belum tersedia. Pastikan kode wilayah desa benar, atau coba lagi beberapa menit lagi.</p>
@else
  <div class="bm-hari" role="tablist" aria-label="Pilih hari">
    @foreach (array_keys($prakiraan['hari']) as $tgl)
      @php $t = \Illuminate\Support\Carbon::parse($tgl); @endphp
      <button type="button" role="tab" class="bm-hari__tombol {{ $loop->first ? 'is-aktif' : '' }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-hari="{{ $tgl }}">
        {{ $t->isToday() ? 'Hari ini' : ($t->isTomorrow() ? 'Besok' : $t->translatedFormat('l')) }} <small>{{ $t->translatedFormat('d M') }}</small>
      </button>
    @endforeach
  </div>
  @foreach ($prakiraan['hari'] as $tgl => $jam)
    <ul class="bm-jam" data-hari-isi="{{ $tgl }}" @unless ($loop->first) hidden @endunless>
      @foreach ($jam as $c)
        <li class="bm-jam__kartu {{ $c['kode'] >= 63 || $c['kode'] === 17 ? 'is-waspada' : '' }}">
          <span class="bm-jam__waktu">{{ substr($c['waktu'], 11, 5) }}</span>
          <i class="bi {{ \App\Services\BmkgService::ikonCuaca($c['kode']) }}" aria-hidden="true"></i>
          <strong>{{ $c['suhu'] }}°</strong>
          <span>{{ $c['cuaca'] }}</span>
          <small><i class="bi bi-droplet" aria-hidden="true"></i> {{ $c['lembap'] }}%</small>
          <small><i class="bi bi-wind" aria-hidden="true"></i> {{ $c['angin'] }} km/j {{ $c['arah'] }}</small>
        </li>
      @endforeach
    </ul>
  @endforeach
@endif
