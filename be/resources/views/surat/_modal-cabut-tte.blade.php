{{-- Modal cabut TTE: pemicu [data-bs-target="#cabutTteModal"] data-action="URL" data-judul="kode". --}}
<div class="modal fade" id="cabutTteModal" tabindex="-1" aria-labelledby="cabutTteLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="#" data-cabut-form>
      @csrf
      <div class="modal-body p-4">
        <div class="text-center">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-shield-x"></i></div>
          <h5 class="mb-1" id="cabutTteLabel">Cabut Tanda Tangan Elektronik?</h5>
          <p class="text-muted-2 mb-3">TTE <strong class="mono" data-cabut-judul>-</strong> akan dinyatakan <strong>tidak berlaku</strong>. Siapa pun yang memindai QR-nya akan melihat status DICABUT beserta alasannya.</p>
        </div>
        <label class="form-label req" for="cabutAlasan">Alasan pencabutan</label>
        <textarea class="form-control" id="cabutAlasan" name="alasan" rows="2" maxlength="250" required placeholder="mis. Salah data pemohon, surat diterbitkan ulang"></textarea>
        <div class="form-hint">Ditampilkan di halaman verifikasi publik.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-danger d-inline-flex align-items-center gap-2"><i class="bi bi-shield-x"></i> Cabut TTE</button>
      </div>
    </form>
  </div>
</div>

  <script @nonce>
    document.addEventListener("DOMContentLoaded", function () {
      var m = document.getElementById("cabutTteModal");
      if (!m) return;
      m.addEventListener("show.bs.modal", function (ev) {
        var t = ev.relatedTarget;
        if (!t) return;
        m.querySelector("[data-cabut-form]").action = t.dataset.action;
        m.querySelector("[data-cabut-judul]").textContent = t.dataset.judul || "-";
      });
    });
  </script>

