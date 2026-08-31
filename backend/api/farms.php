<?php
/**
 * Farms API
 * GET    /api/farms.php                 -> list all farms (or ?farmer_id=1 to filter)
 * POST   /api/farms.php                 -> add a farm
 * PUT    /api/farms.php                 -> update a farm
 * DELETE /api/farms.php?id=1            -> delete a farm
 */

require_once __DIR__ . '/../config/db_oracle.php';
require_once __DIR__ . '/../includes/response.php';

$method = $_SERVER['REQUEST_METHOD'];
$conn = get_oracle_connection();

switch ($method) {

    case 'GET':
        $farmer_id = $_GET['farmer_id'] ?? null;

        if ($farmer_id) {
            // Use farm_pkg.get_farms_by_farmer for a filtered list
            $stmt = oci_parse($conn, "BEGIN farm_pkg.get_farms_by_farmer(:farmer_id, :cursor); END;");
            $cursor = oci_new_cursor($conn);
            oci_bind_by_name($stmt, ':farmer_id', $farmer_id);
            oci_bind_by_name($stmt, ':cursor', $cursor, -1, OCI_B_CURSOR);
            oci_execute($stmt);
            oci_execute($cursor);
        } else {
            // Plain query for all farms (joined with farmer name for readability)
            $sql = "SELECT f.farm_id, f.farmer_id, f.location, f.farm_size, fr.name AS farmer_name
                    FROM Farms f JOIN Farmers fr ON f.farmer_id = fr.farmer_id
                    ORDER BY f.farm_id";
            $stmt = oci_parse($conn, $sql);
            oci_execute($stmt);
            $cursor = $stmt;
        }

        $farms = [];
        while ($row = oci_fetch_assoc($cursor)) {
            $farms[] = lower_keys($row);
        }
        oci_free_statement($stmt);

        send_success($farms, "Farms retrieved");
        break;

    case 'POST':
        $input = get_json_input();

        if (empty($input['farmer_id']) || empty($input['location']) || empty($input['farm_size'])) {
            send_error("farmer_id, location and farm_size are required", 422);
        }

        $stmt = oci_parse($conn, "BEGIN farm_pkg.add_farm(:farmer_id, :location, :size, :farm_id); END;");
        oci_bind_by_name($stmt, ':farmer_id', $input['farmer_id']);
        oci_bind_by_name($stmt, ':location', $input['location']);
        oci_bind_by_name($stmt, ':size', $input['farm_size']);
        oci_bind_by_name($stmt, ':farm_id', $farm_id, 20);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }

        oci_free_statement($stmt);
        send_success(["farm_id" => $farm_id], "Farm added successfully");
        break;

    case 'PUT':
        $input = get_json_input();

        if (empty($input['farm_id'])) {
            send_error("farm_id is required", 422);
        }

        $stmt = oci_parse($conn, "BEGIN farm_pkg.update_farm(:id, :location, :size); END;");
        oci_bind_by_name($stmt, ':id', $input['farm_id']);
        oci_bind_by_name($stmt, ':location', $input['location']);
        oci_bind_by_name($stmt, ':size', $input['farm_size']);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }

        oci_free_statement($stmt);
        send_success([], "Farm updated successfully");
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;

        if (!$id) {
            send_error("id parameter is required", 422);
        }

        $stmt = oci_parse($conn, "BEGIN farm_pkg.delete_farm(:id); END;");
        oci_bind_by_name($stmt, ':id', $id);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }

        oci_free_statement($stmt);
        send_success([], "Farm deleted successfully");
        break;

    default:
        send_error("Method not allowed", 405);
}

oci_close($conn);
