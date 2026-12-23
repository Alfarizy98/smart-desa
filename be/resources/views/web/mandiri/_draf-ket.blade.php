<p class="small text-muted text-center mt-3 mb-1" data-draf-status role="status">{{ $draf->exists ? 'Draf tersimpan '.$draf->updated_at->translatedFormat('d M H.i') : 'Isian tersimpan otomatis sebagai draf.' }}</p>
<p class="text-center mb-0"><a class="ws-tautan" href="{{ $kembali }}">Kembali</a></p>
