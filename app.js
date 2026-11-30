"use strict";

/* ================= helpers ================= */

const STORAGE_KEY = "trivia-setup-v1";

const PALETTE = ["#4f46e5", "#0d9488", "#d97706", "#dc2626", "#7c3aed", "#0284c7", "#db2777", "#65a30d", "#ea580c", "#475569"];

const $ = (id) => document.getElementById(id);

function uid() {
  if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
  return "id-" + Math.random().toString(36).slice(2) + Date.now().toString(36);
}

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

/* ================= state ================= */

let categories = [];   // { id, name, questions: [{ id, text, options[4], correct }] }
let players = [];      // { id, name }
let selectedCategoryId = null;
let game = null;       // runtime state

function saveSetup() {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify({ categories, players }));
  } catch (e) { /* privémodus: gewoon verder zonder opslag */ }
}

function loadSetup() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (!raw) return;
    const data = JSON.parse(raw);
    if (Array.isArray(data.categories)) categories = data.categories;
    if (Array.isArray(data.players)) players = data.players;
  } catch (e) { /* beschadigde opslag: met lege beginstand starten */ }
}

function catById(id) { return categories.find((c) => c.id === id) || null; }
function catColor(i) { return PALETTE[i % PALETTE.length]; }

/* ================= schermen ================= */

function showScreen(id) {
  ["screen-setup", "screen-game", "screen-winner"].forEach((s) =>
    $(s).classList.toggle("hidden", s !== id)
  );
}

/* ================= instellingen: spelers ================= */

$("form-player").addEventListener("submit", (e) => {
  e.preventDefault();
  const input = $("player-name");
  const name = input.value.trim();
  if (!name) return;
  if (players.length >= 8) { flashSetupError("Maximaal 8 spelers."); return; }
  if (players.some((p) => p.name.toLowerCase() === name.toLowerCase())) {
    flashSetupError("Deze naam bestaat al."); return;
  }
  players.push({ id: uid(), name });
  input.value = "";
  clearSetupError();
  renderPlayers();
  saveSetup();
});

function renderPlayers() {
  const list = $("player-list");
  list.innerHTML = players.map((p, i) => `
    <span class="chip" style="background:${catColor(i)}">${esc(p.name)}
      <button type="button" data-remove-player="${p.id}" title="Verwijderen">✕</button>
    </span>`).join("");
}

$("player-list").addEventListener("click", (e) => {
  const btn = e.target.closest("[data-remove-player]");
  if (!btn) return;
  players = players.filter((p) => p.id !== btn.dataset.removePlayer);
  renderPlayers();
  saveSetup();
});

/* ================= instellingen: categorieën ================= */

$("btn-add-category").addEventListener("click", () => {
  const input = $("category-name");
  const name = input.value.trim();
  if (!name) return;
  if (categories.length >= 10) { flashSetupError("Maximaal 10 kennisgebieden."); return; }
  if (categories.some((c) => c.name.toLowerCase() === name.toLowerCase())) {
    flashSetupError("Dit kennisgebied bestaat al."); return;
  }
  const cat = { id: uid(), name, questions: [] };
  categories.push(cat);
  selectedCategoryId = cat.id;
  input.value = "";
  clearSetupError();
  renderCategories();
  saveSetup();
});

$("btn-sample").addEventListener("click", () => {
  categories = sampleData();
  selectedCategoryId = categories.length ? categories[0].id : null;
  clearSetupError();
  renderCategories();
  saveSetup();
});

function renderCategories() {
  const list = $("category-list");
  list.innerHTML = categories.map((c, i) => `
    <span class="chip selectable ${c.id === selectedCategoryId ? "selected" : ""}"
          style="background:${catColor(i)}" data-select-cat="${c.id}" role="button" tabindex="0">
      ${esc(c.name)} <span class="count">(${c.questions.length} vragen)</span>
      <button type="button" data-remove-cat="${c.id}" title="Kennisgebied verwijderen">✕</button>
    </span>`).join("");

  const editor = $("question-editor");
  const cat = catById(selectedCategoryId);
  editor.classList.toggle("hidden", !cat);
  if (cat) {
    $("editor-title").textContent = `Vragen voor “${cat.name}”`;
    renderQuestionList(cat);
  }
}

$("category-list").addEventListener("click", (e) => {
  const del = e.target.closest("[data-remove-cat]");
  if (del) {
    const id = del.dataset.removeCat;
    categories = categories.filter((c) => c.id !== id);
    if (selectedCategoryId === id) selectedCategoryId = categories.length ? categories[0].id : null;
    renderCategories();
    saveSetup();
    return;
  }
  const chip = e.target.closest("[data-select-cat]");
  if (chip) {
    selectedCategoryId = chip.dataset.selectCat;
    renderCategories();
  }
});

/* ================= instellingen: vragen ================= */

$("form-question").addEventListener("submit", (e) => {
  e.preventDefault();
  const cat = catById(selectedCategoryId);
  if (!cat) return;

  const text = $("q-text").value.trim();
  const options = [0, 1, 2, 3].map((i) => $("q-opt" + i).value.trim());
  const correctEl = document.querySelector('input[name="q-correct"]:checked');

  if (!text) { flashSetupError("Vul eerst de vraag in."); return; }
  if (options.some((o) => !o)) { flashSetupError("Vul alle vier de antwoorden in."); return; }
  if (!correctEl) { flashSetupError("Selecteer welk antwoord juist is."); return; }

  cat.questions.push({ id: uid(), text, options, correct: Number(correctEl.value) });
  clearSetupError();

  $("q-text").value = "";
  [0, 1, 2, 3].forEach((i) => ($("q-opt" + i).value = ""));
  const firstRadio = document.querySelector('input[name="q-correct"]');
  if (firstRadio) firstRadio.checked = false;

  renderCategories();
  saveSetup();
  $("q-text").focus();
});

function renderQuestionList(cat) {
  const list = $("question-list");
  if (!cat.questions.length) {
    list.innerHTML = '<p class="hint">Nog geen vragen — voeg de eerste toe!</p>';
    return;
  }
  list.innerHTML = cat.questions.map((q) => `
    <div class="question-item">
      <div>
        ${esc(q.text)}
        <div class="q-meta">Juist: ${esc(q.options[q.correct])}</div>
      </div>
      <button type="button" data-remove-q="${q.id}" title="Vraag verwijderen">✕ Verwijderen</button>
    </div>`).join("");
}

$("question-list").addEventListener("click", (e) => {
  const btn = e.target.closest("[data-remove-q]");
  if (!btn) return;
  const cat = catById(selectedCategoryId);
  if (!cat) return;
  cat.questions = cat.questions.filter((q) => q.id !== btn.dataset.removeQ);
  renderCategories();
  saveSetup();
});

/* ================= setup-meldingen ================= */

let setupErrorTimer = null;
function flashSetupError(msg) {
  const el = $("setup-error");
  el.textContent = msg;
  el.classList.remove("hidden");
  clearTimeout(setupErrorTimer);
  setupErrorTimer = setTimeout(() => el.classList.add("hidden"), 4000);
}
function clearSetupError() {
  $("setup-error").classList.add("hidden");
}

/* ================= spel starten ================= */

$("btn-start").addEventListener("click", () => {
  const playable = categories.filter((c) => c.questions.length > 0);
  if (players.length < 2) { flashSetupError("Voeg minimaal 2 spelers toe."); return; }
  if (playable.length === 0) { flashSetupError("Maak minimaal 1 kennisgebied met vragen."); return; }

  game = {
    players: players.map((p) => ({ name: p.name, score: 0 })),
    turnIndex: 0,
    round: 1,
    categories: playable,
    pools: {},
    lastQ: {},
    current: null
  };
  showScreen("screen-game");
  renderGameTurn();
});

$("btn-to-setup").addEventListener("click", () => {
  game = null;
  showScreen("screen-setup");
});

/* ================= spelverloop ================= */

function nextQuestion(cat) {
  let pool = game.pools[cat.id];
  if (!pool || pool.length === 0) {
    pool = shuffle(cat.questions.map((q) => q.id));
    if (pool.length > 1 && pool[0] === game.lastQ[cat.id]) {
      [pool[0], pool[1]] = [pool[1], pool[0]];
    }
    game.pools[cat.id] = pool;
  }
  const id = game.pools[cat.id].shift();
  game.lastQ[cat.id] = id;
  return cat.questions.find((q) => q.id === id);
}

function renderGameTurn() {
  const player = game.players[game.turnIndex];
  game.current = null;

  $("scoreboard").innerHTML = game.players.map((p, i) => `
    <span class="score-chip ${i === game.turnIndex ? "current" : ""}">
      <span class="dots"><span class="dot" style="background:${catColor(i)}"></span></span>
      ${esc(p.name)}: <span class="pts">${p.score}</span>
    </span>`).join("");

  $("turn-banner").textContent = `Beurt ${game.round} · ${player.name} is aan de beurt — kies een kennisgebied`;

  $("pick-title").textContent = `${player.name}, kies je kennisgebied:`;
  $("pick-grid").innerHTML = game.categories.map((c, i) => {
    const over = c.questions.length;
    return `<button class="pick-btn" style="background:${catColor(i)}" data-pick-cat="${c.id}">
      ${esc(c.name)}<small>${over} vraag${over === 1 ? "" : "ten"}</small>
    </button>`;
  }).join("");

  $("category-picker").classList.remove("hidden");
  $("question-card").classList.add("hidden");
}

$("pick-grid").addEventListener("click", (e) => {
  const btn = e.target.closest("[data-pick-cat]");
  if (!btn) return;
  const cat = catById(btn.dataset.pickCat) || game.categories.find((c) => c.id === btn.dataset.pickCat);
  if (!cat || game.current) return;

  const question = nextQuestion(cat);
  game.current = { catId: cat.id, question, answered: false };

  const catIndex = game.categories.findIndex((c) => c.id === cat.id);
  $("question-category").textContent = cat.name;
  $("question-category").style.background = catColor(catIndex);
  $("question-text").textContent = question.text;

  const labels = ["A", "B", "C", "D"];
  $("answer-buttons").innerHTML = question.options.map((opt, i) =>
    `<button class="answer-btn" data-answer="${i}">${labels[i]}. ${esc(opt)}</button>`).join("");

  $("question-feedback").classList.add("hidden");
  $("btn-next").classList.add("hidden");
  $("category-picker").classList.add("hidden");
  $("question-card").classList.remove("hidden");
});

$("answer-buttons").addEventListener("click", (e) => {
  const btn = e.target.closest("[data-answer]");
  if (!btn || !game.current || game.current.answered) return;
  game.current.answered = true;

  const q = game.current.question;
  const chosen = Number(btn.dataset.answer);
  const isCorrect = chosen === q.correct;
  const player = game.players[game.turnIndex];

  document.querySelectorAll(".answer-btn").forEach((b) => {
    const idx = Number(b.dataset.answer);
    b.disabled = true;
    if (idx === q.correct) b.classList.add("correct");
    else if (idx === chosen) b.classList.add("wrong");
  });

  const fb = $("question-feedback");
  if (isCorrect) {
    player.score++;
    fb.textContent = `✅ Goed, ${player.name}! +1 punt (${player.score}/${targetPoints()})`;
    fb.className = "feedback good";
  } else {
    fb.textContent = `❌ Fout. Het juiste antwoord was: ${q.options[q.correct]}`;
    fb.className = "feedback bad";
  }
  fb.classList.remove("hidden");

  const winner = game.players.find((p) => p.score >= targetPoints());
  if (winner) {
    $("btn-next").textContent = "Bekijk de winnaar 🏆";
  } else {
    $("btn-next").textContent = "Volgende beurt ▶";
  }
  $("btn-next").classList.remove("hidden");

  $("scoreboard").innerHTML = game.players.map((p, i) => `
    <span class="score-chip ${i === game.turnIndex ? "current" : ""}">
      <span class="dots"><span class="dot" style="background:${catColor(i)}"></span></span>
      ${esc(p.name)}: <span class="pts">${p.score}</span>
    </span>`).join("");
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

function targetPoints() { return Number($("target-points").value); }

/* ================= winnaar ================= */

function showWinner(winner) {
  $("winner-name").textContent = `${winner.name} wint! 🎉`;
  $("winner-sub").textContent = `Eerste bij ${targetPoints()} punten.`;

  const ranked = game.players.slice().sort((a, b) => b.score - a.score);
  const top = ranked[0].score;
  $("final-scores").innerHTML = ranked.map((p, i) => `
    <div class="final-row ${p.score === top ? "first" : ""}">
      <span>${i === 0 ? "🥇" : i === 1 ? "🥈" : i === 2 ? "🥉" : "•"} ${esc(p.name)}</span>
      <span>${p.score} punt${p.score === 1 ? "" : "en"}</span>
    </div>`).join("");

  showScreen("screen-winner");
}

$("btn-rematch").addEventListener("click", () => {
  if (!game) { showScreen("screen-setup"); return; }
  game.players.forEach((p) => (p.score = 0));
  game.turnIndex = 0;
  game.round = 1;
  game.pools = {};
  game.lastQ = {};
  showScreen("screen-game");
  renderGameTurn();
});

$("btn-back-setup").addEventListener("click", () => {
  game = null;
  showScreen("screen-setup");
});

/* ================= voorbeeldset ================= */

function sampleData() {
  const q = (text, options, correct) => ({ id: uid(), text, options, correct });
  return [
    {
      id: uid(), name: "Aardrijkskunde", questions: [
        q("Wat is de hoofdstad van Australië?", ["Sydney", "Canberra", "Melbourne", "Perth"], 1),
        q("Welke rivier stroomt door Egypte?", ["Nijl", "Amazone", "Donau", "Ganges"], 0),
        q("Wat is het hoogste gebergte ter wereld?", ["Alpen", "Andes", "Himalaya", "Rocky Mountains"], 2),
        q("Hoeveel provincies heeft Nederland?", ["10", "11", "12", "13"], 2)
      ]
    },
    {
      id: uid(), name: "Geschiedenis", questions: [
        q("In welk jaar viel de Berlijnse Muur?", ["1987", "1989", "1991", "1993"], 1),
        q("Wie was de eerste koning van Nederland?", ["Willem I", "Willem II", "Willem III", "Willem-Alexander"], 0),
        q("Wanneer eindigde de Tweede Wereldoorlog in Europa?", ["4 mei 1945", "5 mei 1945", "8 mei 1945", "9 mei 1945"], 1),
        q("Welk volk bouwde Machu Picchu?", ["Azteken", "Maya's", "Inca's", "Tolteken"], 2)
      ]
    },
    {
      id: uid(), name: "Wetenschap", questions: [
        q("Wat is het chemische symbool voor goud?", ["Go", "Gd", "Au", "Ag"], 2),
        q("Hoeveel botten heeft een volwassen mens ongeveer?", ["106", "156", "206", "256"], 2),
        q("Welke planeet staat het dichtst bij de zon?", ["Venus", "Mars", "Mercurius", "Aarde"], 2),
        q("Wat is de snelheid van licht (ongeveer)?", ["300.000 km/s", "30.000 km/s", "3.000 km/s", "3.000.000 km/s"], 0)
      ]
    },
    {
      id: uid(), name: "Sport", questions: [
        q("Hoeveel spelers staat er bij voetbal op het veld per team?", ["9", "10", "11", "12"], 2),
        q("In welk land zijn de Olympische Spelen van 2024 gehouden?", ["Japan", "Frankrijk", "Brazilië", "China"], 1),
        q("Hoe lang is een marathon?", ["32,195 km", "42,195 km", "52,195 km", "62,195 km"], 1),
        q("Welk land won het WK voetbal 2022?", ["Frankrijk", "Brazilië", "Argentinië", "Nederland"], 2)
      ]
    }
  ];
}

/* ================= init ================= */

loadSetup();
renderPlayers();
renderCategories();
