(function () {
    var grid = document.querySelector('.benefit-grid');
    if (!grid) return;

    var cards = Array.prototype.slice.call(grid.querySelectorAll('.benefit-card'));
    var trigger = cards[0];
    if (!trigger || cards.length < 2) return;

    var hiddenCards = cards.slice(1);
    trigger.setAttribute('role', 'button');
    trigger.setAttribute('tabindex', '0');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', hiddenCards.map(function (card) {
        return card.id;
    }).join(' '));
    trigger.setAttribute('aria-label', 'Tampilkan keunggulan lainnya');

    hiddenCards.forEach(function (card) {
        card.hidden = true;
    });

    function revealCards() {
        if (trigger.getAttribute('aria-expanded') === 'true') return;

        trigger.setAttribute('aria-expanded', 'true');
        hiddenCards.forEach(function (card, index) {
            card.style.setProperty('--reveal-delay', (index * 160) + 'ms');
            card.hidden = false;
            card.classList.add('is-revealing');
        });
    }

    trigger.addEventListener('click', revealCards);
    trigger.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            revealCards();
        }
    });
})();
