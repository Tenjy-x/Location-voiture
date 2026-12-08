<?php
function erreurChamp($erreurs, $champ) {
    return isset($erreurs[$champ]) ? '<small class="text-danger">' . htmlspecialchars($erreurs[$champ]) . '</small>' : '';
}
?>
<h2>Nouvelle réservation</h2>

<?php if (!empty($conflits)): ?>
    <!-- Conflit détecté par le serveur -->
    <div class="alert alert-danger">
        <b>Conflit : ce véhicule est déjà réservé sur ce créneau.</b>
        <ul class="mb-0">
            <?php foreach ($conflits as $c): ?>
                <li>du <?= date('d/m/Y H:i', strtotime($c['date_debut'])) ?> au <?= date('d/m/Y H:i', strtotime($c['date_fin'])) ?></li>
            <?php endforeach; ?>
        </ul>
        Choisissez d'autres dates ou un autre véhicule.
    </div>
<?php endif; ?>

<form method="POST" action="/reservations/nouvelle" class="bg-white p-4 rounded shadow-sm">
    <div class="form-group">
        <label>Véhicule</label>
        <select name="id_vehicule" class="form-control">
            <option value="">-- Choisir un véhicule --</option>
            <?= htmlspecialchars($v['immatriculation'] . ' - ' . $v['marque'] . ' ' . $v['modele']
            . ' — ' . $v['nom_type'] . ' — ' . \app\utils\Tarif::formater($v['prix_jour']) . '/j') ?>
            <?php foreach ($vehicules as $v): ?>
                <option value="<?= $v['id_vehicule'] ?>" <?= $saisie['id_vehicule'] == $v['id_vehicule'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($v['immatriculation'] . ' - ' . $v['marque'] . ' ' . $v['modele']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= erreurChamp($erreurs, 'id_vehicule') ?>
    </div>
    <div class="form-row">
        <div class="form-group col-md-6">
            <label>Début</label>
            <input type="datetime-local" name="date_debut" class="form-control" value="<?= htmlspecialchars($saisie['date_debut']) ?>">
            <?= erreurChamp($erreurs, 'date_debut') ?>
        </div>
        <div class="form-group col-md-6">
            <label>Fin</label>
            <input type="datetime-local" name="date_fin" class="form-control" value="<?= htmlspecialchars($saisie['date_fin']) ?>">
            <?= erreurChamp($erreurs, 'date_fin') ?>
        </div>
    </div>
    <div class="form-group">
        <label>Motif du déplacement</label>
        <input type="text" name="motif" class="form-control" value="<?= htmlspecialchars($saisie['motif']) ?>">
        <?= erreurChamp($erreurs, 'motif') ?>
    </div>

    <a href="/mes-reservations" class="btn btn-secondary">Annuler</a>
    <button type="submit" class="btn btn-primary">Réserver</button>
</form>
