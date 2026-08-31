<?php
/**
 * Customer Orders API
 * GET    /api/orders.php               -> list all orders (joined with customer/farm info)
 * POST   /api/orders.php               -> place an order (via order_pkg.place_order)
 * PUT    /api/orders.php                -> update order status (via order_pkg.update_order_status)
 * DELETE /api/orders.php?id=1          -> delete an order
 */

require_once __DIR__ . '/../config/db_oracle.php';
require_once __DIR__ . '/../includes/response.php';

$method = $_SERVER['REQUEST_METHOD'];
$conn = get_oracle_connection();

switch ($method) {

    case 'GET':
        $sql = "SELECT o.order_id, o.customer_id, o.farm_id, o.crop_name, o.quantity, 
                       o.order_date, o.status, c.name AS customer_name
                FROM Customer_Orders o
                JOIN Customers c ON o.customer_id = c.customer_id
                ORDER BY o.order_date DESC";
        $stmt = oci_parse($conn, $sql);
        oci_execute($stmt);

        $orders = [];
        while ($row = oci_fetch_assoc($stmt)) {
            $orders[] = lower_keys($row);
        }
        oci_free_statement($stmt);

        send_success($orders, "Orders retrieved");
        break;

    case 'POST':
        $input = get_json_input();

        if (empty($input['customer_id']) || empty($input['farm_id']) || empty($input['crop_name']) || empty($input['quantity'])) {
            send_error("customer_id, farm_id, crop_name and quantity are required", 422);
        }

        $stmt = oci_parse($conn, "BEGIN order_pkg.place_order(:customer_id, :farm_id, :crop_name, :quantity, :order_id); END;");
        oci_bind_by_name($stmt, ':customer_id', $input['customer_id']);
        oci_bind_by_name($stmt, ':farm_id', $input['farm_id']);
        oci_bind_by_name($stmt, ':crop_name', $input['crop_name']);
        oci_bind_by_name($stmt, ':quantity', $input['quantity']);
        oci_bind_by_name($stmt, ':order_id', $order_id, 20);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }

        oci_free_statement($stmt);
        send_success(["order_id" => $order_id], "Order placed successfully");
        break;

    case 'PUT':
        $input = get_json_input();

        if (empty($input['order_id']) || empty($input['status'])) {
            send_error("order_id and status are required", 422);
        }

        $stmt = oci_parse($conn, "BEGIN order_pkg.update_order_status(:id, :status); END;");
        oci_bind_by_name($stmt, ':id', $input['order_id']);
        oci_bind_by_name($stmt, ':status', $input['status']);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }

        oci_free_statement($stmt);
        send_success([], "Order status updated successfully");
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;

        if (!$id) {
            send_error("id parameter is required", 422);
        }

        $stmt = oci_parse($conn, "DELETE FROM Customer_Orders WHERE order_id = :id");
        oci_bind_by_name($stmt, ':id', $id);

        if (!oci_execute($stmt)) {
            $e = oci_error($stmt);
            send_error($e['message'], 500);
        }
        oci_commit($conn);

        oci_free_statement($stmt);
        send_success([], "Order deleted successfully");
        break;

    default:
        send_error("Method not allowed", 405);
}

oci_close($conn);
