    <?php
    // includes/functions.php
    session_start();

    require_once __DIR__ . '/../config/database.php';

    // API Configuration
    define('API_BASE_URL', 'https://api.vansoncash.com/api');
    define('API_KEY', 'V-Q1LLH3TVPRUWX1EP');
    define('API_TOKEN', 'ljh7yJ1P29jDvuzmwpaEd8ZQrxaYVk4m');

    function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    function requireLogin() {
        if (!isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
    }

    function getUser() {
        if (!isLoggedIn()) return null;
        $db = (new Database())->getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }

    function callAPI($endpoint, $data) {
        $url = API_BASE_URL . $endpoint;
        
        $body = json_encode($data, JSON_UNESCAPED_SLASHES);
        
        $bodyForSign = str_replace('/', '\\/', $body);
        $message = API_KEY . $bodyForSign;
        $signature = hash_hmac('sha512', $message, API_TOKEN);
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json',
                'X-Key: ' . API_KEY,
                'X-Token: ' . API_TOKEN,
                'X-Signature: ' . $signature
            ],
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // Log API call
        if (isLoggedIn()) {
            $db = (new Database())->getConnection();
            $stmt = $db->prepare("INSERT INTO api_logs (user_id, endpoint, method, request_body, response_body, http_code) VALUES (?, ?, 'POST', ?, ?, ?)");
            $stmt->execute([
                $_SESSION['user_id'],
                $endpoint,
                json_encode($data),
                $response,
                $httpCode
            ]);
        }
        
        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'http_code' => $httpCode,
            'data' => json_decode($response, true),
            'raw' => $response,
            'error' => $error
        ];
    }

    function flash($key, $message = null, $type = 'success') {
        if ($message) {
            $_SESSION['flash'][$key] = ['message' => $message, 'type' => $type];
        } else {
            if (isset($_SESSION['flash'][$key])) {
                $flash = $_SESSION['flash'][$key];
                unset($_SESSION['flash'][$key]);
                return $flash;
            }
            return null;
        }
    }

    function csrf_token() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    function verify_csrf($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    function e($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }

    function formatRupiah($number) {
        return 'Rp ' . number_format($number, 0, ',', '.');
    }

    function getInitials($name) {
        $words = explode(' ', $name);
        $initials = '';
        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= strtoupper(substr($word, 0, 1));
        }
        return $initials;
    }

    function getBankList() {
        return [
            '002' => 'Bank Rakyat Indonesia (BRI)',
            '008' => 'Bank Mandiri',
            '009' => 'Bank Negara Indonesia (BNI)',
            '011' => 'Bank Danamon',
            '013' => 'Bank Permata',
            '014' => 'Bank Central Asia (BCA)',
            '016' => 'Bank Maybank Indonesia',
            '019' => 'Bank Panin',
            '020' => 'Bank CIMB Niaga',
            '022' => 'Bank CIMB Niaga Syariah',
            '023' => 'Bank UOB Indonesia',
            '026' => 'Bank Mega',
            '028' => 'Bank OCBC NISP',
            '030' => 'Bank Citibank',
            '031' => 'Standard Chartered Bank',
            '032' => 'Bank Capital Indonesia',
            '033' => 'Bank Sinarmas',
            '034' => 'Bank Bukopin',
            '036' => 'Bank Woori Saudara',
            '037' => 'Bank Artha Graha',
            '040' => 'Bank Bangkok',
            '041' => 'Bank HSBC Indonesia',
            '042' => 'Bank JTRUST Indonesia',
            '045' => 'Bank Sumitomo Mitsui',
            '046' => 'Bank DBS Indonesia',
            '047' => 'Bank Resona Perdania',
            '048' => 'Bank Mizuho Indonesia',
            '050' => 'Bank IBK Indonesia',
            '052' => 'Bank ABN AMRO',
            '054' => 'Bank Capital Indonesia',
            '057' => 'Bank BNP Paribas',
            '059' => 'Bank ANZ Indonesia',
            '060' => 'Bank Bumi Arta',
            '061' => 'Bank Amar Indonesia',
            '067' => 'Bank Muamalat Indonesia',
            '068' => 'Bank National Nobu',
            '069' => 'Bank BNI Syariah',
            '076' => 'Bank Buana Indonesia',
            '087' => 'Bank HSBC Syariah',
            '088' => 'Bank Mayapada',
            '089' => 'Bank Rabobank International',
            '095' => 'Bank J Trust Indonesia',
            '097' => 'Bank Mayora',
            '110' => 'Bank Jabar Banten (BJB)',
            '111' => 'Bank DKI',
            '112' => 'Bank BPD DIY',
            '113' => 'Bank Jateng',
            '114' => 'Bank Jatim',
            '115' => 'Bank Jambi',
            '116' => 'Bank Aceh',
            '117' => 'Bank Sumut',
            '118' => 'Bank Nagari (Sumbar)',
            '119' => 'Bank Riau Kepri',
            '120' => 'Bank Sumsel Babel',
            '121' => 'Bank Lampung',
            '122' => 'Bank Kalsel',
            '123' => 'Bank Kalbar',
            '124' => 'Bank Kaltimtara',
            '125' => 'Bank Kalteng',
            '126' => 'Bank Sulselbar',
            '127' => 'Bank Sulutgo',
            '128' => 'Bank NTB Syariah',
            '129' => 'Bank BPD Bali',
            '130' => 'Bank NTT',
            '131' => 'Bank Maluku Malut',
            '132' => 'Bank Papua',
            '133' => 'Bank Bengkulu',
            '134' => 'Bank Sulteng',
            '135' => 'Bank Sultra',
            '137' => 'Bank BPD Banten',
            '146' => 'Bank Mutiara',
            '147' => 'Bank Panin Syariah',
            '151' => 'Bank Mestika',
            '152' => 'Bank Shinhan Indonesia',
            '153' => 'Bank Maspion',
            '157' => 'Bank Ganesha',
            '159' => 'Bank Tabungan Negara (BTN)',
            '161' => 'Bank BTPN',
            '167' => 'Bank QNB Indonesia',
            '200' => 'Bank Tabungan Negara Syariah',
            '212' => 'Bank Woori Saudara',
            '213' => 'Bank BTPN Syariah (Jenius)',
            '405' => 'Bank Victoria Syariah',
            '422' => 'Bank BRI Syariah',
            '425' => 'Bank BJB Syariah',
            '426' => 'Bank Mega Syariah',
            '427' => 'Bank BNI Syariah',
            '451' => 'Bank Syariah Indonesia (BSI)',
            '484' => 'Bank Hana',
            '490' => 'Bank Neo Commerce',
            '494' => 'Bank Raya',
            '501' => 'Bank Digital BCA (Blu)',
            '503' => 'Bank National Nobu',
            '506' => 'Bank Mega Syariah',
            '513' => 'Bank Ina Perdana',
            '517' => 'Bank Panin Syariah',
            '521' => 'Bank Bukopin Syariah',
            '523' => 'Bank Sahabat Sampoerna',
            '526' => 'Bank Oke Indonesia',
            '531' => 'Bank Amar',
            '535' => 'Bank Seabank',
            '536' => 'Bank BCA Syariah',
            '542' => 'Bank Jago',
            '547' => 'Bank BTPN Syariah',
            '553' => 'Bank Allo Bank',
            '555' => 'Bank Index',
            '559' => 'Bank Superbank',
            '567' => 'Bank Hibank',
            '572' => 'Bank Motion',
            '579' => 'Bank Aladin',
            '600' => 'DANA',
            '601' => 'OVO',
            '602' => 'ShopeePay',
            '603' => 'LinkAja',
            '700' => 'GoPay',
            '789' => 'Sakuku',
            '800' => 'DOKU',
            '820' => 'Bank BRI Agroniaga',
            '911' => 'LinkAja Syariah',
            '945' => 'Bank Agris',
            '947' => 'Bank Multiarta Sentosa',
            '948' => 'Bank Mantap',
            '949' => 'Bank CTBC Indonesia',
            '950' => 'Bank Commonwealth',
        ];
    }

    function getTransactionStats($userId) {
        $db = (new Database())->getConnection();
        
        $stats = [];
        
        // Total transactions
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM transactions WHERE user_id = ?");
        $stmt->execute([$userId]);
        $stats['total'] = $stmt->fetch()['total'];
        
        // Today transactions
        $stmt = $db->prepare("SELECT COUNT(*) as today FROM transactions WHERE user_id = ? AND DATE(created_at) = CURDATE()");
        $stmt->execute([$userId]);
        $stats['today'] = $stmt->fetch()['today'];
        
        // Inquiry count
        $stmt = $db->prepare("SELECT COUNT(*) as inquiry FROM transactions WHERE user_id = ? AND type = 'inquiry'");
        $stmt->execute([$userId]);
        $stats['inquiry'] = $stmt->fetch()['inquiry'];
        
        // QRIS count
        $stmt = $db->prepare("SELECT COUNT(*) as qris FROM transactions WHERE user_id = ? AND type = 'qris'");
        $stmt->execute([$userId]);
        $stats['qris'] = $stmt->fetch()['qris'];
        
        return $stats;
    }
    ?>