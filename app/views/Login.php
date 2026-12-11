<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Connexion - Gestion de flotte</title>
    <link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="bg-light">
<div class="container d-flex justify-content-center align-items-center page-centree">
    <div class="col-md-5">
        <div class="bg-white p-5 rounded shadow">
            <h3 class="text-center mb-4">Connexion</h3>

            <?php $erreurAffichee = $erreur ?? $error ?? null; ?>
            <?php if (!empty($msg)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>
            <?php if (!empty($erreurAffichee)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($erreurAffichee) ?></div>
            <?php endif; ?>

            <form action="/login" method="POST">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                    <a href="/mot-de-passe-oublie" class="small">Mot de passe oublié ?</a>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
                <div>
                    <center><a href="/inscription-page">Pas de compte? S'inscrire</a></center>
                </div>
            </form>

            <p class="text-muted small mt-4 mb-0">
                Comptes de test (mot de passe <b>1234</b>) :<br>
                employe@flotte.mg · gestionnaire@flotte.mg · admin@flotte.mg
            </p>
        </div>
    </div>
</div>
</body>
</html>
