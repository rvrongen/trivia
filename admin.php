<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="nl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin — Trivia</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body class="bg-body-tertiary">

<nav class="navbar bg-body-tertiary border-bottom">
  <div class="container" style="max-width: 1080px;">
    <span class="navbar-brand fw-bold">🎯 Trivia — Beheer</span>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-secondary btn-sm" href="index.php">Spel</a>
      <a class="btn btn-outline-secondary btn-sm" href="admin.php">Admin</a>
    </div>
  </div>
</nav>

<main class="container py-4" style="max-width: 1080px;">

  <!-- ============ INLOGGEN ============ -->
  <section id="view-login" class="screen">
    <div class="card mx-auto mt-5" style="max-width: 440px;">
      <div class="card-body">
        <h1 class="h4 card-title">🔐 Admin — Trivia</h1>
        <p class="text-muted small">Log in om kennisgebieden en vragen te beheren.</p>
        <form id="form-login">
          <div class="input-group">
            <input type="password" id="admin-password" class="form-control" placeholder="Wachtwoord" autocomplete="current-password" required>
            <button type="submit" class="btn btn-primary">Inloggen</button>
          </div>
          <p id="login-error" class="alert alert-danger hidden mt-3 mb-0"></p>
          <p class="small mt-3 mb-0"><a href="index.php">← Terug naar het spel</a></p>
        </form>
      </div>
    </div>
  </section>

  <!-- ============ BEHEER ============ -->
  <section id="view-panel" class="screen hidden">
    <div class="d-flex justify-content-end mb-3">
      <button id="btn-logout" class="btn btn-outline-secondary btn-sm">Uitloggen</button>
    </div>
    <div class="row g-3">
      <div class="col-12 col-lg-5">
        <div class="card h-100">
          <div class="card-body">
            <h2 class="h5 card-title">Kennisgebieden</h2>
            <p class="text-muted small">
              Klik op een naam om de vragen te beheren.
              Een inactief kennisgebied wordt niet meegespeeld.
            </p>
            <form id="form-category" class="input-group">
              <input type="text" id="category-name" class="form-control" maxlength="60" placeholder="Naam kennisgebied" autocomplete="off">
              <button type="submit" class="btn btn-primary">Toevoegen</button>
            </form>
            <div id="cat-error" class="alert alert-danger hidden mt-3"></div>
            <ul id="category-list" class="list-group list-group-flush mt-3"></ul>
          </div>
        </div>
      </div>

      <div class="col-12 col-lg-7">
        <div class="card h-100">
          <div class="card-body">
            <h2 id="questions-title" class="h5 card-title">Vragen</h2>
            <p id="questions-hint" class="text-muted small">Selecteer links een kennisgebied.</p>

            <form id="form-question" class="qform hidden">
              <h3 id="qform-title" class="h6">Vraag toevoegen</h3>
              <textarea id="q-text" class="form-control mb-2" rows="2" maxlength="400" placeholder="De vraag…"></textarea>
              <div class="options-grid">
                <label class="option-field"><input type="radio" name="q-correct" value="0"><input type="text" id="q-opt0" class="form-control form-control-sm" maxlength="160" placeholder="Antwoord A"></label>
                <label class="option-field"><input type="radio" name="q-correct" value="1"><input type="text" id="q-opt1" class="form-control form-control-sm" maxlength="160" placeholder="Antwoord B"></label>
                <label class="option-field"><input type="radio" name="q-correct" value="2"><input type="text" id="q-opt2" class="form-control form-control-sm" maxlength="160" placeholder="Antwoord C"></label>
                <label class="option-field"><input type="radio" name="q-correct" value="3"><input type="text" id="q-opt3" class="form-control form-control-sm" maxlength="160" placeholder="Antwoord D"></label>
              </div>
              <p class="text-muted small">Selecteer het bolletje bij het juiste antwoord.</p>
              <label class="form-label fw-bold small" for="q-explanation">Uitleg (optioneel)</label>
              <textarea id="q-explanation" class="form-control mb-2" rows="2" maxlength="600" placeholder="Waarom is dit het juiste antwoord? Wordt na het beantwoorden getoond."></textarea>
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="q-active" checked>
                <label class="form-check-label" for="q-active">Actief in het spel</label>
              </div>
              <div class="d-flex gap-2 mt-3">
                <button type="submit" id="btn-q-save" class="btn btn-primary">Vraag toevoegen</button>
                <button type="button" id="btn-q-cancel" class="btn btn-outline-secondary hidden">Annuleren</button>
              </div>
            </form>
            <div id="q-error" class="alert alert-danger hidden"></div>
            <ul id="question-list" class="list-group list-group-flush mt-3"></ul>
          </div>
        </div>
      </div>
    </div>
  </section>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="admin.js"></script>
</body>
</html>
