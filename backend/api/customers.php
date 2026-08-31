<?php
/**
 * Customers API
 * GET    /api/customers.php          -> list all customers
 * POST   /api/customers.php          -> add a customer (via order_pkg.add_customer)
 * PUT    /api/customers.php          -> update a customer
 * DELETE /api/customers.php?id=1     -> delete a customer
 */

require_once __DIR__ . '/../config/db_oracle.php';
require_once __DIR__ . '/../includes/response.php';

$method = $_SERVER['REQUEST_METHOD'];
$conn = get_oracle_connection();

switch ($method) {

    case 'GET':
        $stmt = oci_parse($conn, "SELECT customer_id, name, contact, address FROM Customers ORDER BY customer_id");
        oci_execute($stmt);

        $customers = [];
        while ($row = oci_fetch_assoc($stmt)) {
            $customers[] = lower_keys($row);
        }
        oci_free_statement($stmt);

        send_success($customers, "Customers retrieved");
        break;

    case 'POST':
        $input = get_json_input();

        if (empty($input['name']) || empty($input['contact'])) {
            send_error("name and contact are required", 422);
        }

        $stmt = oci_parse($conn, "BEGIN order_pkg.add_customer(:name, :contact, :address, :customer_id); END;");
        oci_bind_by_name($stmt, ':name', $input['name']);
        oci_bind_by_name($stmt, ':contact', $input['contact']);
        oci_bind_by_name($stmt, ':address', $input['address']);
        oci_bind_by_name($stmt, ':customer_id', $customer_id, 20);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }

        oci_free_statement($stmt);
        send_success(["customer_id" => $customer_id], "Customer added successfully");
        break;

    case 'PUT':
        $input = get_json_input();

        if (empty($input['customer_id'])) {
            send_error("customer_id is required", 422);
        }

        $stmt = oci_parse($conn, "UPDATE Customers SET name = :name, contact = :contact, address = :address WHERE customer_id = :id");
        oci_bind_by_name($stmt, ':name', $input['name']);
        oci_bind_by_name($stmt, ':contact', $input['contact']);
        oci_bind_by_name($stmt, ':address', $input['address']);
        oci_bind_by_name($stmt, ':id', $input['customer_id']);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }
        oci_commit($conn);

        oci_free_statement($stmt);
        send_success([], "Customer updated successfully");
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;

        if (!$id) {
            send_error("id parameter is required", 422);
        }

        $stmt = oci_parse($conn, "DELETE FROM Customers WHERE customer_id = :id");
        oci_bind_by_name($stmt, ':id', $id);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }
        oci_commit($conn);

        oci_free_statement($stmt);
        send_success([], "Customer deleted successfully");
        break;

    default:
        send_error("Method not allowed", 405);
}

oci_close($conn);
