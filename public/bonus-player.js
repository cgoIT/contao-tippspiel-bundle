// Zweistufige Spielerauswahl: erst Verein, dann Spieler. Ohne JavaScript zeigt das Spielerfeld alle Spieler nach Verein gruppiert.
document.querySelectorAll('.tippspiel-player-pick').forEach((box) => {
    const club = box.querySelector('select[data-role="club"]');
    const player = box.querySelector('select[data-role="player"]');
    const groups = [...player.querySelectorAll('optgroup')];

    const show = () => {
        const current = player.value;
        groups.forEach((g) => g.remove());
        groups.filter((g) => club.value !== '' && g.dataset.club === club.value).forEach((g) => player.append(g));
        player.value = [...player.options].some((o) => o.value === current) ? current : '';
    };

    club.hidden = false;
    club.addEventListener('change', () => {
        player.value = '';
        show();
    });
    show();
});
