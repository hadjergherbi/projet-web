const wilaya = document.getElementById('wilaya');
const etablissement = document.getElementById('etablissement');
const aideEtablissement = document.getElementById('aide-etablissement');
const aideEmail = document.getElementById('aide-email');

function filtrerEtablissements() {
    let nombre = 0;

    for (const option of etablissement.options) {
        if (option.value === '') {
            continue; // on saute la première option (le texte d'invite)
        }
        const visible = option.dataset.wilaya === wilaya.value;
        option.hidden = !visible;
        option.disabled = !visible;
        if (visible) {
            nombre++;
        }
    }

    // Le texte de la première option dépend de la situation
    const premiere = etablissement.options[0];
    if (wilaya.value === '') {
        premiere.textContent = "Choisissez d'abord une wilaya";
    } else if (nombre === 0) {
        premiere.textContent = 'Aucun établissement dans cette wilaya';
    } else {
        premiere.textContent = 'Choisir votre établissement';
    }

    // Message d'aide si la wilaya n'a aucun établissement
    if (wilaya.value !== '' && nombre === 0) {
        aideEtablissement.textContent = "Aucun établissement n'est encore enregistré ici. Contactez l'administration de la plateforme.";
    } else {
        aideEtablissement.textContent = '';
    }
}

// ----- 2. Dire quel domaine d'e-mail est attendu -----
function mettreAJourAideEmail() {
    const option = etablissement.options[etablissement.selectedIndex];
    const domaine = option.dataset.domaine;

    if (domaine) {
        aideEmail.textContent = 'Adresse institutionnelle de votre établissement : elle se termine par @' + domaine;
    } else {
        aideEmail.textContent = "Choisissez d'abord votre établissement : l'adresse doit être institutionnelle. Nous y envoyons le lien de confirmation.";
    }
}

// ----- Quand l'utilisateur agit -----
wilaya.addEventListener('change', function () {
    filtrerEtablissements();
    etablissement.value = ''; // on efface l'établissement choisi avant
    mettreAJourAideEmail();
});

etablissement.addEventListener('change', mettreAJourAideEmail);

// ----- Au chargement de la page -----
filtrerEtablissements();
mettreAJourAideEmail();