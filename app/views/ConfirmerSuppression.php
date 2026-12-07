<h2><?= $definitive ? 'Supprimer définitivement' : 'Supprimer' ?> le véhicule</h2>

<div class="card mb-4">
    <div class="card-body">
        <p class="mb-1"><b><?= htmlspecialchars($vehicule['immatriculation']) ?></b> —
            <?= htmlspecialchars($vehicule['marque'] . ' ' . $vehicule['modele']) ?></p>
        <p class="mb-0 text-muted">Type : <?= htmlspecialchars($vehicule['nom_type']) ?>
            · <?= $nbReservations ?> réservation(s) au total
            · <?= $nbAVenir ?> à venir</p>
    </div>
</div>

<?php if ($definitive): ?>
    <?php if ($nbReservations > 0): ?>
        <div class="alert alert-danger">
            Suppression définitive impossible : ce véhicule a <?= $nbReservations ?> réservation(s).
            Elle effacerait l'historique. Utilisez plutôt la suppression logique.
        </div>
        <a href="/vehicules/<?= $vehicule['id_vehicule'] ?>" class="btn btn-secondary">Retour</a>
    <?php else: ?>
        <div class="alert alert-warning">
            Action <b>irréversible</b> : le véhicule et son relevé de kilométrage seront supprimés.
        </div>
        <form method="POST" action="<?= htmlspecialchars($action) ?>"
              onsubmit="return confirm('Supprimer définitivement ce véhicule ?')">
            <button class="btn btn-danger">Supprimer définitivement</button>
            <a href="/vehicules/<?= $vehicule['id_vehicule'] ?>" class="btn btn-secondary">Annuler</a>
        </form>
    <?php endif; ?>
<?php else: ?>
    <?php if ($nbAVenir > 0): ?>
        <div class="alert alert-danger">
            Suppression impossible : ce véhicule a <?= $nbAVenir ?> réservation(s) à venir.
            Annulez-les d'abord.
        </div>
        <a href="/vehicules/<?= $vehicule['id_vehicule'] ?>" class="btn btn-secondary">Retour</a>
    <?php else: ?>
        <div class="alert alert-warning">
            Le véhicule ne sera plus visible ni réservable, mais son historique est conservé.
        </div>
        <form method="POST" action="<?= htmlspecialchars($action) ?>"
              onsubmit="return confirm('Supprimer ce véhicule ?')">
            <button class="btn btn-danger">Supprimer</button>
            <a href="/vehicules/<?= $vehicule['id_vehicule'] ?>" class="btn btn-secondary">Annuler</a>
        </form>
    <?php endif; ?>
<?php endif; ?>
