<?php
use app\utils\Tarif;

$estGestionnaire = $utilisateur['role'] === 'gestionnaire';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="mb-0">Toutes les réservations</h2>
        <?php if (!empty($retardSeulement)): ?>
            <div class="mt-2">
                <span class="badge badge-danger">Filtre : en retard</span>
                <span class="text-muted small">— réservations confirmées dont la fin est passée et non rendues.</span>
            </div>
        <?php endif; ?>
    </div>
</div>

<form method="GET" action="/reservations" class="form-inline mb-3 bg-white p-3 rounded shadow-sm">
    <select name="statut" class="form-control mr-3">
        <option value="">Tous les statuts</option>
        <?php foreach ($statuts as $s): ?>
            <option value="<?= htmlspecialchars($s['code']) ?>" <?= $statutChoisi === $s['code'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($s['libelle']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <div class="form-check mr-3">
        <input type="checkbox" name="retard" value="1" id="filtre-retard" class="form-check-input" <?= !empty($retardSeulement) ? 'checked' : '' ?>>
        <label for="filtre-retard" class="form-check-label">En retard seulement</label>
    </div>

    <button type="submit" class="btn btn-primary mr-2">Filtrer</button>
    <a href="/reservations" class="btn btn-secondary">Effacer</a>
</form>

<?php if (empty($reservations)): ?>
    <div class="alert alert-info">
        <?php if (!empty($retardSeulement)): ?>
            Aucune réservation en retard.
        <?php elseif ($statutChoisi): ?>
            Aucune réservation avec ce statut.
        <?php else: ?>
            Aucune réservation pour l'instant.
        <?php endif; ?>
    </div>
<?php else: ?>
    <table class="table bg-white shadow-sm">
        <thead class="thead-dark">
        <tr><th>N°</th><th>Véhicules</th><th>Demandeur</th><th>Du</th><th>Au</th><th class="text-right">Total</th><th>Statut</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($reservations as $r):
            $aCommence = strtotime($r['date_debut']) <= time(); ?>
            <tr>
                <td><a href="/reservations/<?= $r['id_reservation'] ?>"><?= $r['id_reservation'] ?></a></td>
                <td><?= htmlspecialchars($r['vehicules']) ?><br>
                    <small class="text-muted"><?= (int) $r['nb_vehicules'] ?> véhicule(s) · <?= htmlspecialchars($r['motif']) ?></small></td>
                <td><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($r['date_debut'])) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($r['date_fin'])) ?></td>
                <td class="text-right"><b><?= Tarif::formater($r['total']) ?></b></td>
                <td>
                    <span class="badge badge-<?= htmlspecialchars($r['statut_couleur']) ?>"><?= htmlspecialchars($r['statut_libelle']) ?></span>
                    <?php if ($r['statut'] === 'confirmee' && $aCommence): ?><span class="badge badge-primary">En cours</span><?php endif; ?>
                </td>
                <td class="text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="/reservations/<?= $r['id_reservation'] ?>">Détail</a>
                    <?php if ($r['statut'] === 'en_attente' && $estGestionnaire): ?>
                        <form method="POST" action="/reservations/<?= $r['id_reservation'] ?>/valider" class="d-inline">
                            <button class="btn btn-sm btn-success">Valider</button>
                        </form>
                        <form method="POST" action="/reservations/<?= $r['id_reservation'] ?>/refuser" class="d-inline"
                              onsubmit="return confirm('Refuser cette demande ?')">
                            <button class="btn btn-sm btn-outline-danger">Refuser</button>
                        </form>
                    <?php elseif (in_array($r['statut'], ['en_attente', 'confirmee']) && !$aCommence): ?>
                        <form method="POST" action="/reservations/<?= $r['id_reservation'] ?>/annuler" class="d-inline"
                              onsubmit="return confirm('Annuler cette réservation ?')">
                            <input type="hidden" name="retour" value="/reservations">
                            <button class="btn btn-sm btn-danger">Annuler</button>
                        </form>
                    <?php elseif ($r['statut'] === 'confirmee' && $aCommence): ?>
                        <a class="btn btn-sm btn-success" href="/reservations/<?= $r['id_reservation'] ?>">Rendre</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
