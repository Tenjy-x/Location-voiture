<?php
// Gabarit commun : barre latérale (sidebar) + message + la page demandée ($page)
use app\utils\Auth;

$utilisateur = Auth::utilisateur();
$msg = $_GET['msg'] ?? null;
$erreur = $_GET['erreur'] ?? null;
$chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// Icônes au trait (SVG), sans bibliothèque externe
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
    ];
    return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $traits[$nom] . '</svg>';
}

// Un lien de la sidebar ; $actif = vrai si c'est la page courante
function lien($url, $texte, $icone, $actif) {
    return '<a href="' . $url . '" class="sb-lien' . ($actif ? ' actif' : '') . '">' . icone($icone) . '<span>' . $texte . '</span></a>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestion de flotte</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <style>
        body { background: #f4f6f9; }

        /* ---- Sidebar ---- */
        .sidebar {
            position: fixed; top: 0; left: 0; bottom: 0; width: 250px;
            background: #1e2532; color: #aab3c5;
            display: flex; flex-direction: column; z-index: 1030;
            transition: transform .2s;
        }
        .sb-marque {
            display: flex; align-items: center; gap: 10px;
            padding: 20px 22px; color: #fff; font-weight: 600; font-size: 1.1rem;
            border-bottom: 1px solid rgba(255,255,255,.07); text-decoration: none;
        }
        .sb-marque:hover { color: #fff; text-decoration: none; }
        .sb-logo {
            width: 34px; height: 34px; border-radius: 8px; background: #3b82f6;
            display: flex; align-items: center; justify-content: center; color: #fff;
        }
        .sb-nav { flex: 1; overflow-y: auto; padding: 14px 12px; }
        .sb-titre {
            font-size: .7rem; text-transform: uppercase; letter-spacing: .08em;
            color: #6b7489; padding: 14px 12px 6px;
        }
        .sb-lien {
            display: flex; align-items: center; gap: 12px;
            padding: 9px 12px; margin-bottom: 2px; border-radius: 6px;
            color: #aab3c5; font-size: .92rem; text-decoration: none;
        }
        .sb-lien:hover { background: rgba(255,255,255,.06); color: #fff; text-decoration: none; }
        .sb-lien.actif { background: #3b82f6; color: #fff; }

        .sb-pied { border-top: 1px solid rgba(255,255,255,.07); padding: 14px 12px; }
        .sb-user { display: flex; align-items: center; gap: 10px; padding: 6px 12px 12px; }
        .sb-avatar {
            width: 36px; height: 36px; border-radius: 50%; background: #334155; color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-weight: 600; font-size: .85rem; flex-shrink: 0;
        }
        .sb-nom { color: #fff; font-size: .9rem; line-height: 1.2; }
        .sb-role { font-size: .75rem; color: #6b7489; text-transform: capitalize; }

        /* ---- Contenu ---- */
        .contenu { margin-left: 250px; padding: 28px 32px; min-height: 100vh; }
        .contenu.sans-menu { margin-left: 0; }
        .barre-mobile { display: none; }

        /* ---- Petit écran : la sidebar se cache, un bouton l'ouvre ---- */
        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.ouverte { transform: translateX(0); }
            .contenu { margin-left: 0; padding: 20px 16px; }
            .barre-mobile {
                display: flex; align-items: center; gap: 12px;
                background: #1e2532; color: #fff; padding: 10px 16px;
            }
            .barre-mobile button { background: none; border: 0; color: #fff; padding: 4px; }
        }
    </style>
</head>
<body>

<?php if ($utilisateur): ?>
    <?php
    $role = $utilisateur['role'];
    $initiales = strtoupper(mb_substr($utilisateur['prenom'], 0, 1) . mb_substr($utilisateur['nom'], 0, 1));
    ?>
    <div class="barre-mobile">
        <button type="button" onclick="document.querySelector('.sidebar').classList.toggle('ouverte')"><?= icone('menu') ?></button>
        <strong>Gestion de flotte</strong>
    </div>

    <aside class="sidebar">
        <a href="/vehicules" class="sb-marque">
            <span class="sb-logo"><?= icone('vehicule') ?></span>
            Gestion de flotte
        </a>

        <nav class="sb-nav">
            <div class="sb-titre">Général</div>
            <?= lien('/calendrier', 'Calendrier', 'calendrier', $chemin === '/calendrier') ?>
            <?= lien('/vehicules', 'Véhicules', 'vehicule', $chemin === '/vehicules' || strpos($chemin, '/vehicules/') === 0) ?>
            <?= lien('/mes-reservations', 'Mes réservations', 'reservations', $chemin === '/mes-reservations' || $chemin === '/reservations/nouvelle') ?>

            <?php if (in_array($role, ['gestionnaire', 'admin'])): ?>
                <div class="sb-titre">Gestion</div>
                <?= lien('/reservations', 'Toutes les réservations', 'liste', $chemin === '/reservations') ?>
                <?= lien('/admin/utilisateurs', 'Utilisateurs', 'utilisateurs', strpos($chemin, '/admin/utilisateurs') === 0) ?>
            <?php endif; ?>

            <div class="sb-titre">Compte</div>
            <?= lien('/profil', 'Mon profil', 'profil', $chemin === '/profil') ?>
        </nav>

        <div class="sb-pied">
            <div class="sb-user">
                <div class="sb-avatar"><?= htmlspecialchars($initiales) ?></div>
                <div>
                    <div class="sb-nom"><?= htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></div>
                    <div class="sb-role"><?= htmlspecialchars($role) ?></div>
                </div>
            </div>
            <?= lien('/logout', 'Déconnexion', 'sortie', false) ?>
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
</body>
</html>
