"use strict";

/* ================= helpers ================= */

const PALETTE = ["#4f46e5", "#0d9488", "#d97706", "#dc2626", "#7c3aed", "#0284c7", "#db2777", "#65a30d", "#ea580c", "#475569"];
const OPTIONS_KEY = "trivia-game-options-v1";

const $ = (id) => document.getElementById(id);

function esc(s) {
  return String(s).replace(/[&<>"']/g, (c) => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
  })[c]);
}

function shuffle(arr) {
  const a = arr.slice();
  for (let i = a.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [a[i], a[j]] = [a[j], a[i]];
  }
  return a;
}

function catColor(i) { return PALETTE[i % PALETTE.length]; }

async function api(action, { method = "GET", body = undefined } = {}) {
  const res = await fetch("api.php?action=" + encodeURIComponent(action), {
    method,
    headers: body !== undefined ? { "Content-Type": "application/json" } : undefined,
    body: body !== undefined ? JSON.stringify(body) : undefined,
    credentials: "same-origin"
  });
  let data = {};
  try { data = await res.json(); } catch (e) { /* leeg of ongeldig antwoord */ }
  if (!res.ok) {
    throw new Error(data.error || "Serverfout (" + res.status + ")");
  }
  return data;
}

/* ================= state ================= */

let players = [];       // { id, name }
let categories = [];    // van server: { id, name, question_count }
let selectedCatIds = new Set();
let game = null;        // serverrespons van start_game

function loadOptions() {
  try {
    const raw = localStorage.getItem(OPTIONS_KEY);
    if (!raw) return;
    const data = JSON.parse(raw);
    if (Array.isArray(data.players)) {
      players = data.players
        .filter((n) => typeof n === "string" && n.trim() !== "")
        .slice(0, 8)
        .map((name) => ({ id: "p-" + Math.random().toString(36).slice(2), name }));
    }
    if (typeof data.targetPoints === "number") $("target-points").value = String(data.targetPoints);
    if (typeof data.questionsPerCategory === "number") $("questions-per-cat").value = String(data.questionsPerCategory);
    if (Array.isArray(data.selectedCatIds)) selectedCatIds = new Set(data.selectedCatIds);
  } catch (e) { /* beschadigde opslag: met lege beginstand starten */ }
}

function saveOptions() {
  try {
    localStorage.setItem(OPTIONS_KEY, JSON.stringify({
      players: players.map((p) => p.name),
      targetPoints: Number($("target-points").value) || 10,
      questionsPerCategory: Number($("questions-per-cat").value) || 10,
      selectedCatIds: [...selectedCatIds]
    }));
  } catch (e) { /* privémodus: gewoon verder zonder opslag */ }
}

/* ================= schermen ================= */

function showScreen(id) {
  ["screen-setup", "screen-game", "screen-winner"].forEach((s) =>
    $(s).classList.toggle("hidden", s !== id)
  );
}

let setupErrorTimer = null;
function flashSetupError(msg) {
  const el = $("setup-error");
  el.textContent = msg;
  el.classList.remove("hidden");
  clearTimeout(setupErrorTimer);
  setupErrorTimer = setTimeout(() => el.classList.add("hidden"), 6000);
}
function clearSetupError() { $("setup-error").classList.add("hidden"); }

/* ================= spelers ================= */

$("form-player").addEventListener("submit", (e) => {
  e.preventDefault();
  const input = $("player-name");
  const name = input.value.trim();
  if (!name) return;
  if (players.length >= 8) { flashSetupError("Maximaal 8 spelers."); return; }
  if (players.some((p) => p.name.toLowerCase() === name.toLowerCase())) {
    flashSetupError("Deze naam bestaat al."); return;
  }
  players.push({ id: "p-" + Math.random().toString(36).slice(2), name });
  input.value = "";
  clearSetupError();
  renderPlayers();
  saveOptions();
});

function renderPlayers() {
  $("player-list").innerHTML = players.map((p, i) => `
    <span class="chip" style="background:${catColor(i)}">${esc(p.name)}
      <button type="button" data-remove-player="${p.id}" title="Verwijderen" aria-label="Speler ${esc(p.name)} verwijderen">✕</button>
    </span>`).join("");
}

$("player-list").addEventListener("click", (e) => {
  const btn = e.target.closest("[data-remove-player]");
  if (!btn) return;
  players = players.filter((p) => p.id !== btn.dataset.removePlayer);
  renderPlayers();
  saveOptions();
});

/* ================= kennisgebieden (uit database) ================= */

async function loadCategories() {
  try {
    const data = await api("categories");
    categories = data.categories || [];
  } catch (e) {
    categories = [];
    flashSetupError("Kennisgebieden konden niet geladen worden: " + e.message);
  }
  const valid = new Set(categories.filter((c) => c.question_count > 0).map((c) => c.id));
  selectedCatIds = new Set([...selectedCatIds].filter((id) => valid.has(id)));
  renderCategories();
}

function renderCategories() {
  const list = $("category-list");
  if (!categories.length) {
    list.innerHTML = '<span class="text-muted small">Nog geen kennisgebieden — voeg ze toe via de admin-omgeving.</span>';
    return;
  }
  list.innerHTML = categories.map((c, i) => {
    const empty = c.question_count === 0;
    const selected = selectedCatIds.has(c.id);
    return `
      <span class="chip selectable ${selected ? "selected" : ""} ${empty ? "disabled" : ""}"
            style="background:${catColor(i)}" data-cat-id="${c.id}" role="button"
            tabindex="${empty ? -1 : 0}" aria-pressed="${selected}">
        ${esc(c.name)} <span class="count">(${c.question_count} vragen)</span>
      </span>`;
  }).join("");
}

$("category-list").addEventListener("click", (e) => {
  const chip = e.target.closest("[data-cat-id]");
  if (!chip || chip.classList.contains("disabled")) return;
  const id = Number(chip.dataset.catId);
  if (selectedCatIds.has(id)) selectedCatIds.delete(id);
  else selectedCatIds.add(id);
  renderCategories();
  saveOptions();
});

/* ================= spel starten ================= */

$("btn-start").addEventListener("click", startGame);

async function startGame() {
  if (players.length < 2) { flashSetupError("Voeg minimaal 2 spelers toe."); return; }
  if (selectedCatIds.size < 1) { flashSetupError("Kies ten minste één kennisgebied."); return; }

  const btn = $("btn-start");
  btn.disabled = true;
  try {
    const data = await api("start_game", {
      method: "POST",
      body: {
        players: players.map((p) => p.name),
        targetPoints: Number($("target-points").value) || 10,
        questionsPerCategory: Math.min(100, Math.max(1, Number($("questions-per-cat").value) || 10)),
        categoryIds: [...selectedCatIds]
      }
    });
    clearSetupError();
    saveOptions();
    game = {
      ...data,
      players: data.players.map((name) => ({ name, score: 0 })),
      turnIndex: 0,
      round: 1,
      pools: {},
      lastQ: {},
      catMap: {}
    };
    game.categories.forEach((c, i) => {
      game.catMap[c.id] = { data: c, colorIndex: i };
    });
    showScreen("screen-game");
    renderGameTurn();
  } catch (e) {
    flashSetupError("Spel starten mislukt: " + e.message);
  } finally {
    btn.disabled = false;
  }
}

/* ================= spelverloop ================= */

function targetPoints() { return game ? game.targetPoints : 10; }

function nextQuestion(catData) {
  let pool = game.pools[catData.data.id];
  if (!pool || pool.length === 0) {
    pool = shuffle(catData.data.questions.map((q) => q.id));
    if (pool.length > 1 && pool[0] === game.lastQ[catData.data.id]) {
      [pool[0], pool[1]] = [pool[1], pool[0]];
    }
    game.pools[catData.data.id] = pool;
  }
  const id = game.pools[catData.data.id].shift();
  game.lastQ[catData.data.id] = id;
  return catData.data.questions.find((q) => q.id === id);
}

function renderScoreboard() {
  $("scoreboard").innerHTML = game.players.map((p, i) => `
    <span class="badge rounded-pill fs-6 fw-semibold py-2 px-3 ${i === game.turnIndex ? "border border-2 border-dark-subtle" : ""}"
          style="background:${catColor(i)}">
      ${esc(p.name)}: ${p.score}
    </span>`).join("");
}

function renderGameTurn() {
  const player = game.players[game.turnIndex];
  game.current = null;

  renderScoreboard();
  $("turn-banner").textContent = `Beurt ${game.round} · ${player.name} is aan de beurt — kies een kennisgebied`;
  $("pick-title").textContent = `${player.name}, kies je kennisgebied:`;

  $("pick-grid").innerHTML = game.categories.map((c) => {
    const over = c.questions.length;
    return `<div class="col-12 col-sm-6">
      <button class="btn text-white text-start w-100 py-3" style="background:${catColor(game.catMap[c.id].colorIndex)}" data-pick-cat="${c.id}">
        <span class="fw-bold">${esc(c.name)}</span>
        <small class="d-block" style="opacity:.85">${over} vraag${over === 1 ? "" : "ten"}</small>
      </button>
    </div>`;
  }).join("");

  $("category-picker").classList.remove("hidden");
  $("question-card").classList.add("hidden");
}

$("pick-grid").addEventListener("click", (e) => {
  const btn = e.target.closest("[data-pick-cat]");
  if (!btn || !game || game.current) return;
  const catData = game.catMap[btn.dataset.pickCat];
  if (!catData) return;

  const question = nextQuestion(catData);
  game.current = { catData, question, answered: false };

  $("question-category").textContent = catData.data.name;
  $("question-category").style.background = catColor(catData.colorIndex);
  $("question-text").textContent = question.text;

  const labels = ["A", "B", "C", "D"];
  $("answer-buttons").innerHTML = question.options.map((opt, i) =>
    `<button class="answer-btn btn btn-outline-primary text-start" data-answer="${i}">${labels[i]}. ${esc(opt)}</button>`).join("");

  $("question-feedback").classList.add("hidden");
  $("question-explanation").classList.add("hidden");
  $("btn-next").classList.add("hidden");
  $("category-picker").classList.add("hidden");
  $("question-card").classList.remove("hidden");
});

$("answer-buttons").addEventListener("click", async (e) => {
  const btn = e.target.closest("[data-answer]");
  if (!btn || !game || !game.current || game.current.answered) return;

  const chosen = Number(btn.dataset.answer);
  const q = game.current.question;
  const player = game.players[game.turnIndex];
  const fb = $("question-feedback");

  document.querySelectorAll(".answer-btn").forEach((b) => { b.disabled = true; });

  let data;
  try {
    data = await api("answer", {
      method: "POST",
      body: { gameId: game.gameId, questionId: q.id, answer: chosen }
    });
  } catch (err) {
    document.querySelectorAll(".answer-btn").forEach((b) => { b.disabled = false; });
    fb.textContent = "Verbinding met de server mislukt: " + err.message;
    fb.className = "alert alert-danger";
    fb.classList.remove("hidden");
    return;
  }

  game.current.answered = true;

  const exp = $("question-explanation");
  if (data.explanation) {
    exp.textContent = "💡 " + data.explanation;
    exp.classList.remove("hidden");
  } else {
    exp.classList.add("hidden");
  }
  document.querySelectorAll(".answer-btn").forEach((b) => {
    const idx = Number(b.dataset.answer);
    b.classList.remove("btn-outline-primary");
    if (idx === data.correctIndex) b.classList.add("btn-success", "text-white");
    else if (idx === chosen) b.classList.add("btn-danger", "text-white");
  });

  if (data.correct) {
    player.score++;
    fb.textContent = `✅ Goed, ${player.name}! +1 punt (${player.score}/${targetPoints()})`;
    fb.className = "alert alert-success";
  } else {
    fb.textContent = `❌ Fout. Het juiste antwoord was: ${q.options[data.correctIndex]}`;
    fb.className = "alert alert-danger";
  }
  fb.classList.remove("hidden");

  const winner = game.players.find((p) => p.score >= targetPoints());
  $("btn-next").textContent = winner ? "Bekijk de winnaar 🏆" : "Volgende beurt ▶";
  $("btn-next").classList.remove("hidden");
  renderScoreboard();
});

$("btn-next").addEventListener("click", () => {
  if (!game) return;
  const winner = game.players.find((p) => p.score >= targetPoints());
  if (winner) {
    showWinner(winner);
    return;
  }
  game.turnIndex = (game.turnIndex + 1) % game.players.length;
  if (game.turnIndex === 0) game.round++;
  renderGameTurn();
});

/* ================= winnaar ================= */

function showWinner(winner) {
  $("winner-name").textContent = `${winner.name} wint! 🎉`;
  $("winner-sub").textContent = `Eerste bij ${targetPoints()} punten.`;

  const ranked = game.players.slice().sort((a, b) => b.score - a.score);
  const top = ranked[0].score;
  $("final-scores").innerHTML = ranked.map((p, i) => `
    <li class="list-group-item d-flex justify-content-between align-items-center ${p.score === top ? "list-group-item-success fw-bold" : ""}">
      <span>${i === 0 ? "🥇" : i === 1 ? "🥈" : i === 2 ? "🥉" : "•"} ${esc(p.name)}</span>
      <span>${p.score} punt${p.score === 1 ? "" : "en"}</span>
    </li>`).join("");

  showScreen("screen-winner");
}

$("btn-rematch").addEventListener("click", () => {
  startGame();
});

$("btn-back-setup").addEventListener("click", () => {
  game = null;
  showScreen("screen-setup");
  loadCategories();
});

$("btn-to-setup").addEventListener("click", () => {
  game = null;
  showScreen("screen-setup");
  loadCategories();
});

/* ================= init ================= */

loadOptions();
renderPlayers();
loadCategories();
