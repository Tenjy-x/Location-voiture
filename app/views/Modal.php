<?php
// Gabarit commun : sidebar + messages + la page $page
use app\utils\Auth;
use app\utils\Langue;

$utilisateur = Auth::utilisateur();
$msg = $_GET['msg'] ?? null;
$erreur = $_GET['erreur'] ?? null;
$chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// Icônes SVG, sans bibliothèque
function icone($nom) {
    $traits = [
        'calendrier'   => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'vehicule'     => '<path d="M5 17h14M5 17a2 2 0 1 1-4 0v-5l2-5h14l2 5v5a2 2 0 1 1-4 0"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>',
        'reservations' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        'liste'        => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'utilisateurs' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'profil'       => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'sortie'       => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'menu'         => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'tableau'      => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'journal'      => '<path d="M4 4h16v16H4z"/><line x1="8" y1="8" x2="16" y2="8"/><line x1="8" y1="12" x2="16" y2="12"/><line x1="8" y1="16" x2="13" y2="16"/>',
        'corbeille'    => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
    ];
    return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $traits[$nom] . '</svg>';
}

function lien($url, $texte, $icone, $actif) {
    return '<a href="' . $url . '" class="sb-lien' . ($actif ? ' actif' : '') . '">' . icone($icone) . '<span>' . $texte . '</span></a>';
}
?>
<!DOCTYPE html>
<html lang="<?= Langue::code() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Langue::t('app.nom') ?></title>
    <link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>

<?php if ($utilisateur): ?>
    <?php
    $role = $utilisateur['role'];
    $initiales = strtoupper(mb_substr($utilisateur['prenom'], 0, 1) . mb_substr($utilisateur['nom'], 0, 1));
    ?>
    <div class="barre-mobile">
        <button type="button" onclick="document.querySelector('.sidebar').classList.toggle('ouverte')"><?= icone('menu') ?></button>
        <strong><?= Langue::t('app.nom') ?></strong>
    </div>

    <aside class="sidebar">
        <a href="/vehicules" class="sb-marque">
            <span class="sb-logo"><?= icone('vehicule') ?></span>
            <?= Langue::t('app.nom') ?>
        </a>

        <nav class="sb-nav">
            <div class="sb-titre"><?= Langue::t('menu.general') ?></div>
            <?php if ($role === 'admin'): ?>
                <?= lien('/tableau-de-bord', Langue::t('menu.tableau'), 'tableau', $chemin === '/tableau-de-bord') ?>
            <?php endif; ?>
            <?= lien('/calendrier', Langue::t('menu.calendrier'), 'calendrier', $chemin === '/calendrier') ?>
            <?= lien('/vehicules', Langue::t('menu.vehicules'), 'vehicule', $chemin === '/vehicules' || strpos($chemin, '/vehicules/') === 0) ?>
            <?= lien('/mes-reservations', Langue::t('menu.mes_reservations'), 'reservations', $chemin === '/mes-reservations' || $chemin === '/reservations/nouvelle') ?>

            <?php if (in_array($role, ['gestionnaire', 'admin'])): ?>
                <div class="sb-titre"><?= Langue::t('menu.gestion') ?></div>
                <?= lien('/reservations', Langue::t('menu.toutes'), 'liste', $chemin === '/reservations') ?>
                <?= lien('/admin/utilisateurs', Langue::t('menu.utilisateurs'), 'utilisateurs', strpos($chemin, '/admin/utilisateurs') === 0) ?>
                <div class="sb-titre">Gestion</div>
                <?= lien('/reservations', 'Toutes les réservations', 'liste', $chemin === '/reservations') ?>
                <?= lien('/admin/utilisateurs', 'Utilisateurs', 'utilisateurs', strpos($chemin, '/admin/utilisateurs') === 0) ?>
                <?= lien('/corbeille', 'Corbeille', 'corbeille', $chemin === '/corbeille') ?>
                <?php if ($role === 'admin'): ?>
                    <?= lien('/admin/journal', 'Journal', 'journal', strpos($chemin, '/admin/journal') === 0) ?>
                <?php endif; ?>
            <?php endif; ?>

            <div class="sb-titre"><?= Langue::t('menu.compte') ?></div>
            <?= lien('/profil', Langue::t('menu.profil'), 'profil', $chemin === '/profil') ?>
        </nav>

        <div class="sb-pied">
            <div class="sb-user">
                <div class="sb-avatar"><?= htmlspecialchars($initiales) ?></div>
                <div>
                    <div class="sb-nom"><?= htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></div>
                    <div class="sb-role"><?= htmlspecialchars($role) ?></div>
                </div>
            </div>
            <?= lien('/logout', Langue::t('menu.deconnexion'), 'sortie', false) ?>
        </div>
    </aside>
<?php endif; ?>

<main class="contenu <?= $utilisateur ? '' : 'sans-menu' ?>">
    <?php if (!empty($filAriane)): ?>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb bg-white shadow-sm">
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
        <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <?php if ($erreur): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <?php include __DIR__ . '/' . $page . '.php'; ?>
</main>
<script src="/js/reseau.js"></script>
</body>
</html>
