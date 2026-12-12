(function () {
    'use strict';

    function loadReport(key) {
        var panel = document.querySelector('[data-adm-panel="' + key + '"]');
        if (!panel || !panel.hasAttribute('data-deferred') || panel.dataset.loading) return;
        panel.dataset.loading = '1';
        panel.textContent = 'Loading report…';
        fetch('dashboard-panel.php?panel=' + encodeURIComponent(key), {cache: 'no-store'})
            .then(function (response) {
                if (!response.ok || response.redirected) throw new Error('Report unavailable');
                return response.text();
            })
            .then(function (html) {
                if (!html.trim()) throw new Error('Empty report');
                panel.innerHTML = html;
                panel.querySelectorAll('script[data-report-chart]').forEach(function (source) {
                    var script = document.createElement('script');
                    script.textContent = '(function(){\n' + source.textContent + '\n})();';
                    source.replaceWith(script);
                });
                panel.removeAttribute('data-deferred');
                resizeChartsInPanel(panel);
            })
            .catch(function () {
                panel.textContent = 'Report unavailable. ';
                var retry = document.createElement('button');
                retry.textContent = 'Retry';
                retry.onclick = function () { loadReport(key); };
                panel.appendChild(retry);
            })
            .finally(function () { delete panel.dataset.loading; });
    }

    function resizeChartsInPanel(panel) {
        if (!panel || typeof Chart === 'undefined') {
            return;
        }
        panel.querySelectorAll('canvas').forEach(function (canvas) {
            var chart = Chart.getChart(canvas);
            if (chart) {
                chart.resize();
            }
        });
    }

    function resizeActiveTabCharts() {
        var activePanel = document.querySelector('[data-adm-panel].active');
        if (!activePanel) {
            return;
        }
        window.requestAnimationFrame(function () {
            resizeChartsInPanel(activePanel);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!document.querySelector('.admin-page')) {
            return;
        }

        document.querySelectorAll('[data-adm-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                loadReport(btn.dataset.admTab);
                window.setTimeout(resizeActiveTabCharts, 60);
            });
        });

        window.addEventListener('resize', resizeActiveTabCharts);
        window.setTimeout(resizeActiveTabCharts, 120);
        window.admResizeActiveTabCharts = resizeActiveTabCharts;
    });
})();
