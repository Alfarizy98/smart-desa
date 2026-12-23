@php $tag = $m['url'] ? 'a' : 'div'; @endphp
<{{ $tag }} class="ws-pesan" @if ($m['url']) href="{{ $m['url'] }}" @endif>
  <span class="ws-ikon-kotak" aria-hidden="true"><i class="bi {{ $m['ikon'] }}"></i></span>
  <span class="ws-pesan__isi"><strong>{{ $m['judul'] }}</strong><span @class(['ws-pesan__ringkas' => $ringkas ?? false])>{{ $m['isi'] }}</span></span>
  <time datetime="{{ $m['waktu']->toIso8601String() }}">{{ $m['waktu']->locale('id')->diffForHumans() }}</time>
</{{ $tag }}>
