// Tableau de bord et causes d'échec : quand une liste change, on recharge seulement les graphiques.
// Sans JavaScript, le bouton « Afficher » fait la même chose en rechargeant la page.
$('#t-afficher').prop('hidden', true);

// On écoute tout le document : certaines listes sont dans la zone et sont remplacées à chaque fois
$(document).on('change', 'select', function () {
    var idListe = this.id;
    chargerZone(adresseFiltres('#t-filtres'), '#t-contenu', function () {
        // La liste vient peut-être d'être remplacée : on remet le curseur dessus
        document.getElementById(idListe).focus({ preventScroll: true });
    });
});
