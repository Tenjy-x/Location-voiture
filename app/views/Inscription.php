<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="bg-light">
    <div class="container d-flex justify-content-center align-items-center page-centree">
    <div class="col-md-5">
        <div class="bg-white p-5 rounded shadow">
            <h3 class="text-center mb-4">Inscription</h3>
            <form action="/inscription" method="POST">
                <div class="form-group">
                    <label for="nom">Nom</label>
                    <input type="text" class="form-control" id="nom" name="nom" required>
                </div>
                <div class="form-group">
                    <label for="prenom">Prenom</label>
                    <input type="text" class="form-control" id="prenom" name="prenom" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="password" name="mot_de_passe" required>
                        <div class="input-group-append">
                            <!-- Bouton œil : affiche / cache le mot de passe -->
                            <button type="button" class="btn btn-outline-secondary" id="voirMdp" title="Afficher le mot de passe">
                                <!-- Œil ouvert -->
                                <svg id="oeilOuvert" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <!-- Œil barré (caché au départ) -->
                                <svg id="oeilFerme" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">S'inscrire</button>
                <div>
                    <center><a href="/login">Deja un compte ? Se connecter</a></center>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Clic sur l'œil : on passe le champ de "password" (points) à "text" (lisible), et inversement
    document.getElementById('voirMdp').addEventListener('click', function () {
        var champ = document.getElementById('password');
        var cache = champ.type === 'password';
        champ.type = cache ? 'text' : 'password';
        document.getElementById('oeilOuvert').style.display = cache ? 'none' : 'inline';
        document.getElementById('oeilFerme').style.display = cache ? 'inline' : 'none';
        this.title = cache ? 'Cacher le mot de passe' : 'Afficher le mot de passe';
    });
</script>
</body>
</html>