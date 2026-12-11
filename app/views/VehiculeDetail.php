<?php $estGestionnaire = in_array($utilisateur['role'], ['gestionnaire', 'admin']); ?>
<a href="/vehicules" class="btn btn-link pl-0">‹ Retour à la liste</a>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2><?= htmlspecialchars($vehicule['marque'] . ' ' . $vehicule['modele']) ?>
        <small class="text-muted"><?= htmlspecialchars($vehicule['immatriculation']) ?></small></h2>
    <div>
        <?php if ($vehicule['statut'] === 'disponible'): ?>
            <a class="btn btn-primary" href="/reservations/nouvelle?vehicule=<?= $vehicule['id_vehicule'] ?>">Réserver</a>
        <?php endif; ?>
        <?php if ($estGestionnaire): ?>
            <a class="btn btn-warning" href="/vehicules/<?= $vehicule['id_vehicule'] ?>/modifier">Modifier</a>
            <a class="btn btn-danger" href="/vehicules/<?= $vehicule['id_vehicule'] ?>/supprimer">Supprimer</a>
            <?php if ($utilisateur['role'] === 'admin'): ?>
                <a class="btn btn-outline-danger" href="/vehicules/<?= $vehicule['id_vehicule'] ?>/supprimer-definitif">Supprimer définitivement</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-5">
        <div class="card mb-4">
            <div class="card-header">Informations</div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item">Type : <b><?= htmlspecialchars($vehicule['nom_type']) ?></b></li>
                <li class="list-group-item">Tarif : <b><?= \app\utils\Tarif::formater($vehicule['prix_jour']) ?> / jour</b></li>
                <li class="list-group-item">Places : <b><?= $vehicule['nb_places'] ?></b></li>
                <li class="list-group-item">Kilométrage : <b><?= number_format($vehicule['kilometrage'], 0, ',', ' ') ?> km</b></li>
                <li class="list-group-item">Statut : <b><?= htmlspecialchars($vehicule['statut']) ?></b></li>
            </ul>
        </div>

        <div class="card mb-4">
            <div class="card-header">Historique du kilométrage</div>
            <table class="table table-sm mb-0">
                <?php foreach ($kilometrage as $k): ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($k['date_releve'])) ?></td>
                        <td class="text-right"><?= number_format($k['kilometrage'], 0, ',', ' ') ?> km</td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card mb-4">
            <div class="card-header">Réservations à venir</div>
            <?php if (empty($aVenir)): ?>
                <div class="card-body text-muted">Aucune réservation à venir.</div>
            <?php else: ?>
                <table class="table table-sm mb-0">
                    <tr><th>Du</th><th>Au</th><th>Par</th><th>Statut</th><th>Tarif/jour</th></tr>
                    <?php foreach ($aVenir as $r): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($r['date_debut'])) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($r['date_fin'])) ?></td>
                            <td><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?></td>
                            <td><span class="badge badge-<?= htmlspecialchars($r['statut_couleur']) ?>"><?= htmlspecialchars($r['statut_libelle']) ?></span></td>
                            <td><?= \app\utils\Tarif::formater($r['prix_jour']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>

        <div class="card mb-4">
            <div class="card-header">Historique des réservations</div>
            <?php if (empty($historique)): ?>
                <div class="card-body text-muted">Pas encore d'historique.</div>
            <?php else: ?>
                <table class="table table-sm mb-0">
                    <tr><th>Du</th><th>Au</th><th>Par</th><th>Statut</th><th>Km parcourus</th></tr>
                    <?php foreach ($historique as $r): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($r['date_debut'])) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($r['date_fin'])) ?></td>
                            <td><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?></td>
                            <td><span class="badge badge-<?= htmlspecialchars($r['statut_couleur']) ?>"><?= htmlspecialchars($r['statut_libelle']) ?></span></td>
                            <td><?= $r['km_retour'] !== null ? ($r['km_retour'] - $r['km_depart']) . ' km' : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
