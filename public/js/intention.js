// ---------- Les éléments de la page ----------
var page = document.querySelector('.intention');
var formulaire = document.getElementById('formulaire-intention');
var panneaux = document.querySelectorAll('.panneau');
var boutonsEtape = document.querySelectorAll('.ass-etape');
var boutonPrecedent = document.getElementById('bouton-precedent');
var boutonSuivant = document.getElementById('bouton-suivant');
var etat = document.getElementById('etat-etape');
var zoneErreur = document.getElementById('erreur-etape');
var champTitre = document.getElementById('titre');
var listePays = document.getElementById('pays-partenaire');
var groupesPays = document.querySelectorAll('.partenaires-pays');
var zoneAjout = document.getElementById('zone-ajout');
var formulaireAjout = document.getElementById('formulaire-ajout');
var champNouveauNom = document.getElementById('nouveau-nom');
var champNouvelleVille = document.getElementById('nouveau-ville');
var erreurAjout = document.getElementById('erreur-ajout');
var radiosProgramme = document.querySelectorAll('input[name="programme"]');

var etapeCourante = 0;
var etapeMax = 0;
var nbEtapes = panneaux.length;

// ---------- Vérification d'une étape ----------
// Renvoie le message d'erreur, ou '' si tout va bien
function verifier(numero) {
    if (numero == 0) {
        var choisi = false;
        for (var i = 0; i < radiosProgramme.length; i++) {
            if (radiosProgramme[i].checked) {
                choisi = true;
            }
        }
        if (!choisi) {
            return 'Choisissez un programme pour continuer.';
        }
    }
    if (numero == 1) {
        if (champTitre.value.trim() == '') {
            return 'Le titre du projet est obligatoire.';
        }
    }
    return '';
}

function montrerErreur(message) {
    if (message == '') {
        zoneErreur.hidden = true;
    } else {
        zoneErreur.textContent = message;
        zoneErreur.hidden = false;
    }
}

// ---------- Affichage d'une étape ----------
function afficherEtape(numero) {
    etapeCourante = numero;
    if (numero > etapeMax) {
        etapeMax = numero;
    }

    for (var i = 0; i < panneaux.length; i++) {
        panneaux[i].hidden = (i != numero);
    }

    // La barre de progression : courante, faite ou à venir
    for (var j = 0; j < boutonsEtape.length; j++) {
        var bouton = boutonsEtape[j];
        var rond = bouton.querySelector('.ass-rond');
        bouton.classList.remove('courante', 'faite');
        if (j == numero) {
            bouton.classList.add('courante');
            bouton.setAttribute('aria-current', 'step');
            rond.textContent = j + 1;
        } else if (j < etapeMax && verifier(j) == '') {
            bouton.classList.add('faite');
            bouton.removeAttribute('aria-current');
            rond.textContent = '✓';
        } else {
            bouton.removeAttribute('aria-current');
            rond.textContent = j + 1;
        }
    }

    etat.textContent = 'Étape ' + (numero + 1) + ' sur ' + nbEtapes;
    boutonPrecedent.disabled = (numero == 0);

    if (numero == nbEtapes - 1) {
        boutonSuivant.textContent = "Déposer l'intention";
        mettreAJourRecap();
    } else {
        boutonSuivant.textContent = 'Suivant';
    }
}

// ---------- Aller à une étape (avec vérification en avançant) ----------
function aller(numero) {
    if (numero > etapeCourante) {
        for (var i = etapeCourante; i < numero; i++) {
            var message = verifier(i);
            if (message != '') {
                montrerErreur(message);
                afficherEtape(i);
                return;
            }
        }
    }
    montrerErreur('');
    afficherEtape(numero);
}

// ---------- Les boutons ----------
boutonSuivant.addEventListener('click', function () {
    if (etapeCourante < nbEtapes - 1) {
        aller(etapeCourante + 1);
    } else {
        // Dernière étape : on vérifie tout puis on envoie
        for (var i = 0; i < nbEtapes - 1; i++) {
            var message = verifier(i);
            if (message != '') {
                montrerErreur(message);
                afficherEtape(i);
                return;
            }
        }
        formulaire.submit();
    }
});

boutonPrecedent.addEventListener('click', function () {
    aller(etapeCourante - 1);
});

for (var i = 0; i < boutonsEtape.length; i++) {
    boutonsEtape[i].addEventListener('click', function () {
        aller(parseInt(this.dataset.etape));
    });
}

// Entrée dans le titre : étape suivante au lieu d'envoyer le formulaire
champTitre.addEventListener('keydown', function (evenement) {
    if (evenement.key == 'Enter') {
        evenement.preventDefault();
        boutonSuivant.click();
    }
});

// ---------- Compteur de caractères du titre ----------
function compterTitre() {
    document.getElementById('nb-caracteres').textContent = champTitre.value.length;
}
champTitre.addEventListener('input', compterTitre);

// ---------- Choix du pays dans la liste déroulante ----------
// On montre seulement le bloc des partenaires du pays choisi
function choisirPays() {
    var idPays = listePays.value;

    for (var i = 0; i < groupesPays.length; i++) {
        groupesPays[i].hidden = (groupesPays[i].dataset.pays != idPays);
    }

    // Le lien « Ajouter un partenaire » n'apparaît qu'une fois un pays choisi
    zoneAjout.hidden = (idPays == '');
    fermerAjout();

    if (idPays != '') {
        var option = listePays.options[listePays.selectedIndex];
        document.getElementById('ajout-pays').textContent = option.dataset.nom;
    }
}
listePays.addEventListener('change', choisirPays);

// Le bloc des partenaires du pays choisi
function groupeChoisi() {
    for (var i = 0; i < groupesPays.length; i++) {
        if (groupesPays[i].dataset.pays == listePays.value) {
            return groupesPays[i];
        }
    }
    return null;
}

// ---------- Ajouter un partenaire qui n'est pas dans la liste ----------
function ouvrirAjout() {
    formulaireAjout.hidden = false;
    champNouveauNom.focus();
}

function fermerAjout() {
    formulaireAjout.hidden = true;
    champNouveauNom.value = '';
    champNouvelleVille.value = '';
    erreurAjout.hidden = true;
}

function validerAjout() {
    var nom = champNouveauNom.value.trim();
    var ville = champNouvelleVille.value.trim();

    if (nom == '' || ville == '') {
        erreurAjout.textContent = 'Saisissez le nom et la ville du partenaire.';
        erreurAjout.hidden = false;
        return;
    }

    var groupe = groupeChoisi();
    var liste = groupe.querySelector('.partenaires-liste');

    // Le partenaire existe déjà dans ce pays ? On le coche au lieu de le recréer
    var cases = liste.querySelectorAll('input[type="checkbox"]');
    for (var i = 0; i < cases.length; i++) {
        if (cases[i].dataset.nom.toLowerCase() == nom.toLowerCase()) {
            cases[i].checked = true;
            fermerAjout();
            mettreAJourRecap();
            return;
        }
    }

    // Sinon on crée une nouvelle ligne cochée, avec trois champs cachés pour le serveur
    var ligne = document.createElement('label');
    ligne.className = 'partenaire';
    ligne.innerHTML =
        '<input type="checkbox" class="case-nouveau" checked>' +
        '<span class="partenaire-nom"></span>' +
        '<span class="partenaire-ville"></span>' +
        '<span class="partenaire-badge">Nouveau</span>' +
        '<input type="hidden" name="nouveaux_noms[]">' +
        '<input type="hidden" name="nouveaux_villes[]">' +
        '<input type="hidden" name="nouveaux_pays[]">';

    // textContent et value : le texte tapé est affiché tel quel, sans être lu comme du HTML
    ligne.querySelector('.case-nouveau').dataset.nom = nom;
    ligne.querySelector('.partenaire-nom').textContent = nom;
    ligne.querySelector('.partenaire-ville').textContent = ville;
    ligne.querySelector('input[name="nouveaux_noms[]"]').value = nom;
    ligne.querySelector('input[name="nouveaux_villes[]"]').value = ville;
    ligne.querySelector('input[name="nouveaux_pays[]"]').value = listePays.value;

    liste.appendChild(ligne);

    // Le message « Aucun partenaire dans ce pays » n'a plus lieu d'être
    var messageVide = groupe.querySelector('.pays-vide');
    if (messageVide) {
        messageVide.hidden = true;
    }

    fermerAjout();
    mettreAJourRecap();
}

document.getElementById('ouvrir-ajout').addEventListener('click', ouvrirAjout);
document.getElementById('annuler-ajout').addEventListener('click', fermerAjout);
document.getElementById('valider-ajout').addEventListener('click', validerAjout);

// Entrée dans les champs d'ajout : on ajoute au lieu d'envoyer tout le formulaire
champNouveauNom.addEventListener('keydown', function (evenement) {
    if (evenement.key == 'Enter') {
        evenement.preventDefault();
        validerAjout();
    }
});
champNouvelleVille.addEventListener('keydown', function (evenement) {
    if (evenement.key == 'Enter') {
        evenement.preventDefault();
        validerAjout();
    }
});

// ---------- Cocher / décocher un partenaire ----------
// Un seul écouteur pour toute la page : il marche aussi pour les lignes ajoutées plus tard
formulaire.addEventListener('change', function (evenement) {
    var cible = evenement.target;

    // Décocher un partenaire ajouté : on retire la ligne (elle ne sera pas envoyée)
    if (cible.classList.contains('case-nouveau') && !cible.checked) {
        cible.closest('.partenaire').remove();
    }

    if (cible.type == 'checkbox') {
        mettreAJourRecap();
    }
});

// ---------- Compteur de partenaires et récapitulatif ----------
function mettreAJourRecap() {
    // Programme
    var nomProgramme = 'Non choisi';
    for (var i = 0; i < radiosProgramme.length; i++) {
        if (radiosProgramme[i].checked) {
            nomProgramme = radiosProgramme[i].dataset.nom;
        }
    }
    document.getElementById('recap-programme').textContent = nomProgramme;

    // Titre
    var titre = champTitre.value.trim();
    document.getElementById('recap-titre').textContent = (titre == '') ? 'Non renseigné' : titre;

    // Partenaires cochés, tous pays confondus (on relit la page à chaque fois,
    // car des lignes ont pu être ajoutées)
    var cochees = document.querySelectorAll('.partenaire input[type="checkbox"]:checked');
    var noms = [];
    for (var j = 0; j < cochees.length; j++) {
        noms.push(cochees[j].dataset.nom);
    }
    document.getElementById('nb-choisis').textContent = noms.length;
    document.getElementById('recap-partenaires').textContent = (noms.length == 0) ? 'Aucun' : noms.join(', ');
}

// ---------- Démarrage ----------
// Si des partenaires sont déjà cochés (retour après une erreur), on ouvre leur pays
var premiereCochee = document.querySelector('.partenaire input[type="checkbox"]:checked');
if (premiereCochee) {
    listePays.value = premiereCochee.closest('.partenaires-pays').dataset.pays;
}
choisirPays();
compterTitre();
mettreAJourRecap();
var depart = parseInt(page.dataset.etapeDepart);
etapeMax = depart;
afficherEtape(depart);