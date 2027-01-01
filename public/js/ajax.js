// Recharge seulement une partie de la page, avec l'Ajax de jQuery.
// Utilisé par national.js et tableau-national.js.
var demande = null;   // la demande en cours

// Demande « adresse » au serveur et place la réponse dans « zone ».
// « apres » est une fonction facultative, appelée quand la zone est remplacée.
function chargerZone(adresse, zone, apres) {
    // Une demande plus ancienne n'est pas finie ? On l'annule : sa réponse n'est plus utile
    if (demande) {
        demande.abort();
    }

    demande = $.get(adresse + '&partiel=1', function (html) {
        // Une page entière au lieu d'un morceau : la session est finie, on va à la connexion
        if (html.indexOf('<!DOCTYPE') >= 0) {
            window.location.href = 'index.php?page=connexion';
            return;
        }
        $(zone).html(html);
        // L'adresse garde les filtres : on peut actualiser ou revenir en arrière
        history.replaceState(null, '', adresse);
        if (apres) {
            apres();
        }
    });
}

// L'adresse de la page avec tous les champs du formulaire (serialize écrit region=2&type=recherche...)
function adresseFiltres(formulaire) {
    return 'index.php?' + $(formulaire).serialize();
}
