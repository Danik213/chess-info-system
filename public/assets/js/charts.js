
document.addEventListener('DOMContentLoaded', function () {
    var canvas = document.getElementById('ratingChart');

    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    var cfg = JSON.parse(canvas.getAttribute('data-chart'));

    var colors = {
        bullet: '#cf5b56',
        blitz: '#c9a24b',
        rapid: '#5b9a68',
        classical: '#4a79b5'
    };

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: cfg.labels,
            datasets: cfg.datasets.map(function (d) {
                return {
                    label: d.label,
                    data: d.data,
                    borderColor: colors[d.speed],
                    backgroundColor: colors[d.speed],
                    tension: 0.25,
                    spanGaps: true,
                    pointRadius: 4
                };
            })
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { color: '#e8e6e1' } } },
            scales: {
                x: { ticks: { color: '#9aa0aa' }, grid: { color: '#323843' } },
                y: { ticks: { color: '#9aa0aa' }, grid: { color: '#323843' } }
            }
        }
    });
});