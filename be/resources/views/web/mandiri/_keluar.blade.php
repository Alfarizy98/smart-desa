<form method="post" action="{{ route('web.mandiri.keluar') }}">
  @csrf
  <button type="submit" class="ws-btn ws-btn--outline">Keluar</button>
</form>
