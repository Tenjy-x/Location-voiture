<?php
$nomsMois = ['01' => 'Janvier', '02' => 'Février', '03' => 'Mars', '04' => 'Avril', '05' => 'Mai', '06' => 'Juin',
             '07' => 'Juillet', '08' => 'Août', '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre'];
$estGestion = in_array($utilisateur['role'], ['gestionnaire', 'admin']);
$libelleMois = $nomsMois[substr($mois, 5, 2)] . ' ' . substr($mois, 0, 4);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a class="btn btn-outline-secondary" href="/tableau-de-bord?mois=<?= $moisPrec ?>">‹ Mois précédent</a>
    <h2>Tableau de bord — <?= $libelleMois ?></h2>
    <a class="btn btn-outline-secondary" href="/tableau-de-bord?mois=<?= $moisSuiv ?>">Mois suivant ›</a>
</div>

<!-- Indicateurs (chacun daté) -->
<div class="row">
    <div class="col-6 col-md-4 mb-3">
        <div class="card border-info h-100 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Véhicules disponibles <b>(maintenant)</b></div>
                <div class="display-4"><?= (int) $disponibles ?></div>
                <div class="small text-muted">sur <?= (int) $totalActifs ?> véhicules actifs</div>
                <a class="small" href="/vehicules?dispo=disponible">Voir la liste →</a>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 mb-3">
        <div class="card border-warning h-100 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">En maintenance <b>(actuellement)</b></div>
                <div class="display-4"><?= (int) $maintenance ?></div>
                <a class="small" href="/vehicules?dispo=maintenance">Voir la liste →</a>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 mb-3">
        <div class="card border-primary h-100 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Réservations <b>(aujourd'hui)</b></div>
                <div class="display-4"><?= (int) $reservationsJour ?></div>
                <a class="small" href="/calendrier">Voir le calendrier →</a>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 mb-3">
        <div class="card border-secondary h-100 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Réservations <b>(<?= $libelleMois ?>)</b></div>
                <div class="display-4"><?= (int) $reservationsPeriode ?></div>
                <a class="small" href="<?= $estGestion ? '/reservations' : '/mes-reservations' ?>">Voir les réservations →</a>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 mb-3">
        <div class="card border-success h-100 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Chiffre d'affaires <b>(<?= $libelleMois ?>)</b></div>
                <div class="h2 mb-1"><?= \app\utils\Tarif::formater($chiffreAffaires) ?></div>
                <div class="small text-muted">confirmées + terminées</div>
                <a class="small" href="/reservations">Voir les réservations →</a>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 mb-3">
        <div class="card border-danger h-100 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Réservations en attente <b>(à traiter)</b></div>
                <div class="display-4"><?= (int) $enAttente ?></div>
                <a class="small" href="/reservations">Traiter les demandes →</a>
            </div>
        </div>
    </div>
</div>

<?php if ($estGestion): ?>
    <!-- Alertes : véhicules non rendus après la date de fin -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header <?= empty($retards) ? 'bg-white' : 'bg-danger text-white' ?>">
            <b>Alertes — réservations en retard</b>
            <?php if (!empty($retards)): ?>
                <span class="badge badge-light"><?= count($retards) ?></span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($retards)): ?>
                <p class="text-muted mb-0">Aucun véhicule en retard. 👍</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="thead-light">
                        <tr>
                            <th>Véhicule</th>
                            <th>Demandeur</th>
                            <th>Fin prévue</th>
                            <th>Retard</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($retards as $r): ?>
                            <?php
                            $secondes = time() - strtotime($r['date_fin']);
                            $nbJours  = max(0, (int) floor($secondes / 86400));
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($r['immatriculation'] . ' ' . $r['marque'] . ' ' . $r['modele']) ?></td>
                                <td><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($r['date_fin'])) ?></td>
                                <td><span class="badge badge-danger"><?= $nbJours ?> j</span></td>
                                <td><a class="btn btn-sm btn-outline-primary" href="/reservations/<?= (int) $r['id_reservation'] ?>">Voir la réservation</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="text-muted small mt-2 mb-0">Pensez à saisir le retour de ces véhicules (bouton « Rendre » dans la réservation).</p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Graphique : barres CSS, sans librairie -->
<div class="card mb-4 shadow-sm">
    <div class="card-body">
        <h5 class="card-title mb-1">Réservations démarrant chaque jour — <?= $libelleMois ?></h5>
        <p class="text-muted small mb-3">
            <?= (int) $reservationsPeriode ?> réservation(s) sur la période (hors annulées).
        </p>
        <div class="d-flex align-items-end" style="height: 170px; gap: 3px;">
            <?php foreach ($jours as $date => $total): ?>
                <?php $hauteur = $total > 0 ? max(4, (int) round($total / $maxJour * 140)) : 0; ?>
                <div class="flex-fill text-center" title="<?= $date ?> : <?= (int) $total ?> réservation(s)">
                    <div class="bg-primary rounded-top" style="height: <?= $hauteur ?>px;"></div>
                    <div class="text-muted" style="font-size: 10px;"><?= (int) substr($date, 8, 2) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Raccourcis selon le rôle -->
<div class="card shadow-sm">
    <div class="card-body">
        <h5 class="card-title">Actions rapides</h5>
        <a href="/reservations/nouvelle" class="btn btn-primary mr-2 mb-2">Réserver un véhicule</a>
        <a href="/calendrier" class="btn btn-outline-primary mr-2 mb-2">Calendrier</a>
        <?php if ($estGestion): ?>
            <a href="/vehicules/ajouter" class="btn btn-success mr-2 mb-2">+ Ajouter un véhicule</a>
            <a href="/reservations" class="btn btn-outline-secondary mr-2 mb-2">Toutes les réservations</a>
        <?php endif; ?>
        <?php if ($utilisateur['role'] === 'admin'): ?>
            <a href="/admin/utilisateurs" class="btn btn-outline-dark mb-2">Utilisateurs</a>
        <?php endif; ?>
    </div>
</div>