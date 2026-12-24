(function () {
    'use strict';
    var theme = null;
    try {
        theme = localStorage.getItem('theme');
    } catch (e) {}
    if (theme !== 'dark') {
        theme = 'light';
    }
    document.documentElement.setAttribute('data-theme', theme);
    document.documentElement.classList.add('js');
})();
