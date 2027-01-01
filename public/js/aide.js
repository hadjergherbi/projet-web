// Dès qu'une liste change, on envoie les filtres : le bouton « Filtrer » n'est plus utile
var filtresAide = document.getElementById('a-filtres');
document.getElementById('a-filtrer').hidden = true;
filtresAide.addEventListener('change', function () {
    filtresAide.submit();
});

// Quand on ouvre « Répondre », le curseur va directement dans la zone de texte
document.querySelectorAll('.a-details').forEach(function (details) {
    details.addEventListener('toggle', function () {
        if (details.open) {
            details.querySelector('textarea').focus();
        }
    });
});
