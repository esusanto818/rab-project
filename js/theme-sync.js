// Compatibility adapter: legacy theme-sync API -> AppTheme.
// Canonical storage and DOM values: app_theme = dark | light.
(function (global) {
  'use strict';

  const LEGACY_DARK = 'dark-warm-obsidian';
  const LEGACY_LIGHT = 'light-soft-sage';

  function normalize(theme) {
    if (theme === 'light' || theme === LEGACY_LIGHT) return 'light';
    return 'dark';
  }

  function legacyName(theme) {
    return normalize(theme) === 'light' ? LEGACY_LIGHT : LEGACY_DARK;
  }

  function updateUI(theme) {
    const isLight = normalize(theme) === 'light';
    const icon = document.getElementById('theme-icon') ||
                 document.getElementById('theme_icon');
    const label = document.getElementById('theme_lbl');

    if (icon) icon.textContent = isLight ? '☀️' : '🌙';
    if (label) label.textContent = isLight ? 'Light' : 'Dark';
  }

  function controller() {
    return global.AppTheme || null;
  }

  function init() {
    const app = controller();

    if (!app) {
      console.warn(
        '[Theme] AppTheme belum tersedia. Pastikan js-func/theme.global.js dimuat.'
      );
      return;
    }

    updateUI(app.get());

    if (!global.__rabThemeAdapterBound) {
      global.__rabThemeAdapterBound = true;
      app.onChange(updateUI);
    }
  }

  function setTheme(theme) {
    const app = controller();
    if (!app) return;
    app.set(normalize(theme));
    updateUI(app.get());
  }

  function toggle() {
    const app = controller();
    if (!app) return;
    app.toggle();
    updateUI(app.get());
  }

  global.updateThemeUI = updateUI;
  global.toggleTheme = toggle;

  global.RabThemeSync = {
    getTheme: function () {
      const app = controller();
      return app ? legacyName(app.get()) : legacyName('dark');
    },
    setTheme: setTheme,
    cycleTheme: toggle,
    toggle: toggle,
    updateUI: updateUI,
    init: init
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
})(window);
