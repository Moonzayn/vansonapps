<?php
// history.php
require_once 'includes/functions.php';
requireLogin();

define('PAGE_TITLE', 'Transaction History');

$db = (new Database())->getConnection();

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

// Filter
$typeFilter = $_GET['type'] ?? '';
$whereClause = "WHERE user_id = ?";
$params = [$_SESSION['user_id']];

if ($typeFilter && in_array($typeFilter, ['inquiry', 'qris'])) {
    $whereClause .= " AND type = ?";
    $params[] = $typeFilter;
}

// Count total
$countStmt = $db->prepare("SELECT COUNT(*) as total FROM transactions $whereClause");
$countStmt->execute($params);
$totalRows = $countStmt->fetch()['total'];
$totalPages = ceil($totalRows / $perPage);

// Fetch transactions
$stmt = $db->prepare("SELECT * FROM transactions $whereClause ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$banks = getBankList();

include 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3>
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            All Transactions
            <span style="font-size:12px;font-weight:500;color:var(--gray-500);margin-left:8px;">(<?= number_format($totalRows) ?> total)</span>
        </h3>
        <div style="display:flex;gap:8px;">
            <a href="history.php" class="btn btn-secondary <?= !$typeFilter ? 'btn-primary' : '' ?>" style="font-size:12px;padding:6px 14px;">All</a>
            <a href="history.php?type=inquiry" class="btn btn-secondary <?= $typeFilter === 'inquiry' ? 'btn-primary' : '' ?>" style="font-size:12px;padding:6px 14px;">Inquiry</a>
            <a href="history.php?type=qris" class="btn btn-secondary <?= $typeFilter === 'qris' ? 'btn-primary' : '' ?>" style="font-size:12px;padding:6px 14px;">QRIS</a>
        </div>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (empty($transactions)): ?>
            <div class="empty-state">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m6 4.125l2.25 2.25m0 0l2.25 2.25M12 13.875l2.25-2.25M12 13.875l-2.25 2.25M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" /></svg>
                <h3>No transactions found</h3>
                <p>Your transaction history will appear here</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date & Time</th>
                            <th>Type</th>
                            <th>Reference</th>
                            <th>Details</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($transactions as $i => $trx): ?>
                        <tr>
                            <td style="color:var(--gray-400);font-size:12px;"><?= $offset + $i + 1 ?></td>
                            <td>
                                <div style="font-weight:600;font-size:13px;"><?= date('d M Y', strtotime($trx['created_at'])) ?></div>
                                <div style="font-size:11px;color:var(--gray-400);"><?= date('H:i:s', strtotime($trx['created_at'])) ?></div>
                            </td>
                            <td>
                                <span class="badge badge-<?= $trx['type'] ?>">
                                    <?= strtoupper($trx['type']) ?>
                                </span>
                            </td>
                            <td style="font-family:monospace;font-size:12px;max-width:150px;overflow:hidden;text-overflow:ellipsis;"><?= e($trx['reference'] ?? '-') ?></td>
                            <td>
                                <?php if ($trx['type'] === 'inquiry'): ?>
                                    <div style="font-size:13px;font-weight:600;"><?= e($banks[$trx['bank_code']] ?? $trx['bank_code']) ?></div>
                                    <div style="font-size:11px;color:var(--gray-500);">Acc: <?= e($trx['account_number']) ?></div>
                                <?php else: ?>
                                    <div style="font-size:13px;font-weight:700;color:var(--primary);"><?= formatRupiah($trx['amount'] ?? 0) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                    $statusClass = 'pending';
                                    if ($trx['status'] === 'success') $statusClass = 'success';
                                    if ($trx['status'] === 'failed') $statusClass = 'failed';
                                ?>
                                <span class="badge badge-<?= $statusClass ?>">
                                    <?= strtoupper($trx['status']) ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-secondary" style="font-size:11px;padding:4px 10px;" 
                                        onclick="toggleDetail(<?= $trx['id'] ?>)">
                                    Detail
                                </button>
                            </td>
                        </tr>
                        <tr id="detail-<?= $trx['id'] ?>" style="display:none;">
                            <td colspan="7" style="background:var(--gray-50);padding:0;">
                                <div style="padding:16px 24px;">
                                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                                        <div>
                                            <h5 style="font-size:12px;font-weight:700;color:var(--gray-500);text-transform:uppercase;margin-bottom:8px;">Request</h5>
                                            <pre style="background:var(--dark);color:#a5b4fc;padding:12px;border-radius:8px;font-size:11px;overflow-x:auto;white-space:pre-wrap;"><?= e(json_encode(json_decode($trx['request_data'] ?? '{}'), JSON_PRETTY_PRINT)) ?></pre>
                                        </div>
                                        <div>
                                            <h5 style="font-size:12px;font-weight:700;color:var(--gray-500);text-transform:uppercase;margin-bottom:8px;">Response</h5>
                                            <pre style="background:var(--dark);color:#a5b4fc;padding:12px;border-radius:8px;font-size:11px;overflow-x:auto;white-space:pre-wrap;"><?= e(json_encode(json_decode($trx['response_data'] ?? '{}'), JSON_PRETTY_PRINT)) ?></pre>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div style="padding:16px 24px;display:flex;justify-content:center;gap:4px;border-top:1px solid var(--gray-200);">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>&type=<?= e($typeFilter) ?>" class="btn btn-secondary" style="font-size:12px;padding:6px 12px;">← Prev</a>
                <?php endif; ?>
                
                <?php 
                $start = max(1, $page - 2);
                $end = min($totalPages, $page + 2);
                for ($p = $start; $p <= $end; $p++): 
                ?>
                    <a href="?page=<?= $p ?>&type=<?= e($typeFilter) ?>" 
                       class="btn <?= $p === $page ? 'btn-primary' : 'btn-secondary' ?>" 
                       style="font-size:12px;padding:6px 12px;min-width:36px;">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?>&type=<?= e($typeFilter) ?>" class="btn btn-secondary" style="font-size:12px;padding:6px 12px;">Next →</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleDetail(id) {
    const row = document.getElementById('detail-' + id);
    if (row) {
        row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
    }
}
</script>

<?php include 'includes/footer.php'; ?>