<?php
require_once 'includes/functions.php';
require_once 'config/database.php';
requireLogin();

$db = (new Database())->getConnection();

if (isset($_GET['action'])) {
    header('Content-Type: application/json');

    try {
        switch ($_GET['action']) {
            case 'get':
                $search = $_GET['search'] ?? '';
                $bank_filter = $_GET['bank'] ?? '';
                $page = max(1, intval($_GET['page'] ?? 1));
                $per_page = max(5, intval($_GET['per_page'] ?? 10));
                $sort = $_GET['sort'] ?? 'company';
                $order = strtoupper($_GET['order'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';

                $allowed_sorts = ['id','company','bank_name','account_name','account_number','created_at'];
                if (!in_array($sort, $allowed_sorts)) $sort = 'company';

                $where = "WHERE 1=1";
                $params = [];

                if ($search) {
                    $where .= " AND (company LIKE ? OR account_name LIKE ? OR account_number LIKE ?)";
                    $s = "%$search%";
                    $params[] = $s; $params[] = $s; $params[] = $s;
                }
                if ($bank_filter) {
                    $where .= " AND bank_name = ?";
                    $params[] = $bank_filter;
                }

                $stmt = $db->prepare("SELECT COUNT(*) as total FROM company_accounts $where");
                $stmt->execute($params);
                $total = $stmt->fetch()['total'];

                $total_pages = max(1, ceil($total / $per_page));
                $page = min($page, $total_pages);
                $offset = ($page - 1) * $per_page;

                $sql = "SELECT * FROM company_accounts $where ORDER BY $sort $order LIMIT ? OFFSET ?";
                $params[] = (int)$per_page;
                $params[] = (int)$offset;
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                $accounts = $stmt->fetchAll();

                $banks = $db->query("SELECT DISTINCT bank_name FROM company_accounts ORDER BY bank_name")->fetchAll(PDO::FETCH_COLUMN);

                echo json_encode([
                    'success' => true,
                    'accounts' => $accounts,
                    'banks' => $banks,
                    'pagination' => [
                        'page' => $page,
                        'per_page' => $per_page,
                        'total' => $total,
                        'total_pages' => $total_pages
                    ]
                ]);
                break;

            case 'create':
                $input = json_decode(file_get_contents('php://input'), true);
                $company = trim($input['company'] ?? '');
                $bank_name = trim($input['bank_name'] ?? '');
                $account_name = trim($input['account_name'] ?? '');
                $account_number = trim($input['account_number'] ?? '');

                if (!$company || !$bank_name || !$account_name || !$account_number) {
                    echo json_encode(['success' => false, 'message' => 'Semua field harus diisi']);
                    break;
                }

                $stmt = $db->prepare("INSERT INTO company_accounts (company, bank_name, account_name, account_number) VALUES (?, ?, ?, ?)");
                $stmt->execute([$company, $bank_name, $account_name, $account_number]);

                echo json_encode(['success' => true, 'message' => 'Rekening berhasil ditambahkan']);
                break;

            case 'get_by_id':
                $id = intval($_GET['id'] ?? 0);
                $stmt = $db->prepare("SELECT * FROM company_accounts WHERE id = ?");
                $stmt->execute([$id]);
                $account = $stmt->fetch();

                if ($account) {
                    echo json_encode(['success' => true, 'account' => $account]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Rekening tidak ditemukan']);
                }
                break;

            case 'update':
                $input = json_decode(file_get_contents('php://input'), true);
                $id = intval($input['id'] ?? 0);
                $company = trim($input['company'] ?? '');
                $bank_name = trim($input['bank_name'] ?? '');
                $account_name = trim($input['account_name'] ?? '');
                $account_number = trim($input['account_number'] ?? '');

                if (!$id || !$company || !$bank_name || !$account_name || !$account_number) {
                    echo json_encode(['success' => false, 'message' => 'Semua field harus diisi']);
                    break;
                }

                $stmt = $db->prepare("UPDATE company_accounts SET company=?, bank_name=?, account_name=?, account_number=? WHERE id=?");
                $stmt->execute([$company, $bank_name, $account_name, $account_number, $id]);

                echo json_encode(['success' => true, 'message' => 'Rekening berhasil diupdate']);
                break;

            case 'delete':
                $input = json_decode(file_get_contents('php://input'), true);
                $id = intval($input['id'] ?? 0);

                $stmt = $db->prepare("DELETE FROM company_accounts WHERE id = ?");
                $stmt->execute([$id]);

                echo json_encode(['success' => true, 'message' => 'Rekening berhasil dihapus']);
                break;

            default:
                echo json_encode(['success' => false, 'message' => 'Unknown action']);
        }
    } catch (\Throwable $e) {
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    }
    exit;
}

$banks = $db->query("SELECT DISTINCT bank_name FROM company_accounts ORDER BY bank_name")->fetchAll(PDO::FETCH_COLUMN);

$page_title = 'Company Accounts';
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
define('APP_NAME', 'VansonApps');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
    .toolbar {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }
    .search-box {
        display: flex;
        align-items: center;
        background: var(--gray-100);
        border: 1.5px solid var(--gray-200);
        border-radius: var(--radius-sm);
        padding: 0 14px;
        flex: 1;
        min-width: 200px;
        transition: var(--transition);
    }
    .search-box:focus-within {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
    }
    .search-box input {
        border: none;
        background: none;
        padding: 10px 12px;
        font-size: 14px;
        font-family: inherit;
        color: var(--dark);
        width: 100%;
        outline: none;
    }
    .filter-select {
        padding: 10px 36px 10px 14px;
        border: 1.5px solid var(--gray-200);
        border-radius: var(--radius-sm);
        font-size: 14px;
        font-family: inherit;
        color: var(--dark);
        background: var(--gray-50);
        cursor: pointer;
        outline: none;
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 12px center;
        min-width: 130px;
    }
    .filter-select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
    }
    .bank-badge {
        font-size: 11px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 100px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        background: var(--primary-50);
        color: var(--primary);
        border: 1px solid #c7d2fe;
    }
    .bank-badge.bri { background: #ecfdf5; color: #059669; border-color: #a7f3d0; }
    .bank-badge.agi { background: #eef2ff; color: #6366f1; border-color: #c7d2fe; }
    .bank-badge.nobu { background: #fff0f0; color: #0828c4; border-color: #bae6fd; }
    .acc-number {
        font-family: 'Courier New', monospace;
        font-weight: 700;
        color: var(--dark);
        letter-spacing: 1px;
        font-size: 14px;
    }
    .acc-name {
        font-size: 13px;
        color: var(--gray-600);
    }
    .row-actions {
        display: flex;
        gap: 4px;
        white-space: nowrap;
    }
    .empty-state {
        text-align: center;
        padding: 60px 24px;
        color: var(--gray-500);
    }
    .empty-state svg { width: 64px; height: 64px; color: var(--gray-300); margin-bottom: 16px; }
    .empty-state h3 { font-size: 18px; font-weight: 600; color: var(--dark); margin-bottom: 8px; }
    .empty-state p { font-size: 14px; }

    .inline-input {
        width: 100%;
        padding: 6px 10px;
        border: 1.5px solid var(--primary);
        border-radius: 6px;
        font-size: 13px;
        font-family: inherit;
        color: var(--dark);
        background: white;
        outline: none;
        box-sizing: border-box;
        transition: border-color 0.2s;
    }
    .inline-input:focus {
        border-color: var(--primary-dark);
        box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
    }
    .inline-input-sm { width: 100px; }
    .editing-row { background: #f8faff !important; }
    .editing-row td { padding: 6px 10px !important; }

    @media (max-width: 768px) {
        .toolbar { flex-direction: column; align-items: stretch; }
        .search-box { min-width: 100%; }
        .filter-select { width: 100%; }
        .table { font-size: 12px; }
        .inline-input { font-size: 12px; padding: 5px 8px; }
    }
    </style>
</head>
<body>
<div class="app-layout">

<?php include 'includes/sidebar.php'; ?>

<div class="main-content">
    <header class="top-header">
        <div style="display:flex;align-items:center;gap:16px">
            <button class="mobile-toggle" onclick="document.querySelector('.sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('open')">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <div class="page-title">
                <h2><?= $page_title ?></h2>
                <p>Kelola data rekening perusahaan</p>
            </div>
        </div>
        <div class="header-actions">
            <button class="btn btn-primary" onclick="addNewRow()">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px"><path d="M12 4.5v15m7.5-7.5h-15" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Tambah Rekening
            </button>
        </div>
    </header>

    <div class="page-content">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon purple">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:24px;height:24px"><path d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125V9M17.25 6v6h-3.75M3 18h.75a.75.75 0 00.75-.75V14.25c0-.414.336-.75.75-.75H15" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div class="stat-info">
                    <h3 id="statTotal">0</h3>
                    <p>Total Rekening</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:24px;height:24px"><path d="M8.25 21v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21m0 0h4.5V3.545M12.75 21h7.5V10.75M2.25 21h1.5m18 0h-18M2.25 9l4.5-1.636M18.75 3l-1.5.545m0 6.205l3 1m1.5.5l-1.5-.5M6.75 7.364V3h-3v18m3-13.636l10.5-3.819" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div class="stat-info">
                    <h3 id="statBanks">0</h3>
                    <p>Bank Terdaftar</p>
                </div>
            </div>
        </div>

        <div class="toolbar">
            <div class="search-box">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;color:var(--gray-400)"><path d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 15.803a7.5 7.5 0 0010.607 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <input type="text" id="searchInput" placeholder="Cari perusahaan, nama, no. rekening...">
            </div>
            <select class="filter-select" id="bankFilter">
                <option value="">Semua Bank</option>
                <?php foreach ($banks as $b): ?>
                <option value="<?= e($b) ?>"><?= e($b) ?></option>
                <?php endforeach; ?>
            </select>
            <select class="filter-select" id="perPageSelect" style="min-width:80px">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
            </select>
        </div>

        <div class="card">
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th data-sort="company" class="sorted">Perusahaan <span class="sort-icon">↑</span></th>
                            <th data-sort="bank_name">Bank <span class="sort-icon">⇅</span></th>
                            <th data-sort="account_name">Atas Nama <span class="sort-icon">⇅</span></th>
                            <th data-sort="account_number">No. Rekening <span class="sort-icon">⇅</span></th>
                            <th style="width:140px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <tr>
                            <td colspan="5" style="text-align:center;padding:40px;color:var(--gray-400)">
                                Memuat data...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer" style="justify-content:space-between">
                <span class="text-muted fs-13" id="paginationInfo">Menampilkan 0 dari 0 rekening</span>
                <div class="pagination" id="paginationControls"></div>
            </div>
        </div>
    </div>
</div>

<div class="sidebar-overlay" id="sidebarOverlay"></div>
</div>

<script>
let currentPage = 1;
let currentSort = 'company';
let currentOrder = 'ASC';
let searchTimer = null;
let editingId = null;
let accountData = [];

function loadAccounts() {
    const search = document.getElementById('searchInput').value;
    const bank = document.getElementById('bankFilter').value;
    const perPage = document.getElementById('perPageSelect').value;
    const params = new URLSearchParams({
        action: 'get', search, bank,
        page: currentPage, per_page: perPage,
        sort: currentSort, order: currentOrder
    });

    fetch('company_accounts.php?' + params)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            accountData = data.accounts;
            renderTable(data.accounts);
            renderPagination(data.pagination);
            updateStats(data.pagination, data.banks);
        });
}

function renderTable(accounts) {
    const tbody = document.getElementById('tableBody');
    if (!accounts.length) {
        tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125V9M17.25 6v6h-3.75M3 18h.75a.75.75 0 00.75-.75V14.25c0-.414.336-.75.75-.75H15" stroke-linecap="round" stroke-linejoin="round"/></svg><h3>Belum Ada Rekening</h3><p>Tambahkan rekening perusahaan baru</p></div></td></tr>';
        editingId = null;
        return;
    }
    tbody.innerHTML = accounts.map(a => {
        if (editingId === a.id) {
            return renderEditRow(a);
        }
        return renderViewRow(a);
    }).join('');
}

function renderViewRow(a) {
    return `<tr data-id="${a.id}">
        <td><span class="account-company" style="font-weight:700">${esc(a.company)}</span></td>
        <td><span class="bank-badge ${esc(a.bank_name).toLowerCase()}">${esc(a.bank_name)}</span></td>
        <td><span class="acc-name">${esc(a.account_name)}</span></td>
        <td><span class="acc-number">${esc(a.account_number)}</span></td>
        <td>
            <div class="row-actions">
                <button class="btn btn-ghost btn-sm btn-icon" onclick="editRow(${a.id})" title="Edit">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px"><path d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
                <button class="btn btn-ghost btn-sm btn-icon" onclick="deleteRow(${a.id})" title="Hapus" style="color:var(--danger)">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px"><path d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </div>
        </td>
    </tr>`;
}

function renderEditRow(a) {
    return `<tr class="editing-row" data-id="${a.id}">
        <td><input class="inline-input" id="edit_company_${a.id}" value="${esc(a.company)}" placeholder="Perusahaan"></td>
        <td><input class="inline-input inline-input-sm" id="edit_bank_${a.id}" value="${esc(a.bank_name)}" placeholder="Bank"></td>
        <td><input class="inline-input" id="edit_name_${a.id}" value="${esc(a.account_name)}" placeholder="Atas Nama"></td>
        <td><input class="inline-input" id="edit_number_${a.id}" value="${esc(a.account_number)}" placeholder="No. Rekening"></td>
        <td>
            <div class="row-actions">
                <button class="btn btn-primary btn-sm" onclick="saveRow(${a.id})" style="padding:6px 12px;font-size:12px">Simpan</button>
                <button class="btn btn-secondary btn-sm" onclick="cancelEdit()" style="padding:6px 12px;font-size:12px">Batal</button>
            </div>
        </td>
    </tr>`;
}

function renderNewRow() {
    editingId = 'new';
    loadAccounts();
}

function addNewRow() {
    if (editingId === 'new') { cancelEdit(); return; }
    cancelEdit();
    editingId = 'new';
    const tbody = document.getElementById('tableBody');
    const newRow = `<tr class="editing-row" data-id="new">
        <td><input class="inline-input" id="new_company" placeholder="Contoh: PT DYT"></td>
        <td><input class="inline-input inline-input-sm" id="new_bank" placeholder="Bank"></td>
        <td><input class="inline-input" id="new_name" placeholder="Atas Nama"></td>
        <td><input class="inline-input" id="new_number" placeholder="No. Rekening"></td>
        <td>
            <div class="row-actions">
                <button class="btn btn-primary btn-sm" onclick="saveNewRow()" style="padding:6px 12px;font-size:12px">Simpan</button>
                <button class="btn btn-secondary btn-sm" onclick="cancelEdit()" style="padding:6px 12px;font-size:12px">Batal</button>
            </div>
        </td>
    </tr>`;
    if (accountData.length === 0) {
        document.getElementById('tableBody').innerHTML = newRow;
    } else {
        const existing = tbody.innerHTML;
        tbody.innerHTML = newRow + existing;
    }
    document.getElementById('new_company').focus();
}

function editRow(id) {
    cancelEdit();
    editingId = id;
    loadAccounts();
}

function saveRow(id) {
    const data = {
        id,
        company: document.getElementById('edit_company_' + id).value.trim(),
        bank_name: document.getElementById('edit_bank_' + id).value.trim(),
        account_name: document.getElementById('edit_name_' + id).value.trim(),
        account_number: document.getElementById('edit_number_' + id).value.trim()
    };
    if (!data.company || !data.bank_name || !data.account_name || !data.account_number) {
        alert('Semua field harus diisi');
        return;
    }
    fetch('company_accounts.php?action=update', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
        .then(r => r.json())
        .then(res => {
            editingId = null;
            if (res.success) loadAccounts();
            else alert(res.message);
        });
}

function saveNewRow() {
    const data = {
        company: document.getElementById('new_company').value.trim(),
        bank_name: document.getElementById('new_bank').value.trim(),
        account_name: document.getElementById('new_name').value.trim(),
        account_number: document.getElementById('new_number').value.trim()
    };
    if (!data.company || !data.bank_name || !data.account_name || !data.account_number) {
        alert('Semua field harus diisi');
        return;
    }
    fetch('company_accounts.php?action=create', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
        .then(r => r.json())
        .then(res => {
            editingId = null;
            if (res.success) loadAccounts();
            else alert(res.message);
        });
}

function cancelEdit() {
    if (editingId === null) return;
    editingId = null;
    loadAccounts();
}

function deleteRow(id) {
    if (!confirm('Hapus rekening ini?')) return;
    fetch('company_accounts.php?action=delete', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id})
    })
        .then(r => r.json())
        .then(res => {
            if (res.success) loadAccounts();
        });
}

function updateStats(pagination, banks) {
    document.getElementById('statTotal').textContent = pagination.total;
    document.getElementById('statBanks').textContent = banks ? banks.length : 0;
}

function renderPagination(p) {
    document.getElementById('paginationInfo').textContent = `Menampilkan ${p.total > 0 ? ((p.page-1)*p.per_page+1) : 0}-${Math.min(p.page*p.per_page, p.total)} dari ${p.total} rekening`;
    const c = document.getElementById('paginationControls');
    let html = '';
    html += `<button class="page-btn" onclick="goToPage(${p.page-1})" ${p.page <= 1 ? 'disabled' : ''}>&laquo;</button>`;
    for (let i = 1; i <= p.total_pages; i++) {
        html += `<button class="page-btn ${i === p.page ? 'active' : ''}" onclick="goToPage(${i})">${i}</button>`;
    }
    html += `<button class="page-btn" onclick="goToPage(${p.page+1})" ${p.page >= p.total_pages ? 'disabled' : ''}>&raquo;</button>`;
    c.innerHTML = html;
}

function goToPage(p) { editingId = null; currentPage = p; loadAccounts(); }

document.addEventListener('click', function(e) {
    const th = e.target.closest('th[data-sort]');
    if (!th) return;
    const sort = th.dataset.sort;
    if (currentSort === sort) {
        currentOrder = currentOrder === 'ASC' ? 'DESC' : 'ASC';
    } else {
        currentSort = sort;
        currentOrder = 'ASC';
    }
    document.querySelectorAll('th[data-sort]').forEach(t => t.classList.remove('sorted'));
    th.classList.add('sorted');
    th.querySelector('.sort-icon').textContent = currentOrder === 'ASC' ? '↑' : '↓';
    editingId = null;
    loadAccounts();
});

document.getElementById('searchInput').addEventListener('input', function() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { editingId = null; currentPage = 1; loadAccounts(); }, 300);
});
document.getElementById('bankFilter').addEventListener('change', function() {
    editingId = null; currentPage = 1; loadAccounts();
});
document.getElementById('perPageSelect').addEventListener('change', function() {
    editingId = null; currentPage = 1; loadAccounts();
});

function esc(s) {
    const d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
}

document.addEventListener('DOMContentLoaded', loadAccounts);
</script>

</body>
</html>
