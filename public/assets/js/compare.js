
document.addEventListener('DOMContentLoaded', function () {
    var canvas = document.getElementById('compareChart');

    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    var cfg = JSON.parse(canvas.getAttribute('data-chart'));

    var palette = [
        { line: '#c9a24b', fill: 'rgba(201, 162, 75, 0.25)' },
        { line: '#4a79b5', fill: 'rgba(74, 121, 181, 0.25)' }
    ];

    new Chart(canvas, {
        type: 'radar',
        data: {
            labels: cfg.labels,
            datasets: cfg.datasets.map(function (d, i) {
                return {
                    label: d.label,
                    data: d.data,
                    raw: d.raw,
                    borderColor: palette[i].line,
                    backgroundColor: palette[i].fill,
                    pointBackgroundColor: palette[i].line,
                    borderWidth: 2,
                    spanGaps: true
                };
            })
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { labels: { color: '#e8e6e1' } },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            var raw = ctx.dataset.raw ? ctx.dataset.raw[ctx.dataIndex] : ctx.formattedValue;
                            return ctx.dataset.label + ': ' + raw;
                        }
                    }
                }
            },
            scales: {
                r: {
                    min: 0,
                    max: 100,
                    ticks: { display: false, stepSize: 20 },
                    grid: { color: '#323843' },
                    angleLines: { color: '#323843' },
                    pointLabels: { color: '#e8e6e1', font: { size: 13 } }
                }
            }
        }
    });
});