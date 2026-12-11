<?php
use app\utils\Tarif;

function erreurChamp($erreurs, $champ) {
    return isset($erreurs[$champ]) ? '<small class="text-danger">' . htmlspecialchars($erreurs[$champ]) . '</small>' : '';
}
?>
<h2>Nouvelle réservation</h2>

<?php if (!empty($conflits)): ?>
    <!-- Conflit détecté par le serveur -->
    <div class="alert alert-danger">
        <b>Conflit : certains véhicules sont déjà réservés sur ce créneau.</b>
        <ul class="mb-0">
            <?php foreach ($conflits as $c): ?>
                <li><b><?= htmlspecialchars($c['immatriculation']) ?></b> :
                    du <?= date('d/m/Y H:i', strtotime($c['date_debut'])) ?> au <?= date('d/m/Y H:i', strtotime($c['date_fin'])) ?></li>
            <?php endforeach; ?>
        </ul>
        Décochez ces véhicules ou choisissez d'autres dates.
    </div>
<?php endif; ?>

<form method="POST" action="/reservations/nouvelle" class="bg-white p-4 rounded shadow-sm">
    <div class="form-row">
        <div class="form-group col-md-6">
            <label>Début</label>
            <input type="datetime-local" name="date_debut" id="date_debut" class="form-control" value="<?= htmlspecialchars($saisie['date_debut']) ?>">
            <?= erreurChamp($erreurs, 'date_debut') ?>
        </div>
        <div class="form-group col-md-6">
            <label>Fin</label>
            <input type="datetime-local" name="date_fin" id="date_fin" class="form-control" value="<?= htmlspecialchars($saisie['date_fin']) ?>">
            <?= erreurChamp($erreurs, 'date_fin') ?>
        </div>
    </div>
    <div class="form-group">
        <label>Motif du déplacement</label>
        <input type="text" name="motif" class="form-control" value="<?= htmlspecialchars($saisie['motif']) ?>">
        <?= erreurChamp($erreurs, 'motif') ?>
    </div>

    <!-- Les lignes de la réservation : un véhicule par case cochée -->
    <label>Véhicules <small class="text-muted">(un ou plusieurs)</small></label>
    <?= erreurChamp($erreurs, 'vehicules') ?>
    <div class="liste-vehicules border rounded mb-3">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light">
            <tr><th></th><th>Immatriculation</th><th>Véhicule</th><th>Type</th><th>Places</th><th class="text-right">Prix / jour</th></tr>
            </thead>
            <tbody>
            <?php foreach ($vehicules as $v): ?>
                <tr>
                    <td>
                        <input type="checkbox" name="vehicules[]" value="<?= $v['id_vehicule'] ?>" id="v<?= $v['id_vehicule'] ?>"
                               class="choix-vehicule" data-prix="<?= (int) $v['prix_jour'] ?>"
                               <?= in_array($v['id_vehicule'], $saisie['vehicules']) ? 'checked' : '' ?>>
                    </td>
                    <td><label for="v<?= $v['id_vehicule'] ?>" class="mb-0"><?= htmlspecialchars($v['immatriculation']) ?></label></td>
                    <td><?= htmlspecialchars($v['marque'] . ' ' . $v['modele']) ?></td>
                    <td><?= htmlspecialchars($v['nom_type']) ?></td>
                    <td><?= (int) $v['nb_places'] ?></td>
                    <td class="text-right"><?= Tarif::formater($v['prix_jour']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Total estimé : calculé dans le navigateur pour information. Le vrai total est calculé par le serveur. -->
    <div class="alert alert-light border d-flex justify-content-between align-items-center">
        <span><span id="nb-vehicules">0</span> véhicule(s) × <span id="nb-jours">0</span> jour(s)</span>
        <span>Total estimé : <b id="total-estime">0 Ar</b></span>
    </div>

    <a href="/mes-reservations" class="btn btn-secondary">Annuler</a>
    <button type="submit" class="btn btn-primary">Envoyer la demande</button>
</form>

<script>
    // Même calcul que Tarif::nombreJours() : nombre de jours entamés (au moins 1)
    function nombreJours() {
        var debut = new Date(document.getElementById('date_debut').value);
        var fin = new Date(document.getElementById('date_fin').value);
        var secondes = (fin - debut) / 1000;
        if (isNaN(secondes) || secondes <= 0) return 0;
        return Math.max(1, Math.ceil(secondes / 86400));
    }

    function majTotal() {
        var jours = nombreJours();
        var nb = 0, total = 0;
        document.querySelectorAll('.choix-vehicule:checked').forEach(function (c) {
            nb++;
            total += parseInt(c.dataset.prix, 10) * jours;
        });
        document.getElementById('nb-vehicules').textContent = nb;
        document.getElementById('nb-jours').textContent = jours;
        document.getElementById('total-estime').textContent = total.toLocaleString('fr-FR') + ' Ar';
    }

    document.querySelectorAll('.choix-vehicule, #date_debut, #date_fin').forEach(function (el) {
        el.addEventListener('change', majTotal);
    });
    majTotal();
</script>
