// Графік динаміки рейтингу (Chart.js): вибір формату кнопками, справжня вісь часу
document.addEventListener('DOMContentLoaded', function () {
    var canvas = document.getElementById('ratingChart');

    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    var cfg = JSON.parse(canvas.getAttribute('data-chart'));
    var tabs = document.querySelectorAll('#chartTabs a');

    var colors = {
        bullet: '#cf5b56',
        blitz: '#c9a24b',
        rapid: '#5b9a68',
        classical: '#4a79b5'
    };

    // загальний період даних у днях: від нього залежить формат підписів дат
    var min = Infinity;
    var max = -Infinity;
    cfg.datasets.forEach(function (d) {
        d.data.forEach(function (p) {
            if (p.x < min) { min = p.x; }
            if (p.x > max) { max = p.x; }
        });
    });
    var spanDays = (max - min) / 86400000;

    function formatTick(value) {
        var date = new Date(value);
        if (spanDays < 120) {
            return date.toLocaleDateString('uk-UA', { day: 'numeric', month: 'short' });
        }
        return date.toLocaleDateString('uk-UA', { month: 'short', year: 'numeric' });
    }

    var chart = new Chart(canvas, {
        type: 'line',
        data: {
            datasets: cfg.datasets.map(function (d) {
                return {
                    label: d.label,
                    data: d.data,
                    borderColor: colors[d.speed],
                    backgroundColor: colors[d.speed],
                    borderWidth: 2,
                    tension: 0.2,
                    pointRadius: d.data.length > 80 ? 0 : 4,
                    pointHoverRadius: 5
                };
            })
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'nearest', axis: 'x', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: function (items) {
                            return new Date(items[0].parsed.x).toLocaleDateString('uk-UA');
                        }
                    }
                }
            },
            scales: {
                x: {
                    type: 'linear',
                    ticks: { color: '#9aa0aa', maxTicksLimit: 7, callback: formatTick },
                    grid: { color: '#323843' }
                },
                y: {
                    grace: '5%',
                    ticks: { color: '#9aa0aa' },
                    grid: { color: '#323843' }
                }
            }
        }
    });

    // показуємо один формат за раз, тоді вісь рейтингу масштабується під нього
    function show(speed) {
        cfg.datasets.forEach(function (d, i) {
            chart.setDatasetVisibility(i, d.speed === speed);
        });
        chart.update();

        tabs.forEach(function (a) {
            a.classList.toggle('active', a.getAttribute('data-speed') === speed);
        });
    }

    tabs.forEach(function (a) {
        a.addEventListener('click', function (event) {
            event.preventDefault();
            show(a.getAttribute('data-speed'));
        });
    });

    show(cfg.default);
});