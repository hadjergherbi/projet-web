// ---------- « Fait · Modifier » : rouvrir une étape déjà faite ----------
var boutonsEtape = document.querySelectorAll('.etape-bouton');

for (var i = 0; i < boutonsEtape.length; i++) {
    boutonsEtape[i].addEventListener('click', function () {
        var contenu = document.getElementById('contenu-' + this.dataset.etape);
        var ouvert = this.getAttribute('aria-expanded') == 'true';

        // On inverse : ouvert devient fermé, fermé devient ouvert
        this.setAttribute('aria-expanded', ouvert ? 'false' : 'true');
        contenu.hidden = ouvert;
    });
}

// ---------- Décision : la cause n'apparaît que pour un refus ----------
var radioRefuse = document.getElementById('radio-refuse');
var radioAccepte = document.getElementById('radio-accepte');
var zoneRefus = document.getElementById('zone-refus');

function afficherZoneRefus() {
    zoneRefus.hidden = !radioRefuse.checked;
}

// Ces éléments n'existent que si le projet est en évaluation
if (radioRefuse && radioAccepte && zoneRefus) {
    radioRefuse.addEventListener('change', afficherZoneRefus);
    radioAccepte.addEventListener('change', afficherZoneRefus);
    afficherZoneRefus();
}

// ---------- Documents : choisir un fichier l'envoie tout de suite ----------
var champFichier = document.getElementById('fichier');

if (champFichier) {
    champFichier.addEventListener('change', function () {
        this.form.submit();
    });
}

// ---------- Partenaires : la liste suit le pays choisi ----------
var listePays = document.getElementById('id_pays');
var listePartenaires = document.getElementById('id_partenaire');

// Ces listes n'existent que si le projet est encore modifiable
if (listePays && listePartenaires) {
    var partenaires = Array.from(listePartenaires.querySelectorAll('option[data-pays]'));
    var optionNouveau = listePartenaires.querySelector('option[value="nouveau"]');

    // « Il n'est pas dans la liste » : on demande le nom et la ville
    function afficherNouveau() {
        document.getElementById('zone-nouveau').hidden = (listePartenaires.value != 'nouveau');
    }

    // On remet dans la liste seulement les partenaires de ce pays
    function filtrerPartenaires() {
        partenaires.forEach(function (option) {
            option.remove();
            if (option.dataset.pays == listePays.value) {
                listePartenaires.insertBefore(option, optionNouveau);
            }
        });
        listePartenaires.disabled = (listePays.value == '');
        afficherNouveau();
    }

    listePays.addEventListener('change', function () {
        listePartenaires.value = '';
        filtrerPartenaires();
    });
    listePartenaires.addEventListener('change', afficherNouveau);
    filtrerPartenaires();
}
