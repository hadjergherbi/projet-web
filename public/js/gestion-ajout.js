// Montre seulement les champs utiles selon les choix du gestionnaire
function mettreAJour() {
    var porteur = document.querySelector('[name="porteur"]:checked');
    var etape = document.querySelector('[name="etape"]:checked');

    // « Il a déjà un compte » : la liste. « Il n'a pas de compte » : nom, prénom, e-mail.
    document.querySelectorAll('[data-porteur]').forEach(function (zone) {
        zone.hidden = !porteur || zone.dataset.porteur != porteur.value;
    });

    // La date de dépôt : seulement pour un projet déjà soumis
    document.getElementById('zone-date').hidden = !etape || etape.value != 'soumission';
}

document.querySelector('.gp-ajout').addEventListener('change', mettreAJour);
mettreAJour();
