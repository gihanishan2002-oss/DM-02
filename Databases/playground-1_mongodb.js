/* ============================================================
   AGRI SCOUT - FARM MANAGEMENT SYSTEM
   MongoDB Database Setup Script
   Run this in mongosh (MongoDB Shell) or MongoDB Compass shell

   Collections:
     1. crop_details
     2. visit_reports
     3. disease_reports
     4. activity_logs

   Note: farm_id, officer_id, visit_id, customer_id are the SAME
   IDs used in Oracle - this is how the two databases stay linked.
   ============================================================ */

/* ============================================================
   0. SWITCH TO / CREATE THE DATABASE
   ============================================================ */
   use ("agriscout");

   /* ============================================================
      1. DROP EXISTING COLLECTIONS (safe re-run)
      ============================================================ */
   db.crop_details.drop();
   db.visit_reports.drop();
   db.disease_reports.drop();
   db.activity_logs.drop();

   /* ============================================================
      2. CREATE COLLECTION: crop_details (with schema validation)
      ============================================================ */
   db.createCollection("crop_details", {
      validator: {
         $jsonSchema: {
            bsonType: "object",
            required: ["farm_id", "crop_name", "status"],
            properties: {
               farm_id: {
                  bsonType: "int",
                  description: "must be an integer - links to Oracle Farms.farm_id"
               },
               crop_name: {
                  bsonType: "string",
                  description: "must be a string and is required"
               },
               variety: {
                  bsonType: ["string", "null"]
               },
               planted_date: {
                  bsonType: ["date", "null"]
               },
               expected_harvest: {
                  bsonType: ["date", "null"]
               },
               status: {
                  enum: ["planned", "growing", "harvested", "failed"],
                  description: "must be one of the enum values"
               }
            }
         }
      },
      validationLevel: "strict",
      validationAction: "error"
   });

   /* ============================================================
      3. CREATE COLLECTION: visit_reports (with schema validation)
      ============================================================ */
   db.createCollection("visit_reports", {
      validator: {
         $jsonSchema: {
            bsonType: "object",
            required: ["visit_id", "officer_id", "farm_id"],
            properties: {
               visit_id: {
                  bsonType: "int",
                  description: "links to Oracle Field_Officer_Visits.visit_id"
               },
               officer_id: {
                  bsonType: "int",
                  description: "links to Oracle Field_Officers.officer_id"
               },
               farm_id: {
                  bsonType: "int",
                  description: "links to Oracle Farms.farm_id"
               },
               notes: {
                  bsonType: ["string", "null"]
               },
               photos: {
                  bsonType: ["array", "null"],
                  items: { bsonType: "string" }
               },
               recommendations: {
                  bsonType: ["string", "null"]
               },
               created_at: {
                  bsonType: ["date", "null"]
               }
            }
         }
      },
      validationLevel: "strict",
      validationAction: "error"
   });

   /* ============================================================
      4. CREATE COLLECTION: disease_reports (with schema validation)
      ============================================================ */
   db.createCollection("disease_reports", {
      validator: {
         $jsonSchema: {
            bsonType: "object",
            required: ["farm_id", "crop_name", "disease_name", "reported_date"],
            properties: {
               farm_id: {
                  bsonType: "int",
                  description: "links to Oracle Farms.farm_id"
               },
               farmer_id: {
                  bsonType: ["int", "null"]
               },
               officer_id: {
                  bsonType: ["int", "null"]
               },
               crop_name: {
                  bsonType: "string"
               },
               disease_name: {
                  bsonType: "string"
               },
               description: {
                  bsonType: ["string", "null"]
               },
               reported_date: {
                  bsonType: "date"
               },
               severity: {
                  enum: ["low", "medium", "high", null],
                  description: "optional severity level"
               },
               status: {
                  enum: ["open", "in_progress", "resolved", null],
                  description: "optional report status"
               },
               followups: {
                  bsonType: ["array", "null"],
                  items: {
                     bsonType: "object",
                     required: ["date", "notes"],
                     properties: {
                        date: { bsonType: "date" },
                        officer_id: { bsonType: ["int", "null"] },
                        notes: { bsonType: "string" },
                        status_update: { bsonType: ["string", "null"] }
                     }
                  }
               }
            }
         }
      },
      validationLevel: "strict",
      validationAction: "error"
   });

   /* ============================================================
      5. CREATE COLLECTION: activity_logs (with schema validation)
      ============================================================ */
   db.createCollection("activity_logs", {
      validator: {
         $jsonSchema: {
            bsonType: "object",
            required: ["actor_type", "action", "entity_type", "timestamp"],
            properties: {
               actor_id: { bsonType: ["int", "null"] },
               actor_type: {
                  bsonType: "string",
                  description: "e.g. officer | farmer | admin | system"
               },
               action: {
                  bsonType: "string",
                  description: "e.g. create | update | delete | status_change"
               },
               entity_type: {
                  bsonType: "string",
                  description: "e.g. farm | farmer | disease_report | order"
               },
               entity_id: { bsonType: ["int", "string", "null"] },
               description: { bsonType: ["string", "null"] },
               timestamp: { bsonType: "date" }
            }
         }
      },
      validationLevel: "strict",
      validationAction: "error"
   });

   /* ============================================================
      6. INDEXES (for faster lookups by the linking IDs)
      ============================================================ */
   db.crop_details.createIndex({ farm_id: 1 });
   db.visit_reports.createIndex({ farm_id: 1 });
   db.visit_reports.createIndex({ officer_id: 1 });
   db.disease_reports.createIndex({ farm_id: 1 });
   db.activity_logs.createIndex({ actor_id: 1 });
   db.activity_logs.createIndex({ timestamp: -1 });

   /* ============================================================
      7. SAMPLE DATA (matches Oracle sample data farm_id 1 and 2)
      ============================================================ */

   db.crop_details.insertMany([
      {
         farm_id: 1,
         crop_name: "Tomato",
         variety: "Roma",
         planted_date: new Date("2026-05-01"),
         expected_harvest: new Date("2026-08-01"),
         status: "growing"
      },
      {
         farm_id: 2,
         crop_name: "Carrot",
         variety: "Nantes",
         planted_date: new Date("2026-04-15"),
         expected_harvest: new Date("2026-07-15"),
         status: "growing"
      }
   ]);

   db.visit_reports.insertMany([
      {
         visit_id: 1,
         officer_id: 1,
         farm_id: 1,
         notes: "Crops healthy, minor pest issue on leaves",
         photos: ["visit1_photo1.jpg"],
         recommendations: "Apply organic pesticide within a week",
         created_at: new Date()
      },
      {
         visit_id: 2,
         officer_id: 1,
         farm_id: 2,
         notes: "Good soil condition, irrigation adequate",
         photos: [],
         recommendations: "Continue current watering schedule",
         created_at: new Date()
      }
   ]);

   db.disease_reports.insertMany([
      {
         farm_id: 1,
         farmer_id: 1,
         officer_id: 1,
         crop_name: "Tomato",
         disease_name: "Leaf blight",
         description: "Brown spots spreading on lower leaves",
         reported_date: new Date("2026-06-10"),
         severity: "medium",
         status: "in_progress",
         followups: [
            {
               date: new Date("2026-06-15"),
               officer_id: 1,
               notes: "Treatment applied",
               status_update: "improving"
            }
         ]
      }
   ]);

   db.activity_logs.insertMany([
      {
         actor_id: 1,
         actor_type: "officer",
         action: "create",
         entity_type: "farm",
         entity_id: 1,
         description: "Farm ID 1 created for farmer ID 1",
         timestamp: new Date()
      },
      {
         actor_id: 1,
         actor_type: "officer",
         action: "create",
         entity_type: "visit_report",
         entity_id: 1,
         description: "Visit ID 1 recorded for farm ID 1",
         timestamp: new Date()
      }
   ]);

   /* ============================================================
      8. QUICK TEST QUERIES (run individually to verify)
      ============================================================ */
   // db.crop_details.find().pretty();
   // db.visit_reports.find().pretty();
   // db.disease_reports.find().pretty();
   // db.activity_logs.find().pretty();

   // Find all crops for farm_id 1
   // db.crop_details.find({ farm_id: 1 }).pretty();

   // Find all disease reports with followups
   // db.disease_reports.find({ "followups.0": { $exists: true } }).pretty();

   print("AgriScout MongoDB setup complete: 4 collections created with validation + sample data.");

   // See everything in a collection
   // db.crop_details.find().pretty()
