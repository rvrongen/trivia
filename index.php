<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="nl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Trivia — kennisquiz voor 2 of meer spelers</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body class="bg-body-tertiary">

<nav class="navbar bg-body-tertiary border-bottom">
  <div class="container" style="max-width: 780px;">
    <span class="navbar-brand fw-bold">🎯 Trivia</span>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-secondary btn-sm" href="index.php">Spel</a>
      <a class="btn btn-outline-secondary btn-sm" href="admin.php">Admin</a>
    </div>
  </div>
</nav>

<main class="container py-4" style="max-width: 780px;">

  <!-- ============ INSTELLINGEN ============ -->
  <section id="screen-setup" class="screen">
    <header class="text-center mb-4">
      <h1 class="h3">🎯 Trivia</h1>
      <p class="text-muted mb-0">
        Kies kennisgebieden uit de database en speel met 2 of meer spelers.<br>
        Wie als eerste het doelpuntenaantal haalt, wint!
      </p>
    </header>

    <div class="card mb-3">
      <div class="card-body">
        <h2 class="h5 card-title">1. Spelers</h2>
        <p class="text-muted small">Minimaal 2 spelers nodig (maximaal 8).</p>
        <form id="form-player" class="input-group">
          <input type="text" id="player-name" class="form-control" maxlength="20" placeholder="Naam van speler" autocomplete="off">
          <button type="submit" class="btn btn-primary">Speler toevoegen</button>
        </form>
        <div id="player-list" class="chip-list mt-3"></div>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <h2 class="h5 card-title">2. Kennisgebieden</h2>
        <p class="text-muted small">
          Klik op een kennisgebied om het aan of uit te zetten.
          Beheer kennisgebieden en vragen via de <a href="admin.php">admin-omgeving</a>.
        </p>
        <div id="category-list" class="chip-list"></div>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <h2 class="h5 card-title">3. Instellingen</h2>
        <div class="row g-3 align-items-end">
          <div class="col-12 col-md-7">
            <label class="form-label" for="target-points">Wie eerst dit aantal punten haalt, wint:</label>
            <select id="target-points" class="form-select">
              <option value="3">3 punten</option>
              <option value="5">5 punten</option>
              <option value="10" selected>10 punten</option>
              <option value="15">15 punten</option>
              <option value="20">20 punten</option>
            </select>
          </div>
          <div class="col-12 col-md-5">
            <label class="form-label" for="questions-per-cat">Random vragen per kennisgebied:</label>
            <input type="number" id="questions-per-cat" class="form-control" min="1" max="100" value="10">
          </div>
        </div>
        <p class="text-muted small mt-2 mb-0">
          Bij het starten van het spel kiest de server willekeurige, actieve vragen uit de database.
        </p>
      </div>
    </div>

    <div class="text-center">
      <p id="setup-error" class="alert alert-danger hidden"></p>
      <button id="btn-start" class="btn btn-primary btn-lg">Spel starten ▶</button>
    </div>
  </section>

  <!-- ============ SPEL ============ -->
  <section id="screen-game" class="screen hidden">
    <div class="text-center">
      <button id="btn-to-setup" class="btn btn-outline-secondary btn-sm">← Instellingen</button>
      <h1 class="h3 my-2">🎯 Trivia</h1>
      <div id="scoreboard" class="d-flex flex-wrap justify-content-center gap-2"></div>
    </div>

    <div id="turn-banner" class="text-center fw-bold fs-5 my-3"></div>

    <div id="category-picker" class="card mb-3">
      <div class="card-body">
        <h2 id="pick-title" class="h5 card-title"></h2>
        <div id="pick-grid" class="row g-2 mt-1"></div>
      </div>
    </div>

    <div id="question-card" class="card hidden">
      <div class="card-body">
        <span id="question-category" class="badge"></span>
        <h2 id="question-text" class="h5 my-3"></h2>
        <div id="answer-buttons" class="d-grid gap-2"></div>
        <p id="question-feedback" class="alert alert-danger hidden"></p>
        <p id="question-explanation" class="alert alert-secondary small hidden"></p>
        <div class="d-grid mt-2">
          <button id="btn-next" class="btn btn-primary hidden">Volgende beurt ▶</button>
        </div>
      </div>
    </div>
  </section>

  <!-- ============ WINNAAR ============ -->
  <section id="screen-winner" class="screen hidden">
    <div class="card text-center py-4 px-3 mt-4">
      <div style="font-size: 3.5rem;">🏆</div>
      <h1 id="winner-name" class="h3"></h1>
      <p id="winner-sub" class="text-muted"></p>
      <ul id="final-scores" class="list-group mx-auto mb-4" style="max-width: 340px;"></ul>
      <div class="d-flex flex-wrap gap-2 justify-content-center">
        <button id="btn-rematch" class="btn btn-primary btn-lg">Nieuw spel, zelfde spelers ▶</button>
        <button id="btn-back-setup" class="btn btn-outline-primary btn-lg">Instellingen wijzigen</button>
      </div>
    </div>
  </section>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="game.js"></script>
</body>
</html>
