// Tableau national : dès qu'on change un filtre, on recharge seulement les résultats.
// Sans JavaScript, le bouton « Filtrer » fait la même chose en rechargeant la page.
var attente;   // le petit délai pendant qu'on tape

function filtrer() {
    chargerZone(adresseFiltres('#n-filtres'), '#n-resultats');
}

// Une liste, une date ou la case change : tout de suite
$('#n-filtres').on('change', filtrer);

// On tape dans la recherche : on attend 300 ms après la dernière lettre
$('#recherche').on('input', function () {
    clearTimeout(attente);
    attente = setTimeout(filtrer, 300);
});

// Le bouton « Filtrer » (ou la touche Entrée)
$('#n-filtres').on('submit', function (evenement) {
    evenement.preventDefault();
    filtrer();
});

// « Précédent » et « Suivant ». Ces liens sont remplacés à chaque recherche :
// on écoute donc la zone, qui reste toujours là
$('#n-resultats').on('click', '.n-pages a', function (evenement) {
    evenement.preventDefault();
    chargerZone($(this).attr('href'), '#n-resultats');
});
