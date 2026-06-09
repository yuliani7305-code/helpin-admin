<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="HELP-IN adalah aplikasi untuk menemukan jasa rumah, memesan pekerja tepercaya, melacak pesanan, chat, dan membayar dengan mudah.">
    <title>HELP-IN - Aplikasi Jasa Rumah Siap Bantu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --blue: #1d4ed8;
            --blue-deep: #0f2f78;
            --teal: #0f766e;
            --green: #16a34a;
            --amber: #f59e0b;
            --coral: #f97357;
            --ink: #102033;
            --muted: #64748b;
            --line: #dbe5ef;
            --paper: #ffffff;
            --soft: #f6f9fc;
            --shadow: 0 20px 60px rgba(16, 32, 51, .16);
        }

        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--ink);
            background: var(--paper);
            line-height: 1.6;
        }

        a { color: inherit; text-decoration: none; }
        img { display: block; max-width: 100%; }

        .page-shell { overflow: hidden; }
        .container {
            width: min(1160px, calc(100% - 40px));
            margin: 0 auto;
        }

        .top-nav {
            position: fixed;
            inset: 0 0 auto 0;
            z-index: 20;
            height: 74px;
            display: flex;
            align-items: center;
            background: rgba(255, 255, 255, .88);
            border-bottom: 1px solid rgba(219, 229, 239, .76);
            backdrop-filter: blur(16px);
        }

        .nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 900;
            letter-spacing: 0;
            color: var(--blue-deep);
        }

        .brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--blue);
            color: #fff;
            box-shadow: 0 10px 24px rgba(29, 78, 216, .28);
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 24px;
            color: #334155;
            font-size: 14px;
            font-weight: 700;
        }

        .nav-links a:hover { color: var(--blue); }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .mobile-toggle {
            display: none;
            width: 42px;
            height: 42px;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink);
            cursor: pointer;
        }

        .btn {
            min-height: 46px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border-radius: 8px;
            border: 1px solid transparent;
            padding: 0 18px;
            font-size: 14px;
            font-weight: 800;
            line-height: 1;
            transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease, background .18s ease;
            white-space: nowrap;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 30px rgba(16, 32, 51, .14);
        }

        .btn-primary {
            background: var(--blue);
            color: #fff;
            box-shadow: 0 14px 28px rgba(29, 78, 216, .25);
        }

        .btn-light {
            background: #fff;
            color: var(--blue-deep);
            border-color: rgba(255, 255, 255, .7);
        }

        .btn-outline {
            background: rgba(255, 255, 255, .12);
            color: #fff;
            border-color: rgba(255, 255, 255, .52);
        }

        .btn-ghost {
            background: #fff;
            color: var(--ink);
            border-color: var(--line);
        }

        .btn-disabled {
            cursor: not-allowed;
            color: #94a3b8;
            background: #f1f5f9;
            border-color: #e2e8f0;
            box-shadow: none;
        }

        .hero {
            min-height: 88svh;
            position: relative;
            display: flex;
            align-items: center;
            isolation: isolate;
            background-image: url("{{ asset('images/helpin-landing-hero.png') }}");
            background-size: cover;
            background-position: center right;
            padding: 132px 0 68px;
        }

        .hero::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: -1;
            background: rgba(5, 16, 35, .34);
        }

        .hero::after {
            content: "";
            position: absolute;
            inset: 0;
            z-index: -1;
            background: linear-gradient(90deg, rgba(5, 18, 38, .94) 0%, rgba(5, 18, 38, .72) 39%, rgba(5, 18, 38, .18) 72%, rgba(5, 18, 38, .08) 100%);
        }

        .hero-content {
            width: min(660px, 100%);
            color: #fff;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 18px;
            padding: 8px 12px;
            border-radius: 8px;
            background: rgba(255, 255, 255, .13);
            border: 1px solid rgba(255, 255, 255, .22);
            color: #e0f2fe;
            font-size: 13px;
            font-weight: 800;
        }

        h1 {
            margin: 0;
            font-size: clamp(52px, 8vw, 94px);
            line-height: .92;
            letter-spacing: 0;
            font-weight: 900;
        }

        .hero-lead {
            max-width: 610px;
            margin: 22px 0 0;
            color: #e5edf7;
            font-size: clamp(17px, 2.1vw, 22px);
            line-height: 1.65;
            font-weight: 500;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 34px;
        }

        .hero-points {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 28px;
        }

        .hero-point {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 36px;
            padding: 0 12px;
            border-radius: 8px;
            background: rgba(255, 255, 255, .12);
            color: #f8fafc;
            font-size: 13px;
            font-weight: 700;
        }

        .hero-point i { color: #7dd3fc; }

        .trust-band {
            background: #fff;
            border-bottom: 1px solid var(--line);
        }

        .trust-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1px;
            background: var(--line);
        }

        .trust-item {
            min-height: 116px;
            padding: 26px 24px;
            background: #fff;
        }

        .trust-value {
            display: block;
            font-size: 28px;
            line-height: 1;
            font-weight: 900;
            color: var(--blue-deep);
        }

        .trust-label {
            display: block;
            margin-top: 8px;
            color: var(--muted);
            font-size: 13px;
            font-weight: 700;
        }

        .section {
            padding: 86px 0;
        }

        .section-soft { background: var(--soft); }

        .section-head {
            display: flex;
            align-items: end;
            justify-content: space-between;
            gap: 28px;
            margin-bottom: 34px;
        }

        .section-kicker {
            display: inline-flex;
            margin-bottom: 12px;
            color: var(--teal);
            font-size: 13px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .08em;
        }

        h2 {
            margin: 0;
            max-width: 720px;
            font-size: clamp(31px, 4vw, 48px);
            line-height: 1.08;
            letter-spacing: 0;
        }

        .section-copy {
            max-width: 450px;
            margin: 0;
            color: var(--muted);
            font-weight: 500;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        .feature-card,
        .step-card,
        .download-panel,
        .faq-item {
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 1px 0 rgba(16, 32, 51, .04);
        }

        .feature-card {
            padding: 24px;
            min-height: 238px;
        }

        .feature-icon {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 24px;
            color: #fff;
            font-size: 19px;
        }

        .feature-icon.blue { background: var(--blue); }
        .feature-icon.teal { background: var(--teal); }
        .feature-icon.green { background: var(--green); }
        .feature-icon.amber { background: var(--amber); }
        .feature-icon.coral { background: var(--coral); }
        .feature-icon.ink { background: var(--ink); }

        .feature-card h3,
        .step-card h3,
        .download-panel h3,
        .faq-item h3 {
            margin: 0 0 10px;
            font-size: 19px;
            line-height: 1.25;
            letter-spacing: 0;
        }

        .feature-card p,
        .step-card p,
        .download-panel p,
        .faq-item p {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
            font-weight: 500;
        }

        .split {
            display: grid;
            grid-template-columns: .9fr 1.1fr;
            gap: 40px;
            align-items: center;
        }

        .app-visual {
            position: relative;
            min-height: 520px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: var(--shadow);
            background-image: url("{{ asset('images/helpin-landing-hero.png') }}");
            background-size: cover;
            background-position: center;
        }

        .app-visual::after {
            content: "";
            position: absolute;
            inset: 0;
            background: rgba(9, 33, 63, .14);
        }

        .steps {
            display: grid;
            gap: 14px;
        }

        .step-card {
            display: grid;
            grid-template-columns: 52px 1fr;
            gap: 16px;
            padding: 20px;
            align-items: start;
        }

        .step-number {
            width: 44px;
            height: 44px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #e0f2fe;
            color: var(--blue-deep);
            font-weight: 900;
        }

        .audience {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .audience-card {
            min-height: 338px;
            padding: 30px;
            border-radius: 8px;
            color: #fff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            position: relative;
        }

        .audience-card.customer { background: #123c7a; }
        .audience-card.worker { background: #0f5f55; }

        .audience-card h3 {
            margin: 0 0 12px;
            font-size: 28px;
            letter-spacing: 0;
            position: relative;
            z-index: 1;
        }

        .audience-card p {
            max-width: 480px;
            margin: 0;
            color: rgba(255, 255, 255, .82);
            position: relative;
            z-index: 1;
        }

        .audience-list {
            display: grid;
            gap: 10px;
            margin-top: 28px;
            position: relative;
            z-index: 1;
        }

        .audience-list span {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            font-weight: 800;
        }

        .download-section {
            background: #102033;
            color: #fff;
        }

        .download-layout {
            display: grid;
            grid-template-columns: .95fr 1.05fr;
            gap: 40px;
            align-items: center;
        }

        .download-section .section-kicker { color: #8ee8db; }
        .download-section .section-copy { color: #cbd5e1; }

        .download-buttons {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-top: 28px;
        }

        .store-button {
            min-height: 78px;
            padding: 14px 16px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, .18);
            background: rgba(255, 255, 255, .1);
            display: flex;
            align-items: center;
            gap: 14px;
            color: #fff;
            transition: transform .18s ease, background .18s ease;
        }

        .store-button:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, .16);
        }

        .store-button.disabled {
            opacity: .62;
            cursor: not-allowed;
        }

        .store-button i {
            width: 34px;
            font-size: 28px;
            text-align: center;
        }

        .store-button small {
            display: block;
            color: #cbd5e1;
            font-size: 12px;
            font-weight: 700;
        }

        .store-button strong {
            display: block;
            font-size: 15px;
            line-height: 1.2;
        }

        .download-panel {
            padding: 28px;
            background: #fff;
            color: var(--ink);
        }

        .download-panel-list {
            display: grid;
            gap: 12px;
            margin-top: 20px;
        }

        .download-panel-list span {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #334155;
            font-size: 14px;
            font-weight: 700;
        }

        .download-panel-list i { color: var(--green); }

        .faq-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        .faq-item { padding: 24px; }

        .site-footer {
            padding: 32px 0;
            border-top: 1px solid var(--line);
            background: #fff;
            color: var(--muted);
        }

        .footer-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            font-size: 13px;
            font-weight: 700;
        }

        .footer-links {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        @media (max-width: 980px) {
            .nav-links {
                position: fixed;
                left: 20px;
                right: 20px;
                top: 84px;
                display: none;
                flex-direction: column;
                align-items: stretch;
                gap: 0;
                padding: 10px;
                border-radius: 8px;
                border: 1px solid var(--line);
                background: #fff;
                box-shadow: var(--shadow);
            }

            body.nav-open .nav-links { display: flex; }

            .nav-links a {
                padding: 13px 12px;
                border-radius: 8px;
            }

            .nav-links a:hover { background: #f1f5f9; }
            .mobile-toggle { display: inline-flex; align-items: center; justify-content: center; }
            .nav-actions .btn-ghost { display: none; }

            .hero {
                min-height: 90svh;
                background-position: 68% center;
            }

            .hero::after {
                background: rgba(5, 18, 38, .72);
            }

            .trust-grid,
            .feature-grid,
            .faq-grid,
            .audience,
            .split,
            .download-layout {
                grid-template-columns: 1fr;
            }

            .section-head {
                display: block;
            }

            .section-copy {
                margin-top: 14px;
            }

            .app-visual {
                min-height: 380px;
            }

            .download-buttons {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            .container { width: min(100% - 28px, 1160px); }
            .top-nav { height: 68px; }
            .brand span:last-child { font-size: 15px; }
            .hero {
                min-height: 88svh;
                padding: 104px 0 46px;
            }

            h1 { font-size: clamp(46px, 16vw, 68px); }
            .hero-lead { font-size: 16px; }
            .hero-actions .btn { width: 100%; }
            .hero-points { gap: 8px; }
            .hero-point { width: 100%; justify-content: center; }
            .section { padding: 58px 0; }
            .trust-grid { gap: 0; }
            .trust-item { min-height: 98px; padding: 20px; }
            .feature-card { min-height: 0; }
            .step-card { grid-template-columns: 44px 1fr; padding: 16px; }
            .audience-card { min-height: 300px; padding: 24px; }
            .footer-inner { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>
    @php
        $hasAndroid = filled($androidUrl);
        $hasIos = filled($iosUrl);
        $hasApk = filled($apkUrl);
    @endphp

    <div class="page-shell">
        <header class="top-nav">
            <div class="container nav-inner">
                <a class="brand" href="{{ route('landing') }}" aria-label="HELP-IN">
                    <span class="brand-mark"><i class="fa-solid fa-handshake-angle"></i></span>
                    <span>HELP-IN</span>
                </a>

                <nav class="nav-links" id="siteNav" aria-label="Navigasi utama">
                    <a href="#fitur">Fitur</a>
                    <a href="#cara-kerja">Cara Kerja</a>
                    <a href="#download">Download</a>
                    <a href="#faq">FAQ</a>
                </nav>

                <div class="nav-actions">
                    <a class="btn btn-ghost" href="{{ route('login') }}"><i class="fa-solid fa-user-shield"></i> Admin</a>
                    <a class="btn btn-primary" href="{{ $primaryDownloadUrl }}" id="navDownload"><i class="fa-solid fa-download"></i> Unduh</a>
                    <button class="mobile-toggle" type="button" id="mobileToggle" aria-label="Buka menu">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                </div>
            </div>
        </header>

        <main>
            <section class="hero" aria-label="HELP-IN landing page">
                <div class="container">
                    <div class="hero-content">
                        <span class="eyebrow"><i class="fa-solid fa-location-dot"></i> Aplikasi jasa rumah dalam genggaman</span>
                        <h1>HELP-IN</h1>
                        <p class="hero-lead">
                            Temukan pekerja jasa rumah, pesan layanan, pantau lokasi, chat langsung, dan bayar pesanan dari satu aplikasi yang praktis untuk customer maupun worker.
                        </p>
                        <div class="hero-actions">
                            <a class="btn btn-light" href="{{ $primaryDownloadUrl }}" id="heroDownload"><i class="fa-solid fa-mobile-screen-button"></i> Download Aplikasi</a>
                            <a class="btn btn-outline" href="#fitur"><i class="fa-solid fa-circle-info"></i> Lihat Fitur</a>
                        </div>
                        <div class="hero-points" aria-label="Keunggulan utama">
                            <span class="hero-point"><i class="fa-solid fa-shield-halved"></i> Pekerja terverifikasi</span>
                            <span class="hero-point"><i class="fa-solid fa-comments"></i> Chat pesanan</span>
                            <span class="hero-point"><i class="fa-solid fa-wallet"></i> Pembayaran mudah</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="trust-band" aria-label="Ringkasan HELP-IN">
                <div class="container">
                    <div class="trust-grid">
                        <div class="trust-item">
                            <span class="trust-value">1</span>
                            <span class="trust-label">Aplikasi untuk customer dan worker</span>
                        </div>
                        <div class="trust-item">
                            <span class="trust-value">24/7</span>
                            <span class="trust-label">Pesan layanan saat dibutuhkan</span>
                        </div>
                        <div class="trust-item">
                            <span class="trust-value">IDR</span>
                            <span class="trust-label">Transaksi lokal dan transparan</span>
                        </div>
                        <div class="trust-item">
                            <span class="trust-value">API</span>
                            <span class="trust-label">Siap terhubung dengan mobile app</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="section" id="fitur">
                <div class="container">
                    <div class="section-head">
                        <div>
                            <span class="section-kicker">Fitur Utama</span>
                            <h2>Semua kebutuhan jasa rumah dibuat lebih mudah.</h2>
                        </div>
                        <p class="section-copy">HELP-IN mempertemukan pengguna dengan penyedia jasa, lalu menjaga proses pesanan tetap jelas dari awal sampai selesai.</p>
                    </div>

                    <div class="feature-grid">
                        <article class="feature-card">
                            <span class="feature-icon blue"><i class="fa-solid fa-magnifying-glass-location"></i></span>
                            <h3>Cari pekerja sesuai layanan</h3>
                            <p>Pilih kategori jasa, lihat profil worker, cek rating, dan pesan bantuan yang sesuai kebutuhan rumah.</p>
                        </article>
                        <article class="feature-card">
                            <span class="feature-icon teal"><i class="fa-solid fa-route"></i></span>
                            <h3>Tracking lokasi pesanan</h3>
                            <p>Pantau posisi terbaru worker sehingga pengguna tahu progres layanan secara lebih tenang.</p>
                        </article>
                        <article class="feature-card">
                            <span class="feature-icon green"><i class="fa-solid fa-message"></i></span>
                            <h3>Chat langsung</h3>
                            <p>Customer dan worker bisa berkomunikasi dalam konteks pesanan, termasuk lampiran foto pekerjaan.</p>
                        </article>
                        <article class="feature-card">
                            <span class="feature-icon amber"><i class="fa-solid fa-credit-card"></i></span>
                            <h3>Pembayaran digital</h3>
                            <p>Dukungan metode pembayaran dan status transaksi membuat proses pembayaran lebih rapi.</p>
                        </article>
                        <article class="feature-card">
                            <span class="feature-icon coral"><i class="fa-solid fa-star-half-stroke"></i></span>
                            <h3>Rating dan ulasan</h3>
                            <p>Setelah layanan selesai, pengguna dapat memberi ulasan untuk menjaga kualitas ekosistem HELP-IN.</p>
                        </article>
                        <article class="feature-card">
                            <span class="feature-icon ink"><i class="fa-solid fa-user-check"></i></span>
                            <h3>Verifikasi worker</h3>
                            <p>Worker dapat mengajukan verifikasi, sementara admin mengelola statusnya melalui dashboard.</p>
                        </article>
                    </div>
                </div>
            </section>

            <section class="section section-soft" id="cara-kerja">
                <div class="container split">
                    <div>
                        <span class="section-kicker">Cara Kerja</span>
                        <h2>Pesan layanan tanpa proses yang rumit.</h2>
                        <p class="section-copy">Alur HELP-IN dibuat sederhana agar pengguna bisa fokus pada kebutuhan rumah, bukan bolak-balik mengurus detail pesanan.</p>
                    </div>
                    <div class="steps">
                        <article class="step-card">
                            <span class="step-number">01</span>
                            <div>
                                <h3>Download dan daftar akun</h3>
                                <p>Masuk sebagai customer untuk memesan jasa, atau sebagai worker untuk menerima pekerjaan.</p>
                            </div>
                        </article>
                        <article class="step-card">
                            <span class="step-number">02</span>
                            <div>
                                <h3>Pilih layanan dan alamat</h3>
                                <p>Tentukan kategori jasa, lokasi pekerjaan, catatan, dan detail pesanan yang dibutuhkan.</p>
                            </div>
                        </article>
                        <article class="step-card">
                            <span class="step-number">03</span>
                            <div>
                                <h3>Pantau sampai selesai</h3>
                                <p>Gunakan chat, tracking, pembayaran, transaksi, dan review untuk menyelesaikan layanan.</p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="section">
                <div class="container split">
                    <div class="app-visual" aria-hidden="true"></div>
                    <div>
                        <span class="section-kicker">Untuk Semua Peran</span>
                        <h2>Satu ekosistem untuk pengguna jasa dan penyedia jasa.</h2>
                        <p class="section-copy">Customer mendapatkan akses cepat ke bantuan rumah. Worker mendapatkan tempat yang lebih rapi untuk profil, verifikasi, order, dan status pekerjaan.</p>
                    </div>
                </div>
            </section>

            <section class="section section-soft">
                <div class="container audience">
                    <article class="audience-card customer">
                        <div>
                            <h3>Untuk Customer</h3>
                            <p>Pesan bantuan rumah tanpa mencari kontak manual. Detail layanan, komunikasi, dan pembayaran tetap berada dalam satu aplikasi.</p>
                        </div>
                        <div class="audience-list">
                            <span><i class="fa-solid fa-check"></i> Cari worker berdasarkan kategori</span>
                            <span><i class="fa-solid fa-check"></i> Simpan alamat favorit</span>
                            <span><i class="fa-solid fa-check"></i> Lihat histori pesanan dan transaksi</span>
                        </div>
                    </article>

                    <article class="audience-card worker">
                        <div>
                            <h3>Untuk Worker</h3>
                            <p>Kelola profil, ajukan verifikasi, atur ketersediaan, terima order, dan update status pekerjaan dengan lebih tertata.</p>
                        </div>
                        <div class="audience-list">
                            <span><i class="fa-solid fa-check"></i> Profil worker dan kategori jasa</span>
                            <span><i class="fa-solid fa-check"></i> Terima dan kelola order</span>
                            <span><i class="fa-solid fa-check"></i> Update lokasi dan status pekerjaan</span>
                        </div>
                    </article>
                </div>
            </section>

            <section class="section download-section" id="download">
                <div class="container download-layout">
                    <div>
                        <span class="section-kicker">Download Aplikasi</span>
                        <h2>Mulai pakai HELP-IN dari ponsel kamu.</h2>
                        <p class="section-copy">Pilih sumber download yang tersedia. Link ini bisa diarahkan ke Play Store, App Store, atau file APK yang kamu upload di hosting.</p>

                        <div class="download-buttons">
                            @if($hasAndroid)
                                <a class="store-button" href="{{ $androidUrl }}" target="_blank" rel="noopener">
                                    <i class="fa-brands fa-google-play"></i>
                                    <span><small>Download di</small><strong>Google Play</strong></span>
                                </a>
                            @else
                                <span class="store-button disabled">
                                    <i class="fa-brands fa-google-play"></i>
                                    <span><small>Belum disetel</small><strong>Google Play</strong></span>
                                </span>
                            @endif

                            @if($hasIos)
                                <a class="store-button" href="{{ $iosUrl }}" target="_blank" rel="noopener">
                                    <i class="fa-brands fa-apple"></i>
                                    <span><small>Download di</small><strong>App Store</strong></span>
                                </a>
                            @else
                                <span class="store-button disabled">
                                    <i class="fa-brands fa-apple"></i>
                                    <span><small>Belum disetel</small><strong>App Store</strong></span>
                                </span>
                            @endif

                            @if($hasApk)
                                <a class="store-button" href="{{ $apkUrl }}" target="_blank" rel="noopener">
                                    <i class="fa-solid fa-file-arrow-down"></i>
                                    <span><small>Download langsung</small><strong>File APK</strong></span>
                                </a>
                            @else
                                <span class="store-button disabled">
                                    <i class="fa-solid fa-file-arrow-down"></i>
                                    <span><small>Belum disetel</small><strong>File APK</strong></span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <aside class="download-panel">
                        <h3>Kenapa lewat aplikasi?</h3>
                        <p>Aplikasi mobile membuat proses pemesanan lebih cepat, terutama untuk alamat, notifikasi, tracking lokasi, chat, dan status order.</p>
                        <div class="download-panel-list">
                            <span><i class="fa-solid fa-circle-check"></i> Simpan token login dengan aman</span>
                            <span><i class="fa-solid fa-circle-check"></i> Notifikasi status pesanan</span>
                            <span><i class="fa-solid fa-circle-check"></i> Pengalaman customer dan worker lebih lengkap</span>
                        </div>
                    </aside>
                </div>
            </section>

            <section class="section" id="faq">
                <div class="container">
                    <div class="section-head">
                        <div>
                            <span class="section-kicker">FAQ</span>
                            <h2>Pertanyaan yang sering muncul.</h2>
                        </div>
                    </div>
                    <div class="faq-grid">
                        <article class="faq-item">
                            <h3>Apakah web ini untuk pesan jasa?</h3>
                            <p>Halaman web ini berfungsi sebagai landing page dan pusat download. Pemesanan dilakukan melalui aplikasi HELP-IN.</p>
                        </article>
                        <article class="faq-item">
                            <h3>Apakah worker bisa memakai aplikasi yang sama?</h3>
                            <p>Bisa. Worker dapat memakai fitur profil, verifikasi, availability, order, lokasi, dan status pekerjaan.</p>
                        </article>
                        <article class="faq-item">
                            <h3>Bagaimana admin mengelola data?</h3>
                            <p>Admin tetap masuk melalui halaman login dashboard untuk mengelola user, worker, order, promo, transaksi, dan review.</p>
                        </article>
                    </div>
                </div>
            </section>
        </main>

        <footer class="site-footer">
            <div class="container footer-inner">
                <span>&copy; {{ date('Y') }} HELP-IN. Semua hak dilindungi.</span>
                <div class="footer-links">
                    <a href="#download">Download</a>
                    <a href="{{ route('login') }}">Admin Dashboard</a>
                </div>
            </div>
        </footer>
    </div>

    <script>
        const mobileToggle = document.getElementById('mobileToggle');
        const closeNav = () => document.body.classList.remove('nav-open');

        mobileToggle?.addEventListener('click', () => {
            document.body.classList.toggle('nav-open');
        });

        document.querySelectorAll('#siteNav a').forEach(link => {
            link.addEventListener('click', closeNav);
        });

        const primaryDownload = @json($primaryDownloadUrl);
        const androidUrl = @json($androidUrl);
        const iosUrl = @json($iosUrl);
        const apkUrl = @json($apkUrl);

        function resolveDeviceDownload() {
            const ua = navigator.userAgent.toLowerCase();
            if ((ua.includes('iphone') || ua.includes('ipad') || ua.includes('ipod')) && iosUrl) return iosUrl;
            if (ua.includes('android') && (androidUrl || apkUrl)) return androidUrl || apkUrl;
            return primaryDownload;
        }

        ['navDownload', 'heroDownload'].forEach(id => {
            const link = document.getElementById(id);
            if (!link) return;
            link.addEventListener('click', event => {
                const target = resolveDeviceDownload();
                if (!target || target === '#download') return;
                event.preventDefault();
                window.location.href = target;
            });
        });
    </script>
</body>
</html>
