<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/session.php';

// Ambil data tiket dari database dengan prepared statement
$stmt = $conn->prepare("SELECT * FROM tiket WHERE status='tersedia' AND stok > 0 ORDER BY harga ASC");
$stmt->execute();
$result_tiket = $stmt->get_result();

// Info konser (tanggal/waktu/lokasi) diambil dari data tiket yang paling dekat,
// jadi admin cukup atur lewat form Edit Tiket - tidak perlu tempat pengaturan terpisah.
$stmt_event = $conn->prepare("SELECT tanggal_event, waktu_event, lokasi FROM tiket ORDER BY tanggal_event ASC LIMIT 1");
$stmt_event->execute();
$event_info = $stmt_event->get_result()->fetch_assoc();

$event_tanggal_display = $event_info ? formatTanggal($event_info['tanggal_event']) : '-';
$event_waktu_display = $event_info ? formatWaktu($event_info['waktu_event']) : '-';
$event_lokasi_display = $event_info ? $event_info['lokasi'] : '-';
$event_datetime_iso = $event_info ? date('Y-m-d\TH:i:s', strtotime($event_info['tanggal_event'] . ' ' . $event_info['waktu_event'])) : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PENTAS.HUB — Tiket Konser & Music Festival</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --bg: #09090d;
            --bg-elevated: #111118;
            --surface: #15151e;
            --border: rgba(255, 255, 255, 0.09);
            --border-strong: rgba(255, 255, 255, 0.16);
            --text: #f5f2eb;
            --muted: #9e9aa6;
            --amber: #f59e0b;
            --amber-hover: #fbbf24;
            --crimson: #e11d48;
            --emerald: #10b981;
            --font-display: 'Space Grotesk', system-ui, sans-serif;
            --font-sans: 'Inter', system-ui, sans-serif;
            --font-mono: 'JetBrains Mono', ui-monospace, monospace;
        }

        * { box-sizing: border-box; }

        html { scroll-behavior: smooth; }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: var(--font-sans);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        #home, #tickets, #terms { scroll-margin-top: 84px; }

        .reveal {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }
        .reveal.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Navbar */
        .navbar {
            background: rgba(9, 9, 13, 0.82) !important;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--border);
            padding: 0.9rem 0;
            z-index: 1000;
        }

        .navbar-brand {
            font-family: var(--font-display);
            font-size: 1.25rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            color: var(--text) !important;
        }

        .navbar-brand span { color: var(--amber); }

        .nav-link {
            font-size: 0.84rem;
            font-weight: 500;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--muted) !important;
            margin: 0 6px;
            transition: color 0.2s ease;
        }

        .nav-link:hover { color: var(--text) !important; }

        .nav-cta {
            border: 1px solid var(--border-strong);
            border-radius: 999px;
            padding: 0.45rem 1.1rem !important;
            color: var(--text) !important;
            transition: border-color 0.2s ease, background 0.2s ease, color 0.2s ease;
        }

        .nav-cta:hover {
            border-color: var(--amber);
            background: rgba(245, 158, 11, 0.12);
            color: var(--amber-hover) !important;
        }

        /* Hero */
        .hero-section {
            position: relative;
            min-height: 92vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: 120px 0 80px;
            border-bottom: 1px solid var(--border);
        }

        .hero-bg {
            position: absolute;
            inset: 0;
            background-image:
                radial-gradient(ellipse 70% 55% at 50% 25%, rgba(245, 158, 11, 0.18), transparent 70%),
                linear-gradient(180deg, rgba(9, 9, 13, 0.62) 0%, rgba(9, 9, 13, 0.78) 65%, #09090d 100%),
                url('https://images.unsplash.com/photo-1540039155733-5bb30b53aa14?w=1920&q=80');
            background-size: cover;
            background-position: center;
            z-index: 0;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 820px;
            margin: 0 auto;
        }

        .live-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            border: 1px solid rgba(245, 158, 11, 0.35);
            background: rgba(245, 158, 11, 0.1);
            font-family: var(--font-mono);
            font-size: 0.74rem;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--amber-hover);
            margin-bottom: 1.5rem;
        }

        .live-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--crimson);
            box-shadow: 0 0 10px var(--crimson);
        }

        .hero-title {
            font-family: var(--font-display);
            font-size: clamp(2.5rem, 6.2vw, 4.8rem);
            font-weight: 700;
            line-height: 1.03;
            letter-spacing: -0.03em;
            color: var(--text);
            margin-bottom: 1rem;
        }

        .hero-subtitle {
            font-size: clamp(1rem, 2vw, 1.15rem);
            color: #d4d1da;
            max-width: 620px;
            margin: 0 auto 2rem;
            line-height: 1.6;
        }

        .hero-meta {
            display: inline-flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px 22px;
            padding: 12px 22px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: rgba(17, 17, 24, 0.72);
            backdrop-filter: blur(8px);
            font-size: 0.88rem;
            color: var(--text);
            margin-bottom: 2.2rem;
        }

        .hero-meta i { color: var(--amber); margin-right: 6px; }

        /* Countdown */
        .countdown-grid {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
            margin: 0 auto 2.4rem;
        }

        .countdown-box {
            min-width: 78px;
            padding: 14px 12px;
            border-radius: 14px;
            border: 1px solid var(--border);
            background: rgba(21, 21, 30, 0.82);
            backdrop-filter: blur(10px);
            text-align: center;
        }

        .countdown-number {
            display: block;
            font-family: var(--font-mono);
            font-size: 1.75rem;
            font-weight: 700;
            line-height: 1;
            font-variant-numeric: tabular-nums;
            color: var(--text);
        }

        .countdown-label {
            display: block;
            margin-top: 6px;
            font-family: var(--font-mono);
            font-size: 0.68rem;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--muted);
        }

        /* Buttons */
        .btn-primary-stage {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: var(--amber);
            color: #0b0a08;
            font-weight: 600;
            font-size: 0.92rem;
            padding: 13px 28px;
            border-radius: 10px;
            border: none;
            text-decoration: none;
            transition: background 0.2s ease, transform 0.2s ease;
        }

        .btn-primary-stage:hover {
            background: var(--amber-hover);
            color: #0b0a08;
            transform: translateY(-2px);
        }

        .btn-outline-stage {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.04);
            color: var(--text);
            font-weight: 500;
            font-size: 0.92rem;
            padding: 13px 26px;
            border-radius: 10px;
            border: 1px solid var(--border-strong);
            text-decoration: none;
            transition: border-color 0.2s ease, background 0.2s ease, transform 0.2s ease;
        }

        .btn-outline-stage:hover {
            border-color: var(--amber);
            background: rgba(245, 158, 11, 0.08);
            color: var(--text);
            transform: translateY(-2px);
        }

        /* Section headers */
        .section-eyebrow {
            font-family: var(--font-mono);
            font-size: 0.74rem;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--amber);
            margin-bottom: 0.6rem;
            display: block;
        }

        .section-title {
            font-family: var(--font-display);
            font-size: clamp(1.9rem, 3.6vw, 2.75rem);
            font-weight: 700;
            letter-spacing: -0.025em;
            color: var(--text);
            margin-bottom: 0.75rem;
        }

        .section-desc {
            color: var(--muted);
            max-width: 560px;
            margin: 0 auto 3rem;
            font-size: 0.96rem;
            line-height: 1.65;
        }

        /* Ticket Stub Cards */
        .ticket-section {
            padding: 96px 0;
            background: var(--bg);
        }

        .ticket-card {
            position: relative;
            display: flex;
            flex-direction: column;
            height: 100%;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 28px;
            transition: border-color 0.25s ease, transform 0.25s ease;
        }

        .ticket-card:hover {
            transform: translateY(-5px);
            border-color: rgba(245, 158, 11, 0.5);
        }

        .ticket-card.tier-vvip {
            border-color: rgba(225, 29, 72, 0.42);
            background: linear-gradient(180deg, rgba(225, 29, 72, 0.08) 0%, var(--surface) 45%);
        }

        .ticket-card.tier-vip {
            border-color: rgba(245, 158, 11, 0.38);
            background: linear-gradient(180deg, rgba(245, 158, 11, 0.08) 0%, var(--surface) 45%);
        }

        .tier-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 999px;
            font-family: var(--font-mono);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            width: fit-content;
        }

        .badge-vvip {
            background: rgba(225, 29, 72, 0.16);
            color: #fda4af;
            border: 1px solid rgba(225, 29, 72, 0.4);
        }

        .badge-vip {
            background: rgba(245, 158, 11, 0.16);
            color: #fcd34d;
            border: 1px solid rgba(245, 158, 11, 0.4);
        }

        .badge-festival {
            background: rgba(255, 255, 255, 0.07);
            color: #e4e4e7;
            border: 1px solid var(--border-strong);
        }

        .ticket-price {
            font-family: var(--font-display);
            font-size: 2rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
            color: var(--text);
            margin: 18px 0 10px;
        }

        .ticket-desc {
            font-size: 0.9rem;
            line-height: 1.6;
            color: var(--muted);
            margin-bottom: 18px;
        }

        .ticket-divider {
            position: relative;
            border-top: 1px dashed var(--border-strong);
            margin: 4px 0 18px;
        }

        .ticket-meta {
            display: flex;
            flex-direction: column;
            gap: 9px;
            font-size: 0.86rem;
            color: var(--muted);
            margin-bottom: 22px;
            flex: 1;
        }

        .ticket-meta i {
            color: var(--amber);
            width: 16px;
            text-align: center;
            margin-right: 6px;
        }

        .stock-ok {
            color: #6ee7b7;
            font-family: var(--font-mono);
            font-weight: 600;
        }

        /* Stage Photo Banner */
        .foto-section {
            position: relative;
            height: 62vh;
            min-height: 320px;
            overflow: hidden;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
        }

        .foto-section img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 62%;
            display: block;
        }

        .foto-section::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(9, 9, 13, 0.55) 0%, transparent 35%, transparent 65%, rgba(9, 9, 13, 0.72) 100%);
            pointer-events: none;
        }

        /* Terms */
        #terms {
            padding: 96px 0;
            background: var(--bg-elevated);
        }

        .terms-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .terms-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 28px;
            transition: border-color 0.25s ease;
        }

        .terms-card:hover { border-color: var(--border-strong); }

        .terms-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(245, 158, 11, 0.12);
            border: 1px solid rgba(245, 158, 11, 0.28);
            color: var(--amber);
            font-size: 1.15rem;
            margin-bottom: 18px;
        }

        .terms-title {
            font-family: var(--font-display);
            font-size: 1.15rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 14px;
        }

        .terms-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .terms-list li {
            font-size: 0.88rem;
            line-height: 1.6;
            color: var(--muted);
            padding-left: 16px;
            position: relative;
        }

        .terms-list li::before {
            content: "";
            position: absolute;
            left: 0;
            top: 9px;
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: var(--amber);
        }

        /* Footer */
        .footer {
            background: #060609;
            border-top: 1px solid var(--border);
            padding: 48px 0 36px;
            color: var(--muted);
        }

        .footer-brand {
            font-family: var(--font-display);
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text);
            letter-spacing: 0.03em;
        }
        .footer-brand span { color: var(--amber); }

        .footer-menu {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        .footer-menu a {
            color: var(--muted);
            text-decoration: none;
            font-size: 0.88rem;
            transition: color 0.2s ease;
        }

        .footer-menu a:hover { color: var(--text); }

        .footer-social a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: 1px solid var(--border);
            color: var(--muted);
            text-decoration: none;
            transition: border-color 0.2s ease, color 0.2s ease;
        }

        .footer-social a:hover {
            border-color: var(--amber);
            color: var(--amber);
        }

        @media (max-width: 768px) {
            .hero-section { min-height: auto; padding: 112px 0 64px; }
            .hero-meta { border-radius: 14px; padding: 12px 16px; }
            .countdown-box { min-width: 68px; padding: 12px 8px; }
            .countdown-number { font-size: 1.4rem; }
            .ticket-section, #terms { padding: 64px 0; }
            .foto-section { height: 38vh; min-height: 220px; }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                PENTAS<span>.HUB</span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link" href="#home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#tickets">Tiket</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#terms">Ketentuan</a>
                    </li>
                    <?php if(isLoggedIn()): ?>
                        <?php if(isAdmin()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="admin/dashboard.php">Dashboard Admin</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="user/dashboard.php">Tiket Saya</a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item ms-lg-2">
                            <a class="nav-link nav-cta" href="logout.php">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item ms-lg-2">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link nav-cta" href="register.php">Daftar</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero -->
    <section id="home" class="hero-section">
        <div class="hero-bg"></div>
        <div class="container">
            <div class="hero-content text-center">
                <div class="live-pill">
                    <span class="live-dot" aria-hidden="true"></span>
                    <span>Live Music Festival</span>
                </div>

                <h1 class="hero-title">TIKET KONSER FEATS</h1>
                <p class="hero-subtitle">
                    Pilih kategori tiket Festival, VIP, atau VVIP — konfirmasi pembayaran langsung lewat dashboard dan terima e-ticket QR otomatis.
                </p>

                <div class="hero-meta">
                    <span><i class="fas fa-calendar-day"></i><?= htmlspecialchars($event_tanggal_display) ?></span>
                    <span><i class="fas fa-clock"></i><?= htmlspecialchars($event_waktu_display) ?> – Selesai</span>
                    <span><i class="fas fa-location-dot"></i><?= htmlspecialchars($event_lokasi_display) ?></span>
                </div>

                <div id="countdown" class="countdown-grid">
                    <div class="countdown-box">
                        <span class="countdown-number" id="days">00</span>
                        <span class="countdown-label">Hari</span>
                    </div>
                    <div class="countdown-box">
                        <span class="countdown-number" id="hours">00</span>
                        <span class="countdown-label">Jam</span>
                    </div>
                    <div class="countdown-box">
                        <span class="countdown-number" id="minutes">00</span>
                        <span class="countdown-label">Menit</span>
                    </div>
                    <div class="countdown-box">
                        <span class="countdown-number" id="seconds">00</span>
                        <span class="countdown-label">Detik</span>
                    </div>
                </div>

                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="#tickets" class="btn-primary-stage">
                        <i class="fas fa-ticket"></i>
                        Lihat Harga Tiket
                    </a>
                    <a href="#terms" class="btn-outline-stage">
                        Syarat &amp; Ketentuan
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Tickets -->
    <section id="tickets" class="ticket-section">
        <div class="container">
            <div class="text-center">
                <span class="section-eyebrow">Ticket Tiers</span>
                <h2 class="section-title">Daftar Harga Tiket</h2>
                <p class="section-desc">
                    Semua harga sudah final per orang. Stok tiket diperbarui langsung dari database.
                </p>
            </div>

            <?php if($result_tiket->num_rows > 0): ?>
            <div class="row g-4 justify-content-center">
                <?php while($tiket = $result_tiket->fetch_assoc()):
                    $jenis = strtoupper(trim($tiket['jenis_tiket']));
                    $tierClass = $jenis === 'VVIP' ? 'tier-vvip' : ($jenis === 'VIP' ? 'tier-vip' : '');
                    $badgeClass = $jenis === 'VVIP' ? 'badge-vvip' : ($jenis === 'VIP' ? 'badge-vip' : 'badge-festival');
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="ticket-card <?= $tierClass ?>">
                        <span class="tier-badge <?= $badgeClass ?>">
                            <?= htmlspecialchars($tiket['jenis_tiket']) ?>
                        </span>

                        <div class="ticket-price">
                            <?= formatRupiah($tiket['harga']) ?>
                        </div>

                        <div class="ticket-desc">
                            <?= nl2br(htmlspecialchars($tiket['deskripsi'])) ?>
                        </div>

                        <div class="ticket-divider"></div>

                        <div class="ticket-meta">
                            <div>
                                <i class="fas fa-calendar"></i>
                                <?= formatTanggal($tiket['tanggal_event']) ?>
                            </div>
                            <div>
                                <i class="fas fa-clock"></i>
                                <?= formatWaktu($tiket['waktu_event']) ?>
                            </div>
                            <div>
                                <i class="fas fa-ticket"></i>
                                Tersisa <span class="stock-ok"><?= (int)$tiket['stok'] ?></span> tiket
                            </div>
                        </div>

                        <?php if(isLoggedIn() && isUser()): ?>
                            <a href="user/pesan_tiket.php?id=<?= (int)$tiket['id'] ?>" class="btn-primary-stage w-100">
                                Pesan Sekarang
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        <?php else: ?>
                            <a href="login.php" class="btn-outline-stage w-100">
                                Login untuk Pesan
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-ticket" style="font-size: 3rem; color: var(--amber);"></i>
                    <h4 class="mt-3" style="font-family: var(--font-display);">Tiket Belum Tersedia</h4>
                    <p class="mt-2" style="color: var(--muted);">Kategori tiket akan segera dibuka kembali.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Full-bleed Stage Photo -->
    <section class="foto-section">
        <img src="assets/image/base.jpg" alt="Suasana panggung konser" loading="lazy">
    </section>

    <!-- Terms & Conditions (Concert-specific) -->
    <section id="terms">
        <div class="container">
            <div class="text-center">
                <span class="section-eyebrow">Information</span>
                <h2 class="section-title">Syarat &amp; Ketentuan</h2>
                <p class="section-desc">
                    Mohon baca ketentuan singkat di bawah sebelum memesan dan datang ke lokasi acara.
                </p>
            </div>

            <div class="terms-cards">
                <div class="terms-card">
                    <div class="terms-icon">
                        <i class="fas fa-qrcode"></i>
                    </div>
                    <h3 class="terms-title">E-Ticket &amp; Check-In</h3>
                    <ul class="terms-list">
                        <li>E-ticket dan kode pesanan muncul di menu Tiket Saya setelah pembayaran diverifikasi admin.</li>
                        <li>Siapkan e-ticket beserta kartu identitas (KTP/SIM/Kartu Pelajar) saat penukaran gelang masuk.</li>
                        <li>Satu kode tiket hanya berlaku untuk satu kali pemindaian di gerbang venue.</li>
                    </ul>
                </div>

                <div class="terms-card">
                    <div class="terms-icon">
                        <i class="fas fa-shield-halved"></i>
                    </div>
                    <h3 class="terms-title">Ketentuan Arena</h3>
                    <ul class="terms-list">
                        <li>Dilarang membawa senjata tajam, botol kaca, kembang api, atau barang terlarang ke area konser.</li>
                        <li>Pengunjung bertanggung jawab atas barang bawaan pribadi masing-masing selama acara berlangsung.</li>
                        <li>Ikuti arahan panitia dan petugas keamanan demi kenyamanan bersama di area panggung.</li>
                    </ul>
                </div>

                <div class="terms-card">
                    <div class="terms-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h3 class="terms-title">Pembayaran &amp; Bantuan</h3>
                    <ul class="terms-list">
                        <li>Pastikan kategori tiket (Festival/VIP/VVIP) dan jumlah sudah benar sebelum upload bukti transfer.</li>
                        <li>Jika jadwal acara berubah karena kondisi darurat/force majeure, informasi resmi diumumkan lewat kontak penyelenggara.</li>
                        <li>Butuh bantuan pesanan? Hubungi admin lewat WhatsApp resmi di bawah.</li>
                    </ul>
                </div>
            </div>

            <div class="text-center mt-5">
                <a href="https://wa.me/6281266520389" class="btn-primary-stage" target="_blank" rel="noopener noreferrer">
                    <i class="fab fa-whatsapp"></i>
                    Chat WhatsApp Panitia
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-4 pb-4 border-bottom" style="border-color: var(--border) !important;">
                <div>
                    <div class="footer-brand">PENTAS<span>.HUB</span></div>
                    <div style="font-size: 0.85rem; margin-top: 4px;">Tiket Konser &amp; Music Festival</div>
                </div>
                <ul class="footer-menu">
                    <li><a href="#home">Home</a></li>
                    <li><a href="#tickets">Tiket</a></li>
                    <li><a href="#terms">Ketentuan</a></li>
                    <li><a href="login.php">Login</a></li>
                </ul>
                <div class="footer-social d-flex gap-2">
                    <a href="https://wa.me/6281266520389" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" aria-label="TikTok"><i class="fab fa-tiktok"></i></a>
                    <a href="#" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 pt-3" style="font-size: 0.82rem;">
                <span>&copy; 2026 PENTAS.HUB — TIKET KONSER FEATS.</span>
                <span>support@tiketkonserfeats.com · +62 812-6652-0389</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        const targetDate = new Date('<?= $event_datetime_iso ? $event_datetime_iso . '+07:00' : '' ?>');

        function updateCountdown() {
            const countdownEl = document.getElementById('countdown');
            if (!countdownEl || isNaN(targetDate.getTime())) return;
            const now = new Date();
            const diff = targetDate - now;

            if (diff <= 0) {
                countdownEl.innerHTML =
                    '<div class="live-pill mb-0"><span class="live-dot"></span><span>Acara Sedang Berlangsung</span></div>';
                return;
            }

            const days = Math.floor(diff / (1000 * 60 * 60 * 24));
            const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((diff % (1000 * 60)) / 1000);

            document.getElementById('days').textContent = String(days).padStart(2, '0');
            document.getElementById('hours').textContent = String(hours).padStart(2, '0');
            document.getElementById('minutes').textContent = String(minutes).padStart(2, '0');
            document.getElementById('seconds').textContent = String(seconds).padStart(2, '0');
        }

        updateCountdown();
        setInterval(updateCountdown, 1000);
    </script>
    <script src="assets/js/scroll-effects.js"></script>
</body>
</html>
