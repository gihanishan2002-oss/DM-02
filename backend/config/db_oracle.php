<?php
/**
 * Oracle Database Connection
 * Requires the OCI8 PHP extension enabled in php.ini
 *
 * If using Oracle Live SQL / Autonomous DB, you'll need the wallet files
 * and a TNS connection string instead of a plain host/service string.
 * If using local Oracle XE, the simple connect string below works.
 */

// ---- EDIT THESE WITH YOUR ORACLE CREDENTIALS ----
define('ORACLE_USER', 'agriscout');
define('ORACLE_PASS', 'agriscout123');
define('ORACLE_CONN_STR', 'localhost/XEPDB1'); // host/service_name (local XE example)
// If using Oracle Cloud Autonomous DB with a wallet, this becomes something like:
// define('ORACLE_CONN_STR', 'your_tns_alias_from_tnsnames_ora');

/**
 * Returns an OCI8 connection resource.
 * Call get_oracle_connection() at the top of any script that needs Oracle.
 */
function get_oracle_connection() {
    $conn = oci_connect(ORACLE_USER, ORACLE_PASS, ORACLE_CONN_STR);

    if (!$conn) {
        $e = oci_error();
        http_response_code(500);
        die(json_encode([
            "success" => false,
            "error" => "Oracle connection failed: " . $e['message']
        ]));
    }

    return $conn;
}
