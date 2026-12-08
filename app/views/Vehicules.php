<?php
// Lien qui garde les filtres actuels et change seulement certains paramètres
function lienVehicules($filtres, $changements) {
    return '/vehicules?' . http_build_query(array_merge($filtres, $changements));
}
// En-tête de colonne cliquable pour trier
function enteteTri($titre, $colonne, $filtres) {
    $ordre = ($filtres['tri'] === $colonne && $filtres['ordre'] === 'asc') ? 'desc' : 'asc';
    $fleche = $filtres['tri'] === $colonne ? ($filtres['ordre'] === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a class="text-white" href="' . htmlspecialchars(lienVehicules($filtres, ['tri' => $colonne, 'ordre' => $ordre, 'page' => 1])) . '">' . $titre . $fleche . '</a>';
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Véhicules (<?= $total ?>)</h2>
    <?php if (in_array($utilisateur['role'], ['gestionnaire', 'admin'])): ?>
        <a class="btn btn-success" href="/vehicules/ajouter">+ Ajouter un véhicule</a>
    <?php endif; ?>
</div>

<!-- Filtres (en GET pour garder les filtres dans l'URL) -->
<form method="GET" action="/vehicules" class="form-inline mb-3 bg-white p-3 rounded shadow-sm">
    <input type="text" name="recherche" class="form-control mr-2" placeholder="Rechercher..." value="<?= htmlspecialchars($filtres['recherche']) ?>">

    <select name="type" class="form-control mr-2">
        <option value="">Tous les types</option>
        <?php foreach ($types as $t): ?>
            <option value="<?= $t['id_type'] ?>" <?= $filtres['type'] == $t['id_type'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($t['nom_type']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="dispo" class="form-control mr-2">
        <option value="">Toutes disponibilités</option>
        <option value="disponible" <?= $filtres['dispo'] === 'disponible' ? 'selected' : '' ?>>Disponibles</option>
        <option value="indisponible" <?= $filtres['dispo'] === 'indisponible' ? 'selected' : '' ?>>Indisponibles</option>
        <option value="maintenance" <?= $filtres['dispo'] === 'maintenance' ? 'selected' : '' ?>>En maintenance</option>
    </select>

    <input type="hidden" name="tri" value="<?= htmlspecialchars($filtres['tri']) ?>">
    <input type="hidden" name="ordre" value="<?= htmlspecialchars($filtres['ordre']) ?>">
    <button type="submit" class="btn btn-primary mr-2">Filtrer</button>
    <a href="/vehicules" class="btn btn-secondary">Effacer</a>
</form>

<?php if (empty($vehicules)): ?>
    <div class="alert alert-info">Aucun véhicule ne correspond à votre recherche.</div>
<?php else: ?>
    <table class="table table-hover bg-white shadow-sm">
        <thead class="thead-dark">
        <tr>
            <th><?= enteteTri('Immatriculation', 'immatriculation', $filtres) ?></th>
            <th><?= enteteTri('Type', 'nom_type', $filtres) ?></th>
            <th><?= enteteTri('Marque', 'marque', $filtres) ?></th>
            <th><?= enteteTri('Modèle', 'modele', $filtres) ?></th>
            <th><?= enteteTri('Places', 'nb_places', $filtres) ?></th>
            <th><?= enteteTri('Kilométrage', 'kilometrage', $filtres) ?></th>
            <th>Disponibilité</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($vehicules as $v): ?>
            <tr>
                <td><b><?= htmlspecialchars($v['immatriculation']) ?></b></td>
                <td><?= htmlspecialchars($v['nom_type']) ?></td>
                <td><?= htmlspecialchars($v['marque']) ?></td>
                <td><?= htmlspecialchars($v['modele']) ?></td>
                <td><?= $v['nb_places'] ?></td>
                <td><?= number_format($v['kilometrage'], 0, ',', ' ') ?> km</td>
                <td>
                    <?php if ($v['statut'] === 'maintenance'): ?>
                        <span class="badge badge-warning">En maintenance</span>
                    <?php elseif ($v['occupe']): ?>
                        <span class="badge badge-secondary">Réservé</span>
                    <?php else: ?>
                        <span class="badge badge-success">Disponible</span>
                    <?php endif; ?>
                </td>
                <td><a class="btn btn-sm btn-outline-primary" href="/vehicules/<?= $v['id_vehicule'] ?>">Détail</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <nav>
        <ul class="pagination justify-content-center">
            <li class="page-item <?= $pageActu <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= htmlspecialchars(lienVehicules($filtres, ['page' => $pageActu - 1])) ?>">Précédent</a>
            </li>
            <?php for ($p = 1; $p <= $nbPages; $p++): ?>
                <li class="page-item <?= $p == $pageActu ? 'active' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars(lienVehicules($filtres, ['page' => $p])) ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $pageActu >= $nbPages ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= htmlspecialchars(lienVehicules($filtres, ['page' => $pageActu + 1])) ?>">Suivant</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>
