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