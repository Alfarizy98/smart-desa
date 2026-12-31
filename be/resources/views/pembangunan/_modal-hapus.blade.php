{{-- Modal hapus generik: tombol pemicu [data-bs-target="#hapusModal"] data-action="URL" data-judul="nama". --}}
<div class="modal fade" id="hapusModal" tabindex="-1" aria-labelledby="hapusModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-body text-center p-4">
        <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
        <h5 class="mb-1" id="hapusModalLabel">{{ $judul }}</h5>
        <p class="text-muted-2 mb-4"><strong data-hapus-judul>-</strong> {{ $pesan }}</p>
        <form method="post" action="#" data-hapus-form class="d-flex gap-2 justify-content-center">
          @csrf @method('DELETE')
          <button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger px-4"><i class="bi bi-trash"></i> Hapus</button>
        </form>
      </div>
    </div>
  </div>
</div>
@pushOnce('scripts')
  <script @nonce>
    document.addEventListener("DOMContentLoaded", function () {
      var m = document.getElementById("hapusModal");
      if (!m) return;
      m.addEventListener("show.bs.modal", function (ev) {
        var t = ev.relatedTarget;
        if (!t) return;
        m.querySelector("[data-hapus-form]").action = t.dataset.action;
        m.querySelector("[data-hapus-judul]").textContent = t.dataset.judul || "-";
      });
    });
  </script>
@endPushOnce
