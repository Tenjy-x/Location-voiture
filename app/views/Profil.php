<?php
// Affiche le message d'erreur d'un champ
function erreurProfil($erreurs, $champ) {
    return isset($erreurs[$champ]) ? '<small class="text-danger">' . htmlspecialchars($erreurs[$champ]) . '</small>' : '';
}
?>
<h2>Mon profil</h2>

<div class="row">
    <!-- Informations personnelles -->
    <div class="col-md-6 mb-4">
        <form method="POST" action="/profil" class="bg-white p-4 rounded shadow-sm">
            <h5 class="mb-3">Mes informations</h5>
            <div class="form-group">
                <label>Nom</label>
                <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($saisie['nom'] ?? '') ?>">
                <?= erreurProfil($erreursInfos, 'nom') ?>
            </div>
            <div class="form-group">
                <label>Prénom</label>
                <input type="text" name="prenom" class="form-control" value="<?= htmlspecialchars($saisie['prenom'] ?? '') ?>">
                <?= erreurProfil($erreursInfos, 'prenom') ?>
            </div>
            <div class="form-group">
                <label>E-mail</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($saisie['email'] ?? '') ?>">
                <?= erreurProfil($erreursInfos, 'email') ?>
            </div>
            <div class="form-group">
                <label>Rôle</label>
                <!-- Affiché seulement : pas de champ "name", donc jamais envoyé -->
                <input type="text" class="form-control" value="<?= htmlspecialchars($user['role']) ?>" disabled>
                <small class="text-muted">Seul un administrateur peut changer le rôle.</small>
            </div>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </form>
    </div>

    <!-- Mot de passe -->
    <div class="col-md-6 mb-4">
        <form method="POST" action="/profil/mot-de-passe" class="bg-white p-4 rounded shadow-sm">
            <h5 class="mb-3">Changer le mot de passe</h5>
            <div class="form-group">
                <label>Ancien mot de passe</label>
                <input type="password" name="ancien" class="form-control">
                <?= erreurProfil($erreursMdp, 'ancien') ?>
            </div>
            <div class="form-group">
                <label>Nouveau mot de passe</label>
                <input type="password" name="nouveau" class="form-control">
                <?= erreurProfil($erreursMdp, 'nouveau') ?>
            </div>
            <div class="form-group">
                <label>Confirmer le nouveau mot de passe</label>
                <input type="password" name="confirmation" class="form-control">
                <?= erreurProfil($erreursMdp, 'confirmation') ?>
            </div>
            <button type="submit" class="btn btn-warning">Changer le mot de passe</button>
        </form>
    </div>
</div>
