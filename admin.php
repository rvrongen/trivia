<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="nl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin — Trivia</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <!-- ============ INLOGGEN ============ -->
  <section id="view-login" class="screen">
    <div class="login-card panel">
      <h1>🔐 Admin — Trivia</h1>
      <p class="hint">Log in om kennisgebieden en vragen te beheren.</p>
      <form id="form-login">
        <div class="row">
          <input type="password" id="admin-password" placeholder="Wachtwoord" autocomplete="current-password" required>
          <button type="submit" class="btn">Inloggen</button>
        </div>
        <p id="login-error" class="error hidden" style="margin-top:12px"></p>
        <p class="hint" style="margin-top:16px"><a href="index.php">← Terug naar het spel</a></p>
      </form>
    </div>
  </section>

  <!-- ============ BEHEER ============ -->
  <section id="view-panel" class="screen hidden">
    <div class="admin-bar">
      <h1>🎯 Beheer — Trivia</h1>
      <div class="row">
        <a class="btn btn-ghost btn-small" href="index.php">Naar het spel</a>
        <button id="btn-logout" class="btn btn-ghost btn-small">Uitloggen</button>
      </div>
    </div>

    <div class="admin-grid">
      <div class="panel">
        <h2>Kennisgebieden</h2>
        <p class="hint">Klik op een naam om de vragen te beheren. Een inactief kennisgebied wordt niet meegespeeld.</p>
        <form id="form-category" class="row">
          <input type="text" id="category-name" maxlength="60" placeholder="Naam kennisgebied" autocomplete="off">
          <button type="submit" class="btn">Toevoegen</button>
        </form>
        <p id="cat-error" class="error hidden" style="margin-top:12px"></p>
        <div id="category-list" class="cat-list"></div>
      </div>

      <div class="panel">
        <h2 id="questions-title">Vragen</h2>
        <p id="questions-hint" class="hint">Selecteer links een kennisgebied.</p>

        <form id="form-question" class="qform hidden">
          <h3 id="qform-title">Vraag toevoegen</h3>
          <textarea id="q-text" rows="2" maxlength="400" placeholder="De vraag…"></textarea>
          <div class="options-grid">
            <label class="option-field"><input type="radio" name="q-correct" value="0"><input type="text" id="q-opt0" maxlength="160" placeholder="Antwoord A"></label>
            <label class="option-field"><input type="radio" name="q-correct" value="1"><input type="text" id="q-opt1" maxlength="160" placeholder="Antwoord B"></label>
            <label class="option-field"><input type="radio" name="q-correct" value="2"><input type="text" id="q-opt2" maxlength="160" placeholder="Antwoord C"></label>
            <label class="option-field"><input type="radio" name="q-correct" value="3"><input type="text" id="q-opt3" maxlength="160" placeholder="Antwoord D"></label>
          </div>
          <p class="hint">Selecteer het bolletje bij het juiste antwoord.</p>
          <label class="check-row"><input type="checkbox" id="q-active" checked> Actief in het spel</label>
          <div class="row">
            <button type="submit" id="btn-q-save" class="btn">Vraag toevoegen</button>
            <button type="button" id="btn-q-cancel" class="btn btn-ghost hidden">Annuleren</button>
          </div>
        </form>
        <p id="q-error" class="error hidden"></p>
        <div id="question-list" class="admin-q-list"></div>
      </div>
    </div>
  </section>

  <script src="admin.js"></script>
</body>
</html>
