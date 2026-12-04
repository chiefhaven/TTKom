<?php
/** Offline integration regression: run with php -n tests/paychangu-selection.php CASE. */
if (PHP_SAPI !== 'cli' || extension_loaded('curl')) {
    exit("Run this offline fixture using CLI PHP with -n (no cURL extension).\n");
}

$case = $argv[1] ?? 'airtel';
$modal = ($argv[2] ?? '') === 'modal';
$root = dirname(__DIR__);
$PAYMENTGATEWAY_PATH = $root . '/system/paymentgateway';
define('U', '/index.php?_route=');
$config = [
    'payment_gateway' => 'payChangu', 'enable_balance' => 'no',
    'paychangu_secret_key' => 'offline-test-only',
    'paychangu_airtel_id' => 'test-airtel-ref', 'paychangu_mpamba_id' => 'test-mpamba-ref',
];
$routes = ['order', 'buy', '1', '7'];
$id_customer = 1;
$_SESSION = [];
$_POST = [
    'gateway' => $case === 'mpamba' ? 'payChangu_mpamba' : 'payChangu_airtel',
    'paychangu_phone' => $case === 'mpamba' ? '0888123456' : '0999123456',
    // A forged reference must not override the selected operator.
    'paychangu_operator' => 'forged-reference', 'discount' => '50',
];
if ($case === 'custom') {
    $_POST['custom'] = '1';
    $_POST['amount'] = '2500';
} elseif ($case === 'invalid-phone') {
    $_POST['paychangu_phone'] = '2651';
} elseif ($case === 'disabled') {
    $config['payment_gateway'] = 'none';
} elseif ($case === 'missing-ref') {
    $config['paychangu_airtel_id'] = '';
} elseif ($case === 'path') {
    $_POST['gateway'] = '../config';
} elseif ($case === 'resume') {
    $_POST = ['paychangu_phone' => '0888123456'];
    $_SESSION['gateway'] = 'payChangu';
}
if ($modal) {
    $_POST['payment_modal'] = '1';
    $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
}

class Lang { public static function T($text) { return $text; } }
class User {
    public static function _info() { return ['id' => 1, 'username' => 'fixture', 'fullname' => 'Test Customer', 'email' => 'test@example.invalid', 'status' => 'Active']; }
    public static function getBills($id) { return [[], 0]; }
    public static function getAttribute($name, $id) { return null; }
}
class ORM implements ArrayAccess {
    public static $saved = [];
    public static $pending;
    private $data;
    private $table;
    public function __construct($data = [], $table = '') { $this->data = $data; $this->table = $table; }
    public static function for_table($table) { return new self([], $table); }
    public function where($key, $value) { return $this; }
    public function find_one($id = null) {
        if ($this->table === 'tbl_plans') {
            return new self(['id' => 7, 'name_plan' => 'Test Plan', 'price' => 1000, 'is_radius' => 1, 'validity_unit' => 'Days']);
        }
        return self::$pending ?: false;
    }
    public function create() { return new self(['id' => 21]); }
    public function save() { self::$saved[] = $this->data; }
    public function id() { return $this->data['id']; }
    public function __get($key) { return $this->data[$key] ?? null; }
    public function __set($key, $value) { $this->data[$key] = $value; }
    public function offsetExists($key): bool { return isset($this->data[$key]); }
    public function offsetGet($key): mixed { return $this->data[$key] ?? null; }
    public function offsetSet($key, $value): void { $this->data[$key] = $value; }
    public function offsetUnset($key): void { unset($this->data[$key]); }
}
if ($case === 'resume') {
    ORM::$pending = new ORM([
        'id' => 20, 'gateway' => 'payChangu', 'pg_url_payment' => '',
        'payment_channel' => 'TNM Mpamba', 'status' => 1,
    ]);
} elseif ($case === 'pending') {
    ORM::$pending = new ORM([
        'id' => 20, 'gateway' => 'payChangu', 'pg_url_payment' => 'PayChangu',
        'gateway_trx_id' => 'existing-ref', 'payment_channel' => 'Airtel Money', 'status' => 1,
    ]);
}
$ui = new class { public function assign($key, $value) {} };
function _auth() {}
function _post($key) { return $_POST[$key] ?? ''; }
function run_hook($name) {}
function getUrl($route) { return U . $route; }
function r2($url, $level = '', $message = '') { throw new RuntimeException($message); }

// cURL stubs: no network calls and no application database/bootstrap.
foreach (['CURLOPT_RETURNTRANSFER', 'CURLOPT_CUSTOMREQUEST', 'CURLOPT_TIMEOUT', 'CURLOPT_CONNECTTIMEOUT', 'CURLOPT_HTTPHEADER', 'CURLOPT_POSTFIELDS', 'CURLINFO_HTTP_CODE'] as $i => $name) {
    define($name, $i + 1);
}
$request = [];
if (!function_exists('curl_init')) {
    function curl_init($url) { $GLOBALS['request']['url'] = $url; return true; }
    function curl_setopt($handle, $option, $value) { $GLOBALS['request'][$option] = $value; return true; }
    function curl_exec($handle) {
        return $GLOBALS['case'] === 'initialize-failed'
            ? '{"status":"failed","message":"Offline rejected"}'
            : '{"status":"success","message":"Offline initialized"}';
    }
    function curl_error($handle) { return ''; }
    function curl_getinfo($handle, $option) { return 200; }
    function curl_close($handle) {}
}

$rejected = false;
ob_start();
register_shutdown_function(function () use ($case, $modal, &$rejected, &$request) {
    $output = ob_get_clean();
    $failure = error_get_last();
    $expectRejection = in_array($case, ['invalid-phone', 'disabled', 'missing-ref', 'path'], true);
    if ($failure && in_array($failure['type'], [E_ERROR, E_PARSE, E_COMPILE_ERROR], true)) {
        fwrite(STDERR, "FAIL $case: {$failure['message']}\n");
        exit(1);
    }
    if ($expectRejection) {
        $valid = $rejected && empty($request) && empty(ORM::$saved);
    } elseif ($case === 'pending' && $modal) {
        $json = json_decode($output, true);
        $valid = !$rejected && empty($request) && empty(ORM::$saved)
            && ($json['status'] ?? '') === 'pending'
            && ($json['reference'] ?? '') === 'existing-ref'
            && ($json['poll_url'] ?? '') === U . 'order/view/20/poll';
    } elseif ($case === 'initialize-failed' && $modal) {
        $json = json_decode($output, true);
        $last = end(ORM::$saved);
        $valid = !$rejected && !empty($request)
            && ($json['status'] ?? '') === 'failed'
            && strpos($json['message'] ?? '', 'Offline rejected') !== false
            && $last['status'] === 4;
    } else {
        $payload = json_decode($request[CURLOPT_POSTFIELDS] ?? '', true);
        $last = end(ORM::$saved);
        $mpamba = in_array($case, ['mpamba', 'resume'], true);
        $json = json_decode($output, true);
        $validOutput = $modal
            ? (($json['status'] ?? '') === 'pending'
                && ($json['poll_url'] ?? '') === U . 'order/view/' . $last['id'] . '/poll'
                && ($json['order_url'] ?? '') === U . 'order/view/' . $last['id']
                && ($json['reference'] ?? '') === $last['gateway_trx_id'])
            : (strpos($output, 'Payment Request Sent') !== false
                && strpos($output, 'data-poll-url="' . U . 'order/view/' . $last['id'] . '/poll"') !== false
                && strpos($output, 'PayChanguPoll') !== false);
        $valid = !$rejected && $validOutput
            && ($payload['mobile_money_operator_ref_id'] ?? '') === ($mpamba ? 'test-mpamba-ref' : 'test-airtel-ref')
            && ($payload['mobile'] ?? '') === ($mpamba ? '0888123456' : '0999123456')
            && ($payload['amount'] ?? 0) == ($case === 'custom' ? 2500 : ($case === 'resume' ? 1000 : 950))
            && $last['gateway'] === 'payChangu'
            && $last['payment_channel'] === ($mpamba ? 'TNM Mpamba' : 'Airtel Money')
            && $request['url'] === 'https://api.paychangu.com/mobile-money/payments/initialize';
    }
    echo ($valid ? 'PASS ' : 'FAIL ') . $case . ($modal ? ' modal' : '') . "\n";
    if (!$valid) { exit(1); }
});
try {
    require $root . '/system/controllers/order.php';
} catch (RuntimeException $e) {
    $rejected = true;
}