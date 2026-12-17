(() => {
    const invite = document.querySelector('#book-pairs');
    const game = document.querySelector('#pairs-game');
    if (!invite || !game) return;
    const open = invite.querySelector('button');
    const grid = game.querySelector('.pairs-grid');
    const play = game.querySelector('.pairs-play');
    const note = game.querySelector('.pairs-note');
    const heading = game.querySelector('h2');
    const prizes = Array.from(game.querySelectorAll('.pairs-prize'));
    const covers = [
        ['02', 'Nhà Giả Kim'], ['03', 'Đắc Nhân Tâm'],
        ['06', 'Mắt Biếc'], ['09', 'Hoàng Tử Bé']
    ];
    const storageKey = 'sachhay.pairs.reward';
    let reward;
    try {
        const saved = JSON.parse(localStorage.getItem(storageKey));
        if (saved?.day === invite.dataset.day) reward = prizes.find(p => p.dataset.code === saved.code);
    } catch { /* Storage is optional. */ }

    function showReward() {
        if (!reward) {
            reward = prizes[Math.floor(Math.random() * prizes.length)];
            try {
                localStorage.setItem(storageKey, JSON.stringify({day: invite.dataset.day, code: reward.dataset.code}));
            } catch { /* Keep this round available in memory. */ }
        }
        open.textContent = 'Xem quà →';
        heading.textContent = 'Bạn đã ghép đủ 4 cặp!';
        play.hidden = true;
        reward.hidden = false;
        if (game.open) reward.querySelector('a').focus();
    }

    function start() {
        if (reward) reward.hidden = true;
        heading.textContent = 'Lật sách, mở quà';
        play.hidden = false;
        grid.replaceChildren();
        const deck = [...covers, ...covers];
        for (let i = deck.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [deck[i], deck[j]] = [deck[j], deck[i]];
        }
        let first = null, busy = false, moves = 0, pairs = 0;
        function update(message) {
            game.querySelector('.pairs-count strong').textContent = pairs + '/4 cặp';
            game.querySelector('.pairs-count span').textContent = moves + ' lượt';
            note.textContent = message;
        }
        update('Chọn một thẻ để bắt đầu.');
        deck.forEach(([id, title], index) => {
            const card = document.createElement('button');
            card.type = 'button';
            const label = 'Thẻ ' + (index + 1);
            const image = new Image();
            image.alt = title;
            image.src = '/covers/categories/book-' + id + '.webp';
            function hide() {
                card.className = '';
                card.textContent = '✦';
                card.setAttribute('aria-label', label);
            }
            hide();
            card.addEventListener('click', () => {
                if (busy || card.className) return;
                card.className = 'revealed';
                card.replaceChildren(image);
                card.setAttribute('aria-label', label + ', ' + title);
                if (!first) {
                    first = {id, card, hide};
                    update(title + ' · Chọn thêm một thẻ.');
                    return;
                }
                moves++;
                const previous = first;
                first = null;
                if (previous.id === id) {
                    pairs++;
                    for (const match of [previous.card, card]) {
                        match.classList.add('matched');
                        match.setAttribute('aria-disabled', 'true');
                    }
                    update('Đúng rồi! ' + title + ' · ' + pairs + '/4 cặp.');
                    if (pairs === 4) setTimeout(showReward, 550);
                } else {
                    busy = true;
                    update(title + ' · Chưa khớp, thử lại nhé!');
                    setTimeout(() => {
                        previous.hide();
                        hide();
                        busy = false;
                    }, 1100);
                }
            });
            grid.append(card);
        });
        grid.firstElementChild.focus();
    }

    if (reward) showReward();
    open.addEventListener('click', () => {
        game.showModal();
        if (!reward && !grid.children.length) start();
        else if (reward) showReward();
    });
    game.querySelectorAll('.pairs-replay').forEach(button => button.addEventListener('click', start));
    invite.hidden = false;
})();
