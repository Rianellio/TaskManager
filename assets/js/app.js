(function () {
    'use strict';

    document.documentElement.classList.add('js');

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
    var ink = '#1f2a44';
    var inkSoft = '#3b5a99';
    var green = '#2f7d4f';
    var palette = [ink, inkSoft, '#7f97c2', green, '#9a7b3f', '#8a8f99', '#b9c6dc', '#5b7f6a'];
    var statusColors = { 1: '#9db1d3', 2: inkSoft, 3: green, 4: '#a3a9b4' };
    var priorityColors = { 1: ink, 2: inkSoft, 3: '#7f97c2', 4: '#b9c6dc', 5: '#d5dce7' };

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 13;
    Chart.defaults.color = '#5e6470';
    Chart.defaults.borderColor = '#e4e8ee';
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.plugins.legend.labels.boxWidth = 12;
    Chart.defaults.plugins.legend.labels.boxHeight = 12;
    Chart.defaults.plugins.tooltip.backgroundColor = ink;
    Chart.defaults.plugins.tooltip.cornerRadius = 3;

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
        options: { onClick: goTo('status', data.status), onHover: pointer, plugins: { legend: { position: 'bottom' } } }
    });

    create('chart-priority', {
        type: 'bar',
        data: {
            labels: labels(data.priority),
            datasets: [{ label: 'Tasks', data: totals(data.priority), backgroundColor: colorsFor(data.priority, priorityColors), borderRadius: 2, maxBarThickness: 48 }]
        },
        options: { onClick: goTo('priority', data.priority), onHover: pointer, plugins: { legend: { display: false } }, scales: { y: integerAxis } }
    });

    create('chart-category', {
        type: 'doughnut',
        data: {
            labels: labels(data.category),
            datasets: [{ data: totals(data.category), backgroundColor: colorsFor(data.category), borderWidth: 2, borderColor: '#fff' }]
        },
        options: { onClick: goTo('category', data.category), onHover: pointer, plugins: { legend: { position: 'bottom' } } }
    });

    create('chart-tag', {
        type: 'bar',
        data: {
            labels: labels(data.tag).map(function (l) { return '#' + l; }),
            datasets: [{ label: 'Tasks', data: totals(data.tag), backgroundColor: inkSoft, borderRadius: 2, maxBarThickness: 22 }]
        },
        options: { indexAxis: 'y', onClick: goTo('tag', data.tag), onHover: pointer, plugins: { legend: { display: false } }, scales: { x: integerAxis } }
    });

    create('chart-monthly', {
        type: 'line',
        data: {
            labels: data.monthly.map(function (m) { return m.label; }),
            datasets: [
                { label: 'Created', data: data.monthly.map(function (m) { return m.created; }), borderColor: inkSoft, backgroundColor: inkSoft, borderWidth: 2, pointRadius: 3, tension: 0 },
                { label: 'Completed', data: data.monthly.map(function (m) { return m.completed; }), borderColor: green, backgroundColor: green, borderWidth: 2, pointRadius: 3, tension: 0 }
            ]
        },
        options: { interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom' } }, scales: { y: integerAxis } }
    });
})();
