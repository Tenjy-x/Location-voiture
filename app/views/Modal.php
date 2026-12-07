<?php
// Gabarit commun : menu + message + la page demandée ($page)
use app\utils\Auth;

$utilisateur = Auth::utilisateur();
$msg = $_GET['msg'] ?? null;
$erreur = $_GET['erreur'] ?? null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestion de flotte</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand navbar-dark bg-dark mb-4">
    <a class="navbar-brand" href="/vehicules"> Flotte</a>
    <?php if ($utilisateur): ?>
        <ul class="navbar-nav mr-auto">
            <li class="nav-item"><a class="nav-link" href="/calendrier">Calendrier</a></li>
            <li class="nav-item"><a class="nav-link" href="/vehicules">Véhicules</a></li>
            <li class="nav-item"><a class="nav-link" href="/mes-reservations">Mes réservations</a></li>
            <?php if ($utilisateur['role'] === 'admin'): ?>
                <li class="nav-item"><a class="nav-link" href="/admin/utilisateurs">Utilisateurs</a></li>
            <?php endif; ?>
        </ul>
        <span class="navbar-text mr-3">
            <?= htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?>
            (<?= htmlspecialchars($utilisateur['role']) ?>)
        </span>
        <a class="btn btn-outline-light btn-sm" href="/logout">Déconnexion</a>
    <?php endif; ?>
</nav>

<div class="container">
    <?php if ($msg): ?>
        <div class="alert alert-success">✔ <?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <?php if ($erreur): ?>
        <div class="alert alert-danger">✖ <?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <?php include __DIR__ . '/' . $page . '.php'; ?>
</div>
</body>
</html>
