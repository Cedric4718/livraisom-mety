<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title><?= htmlspecialchars($title ?? 'Livraison') ?></title>
  <style>
    body { font-family: Arial, sans-serif; margin: 20px; background:#f7f7f7; color:#222; }
    header { margin-bottom: 16px; }
    nav a { margin-right: 12px; color:#0b5; text-decoration:none; font-weight:bold; }
    nav a:hover { text-decoration:underline; }
    h1 { margin: 8px 0 12px; font-size: 22px; }
    h3 { margin: 14px 0 6px; }
    table { border-collapse: collapse; width: 100%; background:#fff; }
    th, td { border: 1px solid #ccc; padding: 6px 8px; font-size: 14px; text-align:left; }
    th { background:#eee; }
    .note { color:#555; font-size: 13px; }
    .card { background:#fff; padding:14px; border:1px solid #ddd; }
    form.inline { margin: 10px 0; display:inline-block; }
    input, select { padding:4px; }
    .btn { display:inline-block; padding:6px 10px; background:#0a7; color:#fff; border-radius:4px; text-decoration:none; }
    label { display:block; margin:6px 0; }
  </style>
</head>
<body>
<header>
  <nav>
    <a href="/rapport/journalier">Journalier</a>
    <a href="/rapport/benefice-moto">Bénéfice/moto</a>
    <a href="/rapport/benefice-jour">Bénéfice/jour</a>
    <a href="/rapport/rentables">Rentables/jour</a>
    <a href="/rapport/disponibles">Dispo moto</a>
    <a href="/rapport/pannes">Taux pannes</a>
    <a href="/pannes">Saisie pannes</a>
    <a href="/rapport/salaires">Salaires</a>
    <a href="/parametres">Paramètres</a>
    <a href="/tournees">Tournées</a>
    <a href="/init-db" style="color:#a00">Réinit DB</a>
  </nav>
  <h1><?= htmlspecialchars($title ?? '') ?></h1>
</header>
<div class="card">
  <?= $content ?>
</div>
</body>
</html>
