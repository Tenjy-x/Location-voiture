<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Toutes les réservations</h2>
</div>

<?php if (empty($reservations)): ?>
    <div class="alert alert-info">Aucune réservation pour l'instant.</div>
<?php else: ?>
    <table class="table bg-white shadow-sm">
        <thead class="thead-dark">
        <tr><th>Véhicule</th><th>Demandeur</th><th>Du</th><th>Au</th><th>Prix</th><th>Motif</th><th>Statut</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($reservations as $r):
            $aCommence = strtotime($r['date_debut']) <= time(); ?>
            <tr>
                <td><a href="/vehicules/<?= $r['id_vehicule'] ?>"><?= htmlspecialchars($r['immatriculation']) ?></a><br>
                    <small><?= htmlspecialchars($r['marque'] . ' ' . $r['modele']) ?></small></td>
                <td><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($r['date_debut'])) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($r['date_fin'])) ?></td>
                <td>
                <?= \app\utils\Tarif::formater(\app\utils\Tarif::total($r['date_debut'], $r['date_fin'], $r['prix_jour'])) ?><br>
                <small class="text-muted">
                    <?= \app\utils\Tarif::formater($r['prix_jour']) ?>/j ×
                    <?= \app\utils\Tarif::nombreJours($r['date_debut'], $r['date_fin']) ?> j
                </small>
                </td>
                <td><?= htmlspecialchars($r['motif']) ?></td>
                <td>
                    <span class="badge badge-<?= htmlspecialchars($r['statut_couleur']) ?>"><?= htmlspecialchars($r['statut_libelle']) ?></span>
                    <?php if ($r['statut'] === 'confirmee' && $aCommence): ?><span class="badge badge-primary">En cours</span><?php endif; ?>
                </td>
                <td>
                    <?php if ($r['statut'] === 'en_attente'): ?>
                        <form method="POST" action="/reservations/<?= $r['id_reservation'] ?>/valider" class="d-inline">
                            <button class="btn btn-sm btn-success">Valider</button>
                        </form>
                        <form method="POST" action="/reservations/<?= $r['id_reservation'] ?>/refuser" class="d-inline"
                              onsubmit="return confirm('Refuser cette demande ?')">
                            <button class="btn btn-sm btn-outline-danger">Refuser</button>
                        </form>
                    <?php elseif ($r['statut'] === 'confirmee' && !$aCommence): ?>
                        <form method="POST" action="/reservations/<?= $r['id_reservation'] ?>/annuler"
                              onsubmit="return confirm('Annuler cette réservation ?')">
                            <input type="hidden" name="retour" value="/reservations">
                            <button class="btn btn-sm btn-danger">Annuler</button>
                        </form>
                    <?php elseif ($r['statut'] === 'confirmee' && $aCommence): ?>
                        <form method="POST" action="/reservations/<?= $r['id_reservation'] ?>/terminer" class="form-inline">
                            <input type="hidden" name="retour" value="/reservations">
                            <input type="number" name="km_retour" class="form-control form-control-sm mr-1 champ-km" placeholder="Km au retour" required>
                            <button class="btn btn-sm btn-success">Rendre</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
