<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr') ?>">
<title>Uji Cetak Printer</title>
<style>
  * { box-sizing: border-box; }
  body {
    margin: 0;
    min-height: 100vh;
    display: grid;
    place-items: center;
    padding: 24px;
    background: #eef3f1;
    color: #12343b;
    font: 18px/1.5 "Segoe UI", Arial, sans-serif;
  }
  main {
    width: 100%;
    max-width: 620px;
    padding: 32px;
    border: 1px solid #cfdcd9;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 12px 32px #12343b12;
  }
  h1 { margin-top: 0; }
  .sample {
    margin: 24px 0;
    padding: 18px;
    border: 1px dashed #5b7378;
    border-radius: 10px;
    background: #f7faf9;
  }
  button, .back {
    display: inline-block;
    border: 0;
    border-radius: 8px;
    padding: 12px 18px;
    font: inherit;
    font-weight: 700;
    text-decoration: none;
  }
  button { background: #0f766e; color: #fff; cursor: pointer; }
  button:disabled { opacity: .65; cursor: wait; }
  .back { margin-left: 8px; color: #12343b; background: #eef3f1; }
  #result { min-height: 1.5em; margin-bottom: 0; }
  #result.error { color: #b91c1c; }
</style>
</head>
<body>
<main>
  <h1>Uji cetak printer</h1>
  <p>Tombol ini mengirim dua lembar struk uji ke printer terkonfigurasi.</p>
  <div class="sample">
    <strong>Lembar 1 - Untuk dibawa pasien</strong><br>
    Nomor: TEST-001<br>
    Nama: SAMPLE TEST PRINT<br>
    No. RM: 0000000
    <hr>
    <strong>Lembar 2 - Untuk petugas farmasi</strong><br>
    Nomor: TEST-001<br>
    Nama: SAMPLE TEST PRINT<br>
    No. RM: 0000000
  </div>
  <p>Kedua lembar hanya contoh dan tidak membuat atau menyimpan nomor antrian.</p>
  <button id="print" type="button">Cetak struk uji</button>
  <a class="back" href="<?= site_url('antrian') ?>">Kembali ke kiosk</a>
  <p id="result" role="status" aria-live="polite"></p>
</main>
<script>
(function () {
  var button = document.getElementById("print");
  var result = document.getElementById("result");
  var csrf = document.querySelector('meta[name="csrf-token"]').content;
  var endpoint = "<?= site_url('antrian/api/test-cetak') ?>";

  button.addEventListener("click", function () {
    button.disabled = true;
    result.classList.remove("error");
    result.textContent = "Mengirim struk uji ke printer...";

    fetch(endpoint, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-TOKEN": csrf,
        "X-Requested-With": "XMLHttpRequest"
      },
      body: "{}"
    })
      .then(function (response) {
        return response.json().then(function (data) {
          return { ok: response.ok, data: data };
        });
      })
      .then(function (response) {
        if (response.data.csrf) csrf = response.data.csrf;
        if (!response.ok) throw new Error(response.data.pesan || "Uji cetak gagal.");
        result.textContent = response.data.pesan;
      })
      .catch(function (error) {
        result.classList.add("error");
        result.textContent = error.message || "Tidak dapat menghubungi layanan uji cetak.";
      })
      .then(function () {
        button.disabled = false;
      });
  });
}());
</script>
</body>
</html>
