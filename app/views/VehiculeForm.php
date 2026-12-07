<?php
$action = $vehicule ? '/vehicules/' . $vehicule['id_vehicule'] . '/modifier' : '/vehicules/ajouter';
// Petite fonction pour afficher l'erreur d'un champ
function erreur($erreurs, $champ) {
    return isset($erreurs[$champ]) ? '<small class="text-danger">' . htmlspecialchars($erreurs[$champ]) . '</small>' : '';
}
?>
<h2><?= $vehicule ? 'Modifier ' . htmlspecialchars($vehicule['immatriculation']) : 'Ajouter un véhicule' ?></h2>

<form method="POST" action="<?= $action ?>" class="bg-white p-4 rounded shadow-sm">
    <div class="form-row">
        <div class="form-group col-md-4">
            <label>Immatriculation</label>
            <input type="text" name="immatriculation" class="form-control" value="<?= htmlspecialchars($saisie['immatriculation'] ?? '') ?>">
            <?= erreur($erreurs, 'immatriculation') ?>
        </div>
        <div class="form-group col-md-4">
            <label>Marque</label>
            <input type="text" name="marque" class="form-control" value="<?= htmlspecialchars($saisie['marque'] ?? '') ?>">
            <?= erreur($erreurs, 'marque') ?>
        </div>
        <div class="form-group col-md-4">
            <label>Modèle</label>
            <input type="text" name="modele" class="form-control" value="<?= htmlspecialchars($saisie['modele'] ?? '') ?>">
            <?= erreur($erreurs, 'modele') ?>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-4">
            <label>Type</label>
            <select name="id_type" class="form-control">
                <option value="">-- Choisir --</option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= $t['id_type'] ?>" <?= ($saisie['id_type'] ?? '') == $t['id_type'] ? 'selected' : '' ?>><?= htmlspecialchars($t['nom_type']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= erreur($erreurs, 'id_type') ?>
        </div>
        <div class="form-group col-md-4">
            <label>Nombre de places</label>
            <input type="number" name="nb_places" class="form-control" value="<?= htmlspecialchars($saisie['nb_places'] ?? '5') ?>">
            <?= erreur($erreurs, 'nb_places') ?>
        </div>
        <div class="form-group col-md-4">
            <label>Statut</label>
            <select name="statut" class="form-control">
                <option value="disponible" <?= ($saisie['statut'] ?? '') === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                <option value="maintenance" <?= ($saisie['statut'] ?? '') === 'maintenance' ? 'selected' : '' ?>>En maintenance</option>
            </select>
        </div>
    </div>
    <?php if (!$vehicule): ?>
        <div class="form-group">
            <label>Kilométrage actuel</label>
            <input type="number" name="kilometrage" class="form-control" value="<?= htmlspecialchars($saisie['kilometrage'] ?? '0') ?>">
            <?= erreur($erreurs, 'kilometrage') ?>
        </div>
    <?php endif; ?>

    <a href="/vehicules" class="btn btn-secondary">Annuler</a>
    <button type="submit" class="btn btn-primary">Enregistrer</button>
</form>
