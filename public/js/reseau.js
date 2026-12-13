// Bandeau en haut de page quand la connexion est perdue
var bandeau = document.createElement('div');
bandeau.id = 'bandeau-reseau';
document.body.appendChild(bandeau);

function majBandeau() {
    if (navigator.onLine) {
        bandeau.className = '';
    } else {
        bandeau.className = 'hors-ligne';
        bandeau.textContent = 'Vous êtes hors ligne. Vos saisies sont gardées, vous pourrez les envoyer au retour de la connexion.';
    }
}

window.addEventListener('offline', majBandeau);
window.addEventListener('online', function () {
    bandeau.className = 'en-ligne';
    bandeau.textContent = 'Connexion rétablie.';
    setTimeout(majBandeau, 3000);
});
majBandeau();

// Les formulaires avec data-reseau sont envoyés avec fetch :
// si le réseau coupe, on reste sur la page et on affiche un message.
document.querySelectorAll('form[data-reseau]').forEach(function (form) {
    // Zone du message, sous les boutons : là où l'utilisateur regarde
    var zone = document.createElement('div');
    zone.className = 'mt-3';
    form.appendChild(zone);

    // Copie de la saisie, pour la retrouver même si la page est rechargée
    restaurerSaisie(form);
    form.addEventListener('input', function () { sauverSaisie(form); });
    form.addEventListener('change', function () { sauverSaisie(form); });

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
                sessionStorage.removeItem(cleSaisie(form));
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
            zone.innerHTML = '<div class="alert alert-danger d-flex justify-content-between align-items-center">'
                + '<span><b>Impossible de joindre le serveur.</b> Votre demande n\'a pas été envoyée. '
                + 'Vérifiez votre connexion internet.</span>'
                + '<button type="button" id="reessayer" class="btn btn-sm btn-light ml-3">Réessayer</button></div>';
            zone.scrollIntoView({ block: 'nearest' });
            // On renvoie exactement le même formulaire
            document.getElementById('reessayer').addEventListener('click', function () {
                envoyer(form, zone);
            });
        });
}

function cleSaisie(form) {
    return 'saisie:' + form.getAttribute('action');
}

function sauverSaisie(form) {
    var saisie = {};
    form.querySelectorAll('[name]').forEach(function (champ) {
        if (champ.type === 'checkbox') {
            saisie[champ.name] = saisie[champ.name] || [];
            if (champ.checked) saisie[champ.name].push(champ.value);
        } else {
            saisie[champ.name] = champ.value;
        }
    });
    sessionStorage.setItem(cleSaisie(form), JSON.stringify(saisie));
}

function restaurerSaisie(form) {
    var saisie = JSON.parse(sessionStorage.getItem(cleSaisie(form)) || 'null');
    if (!saisie) return;
    form.querySelectorAll('[name]').forEach(function (champ) {
        if (!(champ.name in saisie)) return;
        if (champ.type === 'checkbox') {
            champ.checked = saisie[champ.name].indexOf(champ.value) !== -1;
        } else {
            champ.value = saisie[champ.name];
        }
        champ.dispatchEvent(new Event('change')); // pour recalculer le total estimé
    });
}
