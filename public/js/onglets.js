// On récupère tous les onglets et tous les dossiers de la page
const onglets = document.querySelectorAll('.onglet');
const dossiers = document.querySelectorAll('.dossier');

// À chaque fois que la page défile…
window.addEventListener('scroll', function () {

    // 1. On cherche le dossier arrivé en haut de l'écran
    let actif = 0;
    dossiers.forEach(function (dossier, numero) {
        if (dossier.getBoundingClientRect().top <= 80) {
            actif = numero;
        }
    });

    // 2. On met la classe « actif » sur son onglet, et on l'enlève des autres
    onglets.forEach(function (onglet, numero) {
        onglet.classList.toggle('actif', numero === actif);
    });
});