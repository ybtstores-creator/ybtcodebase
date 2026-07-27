/**
 * YBT Packer Service — Theme Switcher & Live Customizer
 * Version: 1.0
 *
 * Features:
 *   🌗  Light / Dark / System theme toggle
 *   🎨  8 accent color presets (Teal, Blue, Purple, Pink, Amber, Emerald, Rose, Indigo)
 *   🖌️  Live preview of theme changes
 *   💾  Persisted to localStorage + user meta (AJAX)
 *   🔄  Follows system preference (prefers-color-scheme)
 */

(function ($) {
  'use strict';

  var THEMES = {
    STORAGE_KEY: 'ybt_theme_prefs',
    /** Available accent colors */
    ACCENTS: [
      { id: 'teal',    label: 'Teal',    color: '#0B7A70' },
      { id: 'blue',    label: 'Blue',    color: '#2563EB' },
      { id: 'purple',  label: 'Purple',  color: '#7C3AED' },
      { id: 'pink',    label: 'Pink',    color: '#DB2777' },
      { id: 'amber',   label: 'Amber',   color: '#D97706' },
      { id: 'emerald', label: 'Emerald', color: '#059669' },
      { id: 'rose',    label: 'Rose',    color: '#E11D48' },
      { id: 'indigo',  label: 'Indigo',  color: '#4F46E5' },
    ],
    /** Available theme modes */
    MODES: ['light', 'dark', 'system'],
  };

  var ajaxUrl =
    window.ybt_admin_shell?.ajaxUrl ||
    window.ybt_admin?.ajax_url ||
    ajaxurl ||
    '';
  var nonce =
    window.ybt_admin_shell?.nonce ||
    window.ybt_admin?.nonce ||
    '';

  // ===========================================================================
  // STATE
  // ===========================================================================
  var state = {
    mode: 'system',    // 'light' | 'dark' | 'system'
    accent: 'teal',
  };

  // ===========================================================================
  // LOAD / SAVE PREFERENCES
  // ===========================================================================
  function loadPrefs() {
    // Priority: 1) localStorage (fast), 2) server user meta (persistent across browsers)
    try {
      var saved = localStorage.getItem(THEMES.STORAGE_KEY);
      if (saved) {
        var parsed = JSON.parse(saved);
        state.mode = parsed.mode || 'system';
        state.accent = parsed.accent || 'teal';
        return; // localStorage wins
      }
    } catch (e) { /* ignore */ }

    // Fallback: server-provided user meta from ybt_admin_shell.theme
    if (window.ybt_admin_shell?.theme) {
      state.mode = ybt_admin_shell.theme.mode || 'system';
      state.accent = ybt_admin_shell.theme.accent || 'teal';
    }
  }

  function savePrefs() {
    try {
      localStorage.setItem(THEMES.STORAGE_KEY, JSON.stringify(state));
    } catch (e) { /* ignore */ }

    // Also persist to user meta (logged-in users only)
    if (nonce && ajaxUrl) {
      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: {
          action: 'ybt_save_theme_prefs',
          nonce: nonce,
          mode: state.mode,
          accent: state.accent,
        },
        // Fire-and-forget
      });
    }
  }

  // ===========================================================================
  // APPLY THEME
  // ===========================================================================
  function applyTheme() {
    var $body = $('body');

    // Remove all mode classes
    $body.removeClass('ybt-theme-light ybt-theme-dark');

    // Determine effective mode
    var effective;
    if (state.mode === 'system') {
      effective = window.matchMedia('(prefers-color-scheme: dark)').matches
        ? 'dark'
        : 'light';
    } else {
      effective = state.mode;
    }

    $body.addClass('ybt-theme-' + effective);

    // Remove all accent classes
    THEMES.ACCENTS.forEach(function (a) {
      $body.removeClass('ybt-accent-' + a.id);
    });
    $body.addClass('ybt-accent-' + state.accent);

    // Update switcher UI if present
    updateSwitcherUI(effective);
    updateCustomizerUI();

    // Dispatch event for other modules
    $(document).trigger('ybt:themeChange', {
      mode: state.mode,
      effective: effective,
      accent: state.accent,
    });
  }

  // ===========================================================================
  // UI UPDATES
  // ===========================================================================
  function updateSwitcherUI(effective) {
    // Theme toggle button in admin bar
    var $btn = $('#ybt-theme-toggle');
    if ($btn.length) {
      var icon = effective === 'dark' ? '🌙' : '☀️';
      var label = effective === 'dark' ? ' Light Mode' : ' Dark Mode';
      $btn.html(icon + label);
    }
  }

  function updateCustomizerUI() {
    // Accent swatches
    $('.ybt-accent-swatch').each(function () {
      var $swatch = $(this);
      var id = $swatch.data('accent');
      $swatch.toggleClass('active', id === state.accent);
    });

    // Mode radio buttons
    $('#ybt-mode-' + state.mode).prop('checked', true);
  }

  // ===========================================================================
  // BUILD THEME TOGGLE (admin bar)
  // ===========================================================================
  function buildThemeToggle() {
    if ($('#ybt-theme-toggle').length) return;
    if (!$('#wp-admin-bar').length) return;

    var html =
      '<li id="wp-admin-bar-ybt-theme" class="ybt-theme-item">' +
        '<a class="ab-item" href="#" id="ybt-theme-toggle">☀️ Dark Mode</a>' +
      '</li>';

    $('#wp-admin-bar-top-second').append(html);

    // Toggle click — cycle through modes
    $(document).on('click', '#ybt-theme-toggle', function (e) {
      e.preventDefault();
      cycleMode();
    });
  }

  function cycleMode() {
    var modes = THEMES.MODES;
    var idx = modes.indexOf(state.mode);
    state.mode = modes[(idx + 1) % modes.length];
    applyTheme();
    savePrefs();
  }

  // ===========================================================================
  // BUILD THEME CUSTOMIZER PANEL (modal)
  // ===========================================================================
  function buildCustomizerPanel() {
    if ($('#ybt-theme-customizer').length) return;

    // Accent swatches HTML
    var swatchesHtml = '';
    THEMES.ACCENTS.forEach(function (a) {
      swatchesHtml +=
        '<button class="ybt-accent-swatch' +
        (a.id === state.accent ? ' active' : '') +
        '" data-accent="' +
        a.id +
        '" style="--swatch:' +
        a.color +
        ';" title="' +
        a.label +
        '">' +
        '</button>';
    });

    var html =
      '<div id="ybt-theme-customizer" class="ybt-theme-customizer" style="display:none;">' +
        '<div class="ybt-theme-cz-header">' +
          '<strong><i class="fas fa-palette"></i> Theme Settings</strong>' +
          '<button class="ybt-theme-cz-close">&times;</button>' +
        '</div>' +
        '<div class="ybt-theme-cz-body">' +

          // --- Theme Mode ---
          '<div class="ybt-theme-cz-section">' +
            '<label class="ybt-theme-cz-label">Theme Mode</label>' +
            '<div class="ybt-theme-cz-radio-group">' +
              '<label class="ybt-theme-cz-radio' +
              (state.mode === 'light' ? ' active' : '') +
              '">' +
                '<input type="radio" name="ybt_theme_mode" id="ybt-mode-light" value="light"' +
                (state.mode === 'light' ? ' checked' : '') +
                '> ☀️ Light' +
              '</label>' +
              '<label class="ybt-theme-cz-radio' +
              (state.mode === 'dark' ? ' active' : '') +
              '">' +
                '<input type="radio" name="ybt_theme_mode" id="ybt-mode-dark" value="dark"' +
                (state.mode === 'dark' ? ' checked' : '') +
                '> 🌙 Dark' +
              '</label>' +
              '<label class="ybt-theme-cz-radio' +
              (state.mode === 'system' ? ' active' : '') +
              '">' +
                '<input type="radio" name="ybt_theme_mode" id="ybt-mode-system" value="system"' +
                (state.mode === 'system' ? ' checked' : '') +
                '> 💻 System' +
              '</label>' +
            '</div>' +
          '</div>' +

          // --- Accent Color ---
          '<div class="ybt-theme-cz-section">' +
            '<label class="ybt-theme-cz-label">Accent Color</label>' +
            '<div class="ybt-theme-cz-swatches">' +
              swatchesHtml +
            '</div>' +
          '</div>' +

          // --- Quick Preview ---
          '<div class="ybt-theme-cz-section">' +
            '<label class="ybt-theme-cz-label">Preview</label>' +
            '<div class="ybt-theme-cz-preview">' +
              '<div class="ybt-cz-preview-card">' +
                '<div class="ybt-cz-preview-header">Card Title</div>' +
                '<div class="ybt-cz-preview-body">' +
                  '<span class="ybt-cz-badge">Badge</span> ' +
                  '<button class="ybt-cz-btn">Button</button>' +
                '</div>' +
              '</div>' +
            '</div>' +
          '</div>' +

        '</div>' +
      '</div>';

    $('body').append(html);

    // --- Events ---

    // Open customizer from admin bar
    if (!$('#ybt-theme-customizer-btn').length && $('#wp-admin-bar').length) {
      var btnHtml =
        '<li id="wp-admin-bar-ybt-customizer" class="ybt-cz-item">' +
          '<a class="ab-item" href="#" id="ybt-theme-customizer-btn">' +
            '<i class="fas fa-palette"></i> Theme' +
          '</a>' +
        '</li>';
      $('#wp-admin-bar-top-second').append(btnHtml);
    }

    $(document).on('click', '#ybt-theme-customizer-btn', function (e) {
      e.preventDefault();
      $('#ybt-theme-customizer').fadeIn(200);
      updateCustomizerUI();
    });

    $(document).on('click', '.ybt-theme-cz-close', function () {
      $('#ybt-theme-customizer').fadeOut(200);
    });

    $(document).on('click', function (e) {
      if (
        $(e.target).closest('#ybt-theme-customizer, #wp-admin-bar-ybt-customizer')
          .length === 0
      ) {
        $('#ybt-theme-customizer').fadeOut(200);
      }
    });

    // Mode radio change
    $(document).on('change', '[name="ybt_theme_mode"]', function () {
      state.mode = $(this).val();
      applyTheme();
      savePrefs();
    });

    // Accent swatch click
    $(document).on('click', '.ybt-accent-swatch', function () {
      state.accent = $(this).data('accent');
      applyTheme();
      savePrefs();
    });
  }

  // ===========================================================================
  // LISTEN FOR SYSTEM THEME CHANGES
  // ===========================================================================
  function listenSystemTheme() {
    var mq = window.matchMedia('(prefers-color-scheme: dark)');
    mq.addEventListener('change', function () {
      // Only re-apply when in 'system' mode
      if (state.mode === 'system') {
        applyTheme();
      }
    });
  }

  // ===========================================================================
  // ADD THEME PREFS TO ALL PAGES (inline script for FOUC prevention)
  // ===========================================================================
  function preventFOUC() {
    // Inject inline style blocking to prevent flash of wrong theme
    // We do this by adding a style tag early
    if (state.mode === 'dark' || (state.mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      $('html').css('background', '#0f172a');
    }
  }

  // ===========================================================================
  // CUSTOM EVENTS FOR OTHER MODULES
  // ===========================================================================
  // Let the automation engine know about theme changes for chart/color updates

  // ===========================================================================
  // INIT
  // ===========================================================================
  function init() {
    loadPrefs();
    preventFOUC();
    applyTheme();
    buildThemeToggle();
    buildCustomizerPanel();
    listenSystemTheme();
    savePrefs(); // Ensure user meta is set on first load

    if (typeof WP_DEBUG !== 'undefined' && WP_DEBUG) console.log('[YBT Theme] Switcher initialized — mode: ' + state.mode + ', accent: ' + state.accent);
  }

  // Wait for DOM + body ready
  $(document).ready(init);
})(jQuery);
