# Agri Scout — Frontend

Plain HTML/CSS/JS, no build step. One generic table+form renderer
drives every entity (Farmers, Farms, Officers, Visits, Customers,
Orders from Oracle; Crop Details & Visit Reports from MongoDB).

## Files
```
frontend/
├── index.html      -> page shell (sidebar + content area + modal)
├── css/style.css    -> ledger / seed-packet visual style
└── js/app.js         -> ENTITIES config + fetch calls to your PHP API
```

## Before running

1. Open `js/app.js` and check the very top:
   ```javascript
   const API_BASE = "http://localhost:8000/api";
   ```
   Change this if your PHP backend runs somewhere else.

2. Make sure your PHP backend is running (from the `backend/` folder):
   ```bash
   php -S localhost:8000 -t backend
   ```

3. Your backend currently has `farmers.php`, `crop_details.php`, and
   `farm_full_details.php` built. The frontend also expects:
   `farms.php`, `officers.php`, `visits.php`, `customers.php`,
   `orders.php`, `visit_reports.php` — build these next using the
   same pattern as `farmers.php` / `crop_details.php` (I can write
   these for you on request). Until then, those tabs will show a
   "Could not load data" message — that's expected, not a bug.

## Running the frontend

Just open `index.html` in a browser, or serve it so relative paths
behave consistently:
```bash
php -S localhost:5500 -t frontend
```
Then visit `http://localhost:5500`.

## How it works

- `ENTITIES` in `app.js` is a config object: one entry per table/collection,
  describing its API endpoint, table columns, and the form fields for
  add/edit. Adding a new entity to the sidebar is just adding one more
  config block — no new rendering code needed.
- Every API call expects the same JSON shape your backend already returns:
  `{ success: true/false, message: "...", data: [...] }`
- The sidebar dot at the bottom pings `/farmers.php` on load to confirm
  the backend is reachable (green = connected, red = unreachable —
  check your PHP server is running and CORS headers are enabled,
  which `includes/response.php` already sets).
- Add/Edit uses one shared modal; Delete asks for confirmation first.
