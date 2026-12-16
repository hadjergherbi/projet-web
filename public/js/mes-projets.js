// ---------- Les éléments de la page ----------
var boutonsFiltre = document.querySelectorAll('.filtre');
var champRecherche = document.getElementById('recherche');
var boutonTri = document.getElementById('bouton-tri');
var corps = document.getElementById('corps-tableau');
var lignes = Array.prototype.slice.call(corps.querySelectorAll('tr'));
var zoneAucun = document.getElementById('aucun-resultat');
var compteur = document.getElementById('compteur-tableau');
var boutonEffacer = document.getElementById('bouton-effacer');

var filtreActuel = 'tous';
var tris = ['Plus récents', 'Plus anciens', 'Titre A à Z'];
var triActuel = 0;

// ---------- Trie les lignes selon le tri choisi ----------
function trier() {
    lignes.sort(function (a, b) {
        if (triActuel == 0) {
            return b.dataset.date - a.dataset.date;
        }
        if (triActuel == 1) {
            return a.dataset.date - b.dataset.date;
        }
        return a.dataset.titre.localeCompare(b.dataset.titre);
    });
    for (var i = 0; i < lignes.length; i++) {
        corps.appendChild(lignes[i]);
    }
}

// ---------- Montre seulement les lignes qui correspondent ----------
function appliquer() {
    var recherche = champRecherche.value.trim().toLowerCase();
    var visibles = 0;

    for (var i = 0; i < lignes.length; i++) {
        var bonGroupe = (filtreActuel == 'tous' || lignes[i].dataset.groupe == filtreActuel);
        var bonTexte = (recherche == '' || lignes[i].dataset.texte.indexOf(recherche) != -1);
        var visible = bonGroupe && bonTexte;
        lignes[i].hidden = !visible;
        if (visible) {
            visibles = visibles + 1;
        }
    }

    // Message « aucun résultat » (seulement s'il y a des projets au départ)
    if (lignes.length > 0) {
        zoneAucun.hidden = (visibles > 0);
    }
    compteur.textContent = visibles + ' projet(s) affiché(s) sur ' + lignes.length;
    fermerMenus();
}

// ---------- Les filtres ----------
for (var i = 0; i < boutonsFiltre.length; i++) {
    boutonsFiltre[i].addEventListener('click', function () {
        filtreActuel = this.dataset.filtre;
        for (var j = 0; j < boutonsFiltre.length; j++) {
            boutonsFiltre[j].setAttribute('aria-pressed', boutonsFiltre[j] == this ? 'true' : 'false');
        }
        appliquer();
    });
}

champRecherche.addEventListener('input', appliquer);

boutonTri.addEventListener('click', function () {
    triActuel = (triActuel + 1) % tris.length;
    boutonTri.textContent = tris[triActuel];
    trier();
});

if (boutonEffacer) {
    boutonEffacer.addEventListener('click', function () {
        champRecherche.value = '';
        filtreActuel = 'tous';
        for (var j = 0; j < boutonsFiltre.length; j++) {
            boutonsFiltre[j].setAttribute('aria-pressed', boutonsFiltre[j].dataset.filtre == 'tous' ? 'true' : 'false');
        }
        appliquer();
    });
}

// ---------- Le menu « ••• » de chaque ligne ----------
function fermerMenus() {
    var menus = document.querySelectorAll('.menu-ligne');
    var boutons = document.querySelectorAll('.bouton-menu');
    for (var i = 0; i < menus.length; i++) {
        menus[i].hidden = true;
    }
    for (var j = 0; j < boutons.length; j++) {
        boutons[j].setAttribute('aria-expanded', 'false');
    }
}

var boutonsMenu = document.querySelectorAll('.bouton-menu');
for (var k = 0; k < boutonsMenu.length; k++) {
    boutonsMenu[k].addEventListener('click', function (evenement) {
        evenement.stopPropagation();
        var menu = this.nextElementSibling;
        var etaitOuvert = !menu.hidden;
        fermerMenus();
        if (!etaitOuvert) {
            menu.hidden = false;
            this.setAttribute('aria-expanded', 'true');
        }
    });
}
document.addEventListener('click', fermerMenus);
document.addEventListener('keydown', function (evenement) {
    if (evenement.key == 'Escape') {
        fermerMenus();
    }
});

// ---------- Démarrage ----------
trier();
appliquer();