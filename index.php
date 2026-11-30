<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="nl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Trivia — kennisquiz voor 2 of meer spelers</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <!-- ============ INSTELLINGEN ============ -->
  <section id="screen-setup" class="screen">
    <header class="hero">
      <h1>🎯 Trivia</h1>
      <p>Kies kennisgebieden uit de database en speel met 2 of meer spelers.<br>
         Wie als eerste het doelpuntenaantal haalt, wint!</p>
    </header>

    <div class="panel">
      <h2>1. Spelers</h2>
      <p class="hint">Minimaal 2 spelers nodig (maximaal 8).</p>
      <form id="form-player" class="row">
        <input type="text" id="player-name" maxlength="20" placeholder="Naam van speler" autocomplete="off">
        <button type="submit" class="btn">Speler toevoegen</button>
      </form>
      <div id="player-list" class="chip-list"></div>
    </div>

    <div class="panel">
      <h2>2. Kennisgebieden</h2>
      <p class="hint">Klik op een kennisgebied om het aan of uit te zetten. Beheer kennisgebieden en vragen via de <a href="admin.php">admin-omgeving</a>.</p>
      <div id="category-list" class="chip-list"></div>
    </div>

    <div class="panel">
      <h2>3. Instellingen</h2>
      <div class="row">
        <label for="target-points">Wie eerst dit aantal punten haalt, wint:</label>
        <select id="target-points">
          <option value="3">3 punten</option>
          <option value="5">5 punten</option>
          <option value="10" selected>10 punten</option>
          <option value="15">15 punten</option>
          <option value="20">20 punten</option>
        </select>
      </div>
      <div class="row">
        <label for="questions-per-cat">Random vragen per kennisgebied uit de database:</label>
        <input type="number" id="questions-per-cat" min="1" max="100" value="10">
      </div>
      <p class="hint">Bij het starten van het spel kiest de server willekeurige, actieve vragen uit de database.</p>
    </div>

    <div class="start-bar">
      <p id="setup-error" class="error hidden"></p>
      <button id="btn-start" class="btn btn-primary btn-big">Spel starten ▶</button>
    </div>
  </section>

  <!-- ============ SPEL ============ -->
  <section id="screen-game" class="screen hidden">
    <div class="game-header">
      <button id="btn-to-setup" class="btn btn-ghost btn-small">← Instellingen</button>
      <h1>🎯 Trivia</h1>
      <div id="scoreboard" class="scoreboard"></div>
    </div>

    <div id="turn-banner" class="turn-banner"></div>

    <div id="category-picker" class="panel">
      <h2 id="pick-title"></h2>
      <div id="pick-grid" class="pick-grid"></div>
    </div>

    <div id="question-card" class="panel hidden">
      <span id="question-category" class="badge"></span>
      <h2 id="question-text"></h2>
      <div id="answer-buttons" class="answers"></div>
      <p id="question-feedback" class="feedback hidden"></p>
      <button id="btn-next" class="btn btn-primary hidden">Volgende beurt ▶</button>
    </div>
  </section>

  <!-- ============ WINNAAR ============ -->
  <section id="screen-winner" class="screen hidden">
    <div class="winner-card">
      <div class="trophy">🏆</div>
      <h1 id="winner-name"></h1>
      <p id="winner-sub"></p>
      <div id="final-scores" class="final-scores"></div>
      <div class="row center">
        <button id="btn-rematch" class="btn btn-primary btn-big">Nieuw spel, zelfde spelers ▶</button>
        <button id="btn-back-setup" class="btn btn-ghost btn-big">Instellingen wijzigen</button>
      </div>
    </div>
  </section>

  <script src="game.js"></script>
</body>
</html>
