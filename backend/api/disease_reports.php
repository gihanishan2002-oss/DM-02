<?php
/**
 * Disease Reports API (MongoDB)
 * GET    /api/disease_reports.php?farm_id=1   -> list reports for a farm
 * GET    /api/disease_reports.php             -> list all reports
 * POST   /api/disease_reports.php             -> add a disease report
 * PUT    /api/disease_reports.php             -> update a report (by _id) OR add a followup
 * DELETE /api/disease_reports.php?id=xxx      -> delete a report
 *
 * To add a followup instead of editing top-level fields, PUT with:
 *   { "_id": "...", "followup_notes": "...", "followup_officer_id": 1, "followup_status": "in_progress" }
 */

require_once __DIR__ . '/../config/db_mongo.php';
require_once __DIR__ . '/../includes/response.php';

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

$method = $_SERVER['REQUEST_METHOD'];
$db = get_mongo_db();
$collection = $db->disease_reports;

switch ($method) {

    case 'GET':
        $farm_id = $_GET['farm_id'] ?? null;
        $filter = $farm_id ? ['farm_id' => (int)$farm_id] : [];

        $reports = $collection->find($filter)->toArray();

        $result = array_map(function ($doc) {
            $doc = (array) $doc;
            $doc['_id'] = (string) $doc['_id'];
            if (isset($doc['reported_date']) && $doc['reported_date'] instanceof UTCDateTime) {
                $doc['reported_date'] = $doc['reported_date']->toDateTime()->format('Y-m-d');
            }
            if (isset($doc['followups'])) {
                $doc['followups'] = array_map(function ($f) {
                    $f = (array) $f;
                    if (isset($f['date']) && $f['date'] instanceof UTCDateTime) {
                        $f['date'] = $f['date']->toDateTime()->format('Y-m-d');
                    }
                    return $f;
                }, (array) $doc['followups']);
            }
            return $doc;
        }, $reports);

        send_success($result, "Disease reports retrieved");
        break;

    case 'POST':
        $input = get_json_input();

        if (empty($input['farm_id']) || empty($input['crop_name']) || empty($input['disease_name'])) {
            send_error("farm_id, crop_name and disease_name are required", 422);
        }

        $doc = [
            'farm_id' => (int)$input['farm_id'],           // links back to Oracle Farms table
            'farmer_id' => isset($input['farmer_id']) ? (int)$input['farmer_id'] : null,
            'officer_id' => isset($input['officer_id']) ? (int)$input['officer_id'] : null,
            'crop_name' => $input['crop_name'],
            'disease_name' => $input['disease_name'],
            'description' => $input['description'] ?? null,
            'severity' => $input['severity'] ?? 'low',       // low | medium | high
            'status' => $input['status'] ?? 'open',          // open | in_progress | resolved
            'reported_date' => new UTCDateTime(strtotime($input['reported_date'] ?? 'now') * 1000),
            'followups' => [],
        ];

        $result = $collection->insertOne($doc);

        send_success(["inserted_id" => (string)$result->getInsertedId()], "Disease report added");
        break;

    case 'PUT':
        $input = get_json_input();

        if (empty($input['_id'])) {
            send_error("_id is required", 422);
        }

        $id = $input['_id'];

        // Followup mode: push a new entry into the followups array
        if (isset($input['followup_notes'])) {
            $followup = [
                'officer_id' => isset($input['followup_officer_id']) ? (int)$input['followup_officer_id'] : null,
                'notes' => $input['followup_notes'],
                'status_update' => $input['followup_status'] ?? null,
                'date' => new UTCDateTime(),
            ];

            $update = ['$push' => ['followups' => $followup]];
            if (!empty($input['followup_status'])) {
                $update['$set'] = ['status' => $input['followup_status']];
            }

            $collection->updateOne(['_id' => new ObjectId($id)], $update);
            send_success([], "Followup added");
            break;
        }

        // Normal field update
        $updateFields = $input;
        unset($updateFields['_id']);
        foreach (['farm_id', 'farmer_id', 'officer_id'] as $intField) {
            if (isset($updateFields[$intField])) {
                $updateFields[$intField] = (int)$updateFields[$intField];
            }
        }

        $collection->updateOne(
            ['_id' => new ObjectId($id)],
            ['$set' => $updateFields]
        );

        send_success([], "Disease report updated");
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;

        if (!$id) {
            send_error("id parameter is required", 422);
        }

        $collection->deleteOne(['_id' => new ObjectId($id)]);
        send_success([], "Disease report deleted");
        break;

    default:
        send_error("Method not allowed", 405);
}
