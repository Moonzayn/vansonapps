<?php
// dashboard.php
require_once 'includes/functions.php';
requireLogin();

define('PAGE_TITLE', 'Dashboard');
$stats = getTransactionStats($_SESSION['user_id']);
$user = getUser();

// Recent transactions
$db = (new Database())->getConnection();
$stmt = $db->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$_SESSION['user_id']]);
$recentTransactions = $stmt->fetchAll();

// Data Rekening PT Vanson (from DB)
$stmt = $db->query("SELECT * FROM company_accounts ORDER BY company ASC");
$companyAccounts = $stmt->fetchAll();

$bankGradients = [
    'AGI'  => ['gradient' => 'linear-gradient(135deg, #6366f1, #8b5cf6)', 'bg' => '#6366f1'],
    'BRI'  => ['gradient' => 'linear-gradient(135deg, #0ea5e9, #0284c7)', 'bg' => '#0ea5e9'],
    'BUON' => ['gradient' => 'linear-gradient(135deg, #f59e0b, #d97706)', 'bg' => '#f59e0b'],
    'NOBU' => ['gradient' => 'linear-gradient(135deg, #f59e0b, #d97706)', 'bg' => '#f59e0b'],
];

$bankFullNames = [
    'AGI'  => 'AGI (Bank Artha Graha Internasional)',
    'BRI'  => 'BRI (Bank Rakyat Indonesia)',
    'BUON' => 'NOBU (Bank National Nobu)',
    'NOBU' => 'NOBU (Bank National Nobu)',
];

$rekeningList = [];
foreach ($companyAccounts as $acc) {
    $bankShort = $acc['bank_name'];
    $g = $bankGradients[$bankShort] ?? ['gradient' => 'linear-gradient(135deg, #6366f1, #8b5cf6)', 'bg' => '#6366f1'];
    $rekeningList[] = [
        'company'     => $acc['company'],
        'full_name'   => $acc['account_name'],
        'bank'        => $bankFullNames[$bankShort] ?? $bankShort,
        'bank_short'  => $bankShort,
        'account'     => $acc['account_number'],
        'gradient'    => $g['gradient'],
        'icon_bg'     => $g['bg'],
        'logo_letter' => strtoupper(substr($bankShort, 0, 3)),
    ];
}

include 'includes/header.php';
?>

<!-- Custom CSS untuk Rekening Cards -->
<style>
/* ===== Rekening Section ===== */
.rek-section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
}

.rek-section-header h3 {
    font-size: 18px;
    font-weight: 800;
    color: var(--dark);
    display: flex;
    align-items: center;
    gap: 10px;
}

.rek-section-header h3 .rek-badge {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    color: white;
    font-size: 11px;
    padding: 3px 10px;
    border-radius: 20px;
    font-weight: 700;
}

.rek-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 20px;
    margin-bottom: 32px;
}

.rek-card {
    background: var(--white);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--gray-200);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
}

.rek-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    border-color: transparent;
}

.rek-card-top {
    padding: 20px 24px 16px;
    position: relative;
    overflow: hidden;
}

.rek-card-top::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
}

.rek-card-top .rek-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
}

.rek-bank-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 14px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.3px;
    color: white;
}

.rek-bank-badge .bank-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: rgba(255,255,255,0.5);
    animation: pulse-dot 2s infinite;
}

@keyframes pulse-dot {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.5; transform: scale(1.3); }
}

.rek-company {
    font-size: 11px;
    font-weight: 700;
    color: var(--gray-400);
    text-transform: uppercase;
    letter-spacing: 1.2px;
    background: var(--gray-100);
    padding: 4px 10px;
    border-radius: 6px;
}

.rek-info {
    padding: 0 24px 20px;
}

.rek-info-item {
    margin-bottom: 14px;
}

.rek-info-item:last-child {
    margin-bottom: 0;
}

.rek-info-item .rek-label {
    font-size: 10px;
    font-weight: 700;
    color: var(--gray-400);
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 4px;
}

.rek-info-item .rek-label svg {
    width: 12px;
    height: 12px;
}

.rek-info-item .rek-value {
    font-size: 14px;
    font-weight: 700;
    color: var(--dark);
    line-height: 1.4;
}

.rek-info-item .rek-value.account-num {
    font-family: 'JetBrains Mono', 'Fira Code', 'SF Mono', monospace;
    font-size: 18px;
    font-weight: 800;
    letter-spacing: 1.5px;
    color: var(--dark);
}

.rek-card-bottom {
    padding: 0 24px 20px;
    display: flex;
    gap: 8px;
}

.rek-copy-btn {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 16px;
    border: 2px solid var(--gray-200);
    border-radius: 10px;
    background: var(--gray-50);
    color: var(--gray-600);
    font-size: 12px;
    font-weight: 700;
    font-family: var(--font);
    cursor: pointer;
    transition: all 0.3s ease;
}

.rek-copy-btn:hover {
    border-color: var(--primary);
    background: var(--primary-50);
    color: var(--primary);
}

.rek-copy-btn svg {
    width: 15px;
    height: 15px;
}

.rek-copy-btn.copied {
    border-color: var(--success) !important;
    background: var(--success-light) !important;
    color: var(--success) !important;
}

.rek-copy-all {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 20px;
    border: none;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 700;
    font-family: var(--font);
    cursor: pointer;
    transition: all 0.3s ease;
    color: white;
}

.rek-copy-all:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 14px rgba(0,0,0,0.2);
}

.rek-copy-all svg {
    width: 15px;
    height: 15px;
}

.rek-copy-all.copied {
    background: var(--success) !important;
    box-shadow: 0 4px 14px rgba(16, 185, 129, 0.4) !important;
}

/* Toast Notification */
.copy-toast {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background: var(--dark);
    color: white;
    padding: 14px 24px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
    transform: translateY(100px);
    opacity: 0;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 10000;
    backdrop-filter: blur(20px);
}

.copy-toast.show {
    transform: translateY(0);
    opacity: 1;
}

.copy-toast .toast-icon {
    width: 28px;
    height: 28px;
    background: var(--success);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.copy-toast .toast-icon svg {
    width: 14px;
    height: 14px;
    color: white;
}

/* Shimmer effect on hover */
.rek-card::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
    transition: left 0.6s ease;
    pointer-events: none;
}

.rek-card:hover::after {
    left: 100%;
}

@media (max-width: 768px) {
    .rek-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- Welcome Banner -->
<div class="card" style="background: linear-gradient(135deg, #6366f1, #8b5cf6, #06b6d4); border:none; margin-bottom: 32px;">
    <div class="card-body" style="padding: 32px;">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:20px;">
            <div>
                <h2 style="color:white;font-size:24px;font-weight:800;margin-bottom:8px;">
                    Welcome back, <?= e($user['full_name']) ?>! 👋
                </h2>
                <p style="color:rgba(255,255,255,0.8);font-size:14px;max-width:500px;">
                    Manage your account inquiries and QRIS transactions seamlessly with VansonApps payment gateway.
                </p>
            </div>
            <div style="display:flex;gap:12px;">
                <a href="inquiry.php" class="btn" style="background:rgba(255,255,255,0.2);color:white;backdrop-filter:blur(10px);border:1px solid rgba(255,255,255,0.3);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:18px;height:18px;"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                    Inquiry
                </a>
                <a href="qris.php" class="btn" style="background:white;color:var(--primary);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:18px;height:18px;"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5z" /></svg>
                    Generate QRIS
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon purple">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 14.25v2.25m3-4.5v4.5m3-6.75v6.75m3-9v9M6 20.25h12A2.25 2.25 0 0020.25 18V6A2.25 2.25 0 0018 3.75H6A2.25 2.25 0 003.75 6v12A2.25 2.25 0 006 20.25z" /></svg>
        </div>
        <div class="stat-info">
            <h3><?= number_format($stats['total']) ?></h3>
            <p>Total Transactions</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        </div>
        <div class="stat-info">
            <h3><?= number_format($stats['today']) ?></h3>
            <p>Today's Transactions</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" /></svg>
        </div>
        <div class="stat-info">
            <h3><?= number_format($stats['inquiry']) ?></h3>
            <p>Account Inquiries</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5z" /></svg>
        </div>
        <div class="stat-info">
            <h3><?= number_format($stats['qris']) ?></h3>
            <p>QRIS Generated</p>
        </div>
    </div>
</div>

<!-- ============================== -->
<!-- REKENING PT VANSON SECTION     -->
<!-- ============================== -->
<div class="rek-section-header">
    <h3>
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:24px;height:24px;color:var(--primary);">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
        </svg>
        Rekening PT Vanson
        <span class="rek-badge"><?= count($rekeningList) ?> Accounts</span>
    </h3>
    <a href="company_accounts.php" class="btn btn-secondary" style="font-size:12px;padding:6px 14px;">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:14px;height:14px;"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Kelola
    </a>
</div>

<div class="rek-grid">
    <?php foreach ($rekeningList as $index => $rek): ?>
    <div class="rek-card" id="rekCard<?= $index ?>">
        <!-- Color Bar Top -->
        <div style="height:4px;<?= $rek['gradient'] ?>;background:<?= $rek['gradient'] ?>;"></div>
        
        <div class="rek-card-top">
            <div class="rek-row">
                <div class="rek-bank-badge" style="background:<?= $rek['gradient'] ?>;">
                    <span class="bank-dot"></span>
                    <?= e($rek['bank_short']) ?>
                </div>
                <span class="rek-company"><?= e($rek['company']) ?></span>
            </div>
        </div>
        
        <div class="rek-info">
            <div class="rek-info-item">
                <div class="rek-label">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0" /></svg>
                    Account Name
                </div>
                <div class="rek-value"><?= e($rek['full_name']) ?></div>
            </div>
            
            <div class="rek-info-item">
                <div class="rek-label">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0012 9.75c-2.551 0-5.056.2-7.5.582V21" /></svg>
                    Bank
                </div>
                <div class="rek-value"><?= e($rek['bank']) ?></div>
            </div>
            
            <div class="rek-info-item">
                <div class="rek-label">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" /></svg>
                    Account Number
                </div>
                <div class="rek-value account-num"><?= e($rek['account']) ?></div>
            </div>
        </div>
        
        <div class="rek-card-bottom">
            <!-- Copy Nomor Rekening -->
            <button class="rek-copy-btn" onclick="copyRekNumber(this, '<?= e($rek['account']) ?>', '<?= e($rek['bank_short']) ?>')">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9.75a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184" /></svg>
                Copy No. Rek
            </button>
            
            <!-- Copy Semua Info -->
            <button class="rek-copy-all" style="background:<?= $rek['gradient'] ?>;" 
                    onclick="copyRekAll(this, <?= $index ?>)"
                    data-company="<?= e($rek['company']) ?>"
                    data-name="<?= e($rek['full_name']) ?>"
                    data-bank="<?= e($rek['bank']) ?>"
                    data-account="<?= e($rek['account']) ?>">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 7.5V6.108c0-1.135.845-2.098 1.976-2.192.373-.03.748-.057 1.123-.08M15.75 18H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08M15.75 18.75v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5A3.375 3.375 0 006.375 7.5H5.25m11.9-3.664A2.251 2.251 0 0015 2.25h-1.5a2.251 2.251 0 00-2.15 1.586m5.8 0c.065.21.1.433.1.664v.75h-6V4.5c0-.231.035-.454.1-.664M6.75 7.5H4.875c-.621 0-1.125.504-1.125 1.125v12c0 .621.504 1.125 1.125 1.125h14.25c.621 0 1.125-.504 1.125-1.125V16.5a9 9 0 00-9-9z" /></svg>
                Copy All
            </button>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Quick Actions -->
<h3 style="font-size:18px;font-weight:700;margin-bottom:16px;color:var(--dark);">Quick Actions</h3>
<div class="quick-actions">
    <a href="inquiry.php" class="quick-action-card">
        <div class="qa-icon" style="background:linear-gradient(135deg, #6366f1, #8b5cf6);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
        </div>
        <h4>Account Inquiry</h4>
        <p>Check bank account details</p>
    </a>
    <a href="qris.php" class="quick-action-card">
        <div class="qa-icon" style="background:linear-gradient(135deg, #0ea5e9, #06b6d4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" /></svg>
        </div>
        <h4>Generate QRIS</h4>
        <p>Create QR payment code</p>
    </a>
    <a href="history.php" class="quick-action-card">
        <div class="qa-icon" style="background:linear-gradient(135deg, #10b981, #059669);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" /></svg>
        </div>
        <h4>History</h4>
        <p>View all transactions</p>
    </a>
</div>

<!-- Recent Transactions -->
<div class="card">
    <div class="card-header">
        <h3>
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            Recent Transactions
        </h3>
        <a href="history.php" class="btn btn-secondary" style="font-size:12px;padding:6px 14px;">View All</a>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (empty($recentTransactions)): ?>
            <div class="empty-state">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m6 4.125l2.25 2.25m0 0l2.25 2.25M12 13.875l2.25-2.25M12 13.875l-2.25 2.25M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" /></svg>
                <h3>No transactions yet</h3>
                <p>Start by making an account inquiry or generating a QRIS code</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Reference</th>
                            <th>Details</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recentTransactions as $trx): ?>
                        <tr>
                            <td><?= date('d M Y H:i', strtotime($trx['created_at'])) ?></td>
                            <td>
                                <span class="badge badge-<?= $trx['type'] ?>">
                                    <?= strtoupper($trx['type']) ?>
                                </span>
                            </td>
                            <td style="font-family:monospace;font-size:12px;"><?= e($trx['reference'] ?? '-') ?></td>
                            <td>
                                <?php if ($trx['type'] === 'inquiry'): ?>
                                    <?= e($trx['bank_code']) ?> - <?= e($trx['account_number']) ?>
                                <?php else: ?>
                                    <?= formatRupiah($trx['amount'] ?? 0) ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-<?= $trx['status'] === 'success' ? 'success' : ($trx['status'] === 'failed' ? 'failed' : 'pending') ?>">
                                    <?= strtoupper($trx['status']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Toast Notification -->
<div class="copy-toast" id="copyToast">
    <div class="toast-icon">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
    </div>
    <span id="toastMessage">Copied to clipboard!</span>
</div>

<!-- JavaScript untuk Copy Functions -->
<script>
// Show toast notification
function showToast(message) {
    const toast = document.getElementById('copyToast');
    const toastMsg = document.getElementById('toastMessage');
    toastMsg.textContent = message;
    toast.classList.add('show');
    
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}

// Copy nomor rekening saja
function copyRekNumber(btn, accountNumber, bankShort) {
    navigator.clipboard.writeText(accountNumber).then(() => {
        // Button feedback
        const originalHTML = btn.innerHTML;
        btn.classList.add('copied');
        btn.innerHTML = `
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" style="width:15px;height:15px;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
            </svg>
            Copied!
        `;
        
        showToast(`No. Rekening ${bankShort} berhasil dicopy!`);
        
        setTimeout(() => {
            btn.classList.remove('copied');
            btn.innerHTML = originalHTML;
        }, 2500);
    }).catch(() => {
        // Fallback
        fallbackCopy(accountNumber);
        showToast(`No. Rekening ${bankShort} berhasil dicopy!`);
    });
}

// Copy semua info rekening
function copyRekAll(btn, index) {
    const company = btn.dataset.company;
    const name    = btn.dataset.name;
    const bank    = btn.dataset.bank;
    const account = btn.dataset.account;
    
    const fullText = `${company}\n` +
                     `━━━━━━━━━━━━━━━━━━━━━━━\n` +
                     `🏦 Bank      : ${bank}\n` +
                     `👤 Nama      : ${name}\n` +
                     `💳 No. Rek   : ${account}\n` +
                     `━━━━━━━━━━━━━━━━━━━━━━━`;
    
    navigator.clipboard.writeText(fullText).then(() => {
        // Button feedback
        const originalHTML = btn.innerHTML;
        btn.classList.add('copied');
        btn.innerHTML = `
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" style="width:15px;height:15px;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
            </svg>
            Copied!
        `;
        
        showToast(`Info rekening ${company} berhasil dicopy!`);
        
        setTimeout(() => {
            btn.classList.remove('copied');
            btn.innerHTML = originalHTML;
        }, 2500);
    }).catch(() => {
        fallbackCopy(fullText);
        showToast(`Info rekening ${company} berhasil dicopy!`);
    });
}

// Fallback copy untuk browser lama
function fallbackCopy(text) {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.style.position = 'fixed';
    textarea.style.left = '-9999px';
    document.body.appendChild(textarea);
    textarea.select();
    try {
        document.execCommand('copy');
    } catch (err) {
        console.error('Copy failed:', err);
    }
    document.body.removeChild(textarea);
}
</script>

<?php include 'includes/footer.php'; ?>