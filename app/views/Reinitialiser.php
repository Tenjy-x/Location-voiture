<?php
// $etat : 'formulaire' (jeton valide), 'invalide' (jeton inconnu ou expiré) ou 'termine' (mot de passe changé)
function erreurMdp($erreurs, $champ) {
    return isset($erreurs[$champ]) ? '<small class="text-danger">' . htmlspecialchars($erreurs[$champ]) . '</small>' : '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nouveau mot de passe - Gestion de flotte</title>
    <link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="bg-light">
<div class="container d-flex justify-content-center align-items-center page-centree">
    <div class="col-md-5">
        <div class="bg-white p-5 rounded shadow">
            <h3 class="text-center mb-4">Nouveau mot de passe</h3>

            <?php if ($etat === 'invalide'): ?>
                <div class="alert alert-danger">
                    Ce lien est invalide ou a expiré. Faites une nouvelle demande.
                </div>
                <a href="/mot-de-passe-oublie" class="btn btn-primary btn-block">Nouvelle demande</a>

            <?php elseif ($etat === 'termine'): ?>
                <div class="alert alert-success">
                    Votre mot de passe a été modifié. Vous pouvez maintenant vous connecter.
                </div>
                <a href="/login" class="btn btn-primary btn-block">Se connecter</a>

            <?php else: ?>
                <form action="/reinitialiser" method="POST">
                    <!-- Le jeton repart avec le formulaire : le serveur le revérifie -->
                    <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
                    <div class="form-group">
                        <label for="nouveau">Nouveau mot de passe</label>
                        <input type="password" class="form-control" id="nouveau" name="nouveau" required autofocus>
                        <?= erreurMdp($erreurs, 'nouveau') ?>
                    </div>
                    <div class="form-group">
                        <label for="confirmation">Confirmer le mot de passe</label>
                        <input type="password" class="form-control" id="confirmation" name="confirmation" required>
                        <?= erreurMdp($erreurs, 'confirmation') ?>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Enregistrer</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
