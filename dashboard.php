<?php
// dashboard.php
require_once 'includes/functions.php';
require_once 'config/database.php';
requireLogin();

$db = (new Database())->getConnection();
$user_id = $_SESSION['user_id'];
$user = ['name' => $_SESSION['user_name'] ?? '', 'email' => $_SESSION['user_email'] ?? ''];

// ===== Get Statistics =====
$stmt = $db->prepare("SELECT COUNT(*) as total FROM transactions WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_transactions = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM transactions WHERE user_id = ? AND type = 'inquiry'");
$stmt->execute([$user_id]);
$total_inquiry = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM transactions WHERE user_id = ? AND type = 'qris'");
$stmt->execute([$user_id]);
$total_qris = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM transactions WHERE user_id = ? AND status = 'success'");
$stmt->execute([$user_id]);
$total_success = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM transactions WHERE user_id = ? AND DATE(created_at) = CURDATE()");
$stmt->execute([$user_id]);
$today_transactions = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$user_id]);
$recent_transactions = $stmt->fetchAll();

$page_title = 'Dashboard';
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
define('APP_NAME', 'VansonApps');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
    /* ===== Dashboard Specific Styles ===== */

    /* Welcome Banner */
    .welcome-banner {
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        border-radius: var(--radius-lg);
        padding: 28px 32px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 28px;
        position: relative;
        overflow: hidden;
        color: white;
    }
    .welcome-banner::before {
        content: '';
        position: absolute;
        top: -40px;
        right: -40px;
        width: 200px;
        height: 200px;
        background: rgba(255,255,255,0.08);
        border-radius: 50%;
        pointer-events: none;
    }
    .welcome-banner::after {
        content: '';
        position: absolute;
        bottom: -60px;
        right: 80px;
        width: 160px;
        height: 160px;
        background: rgba(255,255,255,0.05);
        border-radius: 50%;
        pointer-events: none;
    }
    .welcome-text h2 {
        font-size: 22px;
        font-weight: 800;
        margin-bottom: 6px;
        color: white;
    }
    .welcome-text p {
        font-size: 14px;
        color: rgba(255,255,255,0.75);
    }
    .welcome-actions {
        display: flex;
        gap: 10px;
        flex-shrink: 0;
        position: relative;
        z-index: 1;
    }
    .welcome-actions .btn-primary {
        background: white;
        color: var(--primary);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    .welcome-actions .btn-primary:hover {
        box-shadow: 0 6px 20px rgba(0,0,0,0.2);
        background: var(--gray-50);
    }
    .welcome-actions .btn-secondary {
        background: rgba(255,255,255,0.15);
        border-color: rgba(255,255,255,0.3);
        color: white;
        backdrop-filter: blur(10px);
    }
    .welcome-actions .btn-secondary:hover {
        background: rgba(255,255,255,0.25);
    }

    /* Section Header */
    .section-header { margin-bottom: 16px; }
    .section-header h3 {
        font-size: 18px;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 4px;
    }
    .section-header p {
        font-size: 13px;
        color: var(--gray-500);
    }

    /* Bank Accounts Grid */
    .bank-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        padding: 24px;
    }
    .bank-card {
        background: var(--gray-50);
        border-radius: 12px;
        padding: 20px;
        transition: box-shadow 0.2s ease;
    }
    .bank-card:hover {
        box-shadow: 0 4px 16px rgba(0,0,0,0.08);
    }
    .bank-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 1px solid var(--gray-200);
    }
    .bank-company {
        font-size: 16px;
        font-weight: 700;
        color: var(--dark);
    }
    .bank-badge {
        font-size: 11px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 100px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        flex-shrink: 0;
    }
    .bank-detail { margin-bottom: 12px; }
    .bank-detail:last-child { margin-bottom: 0; }
    .bank-label {
        display: block;
        font-size: 11px;
        font-weight: 600;
        color: var(--gray-400);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }
    .bank-name {
        font-size: 13px;
        font-weight: 600;
        color: var(--gray-700);
    }
    .bank-number-wrapper {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .bank-number {
        font-size: 15px;
        font-weight: 700;
        color: var(--dark);
        font-family: 'Courier New', Courier, monospace;
        letter-spacing: 1px;
    }

    /* Copy Button (bank) */
    .bank-grid .copy-btn {
        background: var(--gray-200);
        border: none;
        color: var(--gray-600);
        padding: 4px 12px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 11px;
        font-weight: 600;
        font-family: inherit;
        transition: all 0.2s ease;
    }
    .bank-grid .copy-btn:hover {
        background: var(--primary);
        color: white;
    }
    .bank-grid .copy-btn.copied {
        background: var(--success);
        color: white;
    }

    /* Table Extras */
    .trx-id {
        font-family: 'Courier New', monospace;
        font-size: 12px;
        color: var(--gray-500);
        background: var(--gray-100);
        padding: 3px 8px;
        border-radius: 6px;
    }
    .customer-id {
        font-weight: 600;
        color: var(--dark);
    }
    .trx-time {
        font-size: 12px;
        color: var(--gray-500);
        white-space: nowrap;
    }

    /* Calculator */
    .calc-display {
        background: var(--gray-100);
        border-radius: var(--radius-sm);
        padding: 12px 16px;
        font-size: 28px;
        font-weight: 700;
        text-align: right;
        font-family: 'Courier New', monospace;
        color: var(--dark);
        margin-bottom: 12px;
        min-height: 64px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .calc-display span {
        flex: 1;
        text-align: right;
        overflow: hidden;
        white-space: nowrap;
        letter-spacing: 1px;
        user-select: text;
    }
    .calc-copy {
        background: none;
        border: none;
        cursor: pointer;
        color: var(--gray-400);
        padding: 4px;
        border-radius: 6px;
        transition: all 0.2s ease;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .calc-copy svg { width: 18px; height: 18px; }
    .calc-copy:hover {
        color: var(--primary);
        background: var(--gray-200);
    }
    .calc-copy.copied { color: var(--success); }
    .calc-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
    }
    .calc-btn {
        padding: 16px 8px;
        font-size: 18px;
        font-weight: 600;
        border: none;
        border-radius: var(--radius-sm);
        background: var(--gray-100);
        color: var(--dark);
        cursor: pointer;
        font-family: var(--font);
        transition: all 0.15s ease;
        text-align: center;
    }
    .calc-btn:hover { background: var(--gray-200); }
    .calc-btn:active { transform: scale(0.95); }
    .calc-btn.op {
        background: var(--primary-50);
        color: var(--primary);
        font-size: 20px;
    }
    .calc-btn.op:hover { background: #dddef6; }
    .calc-btn.func {
        background: var(--gray-200);
        color: var(--gray-600);
        font-size: 15px;
    }
    .calc-btn.func:hover { background: var(--gray-300); }
    .calc-btn.eq {
        background: var(--primary);
        color: white;
        font-size: 22px;
    }
    .calc-btn.eq:hover { background: var(--primary-dark); }

    /* ===== Dashboard Responsive ===== */
    @media (max-width: 768px) {
        .welcome-banner {
            flex-direction: column;
            align-items: flex-start;
            padding: 20px;
        }
        .welcome-text h2 { font-size: 18px; }
        .welcome-actions {
            width: 100%;
            flex-wrap: wrap;
        }
        .welcome-actions .btn {
            flex: 1;
            justify-content: center;
            font-size: 13px !important;
            padding: 10px 16px !important;
            white-space: nowrap;
        }
        .card-header {
            flex-wrap: wrap;
            gap: 8px;
        }
        .card-header h3 { font-size: 15px; }
        .card-header .btn {
            font-size: 12px !important;
            padding: 6px 12px !important;
        }
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
        .stat-card { padding: 16px; }
        .stat-info h3 { font-size: 20px; }
        .quick-actions {
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
        .quick-action-card { padding: 18px 12px; }
        .quick-action-card .qa-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
        }
        .quick-action-card .qa-icon svg {
            width: 22px;
            height: 22px;
        }
        .quick-action-card h4 { font-size: 13px; }
        .bank-grid {
            grid-template-columns: 1fr;
            gap: 14px;
            padding: 16px;
        }
        .bank-card { padding: 16px; }
        .bank-number { font-size: 14px; }
        .bank-number-wrapper {
            flex-wrap: wrap;
            gap: 6px;
        }
        .bank-number-wrapper .copy-btn {
            width: 100%;
            justify-content: center;
            padding: 6px;
        }
        .table thead th,
        .table tbody td {
            padding: 10px 12px;
            font-size: 12px;
        }
        .section-header h3 { font-size: 16px; }
        .section-header p { font-size: 12px; }
        .empty-state { padding: 40px 16px; }
        .empty-state svg { width: 60px; height: 60px; }
        .empty-state h3 { font-size: 16px; }
        .trx-id {
            font-size: 11px;
            padding: 2px 6px;
        }
        .card-footer {
            flex-direction: column;
            gap: 8px;
            align-items: stretch;
            text-align: center;
        }
        .card-footer .btn { justify-content: center; }
    }

    @media (max-width: 480px) {
        .welcome-actions { flex-direction: column; }
        .welcome-actions .btn { width: 100%; }
        .stats-grid { grid-template-columns: 1fr; }
        .quick-actions { grid-template-columns: 1fr; }
        .stat-info h3 { font-size: 18px; }
        .stat-card { padding: 14px; }
        .stats-grid { gap: 10px; }
        .calc-btn {
            padding: 14px 8px;
            font-size: 16px;
        }
        .calc-display {
            font-size: 24px;
            padding: 10px 14px;
        }
    }

    html, body { overflow-x: hidden; width: 100%; }
    .app-layout { max-width: 100vw; }
    </style>
</head>
<body>
<div class="app-layout">

<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Main Content -->
<div class="main-content">

    <!-- Top Header -->
    <header class="top-header">
        <div style="display:flex;align-items:center;gap:16px">
            <button class="mobile-toggle" onclick="document.querySelector('.sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('open')">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <div class="page-title">
                <h2><?= $page_title ?></h2>
                <p><?= date('l, d F Y') ?></p>
            </div>
        </div>
        <div class="header-actions">
            <a href="logout.php" class="btn btn-secondary" style="font-size:12px;padding:8px 16px">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width:16px;height:16px"><path d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Logout
            </a>
        </div>
    </header>

    <!-- Page Content -->
    <div class="page-content">

        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="welcome-text">
                <h2>Selamat Datang, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?> ! 👋</h2>
                <p>Berikut ringkasan aktivitas akun Anda hari ini, <?= date('d F Y') ?></p>
            </div>
            <div class="welcome-actions">
                <a href="inquiry.php" class="btn btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px"><path d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 15.803a7.5 7.5 0 0010.607 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Cek Rekening
                </a>
                <a href="qris.php" class="btn btn-secondary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px"><path d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Buat QRIS
                </a>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <!-- Total Transaksi -->
            <div class="stat-card">
                <div class="stat-icon purple">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div class="stat-info">
                    <h3><?= number_format($total_transactions) ?></h3>
                    <p>Total Transaksi</p>
                    <div class="stat-change up">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:14px;height:14px"><path d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <?= $today_transactions ?> hari ini
                    </div>
                </div>
            </div>

            <!-- Total Inquiry -->
            <div class="stat-card">
                <div class="stat-icon blue">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 15.803a7.5 7.5 0 0010.607 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div class="stat-info">
                    <h3><?= number_format($total_inquiry) ?></h3>
                    <p>Cek Tagihan</p>
                    <div class="stat-change up">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:14px;height:14px"><path d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Inquiry sukses
                    </div>
                </div>
            </div>

            <!-- Total QRIS -->
            <div class="stat-card">
                <div class="stat-icon green">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div class="stat-info">
                    <h3><?= number_format($total_qris) ?></h3>
                    <p>Generate QRIS</p>
                    <div class="stat-change up">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:14px;height:14px"><path d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        QRIS dibuat
                    </div>
                </div>
            </div>

            <!-- Total Sukses -->
            <div class="stat-card">
                <div class="stat-icon orange">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div class="stat-info">
                    <h3><?= number_format($total_success) ?></h3>
                    <p>Transaksi Sukses</p>
                    <div class="stat-change up">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:14px;height:14px"><path d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <?= $total_transactions > 0 ? round(($total_success / $total_transactions) * 100) : 0 ?>% success rate
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="section-header">
            <h3>Akses Cepat</h3>
            <p>Pilih layanan yang ingin Anda gunakan</p>
        </div>
        <div class="quick-actions">
            <a href="inquiry.php" class="quick-action-card">
                <div class="qa-icon" style="background:linear-gradient(135deg, var(--primary), var(--primary-dark))">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 15.803a7.5 7.5 0 0010.607 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h4>Cek Tagihan</h4>
                <p>Inquiry tagihan PLN, PDAM, dll</p>
            </a>

            <a href="qris.php" class="quick-action-card">
                <div class="qa-icon" style="background:linear-gradient(135deg, var(--secondary), #082847)">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h4>Generate QRIS</h4>
                <p>Buat kode pembayaran QRIS</p>
            </a>

            <a href="history.php" class="quick-action-card">
                <div class="qa-icon" style="background:linear-gradient(135deg, #059669, #10b981)">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h4>Riwayat</h4>
                <p>Lihat semua histori transaksi</p>
            </a>

            <a href="profile.php" class="quick-action-card">
                <div class="qa-icon" style="background:linear-gradient(135deg, #f59e0b, #d97706)">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0012 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h4>Profil</h4>
                <p>Kelola informasi akun Anda</p>
            </a>

            <div class="quick-action-card" onclick="openCalculator()" style="cursor:pointer">
                <div class="qa-icon" style="background:linear-gradient(135deg, #8b5cf6, #6d28d9)">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15.75 15.75V18m-7.5-6.75h.008v.008H8.25v-.008zm0 2.494h.008v.007H8.25v-.007zm0 2.494h.008v.008H8.25v-.008zm2.498-4.988h.008v.008h-.008v-.008zm0 2.494h.008v.007h-.008v-.007zm0 2.494h.008v.008h-.008v-.008zm2.504-4.988h.008v.008h-.008v-.008zm0 2.494h.008v.007h-.008v-.007zm0 2.494h.008v.008h-.008v-.008zM8.25 6h7.5v2.25h-7.5V6zM12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h4>Kalkulator</h4>
                <p>Alat hitung cepat</p>
            </div>
        </div>

        <!-- Perusahaan Rekening -->
        <div class="card" style="margin-top:32px">
            <div class="card-header">
                <h3>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:20px;height:20px"><path d="M12 21V12.75m0 0l-3 3m3-3l3 3M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12M4.5 9.75V19.875c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Rekening Perusahaan
                </h3>
            </div>
            <div class="bank-grid">
                <!-- PT DYT - AGI -->
                <div class="bank-card" style="border-left:4px solid #6366f1">
                    <div class="bank-card-header">
                        <span class="bank-company">PT DYT</span>
                        <span class="bank-badge" style="background:#eef2ff;color:#6366f1;border:1px solid #c7d2fe">AGI</span>
                    </div>
                    <div class="bank-detail">
                        <span class="bank-label">Account Name</span>
                        <span class="bank-name">DHANATYARA TEKNOLOGI NUSANTARA</span>
                    </div>
                    <div class="bank-detail">
                        <span class="bank-label">Account Number</span>
                        <div class="bank-number-wrapper">
                            <span class="bank-number" id="acc-dyt">5310235214</span>
                            <button class="copy-btn">Copy</button>
                        </div>
                    </div>
                </div>

                <!-- PT SUAS - BRI -->
                <div class="bank-card" style="border-left:4px solid #10b981">
                    <div class="bank-card-header">
                        <span class="bank-company">PT SUAS</span>
                        <span class="bank-badge" style="background:#ecfdf5;color:#059669;border:1px solid #a7f3d0">BRI</span>
                    </div>
                    <div class="bank-detail">
                        <span class="bank-label">Account Name</span>
                        <span class="bank-name">PT SUAS PERSAKAM MANDIRI</span>
                    </div>
                    <div class="bank-detail">
                        <span class="bank-label">Account Number</span>
                        <div class="bank-number-wrapper">
                            <span class="bank-number" id="acc-suas-bri">119401000409305</span>
                            <button class="copy-btn">Copy</button>
                        </div>
                    </div>
                </div>

                <!-- PT SUAS - AGI -->
                <div class="bank-card" style="border-left:4px solid #f59e0b">
                    <div class="bank-card-header">
                        <span class="bank-company">PT SUAS</span>
                        <span class="bank-badge" style="background:#fffbeb;color:#d97706;border:1px solid #fde68a">AGI</span>
                    </div>
                    <div class="bank-detail">
                        <span class="bank-label">Account Name</span>
                        <span class="bank-name">SUAS PERSAKAM MANDIRI</span>
                    </div>
                    <div class="bank-detail">
                        <span class="bank-label">Account Number</span>
                        <div class="bank-number-wrapper">
                            <span class="bank-number" id="acc-suas-agi">5310244921</span>
                            <button class="copy-btn">Copy</button>
                        </div>
                    </div>
                </div>

                <!-- PT NOVUS - BUON -->
                <div class="bank-card" style="border-left:4px solid #e0ae59">
                    <div class="bank-card-header">
                        <span class="bank-company">PT NOVUS</span>
                        <span class="bank-badge" style="background:#fff0f0;color:#0828c4;border:1px solid #bae6fd">BUON</span>
                    </div>
                    <div class="bank-detail">
                        <span class="bank-label">Account Name</span>
                        <span class="bank-name">PT NOVUS TEKNOLOGI GLOBAL</span>
                    </div>
                    <div class="bank-detail">
                        <span class="bank-label">Account Number</span>
                        <div class="bank-number-wrapper">
                            <span class="bank-number" id="acc-novus">10130788382</span>
                            <button class="copy-btn">Copy</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="card" style="margin-top:24px">
            <div class="card-header">
                <h3>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:20px;height:20px"><path d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Transaksi Terbaru
                </h3>
                <a href="history.php" class="btn btn-secondary btn-sm">
                    Lihat Semua
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
            </div>
            <div class="table-wrapper">
                <?php if (empty($recent_transactions)): ?>
                    <div class="empty-state">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <h3>Belum Ada Transaksi</h3>
                        <p>Mulai dengan melakukan inquiry atau membuat QRIS</p>
                        <a href="inquiry.php" class="btn btn-primary" style="margin-top:16px">Mulai Sekarang</a>
                    </div>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID Transaksi</th>
                                <th>Tipe</th>
                                <th>Nomor / ID Pelanggan</th>
                                <th>Status</th>
                                <th>Waktu</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recent_transactions as $trx): ?>
                            <tr>
                                <td>
                                    <span class="trx-id"><?= htmlspecialchars(substr($trx['transaction_id'] ?? $trx['id'], 0, 12)) ?>...</span>
                                </td>
                                <td>
                                    <?php if ($trx['type'] === 'inquiry'): ?>
                                        <span class="badge badge-inquiry">Inquiry</span>
                                    <?php else: ?>
                                        <span class="badge badge-qris">QRIS</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="customer-id"><?= htmlspecialchars($trx['customer_id'] ?? $trx['phone'] ?? '-') ?></span>
                                </td>
                                <td>
                                    <?php
                                    $status = $trx['status'] ?? 'pending';
                                    $badge_class = match($status) {
                                        'success' => 'badge-success',
                                        'failed'  => 'badge-failed',
                                        default   => 'badge-pending'
                                    };
                                    $status_label = match($status) {
                                        'success' => 'Sukses',
                                        'failed'  => 'Gagal',
                                        default   => 'Pending'
                                    };
                                    ?>
                                    <span class="badge <?= $badge_class ?>"><?= $status_label ?></span>
                                </td>
                                <td>
                                    <span class="trx-time"><?= date('d/m/Y H:i', strtotime($trx['created_at'])) ?></span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="history.php?id=<?= $trx['id'] ?>" class="btn btn-ghost btn-sm btn-icon" title="Detail">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px"><path d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" stroke-linecap="round" stroke-linejoin="round"/><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            <?php if (!empty($recent_transactions)): ?>
            <div class="card-footer">
                <span class="text-muted fs-13">Menampilkan <?= count($recent_transactions) ?> transaksi terbaru</span>
                <a href="history.php" class="btn btn-primary btn-sm">
                    Lihat Semua Transaksi
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><path d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Calculator Modal -->
<div class="modal-backdrop" id="calcModal">
    <div class="modal" style="max-width:340px">
        <div class="modal-header">
            <h3>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px"><path d="M15.75 15.75V18m-7.5-6.75h.008v.008H8.25v-.008zm0 2.494h.008v.007H8.25v-.007zm0 2.494h.008v.008H8.25v-.008zm2.498-4.988h.008v.008h-.008v-.008zm0 2.494h.008v.007h-.008v-.007zm0 2.494h.008v.008h-.008v-.008zm2.504-4.988h.008v.008h-.008v-.008zm0 2.494h.008v.007h-.008v-.007zm0 2.494h.008v.008h-.008v-.008zM8.25 6h7.5v2.25h-7.5V6zM12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Kalkulator
            </h3>
            <button class="modal-close" onclick="closeCalculator()">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
        <div class="modal-body" style="padding:16px">
            <div class="calc-display">
                <span id="calcDisplay">0</span>
                <button class="calc-copy" onclick="calcCopy()" title="Copy result">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5-.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 01-1.125-1.125v-9.25m0 0a9.06 9.06 0 011.5-.124H12" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </div>
            <div class="calc-grid">
                <button class="calc-btn func" onclick="calcClear()">C</button>
                <button class="calc-btn func" onclick="calcBackspace()">⌫</button>
                <button class="calc-btn func" onclick="calcSetOp('%')">%</button>
                <button class="calc-btn op" onclick="calcSetOp('/')">÷</button>
                <button class="calc-btn" onclick="calcNum('7')">7</button>
                <button class="calc-btn" onclick="calcNum('8')">8</button>
                <button class="calc-btn" onclick="calcNum('9')">9</button>
                <button class="calc-btn op" onclick="calcSetOp('*')">×</button>
                <button class="calc-btn" onclick="calcNum('4')">4</button>
                <button class="calc-btn" onclick="calcNum('5')">5</button>
                <button class="calc-btn" onclick="calcNum('6')">6</button>
                <button class="calc-btn op" onclick="calcSetOp('-')">−</button>
                <button class="calc-btn" onclick="calcNum('1')">1</button>
                <button class="calc-btn" onclick="calcNum('2')">2</button>
                <button class="calc-btn" onclick="calcNum('3')">3</button>
                <button class="calc-btn op" onclick="calcSetOp('+')">+</button>
                <button class="calc-btn" onclick="calcNum('0')" style="grid-column:span 2">0</button>
                <button class="calc-btn" onclick="calcDot()">.</button>
                <button class="calc-btn eq" onclick="calcEqual()">=</button>
            </div>
        </div>
    </div>
</div>

</div>

<script>
// ===== Mobile Sidebar Toggle =====
const mobileToggle = document.getElementById('mobileToggle');
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sidebarOverlay');

function openSidebar() {
    if (sidebar) sidebar.classList.add('open');
    if (overlay) overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeSidebar() {
    if (sidebar) sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('open');
    document.body.style.overflow = '';
}
if (mobileToggle) mobileToggle.addEventListener('click', openSidebar);
if (overlay) overlay.addEventListener('click', closeSidebar);
window.addEventListener('resize', () => { if (window.innerWidth > 768) closeSidebar(); });

// ===== Copy to Clipboard (Bank) =====
document.querySelectorAll('.bank-grid .copy-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const card = this.closest('.bank-card');
        if (!card) return;
        const company = card.querySelector('.bank-company').textContent.trim();
        const bank = card.querySelector('.bank-badge').textContent.trim();
        const name = card.querySelector('.bank-name').textContent.trim();
        const number = card.querySelector('.bank-number').textContent.trim();
        const text = company + '\n' + bank + '\na.n. ' + name + '\n' + number;
        const done = () => {
            const orig = this.textContent;
            this.textContent = 'Copied!';
            this.classList.add('copied');
            setTimeout(() => {
                this.classList.remove('copied');
                this.textContent = orig;
            }, 1500);
        };
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(done).catch(() => fallbackCopy(text, done));
        } else {
            fallbackCopy(text, done);
        }
    });
});

function fallbackCopy(text, done) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    document.execCommand('copy');
    document.body.removeChild(ta);
    done();
}

// ===== Calculator =====
let calcCurrent = '0', calcPrev = '', calcOp = null, calcReset = false;

function openCalculator() {
    document.getElementById('calcModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}
function closeCalculator() {
    document.getElementById('calcModal').classList.remove('active');
    document.body.style.overflow = '';
}
function updateDisplay() {
    const d = document.querySelector('#calcDisplay');
    d.textContent = calcCurrent.length > 14 ? parseFloat(calcCurrent).toExponential(4) : calcCurrent;
}
function calcNum(n) {
    if (calcReset) { calcCurrent = ''; calcReset = false; }
    if (calcCurrent === '0' && n !== '.') calcCurrent = '';
    calcCurrent += n;
    updateDisplay();
}
function calcDot() {
    if (calcReset) { calcCurrent = '0'; calcReset = false; }
    if (!calcCurrent.includes('.')) calcCurrent += '.';
    updateDisplay();
}
function calcBackspace() {
    if (calcReset) return;
    calcCurrent = calcCurrent.length > 1 ? calcCurrent.slice(0, -1) : '0';
    updateDisplay();
}
function calcClear() {
    calcCurrent = '0'; calcPrev = ''; calcOp = null; calcReset = false;
    updateDisplay();
}
function calcSetOp(op) {
    if (calcOp && !calcReset) calcEqual();
    calcPrev = calcCurrent;
    calcOp = op;
    calcReset = true;
}
function calcEqual() {
    if (!calcOp) return;
    const a = parseFloat(calcPrev), b = parseFloat(calcCurrent);
    let result;
    switch (calcOp) {
        case '+': result = a + b; break;
        case '-': result = a - b; break;
        case '*': result = a * b; break;
        case '/': result = b !== 0 ? a / b : 'Error'; break;
        case '%': result = a % b; break;
        default: result = b;
    }
    calcCurrent = String(result);
    calcOp = null; calcPrev = ''; calcReset = true;
    updateDisplay();
}
function calcCopy() {
    const text = document.querySelector('#calcDisplay').textContent;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(() => {
            const btn = document.querySelector('.calc-copy');
            btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4.5 12.75l6 6 9-13.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            btn.classList.add('copied');
            setTimeout(() => {
                btn.classList.remove('copied');
                btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5-.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 01-1.125-1.125v-9.25m0 0a9.06 9.06 0 011.5-.124H12" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            }, 1500);
        });
    } else {
        fallbackCopy(text, () => {});
    }
}

// Close modal & keyboard
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('calcModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === this) closeCalculator();
        });
    }

    document.addEventListener('paste', function(e) {
        if (!modal.classList.contains('active')) return;
        const val = (e.clipboardData || window.clipboardData).getData('text');
        const num = val.replace(/[^0-9.]/g, '');
        if (num) { calcCurrent = num; calcReset = true; updateDisplay(); }
        e.preventDefault();
    });

    document.addEventListener('keydown', function(e) {
        if (!document.getElementById('calcModal').classList.contains('active')) return;
        if (e.key === 'Escape') { closeCalculator(); return; }
        if (e.key >= '0' && e.key <= '9') { calcNum(e.key); return; }
        if (e.key === '.') { calcDot(); return; }
        if (e.key === 'Backspace') { calcBackspace(); return; }
        if (e.key === 'Delete') { calcClear(); return; }
        if (e.key === 'Enter' || e.key === '=') { calcEqual(); return; }
        if (e.key === '+') { calcSetOp('+'); return; }
        if (e.key === '-') { calcSetOp('-'); return; }
        if (e.key === '*') { calcSetOp('*'); return; }
        if (e.key === '/') { e.preventDefault(); calcSetOp('/'); return; }
        if (e.key === '%') { calcSetOp('%'); return; }
        if ((e.ctrlKey || e.metaKey) && e.key === 'c') { calcCopy(); return; }
        if ((e.ctrlKey || e.metaKey) && e.key === 'v') { e.preventDefault(); }
    });

    // Animate stat cards on load
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(() => {
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });

    // Animate numbers count up
    const statNumbers = document.querySelectorAll('.stat-info h3');
    statNumbers.forEach(el => {
        const target = parseInt(el.textContent.replace(/[^0-9]/g, '')) || 0;
        if (target === 0) return;
        const increment = Math.ceil(target / 40);
        let current = 0;
        const timer = setInterval(() => {
            current = Math.min(current + increment, target);
            el.textContent = current.toLocaleString('id-ID');
            if (current >= target) clearInterval(timer);
        }, 30);
    });
});
</script>
</body>
</html>