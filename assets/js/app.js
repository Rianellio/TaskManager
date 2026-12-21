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
    var palette = ['#3d5af1', '#f59e0b', '#13795b', '#c62f3c', '#8b5cf6', '#0891b2', '#db2777', '#65a30d', '#ea580c', '#64748b'];
    var statusColors = { 1: '#f59e0b', 2: '#3d5af1', 3: '#13795b', 4: '#94a3b8' };
    var priorityColors = { 1: '#c62f3c', 2: '#f59e0b', 3: '#13795b', 4: '#3d5af1', 5: '#94a3b8' };

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#5b6478';
    Chart.defaults.maintainAspectRatio = false;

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
            datasets: [{ data: totals(data.status), backgroundColor: colorsFor(data.status, statusColors), borderWidth: 2 }]
        },
        options: { onClick: goTo('status', data.status), onHover: pointer, plugins: { legend: { position: 'bottom' } } }
    });

    create('chart-priority', {
        type: 'bar',
        data: {
            labels: labels(data.priority),
            datasets: [{ label: 'Tasks', data: totals(data.priority), backgroundColor: colorsFor(data.priority, priorityColors), borderRadius: 6 }]
        },
        options: { onClick: goTo('priority', data.priority), onHover: pointer, plugins: { legend: { display: false } }, scales: { y: integerAxis } }
    });

    create('chart-category', {
        type: 'pie',
        data: {
            labels: labels(data.category),
            datasets: [{ data: totals(data.category), backgroundColor: colorsFor(data.category), borderWidth: 2 }]
        },
        options: { onClick: goTo('category', data.category), onHover: pointer, plugins: { legend: { position: 'bottom' } } }
    });

    create('chart-tag', {
        type: 'bar',
        data: {
            labels: labels(data.tag).map(function (l) { return '#' + l; }),
            datasets: [{ label: 'Tasks', data: totals(data.tag), backgroundColor: '#8b5cf6', borderRadius: 6 }]
        },
        options: { indexAxis: 'y', onClick: goTo('tag', data.tag), onHover: pointer, plugins: { legend: { display: false } }, scales: { x: integerAxis } }
    });

    create('chart-monthly', {
        type: 'line',
        data: {
            labels: data.monthly.map(function (m) { return m.label; }),
            datasets: [
                { label: 'Created', data: data.monthly.map(function (m) { return m.created; }), borderColor: '#3d5af1', backgroundColor: 'rgba(61, 90, 241, .12)', fill: true, tension: .3 },
                { label: 'Completed', data: data.monthly.map(function (m) { return m.completed; }), borderColor: '#13795b', backgroundColor: 'rgba(19, 121, 91, .12)', fill: true, tension: .3 }
            ]
        },
        options: { interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom' } }, scales: { y: integerAxis } }
    });
})();
