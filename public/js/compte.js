// ---------- Bouton « Afficher / Masquer » des mots de passe ----------
var boutonsVoir = document.querySelectorAll('.bouton-voir');

for (var i = 0; i < boutonsVoir.length; i++) {
    boutonsVoir[i].addEventListener('click', function () {
        var champ = document.getElementById(this.dataset.champ);
        if (champ.type == 'password') {
            champ.type = 'text';
            this.textContent = 'Masquer';
        } else {
            champ.type = 'password';
            this.textContent = 'Afficher';
        }
    });
}

// ---------- Jauge de force du nouveau mot de passe ----------
var champNouveau = document.getElementById('nouveau');
var barres = document.querySelectorAll('.force-barres span');
var texteForce = document.getElementById('force-texte');

var noms = ['', 'Faible', 'Moyenne', 'Bonne', 'Excellente'];
var conseils = ['Au moins 8 caractères.', 'Ajoutez des majuscules et des chiffres.',
                'Ajoutez un chiffre ou un symbole.', 'Allongez-le à 10 caractères avec un symbole.', 'Parfait.'];
var couleurs = ['#E7DCD9', '#DC2626', '#D97706', '#65A30D', '#059669'];

function calculerForce() {
    var mdp = champNouveau.value;
    var points = 0;

    if (mdp.length >= 8) { points++; }
    if (/[A-Z]/.test(mdp) && /[a-z]/.test(mdp)) { points++; }       // majuscules et minuscules
    if (/[0-9]/.test(mdp)) { points++; }                              // au moins un chiffre
    if (/[^A-Za-z0-9]/.test(mdp) && mdp.length >= 10) { points++; }   // un symbole et 10 caractères
    if (mdp.length < 8) { points = Math.min(points, 1); }             // trop court : faible au mieux
    if (mdp == '') { points = 0; }

    // On colore autant de barres que de points
    for (var i = 0; i < barres.length; i++) {
        barres[i].style.background = (i < points) ? couleurs[points] : '#E7DCD9';
    }

    if (points == 0) {
        texteForce.textContent = conseils[0];
    } else {
        texteForce.textContent = 'Force : ' + noms[points] + '. ' + conseils[points];
    }
}

champNouveau.addEventListener('input', calculerForce);