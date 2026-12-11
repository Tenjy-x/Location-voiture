<?php
use app\utils\Langue;

function erreurProfil($erreurs, $champ) {
    return isset($erreurs[$champ]) ? '<small class="text-danger">' . htmlspecialchars($erreurs[$champ]) . '</small>' : '';
}
?>
<h2><?= Langue::t('profil.titre') ?></h2>

<div class="row">
    <div class="col-md-6 mb-4">
        <form method="POST" action="/profil" class="bg-white p-4 rounded shadow-sm">
            <h5 class="mb-3"><?= Langue::t('profil.infos') ?></h5>
            <div class="form-group">
                <label><?= Langue::t('profil.nom') ?></label>
                <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($saisie['nom'] ?? '') ?>">
                <?= erreurProfil($erreursInfos, 'nom') ?>
            </div>
            <div class="form-group">
                <label><?= Langue::t('profil.prenom') ?></label>
                <input type="text" name="prenom" class="form-control" value="<?= htmlspecialchars($saisie['prenom'] ?? '') ?>">
                <?= erreurProfil($erreursInfos, 'prenom') ?>
            </div>
            <div class="form-group">
                <label><?= Langue::t('profil.email') ?></label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($saisie['email'] ?? '') ?>">
                <?= erreurProfil($erreursInfos, 'email') ?>
            </div>
            <div class="form-group">
                <label><?= Langue::t('profil.role') ?></label>
                <!-- Pas de name : le rôle n'est jamais envoyé -->
                <input type="text" class="form-control" value="<?= htmlspecialchars($user['role']) ?>" disabled>
                <small class="text-muted"><?= Langue::t('profil.role_aide') ?></small>
            </div>
            <button type="submit" class="btn btn-primary"><?= Langue::t('bouton.enregistrer') ?></button>
        </form>
    </div>

    <div class="col-md-6 mb-4">
        <form method="POST" action="/profil/mot-de-passe" class="bg-white p-4 rounded shadow-sm">
            <h5 class="mb-3"><?= Langue::t('profil.mdp') ?></h5>
            <div class="form-group">
                <label><?= Langue::t('profil.ancien') ?></label>
                <input type="password" name="ancien" class="form-control">
                <?= erreurProfil($erreursMdp, 'ancien') ?>
            </div>
            <div class="form-group">
                <label><?= Langue::t('profil.nouveau') ?></label>
                <input type="password" name="nouveau" class="form-control">
                <?= erreurProfil($erreursMdp, 'nouveau') ?>
            </div>
            <div class="form-group">
                <label><?= Langue::t('profil.confirmation') ?></label>
                <input type="password" name="confirmation" class="form-control">
                <?= erreurProfil($erreursMdp, 'confirmation') ?>
            </div>
            <button type="submit" class="btn btn-warning"><?= Langue::t('bouton.changer_mdp') ?></button>
        </form>
    </div>

    <div class="col-md-6 mb-4">
        <form method="POST" action="/profil/preferences" class="bg-white p-4 rounded shadow-sm">
            <h5 class="mb-3"><?= Langue::t('profil.preferences') ?></h5>
            <div class="form-group">
                <label><?= Langue::t('profil.langue') ?></label>
                <select name="langue" class="form-control">
                    <option value="fr" <?= $preferences['langue'] === 'fr' ? 'selected' : '' ?>>Français</option>
                    <option value="en" <?= $preferences['langue'] === 'en' ? 'selected' : '' ?>>English</option>
                </select>
            </div>
            <div class="form-group form-check">
                <input type="checkbox" name="notifications" id="notifications" class="form-check-input" <?= $preferences['notifications'] ? 'checked' : '' ?>>
                <label for="notifications" class="form-check-label"><?= Langue::t('profil.notifications') ?></label>
            </div>
            <button type="submit" class="btn btn-primary"><?= Langue::t('bouton.enregistrer') ?></button>
        </form>
    </div>
</div>
