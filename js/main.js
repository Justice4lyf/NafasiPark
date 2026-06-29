/* NafasiPark - main.js : theme toggle + small UI helpers */
(function () {
  'use strict';

  var root = document.documentElement;

  function applyTheme(dark) {
    root.classList.toggle('dark-mode', dark);
    // keep body in sync too (some selectors target body)
    if (document.body) document.body.classList.toggle('dark-mode', dark);
    localStorage.setItem('np-theme', dark ? 'dark' : 'light');
  }

  document.addEventListener('DOMContentLoaded', function () {
    // sync body class with the early <head> script
    var isDark = root.classList.contains('dark-mode');
    if (document.body) document.body.classList.toggle('dark-mode', isDark);

    var toggle = document.getElementById('themeToggle');
    if (toggle) {
      toggle.addEventListener('click', function () {
        applyTheme(!root.classList.contains('dark-mode'));
      });
    }

    // Mobile nav burger
    var burger = document.getElementById('navBurger');
    var nav = document.getElementById('mainNav');
    if (burger && nav) {
      burger.addEventListener('click', function () { nav.classList.toggle('open'); });
    }

    // Confirm destructive actions
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
      el.addEventListener('click', function (e) {
        if (!confirm(el.getAttribute('data-confirm'))) e.preventDefault();
      });
    });
  });
})();
