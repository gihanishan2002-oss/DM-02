/* ============================================================
   AGRI SCOUT — Frontend logic
   Talks to the PHP backend (api/*.php), which in turn talks
   to Oracle (via OCI8 + PL/SQL packages) and MongoDB.

   Every backend endpoint returns the same shape:
     { success: true/false, message: "...", data: [...] }
   so one generic renderer handles every entity below.
   ============================================================ */

// ---- EDIT THIS to match where your PHP backend is running ----
const API_BASE = "http://localhost:8000/api";

/* ============================================================
   ENTITY CONFIG
   Each entry describes: endpoint, table columns, and the
   fields shown in the Add/Edit modal form.
   ============================================================ */
const ENTITIES = {

  farmers: {
    title: "Farmers", eyebrow: "Ledger entry 01", endpoint: "farmers.php",
    idField: "farmer_id",
    columns: [
      { key: "farmer_id", label: "ID" },
      { key: "name", label: "Name" },
      { key: "nic", label: "NIC" },
      { key: "phone", label: "Phone" },
      { key: "address", label: "Address" },
    ],
    fields: [
      { key: "name", label: "Full name", type: "text", required: true },
      { key: "nic", label: "NIC number", type: "text", required: true },
      { key: "phone", label: "Phone", type: "text", required: true },
      { key: "address", label: "Address", type: "text" },
    ],
  },

  farms: {
    title: "Farms", eyebrow: "Ledger entry 02", endpoint: "farms.php",
    idField: "farm_id",
    columns: [
      { key: "farm_id", label: "ID" },
      { key: "farmer_id", label: "Farmer ID" },
      { key: "location", label: "Location" },
      { key: "farm_size", label: "Size (acres)" },
    ],
    fields: [
      { key: "farmer_id", label: "Farmer ID", type: "number", required: true },
      { key: "location", label: "Location", type: "text", required: true },
      { key: "farm_size", label: "Size (acres)", type: "number", step: "0.1", required: true },
    ],
  },

  officers: {
    title: "Field Officers", eyebrow: "Ledger entry 03", endpoint: "officers.php",
    idField: "officer_id",
    columns: [
      { key: "officer_id", label: "ID" },
      { key: "name", label: "Name" },
      { key: "region", label: "Region" },
      { key: "phone", label: "Phone" },
    ],
    fields: [
      { key: "name", label: "Full name", type: "text", required: true },
      { key: "region", label: "Region", type: "text", required: true },
      { key: "phone", label: "Phone", type: "text", required: true },
    ],
  },

  visits: {
    title: "Field Officer Visits", eyebrow: "Ledger entry 04", endpoint: "visits.php",
    idField: "visit_id",
    columns: [
      { key: "visit_id", label: "ID" },
      { key: "officer_id", label: "Officer ID" },
      { key: "farm_id", label: "Farm ID" },
      { key: "visit_date", label: "Date" },
    ],
    fields: [
      { key: "officer_id", label: "Officer ID", type: "number", required: true },
      { key: "farm_id", label: "Farm ID", type: "number", required: true },
      { key: "visit_date", label: "Visit date", type: "date" },
    ],
  },

  customers: {
    title: "Customers", eyebrow: "Ledger entry 05", endpoint: "customers.php",
    idField: "customer_id",
    columns: [
      { key: "customer_id", label: "ID" },
      { key: "name", label: "Name" },
      { key: "contact", label: "Contact" },
      { key: "address", label: "Address" },
    ],
    fields: [
      { key: "name", label: "Full name", type: "text", required: true },
      { key: "contact", label: "Contact", type: "text", required: true },
      { key: "address", label: "Address", type: "text" },
    ],
  },

  orders: {
    title: "Customer Orders", eyebrow: "Ledger entry 06", endpoint: "orders.php",
    idField: "order_id",
    columns: [
      { key: "order_id", label: "ID" },
      { key: "customer_id", label: "Customer ID" },
      { key: "farm_id", label: "Farm ID" },
      { key: "crop_name", label: "Crop" },
      { key: "quantity", label: "Qty" },
      { key: "status", label: "Status", tag: true },
    ],
    fields: [
      { key: "customer_id", label: "Customer ID", type: "number", required: true },
      { key: "farm_id", label: "Farm ID", type: "number", required: true },
      { key: "crop_name", label: "Crop name", type: "text", required: true },
      { key: "quantity", label: "Quantity", type: "number", step: "0.1", required: true },
      { key: "status", label: "Status", type: "select",
        options: ["PENDING", "CONFIRMED", "DELIVERED", "CANCELLED"] },
    ],
  },

  crops: {
    title: "Crop Details", eyebrow: "Mongo collection", endpoint: "crop_details.php",
    idField: "_id", mongo: true,
    columns: [
      { key: "farm_id", label: "Farm ID" },
      { key: "crop_name", label: "Crop" },
      { key: "variety", label: "Variety" },
      { key: "planted_date", label: "Planted" },
      { key: "status", label: "Status", tag: true },
    ],
    fields: [
      { key: "farm_id", label: "Farm ID", type: "number", required: true },
      { key: "crop_name", label: "Crop name", type: "text", required: true },
      { key: "variety", label: "Variety", type: "text" },
      { key: "planted_date", label: "Planted date", type: "date" },
      { key: "expected_harvest", label: "Expected harvest", type: "date" },
      { key: "status", label: "Status", type: "select",
        options: ["planned", "growing", "harvested", "failed"] },
    ],
  },

  visitReports: {
    title: "Visit Reports", eyebrow: "Mongo collection", endpoint: "visit_reports.php",
    idField: "_id", mongo: true,
    columns: [
      { key: "visit_id", label: "Visit ID" },
      { key: "officer_id", label: "Officer ID" },
      { key: "farm_id", label: "Farm ID" },
      { key: "notes", label: "Notes" },
      { key: "recommendations", label: "Recommendations" },
    ],
    fields: [
      { key: "visit_id", label: "Visit ID", type: "number", required: true },
      { key: "officer_id", label: "Officer ID", type: "number", required: true },
      { key: "farm_id", label: "Farm ID", type: "number", required: true },
      { key: "notes", label: "Notes", type: "textarea" },
      { key: "recommendations", label: "Recommendations", type: "textarea" },
    ],
  },

  diseaseReports: {
    title: "Disease Reports", eyebrow: "Mongo collection", endpoint: "disease_reports.php",
    idField: "_id", mongo: true,
    columns: [
      { key: "farm_id", label: "Farm ID" },
      { key: "crop_name", label: "Crop" },
      { key: "disease_name", label: "Disease" },
      { key: "severity", label: "Severity", tag: true },
      { key: "status", label: "Status", tag: true },
    ],
    fields: [
      { key: "farm_id", label: "Farm ID", type: "number", required: true },
      { key: "farmer_id", label: "Farmer ID", type: "number" },
      { key: "officer_id", label: "Officer ID", type: "number" },
      { key: "crop_name", label: "Crop name", type: "text", required: true },
      { key: "disease_name", label: "Disease name", type: "text", required: true },
      { key: "description", label: "Description", type: "textarea" },
      { key: "severity", label: "Severity", type: "select", options: ["low", "medium", "high"] },
      { key: "status", label: "Status", type: "select", options: ["open", "in_progress", "resolved"] },
    ],
  },

  activityLogs: {
    title: "Activity Log", eyebrow: "Mongo collection", endpoint: "activity_logs.php",
    idField: "_id", mongo: true, readOnly: true,
    columns: [
      { key: "timestamp", label: "Time" },
      { key: "actor_type", label: "Actor" },
      { key: "action", label: "Action", tag: true },
      { key: "entity_type", label: "Entity" },
      { key: "description", label: "Description" },
    ],
    fields: [],
  },
};

/* ============================================================
   STATE
   ============================================================ */
let currentView = "dashboard";
let editingId = null;

/* ============================================================
   INIT
   ============================================================ */
document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".nav-item").forEach(btn => {
    btn.addEventListener("click", () => switchView(btn.dataset.view));
  });

  document.getElementById("modalClose").addEventListener("click", closeModal);
  document.getElementById("modalBackdrop").addEventListener("click", (e) => {
    if (e.target.id === "modalBackdrop") closeModal();
  });
  document.getElementById("addBtn").addEventListener("click", () => openModal(null));

  checkConnection();
  renderDashboard();
});

/* ============================================================
   CONNECTION CHECK (pings the farmers endpoint)
   ============================================================ */
async function checkConnection() {
  const dot = document.getElementById("connStatus");
  const label = document.getElementById("connLabel");
  try {
    const res = await fetch(`${API_BASE}/farmers.php`);
    if (res.ok) {
      dot.className = "status-dot ok";
      label.textContent = "Connected to backend";
    } else {
      throw new Error("Bad response");
    }
  } catch (err) {
    dot.className = "status-dot err";
    label.textContent = "Backend unreachable";
  }
}

/* ============================================================
   VIEW SWITCHING
   ============================================================ */
function switchView(view) {
  currentView = view;
  document.querySelectorAll(".nav-item").forEach(b => {
    b.classList.toggle("active", b.dataset.view === view);
  });

  const addBtn = document.getElementById("addBtn");

  if (view === "dashboard") {
    document.getElementById("viewEyebrow").textContent = "Overview";
    document.getElementById("viewTitle").textContent = "Overview";
    addBtn.style.display = "none";
    renderDashboard();
    return;
  }

  const cfg = ENTITIES[view];
  document.getElementById("viewEyebrow").textContent = cfg.eyebrow;
  document.getElementById("viewTitle").textContent = cfg.title;
  addBtn.style.display = cfg.readOnly ? "none" : "inline-block";
  renderTable(view);
}

/* ============================================================
   DASHBOARD
   ============================================================ */
async function renderDashboard() {
  const content = document.getElementById("content");
  content.innerHTML = `
    <div class="stat-grid" id="statGrid">
      ${["farmers","farms","officers","visits","customers","orders","crops","visitReports","diseaseReports","activityLogs"]
        .map(k => `
          <div class="stat-card">
            <div class="stat-num" id="stat-${k}">—</div>
            <div class="stat-label">${ENTITIES[k].title}</div>
          </div>`).join("")}
    </div>
    <p class="dashboard-note">
      This ledger tracks farmers, farms, officers and orders in Oracle,
      and crop details plus field visit reports in MongoDB — linked by
      shared IDs like <code>farm_id</code> across both databases.
    </p>
  `;

  for (const key of Object.keys(ENTITIES)) {
    try {
      const res = await fetch(`${API_BASE}/${ENTITIES[key].endpoint}`);
      const json = await res.json();
      const el = document.getElementById(`stat-${key}`);
      if (el) el.textContent = json.success ? json.data.length : "–";
    } catch (err) {
      const el = document.getElementById(`stat-${key}`);
      if (el) el.textContent = "–";
    }
  }
}

/* ============================================================
   TABLE RENDER (generic, driven by ENTITIES config)
   ============================================================ */
async function renderTable(view) {
  const cfg = ENTITIES[view];
  const content = document.getElementById("content");

  content.innerHTML = `
    <table class="ledger">
      <thead>
        <tr>
          <th class="row-index">#</th>
          ${cfg.columns.map(c => `<th>${c.label}</th>`).join("")}
          ${cfg.readOnly ? "" : "<th>Actions</th>"}
        </tr>
      </thead>
      <tbody id="tableBody">
        <tr class="loading-row"><td colspan="${cfg.columns.length + (cfg.readOnly ? 1 : 2)}">Loading records…</td></tr>
      </tbody>
    </table>
  `;

  try {
    const res = await fetch(`${API_BASE}/${cfg.endpoint}`);
    const json = await res.json();

    if (!json.success) throw new Error(json.error || "Failed to load");

    const rows = json.data || [];
    const tbody = document.getElementById("tableBody");

    if (rows.length === 0) {
      tbody.innerHTML = `
        <tr><td colspan="${cfg.columns.length + (cfg.readOnly ? 1 : 2)}">
          <div class="empty-state">
            <span class="empty-mark">✦</span>
            No entries yet. Add the first one.
          </div>
        </td></tr>`;
      return;
    }

    tbody.innerHTML = rows.map((row, i) => `
      <tr>
        <td class="row-index">${String(i + 1).padStart(2, "0")}</td>
        ${cfg.columns.map(c => `
          <td>${c.tag ? renderTag(row[c.key]) : escapeHtml(row[c.key] ?? "—")}</td>
        `).join("")}
        ${cfg.readOnly ? "" : `
        <td class="actions">
          <button onclick='openModal(${JSON.stringify(JSON.stringify(row))})'>Edit</button>
          <button onclick="deleteRecord('${view}', '${row[cfg.idField]}')">Delete</button>
        </td>`}
      </tr>
    `).join("");

  } catch (err) {
    document.getElementById("tableBody").innerHTML = `
      <tr><td colspan="${cfg.columns.length + (cfg.readOnly ? 1 : 2)}">
        <div class="empty-state">
          <span class="empty-mark">!</span>
          Could not load data: ${escapeHtml(err.message)}
        </div>
      </td></tr>`;
  }
}

function renderTag(value) {
  if (!value) return "—";
  const cls = String(value).toLowerCase();
  return `<span class="tag ${cls}">${escapeHtml(value)}</span>`;
}

function escapeHtml(str) {
  return String(str).replace(/[&<>"']/g, m => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;"
  }[m]));
}

/* ============================================================
   MODAL (Add / Edit)
   ============================================================ */
function openModal(rowJson) {
  const cfg = ENTITIES[currentView];
  if (!cfg) return;

  const row = rowJson ? JSON.parse(rowJson) : null;
  editingId = row ? row[cfg.idField] : null;

  document.getElementById("modalTitle").textContent =
    row ? `Edit ${cfg.title.slice(0, -1)}` : `New ${cfg.title.slice(0, -1)}`;

  const form = document.getElementById("modalForm");
  form.innerHTML = cfg.fields.map(f => {
    const value = row ? (row[f.key] ?? "") : "";
    if (f.type === "select") {
      return `
        <div class="field">
          <label>${f.label}</label>
          <select name="${f.key}" ${f.required ? "required" : ""}>
            ${f.options.map(o => `<option value="${o}" ${value === o ? "selected" : ""}>${o}</option>`).join("")}
          </select>
        </div>`;
    }
    if (f.type === "textarea") {
      return `
        <div class="field">
          <label>${f.label}</label>
          <textarea name="${f.key}" ${f.required ? "required" : ""}>${escapeHtml(value)}</textarea>
        </div>`;
    }
    return `
      <div class="field">
        <label>${f.label}</label>
        <input type="${f.type}" name="${f.key}" value="${escapeHtml(value)}"
               ${f.step ? `step="${f.step}"` : ""} ${f.required ? "required" : ""}>
      </div>`;
  }).join("") + `<button type="submit" class="modal-submit">${row ? "Save changes" : "Add entry"}</button>`;

  form.onsubmit = (e) => {
    e.preventDefault();
    submitForm(cfg, row);
  };

  document.getElementById("modalBackdrop").classList.add("open");
}

function closeModal() {
  document.getElementById("modalBackdrop").classList.remove("open");
  editingId = null;
}

async function submitForm(cfg, existingRow) {
  const form = document.getElementById("modalForm");
  const formData = new FormData(form);
  const payload = {};
  cfg.fields.forEach(f => { payload[f.key] = formData.get(f.key); });

  const isEdit = !!existingRow;
  if (isEdit) payload[cfg.idField] = existingRow[cfg.idField];

  try {
    const res = await fetch(`${API_BASE}/${cfg.endpoint}`, {
      method: isEdit ? "PUT" : "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });
    const json = await res.json();

    if (!json.success) throw new Error(json.error || "Request failed");

    showToast(json.message || "Saved successfully");
    closeModal();
    renderTable(currentView);
  } catch (err) {
    showToast(err.message, true);
  }
}

/* ============================================================
   DELETE
   ============================================================ */
async function deleteRecord(view, id) {
  const cfg = ENTITIES[view];
  if (!confirm("Delete this record? This cannot be undone.")) return;

  try {
    const res = await fetch(`${API_BASE}/${cfg.endpoint}?id=${encodeURIComponent(id)}`, {
      method: "DELETE",
    });
    const json = await res.json();

    if (!json.success) throw new Error(json.error || "Delete failed");

    showToast(json.message || "Deleted");
    renderTable(view);
  } catch (err) {
    showToast(err.message, true);
  }
}

/* ============================================================
   TOAST
   ============================================================ */
function showToast(msg, isError = false) {
  const toast = document.getElementById("toast");
  toast.textContent = msg;
  toast.className = "toast show" + (isError ? " error" : "");
  setTimeout(() => { toast.className = "toast"; }, 3200);
}
