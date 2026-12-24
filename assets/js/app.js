(function () {
    'use strict';

    document.documentElement.classList.add('js');

    document.querySelectorAll('input[data-autosubmit]').forEach(function (input) {
        input.addEventListener('change', function () {
            input.form.submit();
        });
    });

    document.addEventListener('click', function (event) {
        document.querySelectorAll('details.color-menu[open]').forEach(function (menu) {
            if (!menu.contains(event.target)) {
                menu.removeAttribute('open');
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            document.querySelectorAll('details.color-menu[open]').forEach(function (menu) {
                menu.removeAttribute('open');
                menu.querySelector('summary').focus();
            });
        }
    });

    document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () {
            select.form.submit();
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () {
            window.print();
        });
    });

    var range = document.getElementById('progress');
    var output = document.getElementById('progress-out');
    var status = document.getElementById('status');
    if (range && output) {
        var showProgress = function () {
            output.textContent = range.value + '%';
        };
        range.addEventListener('input', function () {
            showProgress();
            if (status && range.value === '100' && (status.value === '1' || status.value === '2')) {
                status.value = '3';
            }
        });
        if (status) {
            status.addEventListener('change', function () {
                if (status.value === '3') {
                    range.value = '100';
                } else if (range.value === '100' && (status.value === '1' || status.value === '2')) {
                    range.value = '90';
                }
                showProgress();
            });
        }
        showProgress();
    }

    var tagsInput = document.getElementById('tags');
    document.querySelectorAll('[data-add-tag]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!tagsInput) {
                return;
            }
            var name = button.dataset.addTag;
            var current = tagsInput.value.split(',').map(function (t) { return t.trim(); }).filter(Boolean);
            if (current.indexOf(name) === -1) {
                current.push(name);
            }
            tagsInput.value = current.join(', ');
            tagsInput.focus();
        });
    });

    var dataElement = document.getElementById('stats-data');
    if (!dataElement || !window.Chart) {
        return;
    }

    var data = JSON.parse(dataElement.textContent);
    var ink = '#1b1f1d';
    var navy = '#17594a';
    var blue = '#b8913a';
    var green = '#17594a';
    var palette = ['#17594a', '#b8913a', '#6f9c8c', '#3f4a45', '#c96f4a', '#8c7aa8', '#a9b8b0', '#d9c48f'];
    var statusColors = { 1: '#a9b8b0', 2: '#b8913a', 3: '#17594a', 4: '#d3d0c7' };
    var priorityColors = { 1: '#a33a2c', 2: '#b8913a', 3: '#17594a', 4: '#6f9c8c', 5: '#c9c6bc' };

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#5d635f';
    Chart.defaults.borderColor = '#e7e5df';
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.plugins.legend.labels.boxWidth = 10;
    Chart.defaults.plugins.legend.labels.boxHeight = 10;
    Chart.defaults.plugins.tooltip.backgroundColor = ink;
    Chart.defaults.plugins.tooltip.cornerRadius = 4;
    Chart.defaults.plugins.tooltip.padding = 9;

    function goTo(param, rows) {
        return function (event, elements) {
            if (!elements.length) {
                return;
            }
            var row = rows[elements[0].index];
            if (row && row.id !== null) {
                window.location.href = 'index.php?view=all&' + param + '=' + encodeURIComponent(row.id);
            }
        };
    }

    function pointer(event, elements) {
        event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
    }

    function labels(rows) {
        return rows.map(function (r) { return r.label; });
    }

    function totals(rows) {
        return rows.map(function (r) { return r.total; });
    }

    function colorsFor(rows, map) {
        return rows.map(function (r, i) { return (map && map[r.id]) || palette[i % palette.length]; });
    }

    function create(id, config) {
        var canvas = document.getElementById(id);
        if (canvas) {
            new Chart(canvas, config);
        }
    }

    var integerAxis = { beginAtZero: true, ticks: { precision: 0 } };

    create('chart-status', {
        type: 'doughnut',
        data: {
            labels: labels(data.status),
            datasets: [{ data: totals(data.status), backgroundColor: colorsFor(data.status, statusColors), borderWidth: 2, borderColor: '#fff' }]
        },
        options: { cutout: '62%', onClick: goTo('status', data.status), onHover: pointer, plugins: { legend: { position: 'bottom' } } }
    });

    create('chart-priority', {
        type: 'bar',
        data: {
            labels: labels(data.priority),
            datasets: [{ label: 'Tasks', data: totals(data.priority), backgroundColor: colorsFor(data.priority, priorityColors), borderRadius: 2, maxBarThickness: 40 }]
        },
        options: { onClick: goTo('priority', data.priority), onHover: pointer, plugins: { legend: { display: false } }, scales: { y: integerAxis, x: { ticks: { maxRotation: 0, autoSkip: false, font: { size: 11 } } } } }
    });

    create('chart-category', {
        type: 'doughnut',
        data: {
            labels: labels(data.category),
            datasets: [{ data: totals(data.category), backgroundColor: colorsFor(data.category), borderWidth: 2, borderColor: '#fff' }]
        },
        options: { cutout: '62%', onClick: goTo('category', data.category), onHover: pointer, plugins: { legend: { position: 'bottom' } } }
    });

    create('chart-tag', {
        type: 'bar',
        data: {
            labels: labels(data.tag).map(function (l) { return '#' + l; }),
            datasets: [{ label: 'Tasks', data: totals(data.tag), backgroundColor: navy, borderRadius: 2, maxBarThickness: 16 }]
        },
        options: { indexAxis: 'y', onClick: goTo('tag', data.tag), onHover: pointer, plugins: { legend: { display: false } }, scales: { x: integerAxis } }
    });

    create('chart-monthly', {
        type: 'line',
        data: {
            labels: data.monthly.map(function (m) { return m.label; }),
            datasets: [
                { label: 'Created', data: data.monthly.map(function (m) { return m.created; }), borderColor: navy, backgroundColor: 'rgba(23, 89, 74, .07)', fill: true, borderWidth: 2, pointRadius: 2.5, tension: 0 },
                { label: 'Completed', data: data.monthly.map(function (m) { return m.completed; }), borderColor: blue, backgroundColor: blue, borderWidth: 2, pointRadius: 2.5, tension: 0 }
            ]
        },
        options: { interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom' } }, scales: { y: integerAxis } }
    });
})();
