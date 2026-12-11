<?php
use app\utils\Tarif;

$r = $reservation;
$aCommence = strtotime($r['date_debut']) <= time();
$estGestionnaire = $utilisateur['role'] === 'gestionnaire';
$peutAnnuler = in_array($r['statut'], ['en_attente', 'confirmee']) && !$aCommence;
$peutRendre = $r['statut'] === 'confirmee' && $aCommence;
$nbJours = Tarif::nombreJours($r['date_debut'], $r['date_fin']);
$retour = '/reservations/' . $r['id_reservation'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Réservation n°<?= $r['id_reservation'] ?>
        <span class="badge badge-<?= htmlspecialchars($r['statut_couleur']) ?> align-middle"><?= htmlspecialchars($r['statut_libelle']) ?></span>
        <?php if ($r['statut'] === 'confirmee' && $aCommence): ?><span class="badge badge-primary align-middle">En cours</span><?php endif; ?>
    </h2>
    <div>
        <?php if ($estGestionnaire && $r['statut'] === 'en_attente'): ?>
            <form method="POST" action="/reservations/<?= $r['id_reservation'] ?>/valider" class="d-inline">
                <input type="hidden" name="retour" value="<?= $retour ?>">
                <button class="btn btn-success">Valider</button>
            </form>
            <form method="POST" action="/reservations/<?= $r['id_reservation'] ?>/refuser" class="d-inline"
                  onsubmit="return confirm('Refuser cette demande ?')">
                <input type="hidden" name="retour" value="<?= $retour ?>">
                <button class="btn btn-outline-danger">Refuser</button>
            </form>
        <?php endif; ?>
        <?php if ($peutAnnuler): ?>
            <form method="POST" action="/reservations/<?= $r['id_reservation'] ?>/annuler" class="d-inline"
                  onsubmit="return confirm('Annuler toute la réservation ?')">
                <input type="hidden" name="retour" value="<?= $retour ?>">
                <button class="btn btn-danger">Annuler la réservation</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header">Informations</div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item">Demandeur : <b><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?></b></li>
                <li class="list-group-item">Du : <b><?= date('d/m/Y H:i', strtotime($r['date_debut'])) ?></b></li>
                <li class="list-group-item">Au : <b><?= date('d/m/Y H:i', strtotime($r['date_fin'])) ?></b></li>
                <li class="list-group-item">Durée facturée : <b><?= $nbJours ?> jour(s)</b></li>
                <li class="list-group-item">Motif : <b><?= htmlspecialchars($r['motif']) ?></b></li>
                <li class="list-group-item">Demandée le : <?= date('d/m/Y H:i', strtotime($r['date_reservation'])) ?></li>
            </ul>
        </div>

        <div class="card shadow-sm mt-4">
            <div class="card-header">Historique des statuts</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($historique as $h): ?>
                    <li class="list-group-item">
                        <?php if ($h['ancien_libelle']): ?>
                            <span class="badge badge-<?= htmlspecialchars($h['ancien_couleur']) ?>"><?= htmlspecialchars($h['ancien_libelle']) ?></span>
                            &rarr;
                        <?php endif; ?>
                        <span class="badge badge-<?= htmlspecialchars($h['couleur']) ?>"><?= htmlspecialchars($h['libelle']) ?></span>
                        <small class="text-muted d-block mt-1">
                            <?= date('d/m/Y H:i', strtotime($h['date_changement'])) ?>
                            <?php if ($h['prenom']): ?>
                                · par <?= htmlspecialchars($h['prenom'] . ' ' . $h['nom']) ?> (<?= htmlspecialchars($h['role']) ?>)
                            <?php endif; ?>
                        </small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <div class="col-md-8 mb-4">
        <div class="card shadow-sm">
            <div class="card-header">Véhicules réservés</div>
            <table class="table mb-0">
                <thead class="thead-light">
                <tr>
                    <th>Véhicule</th>
                    <th class="text-right">Prix / jour</th>
                    <th class="text-right">Jours</th>
                    <th class="text-right">Sous-total</th>
                    <th>Retour</th>
                    <?php if ($modifiable): ?><th></th><?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($lignes as $l): ?>
                    <tr>
                        <td>
                            <a href="/vehicules/<?= $l['id_vehicule'] ?>"><?= htmlspecialchars($l['immatriculation']) ?></a><br>
                            <small class="text-muted"><?= htmlspecialchars($l['marque'] . ' ' . $l['modele'] . ' · ' . $l['nom_type']) ?></small>
                        </td>
                        <td class="text-right"><?= Tarif::formater($l['prix_jour']) ?></td>
                        <td class="text-right"><?= (int) $l['nb_jours'] ?></td>
                        <td class="text-right"><b><?= Tarif::formater($l['sous_total']) ?></b></td>
                        <td>
                            <?php if ($l['km_retour'] !== null): ?>
                                <span class="badge badge-success">Rendu</span>
                                <small class="text-muted d-block"><?= number_format($l['km_retour'] - $l['km_depart'], 0, ',', ' ') ?> km parcourus</small>
                            <?php elseif ($peutRendre): ?>
                                <form method="POST" action="/reservations/<?= $r['id_reservation'] ?>/lignes/<?= $l['id_ligne'] ?>/rendre" class="form-inline">
                                    <input type="number" name="km_retour" class="form-control form-control-sm mr-1 champ-km"
                                           placeholder="≥ <?= (int) $l['kilometrage'] ?>" min="<?= (int) $l['kilometrage'] ?>" required>
                                    <button class="btn btn-sm btn-success">Rendre</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($modifiable): ?>
                            <td class="text-right">
                                <?php if (count($lignes) > 1): ?>
                                    <form method="POST" action="/reservations/<?= $r['id_reservation'] ?>/lignes/<?= $l['id_ligne'] ?>/retirer"
                                          onsubmit="return confirm('Retirer ce véhicule de la réservation ?')">
                                        <button class="btn btn-sm btn-outline-danger">Retirer</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                <tr class="table-active">
                    <th colspan="3" class="text-right">Total</th>
                    <th class="text-right h5 mb-0"><?= Tarif::formater($r['total']) ?></th>
                    <th colspan="<?= $modifiable ? 2 : 1 ?>"></th>
                </tr>
                </tfoot>
            </table>
        </div>

        <?php if ($modifiable): ?>
            <form method="POST" action="/reservations/<?= $r['id_reservation'] ?>/vehicules" class="card card-body shadow-sm mt-3">
                <label class="mb-2">Ajouter un véhicule à cette réservation</label>
                <div class="form-row">
                    <div class="col">
                        <select name="id_vehicule" class="form-control" required>
                            <option value="">-- Choisir un véhicule --</option>
                            <?php foreach ($ajoutables as $v): ?>
                                <option value="<?= $v['id_vehicule'] ?>">
                                    <?= htmlspecialchars($v['immatriculation'] . ' - ' . $v['marque'] . ' ' . $v['modele'] . ' (' . $v['nom_type'] . ', '
                                        . Tarif::formater($v['prix_jour']) . '/j)') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-primary">Ajouter</button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
