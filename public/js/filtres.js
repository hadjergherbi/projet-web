// Un formulaire avec data-auto s'envoie tout seul dès qu'une liste change : son bouton n'est plus utile
$('form[data-auto]').on('change', function () {
    this.submit();
}).find('button').prop('hidden', true);
