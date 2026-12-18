<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr') ?>">
<title>Antrian Pasien</title>
<link rel="stylesheet" href="<?= esc(rtrim((string) parse_url(base_url(), PHP_URL_PATH), '/') . '/assets/css/global-notice.css', 'attr') ?>">
<style>
  @font-face {
    font-family: "Poppins";
    src: url("/2027_antrianfarmasi/assets/fonts/Poppins/Poppins-Regular.ttf") format("truetype");
    font-weight: 400;
  }
  @font-face {
    font-family: "Poppins";
    src: url("/2027_antrianfarmasi/assets/fonts/Poppins/Poppins-Medium.ttf") format("truetype");
    font-weight: 500;
  }
  @font-face {
    font-family: "Poppins";
    src: url("/2027_antrianfarmasi/assets/fonts/Poppins/Poppins-SemiBold.ttf") format("truetype");
    font-weight: 600;
  }
  @font-face {
    font-family: "Poppins";
    src: url("/2027_antrianfarmasi/assets/fonts/Poppins/Poppins-Bold.ttf") format("truetype");
    font-weight: 700;
  }
  :root {
    color-scheme: light;
    --bg: #f3f6f5;
    --surface: #ffffff;
    --ink: #17283a;
    --muted: #68768a;
    --line: #d4dce3;
    --teal: #0f7774;
    --teal-dark: #0b6663;
    --scan: #edf7f5;
    --err: #b42318;
  }
  :root[data-theme="dark"] {
    color-scheme: dark;
    --bg: #111b20;
    --surface: #17262b;
    --ink: #edf5f3;
    --muted: #b1bfbc;
    --line: #355057;
    --teal: #35aaa4;
    --teal-dark: #24817e;
    --scan: #1c3535;
  }
  * { box-sizing: border-box; }
  html, body { min-height: 100%; margin: 0; }
  body {
    background: var(--bg);
    color: var(--ink);
    font-family: "Poppins", "Segoe UI", Arial, sans-serif;
  }
  [hidden] { display: none !important; }

  .topbar {
    height: 84px;
    display: flex;
    align-items: center;
    gap: 28px;
    padding: 0 40px;
    background: var(--surface);
    border-bottom: 1px solid var(--line);
  }
  .brand {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 250px;
    color: var(--teal-dark);
    font-size: 23px;
    font-weight: 700;
    letter-spacing: .2px;
  }
  .brand-mark {
    width: 42px;
    height: 42px;
    flex: 0 0 42px;
  }
  .brand-mark img {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: contain;
  }
  .step-title {
    min-height: 44px;
    display: flex;
    align-items: center;
    flex: 1;
    padding-left: 30px;
    border-left: 1px solid var(--line);
    font-size: 23px;
    font-weight: 700;
  }
  .header-actions {
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .icon-button {
    width: 44px;
    height: 44px;
    display: grid;
    place-items: center;
    border: 1px solid var(--line);
    border-radius: 50%;
    background: var(--surface);
    color: var(--ink);
    cursor: pointer;
  }
  .icon-button svg { width: 21px; height: 21px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }

  main {
    width: 100%;
    max-width: 1260px;
    margin: 0 auto;
    padding: 38px 28px 24px;
  }
  h1 { margin: 0 0 2px; font-size: 38px; line-height: 1.15; letter-spacing: -1.2px; }
  .sub { margin: 8px 0 22px; font-size: 20px; line-height: 1.4; }
  .scan-layout {
    display: grid;
    grid-template-columns: 1fr 1.06fr;
    gap: 22px;
  }
  .panel {
    border: 2px solid var(--line);
    border-radius: 18px;
    background: var(--surface);
  }
  .scan-card, .manual-card {
    min-height: 456px;
  }
  .scan-card { padding: 26px 22px 22px; }
  .manual-card { padding: 20px 22px 22px; }
  .card-title { margin: 0 0 12px; font-size: 22px; line-height: 1.3; }

  .barcode-illustration {
    height: 246px;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .barcode-illustration img {
    width: 100%;
    max-width: 430px;
    height: 500px;
    display: block;
    object-fit: contain;
  }

  .scan-input {
    width: 100%;
    height: 122px;
    padding: 12px 20px;
    border: 2px solid #4b8c83;
    border-radius: 12px;
    background: var(--scan);
    color: var(--ink);
    font: 700 31px "Poppins", sans-serif;
    text-align: center;
  }
  .scan-input:focus { outline: 3px solid #8fd0c8; outline-offset: 1px; }
  .scan-input::placeholder { color: var(--ink); opacity: 1; }
  .hint { margin: 10px 0 0; text-align: center; color: var(--muted); font-size: 15px; }
  .error { margin: 8px 0 0; }
  .scan-tip {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin: 18px 0 0;
    font-size: 15px;
  }
  .scan-tip svg { width: 18px; height: 18px; fill: none; stroke: var(--teal); stroke-width: 1.8; }

  .manual-field {
    height: 50px;
    display: flex;
    align-items: center;
    border: 2px solid #c9d1d9;
    border-radius: 9px;
    background: var(--surface);
  }
  .manual-field::before {
    content: "[";
    margin-left: 12px;
    color: #8995a5;
    font-size: 27px;
  }
  .manual-field::after {
    content: "]";
    margin-right: 12px;
    color: #8995a5;
    font-size: 27px;
  }
  .manual-field input {
    width: 100%;
    min-width: 0;
    border: 0;
    outline: 0;
    background: transparent;
    color: var(--ink);
    font: 500 18px "Poppins", sans-serif;
  }
  .manual-field input::placeholder { color: #9aa2af; opacity: 1; }
  .keypad {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    margin-top: 18px;
  }
  .key {
    height: 50px;
    border: 2px solid #c9d1d9;
    border-radius: 9px;
    background: var(--surface);
    color: var(--ink);
    font: 700 22px "Poppins", sans-serif;
    cursor: pointer;
  }
  .key.action { font-size: 16px; }
  .key:hover { border-color: var(--teal); }
  .key:active { transform: scale(.97); }
  .manual-submit {
    width: 100%;
    height: 47px;
    margin-top: 14px;
    border: 0;
    border-radius: 9px;
    background: var(--teal-dark);
    color: #fff;
    font: 700 17px "Poppins", sans-serif;
    cursor: pointer;
  }
  .manual-submit:disabled { opacity: .6; cursor: wait; }
  .manual-submit svg { width: 19px; height: 19px; margin-left: 8px; vertical-align: -4px; fill: none; stroke: currentColor; stroke-width: 2; }

  .footer {
    min-height: 74px;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  .back-button {
    min-width: 140px;
    height: 48px;
    border: 2px solid var(--line);
    border-radius: 24px;
    background: var(--surface);
    color: var(--ink);
    font: 700 16px "Poppins", sans-serif;
    cursor: pointer;
  }
  .back-button span { font-size: 24px; margin-right: 8px; vertical-align: -2px; }
  .help { font-size: 15px; }

  .choice-modal {
    width: min(1160px, calc(100% - 32px));
    margin: auto;
    max-height: calc(100% - 24px);
    padding: 28px 34px 22px;
    overflow: auto;
    border: 0;
    border-radius: 20px;
    background: #eaf5f7;
    box-shadow: 0 18px 60px #10222a40;
  }
  .choice-modal::backdrop { background: #10222a99; }
  .choice-modal h2 { margin: 0; font-size: clamp(24px, 3vw, 34px); line-height: 1.2; }
  .pick-subtitle { margin: 7px 0 20px; font-size: 17px; }
  .patient {
    display: flex; justify-content: space-between; align-items: center; gap: 16px;
    padding: 14px 18px; border: 1px solid #d5e0e6; border-radius: 15px;
    background: var(--surface); box-shadow: 0 4px 10px #173a4a12;
  }
  .patient-details { display: flex; align-items: center; gap: 14px; min-width: 0; flex: 1 1 220px; }
  .patient-icon { width: 42px; height: 42px; flex: 0 0 42px; color: var(--teal); }
  .patient .name { margin: 0; font-size: 19px; line-height: 1.3; }
  .patient .norm { margin: 2px 0 0; color: var(--muted); font-size: 15px; }
  .lookup-status {
    display: inline-flex; align-items: center; gap: 8px; flex: 0 0 auto;
    padding: 8px 12px; border: 1px solid #d4dce3; border-radius: 999px;
    background: var(--surface); color: var(--ink); font-size: 14px; font-weight: 600;
  }
  .lookup-status svg { width: 18px; height: 18px; color: var(--muted); fill: none; stroke: currentColor; stroke-width: 2; }
  .choices { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px; }
  .choice {
    position: relative; min-width: 0; min-height: 330px; overflow: hidden;
    border: 2px solid; border-radius: 17px; background: var(--surface);
    padding: 20px; color: var(--ink); text-align: left; font: inherit;
    cursor: pointer; box-shadow: 0 5px 12px #173a4a18;
    transition: transform .15s ease, box-shadow .15s ease;
  }
  .choice.wait { border-color: #168675; }
  .choice.send { border-color: #356bd6; }
  .choice:hover { transform: translateY(-2px); box-shadow: 0 9px 18px #173a4a25; }
  .choice:focus-visible { outline: 4px solid var(--ink); outline-offset: 3px; }
  .choice:disabled { opacity: .6; cursor: wait; transform: none; }
  .choice .choice-top { position: relative; display: block; min-height: 155px; padding-right: 45%; }
  .choice .choice-tag {
    display: inline-block; margin-bottom: 12px; padding: 5px 11px;
    border-radius: 999px; font-size: 14px; font-weight: 700;
  }
  .choice.wait .choice-tag, .choice.wait .choice-note { background: #dff3ef; color: #126e63; }
  .choice.send .choice-tag, .choice.send .choice-note { background: #e4ecfc; color: #2857ad; }
  .choice .t { display: block; font-size: clamp(25px, 2.7vw, 34px); font-weight: 700; line-height: 1.12; }
  .choice .choice-illustration {
    position: absolute; top: 0; right: 0; width: 48%; height: 160px;
    display: flex; align-items: center; justify-content: center; pointer-events: none;
  }
  .choice .choice-illustration img { width: 100%; height: 100%; object-fit: contain; transform: scale(1.2); }
  .choice .choice-points { display: grid; gap: 8px; margin: 5px 0 14px; padding: 0; list-style: none; }
  .choice .choice-points li { display: flex; align-items: flex-start; gap: 9px; font-size: 14px; line-height: 1.4; }
  .choice .choice-points svg { width: 17px; height: 17px; flex: 0 0 17px; margin-top: 1px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
  .choice.wait .choice-points svg { color: #168675; }
  .choice.send .choice-points svg { color: #356bd6; }
  .choice .choice-note { display: inline-flex; align-items: center; gap: 7px; padding: 7px 10px; border-radius: 7px; font-size: 14px; font-weight: 700; }
  .choice .choice-note svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
  .pick-footer { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-top: 16px; }
  .cancel {
    min-height: 42px; padding: 6px 15px; border: 1px solid #cbd6de;
    border-radius: 999px; background: var(--surface); color: var(--ink);
    font: 600 14px "Poppins", sans-serif; cursor: pointer;
  }
  .cancel:hover { border-color: var(--teal); }
  .pick-help { margin: 0; color: var(--muted); font-size: 14px; text-align: right; }
  :root[data-theme="dark"] .choice-modal { background: #172a30; }
  :root[data-theme="dark"] .choice { background: #1c3036; }
  :root[data-theme="dark"] .choice.wait .choice-tag, :root[data-theme="dark"] .choice.wait .choice-note { background: #214841; color: #9de2d1; }
  :root[data-theme="dark"] .choice.send .choice-tag, :root[data-theme="dark"] .choice.send .choice-note { background: #263d66; color: #b6ccff; }

  .done { max-width: 1080px; margin: 24px auto 0; overflow: hidden; text-align: center; }
  .done-heading {
    display: flex; justify-content: center; align-items: center; gap: 14px;
    padding: 20px 24px; border-bottom: 1px solid var(--line); background: #edf8f5;
  }
  .done-heading svg { width: 52px; height: 52px; flex: 0 0 52px; fill: none; stroke: #168675; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
  .done-heading h2 { margin: 0; color: #17283a; font-size: clamp(20px, 3vw, 30px); line-height: 1.2; }
  .done-content { padding: 18px clamp(16px, 5vw, 56px) 20px; }
  .done .label {
    display: inline-flex; align-items: center; gap: 8px; margin: 0 auto;
    padding: 7px 14px; border: 1px solid #356bd6; border-radius: 999px;
    background: #e8efff; color: #244b94; font-size: 16px; font-weight: 700;
  }
  .done .number { margin: 12px 0 8px; color: #203d68; font-size: clamp(76px, 15vw, 132px); line-height: .95; font-weight: 700; letter-spacing: .02em; }
  .done-rm { display: inline-block; margin: 0; padding: 8px 15px; border: 1px solid var(--line); border-radius: 10px; background: var(--surface); font-size: 16px; }
  .done-notice { width: min(680px, 100%); margin: 18px auto 0; }
  .done-steps { display: flex; justify-content: center; flex-wrap: wrap; gap: 8px 22px; margin: 20px 0 0; padding: 0; list-style: none; color: var(--ink); font-size: 14px; }
  .done-steps li { position: relative; }
  .done-steps li + li::before { content: "•"; position: absolute; left: -14px; color: #9aa8b4; }
  .done-actions { display: flex; justify-content: center; align-items: center; gap: 14px; margin: 18px auto 0; }
  .done-countdown { margin: 0; color: var(--muted); font-size: 14px; }
  .done-countdown strong { color: var(--teal-dark); font-size: 18px; }
  .done-finish {
    display: inline-flex; align-items: center; justify-content: center; gap: 10px;
    min-height: 50px; padding: 8px 24px;
    border: 0; border-radius: 999px; background: #0f806c; color: #fff;
    font: 700 17px "Poppins", sans-serif; cursor: pointer;
  }
  .done-finish:hover { background: #0b6d5b; }
  .done-finish:focus-visible { outline: 4px solid #73c9b8; outline-offset: 3px; }
  .done-finish svg { width: 21px; height: 21px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

  @media (max-width: 900px) {
    .topbar { height: 72px; padding: 0 18px; gap: 12px; }
    .brand { min-width: auto; font-size: 18px; }
    .step-title { padding-left: 16px; font-size: 17px; }
    main { padding: 28px 16px 16px; }
    h1 { font-size: 30px; }
    .sub { font-size: 16px; }
    .scan-layout { grid-template-columns: 1fr; }
    .barcode-illustration { height: 220px; }
  }
  @media (max-width: 560px) {
    .topbar { height: 64px; }
    .brand span { display: none; }
    .step-title { border-left: 0; font-size: 15px; }
    .header-actions { gap: 6px; }
    .icon-button { width: 38px; height: 38px; }
    .scan-card, .manual-card { min-height: auto; }
    .footer { align-items: flex-end; }
    .help { max-width: 190px; text-align: right; }
    .choice-modal { padding: 22px 18px 16px; }
    .patient { align-items: flex-start; flex-direction: column; }
    .patient-details { flex: 0 0 auto; width: 100%; }
    .lookup-status { margin-left: 56px; }
    .lookup-status { max-width: 150px; font-size: 12px; }
    .choices { grid-template-columns: 1fr; gap: 12px; }
    .choice { min-height: 285px; padding: 17px; }
    .choice .choice-top { min-height: 140px; }
    .choice .choice-illustration { width: 48%; height: 140px; }
    .choice .choice-points li { font-size: 13px; }
    .pick-footer { align-items: flex-start; }
    .pick-help { max-width: 52%; }
    .done { margin-top: 16px; }
    .done-heading { padding: 16px 12px; gap: 9px; }
    .done-heading svg { width: 38px; height: 38px; flex-basis: 38px; }
    .done .label { font-size: 13px; }
    .done-rm { font-size: 14px; }
    .done-steps { display: grid; justify-content: start; gap: 8px; text-align: left; }
    .done-steps li + li::before { content: none; }
    .done-finish { font-size: 15px; }
    .done-actions { gap: 10px; }
    .done-countdown { font-size: 12px; }
  }
  @media (max-width: 380px) {
    .done-actions { flex-wrap: wrap; }
    .done-finish { width: auto; }
  }
  @media (max-width: 380px) {
    .patient { flex-direction: column; }
    .lookup-status { max-width: none; margin-left: 0; }
    .choice .choice-top { padding-right: 40%; }
    .choice .choice-illustration { width: 43%; }
    .pick-footer { flex-direction: column; }
    .pick-help { max-width: none; text-align: left; }
  }
  @media (prefers-reduced-motion: reduce) { .choice { transition: none; } }
</style>
</head>
<body>
<header class="topbar">
  <div class="brand">
    <div class="brand-mark" aria-hidden="true">
      <img src="/2027_antrianfarmasi/assets/img/rssm.png" alt="">
    </div>
    <span>RSUD dr. Soedono</span>
  </div>
  <div class="step-title" id="stepTitle">Langkah 1: Ambil Nomor Antrian</div>
  <div class="header-actions">
    <button class="icon-button" id="themeToggle" type="button" aria-label="Aktifkan mode malam" title="Aktifkan mode malam">
      <svg id="themeMoon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5a8.6 8.6 0 1 0 12 12Z"></path></svg>
      <svg id="themeSun" viewBox="0 0 24 24" aria-hidden="true" hidden><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
    </button>
    <button class="icon-button" type="button" title="Perangkat scanner" aria-label="Perangkat scanner">
      <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="14" rx="2"></rect><path d="M8 21h8M12 18v3M7 8h10M7 12h10"></path></svg>
    </button>
  </div>
</header>

<main>
  <section id="stepScan">
    <h1>AMBIL NOMOR ANTRIAN</h1>
    <p class="sub" id="sub">Arahkan barcode kartu atau gelang pasien ke pemindai, atau ketik nomor rekam medis di bawah.</p>
    <div class="scan-layout">
      <section class="panel scan-card">
        <h2 class="card-title">Pindai Barcode / QR</h2>
        <div class="barcode-illustration" aria-hidden="true">
          <img src="/2027_antrianfarmasi/assets/img/foto_sedang_scan.png" alt="Pasien sedang memindai kartu atau gelang">
        </div>
        <input id="scan" class="scan-input" type="text" inputmode="numeric" autocomplete="off" autofocus
               aria-label="Nomor rekam medis" placeholder="Scan barcode...">
        <p class="hint" id="hint">Menunggu hasil pemindaian</p>
        <div class="error" id="err" hidden></div>
        <p class="scan-tip">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12c1 1 1 2 1 3h6c0-1 0-2 1-3a7 7 0 0 0-4-12Z"></path></svg>
          Letakkan barcode sekitar 10-15 cm di depan pemindai
        </p>
      </section>

      <section class="panel manual-card">
        <h2 class="card-title">Jika scan gagal, ketik nomor rekam medis</h2>
        <div class="manual-field">
          <input id="manual" type="text" inputmode="numeric" autocomplete="off" maxlength="9" placeholder="Masukkan No. Rekam Medis" aria-label="Masukkan nomor rekam medis manual">
        </div>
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
          <button class="key action" type="button" id="btnBersih">Hapus Semua</button>
        </div>
        <button class="manual-submit" type="button" id="btnManual">
          Cek Nomor Rekam Medis
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6"></circle><path d="m16 16 4 4"></path></svg>
        </button>
      </section>
    </div>
    <div class="footer">
      <button class="back-button" type="button" id="btnBatal"><span>&#8592;</span>Kembali</button>
      <div class="help">Butuh bantuan? Silakan tanyakan kepada petugas.</div>
    </div>
  </section>

  <dialog class="panel choice-modal" id="stepPick" aria-labelledby="pickTitle">
    <h2 id="pickTitle">PILIH JENIS ANTRIAN OBAT</h2>
    <p class="pick-subtitle">Silakan pilih bagaimana Anda ingin menerima obat Anda:</p>
    <div class="patient">
      <div class="patient-details">
        <svg class="patient-icon" viewBox="0 0 48 48" aria-hidden="true">
          <rect x="7" y="12" width="34" height="29" rx="3" fill="none" stroke="currentColor" stroke-width="2"></rect>
          <path d="M17 12V8h14v4M17 21h14M17 27h14M17 33h9" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
          <circle cx="14" cy="24" r="3" fill="none" stroke="currentColor" stroke-width="2"></circle>
          <path d="M10 34c.7-3 2-4 4-4s3.3 1 4 4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
        </svg>
        <div><p class="name" id="pNama">Pasien: No. Rekam Medis</p><p class="norm" id="pNorm"></p></div>
      </div>
      <span class="lookup-status" id="lookupStatus">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
        <span id="lookupStatusText">Pasien Ditemukan</span>
      </span>
    </div>
    <div class="choices">
      <button class="choice wait" type="button" data-jenis="DITUNGGU" aria-label="Pilih antrian ditunggu">
        <span class="choice-top">
          <span class="choice-tag">Ambil di Apotek</span>
          <span class="t">Antrian<br> Ditunggu</span>
          <span class="choice-illustration"><img src="<?= esc(base_url('assets/img/ditunggu.png'), 'attr') ?>" alt=""></span>
        </span>
        <ul class="choice-points">
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v3m0 12v3M5.6 5.6l2.1 2.1m8.6 8.6 2.1 2.1M3 12h3m12 0h3"></path><circle cx="12" cy="12" r="7"></circle></svg>Obat disiapkan langsung di apotek</li>
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"></circle><circle cx="17" cy="9" r="2.5"></circle><path d="M3 20v-2a6 6 0 0 1 12 0v2zm13-6a5 5 0 0 1 5 5v1h-4"></path></svg>Pasien menunggu di ruang tunggu apotek</li>
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 8 3v5c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z"></path><path d="m8.5 12 2.2 2.2 4.8-5"></path></svg>Cocok untuk yang ingin langsung membawa obat pulang</li>
        </ul>
        <span class="choice-note"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="13" r="8"></circle><path d="M12 9v4l3 2M9 2h6"></path></svg>Tunggu &amp; Ambil Hari Ini</span>
      </button>
      <button class="choice send" type="button" data-jenis="DIANTAR" aria-label="Pilih antrian diantar">
        <span class="choice-top">
          <span class="choice-tag">Kirim ke Rumah</span>
          <span class="t">Antrian<br> Diantar</span>
          <span class="choice-illustration"><img src="<?= esc(base_url('assets/img/diantar.png'), 'attr') ?>" alt=""></span>
        </span>
        <ul class="choice-points">
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h12v10H3zM15 10h4l3 3v4h-7z"></path><circle cx="7" cy="19" r="2"></circle><circle cx="18" cy="19" r="2"></circle></svg>Obat diantar kurir ke alamat setelah siap</li>
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="m5.6 5.6 12.8 12.8"></path></svg>Tidak perlu antre dan menunggu lama di apotek</li>
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 11 9-8 9 8v9h-6v-6H9v6H3z"></path></svg>Bisa pulang ke rumah untuk beristirahat</li>
        </ul>
        <span class="choice-note"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 15v-4h11v6H3zm11-2h4l3 3v1h-7z"></path><circle cx="7" cy="19" r="2"></circle><circle cx="18" cy="19" r="2"></circle></svg>Dikirim Langsung ke Alamat</span>
      </button>
    </div>
    <div class="pick-footer">
      <button class="cancel" id="btnTutupDialog" type="button"><span aria-hidden="true">←</span> Batal, Scan Ulang</button>
      <p class="pick-help">Butuh bantuan? Silakan tanyakan kepada petugas apotek.</p>
    </div>
    <div class="error" id="errPick" hidden></div>
  </dialog>

  <section class="panel done" id="stepDone" hidden aria-live="polite">
    <header class="done-heading">
      <svg viewBox="0 0 48 48" aria-hidden="true">
        <circle cx="21" cy="21" r="15"></circle>
        <path d="m13 21 5 5 11-12"></path>
        <circle cx="35" cy="13" r="8" fill="#e8f7f2"></circle>
        <path d="m32 13 2 2 4-5"></path>
        <path d="M25 35h15v8H25zM29 35v-3h7v3m-3 2v4m-2-2h4"></path>
      </svg>
      <h2>Nomor Antrian Berhasil Dibuat</h2>
    </header>
    <div class="done-content">
      <p class="label" id="dJenis"></p>
      <p class="number" id="dNomor"></p>
      <p class="done-rm"><strong>No. Rekam Medis:</strong> <span id="dNorm"></span></p>
      <div class="done-notice" id="dNotice" hidden></div>
      <ol class="done-steps">
        <li>Catat nomor <strong id="dInstructionNumber"></strong> atau foto layar ini</li>
        <li>Hubungi petugas di meja antrian</li>
        <li>Obat akan diproses untuk <strong id="dInstructionAction"></strong></li>
      </ol>
    </div>
  </section>
  <div class="done-actions" id="doneActions" hidden>
    <button class="done-finish" id="btnSelesai" type="button">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7"></path></svg>
      Kembali
    </button>
    <p class="done-countdown" aria-live="polite">Otomatis kembali dalam <strong id="finishCountdown">5</strong> detik</p>
  </div>
</main>

<script src="<?= esc(rtrim((string) parse_url(base_url(), PHP_URL_PATH), '/') . '/assets/js/global-notice.js', 'attr') ?>"></script>
<script>
(function () {
  var API = "<?= rtrim((string) parse_url(site_url('antrian'), PHP_URL_PATH), '/') ?>";
  var csrf = "<?= csrf_hash() ?>";
  var $ = function (id) { return document.getElementById(id); };
  var themeToggle = $("themeToggle"), themeMoon = $("themeMoon"), themeSun = $("themeSun");
  var scan = $("scan"), manual = $("manual"), stepScan = $("stepScan"), stepPick = $("stepPick"), stepDone = $("stepDone");
  var current = null, busy = false, resetTimer = null;

  function setThemeButton(isDark) {
    var label = isDark ? "Aktifkan mode terang" : "Aktifkan mode malam";
    themeToggle.setAttribute("aria-label", label);
    themeToggle.title = label;
    themeMoon.hidden = isDark;
    themeSun.hidden = !isDark;
  }
  setThemeButton(window.getComputedStyle(document.documentElement).colorScheme === "dark");
  themeToggle.addEventListener("click", function () {
    var isDark = window.getComputedStyle(document.documentElement).colorScheme !== "dark";
    document.documentElement.dataset.theme = isDark ? "dark" : "light";
    setThemeButton(isDark);
  });

  function angkaNorm(norm) { return (norm || "").replace(/[^0-9]/g, "").slice(0, 7); }
  function formatNorm(norm) {
    var digits = angkaNorm(norm);
    if (digits.length <= 1) return digits;
    if (digits.length <= 3) return digits.charAt(0) + "-" + digits.slice(1);
    if (digits.length <= 5) return digits.charAt(0) + "-" + digits.slice(1, 3) + "-" + digits.slice(3);
    return digits.charAt(0) + "-" + digits.slice(1, 3) + "-" + digits.slice(3, 5) + "-" + digits.slice(5);
  }
  function isiInputNorm(norm) {
    var formatted = formatNorm(norm);
    scan.value = formatted;
    manual.value = formatted;
    $("err").hidden = true;
  }
  function showError(el, msg) {
    window.showGlobalNotice(el, {
      type: "error",
      title: "Perhatian",
      message: msg
    });
  }

  function cariPasien(norm) {
    if (busy) return;
    norm = angkaNorm(norm);
    if (norm.length !== 7) {
      isiInputNorm(norm);
      showError($("err"), "Nomor rekam medis harus terdiri dari 7 angka.");
      manual.focus();
      return;
    }
    isiInputNorm(norm);
    busy = true;
    $("err").hidden = true;
    $("hint").textContent = "Memeriksa format nomor rekam medis…";
    $("btnManual").disabled = true;
    fetch(API + "/api/pasien/" + encodeURIComponent(norm))
      .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
      .then(function (res) {
        busy = false;
        $("btnManual").disabled = false;
        if (res.d.csrf) csrf = res.d.csrf;
        if (!res.ok && res.d.kode === "ITER_BELUM_WAKTUNYA" && res.d.url) {
          window.location.assign(res.d.url);
          return;
        }
        if (!res.ok) throw new Error(res.d.pesan || "Nomor rekam medis tidak valid.");
        current = res.d;
        $("pNama").textContent = current.nama && current.nama !== "Pasien"
          ? current.nama
          : "Pasien: No. Rekam Medis";
        $("pNorm").textContent = "No. RM " + formatNorm(current.norm);
        $("lookupStatusText").textContent = "Pasien Ditemukan";
        show("pick");
        document.querySelector(".choice").focus();
      })
      .catch(function (err) {
        busy = false;
        $("btnManual").disabled = false;
        $("hint").textContent = "Gunakan pemindai atau ketik nomor manual.";
        showError($("err"), err.message || "Gagal memeriksa nomor rekam medis.");
        scan.value = ""; manual.value = ""; scan.focus();
      });
  }

  function show(step) {
    stepScan.hidden = step !== "scan";
    stepDone.hidden = step !== "done";
    $("doneActions").hidden = step !== "done";
    $("sub").hidden = step !== "scan";
    $("stepTitle").textContent = step === "done" ? "Konfirmasi Antrian" : step === "pick" ? "Langkah 2: Pilih Jenis Antrian" : "Langkah 1: Ambil Nomor Antrian";
    if (step === "pick" && !stepPick.open) stepPick.showModal();
    else if (step !== "pick" && stepPick.open) stepPick.close();
    if (step === "scan") { scan.value = ""; manual.value = ""; scan.focus(); }
  }
  function reset() {
    clearInterval(resetTimer);
    resetTimer = null;
    current = null; busy = false;
    $("btnManual").disabled = false;
    window.clearGlobalNotice($("err"));
    window.clearGlobalNotice($("errPick"));
    window.clearGlobalNotice($("dNotice"));
    $("hint").textContent = "Menunggu hasil pemindaian";
    document.querySelectorAll(".choice").forEach(function (b) { b.disabled = false; });
    show("scan");
  }
  function startReturnCountdown() {
    clearInterval(resetTimer);
    var remaining = 5;
    $("finishCountdown").textContent = remaining;
    resetTimer = setInterval(function () {
      remaining -= 1;
      if (remaining <= 0) {
        reset();
        return;
      }
      $("finishCountdown").textContent = remaining;
    }, 1000);
  }

  scan.addEventListener("keydown", function (e) { if (e.key === "Enter") { e.preventDefault(); cariPasien(scan.value); } });
  manual.addEventListener("keydown", function (e) { if (e.key === "Enter") { e.preventDefault(); cariPasien(manual.value); } });
  scan.addEventListener("input", function () { if (!busy) isiInputNorm(scan.value); });
  manual.addEventListener("input", function () { if (!busy) isiInputNorm(manual.value); });
  scan.addEventListener("paste", function (e) { e.preventDefault(); isiInputNorm((e.clipboardData || window.clipboardData).getData("text")); });
  manual.addEventListener("paste", function (e) { e.preventDefault(); isiInputNorm((e.clipboardData || window.clipboardData).getData("text")); });

  document.querySelectorAll("[data-digit]").forEach(function (key) {
    key.addEventListener("click", function () { if (!busy) isiInputNorm(angkaNorm(scan.value) + key.dataset.digit); manual.focus(); });
  });
  $("btnHapus").addEventListener("click", function () { if (!busy) isiInputNorm(angkaNorm(scan.value).slice(0, -1)); manual.focus(); });
  $("btnBersih").addEventListener("click", function () { if (!busy) { scan.value = ""; manual.value = ""; $("err").hidden = true; manual.focus(); } });
  $("btnManual").addEventListener("click", function () { cariPasien((manual.value || scan.value).trim()); });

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
          if (!res.ok && res.d.kode === "ITER_BELUM_WAKTUNYA" && res.d.url) {
            window.location.assign(res.d.url);
            return;
          }
          if (!res.ok) throw new Error(res.d.pesan || "Gagal mencetak antrian.");
          var isWait = btn.dataset.jenis === "DITUNGGU";
          $("dJenis").textContent = isWait
            ? "Antrian Ditunggu (Ambil di Apotek)"
            : "Antrian Diantar (Kirim ke Rumah)";
          $("dNomor").textContent = res.d.nomor;
          $("dNorm").textContent = formatNorm(current.norm);
          $("dInstructionNumber").textContent = res.d.nomor;
          $("dInstructionAction").textContent = isWait ? "diambil di apotek" : "diantar";
          if (res.d.dicetak === false) {
            window.showGlobalNotice($("dNotice"), {
              type: "warning",
              title: "Nomor berhasil dibuat, tetapi struk belum tercetak.",
              message: "Silakan foto layar ini atau hubungi petugas terdekat."
            });
          }
          show("done");
          startReturnCountdown();
        })
        .catch(function (err) {
          clearTimeout(timeout);
          busy = false;
          document.querySelectorAll(".choice").forEach(function (b) { b.disabled = false; });
          showError($("errPick"), (err.name === "AbortError" ? "Permintaan ke server terlalu lama." : (err.message || "Gagal mencetak antrian.")) + " Tunggu sebentar lalu coba lagi atau hubungi petugas.");
        });
    });
  });
  $("btnBatal").addEventListener("click", reset);
  $("btnTutupDialog").addEventListener("click", reset);
  $("btnSelesai").addEventListener("click", reset);
  stepPick.addEventListener("cancel", function (event) { event.preventDefault(); reset(); });
  document.addEventListener("click", function () { if (!stepScan.hidden && !stepPick.open) scan.focus(); });
  reset();
})();
</script>
</body>
</html>
