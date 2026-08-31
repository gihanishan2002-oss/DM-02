<?php
/**
 * Field Officer Visits API
 * GET    /api/visits.php                -> list all visits (joined with farm/officer info)
 * POST   /api/visits.php                -> add a visit (via officer_pkg.add_visit)
 * PUT    /api/visits.php                -> update a visit
 * DELETE /api/visits.php?id=1           -> delete a visit
 */

require_once __DIR__ . '/../config/db_oracle.php';
require_once __DIR__ . '/../includes/response.php';

$method = $_SERVER['REQUEST_METHOD'];
$conn = get_oracle_connection();

switch ($method) {

    case 'GET':
        $sql = "SELECT v.visit_id, v.officer_id, v.farm_id, v.visit_date,
                       o.name AS officer_name, f.location AS farm_location
                FROM Field_Officer_Visits v
                JOIN Field_Officers o ON v.officer_id = o.officer_id
                JOIN Farms f ON v.farm_id = f.farm_id
                ORDER BY v.visit_date DESC";
        $stmt = oci_parse($conn, $sql);
        oci_execute($stmt);

        $visits = [];
        while ($row = oci_fetch_assoc($stmt)) {
            $visits[] = lower_keys($row);
        }
        oci_free_statement($stmt);

        send_success($visits, "Visits retrieved");
        break;

    case 'POST':
        $input = get_json_input();

        if (empty($input['officer_id']) || empty($input['farm_id'])) {
            send_error("officer_id and farm_id are required", 422);
        }

        $visitDate = !empty($input['visit_date']) ? $input['visit_date'] : null;

        $stmt = oci_parse($conn, "BEGIN officer_pkg.add_visit(:officer_id, :farm_id, TO_DATE(:visit_date, 'YYYY-MM-DD'), :visit_id); END;");
        oci_bind_by_name($stmt, ':officer_id', $input['officer_id']);
        oci_bind_by_name($stmt, ':farm_id', $input['farm_id']);
        oci_bind_by_name($stmt, ':visit_date', $visitDate);
        oci_bind_by_name($stmt, ':visit_id', $visit_id, 20);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }

        oci_free_statement($stmt);
        send_success(["visit_id" => $visit_id], "Visit logged successfully");
        break;

    case 'PUT':
        $input = get_json_input();

        if (empty($input['visit_id'])) {
            send_error("visit_id is required", 422);
        }

        $stmt = oci_parse($conn, "UPDATE Field_Officer_Visits 
                           SET officer_id = :officer_id, farm_id = :farm_id, visit_date = TO_DATE(:visit_date, 'YYYY-MM-DD')
                           WHERE visit_id = :id");
        oci_bind_by_name($stmt, ':officer_id', $input['officer_id']);
        oci_bind_by_name($stmt, ':farm_id', $input['farm_id']);
        oci_bind_by_name($stmt, ':visit_date', $input['visit_date']);
        oci_bind_by_name($stmt, ':id', $input['visit_id']);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }
        oci_commit($conn);

        oci_free_statement($stmt);
        send_success([], "Visit updated successfully");
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;

        if (!$id) {
            send_error("id parameter is required", 422);
        }

        $stmt = oci_parse($conn, "DELETE FROM Field_Officer_Visits WHERE visit_id = :id");
        oci_bind_by_name($stmt, ':id', $id);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }
        oci_commit($conn);

        oci_free_statement($stmt);
        send_success([], "Visit deleted successfully");
        break;

    default:
        send_error("Method not allowed", 405);
}

oci_close($conn);
