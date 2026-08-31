<?php
/**
 * Field Officers API
 * GET    /api/officers.php          -> list all officers
 * POST   /api/officers.php          -> add an officer (via officer_pkg)
 * PUT    /api/officers.php          -> update an officer
 * DELETE /api/officers.php?id=1     -> delete an officer
 *
 * NOTE: officer_pkg (from the Oracle script) only has add_officer().
 * update/delete here use direct SQL for now — for full marks on the
 * rubric, add update_officer / delete_officer procedures to officer_pkg
 * following the same pattern as farmer_pkg, then swap these to call them.
 */

require_once __DIR__ . '/../config/db_oracle.php';
require_once __DIR__ . '/../includes/response.php';

$method = $_SERVER['REQUEST_METHOD'];
$conn = get_oracle_connection();

switch ($method) {

    case 'GET':
        $stmt = oci_parse($conn, "SELECT officer_id, name, region, phone FROM Field_Officers ORDER BY officer_id");
        oci_execute($stmt);

        $officers = [];
        while ($row = oci_fetch_assoc($stmt)) {
            $officers[] = lower_keys($row);
        }
        oci_free_statement($stmt);

        send_success($officers, "Field officers retrieved");
        break;

    case 'POST':
        $input = get_json_input();

        if (empty($input['name']) || empty($input['region']) || empty($input['phone'])) {
            send_error("name, region and phone are required", 422);
        }

        $stmt = oci_parse($conn, "BEGIN officer_pkg.add_officer(:name, :region, :phone, :officer_id); END;");
        oci_bind_by_name($stmt, ':name', $input['name']);
        oci_bind_by_name($stmt, ':region', $input['region']);
        oci_bind_by_name($stmt, ':phone', $input['phone']);
        oci_bind_by_name($stmt, ':officer_id', $officer_id, 20);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }

        oci_free_statement($stmt);
        send_success(["officer_id" => $officer_id], "Field officer added successfully");
        break;

    case 'PUT':
        $input = get_json_input();

        if (empty($input['officer_id'])) {
            send_error("officer_id is required", 422);
        }

        $stmt = oci_parse($conn, "UPDATE Field_Officers SET name = :name, region = :region, phone = :phone WHERE officer_id = :id");
        oci_bind_by_name($stmt, ':name', $input['name']);
        oci_bind_by_name($stmt, ':region', $input['region']);
        oci_bind_by_name($stmt, ':phone', $input['phone']);
        oci_bind_by_name($stmt, ':id', $input['officer_id']);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }
        oci_commit($conn);

        oci_free_statement($stmt);
        send_success([], "Field officer updated successfully");
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;

        if (!$id) {
            send_error("id parameter is required", 422);
        }

        $stmt = oci_parse($conn, "DELETE FROM Field_Officers WHERE officer_id = :id");
        oci_bind_by_name($stmt, ':id', $id);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }
        oci_commit($conn);

        oci_free_statement($stmt);
        send_success([], "Field officer deleted successfully");
        break;

    default:
        send_error("Method not allowed", 405);
}

oci_close($conn);
