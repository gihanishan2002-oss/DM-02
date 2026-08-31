# Agri Scout - Backend (PHP)

## Folder structure
```
backend/
├── config/
│   ├── db_oracle.php     -> Oracle connection (edit credentials here)
│   └── db_mongo.php      -> MongoDB connection (edit URI here)
├── includes/
│   └── response.php      -> shared JSON response helpers
├── api/
│   ├── farmers.php        -> Oracle CRUD (template to copy for farms/officers/customers/orders)
│   ├── crop_details.php   -> MongoDB CRUD (template to copy for visit_reports/disease_reports/activity_logs)
│   └── farm_full_details.php -> merged endpoint (Oracle + MongoDB together)
└── vendor/                -> created by Composer (MongoDB library)
```

## Setup steps

### 1. Install PHP extensions
- **OCI8** (for Oracle) — needs Oracle Instant Client installed, then enable
  `extension=oci8_19` (version depends on client) in `php.ini`
- **MongoDB extension** — install via PECL: `pecl install mongodb`, then add
  `extension=mongodb` to `php.ini`

### 2. Install MongoDB PHP library
From the `backend/` folder:
```bash
composer require mongodb/mongodb
```
This creates the `vendor/` folder that `db_mongo.php` requires.

### 3. Edit connection details
- `config/db_oracle.php` — set `ORACLE_USER`, `ORACLE_PASS`, `ORACLE_CONN_STR`
- `config/db_mongo.php` — set `MONGO_URI` (local: `mongodb://localhost:27017`)

### 4. Run a local PHP server for testing
```bash
php -S localhost:8000 -t backend
```

### 5. Test each endpoint directly in browser or Postman before connecting frontend
- `GET  http://localhost:8000/api/farmers.php`
- `POST http://localhost:8000/api/farmers.php` (with JSON body: name, nic, phone, address)
- `GET  http://localhost:8000/api/crop_details.php?farm_id=1`
- `GET  http://localhost:8000/api/farm_full_details.php?farm_id=1`

## How the frontend will call these (example)
```javascript
fetch('http://localhost:8000/api/farmers.php')
  .then(res => res.json())
  .then(result => {
    if (result.success) {
      console.log(result.data); // array of farmers
    }
  });

// Adding a farmer
fetch('http://localhost:8000/api/farmers.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    name: 'Sunil Perera',
    nic: '199012345V',
    phone: '0771234567',
    address: 'Kandy'
  })
})
.then(res => res.json())
.then(result => console.log(result));
```

## Next files to build (same pattern as farmers.php / crop_details.php)
**Oracle-backed (copy farmers.php pattern):**
- `api/farms.php` -> calls `farm_pkg`
- `api/officers.php` + `api/visits.php` -> calls `officer_pkg`
- `api/customers.php` + `api/orders.php` -> calls `order_pkg`

**MongoDB-backed (copy crop_details.php pattern):**
- `api/visit_reports.php`
- `api/disease_reports.php`
- `api/activity_logs.php`

Every response follows the same JSON shape:
```json
{ "success": true, "message": "...", "data": [...] }
```
so your frontend JS can handle all API calls the same way.
