/* Dashboard admin: grafik batang progres pengadaan & kesiapan + filter tahun. */
(function () {
    'use strict';

    var COLORS = { barang: '#102a4c', jasa: '#19a69b', capex: '#ecd3a8' };
    var LABELS = { barang: 'Barang', jasa: 'Jasa', capex: 'Capex' };

    // Plugin kecil untuk menulis nilai persen di atas setiap batang.
    var valueLabelPlugin = {
        id: 'adashValueLabels',
        afterDatasetsDraw: function (chart) {
            var ctx = chart.ctx;
            ctx.save();
            ctx.font = '500 9px Poppins, system-ui, sans-serif';
            ctx.fillStyle = '#102a4c';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';
            chart.data.datasets.forEach(function (dataset, i) {
                var meta = chart.getDatasetMeta(i);
                if (meta.hidden) {
                    return;
                }
                meta.data.forEach(function (bar, index) {
                    var value = dataset.data[index];
                    if (value === null || value === undefined) {
                        return;
                    }
                    ctx.fillText(value + '%', bar.x, bar.y - 2);
                });
            });
            ctx.restore();
        }
    };

    function renderChart(canvas) {
        var payload;
        try {
            payload = JSON.parse(canvas.getAttribute('data-adash-chart') || '{}');
        } catch (error) {
            return;
        }

        var datasets = ['barang', 'jasa', 'capex'].map(function (key) {
            return {
                label: LABELS[key],
                data: payload[key] || [],
                backgroundColor: COLORS[key],
                borderRadius: 2,
                barPercentage: 0.82,
                categoryPercentage: 0.72
            };
        });

        new window.Chart(canvas, {
            type: 'bar',
            data: { labels: payload.labels || [], datasets: datasets },
            plugins: [valueLabelPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 14 } },
                scales: {
                    y: {
                        min: 0,
                        max: 100,
                        ticks: {
                            stepSize: 20,
                            color: '#102a4c',
                            font: { size: 9, family: 'Poppins' },
                            callback: function (value) { return value + '%'; }
                        },
                        grid: { color: 'rgba(16, 42, 76, .12)' },
                        border: { display: false }
                    },
                    x: {
                        ticks: { color: '#102a4c', font: { size: 9, weight: '500', family: 'Poppins' } },
                        grid: { display: false },
                        border: { color: 'rgba(16, 42, 76, .25)' }
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 9, boxHeight: 9, color: '#102a4c', font: { size: 9, family: 'Poppins' }, padding: 14 }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return context.dataset.label + ': ' + (context.raw === null ? '-' : context.raw + '%');
                            }
                        }
                    }
                }
            }
        });
    }

    function init() {
        if (typeof window.Chart === 'function') {
            document.querySelectorAll('[data-adash-chart]').forEach(renderChart);
        }

        var yearSelect = document.querySelector('[data-adash-year]');
        var filterForm = document.querySelector('[data-adash-filter]');
        if (yearSelect && filterForm) {
            yearSelect.addEventListener('change', function () {
                filterForm.submit();
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
