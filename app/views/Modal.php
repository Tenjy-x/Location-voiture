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
        <?php
        $chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $role = $utilisateur['role'];
        ?>
        <ul class="navbar-nav mr-auto">
            <li class="nav-item <?= $chemin === '/calendrier' ? 'active' : '' ?>">
                <a class="nav-link" href="/calendrier">Calendrier</a>
            </li>
            <li class="nav-item <?= ($chemin === '/vehicules' || strpos($chemin, '/vehicules/') === 0) ? 'active' : '' ?>">
                <a class="nav-link" href="/vehicules">Véhicules</a>
            </li>

            <?php if (in_array($role, ['gestionnaire', 'admin'])): ?>
                <li class="nav-item <?= $chemin === '/reservations' ? 'active' : '' ?>">
                    <a class="nav-link" href="/reservations">Toutes les réservations</a>
                </li>
            <?php endif; ?>

            <li class="nav-item <?= ($chemin === '/mes-reservations' || $chemin === '/reservations/nouvelle') ? 'active' : '' ?>">
                <a class="nav-link" href="/mes-reservations">Mes réservations</a>
            </li>

            <?php if (in_array($role, ['gestionnaire', 'admin'])): ?>
                <li class="nav-item <?= strpos($chemin, '/admin/utilisateurs') === 0 ? 'active' : '' ?>">
                    <a class="nav-link" href="/admin/utilisateurs">Utilisateurs</a>
                </li>
            <?php endif; ?>

            <li class="nav-item <?= $chemin === '/profil' ? 'active' : '' ?>">
                <a class="nav-link" href="/profil">Mon profil</a>
            </li>
        </ul>
        <span class="navbar-text mr-3">
            <?= htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?>
            (<?= htmlspecialchars($utilisateur['role']) ?>)
        </span>
        <a class="btn btn-outline-light btn-sm" href="/logout">Déconnexion</a>
    <?php endif; ?>
</nav>

<div class="container">
<?php if (!empty($filAriane)): ?>
<nav aria-label="breadcrumb">
  <ol class="breadcrumb bg-white">
    <?php $fin = count($filAriane) - 1; ?>
    <?php foreach ($filAriane as $i => $etape): ?>
      <?php if ($i < $fin && !empty($etape['url'])): ?>
        <li class="breadcrumb-item"><a href="<?= htmlspecialchars($etape['url']) ?>"><?= htmlspecialchars($etape['label']) ?></a></li>
      <?php else: ?>
        <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($etape['label']) ?></li>
      <?php endif; ?>
    <?php endforeach; ?>
  </ol>
</nav>
<?php endif; ?>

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
