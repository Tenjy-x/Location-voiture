<?php
use app\models\AuditModel;

// Lien qui garde les filtres actuels
function lienJournal($filtres, $changements) {
    return '/admin/journal?' . http_build_query(array_merge($filtres, $changements));
}

// Couleur du badge selon l'action
function couleurAction($action) {
    if (strpos($action, 'connexion_') === 0) {
        return 'danger';
    }
    if (strpos($action, 'suppression') === 0 || strpos($action, 'desactivation') === 0) {
        return 'danger';
    }
    if ($action === 'changement_role') {
        return 'warning';
    }
    if (strpos($action, 'reactivation') === 0 || strpos($action, 'restauration') === 0) {
        return 'success';
    }
    return 'secondary';
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Journal des actions (<?= $total ?>)</h2>
</div>

<form method="GET" action="/admin/journal" class="form-inline mb-3 bg-white p-3 rounded shadow-sm">
    <select name="action" class="form-control mr-2">
        <option value="">Toutes les actions</option>
        <?php foreach ($actions as $a): ?>
            <option value="<?= htmlspecialchars($a) ?>" <?= $filtres['action'] === $a ? 'selected' : '' ?>>
                <?= htmlspecialchars(AuditModel::libelle($a)) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="utilisateur" class="form-control mr-2">
        <option value="">Tous les utilisateurs</option>
        <?php foreach ($utilisateurs as $u): ?>
            <option value="<?= $u['id_utilisateur'] ?>" <?= (string) $filtres['utilisateur'] === (string) $u['id_utilisateur'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label class="mr-1 mb-0">Du</label>
    <input type="date" name="date_debut" class="form-control mr-2" value="<?= htmlspecialchars($filtres['date_debut']) ?>">
    <label class="mr-1 mb-0">au</label>
    <input type="date" name="date_fin" class="form-control mr-2" value="<?= htmlspecialchars($filtres['date_fin']) ?>">

    <button type="submit" class="btn btn-primary mr-2">Filtrer</button>
    <a href="/admin/journal" class="btn btn-secondary">Effacer</a>
</form>

<?php if (empty($logs)): ?>
    <div class="alert alert-info">Aucune action ne correspond à ces filtres.</div>
<?php else: ?>
    <table class="table table-hover bg-white shadow-sm">
        <thead class="thead-dark">
        <tr>
            <th>Date</th>
            <th>Utilisateur</th>
            <th>Action</th>
            <th>Cible</th>
            <th>Détails</th>
            <th>IP</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
            <tr>
                <td class="text-nowrap"><?= date('d/m/Y H:i:s', strtotime($l['date_action'])) ?></td>
                <td>
                    <?php if (!empty($l['id_utilisateur'])): ?>
                        <?= htmlspecialchars($l['prenom'] . ' ' . $l['nom']) ?><br>
                        <small class="text-muted"><?= htmlspecialchars($l['email']) ?></small>
                    <?php else: ?>
                        <span class="text-muted">Inconnu</span>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="badge badge-<?= couleurAction($l['action']) ?>">
                        <?= htmlspecialchars(AuditModel::libelle($l['action'])) ?>
                    </span>
                </td>
                <td><?= htmlspecialchars($l['cible'] ?? '—') ?></td>
                <td><?= htmlspecialchars($l['details'] ?? '—') ?></td>
                <td><small class="text-muted"><?= htmlspecialchars($l['adresse_ip'] ?? '—') ?></small></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <nav>
        <ul class="pagination justify-content-center">
            <li class="page-item <?= $pageActu <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= htmlspecialchars(lienJournal($filtres, ['page' => $pageActu - 1])) ?>">Précédent</a>
            </li>
            <?php for ($p = 1; $p <= $nbPages; $p++): ?>
                <li class="page-item <?= $p == $pageActu ? 'active' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars(lienJournal($filtres, ['page' => $p])) ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $pageActu >= $nbPages ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= htmlspecialchars(lienJournal($filtres, ['page' => $pageActu + 1])) ?>">Suivant</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>
