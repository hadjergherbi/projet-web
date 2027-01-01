// ==================== 1. Les filtres ====================
// Dès qu'une liste change, on envoie le formulaire : le bouton « Filtrer » n'est plus utile
var filtres = document.getElementById('p-filtres');
document.getElementById('p-filtrer').hidden = true;
filtres.addEventListener('change', function () {
    filtres.submit();
});

// ==================== 2. Les données de la carte ====================
var cadre = document.getElementById('p-carte');       // le rectangle de la carte
var baliseDonnees = document.getElementById('p-donnees');

// Sans aucun partenaire, la carte n'est pas dans la page
if (cadre && baliseDonnees) {

    // Une ligne par collaboration (un partenaire + un projet)
    var donnees = JSON.parse(baliseDonnees.textContent);
    var fond = document.getElementById('carte-fond');
    var ronds = document.getElementById('p-ronds');
    var chemin = document.getElementById('p-chemin');
    var liste = document.getElementById('p-liste');

    // Le dessin du monde mesure 1000 sur 512
    var LARGEUR = 1000;
    var HAUTEUR = 512;

    // Pour chaque continent : la vue à montrer [longitude, latitude, zoom] et la place de son rond
    var continents = {
        'Europe':   { vue: [7, 47, 5.2],   rond: [14, 50] },
        'Afrique':  { vue: [8, 6, 2],      rond: [18, 6] },
        'Amérique': { vue: [-90, 25, 1.6], rond: [-98, 44] },
        'Asie':     { vue: [85, 35, 2],    rond: [95, 38] },
        'Océanie':  { vue: [145, -25, 3],  rond: [134, -25] }
    };

    // Où on en est : la partie visible de la carte, et le niveau choisi
    var vue = { x: 0, y: 0, zoom: 1 };
    var continentChoisi = '';
    var paysChoisi = '';

    // ==================== 3. Des coordonnées à la carte ====================

    // La longitude va de -180 à 180 : on la ramène entre 0 et 1000
    function versX(longitude) {
        return (longitude + 180) * 1000 / 360;
    }
    // La latitude part de 84 (tout en haut) et descend. 1300 au lieu de 1000 : les pays sont moins aplatis
    function versY(latitude) {
        return (84 - latitude) * 1300 / 360;
    }

    // Change la partie visible, sans sortir de la carte
    function placerVue(x, y, zoom) {
        zoom = Math.min(12, Math.max(1, zoom));
        vue.zoom = zoom;
        vue.x = Math.min(LARGEUR - LARGEUR / zoom, Math.max(0, x));
        vue.y = Math.min(HAUTEUR - HAUTEUR / zoom, Math.max(0, y));
    }
    function centrerSur(longitude, latitude, zoom) {
        placerVue(versX(longitude) - LARGEUR / zoom / 2, versY(latitude) - HAUTEUR / zoom / 2, zoom);
    }
    // Zoome en gardant le même centre
    function zoomer(facteur) {
        var centreX = vue.x + LARGEUR / vue.zoom / 2;
        var centreY = vue.y + HAUTEUR / vue.zoom / 2;
        var zoom = Math.min(12, Math.max(1, vue.zoom * facteur));
        placerVue(centreX - LARGEUR / zoom / 2, centreY - HAUTEUR / zoom / 2, zoom);
        afficherVue();
    }

    // ==================== 4. Compter ====================

    // Regroupe les lignes par continent ou par pays. Exemple avec 'pays' :
    // [{ nom: 'France', partenaires: 7, projets: 8, ... }, ...] du plus grand au plus petit
    function regrouper(colonne, lignes) {
        var groupes = {};
        lignes.forEach(function (ligne) {
            var nom = ligne[colonne];
            if (!groupes[nom]) {
                groupes[nom] = { nom: nom, continent: ligne.continent, longitude: ligne.longitude,
                                 latitude: ligne.latitude, idsPartenaires: new Set(), idsProjets: new Set() };
            }
            // Un Set garde chaque valeur une seule fois : on ne compte pas deux fois le même partenaire
            groupes[nom].idsPartenaires.add(ligne.id);
            groupes[nom].idsProjets.add(ligne.lien);
        });
        return Object.values(groupes).map(function (groupe) {
            groupe.partenaires = groupe.idsPartenaires.size;
            groupe.projets = groupe.idsProjets.size;
            return groupe;
        }).sort(function (a, b) {
            return b.partenaires - a.partenaires;
        });
    }
    var parContinent = regrouper('continent', donnees);
    var parPays = regrouper('pays', donnees);

    function texteNombre(nombre, mot) {
        return nombre + ' ' + mot + (nombre > 1 ? 's' : '');
    }

    // ==================== 5. Changer de niveau ====================

    function allerAuMonde() {
        continentChoisi = '';
        paysChoisi = '';
        placerVue(0, 0, 1);
        afficherTout();
    }
    function allerAuContinent(nom) {
        var v = continents[nom].vue;
        continentChoisi = nom;
        paysChoisi = '';
        centrerSur(v[0], v[1], v[2]);
        afficherTout();
    }
    function allerAuPays(pays) {
        continentChoisi = pays.continent;
        paysChoisi = pays.nom;
        // On zoome plus en Europe, où les pays sont petits
        centrerSur(pays.longitude, pays.latitude, pays.continent == 'Europe' ? 9 : 4);
        afficherTout();
    }

    // ==================== 6. Afficher ====================

    // Crée un élément HTML avec son texte. textContent n'exécute jamais de HTML : c'est plus sûr.
    function creer(balise, classe, texte) {
        var element = document.createElement(balise);
        element.className = classe;
        element.textContent = texte;
        return element;
    }

    function afficherTout() {
        colorierPays();
        afficherVue();
        afficherChemin();
        afficherListe();
    }

    // viewBox dit au navigateur quelle partie du dessin montrer : c'est ça, le zoom
    function afficherVue() {
        fond.setAttribute('viewBox', [vue.x, vue.y, LARGEUR / vue.zoom, HAUTEUR / vue.zoom].join(' '));
        fond.style.strokeWidth = 0.6 / vue.zoom;
        cadre.classList.toggle('p-deplacable', vue.zoom > 1);
        afficherRonds();
    }

    // De loin : un rond par continent. De près : un rond par pays.
    function afficherRonds() {
        ronds.textContent = '';
        if (continentChoisi == '' && vue.zoom < 2) {
            parContinent.forEach(function (groupe) {
                var place = continents[groupe.nom].rond;
                ajouterRond(groupe, place[0], place[1], function () { allerAuContinent(groupe.nom); });
            });
        } else {
            parPays.forEach(function (groupe) {
                ajouterRond(groupe, groupe.longitude, groupe.latitude, function () { allerAuPays(groupe); });
            });
        }
    }

    function ajouterRond(groupe, longitude, latitude, action) {
        // La place du rond dans le cadre, en pourcentage
        var gauche = (versX(longitude) - vue.x) * vue.zoom / LARGEUR * 100;
        var haut = (versY(latitude) - vue.y) * vue.zoom / HAUTEUR * 100;
        if (gauche < 1 || gauche > 99 || haut < 1 || haut > 99) {
            return; // en dehors de la partie visible
        }
        var rond = creer('button', 'p-rond', groupe.partenaires);
        var taille = 32 + Math.min(16, groupe.partenaires * 1.5);
        rond.type = 'button';
        rond.title = groupe.nom + ' : ' + texteNombre(groupe.partenaires, 'partenaire');
        rond.setAttribute('aria-label', rond.title);
        rond.style.left = gauche + '%';
        rond.style.top = haut + '%';
        rond.style.width = taille + 'px';
        rond.style.height = taille + 'px';
        rond.classList.toggle('p-rond-choisi', groupe.nom == paysChoisi);
        rond.addEventListener('click', action);
        ronds.appendChild(rond);
    }

    // « Égypte » et « egypte » deviennent pareils : le nom de la base peut être écrit autrement que sur la carte
    function simplifier(nom) {
        return nom.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z]/g, '');
    }

    // Chaque pays de la carte est un <path data-pays="France">
    function colorierPays() {
        fond.querySelectorAll('path').forEach(function (dessin) {
            var nom = simplifier(dessin.dataset.pays);
            var partenaire = parPays.some(function (groupe) { return simplifier(groupe.nom) == nom; });
            dessin.classList.toggle('p-algerie', nom == 'algerie');
            dessin.classList.toggle('p-partenaire', partenaire);
            dessin.classList.toggle('p-choisi', paysChoisi != '' && nom == simplifier(paysChoisi));
        });
    }

    // « Monde › Europe › France »
    function afficherChemin() {
        chemin.textContent = '';
        ajouterEtape('Monde', allerAuMonde, continentChoisi == '');
        if (continentChoisi != '') {
            ajouterEtape(continentChoisi, function () { allerAuContinent(continentChoisi); }, paysChoisi == '');
        }
        if (paysChoisi != '') {
            ajouterEtape(paysChoisi, null, true);
        }
    }
    function ajouterEtape(nom, action, derniere) {
        if (derniere) {
            chemin.appendChild(creer('strong', '', nom));
        } else {
            var bouton = creer('button', 'p-etape', nom + ' ›');
            bouton.type = 'button';
            bouton.addEventListener('click', action);
            chemin.appendChild(bouton);
        }
    }

    // À droite : les continents, puis les pays du continent, puis les partenaires du pays
    function afficherListe() {
        liste.textContent = '';
        liste.scrollTop = 0;
        if (paysChoisi != '') {
            afficherPartenaires();
        } else if (continentChoisi != '') {
            parPays.forEach(function (groupe) {
                if (groupe.continent == continentChoisi) {
                    ajouterChoix(groupe, function () { allerAuPays(groupe); });
                }
            });
        } else {
            parContinent.forEach(function (groupe) {
                ajouterChoix(groupe, function () { allerAuContinent(groupe.nom); });
            });
        }
    }
    function ajouterChoix(groupe, action) {
        var bouton = creer('button', 'p-choix', '');
        bouton.type = 'button';
        bouton.appendChild(creer('strong', '', groupe.nom));
        bouton.appendChild(creer('span', 'n-petit',
            texteNombre(groupe.partenaires, 'partenaire') + ', ' + texteNombre(groupe.projets, 'projet')));
        bouton.addEventListener('click', action);
        liste.appendChild(bouton);
    }

    // Les partenaires du pays choisi. Les lignes sont triées par partenaire :
    // on commence un nouveau bloc quand le partenaire change.
    function afficherPartenaires() {
        var dernier = null;
        var bloc = null;
        donnees.forEach(function (ligne) {
            if (ligne.pays != paysChoisi) {
                return;
            }
            if (ligne.id !== dernier) {
                bloc = creer('div', 'p-partenaire-bloc', '');
                // Le nom ouvre la fiche du partenaire
                var fiche = creer('a', 'n-titre', ligne.nom);
                fiche.href = 'index.php?page=partenaire&id=' + ligne.id;
                bloc.appendChild(fiche);
                bloc.appendChild(creer('span', 'n-petit', ligne.ville));
                liste.appendChild(bloc);
                dernier = ligne.id;
            }
            var projet = creer('div', 'p-projet', '');
            var point = creer('span', 'pastille-point', '');
            point.style.background = ligne.couleur;
            var lien = creer('a', '', ligne.projet);
            lien.href = ligne.lien;
            var texte = creer('span', '', '');
            texte.appendChild(lien);
            texte.appendChild(creer('span', 'n-petit', ligne.etape + ', ' + ligne.etablissement));
            projet.appendChild(point);
            projet.appendChild(texte);
            bloc.appendChild(projet);
        });
    }

    // ==================== 7. Les boutons et la souris ====================

    document.getElementById('p-plus').addEventListener('click', function () { zoomer(1.6); });
    document.getElementById('p-moins').addEventListener('click', function () { zoomer(1 / 1.6); });

    // Déplacer : on retient le départ, puis on suit la souris (ou le doigt)
    var depart = null;
    cadre.addEventListener('pointerdown', function (evenement) {
        if (!evenement.target.closest('button')) {
            depart = { sourisX: evenement.clientX, sourisY: evenement.clientY, x: vue.x, y: vue.y };
        }
    });
    window.addEventListener('pointermove', function (evenement) {
        if (depart) {
            var taille = cadre.getBoundingClientRect();
            placerVue(depart.x - (evenement.clientX - depart.sourisX) / taille.width * LARGEUR / vue.zoom,
                      depart.y - (evenement.clientY - depart.sourisY) / taille.height * HAUTEUR / vue.zoom,
                      vue.zoom);
            afficherVue();
        }
    });
    window.addEventListener('pointerup', function () { depart = null; });
    window.addEventListener('pointercancel', function () { depart = null; });

    // Au départ : si le filtre « Pays » est rempli, on va directement à ce pays
    if (document.getElementById('pays').value != '' && parPays.length == 1) {
        allerAuPays(parPays[0]);
    } else {
        allerAuMonde();
    }
}
