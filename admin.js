"use strict";

/* ================= helpers ================= */

const $ = (id) => document.getElementById(id);

function esc(s) {
  return String(s).replace(/[&<>"']/g, (c) => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
  })[c]);
}

async function api(action, { method = "GET", body = undefined, query = {} } = {}) {
  const params = new URLSearchParams({ action, ...query });
  const res = await fetch("api.php?" + params.toString(), {
    method,
    headers: body !== undefined ? { "Content-Type": "application/json" } : undefined,
    body: body !== undefined ? JSON.stringify(body) : undefined,
    credentials: "same-origin"
  });
  let data = {};
  try { data = await res.json(); } catch (e) { /* leeg of ongeldig antwoord */ }
  if (!res.ok) {
    const err = new Error(data.error || "Serverfout (" + res.status + ")");
    err.status = res.status;
    throw err;
  }
  return data;
}

function flashError(id, msg) {
  const el = $(id);
  el.textContent = msg;
  el.classList.remove("hidden");
  setTimeout(() => el.classList.add("hidden"), 6000);
}

/* ================= state ================= */

let categories = [];
let selectedCategoryId = null;
let questions = [];
let editingQuestionId = null;

/* ================= inloggen ================= */

function showLogin() {
  $("view-login").classList.remove("hidden");
  $("view-panel").classList.add("hidden");
  $("admin-password").value = "";
  $("admin-password").focus();
}

function showPanel() {
  $("view-login").classList.add("hidden");
  $("view-panel").classList.remove("hidden");
  loadCategories();
}

$("form-login").addEventListener("submit", async (e) => {
  e.preventDefault();
  try {
    await api("admin_login", { method: "POST", body: { password: $("admin-password").value } });
    showPanel();
  } catch (err) {
    flashError("login-error", err.status === 401 ? "Onjuist wachtwoord." : err.message);
  }
});

$("btn-logout").addEventListener("click", async () => {
  try { await api("admin_logout", { method: "POST" }); } catch (e) { /* sessie gaat toch weg */ }
  showLogin();
});

/* ================= kennisgebieden ================= */

async function loadCategories() {
  try {
    const data = await api("admin_categories");
    categories = data.categories || [];
  } catch (err) {
    if (err.status === 401) { showLogin(); return; }
    flashError("cat-error", err.message);
    return;
  }
  if (selectedCategoryId && !categories.some((c) => c.id === selectedCategoryId)) {
    selectedCategoryId = null;
    questions = [];
  }
  renderCategories();
  renderQuestions();
}

function renderCategories() {
  const list = $("category-list");
  if (!categories.length) {
    list.innerHTML = '<li class="list-group-item text-muted small">Nog geen kennisgebieden — voeg de eerste toe.</li>';
    return;
  }
  list.innerHTML = categories.map((c) => `
    <li class="list-group-item d-flex align-items-center flex-wrap gap-2 ${c.id === selectedCategoryId ? "list-group-item-primary" : ""}">
      <span class="fw-bold flex-grow-1" role="button" tabindex="0" data-select-cat="${c.id}" title="Vragen beheren">${esc(c.name)}</span>
      <span class="badge ${c.active ? "text-bg-success" : "text-bg-secondary"}">${c.active ? "actief" : "inactief"}</span>
      <small class="text-muted">${c.question_count}/${c.total_questions} vragen</small>
      <span class="d-flex gap-1">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle-cat="${c.id}">${c.active ? "Deactiveer" : "Activeer"}</button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-rename-cat="${c.id}">Naam</button>
        <button type="button" class="btn btn-outline-danger btn-sm" data-delete-cat="${c.id}" title="Verwijdert ook alle vragen">✕</button>
      </span>
    </li>`).join("");
}

$("form-category").addEventListener("submit", async (e) => {
  e.preventDefault();
  const name = $("category-name").value.trim();
  if (!name) return;
  try {
    await api("admin_category_create", { method: "POST", body: { name } });
    $("category-name").value = "";
    await loadCategories();
  } catch (err) {
    if (err.status === 401) { showLogin(); return; }
    flashError("cat-error", err.message);
  }
});

$("category-list").addEventListener("click", async (e) => {
  const select = e.target.closest("[data-select-cat]");
  const toggle = e.target.closest("[data-toggle-cat]");
  const rename = e.target.closest("[data-rename-cat]");
  const del = e.target.closest("[data-delete-cat]");

  try {
    if (select) {
      selectedCategoryId = Number(select.dataset.selectCat);
      renderCategories();
      await loadQuestions();
    } else if (toggle) {
      const id = Number(toggle.dataset.toggleCat);
      const cat = categories.find((c) => c.id === id);
      await api("admin_category_update", { method: "POST", body: { id, active: cat && cat.active ? 0 : 1 } });
      await loadCategories();
    } else if (rename) {
      const id = Number(rename.dataset.renameCat);
      const cat = categories.find((c) => c.id === id);
      const name = prompt("Nieuwe naam:", cat ? cat.name : "");
      if (name && name.trim()) {
        await api("admin_category_update", { method: "POST", body: { id, name: name.trim() } });
        await loadCategories();
      }
    } else if (del) {
      const id = Number(del.dataset.deleteCat);
      const cat = categories.find((c) => c.id === id);
      const count = cat ? cat.total_questions : 0;
      if (confirm(`Kennisgebied “${cat ? cat.name : ""}” verwijderen${count ? ` inclusief ${count} vraag(vragen)` : ""}?`)) {
        await api("admin_category_delete", { method: "POST", body: { id } });
        if (selectedCategoryId === id) { selectedCategoryId = null; questions = []; }
        await loadCategories();
      }
    }
  } catch (err) {
    if (err.status === 401) { showLogin(); return; }
    flashError("cat-error", err.message);
  }
});

/* ================= vragen ================= */

async function loadQuestions() {
  if (!selectedCategoryId) {
    questions = [];
    renderQuestions();
    return;
  }
  try {
    const data = await api("admin_questions", { query: { category_id: String(selectedCategoryId) } });
    questions = data.questions || [];
  } catch (err) {
    if (err.status === 401) { showLogin(); return; }
    flashError("q-error", err.message);
  }
  renderQuestions();
}

function renderQuestions() {
  const cat = categories.find((c) => c.id === selectedCategoryId);
  const hasCat = Boolean(cat);

  $("questions-title").textContent = hasCat ? `Vragen — ${cat.name}` : "Vragen";
  $("questions-hint").textContent = hasCat
    ? "Voeg vragen toe of wijzig ze. Inactieve vragen worden niet gekozen in het spel."
    : "Selecteer links een kennisgebied.";
  $("form-question").classList.toggle("hidden", !hasCat);

  if (!hasCat) {
    $("question-list").innerHTML = "";
    return;
  }

  const list = $("question-list");
  if (!questions.length) {
    list.innerHTML = '<li class="list-group-item text-muted small">Nog geen vragen in dit kennisgebied.</li>';
    return;
  }
  list.innerHTML = questions.map((q) => `
    <li class="list-group-item d-flex align-items-center flex-wrap gap-2">
      <div class="flex-grow-1" style="min-width: 200px;">
        <div>${esc(q.text)}</div>
        <small class="text-muted">Juist: ${esc(q.options[q.correct])}</small>
        ${q.explanation ? `<small class="text-muted d-block text-truncate" style="max-width: 480px;">💡 ${esc(q.explanation)}</small>` : ""}
      </div>
      <span class="badge ${q.active ? "text-bg-success" : "text-bg-secondary"}">${q.active ? "actief" : "inactief"}</span>
      <span class="d-flex gap-1">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-edit-q="${q.id}">Wijzig</button>
        <button type="button" class="btn btn-outline-danger btn-sm" data-delete-q="${q.id}">✕</button>
      </span>
    </li>`).join("");
}

function resetQuestionForm() {
  editingQuestionId = null;
  $("q-text").value = "";
  [0, 1, 2, 3].forEach((i) => { $("q-opt" + i).value = ""; });
  $("q-explanation").value = "";
  document.querySelectorAll('input[name="q-correct"]').forEach((r) => { r.checked = false; });
  $("q-active").checked = true;
  $("qform-title").textContent = "Vraag toevoegen";
  $("btn-q-save").textContent = "Vraag toevoegen";
  $("btn-q-cancel").classList.add("hidden");
}

$("btn-q-cancel").addEventListener("click", resetQuestionForm);

$("form-question").addEventListener("submit", async (e) => {
  e.preventDefault();
  if (!selectedCategoryId) return;

  const text = $("q-text").value.trim();
  const options = [0, 1, 2, 3].map((i) => $("q-opt" + i).value.trim());
  const correctEl = document.querySelector('input[name="q-correct"]:checked');

  if (!text) { flashError("q-error", "Vul eerst de vraag in."); return; }
  if (options.some((o) => !o)) { flashError("q-error", "Vul alle vier de antwoorden in."); return; }
  if (!correctEl) { flashError("q-error", "Selecteer welk antwoord juist is."); return; }

  const payload = {
    text,
    options,
    correct: Number(correctEl.value),
    explanation: $("q-explanation").value.trim(),
    active: $("q-active").checked ? 1 : 0
  };

  try {
    if (editingQuestionId) {
      await api("admin_question_update", { method: "POST", body: { id: editingQuestionId, ...payload } });
    } else {
      await api("admin_question_create", { method: "POST", body: { categoryId: selectedCategoryId, ...payload } });
    }
    resetQuestionForm();
    await loadQuestions();
    await loadCategories();
  } catch (err) {
    if (err.status === 401) { showLogin(); return; }
    flashError("q-error", err.message);
  }
});

$("question-list").addEventListener("click", async (e) => {
  const edit = e.target.closest("[data-edit-q]");
  const del = e.target.closest("[data-delete-q]");

  try {
    if (edit) {
      const q = questions.find((x) => x.id === Number(edit.dataset.editQ));
      if (!q) return;
      editingQuestionId = q.id;
      $("q-text").value = q.text;
      q.options.forEach((opt, i) => { $("q-opt" + i).value = opt; });
      $("q-explanation").value = q.explanation || "";
      document.querySelectorAll('input[name="q-correct"]').forEach((r) => {
        r.checked = Number(r.value) === q.correct;
      });
      $("q-active").checked = q.active;
      $("qform-title").textContent = "Vraag wijzigen";
      $("btn-q-save").textContent = "Wijzigingen opslaan";
      $("btn-q-cancel").classList.remove("hidden");
      $("q-text").focus();
    } else if (del) {
      if (confirm("Deze vraag verwijderen?")) {
        await api("admin_question_delete", { method: "POST", body: { id: Number(del.dataset.deleteQ) } });
        if (editingQuestionId === Number(del.dataset.deleteQ)) resetQuestionForm();
        await loadQuestions();
        await loadCategories();
      }
    }
  } catch (err) {
    if (err.status === 401) { showLogin(); return; }
    flashError("q-error", err.message);
  }
});

/* ================= init ================= */

(async function init() {
  try {
    const data = await api("admin_session");
    if (data.admin) showPanel();
    else showLogin();
  } catch (e) {
    showLogin();
  }
})();
