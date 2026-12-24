{{-- Warga yang datanya belum ada di Data Penduduk. $pengajuanData = koleksi PengajuanData --}}
@if ($pengajuanData->isNotEmpty())
  <div class="card mb-4">
    <div class="card-header"><h2 class="h6 mb-0">Pengajuan input data (foto KK)</h2></div>
    <div class="table-wrap">
      <table class="table align-middle mb-0">
        <thead><tr><th scope="col">Warga</th><th scope="col">Dikirim</th><th scope="col">Status</th>@if ($bolehUbah)<th scope="col">Aksi</th>@endif</tr></thead>
        <tbody>
          @foreach ($pengajuanData as $pd)
            <tr>
              <td><div class="fw-semibold">{{ $pd->nama }}</div>
                <div class="text-muted-2 small">NIK <span class="mono">{{ $pd->nik }}</span> · KK <span class="mono">{{ $pd->no_kk }}</span> · {{ $pd->no_hp }}</div></td>
              <td class="text-muted-2 text-nowrap">{{ $pd->created_at->translatedFormat('d M Y H:i') }}</td>
              <td><span class="badge-soft {{ $pd->selesai_at ? 'is-active' : 'is-pending' }}">{{ $pd->selesai_at ? 'Sudah diinput' : 'Menunggu diinput' }}</span></td>
              @if ($bolehUbah)
                <td>
                  <div class="d-flex flex-wrap gap-1">
                    @if ($pd->selesai_at)
                      <a class="btn btn-primary btn-sm" href="{{ $pd->url_kabar }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-whatsapp"></i> Kabari warga</a>
                    @else
                      <a class="btn btn-ghost btn-sm" href="{{ route('warga-akun.pengajuan.foto', $pd) }}" target="_blank" rel="noopener"><i class="bi bi-image"></i> Foto KK</a>
                      <form method="post" action="{{ route('warga-akun.pengajuan.selesai', $pd) }}" data-confirm="Data sudah diinput?" data-pesan="Foto KK akan dihapus.">
                        @csrf @method('PUT')
                        <button type="submit" class="btn btn-primary btn-sm">Sudah diinput</button>
                      </form>
                    @endif
                    @can('warga_akun.hapus')
                      <form method="post" action="{{ route('warga-akun.pengajuan.hapus', $pd) }}" data-confirm="Hapus pengajuan ini?" data-pesan="Data pengajuan dan foto KK dihapus." data-danger>
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-ghost btn-sm text-danger">Hapus</button>
                      </form>
                    @endcan
                  </div>
                </td>
              @endif
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif
