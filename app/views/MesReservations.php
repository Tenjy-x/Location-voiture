<?php use app\utils\Tarif; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Mes réservations</h2>
    <a class="btn btn-primary" href="/reservations/nouvelle">+ Nouvelle réservation</a>
</div>

<?php if (empty($reservations)): ?>
    <div class="alert alert-info">Vous n'avez aucune réservation. <a href="/vehicules">Voir les véhicules</a></div>
<?php else: ?>
    <table class="table bg-white shadow-sm">
        <thead class="thead-dark">
        <tr><th>N°</th><th>Véhicules</th><th>Du</th><th>Au</th><th>Motif</th><th class="text-right">Total</th><th>Statut</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($reservations as $r):
            $aCommence = strtotime($r['date_debut']) <= time(); ?>
            <tr>
                <td><a href="/reservations/<?= $r['id_reservation'] ?>"><?= $r['id_reservation'] ?></a></td>
                <td><?= htmlspecialchars($r['vehicules']) ?><br>
                    <small class="text-muted"><?= (int) $r['nb_vehicules'] ?> véhicule(s)</small></td>
                <td><?= date('d/m/Y H:i', strtotime($r['date_debut'])) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($r['date_fin'])) ?></td>
                <td><?= htmlspecialchars($r['motif']) ?></td>
                <td class="text-right"><b><?= Tarif::formater($r['total']) ?></b></td>
                <td>
                    <!-- libellé et couleur viennent de la table statut_reservation -->
                    <span class="badge badge-<?= htmlspecialchars($r['statut_couleur']) ?>"><?= htmlspecialchars($r['statut_libelle']) ?></span>
                    <?php if ($r['statut'] === 'confirmee' && $aCommence): ?><span class="badge badge-primary">En cours</span><?php endif; ?>
                </td>
                <td class="text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="/reservations/<?= $r['id_reservation'] ?>">Détail</a>
                    <?php if (in_array($r['statut'], ['en_attente', 'confirmee']) && !$aCommence): ?>
                        <form method="POST" action="/reservations/<?= $r['id_reservation'] ?>/annuler" class="d-inline"
                              onsubmit="return confirm('Annuler cette réservation ?')">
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
