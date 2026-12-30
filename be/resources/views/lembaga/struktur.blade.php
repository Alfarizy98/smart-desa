@extends('layouts.app')

@section('title', 'Struktur ' . $lembaga->nama . ' · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  $bpd = $lembaga->isBpd();
  $kartu = fn (array $d) => view('lembaga._kartu', $d + ['kategori' => $lembaga->nama])->render();
  // Anggota di luar bidang: 4 kartu per baris, dibagi kiri–kanan poros
  $baris = $susunan['anggota']->chunk(4)->map(fn ($b) => $b->values()->split(2));
  $adaPengurus = $susunan['pengurus']->isNotEmpty() || $bpd;
  $pengurus = $susunan['pengurus']->map(fn ($a) => [$a, $a->jabatan]);
  // Sekretaris adalah unsur pimpinan BPD: tetap tampil walau belum diisi
  if ($bpd && ! $susunan['pengurus']->contains('jabatan', 'Sekretaris')) {
      $pengurus->prepend([null, 'Sekretaris']);
  }
  [$kanan, $kiri] = $pengurus->values()->partition(fn ($v, $i) => $i % 2 === 0);
@endphp

@push('styles')
  <link href="{{ asset('assets/css/sotk.css') }}?v={{ filemtime(public_path('assets/css/sotk.css')) }}" rel="stylesheet" />
  <link href="{{ asset('assets/css/bagan-lembaga.css') }}?v={{ filemtime(public_path('assets/css/bagan-lembaga.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Struktur <span>Organisasi</span></h1>
            <p>{{ $lembaga->nama }} · <span class="mono">{{ $lembaga->kode }}</span></p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('lembaga.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
            <button type="button" class="btn btn-ghost d-inline-flex align-items-center gap-2" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
            <a href="{{ route('lembaga.show', $lembaga) }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-people"></i> Kelola Anggota</a>
          </div>
        </div>

        @if ($bpd)
          <div class="alert alert-info small" role="note">
            <i class="bi bi-info-circle-fill me-1"></i> Susunan mengikuti Permendagri 110/2016: pimpinan (Ketua, Wakil Ketua, Sekretaris) dan dua bidang.
            Agar anggota masuk ke bidangnya, isi jabatannya: <strong>{{ implode(', ', \App\Models\Lembaga::JABATAN_BIDANG_BPD) }}</strong>.
          </div>
        @endif

        <div class="sotk" id="sotk">
          <div class="sotk-gulir">
            <div class="sotk-kanvas bagan-lembaga" id="baganLembaga">
              <svg id="baganGaris" class="sotk-garis" aria-hidden="true" focusable="false">
                <defs>
                  <marker id="panahBagan" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="5" markerHeight="5" orient="auto">
                    <path d="M 0 0 L 10 5 L 0 10 z" fill="#1e3a5f" />
                  </marker>
                </defs>
              </svg>

              <div class="sotk-isi">
                <div class="bl-puncak">
                  <div class="bl-puncak__mitra">
                    @if ($kades)
                      {!! $kartu(['a' => null, 'jabatan' => 'Kepala Desa', 'namaTampil' => $kades->nama_tampil, 'foto' => $kades->foto_url, 'id' => 'mitra']) !!}
                      <small>Mitra kerja (koordinasi)</small>
                    @endif
                  </div>
                  {!! $kartu(['a' => $susunan['ketua'], 'jabatan' => $bpd ? 'Ketua BPD' : 'Ketua', 'id' => 'ketua', 'utama' => true]) !!}
                  <div></div>
                </div>

                @if ($bpd || $susunan['wakil']->isNotEmpty())
                  <div class="bl-tengah">
                    @forelse ($susunan['wakil'] as $a)
                      {!! $kartu(['a' => $a, 'id' => $loop->first ? 'wakil' : 'wakil'.$a->id, 'induk' => $loop->first ? 'ketua' : 'wakil']) !!}
                    @empty
                      {!! $kartu(['a' => null, 'jabatan' => 'Wakil Ketua', 'id' => 'wakil', 'induk' => 'ketua']) !!}
                    @endforelse
                  </div>
                @endif

                @if ($adaPengurus)
                  <div class="bl-samping">
                    <div class="bl-samping__sisi bl-samping__sisi--kiri">
                      @foreach ($kiri as [$a, $j]){!! $kartu(['a' => $a, 'jabatan' => $j, 'id' => 'p-kiri'.$loop->index]) !!}@endforeach
                    </div>
                    <div class="bl-samping__sisi">
                      @foreach ($kanan as [$a, $j]){!! $kartu(['a' => $a, 'jabatan' => $j, 'id' => 'p-kanan'.$loop->index]) !!}@endforeach
                    </div>
                  </div>
                @endif

                @if ($susunan['bidang'])
                  <div class="bl-bidang">
                    @foreach ($susunan['bidang'] as $kunci => $b)
                      <div class="bl-bidang__kolom">
                        <div class="sotk-badge" data-node-id="{{ $kunci }}" data-bidang>{{ $b['judul'] }}</div>
                        {!! $kartu(['a' => $b['ketua'], 'jabatan' => 'Ketua Bidang', 'id' => $kunci.'-ketua', 'induk' => $kunci]) !!}
                        @php $atas = $kunci.'-ketua'; @endphp
                        @foreach ($b['anggota'] as $a)
                          {!! $kartu(['a' => $a, 'jabatan' => 'Anggota Bidang', 'id' => $kunci.$a->id, 'induk' => $atas]) !!}
                          @php $atas = $kunci.$a->id; @endphp
                        @endforeach
                      </div>
                    @endforeach
                  </div>
                @endif

                @if ($baris->isNotEmpty())
                  <div class="bl-tengah"><div class="sotk-badge" data-node-id="badge-anggota">{{ $bpd ? 'Anggota belum dibagi bidang' : 'Anggota' }} ({{ $susunan['anggota']->count() }})</div></div>
                  @foreach ($baris as $b)
                    <div class="bl-baris" data-baris>
                      @foreach ($b as $sisi)
                        <div class="bl-samping__sisi {{ $loop->first ? 'bl-samping__sisi--kiri' : '' }}">
                          @foreach ($sisi as $a){!! $kartu(['a' => $a, 'id' => 'ang'.$a->id]) !!}@endforeach
                        </div>
                      @endforeach
                    </div>
                  @endforeach
                @endif
              </div>
            </div>
          </div>
        </div>

        {{-- Modal detail: diisi sotk-bagan.js saat kartu diklik --}}
        @include('lembaga._detail')
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/sotk-bagan.js') }}?v={{ filemtime(public_path('assets/js/sotk-bagan.js')) }}"></script>
  <script src="{{ asset('assets/js/bagan-lembaga.js') }}?v={{ filemtime(public_path('assets/js/bagan-lembaga.js')) }}"></script>
@endpush
