// Les formulaires avec data-reseau sont envoyés avec fetch :
// si le réseau coupe, on reste sur la page et on affiche un message.
document.querySelectorAll('form[data-reseau]').forEach(function (form) {
    var zone = document.createElement('div');
    form.prepend(zone);

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        envoyer(form, zone);
    });
});

function envoyer(form, zone) {
    var bouton = form.querySelector('[type=submit]');
    bouton.disabled = true;
    zone.innerHTML = '';

    fetch(form.action, { method: 'POST', body: new FormData(form) })
        .then(function (reponse) {
            // Réussi : le serveur redirige, on suit
            if (reponse.redirected) {
                window.location = reponse.url;
                return;
            }
            // Erreurs de saisie : le serveur renvoie la page, on l'affiche
            return reponse.text().then(function (html) {
                document.open();
                document.write(html);
                document.close();
            });
        })
        .catch(function () {
            bouton.disabled = false;
            zone.innerHTML = '<div class="alert alert-danger">'
                + '<b>Impossible de joindre le serveur.</b> Votre demande n\'a pas été envoyée. '
                + 'Vérifiez votre connexion internet.</div>';
        });
}
