<?php
/**
 * Crop Details API (MongoDB)
 * GET    /api/crop_details.php?farm_id=1   -> list crops for a farm
 * POST   /api/crop_details.php             -> add a crop record
 * PUT    /api/crop_details.php             -> update a crop record (by _id)
 * DELETE /api/crop_details.php?id=xxx      -> delete a crop record
 */

require_once __DIR__ . '/../config/db_mongo.php';
require_once __DIR__ . '/../includes/response.php';

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

$method = $_SERVER['REQUEST_METHOD'];
$db = get_mongo_db();
$collection = $db->crop_details;

switch ($method) {

    case 'GET':
        $farm_id = $_GET['farm_id'] ?? null;
        $filter = $farm_id ? ['farm_id' => (int)$farm_id] : [];

        $crops = $collection->find($filter)->toArray();

        // Convert ObjectId to string so it's JSON-friendly for the frontend
        $result = array_map(function ($doc) {
            $doc = (array) $doc;
            $doc['_id'] = (string) $doc['_id'];
            foreach (['planted_date', 'expected_harvest'] as $dateField) {
                if (isset($doc[$dateField]) && $doc[$dateField] instanceof UTCDateTime) {
                    $doc[$dateField] = $doc[$dateField]->toDateTime()->format('Y-m-d');
                }
            }
            return $doc;
        }, $crops);

        send_success($result, "Crop details retrieved");
        break;

    case 'POST':
        $input = get_json_input();

        if (empty($input['farm_id']) || empty($input['crop_name'])) {
            send_error("farm_id and crop_name are required", 422);
        }

        $doc = [
            'farm_id' => (int)$input['farm_id'],       // links back to Oracle Farms table
            'crop_name' => $input['crop_name'],
            'variety' => $input['variety'] ?? null,
            'planted_date' => !empty($input['planted_date']) ? new UTCDateTime(strtotime($input['planted_date']) * 1000) : null,
            'expected_harvest' => !empty($input['expected_harvest']) ? new UTCDateTime(strtotime($input['expected_harvest']) * 1000) : null,
            'status' => $input['status'] ?? 'growing'
        ];

        $result = $collection->insertOne($doc);

        send_success(["inserted_id" => (string)$result->getInsertedId()], "Crop record added");
        break;

    case 'PUT':
        $input = get_json_input();

        if (empty($input['_id'])) {
            send_error("_id is required", 422);
        }

        $updateFields = $input;
        $id = $updateFields['_id'];
        unset($updateFields['_id']);

        if (isset($updateFields['farm_id'])) {
            $updateFields['farm_id'] = (int)$updateFields['farm_id'];
        }
        foreach (['planted_date', 'expected_harvest'] as $dateField) {
            if (!empty($updateFields[$dateField])) {
                $updateFields[$dateField] = new UTCDateTime(strtotime($updateFields[$dateField]) * 1000);
            }
        }

        $collection->updateOne(
            ['_id' => new ObjectId($id)],
            ['$set' => $updateFields]
        );

        send_success([], "Crop record updated");
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;

        if (!$id) {
            send_error("id parameter is required", 422);
        }

        $collection->deleteOne(['_id' => new ObjectId($id)]);
        send_success([], "Crop record deleted");
        break;

    default:
        send_error("Method not allowed", 405);
}