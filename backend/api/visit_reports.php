<?php
/**
 * Visit Reports API (MongoDB)
 * GET    /api/visit_reports.php?farm_id=1   -> list visit reports (optionally filtered)
 * POST   /api/visit_reports.php             -> add a visit report
 * PUT    /api/visit_reports.php             -> update a visit report (by _id)
 * DELETE /api/visit_reports.php?id=xxx      -> delete a visit report
 */

require_once __DIR__ . '/../config/db_mongo.php';
require_once __DIR__ . '/../includes/response.php';

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

$method = $_SERVER['REQUEST_METHOD'];
$db = get_mongo_db();
$collection = $db->visit_reports;

switch ($method) {

    case 'GET':
        $farm_id = $_GET['farm_id'] ?? null;
        $filter = $farm_id ? ['farm_id' => (int)$farm_id] : [];

        $reports = $collection->find($filter)->toArray();

        $result = array_map(function ($doc) {
            $doc = (array) $doc;
            $doc['_id'] = (string) $doc['_id'];
            if (isset($doc['created_at']) && $doc['created_at'] instanceof UTCDateTime) {
                $doc['created_at'] = $doc['created_at']->toDateTime()->format('Y-m-d H:i');
            }
            return $doc;
        }, $reports);

        send_success($result, "Visit reports retrieved");
        break;

    case 'POST':
        $input = get_json_input();

        if (empty($input['visit_id']) || empty($input['officer_id']) || empty($input['farm_id'])) {
            send_error("visit_id, officer_id and farm_id are required", 422);
        }

        $doc = [
            'visit_id' => (int)$input['visit_id'],
            'officer_id' => (int)$input['officer_id'],
            'farm_id' => (int)$input['farm_id'],
            'notes' => $input['notes'] ?? null,
            'photos' => $input['photos'] ?? [],
            'recommendations' => $input['recommendations'] ?? null,
            'created_at' => new UTCDateTime()
        ];

        $result = $collection->insertOne($doc);
        send_success(["inserted_id" => (string)$result->getInsertedId()], "Visit report added");
        break;

    case 'PUT':
        $input = get_json_input();

        if (empty($input['_id'])) {
            send_error("_id is required", 422);
        }

        $updateFields = $input;
        $id = $updateFields['_id'];
        unset($updateFields['_id']);

        $collection->updateOne(
            ['_id' => new ObjectId($id)],
            ['$set' => $updateFields]
        );

        send_success([], "Visit report updated");
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;

        if (!$id) {
            send_error("id parameter is required", 422);
        }

        $collection->deleteOne(['_id' => new ObjectId($id)]);
        send_success([], "Visit report deleted");
        break;

    default:
        send_error("Method not allowed", 405);
}
