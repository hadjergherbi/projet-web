// ---------- « Tout sélectionner » et le compteur de cases cochées ----------
var toutCocher = document.getElementById('tout-cocher');
var cases = document.querySelectorAll('.case-compte');
var compteur = document.getElementById('nb-coches');

// Compte les cases cochées et met à jour le texte « N sélectionné(s) »
function mettreAJourCompteur() {
    var nombre = 0;
    for (var i = 0; i < cases.length; i++) {
        if (cases[i].checked) {
            nombre++;
        }
    }
    compteur.textContent = nombre + ' sélectionné(s)';
    // « Tout sélectionner » est coché seulement si toutes les cases le sont
    toutCocher.checked = (cases.length > 0 && nombre == cases.length);
}

// Ces éléments n'existent que dans l'onglet « En attente »
if (toutCocher && compteur) {
    // Cocher « Tout sélectionner » coche (ou décoche) toutes les cases
    toutCocher.addEventListener('change', function () {
        for (var i = 0; i < cases.length; i++) {
            cases[i].checked = toutCocher.checked;
        }
        mettreAJourCompteur();
    });

    for (var j = 0; j < cases.length; j++) {
        cases[j].addEventListener('change', mettreAJourCompteur);
    }

    mettreAJourCompteur();
}