@extends('layouts.app')

@section('title', 'Smart Desa — Pesan Warga')

@section('content')
        <div class="page-head">
          <div>
            <h1>Pesan <span>Warga</span></h1>
            <p>Pesan yang dikirim warga lewat Layanan Mandiri. Balasan petugas tampil di menu Pesan pada dasbor warga.</p>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <div class="btn-group" role="group" aria-label="Saring pesan">
                <a href="{{ route('pesan-warga.index', array_filter(['q' => request('q')])) }}" @class(['btn btn-sm', 'btn-primary' => $filter === 'belum', 'btn-ghost' => $filter !== 'belum']) @if ($filter === 'belum') aria-current="page" @endif>Belum dibaca ({{ $jumlahBelum }})</a>
                <a href="{{ route('pesan-warga.index', array_filter(['filter' => 'semua', 'q' => request('q')])) }}" @class(['btn btn-sm', 'btn-primary' => $filter === 'semua', 'btn-ghost' => $filter !== 'semua']) @if ($filter === 'semua') aria-current="page" @endif>Semua</a>
              </div>
              <form class="search-inline" method="get" action="{{ route('pesan-warga.index') }}" role="search">
                @if ($filter === 'semua')<input type="hidden" name="filter" value="semua" />@endif
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama, NIK, atau subjek…" aria-label="Cari pesan warga" />
              </form>
            </div>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead><tr><th scope="col">Warga</th><th scope="col">Subjek</th><th scope="col">Terakhir</th><th scope="col">Status</th></tr></thead>
              <tbody>
                @forelse ($data as $u)
                  <tr @class(['fw-semibold' => $u->belum_dibaca > 0])>
                    <td>
                      <div>{{ $u->akun?->nama ?? 'Akun dihapus' }}</div>
                      @if ($u->akun)<div class="text-muted-2 small mono fw-normal">{{ $u->akun->nik }}</div>@endif
                    </td>
                    <td>
                      <a href="{{ route('pesan-warga.show', $u->id) }}">{{ $u->subjek }}</a>
                      <div class="text-muted-2 small fw-normal">{{ $u->terakhir_dari === \App\Models\Pesan::PETUGAS ? 'Petugas: ' : '' }}{{ \Illuminate\Support\Str::limit($u->terakhir_isi, 80) }}</div>
                    </td>
                    <td class="text-muted-2 text-nowrap fw-normal">{{ \Illuminate\Support\Carbon::parse($u->terakhir_at)->translatedFormat('d M Y H:i') }}</td>
                    <td>
                      @if ($u->belum_dibaca > 0)
                        <span class="badge-soft is-pending">{{ $u->belum_dibaca }} belum dibaca</span>
                      @elseif ($u->terakhir_dari === \App\Models\Pesan::WARGA)
                        <span class="badge-soft is-info">Perlu dibalas</span>
                      @else
                        <span class="badge-soft is-active">Sudah dibalas</span>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="4"><div class="empty-state"><i class="bi bi-chat-dots"></i><p>{{ request('q') ? 'Tidak ada pesan yang cocok.' : ($filter === 'belum' ? 'Semua pesan warga sudah dibaca.' : 'Belum ada pesan dari warga.') }}</p></div></td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          @if ($data->hasPages())<div class="table-foot"><nav aria-label="Navigasi halaman">{{ $data->onEachSide(1)->links('pagination::bootstrap-5') }}</nav></div>@endif
        </div>
@endsection
