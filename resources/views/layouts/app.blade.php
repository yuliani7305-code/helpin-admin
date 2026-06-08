<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — HELP-IN Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --primary: #2563EB; --primary-dark: #1D4ED8;
            --accent: #F59E0B;
            --sidebar-bg: #0F172A; --sidebar-text: #94A3B8;
            --sidebar-hover: #1E293B; --sidebar-active: #2563EB;
            --bg: #F1F5F9; --card: #FFFFFF;
            --text-dark: #1E293B; --text-muted: #64748B;
            --border: #E2E8F0;
            --success: #16A34A; --success-bg: #DCFCE7;
            --warning: #D97706; --warning-bg: #FEF3C7;
            --error: #DC2626; --error-bg: #FEE2E2;
            --info: #2563EB; --info-bg: #DBEAFE;
            --radius-card: 12px; --radius-btn: 8px; --radius-badge: 6px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text-dark); display: flex; min-height: 100vh; }

        /* ── SIDEBAR ── */
        #sidebar {
            width: 240px; min-height: 100vh; background: var(--sidebar-bg);
            display: flex; flex-direction: column; position: fixed; top: 0; left: 0; z-index: 100;
        }
        .sidebar-logo {
            padding: 20px 24px; border-bottom: 1px solid #1E293B;
            display: flex; align-items: center; gap: 10px;
        }
        .sidebar-logo .logo-icon { font-size: 24px; }
        .sidebar-logo .logo-text { color: #fff; font-size: 18px; font-weight: 700; }
        .sidebar-logo .logo-badge {
            background: var(--primary); color: #fff; font-size: 10px; font-weight: 700;
            padding: 2px 8px; border-radius: 10px; margin-left: 4px;
        }
        .sidebar-nav { padding: 16px 12px; flex: 1; display: flex; flex-direction: column; gap: 2px; overflow-y: auto; }
        .nav-section-label {
            font-size: 10px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.1em; color: #475569;
            padding: 12px 12px 6px; margin-top: 8px;
        }
        .nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: 8px; cursor: pointer;
            color: var(--sidebar-text); font-size: 14px; font-weight: 500;
            text-decoration: none; transition: all .15s;
        }
        .nav-item:hover { background: var(--sidebar-hover); color: #fff; }
        .nav-item.active { background: var(--primary); color: #fff; }
        .nav-item .nav-icon { width: 18px; text-align: center; font-size: 15px; }
        .sidebar-bottom {
            border-top: 1px solid #1E293B; padding: 16px 12px;
            display: flex; align-items: center; gap: 10px;
        }
        .admin-avatar {
            width: 32px; height: 32px; border-radius: 50%;
            background: var(--primary); display: flex; align-items: center;
            justify-content: center; color: #fff; font-size: 12px; font-weight: 700; flex-shrink: 0;
        }
        .admin-info { flex: 1; overflow: hidden; }
        .admin-info .admin-name { color: #fff; font-size: 13px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .admin-info .admin-role { color: #64748B; font-size: 11px; }
        .btn-logout {
            background: none; border: none; cursor: pointer;
            color: #64748B; font-size: 14px; padding: 6px;
            border-radius: 6px; transition: color .15s;
        }
        .btn-logout:hover { color: #DC2626; }

        /* ── MAIN ── */
        #main { margin-left: 240px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; }

        /* ── TOPBAR ── */
        #topbar {
            background: var(--card); height: 64px; border-bottom: 1px solid var(--border);
            position: sticky; top: 0; z-index: 50;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 28px; gap: 16px;
        }
        .mobile-menu-btn {
            display: none; align-items: center; justify-content: center;
            width: 40px; height: 40px; border: 1px solid var(--border);
            border-radius: 8px; background: var(--card); color: var(--text-dark);
            cursor: pointer; flex-shrink: 0;
        }
        .topbar-left .page-title { font-size: 20px; font-weight: 700; color: var(--text-dark); line-height: 1.2; }
        .topbar-left .breadcrumb { font-size: 12px; color: var(--text-muted); margin-top: 1px; }
        .topbar-right { display: flex; align-items: center; gap: 16px; }
        .topbar-search {
            width: 280px; background: #F8FAFC; border: 1px solid var(--border);
            border-radius: 8px; padding: 0 14px; height: 38px;
            display: flex; align-items: center; gap: 8px; font-size: 14px; color: var(--text-muted);
        }
        .topbar-search input {
            background: none; border: none; outline: none; font-size: 14px;
            color: var(--text-dark); width: 100%;
        }
        .notif-btn {
            position: relative; background: none; border: none; cursor: pointer;
            font-size: 18px; color: var(--text-muted); padding: 6px;
            border-radius: 8px; transition: color .15s;
        }
        .notif-btn:hover { color: var(--primary); }
        .notif-badge {
            position: absolute; top: 0; right: 0; background: var(--error);
            color: #fff; font-size: 9px; font-weight: 700; min-width: 16px; height: 16px;
            border-radius: 99px; display: flex; align-items: center; justify-content: center; padding: 0 3px;
        }
        .topbar-admin { display: flex; align-items: center; gap: 8px; cursor: pointer; position: relative; }
        .topbar-admin-avatar {
            width: 36px; height: 36px; border-radius: 50%;
            background: var(--primary); color: #fff; font-size: 13px; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
        }
        .topbar-admin-name { font-size: 13px; font-weight: 600; }
        .topbar-admin-menu {
            position: absolute; top: 46px; right: 0; width: 210px;
            background: var(--card); border: 1px solid var(--border); border-radius: 12px;
            box-shadow: 0 18px 50px rgba(15,23,42,.18); display: none; z-index: 60;
        }
        .topbar-admin-menu.show { display: block; }
        .topbar-admin-menu a,
        .topbar-admin-menu button {
            display: flex; align-items: center; gap: 10px;
            width: 100%; padding: 12px 14px; border: none; background: none;
            color: var(--text-dark); text-decoration: none; font-size: 14px; cursor: pointer;
            text-align: left;
        }
        .topbar-admin-menu a:hover,
        .topbar-admin-menu button:hover { background: #F8FAFC; }

        /* ── PAGE CONTENT ── */
        #page-content { padding: 28px; flex: 1; }

        /* ── CARDS ── */
        .card {
            background: var(--card); border-radius: var(--radius-card);
            border: 1px solid var(--border); box-shadow: 0 1px 3px rgba(0,0,0,.06);
        }
        .card-body { padding: 24px; }
        .card-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 16px;
        }
        .card-title { font-size: 16px; font-weight: 700; }

        /* ── KPI CARDS ── */
        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 24px; }
        .kpi-card { background: var(--card); border-radius: var(--radius-card); border: 1px solid var(--border); padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .kpi-top { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 12px; }
        .kpi-label { font-size: 13px; color: var(--text-muted); font-weight: 500; }
        .kpi-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
        .kpi-icon.blue   { background: #DBEAFE; }
        .kpi-icon.amber  { background: #FEF3C7; }
        .kpi-icon.green  { background: #DCFCE7; }
        .kpi-value { font-size: 32px; font-weight: 800; color: var(--text-dark); line-height: 1; margin-bottom: 8px; }
        .kpi-value.blue  { color: var(--primary); }
        .kpi-value.green { color: var(--success); }
        .kpi-sub { font-size: 12px; color: var(--text-muted); }
        .kpi-sub.up   { color: var(--success); }
        .kpi-sub.down { color: var(--error); }
        .kpi-sub.warn { color: var(--error); }

        /* ── MINI STAT CARDS ── */
        .stat-cards { display: flex; gap: 16px; margin-bottom: 24px; flex-wrap: wrap; }
        .stat-card { background: var(--card); border-radius: 10px; border: 1px solid var(--border); padding: 16px 20px; display: flex; align-items: center; gap: 10px; }
        .stat-icon { font-size: 20px; }
        .stat-label { font-size: 12px; color: var(--text-muted); }
        .stat-value { font-size: 18px; font-weight: 700; }

        /* ── TABLE ── */
        .table-card { background: var(--card); border-radius: var(--radius-card); border: 1px solid var(--border); overflow: hidden; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead tr { background: #F8FAFC; }
        thead th {
            font-size: 11px; font-weight: 700; color: var(--text-muted);
            text-transform: uppercase; letter-spacing: .05em;
            padding: 14px 16px; text-align: left; border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }
        thead th input[type="checkbox"] { cursor: pointer; }
        tbody tr { border-bottom: 1px solid #F1F5F9; transition: background .1s; }
        tbody tr:hover { background: #FAFAFA; }
        tbody tr:last-child { border-bottom: none; }
        tbody td { padding: 14px 16px; font-size: 14px; vertical-align: middle; }
        .table-footer { padding: 14px 20px; display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--border); }
        .table-footer-info { font-size: 13px; color: var(--text-muted); }
        .pagination { display: flex; align-items: center; gap: 4px; }
        .page-btn {
            width: 32px; height: 32px; border-radius: 6px; border: 1px solid var(--border);
            background: var(--card); cursor: pointer; font-size: 13px;
            display: flex; align-items: center; justify-content: center;
            text-decoration: none; color: var(--text-dark); transition: all .15s;
        }
        .page-btn:hover, .page-btn.active { background: var(--primary); color: #fff; border-color: var(--primary); }

        /* ── BADGES ── */
        .badge {
            display: inline-flex; align-items: center; padding: 3px 10px;
            border-radius: 99px; font-size: 11px; font-weight: 700; white-space: nowrap;
        }
        .badge-success { background: #DCFCE7; color: #15803D; }
        .badge-warning { background: #FEF3C7; color: #B45309; }
        .badge-error   { background: #FEE2E2; color: #B91C1C; }
        .badge-info    { background: #DBEAFE; color: #1D4ED8; }
        .badge-gray    { background: #F1F5F9; color: #475569; }
        .badge-purple  { background: #EDE9FE; color: #6D28D9; }

        /* ── BUTTONS ── */
        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            height: 40px; padding: 0 16px; border-radius: var(--radius-btn);
            font-size: 14px; font-weight: 600; cursor: pointer; border: none;
            text-decoration: none; transition: all .15s; white-space: nowrap;
        }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-outline { background: var(--card); border: 1px solid var(--border); color: var(--text-dark); }
        .btn-outline:hover { border-color: var(--primary); color: var(--primary); }
        .btn-danger { background: var(--error-bg); border: 1px solid #FCA5A5; color: var(--error); }
        .btn-danger:hover { background: #FEE2E2; }
        .btn-success { background: var(--success-bg); border: 1px solid #86EFAC; color: var(--success); }
        .btn-success:hover { background: #DCFCE7; }
        .btn-sm { height: 32px; padding: 0 10px; font-size: 12px; border-radius: 6px; }
        .btn-icon { width: 32px; height: 32px; padding: 0; justify-content: center; }

        /* ── ACTION TOOLBAR ── */
        .action-bar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; flex-wrap: wrap; gap: 12px; }
        .action-bar-left { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .action-bar-right { display: flex; align-items: center; gap: 10px; }
        .search-input {
            display: flex; align-items: center; gap: 8px;
            background: var(--card); border: 1px solid var(--border);
            border-radius: 8px; padding: 0 14px; height: 40px; min-width: 280px;
        }
        .search-input input { border: none; outline: none; font-size: 14px; background: none; width: 100%; }
        .filter-select {
            height: 40px; padding: 0 12px; border: 1px solid var(--border);
            border-radius: 8px; font-size: 14px; background: var(--card);
            color: var(--text-dark); cursor: pointer; outline: none;
        }
        .filter-select:focus { border-color: var(--primary); }

        /* ── MODAL ── */
        .modal-overlay {
            display: none; position: fixed; inset: 0; background: rgba(0,0,0,.4);
            z-index: 200; align-items: center; justify-content: center;
        }
        .modal-overlay.show { display: flex; }
        .modal-dialog {
            background: var(--card); border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,.15);
            max-width: 560px; width: 100%; max-height: 90vh;
            display: flex; flex-direction: column; overflow: hidden;
        }
        .modal-dialog.wide { max-width: 640px; }
        .modal-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 20px 24px; border-bottom: 1px solid var(--border); flex-shrink: 0;
        }
        .modal-title { font-size: 18px; font-weight: 700; }
        .modal-close { background: none; border: none; font-size: 20px; cursor: pointer; color: var(--text-muted); border-radius: 6px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; }
        .modal-close:hover { background: #F1F5F9; }
        .modal-body { padding: 24px; overflow-y: auto; flex: 1; }
        .modal-footer { display: flex; justify-content: flex-end; gap: 10px; padding: 16px 24px; border-top: 1px solid var(--border); flex-shrink: 0; }

        /* Slide-over */
        .slide-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.4); z-index: 200; }
        .slide-overlay.show { display: block; }
        .slide-panel {
            position: fixed; top: 0; right: -600px; height: 100%; width: 480px;
            background: var(--card); border-left: 1px solid var(--border);
            box-shadow: -4px 0 20px rgba(0,0,0,.1); z-index: 201;
            display: flex; flex-direction: column; transition: right .25s ease;
        }
        .slide-panel.wide { width: 560px; }
        .slide-panel.open { right: 0; }
        .slide-header { display: flex; align-items: center; justify-content: space-between; padding: 20px 24px; border-bottom: 1px solid var(--border); flex-shrink: 0; }
        .slide-body { flex: 1; overflow-y: auto; padding: 24px; }
        .slide-footer { padding: 16px 24px; border-top: 1px solid var(--border); display: flex; gap: 10px; }

        /* ── FORM ── */
        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: var(--text-dark); }
        .form-control {
            width: 100%; height: 42px; padding: 0 14px;
            border: 1px solid var(--border); border-radius: 8px;
            font-size: 14px; font-family: 'Inter', sans-serif;
            color: var(--text-dark); background: var(--card); outline: none; transition: border-color .15s;
        }
        .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px #DBEAFE; }
        textarea.form-control { height: auto; min-height: 96px; padding: 12px 14px; resize: vertical; }
        .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        /* ── TABS ── */
        .tabs { display: flex; gap: 0; border-bottom: 1px solid var(--border); margin-bottom: 20px; }
        .tab-btn {
            padding: 10px 20px; font-size: 14px; font-weight: 600; cursor: pointer;
            border: none; background: none; color: var(--text-muted);
            border-bottom: 2px solid transparent; margin-bottom: -1px; transition: all .15s;
        }
        .tab-btn.active { color: var(--primary); border-bottom-color: var(--primary); }
        .tab-content { display: none; }
        .tab-content.active { display: block; }

        /* ── INFO ROWS ── */
        .info-row { display: flex; padding: 12px 0; border-bottom: 1px solid var(--border); }
        .info-row:last-child { border-bottom: none; }
        .info-label { min-width: 140px; font-size: 13px; color: var(--text-muted); font-weight: 500; }
        .info-value { font-size: 13px; color: var(--text-dark); font-weight: 500; }

        /* ── AVATAR ── */
        .avatar {
            border-radius: 50%; display: inline-flex; align-items: center;
            justify-content: center; font-weight: 700; flex-shrink: 0;
            background: var(--primary); color: #fff;
        }
        .avatar-sm { width: 32px; height: 32px; font-size: 11px; }
        .avatar-md { width: 40px; height: 40px; font-size: 14px; }
        .avatar-lg { width: 56px; height: 56px; font-size: 20px; }

        /* ── USER MINI ── */
        .user-mini { display: flex; align-items: center; gap: 8px; }
        .user-mini-name { font-size: 13px; font-weight: 600; }
        .user-mini-sub { font-size: 11px; color: var(--text-muted); }

        /* ── TIMELINE ── */
        .timeline { position: relative; padding-left: 24px; }
        .timeline::before { content: ''; position: absolute; left: 6px; top: 8px; bottom: 0; width: 2px; background: var(--border); }
        .timeline-item { position: relative; margin-bottom: 16px; padding-left: 8px; }
        .timeline-dot { position: absolute; left: -20px; top: 5px; width: 10px; height: 10px; border-radius: 50%; background: var(--primary); }
        .timeline-dot.success { background: var(--success); }
        .timeline-dot.warning { background: var(--warning); }
        .timeline-dot.error   { background: var(--error);   }
        .timeline-dot.info    { background: var(--primary); }
        .timeline-text { font-size: 13px; font-weight: 600; color: var(--text-dark); }
        .timeline-time { font-size: 11px; color: var(--text-muted); margin-top: 2px; }

        /* ── TOASTS ── */
        #toast-container { position: fixed; bottom: 24px; right: 24px; z-index: 9999; display: flex; flex-direction: column; gap: 10px; }
        .toast {
            background: var(--text-dark); color: #fff; padding: 12px 20px; border-radius: 10px;
            font-size: 14px; min-width: 240px; box-shadow: 0 4px 12px rgba(0,0,0,.15);
            display: flex; align-items: center; gap: 10px; animation: slideUp .3s ease;
        }
        .toast.success { background: #166534; }
        .toast.error   { background: #991B1B; }
        .toast.warning { background: #92400E; }
        @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        /* ── CHARTS ── */
        .chart-container { position: relative; }
        .chart-tabs { display: flex; gap: 6px; }
        .chart-tab {
            padding: 5px 12px; border-radius: 6px; font-size: 12px; font-weight: 600;
            cursor: pointer; border: 1px solid var(--border); background: none; color: var(--text-muted); transition: all .15s;
        }
        .chart-tab.active { background: var(--primary); color: #fff; border-color: var(--primary); }

        /* ── HELPERS ── */
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        .row-6-4 { display: grid; grid-template-columns: 6fr 4fr; gap: 24px; }
        .mb-20 { margin-bottom: 20px; }
        .mb-24 { margin-bottom: 24px; }
        .text-right { text-align: right; }
        .text-muted { color: var(--text-muted); }
        .text-small { font-size: 12px; }
        .fw-700 { font-weight: 700; }
        .link { color: var(--primary); text-decoration: none; font-size: 13px; font-weight: 600; }
        .link:hover { text-decoration: underline; }
        .flex-center { display: flex; align-items: center; }
        .gap-6  { gap: 6px; }
        .gap-8  { gap: 8px; }
        .gap-10 { gap: 10px; }
        .stars { color: #F59E0B; letter-spacing: 1px; }
        .empty-state { text-align: center; padding: 48px 24px; }
        .empty-state .empty-icon { font-size: 48px; margin-bottom: 12px; }
        .empty-state h3 { font-size: 16px; font-weight: 700; margin-bottom: 6px; }
        .empty-state p { font-size: 14px; color: var(--text-muted); }

        /* ── RESPONSIVE UTILS ── */
        @media (max-width: 1280px) {
            .kpi-grid { grid-template-columns: repeat(2,1fr); }
        }
        @media (max-width: 1024px) {
            #sidebar {
                transform: translateX(-100%);
                transition: transform .2s ease;
                box-shadow: 18px 0 40px rgba(15,23,42,.24);
            }
            body.sidebar-open #sidebar { transform: translateX(0); }
            #main { margin-left: 0; width: 100%; }
            .mobile-menu-btn { display: inline-flex; }
            #sidebar-backdrop {
                display: none; position: fixed; inset: 0; z-index: 90;
                background: rgba(15,23,42,.45);
            }
            body.sidebar-open #sidebar-backdrop { display: block; }
            .row-2, .row-6-4 { grid-template-columns: 1fr; }
            .topbar-search { width: 220px; }
        }
        @media (max-width: 720px) {
            #topbar { height: auto; min-height: 64px; padding: 12px 16px; align-items: flex-start; }
            .topbar-left { min-width: 0; flex: 1; }
            .topbar-left .page-title { font-size: 18px; }
            .topbar-left .breadcrumb { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 48vw; }
            .topbar-right { gap: 8px; }
            .topbar-search { display: none; }
            .topbar-admin-name { display: none; }
            #page-content { padding: 16px; }
            .kpi-grid { grid-template-columns: 1fr; gap: 12px; }
            .kpi-card, .card-body { padding: 16px; }
            .action-bar, .action-bar-left, .action-bar-right { align-items: stretch; width: 100%; }
            .action-bar-left > *, .action-bar-right > *, .search-input, .filter-select { width: 100%; min-width: 0; }
            .form-grid-2 { grid-template-columns: 1fr; }
            .table-footer { align-items: flex-start; flex-direction: column; gap: 12px; }
            .modal-dialog { width: calc(100vw - 24px); max-height: calc(100vh - 24px); }
            .slide-panel, .slide-panel.wide { width: 100%; right: -100%; }
            #toast-container { left: 16px; right: 16px; bottom: 16px; }
            .toast { min-width: 0; width: 100%; }
        }
    </style>
    @stack('styles')
</head>
<body>

{{-- SIDEBAR --}}
<nav id="sidebar">
    <div class="sidebar-logo">
        <span class="logo-icon">🤝</span>
        <span class="logo-text">HELP-IN</span>
        <span class="logo-badge">Admin</span>
    </div>

    <div class="sidebar-nav">
        <span class="nav-section-label">Menu Utama</span>
        <a href="{{ route('dashboard') }}"    class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}"><span class="nav-icon">📊</span> Dashboard</a>
        <a href="{{ route('users.index') }}"  class="nav-item {{ request()->routeIs('users.*') ? 'active' : '' }}"><span class="nav-icon">👥</span> Manajemen User</a>
        <a href="{{ route('workers.index') }}" class="nav-item {{ request()->routeIs('workers.*') ? 'active' : '' }}"><span class="nav-icon">🔧</span> Manajemen Pekerja</a>
        <a href="{{ route('orders.index') }}" class="nav-item {{ request()->routeIs('orders.*') ? 'active' : '' }}"><span class="nav-icon">📋</span> Manajemen Pesanan</a>
        <a href="{{ route('chats.index') }}" class="nav-item {{ request()->routeIs('chats.*') ? 'active' : '' }}"><span class="nav-icon">💬</span> Manajemen Chat</a>
        <a href="{{ route('reviews.index') }}" class="nav-item {{ request()->routeIs('reviews.*') ? 'active' : '' }}"><span class="nav-icon">⭐</span> Ulasan & Rating</a>

        <span class="nav-section-label">Keuangan</span>
        <a href="{{ route('transactions.index') }}" class="nav-item {{ request()->routeIs('transactions.*') ? 'active' : '' }}"><span class="nav-icon">💰</span> Transaksi</a>
        <a href="{{ route('finance.index') }}"      class="nav-item {{ request()->routeIs('finance.*') ? 'active' : '' }}"><span class="nav-icon">📈</span> Laporan Keuangan</a>
        <a href="{{ route('promos.index') }}"       class="nav-item {{ request()->routeIs('promos.*') ? 'active' : '' }}"><span class="nav-icon">🎁</span> Promo & Voucher</a>

        <span class="nav-section-label">Sistem</span>
        <a href="{{ route('notifications.index') }}" class="nav-item {{ request()->routeIs('notifications.*') ? 'active' : '' }}"><span class="nav-icon">🔔</span> Notifikasi</a>
        <a href="{{ route('settings.index') }}" class="nav-item {{ request()->routeIs('settings.*') ? 'active' : '' }}"><span class="nav-icon">⚙️</span> Pengaturan Sistem</a>
        <a href="{{ route('activity-log.index') }}" class="nav-item {{ request()->routeIs('activity-log.*') ? 'active' : '' }}"><span class="nav-icon">🛡️</span> Log Aktivitas</a>
    </div>

    <div class="sidebar-bottom">
        <div class="admin-avatar">{{ $authAdmin->initials }}</div>
        <div class="admin-info">
            <div class="admin-name">{{ $authAdmin->name }}</div>
            <div class="admin-role">{{ $authAdmin->role_label }}</div>
        </div>
        <form action="{{ route('logout') }}" method="POST" style="margin:0">
            @csrf
            <button type="submit" class="btn-logout" title="Logout"><i class="fa fa-right-from-bracket"></i></button>
        </form>
    </div>
</nav>
<div id="sidebar-backdrop" aria-hidden="true"></div>

{{-- MAIN --}}
<div id="main">
    {{-- TOPBAR --}}
    <header id="topbar">
        <button class="mobile-menu-btn" id="mobileMenuButton" type="button" aria-label="Buka menu">
            <i class="fa fa-bars"></i>
        </button>
        <div class="topbar-left">
            <div class="page-title">@yield('page-title', 'Dashboard')</div>
            <div class="breadcrumb">Dashboard @hasSection('breadcrumb') / @yield('breadcrumb') @endif</div>
        </div>
        <div class="topbar-right">
            <div class="topbar-search">
                <i class="fa fa-magnifying-glass" style="color:var(--text-muted)"></i>
                <input id="topbarSearchInput" type="text" placeholder="Cari..." autocomplete="off">
            </div>
            <button class="notif-btn" type="button"><i class="fa fa-bell"></i><span class="notif-badge">3</span></button>
            <div class="topbar-admin" role="button">
                <div class="topbar-admin-avatar">{{ $authAdmin->initials }}</div>
                <span class="topbar-admin-name">{{ $authAdmin->name }}</span>
                <i class="fa fa-chevron-down" style="font-size:11px;color:var(--text-muted)"></i>
                <div class="topbar-admin-menu" id="topbarAdminMenu">
                    <a href="{{ route('settings.index') }}"><i class="fa fa-cog"></i> Pengaturan</a>
                    <form action="{{ route('logout') }}" method="POST" style="margin:0;width:100%">
                        @csrf
                        <button type="submit"><i class="fa fa-right-from-bracket"></i> Logout</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    {{-- PAGE CONTENT --}}
    <div id="page-content">
        @if(session('success'))
            <div id="session-toast" data-msg="{{ session('success') }}" data-type="success"></div>
        @endif
        @if(session('error'))
            <div id="session-toast" data-msg="{{ session('error') }}" data-type="error"></div>
        @endif
        @yield('content')
    </div>
</div>

{{-- TOAST CONTAINER --}}
<div id="toast-container"></div>

<script>
// Global CSRF token for AJAX
window.CSRF = '{{ csrf_token() }}';
window.NOTIFICATIONS_URL = '{{ route('notifications.index') }}';
window.ACTIVITY_LOG_URL = '{{ route('activity-log.index') }}';
window.SETTINGS_URL = '{{ route('settings.index') }}';

// Toast helper
function showToast(msg, type='success') {
    const c = document.getElementById('toast-container');
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    const icons = {success:'✅', error:'❌', warning:'⚠️', info:'ℹ️'};
    t.innerHTML = `<span>${icons[type]||'ℹ️'}</span><span>${msg}</span>`;
    c.appendChild(t);
    setTimeout(() => t.remove(), 4000);
}

// AJAX helper
async function fetchJSON(url, method='GET', body=null) {
    const opts = {
        method,
        headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN':window.CSRF, 'Accept':'application/json' }
    };
    if (body) opts.body = JSON.stringify(body);
    const res = await fetch(url, opts);
    return res.json();
}

// Session toast
document.addEventListener('DOMContentLoaded', () => {
    const st = document.getElementById('session-toast');
    if (st) showToast(st.dataset.msg, st.dataset.type);

        const mobileMenuButton = document.getElementById('mobileMenuButton');
        const sidebarBackdrop = document.getElementById('sidebar-backdrop');
        const closeSidebar = () => document.body.classList.remove('sidebar-open');
        if (mobileMenuButton) {
            mobileMenuButton.addEventListener('click', e => {
                e.stopPropagation();
                document.body.classList.toggle('sidebar-open');
            });
        }
        if (sidebarBackdrop) {
            sidebarBackdrop.addEventListener('click', closeSidebar);
        }
        document.querySelectorAll('#sidebar .nav-item').forEach(link => {
            link.addEventListener('click', closeSidebar);
        });

        const searchInput = document.getElementById('topbarSearchInput');
        if (searchInput) {
            searchInput.addEventListener('keydown', e => {
                if (e.key !== 'Enter') return;
                e.preventDefault();
                const query = e.target.value.trim();
                if (!query) return;
                const current = window.location.pathname.replace(/\/$/, '');
                const pages = ['/users', '/workers', '/orders', '/reviews', '/transactions', '/promos'];
                const target = pages.find(p => current === p || current.startsWith(`${p}/`)) || '{{ route('users.index') }}';
                window.location.href = `${target}?search=${encodeURIComponent(query)}`;
            });
        }

        const notifButton = document.querySelector('.notif-btn');
        if (notifButton) {
            notifButton.addEventListener('click', () => window.location.href = window.NOTIFICATIONS_URL);
        }

        const adminButton = document.querySelector('.topbar-admin');
        const adminMenu = document.getElementById('topbarAdminMenu');
        if (adminButton && adminMenu) {
            adminButton.addEventListener('click', e => {
                e.stopPropagation();
                adminMenu.classList.toggle('show');
            });
            adminMenu.addEventListener('click', e => e.stopPropagation());
            document.addEventListener('click', () => adminMenu.classList.remove('show'));
        }

});

function openModal(id) { document.getElementById(id).classList.add('show'); }
function closeModal(id) { document.getElementById(id).classList.remove('show'); }
function openSlide(id)  { document.getElementById(id+'_overlay').classList.add('show'); document.getElementById(id).classList.add('open'); }
function closeSlide(id) { document.getElementById(id+'_overlay').classList.remove('show'); document.getElementById(id).classList.remove('open'); }

// Tab switcher
function switchTab(group, tab) {
    document.querySelectorAll(`[data-tab-group="${group}"] .tab-btn`).forEach(b => b.classList.remove('active'));
    document.querySelectorAll(`[data-tab-group="${group}"] .tab-content`).forEach(c => c.classList.remove('active'));
    document.querySelector(`[data-tab-group="${group}"] [data-tab="${tab}"]`).classList.add('active');
    document.getElementById(`tab_${group}_${tab}`).classList.add('active');
}

// Confirm dialog
function confirmAction(msg, callback) {
    if (confirm(msg)) callback();
}
</script>
@stack('scripts')
</body>
</html>
