<?php
/**
 * Farmers API
 * GET    /api/farmers.php            -> list all farmers
 * POST   /api/farmers.php            -> add a farmer
 * PUT    /api/farmers.php            -> update a farmer
 * DELETE /api/farmers.php?id=1       -> delete a farmer
 */

require_once __DIR__ . '/../config/db_oracle.php';
require_once __DIR__ . '/../includes/response.php';

$method = $_SERVER['REQUEST_METHOD'];
$conn = get_oracle_connection();

switch ($method) {

    case 'GET':
        // Calls farmer_pkg.list_farmers(cursor) and reads the SYS_REFCURSOR
        $stmt = oci_parse($conn, "BEGIN farmer_pkg.list_farmers(:cursor); END;");
        $cursor = oci_new_cursor($conn);
        oci_bind_by_name($stmt, ':cursor', $cursor, -1, OCI_B_CURSOR);
        oci_execute($stmt);
        oci_execute($cursor);

        $farmers = [];
        while ($row = oci_fetch_assoc($cursor)) {
            $farmers[] = lower_keys($row);
        }
        oci_free_statement($stmt);

        send_success($farmers, "Farmers retrieved");
        break;

    case 'POST':
        $input = get_json_input();

        if (empty($input['name']) || empty($input['nic']) || empty($input['phone'])) {
            send_error("Name, NIC and phone are required", 422);
        }

        $stmt = oci_parse($conn, "BEGIN farmer_pkg.add_farmer(:name, :nic, :phone, :address, :farmer_id); END;");
        oci_bind_by_name($stmt, ':name', $input['name']);
        oci_bind_by_name($stmt, ':nic', $input['nic']);
        oci_bind_by_name($stmt, ':phone', $input['phone']);
        oci_bind_by_name($stmt, ':address', $input['address']);
        oci_bind_by_name($stmt, ':farmer_id', $farmer_id, 20);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }

        oci_free_statement($stmt);
        send_success(["farmer_id" => $farmer_id], "Farmer added successfully");
        break;

    case 'PUT':
        $input = get_json_input();

        if (empty($input['farmer_id'])) {
            send_error("farmer_id is required", 422);
        }

        $stmt = oci_parse($conn, "BEGIN farmer_pkg.update_farmer(:id, :name, :phone, :address); END;");
        oci_bind_by_name($stmt, ':id', $input['farmer_id']);
        oci_bind_by_name($stmt, ':name', $input['name']);
        oci_bind_by_name($stmt, ':phone', $input['phone']);
        oci_bind_by_name($stmt, ':address', $input['address']);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }

        oci_free_statement($stmt);
        send_success([], "Farmer updated successfully");
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;

        if (!$id) {
            send_error("id parameter is required", 422);
        }

        $stmt = oci_parse($conn, "BEGIN farmer_pkg.delete_farmer(:id); END;");
        oci_bind_by_name($stmt, ':id', $id);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }

        oci_free_statement($stmt);
        send_success([], "Farmer deleted successfully");
        break;

    default:
        send_error("Method not allowed", 405);
}

oci_close($conn);
