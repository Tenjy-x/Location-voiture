<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
    <div class="container d-flex justify-content-center align-items-center" style="min-height: 100vh;">
    <div class="col-md-5">
        <div class="bg-white p-5 rounded shadow">
            <h3 class="text-center mb-4">Inscription</h3>
            <form action="/inscription" method="POST">
                <div class="form-group">
                    <label for="nom">Nom</label>
                    <input type="texte" class="form-control" id="nom" name="nom" required>
                </div>
                <div class="form-group">
                    <label for="prenom">Prenom</label>
                    <input type="prenom" class="form-control" id="prenom" name="prenom" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" class="form-control" id="password" name="mot_de_passe" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">S'inscrire</button>
                <div>
                    <center><a href="/login">Deja un compte ? Se connecter</a></center>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>