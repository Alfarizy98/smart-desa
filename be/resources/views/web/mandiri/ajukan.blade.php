{{-- Ajukan surat, langkah 1: jenis surat, keterangan tambahan, no. HP aktif → lanjut ke form isian. --}}
@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@section('title', 'Ajukan Surat — Layanan Mandiri')

@section('isi')
  <a class="ws-kembali" href="{{ route('web.mandiri.surat.saya') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Surat</a>

  <form method="post" action="{{ route('web.mandiri.surat.ajukan.lanjut') }}" class="ws-ajukan" id="wmAjukan" novalidate data-layanan-form>
    @csrf
    <div class="ws-ajukan__kartu">
      <h1>Ajukan surat</h1>

      <div class="ws-ajukan__isian">
        <label for="wmJenis">Jenis surat</label>
        <select class="form-select @error('jenis_surat_id') is-invalid @enderror" id="wmJenis" name="jenis_surat_id" required>
          <option value="">Pilih jenis surat</option>
          @foreach ($jenisList as $j)
            <option value="{{ $j->id }}" @selected((int) old('jenis_surat_id', $pilih) === $j->id)>{{ $j->nama }}</option>
          @endforeach
        </select>
        <x-ferr for="jenis_surat_id" pesan="Pilih jenis surat yang ingin diajukan." />
        <a class="ws-ajukan__bantu" href="{{ route('web.mandiri.surat') }}">Lihat estimasi &amp; dokumen tiap jenis surat</a>
      </div>

      <div class="ws-ajukan__isian">
        <label for="wmKet">Keterangan tambahan <span>(opsional)</span></label>
        <textarea class="form-control @error('keterangan') is-invalid @enderror" id="wmKet" name="keterangan" rows="4" maxlength="500" placeholder="Contoh: untuk melamar kerja">{{ old('keterangan', $keterangan) }}</textarea>
        <x-ferr for="keterangan" />
      </div>

      <div class="ws-ajukan__isian mb-0">
        <label for="wmHp">Nomor HP aktif</label>
        <input type="tel" class="form-control @error('no_hp') is-invalid @enderror" id="wmHp" name="no_hp" value="{{ old('no_hp', $noHp) }}" placeholder="08xxxxxxxxxx" maxlength="20" inputmode="tel" autocomplete="tel" required />
        <x-ferr for="no_hp" pesan="Isi nomor HP aktif (08…)." />
        <small>Dipakai operator untuk menghubungi Anda bila ada kekurangan berkas.</small>
      </div>
    </div>

    <div class="ws-ajukan__kaki">
      <a class="ws-ajukan__batal" href="{{ route('web.mandiri.surat.saya') }}">Batal</a>
      <button type="submit" class="ws-ajukan__lanjut">Lanjut isi form <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    </div>
  </form>
@endsection
