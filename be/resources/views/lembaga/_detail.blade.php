{{-- Modal detail kartu bagan lembaga (id dipakai sotk-bagan.js) --}}
<div class="modal fade sotk-modal" id="sotkDetail" tabindex="-1" aria-labelledby="sotkDetailJudul" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="sotk-modal__kepala">
        <span class="sotk-modal__jabatan" id="sotkDetailJabatan"></span>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body sotk-modal__badan">
        <img class="sotk-modal__foto" id="sotkDetailFoto" src="data:," alt="" />
        <div class="sotk-modal__info">
          <h2 class="sotk-modal__nama" id="sotkDetailJudul"></h2>
          <div class="sotk-modal__kategori" id="sotkDetailKategori"></div>
          <dl class="sotk-modal__dl">
            <div id="sotkDetailNipdBaris"><dt>NIPD</dt><dd class="font-monospace" id="sotkDetailNipd"></dd></div>
            <div id="sotkDetailHpBaris"><dt>No. HP / WhatsApp</dt><dd class="sotk-modal__hp" id="sotkDetailHp"></dd></div>
          </dl>
          <div class="sotk-modal__aksi" id="sotkDetailAksi">
            <button type="button" class="btn btn-sm btn-outline-secondary" id="sotkDetailSalin"><i class="bi bi-clipboard" aria-hidden="true"></i> <span>Salin No. HP</span></button>
            <a class="btn btn-sm btn-success" id="sotkDetailWa" href="#" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i> WhatsApp</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
