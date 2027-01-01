// La fiche d'un partenaire : un bouton avec data-ouvre="remplacer"
// montre le formulaire id="remplacer" et cache l'autre.
var boutons = document.querySelectorAll('[data-ouvre]');

boutons.forEach(function (bouton) {
    bouton.addEventListener('click', function () {
        // 1. On ferme tout
        document.querySelectorAll('.f-form').forEach(function (formulaire) {
            formulaire.hidden = true;
        });
        boutons.forEach(function (autre) {
            autre.setAttribute('aria-pressed', 'false');
        });
        // 2. On ouvre le formulaire choisi
        document.getElementById(bouton.dataset.ouvre).hidden = false;
        bouton.setAttribute('aria-pressed', 'true');
    });
});
