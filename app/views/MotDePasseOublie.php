<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mot de passe oublié - Gestion de flotte</title>
    <link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="bg-light">
<div class="container d-flex justify-content-center align-items-center page-centree">
    <div class="col-md-5">
        <div class="bg-white p-5 rounded shadow">
            <h3 class="text-center mb-3">Mot de passe oublié</h3>

            <?php if ($envoye): ?>
                <div class="alert alert-success">
                    Si un compte existe avec cette adresse, un lien de réinitialisation vient d'être envoyé.
                </div>
                <a href="/login" class="btn btn-primary btn-block">Retour à la connexion</a>
            <?php else: ?>
                <p class="text-muted text-center">
                    Saisissez l'adresse e-mail de votre compte. Vous recevrez un lien pour choisir un nouveau mot de passe.
                </p>

                <?php if (!empty($erreur)): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
                <?php endif; ?>

                <form action="/mot-de-passe-oublie" method="POST">
                    <div class="form-group">
                        <label for="email">E-mail</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Envoyer le lien</button>
                </form>
                <div class="text-center mt-3">
                    <a href="/login">Retour à la connexion</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
