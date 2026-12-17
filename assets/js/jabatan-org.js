/* ==========================================================================
   Smart Desa — jabatan-org.js
   Pratinjau BAGAN STRUKTUR ORGANISASI (Highcharts "organization", gaya hanging).
   Struktur ditentukan oleh master Jabatan (nama + jabatan_atasan_id). Node "preview"
   putus-putus mengikuti input Nama/Atasan/Warna di form Jabatan.
   Laravel: data server di <script type="application/json" id="orgData">
   {nodes, links, idNode, self}; tanpa itu (prototipe statis) pakai konstanta di bawah.
   Mode ubah (self = id node jabatan ini): node lama TIDAK ada di nodes; pratinjau
   memakai id yang sama agar link ke bawahannya tetap tersambung.
   ========================================================================== */
(function () {
  "use strict";
  var NODES = [{"id":"Kepala Desa","name":"Kepala Desa","title":"KADES","color":"#198754","layout":"hanging"},{"id":"Sekretaris Desa","name":"Sekretaris Desa","title":"SEKDES","color":"#198754","layout":"hanging"},{"id":"Kaur Keuangan","name":"Kaur Keuangan","title":"KAUR-KEU","color":"#37b877"},{"id":"Kaur Umum & Tata Usaha","name":"Kaur Umum & Tata Usaha","title":"KAUR-UMUM","color":"#37b877"},{"id":"Kaur Perencanaan","name":"Kaur Perencanaan","title":"KAUR-REN","color":"#37b877"},{"id":"Kasi Pemerintahan","name":"Kasi Pemerintahan","title":"KASI-PEM","color":"#198754"},{"id":"Kasi Kesejahteraan","name":"Kasi Kesejahteraan","title":"KASI-KESRA","color":"#198754"},{"id":"Kasi Pelayanan","name":"Kasi Pelayanan","title":"KASI-YAN","color":"#198754"},{"id":"Kepala Dusun Melati","name":"Kepala Dusun Melati","title":"KADUS-MELA","color":"#198754"},{"id":"Kepala Dusun Kenanga","name":"Kepala Dusun Kenanga","title":"KADUS-KENA","color":"#198754"},{"id":"Kepala Dusun Mawar","name":"Kepala Dusun Mawar","title":"KADUS-MAWA","color":"#198754"},{"id":"Kepala Dusun Cempaka","name":"Kepala Dusun Cempaka","title":"KADUS-CEMP","color":"#198754"}];
  var LINKS = [["Kepala Desa","Sekretaris Desa"],["Sekretaris Desa","Kaur Keuangan"],["Sekretaris Desa","Kaur Umum & Tata Usaha"],["Sekretaris Desa","Kaur Perencanaan"],["Kepala Desa","Kasi Pemerintahan"],["Kepala Desa","Kasi Kesejahteraan"],["Kepala Desa","Kasi Pelayanan"],["Kepala Desa","Kepala Dusun Melati"],["Kepala Desa","Kepala Dusun Kenanga"],["Kepala Desa","Kepala Dusun Mawar"],["Kepala Desa","Kepala Dusun Cempaka"]];
  var ID_NAMA = {"1":"Kepala Desa","2":"Sekretaris Desa","3":"Kaur Keuangan","4":"Kaur Umum & Tata Usaha","5":"Kaur Perencanaan","6":"Kasi Pemerintahan","7":"Kasi Kesejahteraan","8":"Kasi Pelayanan","9":"Kepala Dusun Melati","10":"Kepala Dusun Kenanga","11":"Kepala Dusun Mawar","12":"Kepala Dusun Cempaka"};   // id jabatan -> nama (untuk map Atasan)

  var SELF = null;
  var dataServer = document.getElementById("orgData");
  if (dataServer) {
    try {
      var d = JSON.parse(dataServer.textContent);
      NODES = d.nodes || []; LINKS = d.links || []; ID_NAMA = d.idNode || {}; SELF = d.self || null;
    } catch (e) { /* biarkan data statis */ }
  }

  function render(preview) {
    if (typeof Highcharts === "undefined") return;
    var nodes = NODES.slice(), links = LINKS.slice();
    if (preview) { nodes = nodes.concat([preview.node]); if (preview.link) links = links.concat([preview.link]); }
    Highcharts.chart("orgChart", {
      chart: { inverted: true, height: 700, spacing: [12, 6, 12, 6] },
      title: { text: "" }, credits: { enabled: false },
      accessibility: { enabled: true, description: "Bagan struktur organisasi pemerintah desa." },
      tooltip: { outside: true },
      series: [{
        type: "organization", name: "Struktur Organisasi",
        keyboardNavigation: { enabled: true },
        hangingIndent: 26, hangingIndentTranslation: "cumulative",
        nodes: nodes, data: links, colorByPoint: false,
        link: { color: "#cbd3da", lineWidth: 2, type: "curved", radius: 14 },
        borderColor: "#ffffff", borderWidth: 3, borderRadius: 12, nodeWidth: 56,
        dataLabels: { color: "#ffffff", style: { textOutline: "2px rgba(0,0,0,.4)", fontWeight: "600", fontSize: "11px" } }
      }]
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    if (!document.getElementById("orgChart")) return;
    var fNama = document.getElementById("fmNama"), fAta = document.getElementById("fmAtasan"), fWarna = document.getElementById("fmWarna");
    function update() {
      var nama = (fNama && fNama.value) || "";
      if (!nama && !SELF) { render(null); return; }
      var pid = SELF || "__preview__";
      var node = { id: pid, name: nama || "(tanpa nama)", title: SELF ? "(diubah)" : "(baru)", color: (fWarna && fWarna.value && fWarna.value.toUpperCase() !== "#FFFFFF") ? fWarna.value : "#f0ad4e", borderColor: "#e0a800", dashStyle: "Dash" };
      var link = null, ata = fAta && fAta.value;
      if (ata && ID_NAMA[ata]) link = [ID_NAMA[ata], pid];
      render({ node: node, link: link });
    }
    [fAta, fWarna].forEach(function (x) { if (x) x.addEventListener("change", update); });
    if (fNama) fNama.addEventListener("input", update);
    update(); // mode ubah: tampilkan jabatan ini sbg node pratinjau sejak awal
  });
})();
