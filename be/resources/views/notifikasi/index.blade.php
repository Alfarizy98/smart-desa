@extends('layouts.app')

@section('title', 'Notifikasi — Smart Desa')

@section('content')
        <div class="page-head">
          <div>
            <h1>Notifikasi <span>Saya</span></h1>
            <p>Pekerjaan yang menunggu tindakan Anda. Notifikasi hilang sendiri setelah statusnya diproses.</p>
          </div>
          @if ($jumlahBaru)
            <form method="post" action="{{ route('notifikasi.dibaca') }}" class="m-0">
              @csrf
              <button type="submit" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-check2-all"></i> Tandai semua dibaca</button>
            </form>
          @endif
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Saring jenis notifikasi">
          <a href="{{ route('notifikasi.index') }}" class="btn btn-sm {{ $jenis ? 'btn-ghost' : 'btn-primary' }}">
            Semua <span class="ms-1 opacity-75">{{ $jumlahPerJenis->sum() }}</span>
          </a>
          @foreach ($jumlahPerJenis as $nama => $n)
            <a href="{{ route('notifikasi.index', ['jenis' => $nama]) }}" class="btn btn-sm {{ $jenis === $nama ? 'btn-primary' : 'btn-ghost' }}">
              {{ $nama }} <span class="ms-1 opacity-75">{{ $n }}</span>
            </a>
          @endforeach
        </div>

        <div class="card">
          <div class="card-body p-2">
            @forelse ($rows as $n)
              <a href="{{ $n['url'] }}" class="notif text-decoration-none">
                <span class="notif__icon {{ $n['tint'] }}"><i class="bi {{ $n['ikon'] }}"></i></span>
                <div class="notif__body flex-grow-1">
                  <p>{{ $n['teks'] }}</p>
                  <small>
                    {{ $n['jenis'] }} · {{ $n['waktu']?->translatedFormat('d M Y H:i') }}
                    ({{ \App\Support\Notifikasi::relatif($n['waktu']) }})
                  </small>
                </div>
                @if ($n['baru'])
                  <span class="badge-soft is-active align-self-center">Baru</span>
                @endif
              </a>
            @empty
              <div class="text-center text-muted-2 py-5">
                <i class="bi bi-check2-circle d-block fs-1 mb-2"></i>
                Tidak ada pekerjaan tertunda. Semua sudah ditangani.
              </div>
            @endforelse
          </div>
        </div>
@endsection
