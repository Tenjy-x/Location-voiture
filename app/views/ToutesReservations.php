<?php
use app\utils\Tarif;

$estGestionnaire = $utilisateur['role'] === 'gestionnaire';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Toutes les réservations</h2>
</div>

<?php if (empty($reservations)): ?>
    <div class="alert alert-info">Aucune réservation pour l'instant.</div>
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
