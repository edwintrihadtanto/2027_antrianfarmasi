<?php
$kioskUrl = rtrim((string) parse_url(site_url('antrian'), PHP_URL_PATH), '/') . '/';
$logoUrl = rtrim((string) parse_url(base_url(), PHP_URL_PATH), '/') . '/assets/img/rssm.png';
$status = $status ?? 'not_found';
$displayNorm = strlen($norm) === 7
    ? substr($norm, 0, 1) . '-' . substr($norm, 1, 2) . '-' . substr($norm, 3, 2) . '-' . substr($norm, 5, 2)
    : $norm;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Informasi Jadwal ITER</title>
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
    }
    * { box-sizing: border-box; }
    html, body { min-height: 100%; margin: 0; }
    body { background: var(--bg); color: var(--ink); font-family: "Poppins", "Segoe UI", Arial, sans-serif; }
    [hidden] { display: none !important; }
    .topbar {
      height: 84px; display: flex; align-items: center; gap: 28px;
      padding: 0 40px; background: var(--surface); border-bottom: 1px solid var(--line);
    }
    .brand {
      display: flex; align-items: center; gap: 10px; min-width: 250px;
      color: var(--teal-dark); font-size: 23px; font-weight: 700; letter-spacing: .2px;
    }
    .brand-mark { width: 42px; height: 42px; flex: 0 0 42px; }
    .brand-mark img { width: 100%; height: 100%; display: block; object-fit: contain; }
    .step-title {
      min-height: 44px; display: flex; align-items: center; flex: 1;
      padding-left: 30px; border-left: 1px solid var(--line);
      font-size: 23px; font-weight: 700;
    }
    main {
      width: 100%; max-width: 1260px; margin: 0 auto; padding: 38px 28px 24px;
    }
    h1 { margin: 0 0 2px; font-size: 38px; line-height: 1.15; letter-spacing: -1.2px; }
    .sub { margin: 8px 0 22px; color: var(--muted); font-size: 20px; line-height: 1.4; }
    .warning-banner {
      display: flex; align-items: center; gap: 14px; padding: 18px 22px;
      border: 2px solid #ecd79a; border-radius: 18px; background: #fff7df;
    }
    .warning-banner svg { width: 30px; height: 30px; flex: 0 0 30px; fill: none; stroke: #c17a13; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    .warning-banner strong { display: block; font-size: 20px; }
    .warning-banner p { margin: 5px 0 0; color: var(--muted); font-size: 15px; line-height: 1.5; }
    .schedule-count { margin: 20px 0 12px; color: var(--muted); font-size: 16px; text-align: center; }
    .schedule-list {
      display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 18px; margin: 0 auto;
    }
    .schedule-date {
      min-width: 0; padding: 22px; border: 2px solid var(--line);
      border-radius: 18px; background: var(--surface); text-align: center;
    }
    .schedule-date--nearest {
      animation: nearest-border-blink 1s ease-in-out infinite;
    }
    @keyframes nearest-border-blink {
      0%, 100% { border-color: var(--teal); box-shadow: 0 0 0 0 rgba(15, 119, 116, .2); }
      50% { border-color: #e4a927; box-shadow: 0 0 0 4px rgba(228, 169, 39, .28); }
    }
    .schedule-badge {
      display: inline-block; padding: 6px 14px; border-radius: 999px;
      background: #e2f4ef; color: #247665; font-size: 14px; font-weight: 700;
    }
    .schedule-date--later .schedule-badge { background: #e8efff; color: #4569aa; }
    .calendar-icon { display: block; width: 68px; height: 68px; margin: 14px auto 0; fill: none; stroke: #228b79; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .schedule-date--later .calendar-icon { stroke: #8193b5; }
    .timeline { position: relative; width: 94px; height: 12px; margin: 8px auto 10px; }
    .timeline::before { content: ""; position: absolute; top: 5px; left: 5px; right: 5px; height: 3px; border-radius: 3px; background: #d7dfe7; }
    .timeline::after { content: ""; position: absolute; top: 2px; left: 2px; width: 9px; height: 9px; border: 2px solid #fff; border-radius: 50%; background: #2a927e; box-shadow: 0 0 0 1px #2a927e; }
    .timeline span { position: absolute; z-index: 1; top: 2px; right: 2px; width: 9px; height: 9px; border: 2px solid #fff; border-radius: 50%; background: #cbd5df; box-shadow: 0 0 0 1px #cbd5df; }
    .schedule-date--later .timeline::after { background: #97a5bc; box-shadow: 0 0 0 1px #97a5bc; }
    .schedule-date--later .timeline::before { background: #d7dfe7; }
    .schedule-label { margin: 0 0 4px; font-size: 16px; }
    .schedule-date .date-long { display: block; color: #203d68; font-size: clamp(24px, 3vw, 34px); font-weight: 700; line-height: 1.2; }
    .schedule-date .date-short { display: block; margin-top: 3px; color: var(--muted); font-size: 15px; }
    .schedule-state {
      display: inline-flex; align-items: center; gap: 7px; margin-top: 12px;
      padding: 7px 14px; border-radius: 999px; background: #fff0c8;
      color: #956417; font-size: 14px;
    }
    .schedule-date--later .schedule-state { background: #eef1f5; color: #68778b; }
    .schedule-state svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    .patient-meta {
      display: flex; justify-content: center; flex-wrap: wrap; gap: 8px 16px;
      width: fit-content; max-width: 100%; margin: 18px auto;
      padding: 9px 16px; border: 1px solid var(--line); border-radius: 12px;
      background: var(--surface); color: var(--muted); font-size: 14px;
    }
    .patient-meta span { display: inline-flex; align-items: center; gap: 7px; }
    .patient-meta svg { width: 18px; height: 18px; fill: var(--teal); }
    .important-info { padding: 18px 20px; border: 2px solid var(--line); border-radius: 18px; background: var(--surface); text-align: left; }
    .important-info h2 { display: flex; align-items: center; gap: 8px; margin: 0 0 8px; font-size: 18px; }
    .important-info h2 svg { width: 20px; height: 20px; flex: 0 0 20px; fill: #356bd6; }
    .important-info ul { margin: 0; padding-left: 20px; color: var(--muted); font-size: 15px; line-height: 1.6; }
    .return-link {
      display: inline-flex; justify-content: center; align-items: center; gap: 9px;
      min-height: 48px; margin-top: 20px; padding: 10px 22px;
      border-radius: 10px; background: var(--teal); color: #fff;
      font-size: 16px; font-weight: 700; text-decoration: none;
    }
    .return-link:hover { background: var(--teal-dark); }
    .return-link svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    .return-wrap { display: flex; justify-content: center; }
    .return-actions { display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 14px; }
    .return-countdown { margin: 0; color: var(--muted); font-size: 14px; }
    .return-countdown strong { color: var(--teal-dark); font-size: 18px; }
    .fallback { color: var(--muted); font-size: 17px; line-height: 1.5; }
    .fallback-content { padding: 28px; border: 2px solid var(--line); border-radius: 18px; background: var(--surface); text-align: center; }
    @media (max-width: 900px) {
      .topbar { height: 72px; padding: 0 18px; gap: 12px; }
      .brand { min-width: auto; font-size: 18px; }
      .brand-mark { width: 38px; height: 38px; flex-basis: 38px; }
      .step-title { padding-left: 16px; font-size: 17px; }
      main { padding: 28px 16px 16px; }
      h1 { font-size: 30px; }
      .sub { font-size: 16px; }
    }
    @media (max-width: 480px) {
      .topbar { height: auto; min-height: 82px; flex-direction: column; justify-content: center; gap: 4px; padding: 8px 12px; }
      .brand { justify-content: center; gap: 7px; font-size: 17px; }
      .brand-mark { width: 32px; height: 32px; flex-basis: 32px; }
      .step-title { min-height: 0; justify-content: center; padding: 0; border: 0; font-size: 14px; text-align: center; }
      main { padding: 22px 12px 16px; }
      h1 { font-size: 26px; }
      .sub { margin-bottom: 16px; font-size: 14px; }
      .warning-banner { align-items: flex-start; padding: 14px; }
      .warning-banner svg { width: 26px; height: 26px; flex-basis: 26px; }
      .warning-banner strong { font-size: 16px; }
      .warning-banner p { font-size: 13px; }
      .schedule-count { font-size: 14px; }
      .schedule-list { grid-template-columns: 1fr; gap: 12px; }
      .schedule-date { padding: 16px 12px; }
      .schedule-label { font-size: 14px; }
      .schedule-date .date-long { font-size: 26px; }
      .patient-meta { border-radius: 12px; font-size: 12px; }
      .important-info { padding: 14px; }
      .important-info h2 { font-size: 16px; }
      .important-info ul { font-size: 13px; }
      .return-actions { flex-direction: column; gap: 8px; }
      .return-countdown { font-size: 13px; }
    }
    @media (prefers-reduced-motion: reduce) {
      .schedule-date--nearest {
        animation: none;
        border-color: var(--teal);
        box-shadow: 0 0 0 3px rgba(15, 119, 116, .2);
      }
    }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="brand">
      <div class="brand-mark" aria-hidden="true">
        <img src="<?= esc($logoUrl, 'attr') ?>" alt="">
      </div>
      <span>RSUD dr. Soedono</span>
    </div>
    <div class="step-title">Informasi Jadwal Pengambilan ITER</div>
  </header>
  <main>
    <h1 id="scheduleTitle">
      <?= $status === 'not_due' ? 'JADWAL PENGAMBILAN OBAT ITER' : 'INFORMASI JADWAL PENGAMBILAN' ?>
    </h1>
    <p class="sub">
      <?= $status === 'not_due'
          ? 'Informasi jadwal pengambilan obat untuk nomor rekam medis Anda.'
          : 'Silakan periksa kembali informasi atau hubungi petugas apotek untuk mendapatkan bantuan.' ?>
    </p>
    <?php if ($status === 'not_due'): ?>
      <section aria-labelledby="scheduleTitle">
        <div class="warning-banner" role="status">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M12 3 2.8 19a1.4 1.4 0 0 0 1.2 2h16a1.4 1.4 0 0 0 1.2-2L12 3Z"></path>
            <path d="M12 9v4m0 3h.01"></path>
          </svg>
          <div>
            <strong>Belum Waktunya Pengambilan Obat</strong>
            <p>Jadwal pengambilan obat ITER Anda belum tiba. Silakan datang kembali ke apotek sesuai tanggal jadwal di bawah.</p>
          </div>
        </div>
        <p class="schedule-count">
          Ditemukan <?= count($jadwal) ?> jadwal pengambilan untuk
          <strong>Unit Asal: <?= esc((string) $asal_kd_unit) ?></strong>
        </p>
        <div class="schedule-list">
          <?php foreach ($jadwal as $index => $item): ?>
            <?php $iterKe = $item['iter_ke'] ?? ($index + 1); ?>
            <article class="schedule-date<?= $index === 0 ? ' schedule-date--nearest' : ' schedule-date--later' ?>">
              <span class="schedule-badge">
                <?= $index === 0 ? 'Jadwal Terdekat' : 'Jadwal Berikutnya' ?>
                (ITER ke-<?= esc((string) $iterKe) ?>)
              </span>
              <svg class="calendar-icon" viewBox="0 0 48 48" aria-hidden="true">
                <rect x="7" y="10" width="32" height="31" rx="4"></rect>
                <path d="M15 6v8m16-8v8M7 19h32"></path>
                <?php if ($index === 0): ?>
                  <circle cx="34" cy="35" r="9" fill="#fff"></circle>
                  <path d="M34 30v5l3 2"></path>
                <?php else: ?>
                  <rect x="29" y="30" width="13" height="11" rx="2" fill="#fff"></rect>
                  <path d="M32 30v-3a3.5 3.5 0 0 1 7 0v3"></path>
                <?php endif; ?>
              </svg>
              <div class="timeline"><span></span></div>
              <p class="schedule-label">Tanggal Pengambilan ITER ke-<?= esc((string) $iterKe) ?></p>
              <strong class="date-long"><?= esc(strtoupper($item['tanggal_panjang'])) ?></strong>
              <span class="date-short">(<?= esc($item['tanggal']) ?>)</span>
              <span class="schedule-state">
                <?php if ($index === 0): ?>
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v3m0 12v3M5.6 5.6l2.1 2.1m8.6 8.6 2.1 2.1M3 12h3m12 0h3"></path><circle cx="12" cy="12" r="7"></circle></svg>
                  Silakan datang mulai tanggal ini
                <?php else: ?>
                  <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg>
                  Belum dapat diambil
                <?php endif; ?>
              </span>
            </article>
          <?php endforeach; ?>
        </div>
        <div class="patient-meta">
          <span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm-8 9a8 8 0 0 1 16 0z"></path></svg>
            No. Rekam Medis: <strong><?= esc($displayNorm) ?></strong>
          </span>
          <span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V5l8-3 8 3v16h-6v-6h-4v6zM8 8h2m4 0h2m-8 4h2m4 0h2"></path></svg>
            Unit Asal: <strong><?= esc((string) $asal_kd_unit) ?></strong>
          </span>
        </div>
        <aside class="important-info">
          <h2><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M12 11v6m0-10h.01" stroke="#fff" stroke-width="2"></path></svg>Informasi Penting untuk Pasien:</h2>
          <ul>
            <li>Obat ITER hanya dapat diambil sesuai tanggal jadwal yang telah ditentukan dokter.</li>
            <li>Silakan kembali ke apotek terdekat mulai tanggal <?= esc($jadwal[0]['tanggal_panjang']) ?> untuk ITER ke-<?= esc((string) ($jadwal[0]['iter_ke'] ?? 1)) ?>.</li>
            <li>Harap membawa kartu pasien atau lembar resep ITER asli.</li>
            <li>Hubungi petugas informasi/apotek jika memerlukan bantuan.</li>
          </ul>
        </aside>
      </section>
    <?php else: ?>
      <section class="fallback-content" aria-labelledby="scheduleTitle">
        <?php if ($status === 'database_error'): ?>
          <p class="fallback">Jadwal pengambilan belum dapat diperiksa. Silakan coba kembali atau hubungi petugas apotek.</p>
        <?php elseif ($status === 'invalid'): ?>
          <p class="fallback">Nomor rekam medis tidak valid. Silakan scan atau masukkan kembali nomor rekam medis Anda.</p>
        <?php else: ?>
          <p class="fallback">Jadwal ITER mendatang tidak ditemukan. Silakan hubungi petugas apotek untuk mendapatkan bantuan.</p>
        <?php endif; ?>
      </section>
    <?php endif; ?>
    <div class="return-wrap">
      <div class="return-actions">
        <a class="return-link" id="returnLink" href="<?= esc($kioskUrl, 'attr') ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7"></path></svg>
          Kembali ke Kiosk
        </a>
        <p class="return-countdown" aria-live="polite">
          Otomatis kembali ke halaman awal dalam <strong id="returnCountdown">10</strong> detik
        </p>
      </div>
    </div>
  </main>
  <script>
    (function () {
      var countdown = document.getElementById('returnCountdown');
      var returnLink = document.getElementById('returnLink');
      var remaining = 10;
      var timer = window.setInterval(function () {
        remaining -= 1;
        countdown.textContent = String(remaining);

        if (remaining <= 0) {
          window.clearInterval(timer);
          window.location.assign(returnLink.href);
        }
      }, 1000);
    }());
  </script>
</body>
</html>
