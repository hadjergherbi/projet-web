// ---------- Les filtres : une liste ou la case change, on filtre tout de suite ----------
var filtres = document.getElementById('gp-filtres');
filtres.addEventListener('change', function (evenement) {
    // La recherche attend la touche Entrée ou le bouton « Filtrer »
    if (evenement.target.id != 'recherche') {
        filtres.submit();
    }
});

// ---------- Le résultat : la cause est demandée seulement pour « Refusé » ----------
document.querySelectorAll('.gp-form').forEach(function (formulaire) {
    var zone = formulaire.querySelector('.gp-refus');
    var cause = zone.querySelector('select');
    zone.hidden = true;

    formulaire.addEventListener('change', function () {
        var refuse = formulaire.querySelector('[value="refuse"]').checked;
        zone.hidden = !refuse;
        cause.required = refuse;
    });
});
