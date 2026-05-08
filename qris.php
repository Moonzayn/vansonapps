<?php
// qris.php
require_once 'includes/functions.php';
requireLogin();

define('PAGE_TITLE', 'Generate QRIS');

include 'includes/header.php';

$result = null;
$error = null;
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        $amount = intval($_POST['amount'] ?? 0);
        $reference = 'VQC-' . strtoupper(bin2hex(random_bytes(8)));
        $expiryMinutes = 30;
        $viewName = 'Vanson Quality Checker';
        $callback = 'https://webhook.site/' . bin2hex(random_bytes(16));
        
        $formData = $_POST;
        
        if ($amount <= 0) {
            $error = 'Amount is required';
        } else {
            $apiData = [
                'reference' => $reference,
                'amount' => $amount,
                'expiry_minutes' => $expiryMinutes,
                'view_name' => $viewName,
                'additional_info' => [
                    'callback' => $callback
                ]
            ];
            
            $response = callAPI('/transaction/qris', $apiData);
            
            // Save transaction
            $db = (new Database())->getConnection();
            $stmt = $db->prepare("INSERT INTO transactions (user_id, type, reference, amount, status, request_data, response_data) VALUES (?, 'qris', ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_SESSION['user_id'],
                $reference,
                $amount,
                $response['success'] ? 'success' : 'failed',
                json_encode($apiData),
                $response['raw']
            ]);
            
            $result = $response;
        }
    }
}
?>

<div class="grid-2">
    <!-- Form Section -->
    <div class="card">
        <div class="card-header">
            <h3>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" /></svg>
                QRIS Generator
            </h3>
        </div>
        <div class="card-body">
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
                    <?= e($error) ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" data-loading>
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                
                <div class="form-group">
                    <label for="amount">Amount (IDR)</label>
                    <input type="number" id="amount" name="amount" class="form-control" 
                           placeholder="Minimum 1000" required min="1" 
                           value="<?= e($formData['amount'] ?? '') ?>">
                </div>
                
                <button type="submit" class="btn btn-success btn-block btn-lg">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5z" /></svg>
                    Generate QRIS Code
                </button>
            </form>
        </div>
    </div>
    
    <!-- Result Section -->
    <div>
        <?php if ($result): ?>
            <?php if ($result['success'] && isset($result['data'])): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            QRIS Generated Successfully
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="qris-result">
                            <?php
                            $respData = $result['data']['response_data'] ?? $result['data']['data'] ?? $result['data'];
                            $qrisData = $respData['qris'] ?? [];
                            $qrImage = $qrisData['image'] ?? $respData['qr_image'] ?? '';
                            $qrUrl = $qrisData['url'] ?? $respData['qr_url'] ?? $respData['qris_url'] ?? '';
                            $qrString = $qrisData['content'] ?? $respData['qr_string'] ?? $respData['qris_content'] ?? '';
                            $txnId = $respData['id'] ?? '';
                            $txnStatus = $respData['status'] ?? '';
                            $txnFee = $respData['fee'] ?? 0;
                            $txnTotal = $respData['total_amount'] ?? $formData['amount'];
                            $invoiceUrl = $respData['additional_info']['invoice'] ?? '';
                            $nmid = $respData['additional_info']['nmid'] ?? '';
                            $expiredDate = $respData['expired_date'] ?? '';
                            ?>
                            
                            <?php if ($qrImage): ?>
                                <div class="qris-image-wrapper">
                                    <img src="<?= e($qrImage) ?>" alt="QRIS Code">
                                </div>
                            <?php elseif ($qrUrl): ?>
                                <div class="qris-image-wrapper">
                                    <img src="<?= e($qrUrl) ?>" alt="QRIS Code" onerror="this.style.display='none'">
                                </div>
                            <?php elseif ($qrString): ?>
                                <div class="qris-image-wrapper" style="padding:32px;">
                                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=280x280&data=<?= urlencode($qrString) ?>" alt="QRIS Code">
                                </div>
                            <?php endif; ?>
                            
                            <div class="qris-amount"><?= formatRupiah($formData['amount']) ?></div>
                            <p style="color:var(--gray-600);font-weight:600;margin-bottom:8px;">Vanson Quality Checker</p>
                            <div class="qris-expiry">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <?= $expiredDate ? 'Expires: ' . e(date('d M Y H:i', strtotime($expiredDate))) . ' WIB' : 'Expires in 30 minutes' ?>
                            </div>
                        </div>
                        
                        <?php if ($qrString): ?>
                            <div style="margin-top:16px;padding:16px;background:var(--gray-50);border-radius:var(--radius-sm);border:1px solid var(--gray-200);">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                                    <span style="font-size:12px;font-weight:600;color:var(--gray-500);text-transform:uppercase;">QR String</span>
                                    <button class="copy-btn" data-target="qrString" style="background:var(--primary);color:white;border:none;">Copy</button>
                                </div>
                                <code id="qrString" style="font-size:11px;word-break:break-all;color:var(--gray-700);display:block;"><?= e($qrString) ?></code>
                            </div>
                        <?php endif; ?>
                        
                        <div style="margin-top:20px;padding:16px;background:var(--gray-50);border-radius:var(--radius-sm);border:1px solid var(--gray-200);">
                            <h5 style="font-size:13px;font-weight:700;margin-bottom:12px;color:var(--gray-700);">Transaction Details</h5>
                            <?php if ($txnId): ?>
                            <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--gray-200);">
                                <span style="font-size:12px;color:var(--gray-500);">Transaction ID</span>
                                <span style="font-size:12px;font-weight:600;"><?= e($txnId) ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if ($nmid): ?>
                            <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--gray-200);">
                                <span style="font-size:12px;color:var(--gray-500);">Merchant (NMID)</span>
                                <span style="font-size:12px;font-weight:600;"><?= e($nmid) ?></span>
                            </div>
                            <?php endif; ?>
                            <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--gray-200);">
                                <span style="font-size:12px;color:var(--gray-500);">Amount</span>
                                <span style="font-size:12px;font-weight:600;"><?= formatRupiah($formData['amount']) ?></span>
                            </div>
                            <?php if ($txnFee > 0): ?>
                            <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--gray-200);">
                                <span style="font-size:12px;color:var(--gray-500);">Fee</span>
                                <span style="font-size:12px;font-weight:600;"><?= formatRupiah($txnFee) ?></span>
                            </div>
                            <?php endif; ?>
                            <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--gray-200);">
                                <span style="font-size:12px;color:var(--gray-500);">Status</span>
                                <span style="font-size:12px;font-weight:600;color:var(--success);text-transform:uppercase;"><?= e($txnStatus) ?></span>
                            </div>
                            <?php if ($expiredDate): ?>
                            <div style="display:flex;justify-content:space-between;padding:6px 0;">
                                <span style="font-size:12px;color:var(--gray-500);">Expires</span>
                                <span style="font-size:12px;font-weight:600;color:var(--danger);"><?= e(date('d M Y H:i', strtotime($expiredDate))) ?> WIB</span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($invoiceUrl): ?>
                        <a href="<?= e($invoiceUrl) ?>" target="_blank" class="btn btn-primary btn-block" style="margin-top:12px;text-align:center;text-decoration:none;">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:16px;height:16px;vertical-align:middle;margin-right:4px;"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" /></svg>
                            View Invoice
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="result-card error">
                    <h4>
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:20px;height:20px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
                        QRIS Generation Failed
                    </h4>
                    <div class="result-item">
                        <span class="label">HTTP Code</span>
                        <span class="value"><?= $result['http_code'] ?></span>
                    </div>
                    <?php if (isset($result['data']['response_message'])): ?>
                    <div class="result-item">
                        <span class="label">Message</span>
                        <span class="value" style="color:var(--danger);"><?= e($result['data']['response_message']) ?></span>
                    </div>
                    <?php elseif (isset($result['data']['message'])): ?>
                    <div class="result-item">
                        <span class="label">Message</span>
                        <span class="value" style="color:var(--danger);"><?= e($result['data']['message']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php
            $displayData = $result['data'];
            if ($result['success'] && isset($displayData['response_data']['qris']['image'])) {
                $displayData['response_data']['qris']['image'] = 'data:image/png;base64,[BASE64_TRUNCATED]';
            }
            ?>
            <!-- Raw Response -->
            <div class="response-panel" style="margin-top:16px;">
                <div class="response-header">
                    <h4>API Response</h4>
                    <div style="display:flex;gap:8px;align-items:center;">
                        <span class="status-badge <?= $result['success'] ? 'success' : 'error' ?>">
                            HTTP <?= $result['http_code'] ?>
                        </span>
                        <button class="copy-btn" data-target="responseJsonQris">Copy</button>
                    </div>
                </div>
                <pre id="responseJsonQris"><?= e(json_encode($displayData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body">
                    <div class="empty-state">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" /><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75v-.75zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z" /></svg>
                        <h3>Generate QRIS Code</h3>
                        <p>Fill in the details and generate a QR code for payment</p>
                    </div>
                </div>
            </div>
            
            <!-- Info -->
            <div class="card" style="margin-top:16px;">
                <div class="card-body">
                    <h4 style="font-size:14px;font-weight:700;margin-bottom:12px;color:var(--dark);">How QRIS Works</h4>
                    <ul style="list-style:none;padding:0;">
                        <li style="padding:8px 0;font-size:13px;color:var(--gray-600);display:flex;gap:8px;align-items:flex-start;">
                            <span style="background:var(--primary);color:white;width:20px;height:20px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;flex-shrink:0;">1</span>
                            Enter the payment amount
                        </li>
                        <li style="padding:8px 0;font-size:13px;color:var(--gray-600);display:flex;gap:8px;align-items:flex-start;">
                            <span style="background:var(--primary);color:white;width:20px;height:20px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;flex-shrink:0;">2</span>
                            Reference, merchant name, and expiry are auto-generated
                        </li>
                        <li style="padding:8px 0;font-size:13px;color:var(--gray-600);display:flex;gap:8px;align-items:flex-start;">
                            <span style="background:var(--primary);color:white;width:20px;height:20px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;flex-shrink:0;">3</span>
                            Share the QR code with the payer
                        </li>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>