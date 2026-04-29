<?php
// ============================================================
//  DOLIBARR_HELPERS.PHP — Alpha Computer LTD
//  Shared functions used by quote_handler.php & support_handler.php
//  Upload to your website's root folder (public_html/)
// ============================================================

require_once 'dolibarr_config.php';

/**
 * Send a request to the Dolibarr REST API
 *
 * @param string $method    'GET' or 'POST'
 * @param string $endpoint  e.g. '/thirdparties', '/proposals', '/tickets'
 * @param array  $data      Data to send
 * @return array            ['success' => bool, 'data' => mixed, 'code' => int]
 */
function dolibarr_request(string $method, string $endpoint, array $data = []): array {
    $url = DOLIBARR_API_URL . $endpoint;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'DOLAPIKEY: ' . DOLIBARR_API_KEY
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    } else {
        if (!empty($data)) {
            $url .= '?' . http_build_query($data);
        }
        curl_setopt($ch, CURLOPT_URL, $url);
    }

    $response  = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_err  = curl_error($ch);
    curl_close($ch);

    if ($curl_err) {
        error_log('[Dolibarr cURL Error] ' . $curl_err);
        return ['success' => false, 'data' => null, 'code' => 0];
    }

    return [
        'success' => ($http_code >= 200 && $http_code < 300),
        'data'    => json_decode($response, true),
        'code'    => $http_code
    ];
}

/**
 * Find a customer in Dolibarr by email.
 * If found → return their existing ID.
 * If not found → create them and return the new ID.
 *
 * @param string $customer_name  Company or customer full name
 * @param string $email
 * @return int|null              Thirdparty ID or null on failure
 */
function get_or_create_thirdparty(string $customer_name, string $email): ?int {

    // Search for existing customer by email
    $search = dolibarr_request('GET', '/thirdparties', [
        'sqlfilters' => "(t.email:=:'" . addslashes($email) . "')"
    ]);

    if ($search['success'] && !empty($search['data']) && is_array($search['data'])) {
        // Customer already exists — return their ID
        return (int) $search['data'][0]['id'];
    }

    // Customer not found — create a new one
    $create = dolibarr_request('POST', '/thirdparties', [
        'name'     => $customer_name,
        'email'    => $email,
        'client'   => 1,   // is a customer
        'prospect' => 1,   // is a prospect/lead
        'status'   => 1    // active
    ]);

    if ($create['success'] && !empty($create['data'])) {
        return (int) $create['data']; // Dolibarr returns the new ID
    }

    error_log('[Dolibarr] Failed to create thirdparty for: ' . $email . ' | Response: ' . json_encode($create));
    return null;
}
