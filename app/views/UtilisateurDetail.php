<?php
// Petits calculs pour le résumé
$nbTotal = count($reservations);
$nbParStatut = [];
foreach ($reservations as $r) {
    $nbParStatut[$r['statut_libelle']] = ($nbParStatut[$r['statut_libelle']] ?? 0) + 1;
}
?>
<h2><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></h2>

<div class="row">
    <!-- Informations -->
    <div class="col-md-5 mb-4">
        <div class="bg-white p-4 rounded shadow-sm">
            <h5 class="mb-3">Informations</h5>
            <table class="table table-sm mb-0">
                <tr><th>Nom</th><td><?= htmlspecialchars($u['nom']) ?></td></tr>
                <tr><th>Prénom</th><td><?= htmlspecialchars($u['prenom']) ?></td></tr>
                <tr><th>E-mail</th><td><?= htmlspecialchars($u['email']) ?></td></tr>
                <tr><th>Rôle</th><td><?= htmlspecialchars($u['role']) ?></td></tr>
                <tr>
                    <th>Statut</th>
                    <td>
                        <?php if ($u['est_actif']): ?>
                            <span class="badge badge-success">Actif</span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Inactif</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr><th>Inscrit le</th><td><?= date('d/m/Y à H:i', strtotime($u['date_inscription'])) ?></td></tr>
            </table>
        </div>
    </div>

    <!-- Résumé des réservations -->
    <div class="col-md-7 mb-4">
        <div class="bg-white p-4 rounded shadow-sm">
            <h5 class="mb-3">Réservations : <?= $nbTotal ?></h5>
            <?php if ($nbTotal === 0): ?>
                <p class="text-muted mb-0">Aucune réservation.</p>
            <?php else: ?>
                <?php foreach ($nbParStatut as $libelle => $nb): ?>
                    <span class="mr-3"><?= htmlspecialchars($libelle) ?> : <strong><?= $nb ?></strong></span>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($nbTotal > 0): ?>
<h4>Ses réservations</h4>
<table class="table bg-white shadow-sm">
    <thead class="thead-dark">
    <tr><th>N°</th><th>Véhicules</th><th>Début</th><th>Fin</th><th>Motif</th><th class="text-right">Total</th><th>Statut</th></tr>
    </thead>
    <tbody>
    <?php foreach ($reservations as $r): ?>
        <tr>
            <td><a href="/reservations/<?= $r['id_reservation'] ?>"><?= $r['id_reservation'] ?></a></td>
            <td><?= htmlspecialchars($r['vehicules']) ?></td>
            <td><?= date('d/m/Y H:i', strtotime($r['date_debut'])) ?></td>
            <td><?= date('d/m/Y H:i', strtotime($r['date_fin'])) ?></td>
            <td><?= htmlspecialchars($r['motif']) ?></td>
            <td class="text-right"><?= \app\utils\Tarif::formater($r['total']) ?></td>
            <td><span class="badge badge-<?= htmlspecialchars($r['statut_couleur']) ?>"><?= htmlspecialchars($r['statut_libelle']) ?></span></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<a href="/admin/utilisateurs" class="btn btn-secondary mb-4">Retour à la liste</a>
