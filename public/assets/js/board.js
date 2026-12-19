// Перегляд партії: шахова дошка (SVG-фігури) + перевірка ходів через chess.js
document.addEventListener('DOMContentLoaded', function () {
    var root = document.getElementById('board');
    if (!root) {
        return;
    }

    if (typeof Chess === 'undefined') {
        root.textContent = 'Не вдалося завантажити шаховий рушій (потрібне інтернет-з\'єднання).';
        return;
    }

    var sans = JSON.parse(root.getAttribute('data-moves'));
    var files = 'abcdefgh';

    // ---------- Фігури: прості векторні силуети (viewBox 45x45) ----------
    var base = '<path class="shape" d="M11 39v-3.5c0-1.9 1.6-3.5 3.5-3.5h20c1.9 0 3.5 1.6 3.5 3.5V39z"/>';
    var band = '<path class="shape" d="M13 29h19v3H13z"/>';

    var shapes = {
        p: '<circle class="shape" cx="22.5" cy="14" r="5.2"/>'
         + '<path class="shape" d="M16.5 25c1.8-1.6 3.7-2.5 6-2.5s4.2.9 6 2.5c-1.5 2-2.4 4.5-2.4 7h-7.2c0-2.5-.9-5-2.4-7z"/>'
         + base,

        r: '<path class="shape" d="M12 9h5v3h3.5V9h4v3H28V9h5v10H12z"/>'
         + '<path class="shape" d="M15 19h15v13H15z"/>'
         + base,

        n: '<path class="shape" d="M14 32c0-8 3-9 7-12-2 .5-5 2-7 3l-3-4 9-11 1-4 3 2 3-1c7 3 10 9 10 18 0 3-.5 6-1 9z"/>'
         + '<circle class="eye" cx="19.5" cy="13.5" r="1.3"/>'
         + base,

        b: '<path class="shape" d="M22.5 6c-1.5 0-2.5 1-2.5 2.3 0 .8.4 1.4 1 1.9C16 13 14 18 14 22c0 3 1.5 7 4 10h9c2.5-3 4-7 4-10 0-4-2-9-7-11.8.6-.5 1-1.1 1-1.9C25 7 24 6 22.5 6z"/>'
         + '<path class="detail" d="M19.5 18h6M22.5 15v6"/>'
         + base,

        q: '<path class="shape" d="M11 15l4.5 14h14L34 15l-5.5 6-.5-10-3.5 9-2-11.5-2 11.5-3.5-9-.5 10z"/>'
         + '<circle class="shape" cx="11" cy="13.5" r="2.1"/>'
         + '<circle class="shape" cx="17" cy="9.5" r="2.1"/>'
         + '<circle class="shape" cx="22.5" cy="7.5" r="2.1"/>'
         + '<circle class="shape" cx="28" cy="9.5" r="2.1"/>'
         + '<circle class="shape" cx="34" cy="13.5" r="2.1"/>'
         + band + base,

        k: '<path class="shape" d="M22.5 14c-5 0-9.5 3-9.5 7.5 0 3 2 5.5 4.5 7.5h10c2.5-2 4.5-4.5 4.5-7.5 0-4.5-4.5-7.5-9.5-7.5z"/>'
         + '<rect class="shape" x="21" y="3" width="3" height="11" rx="0.8"/>'
         + '<rect class="shape" x="17.5" y="6.5" width="10" height="3" rx="0.8"/>'
         + band + base
    };

    function pieceSvg(color, type) {
        return '<svg class="piece ' + (color === 'w' ? 'pw' : 'pb') + '" viewBox="0 0 45 45" aria-hidden="true">'
            + shapes[type] + '</svg>';
    }

    var moveList = document.getElementById('moveList');
    var plyInfo = document.getElementById('plyInfo');

    var chess = new Chess();
    var positions = [snapshot(null)];
    var played = [];

    function snapshot(last) {
        var squares = {};
        for (var f = 0; f < 8; f++) {
            for (var r = 1; r <= 8; r++) {
                var sq = files[f] + r;
                var piece = chess.get(sq);
                if (piece) {
                    squares[sq] = piece.color + piece.type;
                }
            }
        }
        return { squares: squares, last: last };
    }

    for (var i = 0; i < sans.length; i++) {
        var m = chess.move(sans[i], { sloppy: true });
        if (!m) {
            break;
        }
        played.push(m.san);
        positions.push(snapshot({ from: m.from, to: m.to }));
    }

    var index = 0;
    var flipped = false;

    function escapeHtml(text) {
        return String(text).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function renderBoard() {
        var pos = positions[index];
        var ranks = flipped ? [1, 2, 3, 4, 5, 6, 7, 8] : [8, 7, 6, 5, 4, 3, 2, 1];
        var cols = flipped ? 'hgfedcba' : 'abcdefgh';
        var html = '';

        for (var ri = 0; ri < 8; ri++) {
            for (var ci = 0; ci < 8; ci++) {
                var rank = ranks[ri];
                var file = cols[ci];
                var sq = file + rank;
                var dark = (files.indexOf(file) + rank) % 2 === 1;
                var cls = 'sq ' + (dark ? 'dark' : 'light');

                if (pos.last && (pos.last.from === sq || pos.last.to === sq)) {
                    cls += ' last';
                }

                html += '<div class="' + cls + '">';

                var piece = pos.squares[sq];
                if (piece) {
                    html += pieceSvg(piece[0], piece[1]);
                }

                if (ci === 0) {
                    html += '<span class="coord coord-rank">' + rank + '</span>';
                }
                if (ri === 7) {
                    html += '<span class="coord coord-file">' + file + '</span>';
                }

                html += '</div>';
            }
        }

        root.innerHTML = html;
    }

    function renderMoves() {
        var html = '';

        for (var i = 0; i < played.length; i++) {
            if (i % 2 === 0) {
                html += '<span class="mv-num">' + (i / 2 + 1) + '.</span>';
            }
            html += '<a href="#" class="mv' + (index === i + 1 ? ' current' : '') + '" data-ply="' + (i + 1) + '">'
                + escapeHtml(played[i]) + '</a>';
        }

        if (played.length < sans.length) {
            html += '<p class="muted">Частину ходів не вдалося розібрати.</p>';
        }

        moveList.innerHTML = html || '<span class="muted">Ходів немає.</span>';

        var current = moveList.querySelector('.current');
        if (current) {
            moveList.scrollTop = current.offsetTop - moveList.clientHeight / 2;
        }

        plyInfo.textContent = 'Хід ' + index + ' з ' + played.length;
    }

    function go(n) {
        index = Math.max(0, Math.min(played.length, n));
        renderBoard();
        renderMoves();
    }

    document.querySelectorAll('.board-controls [data-act]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var act = btn.getAttribute('data-act');
            if (act === 'start') { go(0); }
            if (act === 'prev') { go(index - 1); }
            if (act === 'next') { go(index + 1); }
            if (act === 'end') { go(played.length); }
            if (act === 'flip') { flipped = !flipped; go(index); }
        });
    });

    moveList.addEventListener('click', function (event) {
        var target = event.target.closest('.mv');
        if (target) {
            event.preventDefault();
            go(parseInt(target.getAttribute('data-ply'), 10));
        }
    });

    document.addEventListener('keydown', function (event) {
        var tag = (event.target.tagName || '').toLowerCase();
        if (tag === 'input' || tag === 'textarea' || tag === 'select') {
            return;
        }
        if (event.key === 'ArrowLeft') { event.preventDefault(); go(index - 1); }
        if (event.key === 'ArrowRight') { event.preventDefault(); go(index + 1); }
    });

    go(0);
});