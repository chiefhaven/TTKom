<?php

/**
 * PHPNuxBill - PayChangu Direct Mobile Money Gateway
 *
 * Direct Airtel Money / TNM Mpamba integration.
 *
 * File:
 * system/paymentgateway/payChangu.php
 */


/*
|--------------------------------------------------------------------------
| CONFIGURATION
|--------------------------------------------------------------------------
*/

function paychangu_validate_config()
{
    global $config;

    if (empty($config['paychangu_secret_key'])) {
        r2(
            U . 'settings/payment-gateways',
            'w',
            Lang::T('PayChangu Secret Key has not been configured.')
        );
        exit;
    }
}


/**
 * Show configuration.
 */
function paychangu_show_config()
{
    global $ui, $config;

    $ui->assign(
        '_title',
        'PayChangu - Direct Mobile Money'
    );

    $ui->assign(
        'paychangu_secret_key',
        $config['paychangu_secret_key'] ?? ''
    );

    $ui->assign(
        'paychangu_base_url',
        $config['paychangu_base_url'] ?? 'https://api.paychangu.com'
    );

    $ui->assign(
        'paychangu_airtel_id',
        $config['paychangu_airtel_id'] ?? ''
    );

    $ui->assign(
        'paychangu_mpamba_id',
        $config['paychangu_mpamba_id'] ?? ''
    );

    $ui->display('payChangu.tpl');
}


/**
 * Save configuration.
 */
function paychangu_save_config()
{
    $secret_key = trim(
        _post('paychangu_secret_key')
    );

    $base_url = trim(
        _post('paychangu_base_url')
    );

    $airtel_id = trim(
        _post('paychangu_airtel_id')
    );

    $mpamba_id = trim(
        _post('paychangu_mpamba_id')
    );

    if ($base_url === '') {
        $base_url = 'https://api.paychangu.com';
    }


    if (empty($secret_key)) {
        r2(
            U . 'settings/payment-gateways',
            'w',
            Lang::T('PayChangu Secret Key is required.')
        );
        exit;
    }


    if (empty($airtel_id)) {
        r2(
            U . 'settings/payment-gateways',
            'w',
            Lang::T('Airtel Money Operator Ref ID is required.')
        );
        exit;
    }


    if (empty($mpamba_id)) {
        r2(
            U . 'settings/payment-gateways',
            'w',
            Lang::T('TNM Mpamba Operator Ref ID is required.')
        );
        exit;
    }


    $settings = [
        'paychangu_secret_key' => $secret_key,
        'paychangu_base_url'   => rtrim($base_url, '/'),
        'paychangu_airtel_id'  => $airtel_id,
        'paychangu_mpamba_id'  => $mpamba_id,
    ];


    foreach ($settings as $key => $value) {

        $setting = ORM::for_table('tbl_appconfig')
            ->where('setting', $key)
            ->find_one();


        if (!$setting) {

            $setting = ORM::for_table(
                'tbl_appconfig'
            )->create();

            $setting->setting = $key;
        }


        $setting->value = $value;

        $setting->save();
    }


    r2(
        U . 'settings/payment-gateways',
        's',
        Lang::T('PayChangu settings saved successfully.')
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| API HELPERS
|--------------------------------------------------------------------------
*/

function paychangu_api_url($path = '')
{
    global $config;

    $base_url = trim((string)($config['paychangu_base_url'] ?? 'https://api.paychangu.com'));
    $base_url = rtrim($base_url, '/');

    if ($base_url === '') {
        $base_url = 'https://api.paychangu.com';
    }

    if ($path === '') {
        return $base_url;
    }

    return $base_url . '/' . ltrim($path, '/');
}


/**
 * Normalize Malawi phone number.
 *
 * 0999123456    -> 0999123456
 * 0888123456    -> 0888123456
 * +265999123456 -> 0999123456
 * 265999123456  -> 0999123456
 */
function paychangu_normalize_phone($phone)
{
    if (!is_string($phone)) {
        return false;
    }
    $phone = trim($phone);

    $phone = preg_replace(
        '/[^0-9]/',
        '',
        $phone
    );

    if (empty($phone)) {
        return false;
    }

    if (preg_match('/^265[89][0-9]{8}$/D', $phone)) {
        return '0' . substr($phone, 3);
    }

    if (preg_match('/^0[89][0-9]{8}$/D', $phone)) {
        return $phone;
    }

    return false;
}

/** Resolve public operator choices to server-side PayChangu configuration. */
function paychangu_payment_operator($method)
{
    global $config;
    switch ($method) {
        case 'airtel':
        case 'Airtel Money':
            return ['label' => 'Airtel Money', 'ref_id' => $config['paychangu_airtel_id'] ?? ''];
        case 'mpamba':
        case 'TNM Mpamba':
            return ['label' => 'TNM Mpamba', 'ref_id' => $config['paychangu_mpamba_id'] ?? ''];
        default:
            return false;
    }
}

function paychangu_message_to_string($message, $fallback = 'Unable to complete the payment request.')
{
    if ($message === null) {
        return $fallback;
    }

    if (is_string($message)) {
        $message = trim($message);
        return $message !== '' ? $message : $fallback;
    }

    if (is_scalar($message)) {
        $value = trim((string)$message);
        return $value !== '' ? $value : $fallback;
    }

    if (is_array($message)) {
        $parts = [];
        array_walk_recursive($message, function ($value) use (&$parts) {
            if ($value === null) {
                return;
            }
            if (is_scalar($value)) {
                $parts[] = trim((string)$value);
                return;
            }
            $parts[] = trim((string)json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        });

        $value = trim(implode(' ', array_filter($parts, function ($part) {
            return $part !== '';
        })));

        return $value !== '' ? $value : $fallback;
    }

    return $fallback;
}

function paychangu_sanitize_debug_payload($value)
{
    if (!is_array($value)) {
        return $value;
    }

    foreach ($value as $key => $item) {
        if (is_array($item)) {
            $value[$key] = paychangu_sanitize_debug_payload($item);
            continue;
        }

        if (is_string($key) && preg_match('/(secret|authorization|token|api[_-]?key)/i', $key)) {
            $value[$key] = '[REDACTED]';
        }
    }

    return $value;
}

function paychangu_debug_log($message, $context = [])
{
    $safe_context = is_array($context) ? paychangu_sanitize_debug_payload($context) : $context;

    if (is_array($safe_context)) {
        $payload = json_encode(
            $safe_context,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        $payload = $payload === false ? print_r($safe_context, true) : $payload;
    } else {
        $payload = (string)$safe_context;
    }

    if ($payload === '') {
        error_log('[PayChangu] ' . $message);
        return;
    }

    error_log('[PayChangu] ' . $message . ' ' . $payload);
}

/**
 * Make PayChangu API request.
 */
function paychangu_api_request(
    $method,
    $endpoint,
    $payload = null
) {

    global $config;


    if (empty($config['paychangu_secret_key'])) {
        paychangu_debug_log('PayChangu request skipped: secret key is missing.', [
            'method' => $method,
            'endpoint' => $endpoint,
        ]);

        return [
            'success' => false,
            'message' => 'PayChangu secret key is not configured.',
            'data' => null,
        ];
    }


    $url = paychangu_api_url($endpoint);

    paychangu_debug_log('Sending PayChangu API request.', [
        'method' => $method,
        'endpoint' => $endpoint,
        'url' => $url,
        'payload' => $payload,
    ]);

    $ch = curl_init($url);


    curl_setopt(
        $ch,
        CURLOPT_RETURNTRANSFER,
        true
    );


    curl_setopt(
        $ch,
        CURLOPT_CUSTOMREQUEST,
        strtoupper($method)
    );


    curl_setopt(
        $ch,
        CURLOPT_TIMEOUT,
        60
    );


    curl_setopt(
        $ch,
        CURLOPT_CONNECTTIMEOUT,
        15
    );


    curl_setopt(
        $ch,
        CURLOPT_HTTPHEADER,
        [
            'Authorization: Bearer ' .
                $config['paychangu_secret_key'],

            'Accept: application/json',

            'Content-Type: application/json',
        ]
    );


    if ($payload !== null) {

        curl_setopt(
            $ch,
            CURLOPT_POSTFIELDS,
            json_encode($payload)
        );
    }


    $response = curl_exec($ch);

    $curl_error = curl_error($ch);

    $http_code = curl_getinfo(
        $ch,
        CURLINFO_HTTP_CODE
    );


    curl_close($ch);

    paychangu_debug_log('Received PayChangu API response.', [
        'method' => $method,
        'endpoint' => $endpoint,
        'http_code' => $http_code,
        'curl_error' => $curl_error,
        'response' => $response,
    ]);

    if ($curl_error) {
        paychangu_debug_log('PayChangu connection error.', [
            'method' => $method,
            'endpoint' => $endpoint,
            'http_code' => $http_code,
            'curl_error' => $curl_error,
            'response' => $response,
        ]);

        return [
            'success' => false,
            'message' =>
                'PayChangu connection failed: ' .
                $curl_error,
            'data' => null,
            'http_code' => $http_code,
        ];
    }


    $data = json_decode(
        $response,
        true
    );


    if (!is_array($data)) {
        paychangu_debug_log('PayChangu returned an invalid response body.', [
            'method' => $method,
            'endpoint' => $endpoint,
            'http_code' => $http_code,
            'response' => $response,
        ]);

        return [
            'success' => false,
            'message' =>
                'Invalid response received from PayChangu.',
            'data' => null,
            'http_code' => $http_code,
        ];
    }


    return [
        'success' => $http_code >= 200 && $http_code < 300,
        'message' => paychangu_message_to_string(
            $data['message'] ?? '',
            'PayChangu request failed.'
        ),
        'data' => $data,
        'http_code' => $http_code,
    ];
}


/**
 * Generate unique PayChangu charge ID.
 */
function paychangu_generate_charge_id($trx)
{
    return 'PNB-' .
        preg_replace(
            '/[^A-Za-z0-9]/',
            '',
            $trx['id']
        ) .
        '-' .
        time() .
        '-' .
        mt_rand(1000, 9999);
}

/** Serialize polling and webhook fulfillment for this order using a MySQL advisory lock. */
function paychangu_complete_payment($trx, $response)
{
    $db = ORM::get_db();
    $lock = 'PayChangu:' . substr(hash('sha256', (string)$trx['id']), 0, 50);
    $statement = $db->prepare('SELECT GET_LOCK(?, 0)');
    $statement->execute([$lock]);
    if ((int)$statement->fetchColumn() !== 1) {
        return ['status' => 'pending', 'message' => 'Payment confirmation is already being processed.'];
    }
    try {
        $trx = ORM::for_table('tbl_payment_gateway')->find_one($trx['id']);
        if (!$trx) {
            return ['status' => 'error', 'message' => 'Payment not found.'];
        }
        if ((int)$trx['status'] === 2) {
            return ['status' => 'paid', 'message' => 'Payment successful.'];
        }
        $charge = $response['data'];
        if (isset($charge['charge_id']) && (string)$charge['charge_id'] !== (string)$trx['gateway_trx_id']) {
            return ['status' => 'error', 'message' => 'Payment reference does not match this order.'];
        }
        if (isset($charge['amount']) && (!is_numeric($charge['amount']) || round((float)$charge['amount'], 2) !== round((float)$trx['price'], 2))) {
            return ['status' => 'error', 'message' => 'Payment amount does not match this order.'];
        }
        if (isset($charge['currency']) && strtoupper((string)$charge['currency']) !== 'MK') {
            return ['status' => 'error', 'message' => 'Payment currency does not match this order.'];
        }
        // Package uses the global transaction and refuses to recharge an already-paid order.
        $GLOBALS['trx'] = $trx;
        $invoice = Package::rechargeUser(
            $trx['user_id'], $trx['routers'], $trx['plan_id'],
            $trx['gateway'], $trx['payment_channel']
        );
        if (!$invoice) {
            throw new RuntimeException('Package activation did not return an invoice.');
        }
        // Balance recharge helpers return a transaction ID rather than the invoice string.
        if (is_numeric($invoice)) {
            $transaction = ORM::for_table('tbl_transactions')->find_one($invoice);
            if (!$transaction || empty($transaction['invoice'])) {
                throw new RuntimeException('Balance invoice was not found.');
            }
            $invoice = $transaction['invoice'];
        }
        $trx->trx_invoice = $invoice;
        $trx->pg_paid_response = json_encode($response);
        $trx->paid_date = date('Y-m-d H:i:s');
        $trx->status = 2;
        $trx->save();
        return ['status' => 'paid', 'message' => 'Payment successful.'];
    } catch (Throwable $e) {
        error_log('PayChangu package activation failed: ' . $e->getMessage());
        return ['status' => 'error', 'message' => 'Payment was verified, but package activation failed. Please contact support.'];
    } finally {
        $statement = $db->prepare('SELECT RELEASE_LOCK(?)');
        $statement->execute([$lock]);
    }
}

/** Shared verification for authenticated polling, manual checks, and notifications. */
function paychangu_verify_payment($trx)
{
    if ((int)$trx['status'] === 2) {
        return ['status' => 'paid', 'message' => 'Payment successful.'];
    }
    if (empty($trx['gateway_trx_id'])) {
        return ['status' => 'error', 'message' => 'PayChangu transaction reference is missing.'];
    }
    $result = paychangu_api_request('GET', 'mobile-money/payments/' . rawurlencode($trx['gateway_trx_id']) . '/verify');
    if (!$result['success']) {
        return ['status' => 'pending', 'message' => 'Unable to check payment right now. Retrying shortly.'];
    }
    $response = $result['data'];
    // The top-level success only means the API request succeeded, not that money was paid.
    $status = strtolower((string)($response['data']['status'] ?? ''));
    if (in_array($status, ['success', 'successful', 'completed'], true)) {
        return paychangu_complete_payment($trx, $response);
    }
    $trx->pg_paid_response = json_encode($response);
    if (in_array($status, ['failed', 'declined', 'cancelled', 'canceled', 'expired'], true)) {
        $trx->status = in_array($status, ['cancelled', 'canceled', 'expired'], true) ? 4 : 3;
        $trx->save();
        return ['status' => 'failed', 'message' => 'PayChangu payment status: ' . $status];
    }
    $trx->save();
    return ['status' => 'pending', 'message' => 'Waiting for confirmation. Please authorize the Mobile Money request on your phone.'];
}

/** Poll our authenticated order route; never expose the API secret to the browser. */
function paychangu_poll_status($trx)
{
    if (ob_get_level() > 0 && !headers_sent()) {
        ob_clean();
    }

    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }

    echo json_encode(paychangu_verify_payment($trx));
    exit;
}


/*
|--------------------------------------------------------------------------
| CREATE TRANSACTION
|--------------------------------------------------------------------------
|
| IMPORTANT:
| Your PHPNuxBill controller calls:
|
| call_user_func($gateway . '_create_transaction', $d, $user);
|
| Therefore this function MUST accept:
|
|   $trx
|   $user
|
| The transaction already exists in tbl_payment_gateway.
|
|--------------------------------------------------------------------------
*/

// Only the payment-card form opts into JSON. Existing gateway/API flows stay intact.
function paychangu_modal_response($trx, $status = 'pending', $message = '', $phone = '')
{
    if (_post('payment_modal') !== '1'
        || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'xmlhttprequest') {
        return;
    }
    if (ob_get_level() > 0 && !headers_sent()) {
        ob_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'status' => $status,
        'message' => $message ?: 'Please authorize the Mobile Money request on your phone.',
        'phone' => $phone,
        'reference' => $trx['gateway_trx_id'],
        'poll_url' => getUrl('order/view/') . $trx['id'] . '/poll',
        'order_url' => getUrl('order/view/') . $trx['id'],
    ]);
    exit;
}

function paychangu_create_transaction(
    $trx,
    $user
) {

    global $config;


    paychangu_validate_config();


    /*
    |--------------------------------------------------------------------------
    | Get submitted details
    |--------------------------------------------------------------------------
    */

    $phone = trim(
        _post('paychangu_phone')
    );


    $operator_id = trim(
        _post('paychangu_operator')
    );
    $operator = paychangu_payment_operator($trx['payment_channel']);
    if ($operator) {
        // A selected method always uses its configured reference, never a client-supplied ID.
        $operator_id = $operator['ref_id'];
    } else {
        foreach (['airtel', 'mpamba'] as $method) {
            $candidate = paychangu_payment_operator($method);
            if ($operator_id !== '' && $operator_id === $candidate['ref_id']) {
                $operator = $candidate;
                break;
            }
        }
    }
    if ($operator_id !== '' && (!$operator || empty($operator['ref_id']))) {
        r2(getUrl('order/package'), 'w', Lang::T('Invalid Mobile Money operator.'));
        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | Display Mobile Money form
    |--------------------------------------------------------------------------
    */

    if (
        empty($phone) ||
        empty($operator_id)
    ) {

        $airtel_id =
            $config['paychangu_airtel_id']
            ?? '';


        $mpamba_id =
            $config['paychangu_mpamba_id']
            ?? '';


        if (
            empty($airtel_id) ||
            empty($mpamba_id)
        ) {

            r2(
                U . 'order/package',
                'w',
                'PayChangu mobile money operator IDs have not been configured.'
            );

            exit;
        }


        echo '

        <div style="
            max-width:460px;
            margin:40px auto;
            padding:25px;
            background:#fff;
            border-radius:10px;
            box-shadow:0 3px 20px rgba(0,0,0,.10);
            font-family:Arial,sans-serif;
        ">

            <div style="
                text-align:center;
                margin-bottom:25px;
            ">

                <h3 style="
                    margin:0 0 8px;
                ">
                    Mobile Money Payment
                </h3>

                <p style="
                    margin:0;
                    color:#666;
                    font-size:14px;
                ">

                    Pay

                    <strong>'
                    .
                    number_format(
                        (float)$trx['price'],
                        2
                    )
                    .
                    ' MK</strong>

                    using Mobile Money.

                </p>

            </div>


            <form
                method="POST"
                action=""
            >
                <input type="hidden" name="gateway" value="' . htmlspecialchars($trx['gateway'], ENT_QUOTES, 'UTF-8') . '">
                <input type="hidden" name="custom" value="' . htmlspecialchars((string)_post('custom'), ENT_QUOTES, 'UTF-8') . '">
                <input type="hidden" name="amount" value="' . htmlspecialchars((string)_post('amount'), ENT_QUOTES, 'UTF-8') . '">
                <input type="hidden" name="discount" value="' . htmlspecialchars((string)_post('discount'), ENT_QUOTES, 'UTF-8') . '">


                <div style="
                    margin-bottom:18px;
                ">

                    <label style="
                        display:block;
                        margin-bottom:7px;
                        font-weight:600;
                        font-size:14px;
                    ">

                        Mobile Money Operator

                    </label>


                    <select
                        name="paychangu_operator"
                        required
                        style="
                            width:100%;
                            padding:12px;
                            border:1px solid #ccc;
                            border-radius:6px;
                            background:#fff;
                            box-sizing:border-box;
                        "
                    >

                        <option value="">
                            Select operator
                        </option>


                        <option value="'
                        .
                        htmlspecialchars(
                            $airtel_id,
                            ENT_QUOTES,
                            'UTF-8'
                        )
                        .
                        '">
                            Airtel Money
                        </option>


                        <option value="'
                        .
                        htmlspecialchars(
                            $mpamba_id,
                            ENT_QUOTES,
                            'UTF-8'
                        )
                        .
                        '">
                            TNM Mpamba
                        </option>


                    </select>

                </div>


                <div style="
                    margin-bottom:22px;
                ">

                    <label style="
                        display:block;
                        margin-bottom:7px;
                        font-weight:600;
                        font-size:14px;
                    ">

                        Mobile Money Number

                    </label>


                    <input
                        type="tel"
                        name="paychangu_phone"
                        required
                        autocomplete="tel"
                        placeholder="0999XXXXXX"
                        style="
                            width:100%;
                            padding:12px;
                            border:1px solid #ccc;
                            border-radius:6px;
                            box-sizing:border-box;
                        "
                    >


                    <small style="
                        display:block;
                        margin-top:6px;
                        color:#777;
                    ">

                        Enter the number registered
                        for Mobile Money.

                    </small>


                </div>


                <button
                    type="submit"
                    style="
                        width:100%;
                        padding:13px;
                        border:0;
                        border-radius:6px;
                        background:#007bff;
                        color:#fff;
                        font-size:15px;
                        font-weight:bold;
                        cursor:pointer;
                    "
                >

                    Authorize Payment

                </button>


            </form>

        </div>';

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | Normalize phone
    |--------------------------------------------------------------------------
    */

    $phone =
        paychangu_normalize_phone(
            $phone
        );


    if (!$phone) {

        r2(
            U . 'order/package',
            'w',
            'Please enter a valid Malawi mobile number.'
        );

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | Generate charge ID
    |--------------------------------------------------------------------------
    */

    $charge_id =
        paychangu_generate_charge_id(
            $trx
        );


    /*
    |--------------------------------------------------------------------------
    | Save charge ID to EXISTING transaction
    |--------------------------------------------------------------------------
    */

    $trx->gateway_trx_id =
        $charge_id;


    /*
    | This prevents PHPNuxBill from treating the
    | transaction as a transaction without a
    | payment reference.
    */
    $trx->pg_url_payment =
        'PayChangu';


    $trx->payment_method =
        'Mobile Money';


    $trx->payment_channel =
        $operator['label'];


    $trx->save();


    /*
    |--------------------------------------------------------------------------
    | Build PayChangu payload
    |--------------------------------------------------------------------------
    */

    $fullname =
        $user['fullname']
        ?? $user['username']
        ?? 'Customer';


    $name_parts =
        preg_split(
            '/\s+/',
            trim($fullname)
        );


    $first_name =
        $name_parts[0]
        ?? 'Customer';


    if (count($name_parts) > 1) {

        array_shift($name_parts);

        $last_name =
            implode(
                ' ',
                $name_parts
            );

    } else {

        $last_name =
            'Customer';
    }


    $email =
        !empty($user['email'])
            ? $user['email']
            : 'customer@isp.mw';


    $payload = [

        'mobile_money_operator_ref_id' =>
            $operator_id,

        'mobile' =>
            $phone,

        'amount' =>
            (float)$trx['price'],

        'charge_id' =>
            $charge_id,

        'email' =>
            $email,

        'first_name' =>
            $first_name,

        'last_name' =>
            $last_name,

    ];


    /*
    |--------------------------------------------------------------------------
    | Initialize PayChangu payment
    |--------------------------------------------------------------------------
    */

    $result =
        paychangu_api_request(
            'POST',
            'mobile-money/payments/initialize',
            $payload
        );


    if (!$result['success']) {

        $trx->status = 4;

        $trx->pg_paid_response =
            json_encode([
                'error' =>
                    $result['message'],
            ]);

        $trx->save();


        paychangu_modal_response($trx, 'failed', paychangu_message_to_string(
            $result['message'], 'PayChangu payment could not be initialized.'
        ));
        r2(
            U . 'order/package',
            'w',
            paychangu_message_to_string(
                $result['message'],
                'PayChangu payment could not be initialized.'
            ) 
        );

        exit;
    }

    $response =
        $result['data'];


    /*
    |--------------------------------------------------------------------------
    | Store complete PayChangu response
    |--------------------------------------------------------------------------
    */

    $trx->pg_paid_response =
        json_encode(
            $response
        );


    $trx->save();


    $status =
        strtolower(
            $response['status'] ?? ''
        );


    /*
    |--------------------------------------------------------------------------
    | Request successfully initialized
    |--------------------------------------------------------------------------
    */

    if (
        $status === 'success' ||
        $status === 'successful'
    ) {

        paychangu_modal_response($trx, 'pending', 'A payment request has been sent. Check your phone and enter your Mobile Money PIN to authorize the payment.', $phone);
        echo '

        <div style="
            max-width:460px;
            margin:50px auto;
            padding:30px;
            background:#fff;
            border-radius:10px;
            box-shadow:0 3px 20px rgba(0,0,0,.10);
            text-align:center;
            font-family:Arial,sans-serif;
        ">

            <div style="
                font-size:45px;
                margin-bottom:15px;
            ">
                &#128241;
            </div>


            <h3 style="
                margin-bottom:10px;
            ">
                Payment Request Sent
            </h3>


            <p style="
                color:#666;
                line-height:1.6;
            ">

                A Mobile Money payment request
                has been sent to

                <strong>'
                .
                htmlspecialchars(
                    $phone,
                    ENT_QUOTES,
                    'UTF-8'
                )
                .
                '</strong>.

            </p>


            <p style="
                color:#666;
                line-height:1.6;
            ">

                Please check your phone and enter
                your Mobile Money PIN to authorize
                the payment.

            </p>


            <p style="
                font-size:13px;
                color:#888;
                margin-top:20px;
            ">

                Payment Reference:

                <strong>'
                .
                htmlspecialchars(
                    $charge_id,
                    ENT_QUOTES,
                    'UTF-8'
                )
                .
                '</strong>

            </p>


            <div style="
                margin-top:25px;
            ">

                <p id="paychangu-payment-status" role="status" aria-live="polite"
                    data-poll-url="' . htmlspecialchars(getUrl('order/view/') . $trx['id'] . '/poll', ENT_QUOTES, 'UTF-8') . '"
                    data-order-url="' . htmlspecialchars(getUrl('order/view/') . $trx['id'], ENT_QUOTES, 'UTF-8') . '">
                    Waiting for confirmation. Payment status is checked automatically.
                </p>

                <a
                    href="'
                    .
                    U
                    .
                    'order/view/'
                    .
                    urlencode(
                        $trx['id']
                    )
                    .
                    '"
                    style="
                        display:inline-block;
                        padding:11px 20px;
                        background:#007bff;
                        color:#fff;
                        text-decoration:none;
                        border-radius:6px;
                    "
                >

                    View Order

                </a>

            </div>


        </div>';

        echo '<script>' . file_get_contents(__DIR__ . '/../../ui/ui/scripts/paychangu-poll.js') . '</script>';

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | Initialization failed
    |--------------------------------------------------------------------------
    */

    $message = paychangu_message_to_string(
        $response['message'] ?? null,
        'Unable to initialize the Mobile Money payment.'
    );


    $trx->status = 4;

    $trx->save();


    paychangu_modal_response($trx, 'failed', 'PayChangu: ' . $message);
    r2(
        U . 'order/package',
        'w',
        'PayChangu: ' . $message
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| GET PAYMENT STATUS
|--------------------------------------------------------------------------
|
| Your order controller calls:
|
| call_user_func(
|     $trx['gateway'] . '_get_status',
|     $trx,
|     $user
| );
|
|--------------------------------------------------------------------------
*/

function paychangu_get_status(
    $trx,
    $user
) {
    $result = paychangu_verify_payment($trx);
    r2(
        getUrl('order/view/') . $trx['id'],
        $result['status'] === 'paid' ? 's' : ($result['status'] === 'pending' ? 'w' : 'e'),
        Lang::T(paychangu_message_to_string($result['message'], 'Payment status unavailable.'))
    );
    exit;
}


/*
|--------------------------------------------------------------------------
| WEBHOOK / PAYMENT NOTIFICATION
|--------------------------------------------------------------------------
*/

function paychangu_notification()
{
    header('Content-Type: application/json; charset=utf-8');
    $data = json_decode(file_get_contents('php://input'), true);
    $charge_id = $data['charge_id'] ?? $data['data']['charge_id'] ?? _req('charge_id');
    if (!is_string($charge_id) || $charge_id === '') {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing charge_id.']);
        exit;
    }
    $trx = ORM::for_table('tbl_payment_gateway')
        ->where('gateway_trx_id', $charge_id)->find_one();
    if (!$trx || strcasecmp($trx['gateway'], 'PayChangu') !== 0) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Payment not found.']);
        exit;
    }
    // Never trust webhook payment status: verify the stored charge through the API.
    $result = paychangu_verify_payment($trx);
    http_response_code($result['status'] === 'error' ? 500 : 200);
    echo json_encode($result + ['charge_id' => $charge_id]);
    exit;
}

