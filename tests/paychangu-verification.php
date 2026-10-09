<?php
/** Run offline with php -n tests/paychangu-verification.php. No DB or live API. */
if (PHP_SAPI !== 'cli' || extension_loaded('curl')) {
    exit("Run using CLI PHP with -n (no cURL extension).\n");
}
$config = ['paychangu_secret_key' => 'offline-only'];
foreach (['CURLOPT_RETURNTRANSFER', 'CURLOPT_CUSTOMREQUEST', 'CURLOPT_TIMEOUT', 'CURLOPT_CONNECTTIMEOUT', 'CURLOPT_HTTPHEADER', 'CURLOPT_POSTFIELDS', 'CURLINFO_HTTP_CODE'] as $i => $name) {
    define($name, $i + 1);
}
$response = [];
$httpCode = 200;
$curlError = '';
$requests = [];
function curl_init($url) { $GLOBALS['requests'][] = ['url' => $url]; return true; }
function curl_setopt($ch, $key, $value) { $GLOBALS['requests'][count($GLOBALS['requests']) - 1][$key] = $value; }
function curl_exec($ch) { return is_array($GLOBALS['response']) ? json_encode($GLOBALS['response']) : $GLOBALS['response']; }
function curl_error($ch) { return $GLOBALS['curlError']; }
function curl_getinfo($ch, $key) { return $GLOBALS['httpCode']; }
function curl_close($ch) {}
class Statement {
    private $sql;
    public function __construct($sql) { $this->sql = $sql; }
    public function execute($values) { ORM::$locks[] = [$this->sql, $values]; }
    public function fetchColumn() { return ORM::$lockAvailable ? 1 : 0; }
}
class ORM implements ArrayAccess {
    public static $current;
    public static $locks = [];
    public static $filters = [];
    public static $lockAvailable = true;
    private $data;
    private $table;
    public function __construct($data = [], $table = '') { $this->data = $data; $this->table = $table; }
    public static function get_db() { return new class { public function prepare($sql) { return new Statement($sql); } }; }
    public static function for_table($table) { return new self([], $table); }
    public function where($key, $value) { self::$filters[$key] = $value; return $this; }
    public function find_one($id) { return $this->table === 'tbl_transactions' ? new self(['invoice' => 'INV-BALANCE']) : self::$current; }
    public function save() {}
    public function __set($key, $value) { $this->data[$key] = $value; }
    public function offsetExists($key): bool { return isset($this->data[$key]); }
    public function offsetGet($key): mixed { return $this->data[$key] ?? null; }
    public function offsetSet($key, $value): void { $this->data[$key] = $value; }
    public function offsetUnset($key): void { unset($this->data[$key]); }
}
class Package {
    public static $calls = [];
    public static $fail = false;
    public static $invoice = 'INV-OFFLINE';
    public static function rechargeUser(...$args) {
        if ((int)$GLOBALS['trx']['status'] === 2) throw new RuntimeException('Marked paid too early');
        self::$calls[] = $args;
        return self::$fail ? false : self::$invoice;
    }
}
require dirname(__DIR__) . '/system/paymentgateway/payChangu.php';
function check($value, $message) {
    if (!$value) { fwrite(STDERR, "FAIL $message\n"); exit(1); }
}
function transaction() {
    ORM::$locks = [];
    ORM::$lockAvailable = true;
    Package::$calls = [];
    Package::$fail = false;
    Package::$invoice = 'INV-OFFLINE';
    return ORM::$current = new ORM([
        'id' => 21, 'status' => 1, 'gateway_trx_id' => 'PNB/test 21', 'price' => 1000,
        'user_id' => 1, 'routers' => 'radius', 'plan_id' => 7,
        'gateway' => 'payChangu', 'payment_channel' => 'Airtel Money',
    ]);
}
foreach (['pending', 'processing', '', 'unknown'] as $status) {
    $trx = transaction();
    $response = ['status' => 'success', 'data' => ['status' => $status]];
    $result = paychangu_verify_payment($trx);
    check($result['status'] === 'pending' && $trx['status'] === 1 && !Package::$calls, "pending $status");
    check(end($requests)['url'] === 'https://api.paychangu.com/mobile-money/payments/PNB%2Ftest%2021/verify', 'stored charge verification URL');
    check(end($requests)[CURLOPT_CUSTOMREQUEST] === 'GET', 'verify uses GET');
}
foreach (['success', 'successful', 'completed'] as $status) {
    $trx = transaction();
    $response = ['status' => 'success', 'data' => ['status' => $status, 'charge_id' => 'PNB/test 21', 'amount' => 1000, 'currency' => 'MWK']];
    $result = paychangu_verify_payment($trx);
    check($result['status'] === 'paid' && $trx['status'] === 2 && $trx['trx_invoice'] === 'INV-OFFLINE', "paid $status");
    check(Package::$calls === [[1, 'radius', 7, 'payChangu', 'Airtel Money']], 'correct package activation');
    $count = count($requests);
    paychangu_verify_payment($trx);
    check(count(Package::$calls) === 1 && count($requests) === $count, 'already paid is idempotent');
    check(strpos(end(ORM::$locks)[0], 'RELEASE_LOCK') !== false, 'lock released');
}
foreach (['failed' => 3, 'declined' => 3, 'cancelled' => 4, 'expired' => 4] as $status => $expected) {
    $trx = transaction();
    $response = ['data' => ['status' => $status]];
    check(paychangu_verify_payment($trx)['status'] === 'failed' && $trx['status'] === $expected && !Package::$calls, "terminal $status");
}
foreach (['http', 'curl', 'invalid-json'] as $error) {
    $trx = transaction();
    $response = $error === 'invalid-json' ? 'not-json' : ['data' => ['status' => 'success']];
    $httpCode = $error === 'http' ? 500 : 200;
    $curlError = $error === 'curl' ? 'offline timeout' : '';
    check(paychangu_verify_payment($trx)['status'] === 'pending' && !Package::$calls && $trx['status'] === 1, "retry $error");
}
$httpCode = 200;
$curlError = '';
foreach (['charge_id' => 'another-charge', 'amount' => 999, 'currency' => 'USD'] as $field => $value) {
    $trx = transaction();
    $response = ['data' => ['status' => 'success', $field => $value]];
    check(paychangu_verify_payment($trx)['status'] === 'error' && !Package::$calls && $trx['status'] === 1, "mismatch $field");
}
$trx = transaction();
$response = ['data' => ['status' => 'success']];
Package::$invoice = 42;
check(paychangu_verify_payment($trx)['status'] === 'paid' && $trx['trx_invoice'] === 'INV-BALANCE', 'balance ID resolves to invoice');
$trx = transaction();
ORM::$lockAvailable = false;
check(paychangu_verify_payment($trx)['status'] === 'pending' && !Package::$calls, 'concurrent fulfillment is skipped');
$trx = transaction();
Package::$fail = true;
check(paychangu_verify_payment($trx)['status'] === 'error' && $trx['status'] === 1, 'activation failure is not marked paid');
check(strpos(end(ORM::$locks)[0], 'RELEASE_LOCK') !== false, 'lock released after failure');

// Exercise the actual controller poll route and ownership-scoped transaction lookup.
class User { public static function _info() { return ['id' => 1, 'username' => 'fixture']; } }
function _auth() {}
function run_hook($name) {}
$ui = new class { public function assign($key, $value) {} };
$routes = ['order', 'view', '21', 'poll'];
$PAYMENTGATEWAY_PATH = dirname(__DIR__) . '/system/paymentgateway';
function getUrl($route) { return '/index.php?_route=' . $route; }
$trx = transaction();
$response = ['status' => 'success', 'data' => ['status' => 'pending']];
ob_start();
register_shutdown_function(function () {
    $output = ob_get_clean();
    $json = json_decode($output, true);
    check(($json['status'] ?? '') === 'pending', 'controller returns polling JSON');
    check((ORM::$filters['username'] ?? '') === 'fixture', 'poll is scoped to authenticated owner');
    check(!Package::$calls, 'pending polling never fulfills');
    echo "PASS verify endpoint, pending states, fulfillment, idempotency, failures, retries, validation, and locking\n";
    echo "PASS authenticated controller polling route\n";
});
require dirname(__DIR__) . '/system/controllers/order.php';