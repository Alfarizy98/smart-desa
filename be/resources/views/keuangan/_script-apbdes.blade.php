{{-- Nomor & tanggal Perdes hanya relevan (dan wajib) bila status bukan Rancangan. Hanya UX; validasi di server. --}}
<script @nonce>
  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("[data-status-apbdes]").forEach(function (sel) {
      var form = sel.closest("form");
      var atur = function () {
        var tetap = sel.value !== "Rancangan";
        form.querySelectorAll("[data-hanya-tetap]").forEach(function (el) {
          el.querySelector(".form-label").classList.toggle("req", tetap);
        });
      };
      sel.addEventListener("change", atur);
      atur();
    });
  });
</script>
