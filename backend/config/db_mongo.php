<?php
/**
 * MongoDB Database Connection
 * Requires: 
 *   1. mongodb PHP extension (via PECL)
 *   2. mongodb/mongodb library (via Composer: composer require mongodb/mongodb)
 */

require_once __DIR__ . '/../vendor/autoload.php';

// ---- EDIT THIS WITH YOUR MONGODB CONNECTION STRING ----
define('MONGO_URI', 'mongodb://localhost:27017'); // local default
// If using MongoDB Atlas (cloud), it will look like:
// define('MONGO_URI', 'mongodb+srv://username:password@cluster0.xxxxx.mongodb.net/');

define('MONGO_DB_NAME', 'agriscout');

/**
 * Returns a MongoDB database object.
 * Call get_mongo_db() at the top of any script that needs MongoDB.
 */
function get_mongo_db() {
    try {
        $client = new MongoDB\Client(MONGO_URI);
        return $client->selectDatabase(MONGO_DB_NAME);
    } catch (Exception $e) {
        http_response_code(500);
        die(json_encode([
            "success" => false,
            "error" => "MongoDB connection failed: " . $e->getMessage()
        ]));
    }
}
