<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Antrian Pasien</title>
<style>
  @font-face {
    font-family: "Poppins";
    src: url("/2027_antrianfarmasi/assets/fonts/Poppins/Poppins-Regular.ttf") format("truetype");
    font-weight: 400;
    font-style: normal;
    font-display: swap;
  }
  @font-face {
    font-family: "Poppins";
    src: url("/2027_antrianfarmasi/assets/fonts/Poppins/Poppins-Medium.ttf") format("truetype");
    font-weight: 500;
    font-style: normal;
    font-display: swap;
  }
  @font-face {
    font-family: "Poppins";
    src: url("/2027_antrianfarmasi/assets/fonts/Poppins/Poppins-SemiBold.ttf") format("truetype");
    font-weight: 600;
    font-style: normal;
    font-display: swap;
  }
  @font-face {
    font-family: "Poppins";
    src: url("/2027_antrianfarmasi/assets/fonts/Poppins/Poppins-Bold.ttf") format("truetype");
    font-weight: 700;
    font-style: normal;
    font-display: swap;
  }

  :root {
    --bg: #eef3f1;
    --surface: #ffffff;
    --ink: #12343b;
    --muted: #5b7378;
    --line: #cfdcd9;
    --wait: #0f766e;
    --send: #1d4ed8;
    --iter: #b45309;
    --iter-bg: #fef3c7;
    --err: #b91c1c;
  }
  @media (prefers-color-scheme: dark) {
    :root {
      --bg: #0e1f22;
      --surface: #16302f;
      --ink: #e6f1ef;
      --muted: #93b0ad;
      --line: #2b4a49;
      --wait: #2dd4bf;
      --send: #7aa2ff;
      --iter: #fbbf24;
      --iter-bg: #3b2d0a;
      --err: #f87171;
    }
  }
  * { box-sizing: border-box; }
  html, body { height: 100%; margin: 0; }
  body {
    background: var(--bg);
    color: var(--ink);
    font-family: "Poppins", "Segoe UI", Arial, sans-serif;
    display: flex; align-items: center; justify-content: center;
    padding: 24px;
  }
  main { width: 100%; max-width: 760px; }
  h1 { font-size: clamp(28px, 5vw, 44px); margin: 0 0 8px; letter-spacing: -0.01em; }
  p.sub { margin: 0 0 28px; color: var(--muted); font-size: 20px; }
  .panel { background: var(--surface); border: 2px solid var(--line); border-radius: 18px; padding: 28px; }
  [hidden] { display: none !important; }

  .scan-input {
    width: 100%; font: inherit; font-size: 32px; letter-spacing: .08em;
    padding: 18px 20px; border-radius: 12px;
    border: 3px solid var(--ink); background: var(--bg); color: var(--ink); text-align: center;
  }
  .scan-input:focus { outline: 4px solid var(--wait); outline-offset: 2px; }
  .hint { margin: 14px 0 0; color: var(--muted); font-size: 18px; text-align: center; }
  .error { margin: 14px 0 0; color: var(--err); font-weight: 700; font-size: 20px; text-align: center; }

  .manual { margin-top: 18px; border-top: 2px solid var(--line); padding-top: 18px; }
  .manual-title { margin: 0 0 12px; color: var(--muted); font-size: 18px; text-align: center; font-weight: 700; }
  .keypad { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; max-width: 420px; margin: 0 auto; }
  .key {
    min-height: 68px; border: 2px solid var(--line); border-radius: 12px;
    background: var(--surface); color: var(--ink); font: inherit; font-size: 30px;
    font-weight: 700; cursor: pointer;
  }
  .key:focus-visible { outline: 4px solid var(--wait); outline-offset: 2px; }
  .key.action { font-size: 20px; background: var(--bg); }
  .manual-submit {
    width: 100%; max-width: 420px; min-height: 58px; margin: 12px auto 0;
    display: block; border: 0; border-radius: 12px; background: var(--wait);
    color: #fff; font: inherit; font-size: 22px; font-weight: 700; cursor: pointer;
  }
  .manual-submit:disabled { opacity: .6; cursor: wait; }

  .patient { display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; flex-wrap: wrap;
    padding-bottom: 20px; border-bottom: 2px solid var(--line); margin-bottom: 24px; }
  .patient .name { font-size: 30px; font-weight: 700; margin: 0; }
  .patient .norm { color: var(--muted); font-size: 20px; margin: 4px 0 0; }
  .badge { padding: 8px 16px; border-radius: 999px; font-weight: 700; font-size: 18px; border: 2px solid var(--line); }
  .badge.iter { background: var(--iter-bg); color: var(--iter); border-color: var(--iter); }

  .choices { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
  @media (max-width: 560px) { .choices { grid-template-columns: 1fr; } }
  .choice {
    font: inherit; cursor: pointer; text-align: left; color: #fff;
    border: 0; border-radius: 16px; padding: 28px 24px; min-height: 170px;
    display: flex; flex-direction: column; justify-content: space-between;
  }
  .choice:focus-visible { outline: 4px solid var(--ink); outline-offset: 3px; }
  .choice:disabled { opacity: .6; cursor: wait; }
  .choice .t { font-size: 32px; font-weight: 700; line-height: 1.1; }
  .choice .d { font-size: 18px; opacity: .92; }
  .choice.wait { background: #0f766e; }
  .choice.send { background: #1d4ed8; }

  .cancel { margin-top: 20px; background: none; border: 0; font: inherit; font-size: 20px;
    color: var(--muted); text-decoration: underline; cursor: pointer; padding: 8px; }

  .done { text-align: center; }
  .done .label { font-size: 22px; color: var(--muted); margin: 0; }
  .done .number {
    font-family: "Atkinson Hyperlegible", "Segoe UI", Arial, sans-serif;
    font-size: clamp(72px, 16vw, 128px); font-weight: 700; margin: 4px 0; line-height: 1;
  }
  .done .msg { font-size: 22px; margin: 8px 0 0; }
  .done .warning { color: var(--err); font-size: 20px; font-weight: 700; margin: 12px 0 0; }
  @media (prefers-reduced-motion: no-preference) {
    .done .number { animation: pop .25s ease-out; }
    @keyframes pop { from { transform: scale(.9); opacity: 0; } to { transform: none; opacity: 1; } }
  }
</style>
</head>
<body>
<main>
  <h1>Ambil nomor antrian</h1>
  <p class="sub" id="sub">Arahkan barcode pasien ke pemindai.</p>

  <!-- 1. Scan -->
  <section class="panel" id="stepScan">
    <input id="scan" class="scan-input" type="text" inputmode="numeric" autocomplete="off"
           autofocus aria-label="Nomor rekam medis" placeholder="Scan barcode…">
    <p class="hint" id="hint">Menunggu hasil pemindaian</p>
    <p class="error" id="err" role="alert" hidden></p>
    <div class="manual">
      <p class="manual-title">Jika scan gagal, input nomor manual</p>
      <div class="keypad" aria-label="Keypad nomor rekam medis">
        <button class="key" type="button" data-digit="1">1</button>
        <button class="key" type="button" data-digit="2">2</button>
        <button class="key" type="button" data-digit="3">3</button>
        <button class="key" type="button" data-digit="4">4</button>
        <button class="key" type="button" data-digit="5">5</button>
        <button class="key" type="button" data-digit="6">6</button>
        <button class="key" type="button" data-digit="7">7</button>
        <button class="key" type="button" data-digit="8">8</button>
        <button class="key" type="button" data-digit="9">9</button>
        <button class="key action" type="button" id="btnHapus">Hapus</button>
        <button class="key" type="button" data-digit="0">0</button>
        <button class="key action" type="button" id="btnBersih">Hapus semua</button>
      </div>
      <button class="manual-submit" type="button" id="btnManual">Cek nomor rekam medis</button>
    </div>
  </section>

  <!-- 2. Pilih jenis antrian -->
  <section class="panel" id="stepPick" hidden>
    <div class="patient">
      <div>
        <p class="name" id="pNama"></p>
        <p class="norm" id="pNorm"></p>
      </div>
      <span class="badge" id="pBadge"></span>
    </div>
    <div class="choices">
      <button class="choice wait" data-jenis="DITUNGGU">
        <span class="t">Antrian Ditunggu</span>
        <span class="d">Obat disiapkan, pasien menunggu di apotek.</span>
      </button>
      <button class="choice send" data-jenis="DIANTAR">
        <span class="t">Antrian Diantar</span>
        <span class="d">Obat diantar setelah siap.</span>
      </button>
    </div>
    <button class="cancel" id="btnBatal">Batal, scan ulang</button>
    <p class="error" id="errPick" role="alert" hidden></p>
  </section>

  <!-- 3. Selesai -->
  <section class="panel done" id="stepDone" hidden aria-live="polite">
    <p class="label" id="dJenis"></p>
    <p class="number" id="dNomor"></p>
    <p class="msg" id="dPesan">Nomor antrian sedang dicetak. Silakan ambil struk Anda.</p>
    <p class="warning" id="dWarning" hidden></p>
  </section>
</main>

<script>
(function () {
  // Ubah bila API berada di server/port lain, mis. "http://192.168.0.10:3000"
  var API = "<?= rtrim(site_url('antrian'), '/') ?>";
  var csrf = "<?= csrf_hash() ?>";

  var $ = function (id) { return document.getElementById(id); };
  var scan = $("scan"), stepScan = $("stepScan"), stepPick = $("stepPick"), stepDone = $("stepDone");
  var current = null, busy = false, resetTimer = null;

  function angkaNorm(norm) {
    return (norm || "").replace(/[^0-9]/g, "").slice(0, 7);
  }

  function formatNorm(norm) {
    var digits = angkaNorm(norm);
    if (digits.length <= 1) return digits;
    if (digits.length <= 3) return digits.charAt(0) + "-" + digits.slice(1);
    if (digits.length <= 5) {
      return digits.charAt(0) + "-" + digits.slice(1, 3) + "-" + digits.slice(3);
    }
    return digits.charAt(0) + "-" + digits.slice(1, 3) + "-" + digits.slice(3, 5) + "-" + digits.slice(5);
  }

  function isiInputNorm(norm) {
    scan.value = formatNorm(norm);
    $("err").hidden = true;
  }

  function cariPasien(norm) {
    if (busy) return;
    norm = angkaNorm(norm);
    if (!norm) {
      showError($("err"), "Masukkan nomor rekam medis terlebih dahulu.");
      scan.focus();
      return;
    }
    if (norm.length !== 7) {
      isiInputNorm(norm);
      showError($("err"), "Nomor rekam medis harus terdiri dari 7 angka.");
      scan.focus();
      return;
    }
    isiInputNorm(norm);
    busy = true;
    $("err").hidden = true;
    $("hint").textContent = "Memeriksa data pasien…";
    $("btnManual").disabled = true;

    fetch(API + "/api/pasien/" + encodeURIComponent(norm))
      .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
      .then(function (res) {
        busy = false;
        $("btnManual").disabled = false;
        if (!res.ok) throw new Error(res.d.pesan || "Pasien tidak ditemukan.");
        current = res.d;
        $("pNama").textContent = current.nama || "Pasien";
        $("pNorm").textContent = "No. RM " + current.norm;
        var b = $("pBadge");
        b.textContent = current.iter ? "Resep iter" : "Resep biasa";
        b.className = "badge" + (current.iter ? " iter" : "");
        show("pick");
        document.querySelector(".choice").focus();
      })
      .catch(function (err) {
        busy = false;
        $("btnManual").disabled = false;
        $("hint").textContent = "Gunakan pemindai atau ketik nomor manual.";
        showError($("err"), err.message || "Gagal membaca data pasien.");
        scan.value = ""; scan.focus();
      });
  }

  function show(step) {
    stepScan.hidden = step !== "scan";
    stepPick.hidden = step !== "pick";
    stepDone.hidden = step !== "done";
    $("sub").hidden = step !== "scan";
    if (step === "scan") { scan.value = ""; scan.focus(); }
  }

  function reset() {
    clearTimeout(resetTimer);
    current = null; busy = false;
    $("btnManual").disabled = false;
    $("err").hidden = true; $("errPick").hidden = true;
    $("hint").textContent = "Menunggu hasil pemindaian";
    document.querySelectorAll(".choice").forEach(function (b) { b.disabled = false; });
    show("scan");
  }

  function showError(el, msg) { el.textContent = msg; el.hidden = false; }

  // 1. Scan barcode -> cek pasien iter / bukan
  scan.addEventListener("keydown", function (e) {
    if (e.key === "Enter") {
      e.preventDefault();
      cariPasien(scan.value);
    }
  });

  scan.addEventListener("input", function () {
    if (busy) return;
    isiInputNorm(scan.value);
  });

  scan.addEventListener("paste", function (e) {
    e.preventDefault();
    var pasted = (e.clipboardData || window.clipboardData).getData("text");
    isiInputNorm(pasted);
  });

  document.querySelectorAll("[data-digit]").forEach(function (key) {
    key.addEventListener("click", function () {
      if (busy) return;
      isiInputNorm(scan.value + key.dataset.digit);
      scan.focus();
    });
  });

  $("btnHapus").addEventListener("click", function () {
    if (busy) return;
    isiInputNorm(angkaNorm(scan.value).slice(0, -1));
    scan.focus();
  });

  $("btnBersih").addEventListener("click", function () {
    if (busy) return;
    scan.value = "";
    $("err").hidden = true;
    scan.focus();
  });

  $("btnManual").addEventListener("click", function () {
    cariPasien(scan.value.trim());
  });

  // 2 & 3. Pilih jenis antrian -> cetak
  document.querySelectorAll(".choice").forEach(function (btn) {
    btn.addEventListener("click", function () {
      if (busy || !current) return;
      busy = true;
      document.querySelectorAll(".choice").forEach(function (b) { b.disabled = true; });
      $("errPick").hidden = true;

      var controller = new AbortController();
      var timeout = setTimeout(function () { controller.abort(); }, 12000);

      fetch(API + "/api/cetak", {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": csrf, "X-Requested-With": "XMLHttpRequest" },
        body: JSON.stringify({ norm: current.norm, jenis: btn.dataset.jenis }),
        signal: controller.signal
      })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
        .then(function (res) {
          clearTimeout(timeout);
          if (res.d.csrf) csrf = res.d.csrf;
          if (!res.ok) throw new Error(res.d.pesan || "Gagal mencetak antrian.");
          $("dJenis").textContent = btn.dataset.jenis === "DITUNGGU" ? "Antrian Ditunggu" : "Antrian Diantar";
          $("dNomor").textContent = res.d.nomor;
          $("dPesan").textContent = res.d.dicetak
            ? "Nomor antrian sedang dicetak. Silakan ambil struk Anda."
            : "Nomor antrian berhasil dibuat.";
          $("dWarning").textContent = res.d.pesan || "";
          $("dWarning").hidden = res.d.dicetak !== false;
          show("done");
          resetTimer = setTimeout(reset, res.d.dicetak === false ? 10000 : 6000);
        })
        .catch(function (err) {
          clearTimeout(timeout);
          busy = false;
          document.querySelectorAll(".choice").forEach(function (b) { b.disabled = false; });
          var message = err.name === "AbortError"
            ? "Permintaan ke server terlalu lama."
            : (err.message || "Gagal mencetak antrian.");
          showError($("errPick"), message + " Tunggu sebentar lalu coba lagi atau hubungi petugas.");
        });
    });
  });

  $("btnBatal").addEventListener("click", reset);

  // Fokus selalu kembali ke kolom scan saat layar scan aktif
  document.addEventListener("click", function () { if (!stepScan.hidden) scan.focus(); });
  reset();
})();
</script>
</body>
</html>
