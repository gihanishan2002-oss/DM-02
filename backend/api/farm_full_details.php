<?php
/**
 * Farm Full Details API
 * GET /api/farm_full_details.php?farm_id=1
 *
 * This is the key endpoint that demonstrates linking Oracle + MongoDB:
 *  - Farm + Farmer info comes from Oracle
 *  - Crop details + visit reports come from MongoDB
 *  - Both are joined in PHP using the shared farm_id
 */

require_once __DIR__ . '/../config/db_oracle.php';
require_once __DIR__ . '/../config/db_mongo.php';
require_once __DIR__ . '/../includes/response.php';

$farm_id = $_GET['farm_id'] ?? null;

if (!$farm_id) {
    send_error("farm_id parameter is required", 422);
}

/* ---------- 1. Get farm + farmer info from Oracle ---------- */
$conn = get_oracle_connection();

$sql = "SELECT f.farm_id, f.location, f.farm_size, 
               fr.farmer_id, fr.name AS farmer_name, fr.phone AS farmer_phone
        FROM Farms f
        JOIN Farmers fr ON f.farmer_id = fr.farmer_id
        WHERE f.farm_id = :farm_id";

$stmt = oci_parse($conn, $sql);
oci_bind_by_name($stmt, ':farm_id', $farm_id);
oci_execute($stmt);

$farmData = oci_fetch_assoc($stmt);
if ($farmData) { $farmData = lower_keys($farmData); }
oci_free_statement($stmt);
oci_close($conn);

if (!$farmData) {
    send_error("Farm not found", 404);
}

/* ---------- 2. Get crop details from MongoDB using same farm_id ---------- */
$db = get_mongo_db();

$crops = $db->crop_details->find(['farm_id' => (int)$farm_id])->toArray();
$cropList = array_map(function ($doc) {
    $doc = (array) $doc;
    $doc['_id'] = (string) $doc['_id'];
    return $doc;
}, $crops);

/* ---------- 3. Get visit reports from MongoDB using same farm_id ---------- */
$visitReports = $db->visit_reports->find(['farm_id' => (int)$farm_id])->toArray();
$visitList = array_map(function ($doc) {
    $doc = (array) $doc;
    $doc['_id'] = (string) $doc['_id'];
    return $doc;
}, $visitReports);

/* ---------- 4. Merge everything into one response ---------- */
send_success([
    "farm" => $farmData,       // from Oracle
    "crops" => $cropList,      // from MongoDB
    "visit_reports" => $visitList // from MongoDB
], "Farm full details retrieved");
