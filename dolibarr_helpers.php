<?php
// ============================================================
//  DOLIBARR_HELPERS.PHP — Alpha Computer LTD
//  Shared functions used by quote_handler.php & support_handler.php
//  Upload to your website's root folder (public_html/)
// ============================================================

require_once 'dolibarr_config.php';

/**
 * Build a fresh cURL handle with SNI-safe options.
 * A new handle is created for every request to prevent
 * HTTP/2 connection coalescing causing a 421 Misdirected Request.
 */
function dolibarr_make_curl(string $url): \CurlHandle {
    // Parse the hostname so we can set it explicitly as the SNI value
    $host = parse_url($url, PHP_URL_HOST);

    $ch = curl_init();
    curl_setopt_array($ch, [
        // Always open a fresh connection — never reuse one from a different host
        CURLOPT_FRESH_CONNECT       => true,
        CURLOPT_FORBID_REUSE        => true,

        // Explicitly set the SNI hostname to match the URL host
        CURLOPT_SSL_VERIFYPEER      => true,
        CURLOPT_SSL_VERIFYHOST      => 2,

        // Force HTTP/1.1 to avoid HTTP/2 connection coalescing (root cause of 421)
        CURLOPT_HTTP_VERSION        => CURL_HTTP_VERSION_1_1,

        // Set the Host header explicitly so it always matches the SNI
        CURLOPT_HTTPHEADER          => [
            'Host: ' . $host,
            'Content-Type: application/json',
            'DOLAPIKEY: ' . DOLIBARR_API_KEY,
        ],

        CURLOPT_RETURNTRANSFER      => true,
        CURLOPT_TIMEOUT             => 15,
        CURLOPT_CONNECTTIMEOUT      => 10,
    ]);

    return $ch;
}

/**
 * Send a request to the Dolibarr REST API.
 *
 * @param string $method    'GET' or 'POST'
 * @param string $endpoint  e.g. '/thirdparties', '/proposals', '/tickets'
 * @param array  $data      Data to send
 * @return array            ['success' => bool, 'data' => mixed, 'code' => int]
 */
function dolibarr_request(string $method, string $endpoint, array $data = []): array {
    $url = DOLIBARR_API_URL . $endpoint;

    // Get a fresh, SNI-safe cURL handle for every request
    $ch = dolibarr_make_curl($url);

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

    // Catch 421 explicitly and log it clearly
    if ($http_code === 421) {
        error_log('[Dolibarr 421] Misdirected Request on endpoint: ' . $endpoint . ' — SNI mismatch. URL: ' . $url);
        return ['success' => false, 'data' => null, 'code' => 421];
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