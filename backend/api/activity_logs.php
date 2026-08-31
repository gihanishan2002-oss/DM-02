<?php
/**
 * Activity Logs API (MongoDB)
 * GET  /api/activity_logs.php               -> list all logs, newest first
 * GET  /api/activity_logs.php?entity_type=farm -> filter by entity type
 * POST /api/activity_logs.php               -> write a log entry
 *
 * No PUT/DELETE — logs are append-only by design.
 * Other endpoints (farms.php, disease_reports.php, etc.) can call this
 * same collection directly, or POST here, whenever something happens.
 */

require_once __DIR__ . '/../config/db_mongo.php';
require_once __DIR__ . '/../includes/response.php';

use MongoDB\BSON\UTCDateTime;

$method = $_SERVER['REQUEST_METHOD'];
$db = get_mongo_db();
$collection = $db->activity_logs;

switch ($method) {

    case 'GET':
        $entity_type = $_GET['entity_type'] ?? null;
        $filter = $entity_type ? ['entity_type' => $entity_type] : [];

        $logs = $collection->find(
            $filter,
            ['sort' => ['timestamp' => -1], 'limit' => 200]
        )->toArray();

        $result = array_map(function ($doc) {
            $doc = (array) $doc;
            $doc['_id'] = (string) $doc['_id'];
            if (isset($doc['timestamp']) && $doc['timestamp'] instanceof UTCDateTime) {
                $doc['timestamp'] = $doc['timestamp']->toDateTime()->format('Y-m-d H:i:s');
            }
            return $doc;
        }, $logs);

        send_success($result, "Activity logs retrieved");
        break;

    case 'POST':
        $input = get_json_input();

        if (empty($input['action']) || empty($input['entity_type'])) {
            send_error("action and entity_type are required", 422);
        }

        $doc = [
            'actor_id' => isset($input['actor_id']) ? (int)$input['actor_id'] : null,
            'actor_type' => $input['actor_type'] ?? 'system',   // officer | farmer | admin | system
            'action' => $input['action'],                       // create | update | delete | status_change
            'entity_type' => $input['entity_type'],              // farm | farmer | disease_report | order ...
            'entity_id' => $input['entity_id'] ?? null,
            'description' => $input['description'] ?? '',
            'timestamp' => new UTCDateTime(),
        ];

        $result = $collection->insertOne($doc);

        send_success(["inserted_id" => (string)$result->getInsertedId()], "Activity logged");
        break;

    default:
        send_error("Method not allowed", 405);
}
