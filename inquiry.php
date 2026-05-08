<?php
// inquiry.php
require_once 'includes/functions.php';
requireLogin();

define('PAGE_TITLE', 'Account Inquiry');
$banks = getBankList();

include 'includes/header.php';

$result = null;
$error = null;
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        $bankCode = trim($_POST['bank_code'] ?? '');
        $accountNumber = trim($_POST['account_number'] ?? '');
        $reference = 'VQC-' . strtoupper(bin2hex(random_bytes(8)));
        $callback = 'https://webhook.site/' . bin2hex(random_bytes(16));
        
        $formData = $_POST;
        
        if (empty($bankCode) || empty($accountNumber)) {
            $error = 'Bank and Account Number are required';
        } else {
            $apiData = [
                'bank_code' => $bankCode,
                'account_number' => $accountNumber,
                'reference' => $reference,
                'additional_info' => [
                    'callback' => $callback
                ]
            ];
            
            $response = callAPI('/transaction/account-inquiry', $apiData);
            
            // Save transaction
            $db = (new Database())->getConnection();
            $stmt = $db->prepare("INSERT INTO transactions (user_id, type, reference, bank_code, account_number, status, request_data, response_data) VALUES (?, 'inquiry', ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_SESSION['user_id'],
                $reference,
                $bankCode,
                $accountNumber,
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
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" /></svg>
                Account Inquiry Form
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
                    <label for="bank_code">Select Bank</label>
                    <select id="bank_code" name="bank_code" class="form-control" required>
                        <option value="">-- Search or select bank --</option>
                        <?php foreach($banks as $code => $name): ?>
                            <option value="<?= e($code) ?>" data-name="<?= e(strtolower($code . ' ' . $name)) ?>">
                                <?= e($code) ?> - <?= e($name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="account_number">Account Number</label>
                    <input type="text" id="account_number" name="account_number" class="form-control" 
                           placeholder="Enter account number" required 
                           value="<?= e($formData['account_number'] ?? '') ?>"
                           oninput="formatNumber(this)">
                </div>
                
                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                    Check Account
                </button>
            </form>
        </div>
    </div>
    
    <!-- Result Section -->
    <div>
        <?php if ($result): ?>
            <?php if ($result['success'] && isset($result['data']['response_data'])): ?>
                <?php
                $rd = $result['data']['response_data'];
                $accountName = $rd['account_name'] ?? '-';
                $accountNum = $rd['account_number'] ?? '-';
                $respBankCode = $rd['bank_code'] ?? ($formData['bank_code'] ?? '');
                $bankName = $banks[$respBankCode] ?? ($respBankCode . ' (Unknown Bank)');
                ?>
                
                <div class="result-card">
                    <h4>
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:20px;height:20px;"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        Inquiry Result
                    </h4>
                    
                    <div class="result-item">
                        <span class="label">Bank</span>
                        <span class="value"><?= e($bankName) ?></span>
                    </div>
                    <div class="result-item">
                        <span class="label">Account Number</span>
                        <span class="value"><?= e($accountNum) ?></span>
                    </div>
                    <div class="result-item">
                        <span class="label">Account Name</span>
                        <span class="value" style="color:var(--success);font-weight:700;"><?= e($accountName) ?></span>
                    </div>
                    <div class="result-item">
                        <span class="label">Status</span>
                        <span class="value" style="color:var(--success);text-transform:uppercase;"><?= e($rd['status'] ?? 'success') ?></span>
                    </div>
                </div>
            <?php else: ?>
                <div class="result-card error">
                    <h4>
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:20px;height:20px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
                        Request Failed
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
            
            <!-- Raw Response -->
            <div class="response-panel" style="margin-top:16px;">
                <div class="response-header">
                    <h4>API Response</h4>
                    <div style="display:flex;gap:8px;align-items:center;">
                        <span class="status-badge <?= $result['success'] ? 'success' : 'error' ?>">
                            HTTP <?= $result['http_code'] ?>
                        </span>
                        <button class="copy-btn" data-target="responseJson">Copy</button>
                    </div>
                </div>
                <pre id="responseJson"><?= e(json_encode($result['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body">
                    <div class="empty-state">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m5.231 13.481L15 17.25m-4.5-15H5.625c-.621 0-1.125.504-1.125 1.125v16.5c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9zm3.75 11.625a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg>
                        <h3>Ready to Inquiry</h3>
                        <p>Fill the form and submit to check account details</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.bank-search-wrapper {
    position: relative;
}
.bank-search-input {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--gray-300);
    border-radius: var(--radius-sm);
    font-size: 14px;
    outline: none;
}
.bank-search-input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
}
.bank-dropdown {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    max-height: 250px;
    overflow-y: auto;
    background: white;
    border: 1px solid var(--gray-300);
    border-top: none;
    border-radius: 0 0 var(--radius-sm) var(--radius-sm);
    z-index: 100;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.bank-dropdown.active {
    display: block;
}
.bank-option {
    padding: 10px 12px;
    cursor: pointer;
    font-size: 13px;
    border-bottom: 1px solid var(--gray-100);
    transition: background 0.1s;
}
.bank-option:hover,
.bank-option.highlighted {
    background: var(--primary);
    color: white;
}
.bank-option:last-child {
    border-bottom: none;
}
.bank-selected {
    display: none;
    padding: 8px 12px;
    background: var(--gray-50);
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-sm);
    font-size: 13px;
    font-weight: 600;
    margin-top: 8px;
}
.bank-selected.active {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.bank-selected .remove-btn {
    background: none;
    border: none;
    color: var(--danger);
    cursor: pointer;
    font-size: 16px;
    padding: 0 4px;
}
.bank-selected .remove-btn:hover {
    color: #b91c1c;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const bankCodeSelect = document.getElementById('bank_code');
    const bankSearchInput = document.createElement('input');
    bankSearchInput.type = 'text';
    bankSearchInput.className = 'bank-search-input';
    bankSearchInput.placeholder = 'Search bank name or code...';
    bankSearchInput.setAttribute('autocomplete', 'off');
    
    const dropdown = document.createElement('div');
    dropdown.className = 'bank-dropdown';
    
    const wrapper = document.createElement('div');
    wrapper.className = 'bank-search-wrapper';
    wrapper.appendChild(bankSearchInput);
    wrapper.appendChild(dropdown);
    
    const selectedBox = document.createElement('div');
    selectedBox.className = 'bank-selected';
    
    const label = bankCodeSelect.previousElementSibling;
    const formGroup = bankCodeSelect.closest('.form-group');
    
    // Hide original select, show search
    bankCodeSelect.style.display = 'none';
    label.setAttribute('for', 'bankSearch');
    formGroup.insertBefore(wrapper, bankCodeSelect);
    formGroup.appendChild(selectedBox);
    
    let highlightIndex = -1;
    let filteredOptions = [];
    
    function buildOptions(filter = '') {
        dropdown.innerHTML = '';
        highlightIndex = -1;
        filteredOptions = [];
        
        const options = bankCodeSelect.querySelectorAll('option');
        options.forEach(opt => {
            if (!opt.value) return;
            const text = opt.textContent;
            if (!filter || text.toLowerCase().includes(filter.toLowerCase())) {
                const div = document.createElement('div');
                div.className = 'bank-option';
                div.textContent = text;
                div.dataset.value = opt.value;
                div.addEventListener('click', function() {
                    selectBank(this.dataset.value, this.textContent);
                });
                dropdown.appendChild(div);
                filteredOptions.push(div);
            }
        });
        
        if (dropdown.children.length > 0) {
            dropdown.classList.add('active');
        } else {
            dropdown.classList.remove('active');
        }
    }
    
    function selectBank(value, text) {
        bankCodeSelect.value = value;
        bankSearchInput.value = '';
        dropdown.classList.remove('active');
        
        selectedBox.innerHTML = `<span>${text}</span><button type="button" class="remove-btn" title="Remove">&times;</button>`;
        selectedBox.classList.add('active');
        
        selectedBox.querySelector('.remove-btn').addEventListener('click', function() {
            bankCodeSelect.value = '';
            selectedBox.classList.remove('active');
            selectedBox.innerHTML = '';
            bankSearchInput.focus();
        });
    }
    
    bankSearchInput.addEventListener('input', function() {
        buildOptions(this.value);
    });
    
    bankSearchInput.addEventListener('keydown', function(e) {
        if (!dropdown.classList.contains('active')) return;
        
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            highlightIndex = Math.min(highlightIndex + 1, filteredOptions.length - 1);
            updateHighlight();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            highlightIndex = Math.max(highlightIndex - 1, 0);
            updateHighlight();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (highlightIndex >= 0 && filteredOptions[highlightIndex]) {
                const el = filteredOptions[highlightIndex];
                selectBank(el.dataset.value, el.textContent);
            }
        } else if (e.key === 'Escape') {
            dropdown.classList.remove('active');
        }
    });
    
    function updateHighlight() {
        filteredOptions.forEach((opt, i) => {
            opt.classList.toggle('highlighted', i === highlightIndex);
        });
    }
    
    document.addEventListener('click', function(e) {
        if (!wrapper.contains(e.target)) {
            dropdown.classList.remove('active');
        }
    });
    
    bankSearchInput.addEventListener('click', function() {
        if (bankCodeSelect.value && !selectedBox.classList.contains('active')) {
            bankCodeSelect.value = '';
        }
        buildOptions(this.value);
    });
    
    // Initialize
    buildOptions();
});
</script>

<?php include 'includes/footer.php'; ?>
