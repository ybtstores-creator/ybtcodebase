/**
 * YBT Packer Service — Admin Automation Engine
 * Version: 1.0
 * 
 * Features:
 *   ⌨️  Keyboard shortcuts (Ctrl+Enter, Escape, Ctrl+S, / to focus search)
 *   🔄  Dashboard auto-refresh (live stats polling)
 *   🔍  Smart auto-complete (debounced AJAX search)
 *   ♾️  Infinite scroll for tracking tables
 *   💾  Auto-save for settings forms
 *   ⏳  Bulk action progress tracking
 *   🔔  Live notification polling
 *   🧠  Smart defaults & auto-fill
 *   ⚡  Debounced input handlers
 */

(function ($) {
  'use strict';

  // ===========================================================================
  // CONFIGURATION
  // ===========================================================================
  var AUTOMATION = {
    // Dashboard auto-refresh interval (ms)
    DASHBOARD_REFRESH_MS: 30000,
    // Notification polling interval (ms) — 0 to disable
    NOTIFICATION_POLL_MS: 60000,
    // Auto-save debounce delay (ms)
    AUTOSAVE_DELAY_MS: 2000,
    // Search debounce delay (ms)
    SEARCH_DEBOUNCE_MS: 350,
    // Infinite scroll threshold (px from bottom)
    SCROLL_THRESHOLD: 200,
    // Max auto-complete results
    MAX_AUTOCOMPLETE: 10,
    // Whether auto-save is enabled
    AUTOSAVE_ENABLED: true,
    // Whether keyboard shortcuts are enabled
    KEYBOARD_SHORTCUTS: true,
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
  // UTILITY
  // ===========================================================================
  function escapeHtml(text) {
    if (!text) return '';
    return String(text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  /** Debounce — returns a function that delays invoking fn */
  function debounce(fn, delay) {
    var timer = null;
    return function () {
      var context = this;
      var args = arguments;
      clearTimeout(timer);
      timer = setTimeout(function () {
        fn.apply(context, args);
      }, delay);
    };
  }

  /** Throttle — ensures fn is called at most once per interval */
  function throttle(fn, limit) {
    var inThrottle = false;
    return function () {
      if (!inThrottle) {
        fn.apply(this, arguments);
        inThrottle = true;
        setTimeout(function () {
          inThrottle = false;
        }, limit);
      }
    };
  }

  /** Notification helper */
  function notify(type, message, title) {
    if (typeof YBTToast !== 'undefined') {
      YBTToast.show({
        type: type,
        title: title || '',
        message: message,
        duration: 4000,
      });
    } else if (typeof showAlert === 'function') {
      showAlert(type, message);
    }
  }

  // ===========================================================================
  // 1. ⌨️ KEYBOARD SHORTCUTS
  // ===========================================================================
  function initKeyboardShortcuts() {
    if (!AUTOMATION.KEYBOARD_SHORTCUTS) return;

    $(document).on('keydown', function (e) {
      // Ignore if user is typing in an input/textarea
      var tag = e.target.tagName;
      var isInput = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT';

      // --- Ctrl+Enter / Cmd+Enter: submit current form ---
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        e.preventDefault();
        var $form = $(e.target).closest('form');
        if ($form.length) {
          $form.find('[type="submit"]').trigger('click');
        }
        return;
      }

      // --- Ctrl+S / Cmd+S: save current form ---
      if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        var $form2 = $(e.target).closest('form');
        if ($form2.length) {
          $form2.find('[type="submit"]').trigger('click');
        } else {
          // Find any visible save button
          $('.ybt-btn-primary[type="submit"]:visible:first').trigger('click');
        }
        return;
      }

      // --- Escape: close modals ---
      if (e.key === 'Escape') {
        $('.ybt-modal-overlay:visible').fadeOut(200);
        $('.ybt-toast').fadeOut(200);
        return;
      }

      // --- / (slash): focus search when not typing ---
      if (
        e.key === '/' &&
        !isInput &&
        !e.ctrlKey &&
        !e.metaKey &&
        !e.altKey
      ) {
        e.preventDefault();
        var $search = $(
          '.ybt-shell-search input, ' +
            '#search-input, ' +
            'input[type="search"]:visible:first'
        ).first();
        if ($search.length) {
          $search.focus().select();
        }
        return;
      }
    });
  }

  // ===========================================================================
  // 2. 🔄 DASHBOARD AUTO-REFRESH
  // ===========================================================================
  function initDashboardAutoRefresh() {
    if (!AUTOMATION.DASHBOARD_REFRESH_MS) return;
    // Only on dashboard pages
    if (!$('#ybt-dashboard-stats').length && !$('.ybt-dashboard-grid').length) {
      return;
    }

    var $container = $('#ybt-dashboard-stats, .ybt-dashboard-grid').first();

    function refreshStats() {
      if (!ajaxUrl || !nonce) return;

      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: {
          action: 'ybt_get_dashboard_stats',
          nonce: nonce,
          force_refresh: 'false',
        },
        success: function (response) {
          if (!response.success) return;

          var data = response.data?.stats || response.data;
          if (!data) return;

          // Animate stat counters
          $('.ybt-stat-value').each(function () {
            var $el = $(this);
            var key = $el.data('stat-key');
            if (key && data[key] !== undefined) {
              animateCounter($el, parseInt(data[key], 10));
            }
          });

          // Update stat cards
          if (data.total_tracking !== undefined)
            $('#stat-total-tracking').text(data.total_tracking);
          if (data.not_received !== undefined)
            $('#stat-not-received').text(data.not_received);
          if (data.received !== undefined)
            $('#stat-received').text(data.received);
          if (data.packed !== undefined) $('#stat-packed').text(data.packed);
          if (data.completed !== undefined)
            $('#stat-completed').text(data.completed);
          if (data.today_added !== undefined)
            $('#stat-today').text(data.today_added);
          if (data.total_users !== undefined)
            $('#stat-users').text(data.total_users);
        },
        error: function () {
          // Silently retry on next cycle
        },
      });
    }

    function animateCounter($el, target) {
      var current = parseInt($el.text(), 10) || 0;
      if (current === target) return;
      var step = Math.max(1, Math.ceil(Math.abs(target - current) / 20));
      var interval = setInterval(function () {
        current = parseInt($el.text(), 10) || 0;
        if (current < target) {
          $el.text(Math.min(current + step, target));
        } else if (current > target) {
          $el.text(Math.max(current - step, target));
        } else {
          clearInterval(interval);
        }
      }, 40);
    }

    // Initial load delay, then periodic refresh
    setTimeout(refreshStats, 2000);
    setInterval(refreshStats, AUTOMATION.DASHBOARD_REFRESH_MS);

    // Also refresh on page visibility change (tab switch)
    $(document).on('visibilitychange', function () {
      if (!document.hidden) {
        refreshStats();
      }
    });
  }

  // ===========================================================================
  // 3. 🔍 SMART AUTO-COMPLETE / SEARCH
  // ===========================================================================
  function initSmartAutocomplete() {
    // Auto-complete for tracking number inputs
    $('.ybt-autocomplete-tracking').each(function () {
      var $input = $(this);
      var $dropdown = $('<div class="ybt-autocomplete-dropdown"></div>');
      $input.after($dropdown);
      $dropdown.hide();

      var doSearch = debounce(function () {
        var query = $input.val().trim();
        if (query.length < 2) {
          $dropdown.hide();
          return;
        }

        $.ajax({
          url: ajaxUrl,
          type: 'POST',
          data: {
            action: 'ybt_smart_search',
            nonce: nonce,
            query: query,
            limit: AUTOMATION.MAX_AUTOCOMPLETE,
          },
          success: function (response) {
            if (!response.success || !response.data?.length) {
              $dropdown.hide();
              return;
            }

            var html = '';
            response.data.forEach(function (item) {
              var tn = escapeHtml(item.tracking_number || item);
              var status = item.status
                ? '<span class="ybt-ac-status">' +
                  escapeHtml(item.status.replace(/_/g, ' ')) +
                  '</span>'
                : '';
              html +=
                '<div class="ybt-autocomplete-item" data-value="' +
                tn +
                '">' +
                '<span class="ybt-ac-tn">' +
                tn +
                '</span> ' +
                status +
                '</div>';
            });

            $dropdown.html(html).show();
          },
          error: function () {
            $dropdown.hide();
          },
        });
      }, AUTOMATION.SEARCH_DEBOUNCE_MS);

      $input.on('input', doSearch);
      $input.on('blur', function () {
        setTimeout(function () {
          $dropdown.hide();
        }, 200);
      });
      $input.on('focus', function () {
        if ($dropdown.children().length) $dropdown.show();
      });

      // Select item
      $dropdown.on('click', '.ybt-autocomplete-item', function () {
        $input.val($(this).data('value'));
        $dropdown.hide();
        $input.trigger('autocomplete:selected', $(this).data('value'));
      });
    });

    // Debounced search on any .ybt-live-search input
    $('.ybt-live-search').each(function () {
      var $input = $(this);
      var $target = $($input.data('target') || '#search-results');
      var doSearch = debounce(function () {
        var query = $input.val().trim();
        if (query.length < 1) {
          $target.empty().hide();
          return;
        }

        $target.html(
          '<div class="ybt-search-loading"><i class="fas fa-spinner fa-spin"></i></div>'
        );

        $.ajax({
          url: ajaxUrl,
          type: 'POST',
          data: {
            action: $input.data('action') || 'ybt_advanced_search',
            nonce: nonce,
            tracking: query,
            limit: 20,
          },
          success: function (response) {
            if (response.success && response.data?.length) {
              renderSearchResults($target, response.data);
            } else {
              $target.html(
                '<div class="ybt-search-empty">' +
                  escapeHtml(
                    $input.data('empty-text') || 'No results found.'
                  ) +
                  '</div>'
              );
            }
          },
          error: function () {
            $target.html(
              '<div class="ybt-search-error">Search failed. Try again.</div>'
            );
          },
        });
      }, AUTOMATION.SEARCH_DEBOUNCE_MS);

      $input.on('input', doSearch);
    });
  }

  /** Render search results into a target container */
  function renderSearchResults($target, items) {
    if (!items?.length) {
      $target.html(
        '<div class="ybt-search-empty">No results found.</div>'
      );
      return;
    }

    var html =
      '<div class="ybt-search-results-card"><table class="wp-list-table widefat striped"><thead><tr>' +
      '<th>Tracking #</th><th>Username</th><th>Status</th><th>Date</th><th>Description</th>' +
      '</tr></thead><tbody>';

    items.forEach(function (item) {
      html +=
        '<tr>' +
        '<td><strong>' +
        escapeHtml(item.tracking_number || '-') +
        '</strong></td>' +
        '<td>' +
        escapeHtml(item.username || 'Anonymous') +
        '</td>' +
        '<td><span class="badge-glass">' +
        escapeHtml((item.status || '').replace(/_/g, ' ')) +
        '</span></td>' +
        '<td>' +
        escapeHtml(item.date_added || '-') +
        '</td>' +
        '<td>' +
        escapeHtml(item.description || '-') +
        '</td>' +
        '</tr>';
    });

    html += '</tbody></table></div>';
    $target.html(html);
  }

  // ===========================================================================
  // 4. ♾️ INFINITE SCROLL FOR TRACKING TABLES
  // ===========================================================================
  function initInfiniteScroll() {
    $('.ybt-infinite-scroll').each(function () {
      var $table = $(this);
      var $tbody = $table.find('tbody');
      var $loader = $table.find('.ybt-scroll-loader');

      var page = 1;
      var loading = false;
      var hasMore = true;

      function loadMore() {
        if (loading || !hasMore) return;
        loading = true;
        if ($loader.length) $loader.show();

        page++;

        $.ajax({
          url: ajaxUrl,
          type: 'POST',
          data: {
            action: 'ybt_get_tracking_data',
            nonce: nonce,
            page: page,
            limit: 20,
            status: $table.data('status') || '',
            search: $table.data('search') || '',
          },
          success: function (response) {
            if (!response.success || !response.data?.items?.length) {
              hasMore = false;
              if ($loader.length)
                $loader.html('<span>All items loaded</span>');
              return;
            }

            response.data.items.forEach(function (item) {
              var row =
                '<tr>' +
                '<td><strong>' +
                escapeHtml(item.tracking_number) +
                '</strong></td>' +
                '<td>' +
                escapeHtml(item.username || '') +
                '</td>' +
                '<td><span class="badge-glass">' +
                escapeHtml((item.status || '').replace(/_/g, ' ')) +
                '</span></td>' +
                '<td>' +
                escapeHtml(item.date_added || '') +
                '</td>' +
                '</tr>';
              $tbody.append(row);
            });

            hasMore =
              response.data.total > $tbody.find('tr').length;
          },
          error: function () {
            hasMore = false;
          },
          complete: function () {
            loading = false;
            if ($loader.length) $loader.hide();
          },
        });
      }

      // Intersection Observer for performance
      if (window.IntersectionObserver) {
        var sentinel = document.createElement('div');
        sentinel.className = 'ybt-scroll-sentinel';
        $table.after(sentinel);

        var observer = new IntersectionObserver(function (entries) {
          if (entries[0].isIntersecting) loadMore();
        });
        observer.observe(sentinel);
      } else {
        // Fallback: scroll event
        $(window).on(
          'scroll',
          throttle(function () {
            var offset =
              $table.offset().top + $table.height() - $(window).height();
            if ($(window).scrollTop() > offset - AUTOMATION.SCROLL_THRESHOLD) {
              loadMore();
            }
          }, 500)
        );
      }
    });
  }

  // ===========================================================================
  // 5. 💾 AUTO-SAVE FOR SETTINGS FORMS
  // ===========================================================================
  function initAutoSave() {
    if (!AUTOMATION.AUTOSAVE_ENABLED) return;

    $('.ybt-auto-save').each(function () {
      var $form = $(this);
      var $status = $form.find('.ybt-autosave-status');
      if (!$status.length) {
        $status = $('<span class="ybt-autosave-status"></span>');
        $form.find('.ybt-settings-footer, .card-footer, .form-actions').append($status);
      }

      var doSave = debounce(function () {
        // Don't auto-save if form has validation errors
        if ($form.find('.error').length) return;

        $status.html(
          '<i class="fas fa-spinner fa-spin"></i> Auto-saving...'
        );

        $.ajax({
          url: ajaxUrl,
          type: 'POST',
          data: $form.serialize() + '&action=ybt_auto_save_settings&nonce=' + nonce,
          success: function (response) {
            if (response.success) {
              $status.html(
                '<i class="fas fa-check text-success"></i> Saved'
              );
            } else {
              $status.html(
                '<i class="fas fa-exclamation-triangle text-warning"></i> Save failed'
              );
            }
            setTimeout(function () {
              $status.fadeOut(1000, function () { $(this).html('').show(); });
            }, 3000);
          },
          error: function () {
            $status.html(
              '<i class="fas fa-times text-danger"></i> Error saving'
            );
          },
        });
      }, AUTOMATION.AUTOSAVE_DELAY_MS);

      // Watch for changes on all inputs
      $form
        .find(
          'input:not([type="submit"]):not([type="hidden"]), select, textarea'
        )
        .on('change input', doSave);
    });
  }

  // ===========================================================================
  // 6. ⏳ BULK ACTION PROGRESS
  // ===========================================================================
  function initBulkActionProgress() {
    $(document).on('click', '.ybt-bulk-action-btn', function (e) {
      var $btn = $(this);
      var action = $btn.data('action');
      var $table = $btn.closest('.ybt-table-container');
      var $checkboxes = $table.find('.ybt-bulk-select:checked:visible');

      if (!$checkboxes.length) {
        notify('warning', 'Please select items first.');
        return;
      }

      var ids = [];
      $checkboxes.each(function () {
        ids.push($(this).val() || $(this).data('id'));
      });

      if (!ids.length) return;

      // Show progress
      var $progress = $table.find('.ybt-bulk-progress');
      if (!$progress.length) {
        $progress = $(
          '<div class="ybt-bulk-progress" style="padding:12px;text-align:center;">' +
            '<i class="fas fa-spinner fa-spin"></i> Processing <span class="ybt-bp-count">0</span>/<span class="ybt-bp-total">' +
            ids.length +
            '</span>...' +
            '<div class="ybt-bp-bar" style="height:4px;background:#e2e8f0;border-radius:2px;margin-top:8px;">' +
              '<div class="ybt-bp-fill" style="height:100%;background:var(--ybt-primary);width:0%;border-radius:2px;transition:width 0.3s;"></div>' +
            '</div>' +
          '</div>'
        );
        $table.find('.ybt-bulk-actions').after($progress);
      }

      $progress.show();
      var $count = $progress.find('.ybt-bp-count');
      var $total = $progress.find('.ybt-bp-total');
      var $fill = $progress.find('.ybt-bp-fill');
      $total.text(ids.length);

      // Process in batches
      var batchSize = 10;
      var processed = 0;
      var total = ids.length;

      function processBatch() {
        var batch = ids.slice(processed, processed + batchSize);
        if (!batch.length) {
          setTimeout(function () {
            $progress
              .html(
                '<i class="fas fa-check-circle text-success"></i> Completed!'
              )
              .delay(2000)
              .fadeOut(500);
            location.reload();
          }, 500);
          return;
        }

        $.ajax({
          url: ajaxUrl,
          type: 'POST',
          data: {
            action: action,
            nonce: nonce,
            tracking_ids: batch.join(','),
            status: $btn.data('status') || '',
          },
          success: function (response) {
            processed += batch.length;
            $count.text(processed);
            $fill.css(
              'width',
              Math.round((processed / total) * 100) + '%'
            );
            processBatch();
          },
          error: function () {
            notify('error', 'Error processing batch. Aborting.');
            $progress
              .html('<i class="fas fa-times-circle text-danger"></i> Failed')
              .delay(3000)
              .fadeOut(500);
          },
        });
      }

      processBatch();
    });
  }

  // ===========================================================================
  // 7. 🔔 LIVE NOTIFICATION POLLING
  // ===========================================================================
  function initNotificationPolling() {
    if (!AUTOMATION.NOTIFICATION_POLL_MS) return;

    function poll() {
      if (!ajaxUrl || !nonce) return;

      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: {
          action: 'ybt_smart_notifications',
          nonce: nonce,
        },
        success: function (response) {
          if (!response.success) return;
          var alerts = response.data;
          if (!alerts?.length) return;

          // Update notification badge
          var $badge = $('.ybt-notification-badge');
          if ($badge.length) {
            $badge.text(alerts.length).fadeIn(200);
          }

          // Show a toast for high-priority alerts
          alerts.forEach(function (alert) {
            if (
              alert.priority === 'high' ||
              alert.priority === 'critical'
            ) {
              notify(
                'warning',
                alert.message || alert.title || 'New alert',
                '🔔 Alert'
              );
            }
          });
        },
        // Silently fail — retry on next poll
      });
    }

    // Poll on init, then periodically
    setTimeout(poll, 5000);
    setInterval(poll, AUTOMATION.NOTIFICATION_POLL_MS);
  }

  // ===========================================================================
  // 8. 🧠 SMART DEFAULTS & AUTO-FILL
  // ===========================================================================
  function initSmartDefaults() {
    // Auto-select current date on date inputs
    $('.ybt-auto-date').each(function () {
      if (!$(this).val()) {
        var now = new Date();
        var y = now.getFullYear();
        var m = String(now.getMonth() + 1).padStart(2, '0');
        var d = String(now.getDate()).padStart(2, '0');
        $(this).val(y + '-' + m + '-' + d);
      }
    });

    // Auto-capitalize tracking numbers
    $(document).on(
      'input',
      '.ybt-auto-upper, input[name*="tracking"]',
      function () {
        var start = this.selectionStart;
        var end = this.selectionEnd;
        this.value = this.value.toUpperCase();
        this.setSelectionRange(start, end);
      }
    );

    // Auto-fill username from current user
    $('.ybt-auto-user').each(function () {
      if (
        !$(this).val() &&
        window.ybt_admin_shell?.current_user
      ) {
        $(this).val(window.ybt_admin_shell.current_user);
      }
    });

    // Auto-hide success messages after timeout
    $('.notice-success, .updated').each(function () {
      var $notice = $(this);
      setTimeout(function () {
        $notice.fadeOut(500);
      }, 5000);
    });

    // Smart row striping for dynamic tables
    $(document).on('DOMNodeInserted', '.ybt-table tbody tr', function () {
      $(this)
        .closest('tbody')
        .find('tr:even')
        .addClass('ybt-row-even');
      $(this)
        .closest('tbody')
        .find('tr:odd')
        .removeClass('ybt-row-even');
    });
  }

  // ===========================================================================
  // 9. ⚡ PROGRESSIVE ENHANCEMENT — Convert regular selects to smart selects
  // ===========================================================================
  function initProgressiveEnhancement() {
    // .ybt-smart-select: Show a text input alongside for quick filter
    $('.ybt-smart-select').each(function () {
      var $select = $(this);
      if ($select.data('enhanced')) return;
      $select.data('enhanced', true);

      var $filter = $(
        '<input type="text" class="ybt-smart-filter form-control" placeholder="Filter ' +
          escapeHtml($select.find('option:first').text() || 'options') +
          '..." style="margin-bottom:6px;">'
      );
      $select.before($filter);

      $filter.on('input', debounce(function () {
        var query = $filter.val().toLowerCase();
        $select.find('option').each(function () {
          var text = $(this).text().toLowerCase();
          $(this).toggle(text.indexOf(query) !== -1);
        });
      }, 200));
    });

    // Auto-submit on select change for filter-style selects
    $('.ybt-auto-submit').on('change', function () {
      var $form = $(this).closest('form');
      if ($form.length) {
        $form.trigger('submit');
      } else {
        // Reload with query param
        var url = new URL(window.location.href);
        url.searchParams.set($(this).attr('name'), $(this).val());
        window.location.href = url.toString();
      }
    });
  }

  // ===========================================================================
  // 10. 🎯 SESSION STATE — Restore collapsed/expanded states
  // ===========================================================================
  function initSessionState() {
    // Save sidebar state
    $(document).on('click', '.ybt-shell-toggle', function () {
      try {
        var isOpen = $('body').hasClass('ybt-shell-sidebar-open');
        sessionStorage.setItem('ybt_shell_open', isOpen ? '1' : '0');
      } catch (e) { /* ignore */ }
    });

    // Restore sidebar state
    try {
      var saved = sessionStorage.getItem('ybt_shell_open');
      if (saved === '0') {
        $('body').removeClass('ybt-shell-sidebar-open');
      } else if (saved === '1') {
        $('body').addClass('ybt-shell-sidebar-open');
      }
    } catch (e) { /* ignore */ }

    // Save last active tab
    $(document).on('click', '.ybt-tab[data-target], .ybt-nav-tab', function () {
      try {
        var tabId = $(this).data('tab') || $(this).data('target');
        if (tabId) {
          sessionStorage.setItem('ybt_active_tab', tabId);
        }
      } catch (e) { /* ignore */ }
    });

    // Restore last active tab
    try {
      var savedTab = sessionStorage.getItem('ybt_active_tab');
      if (savedTab) {
        var $tab = $(
          '[data-tab="' + savedTab + '"], [data-target="#' + savedTab + '"]'
        );
        if ($tab.length) {
          $tab.trigger('click');
        }
      }
    } catch (e) { /* ignore */ }
  }

  // ===========================================================================
  // 11. 🚀 QUICK ACTION FLOATING BUTTON
  // ===========================================================================
  function initQuickActionFab() {
    if ($('#ybt-fab').length) return;

    var fabHtml =
      '<div id="ybt-fab" class="ybt-fab">' +
        '<button class="ybt-fab-trigger" title="Quick Actions">' +
          '<i class="fas fa-plus"></i>' +
        '</button>' +
        '<div class="ybt-fab-menu">' +
          '<a class="ybt-fab-item" data-action="add-tracking" href="' +
            escapeHtml(ajaxUrl.replace('admin-ajax.php','admin.php?page=ybt-add-tracking')) +
            '"><i class="fas fa-plus-circle"></i> Add Tracking</a>' +
          '<a class="ybt-fab-item" data-action="scan" href="' +
            escapeHtml(ajaxUrl.replace('admin-ajax.php','admin.php?page=ybt-barcode-scanner')) +
            '"><i class="fas fa-camera"></i> Scan Barcode</a>' +
          '<a class="ybt-fab-item" data-action="import" href="' +
            escapeHtml(ajaxUrl.replace('admin-ajax.php','admin.php?page=ybt-bulk-import')) +
            '"><i class="fas fa-file-import"></i> Bulk Import</a>' +
          '<a class="ybt-fab-item" data-action="export" href="#" id="ybt-fab-export"><i class="fas fa-file-export"></i> Export CSV</a>' +
          '<a class="ybt-fab-item" data-action="search" href="' +
            escapeHtml(ajaxUrl.replace('admin-ajax.php','admin.php?page=ybt-advanced-search')) +
            '"><i class="fas fa-search"></i> Advanced Search</a>' +
        '</div>' +
      '</div>';

    $('body').append(fabHtml);

    // Toggle menu
    $(document).on('click', '.ybt-fab-trigger', function (e) {
      e.stopPropagation();
      $(this).toggleClass('active');
      $('.ybt-fab-menu').toggleClass('open');
    });

    // Close on outside click
    $(document).on('click', function (e) {
      if (!$(e.target).closest('.ybt-fab').length) {
        $('.ybt-fab-trigger').removeClass('active');
        $('.ybt-fab-menu').removeClass('open');
      }
    });

    // Export via POST (no nonce leak)
    $(document).on('click', '#ybt-fab-export', function (e) {
      e.preventDefault();
      var $form = $('<form>', { method: 'POST', action: ajaxUrl });
      $form.append($('<input>', { type: 'hidden', name: 'action', value: 'ybt_export_data' }));
      $form.append($('<input>', { type: 'hidden', name: 'nonce', value: nonce }));
      $('body').append($form);
      $form.submit();
      $form.remove();
      $('.ybt-fab-trigger').removeClass('active');
      $('.ybt-fab-menu').removeClass('open');
    });
  }

  // ===========================================================================
  // 12. 🔔 NOTIFICATION CENTER (dropdown panel)
  // ===========================================================================
  function initNotificationCenter() {
    if ($('#ybt-notif-center').length) return;

    // Add notification bell to admin bar
    var bellHtml =
      '<li id="wp-admin-bar-ybt-notifications" class="ybt-notif-bell">' +
        '<a class="ab-item" href="#">' +
          '<i class="fas fa-bell" style="font-size:16px;line-height:32px;"></i>' +
          '<span class="ybt-notif-badge" style="display:none;">0</span>' +
        '</a>' +
      '</li>';

    $('#wp-admin-bar-my-account').before(bellHtml);

    // Build dropdown panel
    var panelHtml =
      '<div id="ybt-notif-center" class="ybt-notif-panel" style="display:none;">' +
        '<div class="ybt-notif-header">' +
          '<strong>Notifications</strong>' +
          '<button class="ybt-notif-close">&times;</button>' +
        '</div>' +
        '<div class="ybt-notif-body">' +
          '<div class="ybt-notif-loading"><i class="fas fa-spinner fa-spin"></i> Loading...</div>' +
        '</div>' +
        '<div class="ybt-notif-footer">' +
          '<a href="' + escapeHtml(ajaxUrl.replace('admin-ajax.php','admin.php?page=ybt-security')) + '">View All</a>' +
        '</div>' +
      '</div>';

    $('body').append(panelHtml);

    // Toggle panel
    $(document).on('click', '#wp-admin-bar-ybt-notifications a', function (e) {
      e.preventDefault();
      e.stopPropagation();
      $('#ybt-notif-center').slideToggle(200);
      if ($('#ybt-notif-center').is(':visible')) {
        loadNotifications();
      }
    });

    // Close
    $(document).on('click', '.ybt-notif-close', function () {
      $('#ybt-notif-center').slideUp(200);
    });
    $(document).on('click', function (e) {
      if (!$(e.target).closest('#ybt-notif-center, #wp-admin-bar-ybt-notifications').length) {
        $('#ybt-notif-center').slideUp(200);
      }
    });

    function loadNotifications() {
      var $body = $('#ybt-notif-center .ybt-notif-body');
      $body.html('<div class="ybt-notif-loading"><i class="fas fa-spinner fa-spin"></i> Loading...</div>');

      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: {
          action: 'ybt_smart_notifications',
          nonce: nonce,
        },
        success: function (response) {
          if (!response.success || !response.data?.length) {
            $body.html('<div class="ybt-notif-empty">No new notifications</div>');
            $('.ybt-notif-badge').hide();
            return;
          }

          var html = '';
          response.data.forEach(function (alert) {
            var icon = alert.priority === 'critical' || alert.priority === 'high'
              ? '<i class="fas fa-exclamation-circle" style="color:#ef4444;"></i>'
              : '<i class="fas fa-info-circle" style="color:#3b82f6;"></i>';
            html += '<div class="ybt-notif-item ' + escapeHtml(alert.priority || 'info') + '">' +
              '<div class="ybt-notif-icon">' + icon + '</div>' +
              '<div class="ybt-notif-content">' +
                '<div class="ybt-notif-title">' + escapeHtml(alert.title || alert.event_type || 'Alert') + '</div>' +
                '<div class="ybt-notif-msg">' + escapeHtml(alert.message || '') + '</div>' +
                '<div class="ybt-notif-time">' + (alert.date_created ? new Date(alert.date_created).toLocaleString() : '') + '</div>' +
              '</div>' +
            '</div>';
          });

          $body.html(html);
          $('.ybt-notif-badge').text(response.data.length).show();
        },
        error: function () {
          $body.html('<div class="ybt-notif-empty">Failed to load notifications</div>');
        },
      });
    }

    // Poll for badge updates
    setInterval(function () {
      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: { action: 'ybt_smart_notifications', nonce: nonce },
        success: function (response) {
          if (response.success && response.data?.length) {
            $('.ybt-notif-badge').text(response.data.length).show();
          } else {
            $('.ybt-notif-badge').hide();
          }
        },
      });
    }, 120000); // every 2 minutes
  }

  // ===========================================================================
  // 13. 📋 INLINE TABLE EDITING
  // ===========================================================================
  function initInlineEditing() {
    // Click on .ybt-editable to edit inline
    $(document).on('click', '.ybt-editable', function () {
      var $td = $(this);
      if ($td.find('input, select, textarea').length) return; // already editing

      var current = $td.text().trim();
      var field = $td.data('field');
      var type = $td.data('type') || 'text';
      var id = $td.closest('tr').data('id') || $td.closest('tr').find('.ybt-row-id').val();
      var $row = $td.closest('tr');

      if (!id || !field) return;

      var $input;
      if (type === 'select') {
        var options = ($td.data('options') || '').split(',');
        $input = $('<select class="ybt-inline-edit">');
        options.forEach(function (opt) {
          opt = opt.trim();
          $input.append(
            '<option value="' + escapeHtml(opt) + '"' + (opt === current ? ' selected' : '') + '>' +
            escapeHtml(opt.replace(/_/g, ' ')) +
            '</option>'
          );
        });
      } else if (type === 'textarea') {
        $input = $(
          '<textarea class="ybt-inline-edit" rows="2" style="width:100%;">' +
          escapeHtml(current) +
          '</textarea>'
        );
      } else {
        $input = $(
          '<input type="text" class="ybt-inline-edit" value="' +
          escapeHtml(current) +
          '" style="width:100%;">'
        );
      }

      $td.html($input);
      $input.focus().select();

      // Save on blur or Enter
      function saveInline() {
        var newVal = $input.val().trim();
        if (newVal === current) {
          $td.text(current);
          return;
        }

        $td.html(
          '<i class="fas fa-spinner fa-spin"></i>'
        );

        $.ajax({
          url: ajaxUrl,
          type: 'POST',
          data: {
            action: 'ybt_update_item_details',
            nonce: nonce,
            id: id,
            field: field,
            value: newVal,
          },
          success: function (response) {
            if (response.success) {
              $td.text(newVal).addClass('ybt-edited');
              notify('success', field + ' updated');
              // Push to undo stack
              pushUndo({
                type: 'edit',
                id: id,
                field: field,
                oldVal: current,
                newVal: newVal,
                $row: $row,
              });
            } else {
              $td.text(current);
              notify('error', 'Update failed');
            }
          },
          error: function () {
            $td.text(current);
            notify('error', 'Network error');
          },
        });
      }

      $input.on('blur', saveInline);
      $input.on('keydown', function (e) {
        if (e.key === 'Enter' && type !== 'textarea') {
          e.preventDefault();
          $input.trigger('blur');
        }
        if (e.key === 'Escape') {
          $td.text(current);
        }
      });
    });
  }

  // ===========================================================================
  // 14. 👁️ COLUMN VISIBILITY TOGGLER
  // ===========================================================================
  function initColumnToggler() {
    $('.ybt-col-toggler').each(function () {
      var $btn = $(this);
      var $table = $($btn.data('target') || $btn.closest('.ybt-table-container').find('table'));

      if (!$table.length || $btn.data('initialized')) return;
      $btn.data('initialized', true);

      // Build dropdown menu
      var $menu = $('<div class="ybt-col-menu" style="display:none;"></div>');
      $btn.after($menu);

      $table.find('thead th').each(function (index) {
        var $th = $(this);
        var label = $th.text().trim() || 'Column ' + (index + 1);
        var isVisible = $th.is(':visible');

        var $item = $(
          '<label class="ybt-col-item">' +
            '<input type="checkbox" ' + (isVisible ? 'checked' : '') + ' data-col="' + index + '"> ' +
            escapeHtml(label) +
          '</label>'
        );
        $menu.append($item);

        $item.find('input').on('change', function () {
          var colIndex = parseInt($(this).data('col'), 10);
          var show = $(this).prop('checked');

          // Toggle all cells in this column
          $table.find('tr').each(function () {
            $(this).find('th, td').eq(colIndex).toggle(show);
          });

          // Save preference
          try {
            var prefs = JSON.parse(sessionStorage.getItem('ybt_col_prefs') || '{}');
            var tableId = $table.attr('id') || 'default';
            if (!prefs[tableId]) prefs[tableId] = {};
            prefs[tableId][colIndex] = show;
            sessionStorage.setItem('ybt_col_prefs', JSON.stringify(prefs));
          } catch (e) { /* ignore */ }
        });
      });

      // Toggle menu
      $btn.on('click', function (e) {
        e.stopPropagation();
        $menu.slideToggle(150);
      });

      $(document).on('click', function (e) {
        if (!$(e.target).closest('.ybt-col-toggler, .ybt-col-menu').length) {
          $menu.slideUp(150);
        }
      });

      // Restore saved preferences
      try {
        var prefs = JSON.parse(sessionStorage.getItem('ybt_col_prefs') || '{}');
        var tableId = $table.attr('id') || 'default';
        if (prefs[tableId]) {
          Object.keys(prefs[tableId]).forEach(function (colIndex) {
            var show = prefs[tableId][colIndex];
            $menu.find('input[data-col="' + colIndex + '"]').prop('checked', show);
            $table.find('tr').each(function () {
              $(this).find('th, td').eq(parseInt(colIndex, 10)).toggle(show);
            });
          });
        }
      } catch (e) { /* ignore */ }
    });
  }

  // ===========================================================================
  // 15. ↩️ UNDO/REDO SYSTEM
  // ===========================================================================
  var undoStack = [];
  var maxUndo = 50;

  function pushUndo(action) {
    undoStack.push(action);
    if (undoStack.length > maxUndo) undoStack.shift();
    updateUndoUI();
  }

  function updateUndoUI() {
    var $btn = $('#ybt-undo-btn');
    if ($btn.length) {
      $btn.text('↩ Undo (' + undoStack.length + ')').prop('disabled', undoStack.length === 0);
    }
  }

  function initUndoSystem() {
    // Add undo button to admin bar
    if (!$('#ybt-undo-btn').length && $('#wp-admin-bar').length) {
      var undoHtml =
        '<li id="wp-admin-bar-ybt-undo" class="ybt-undo-item">' +
          '<a class="ab-item" href="#" id="ybt-undo-btn" disabled>' +
            '<i class="fas fa-undo"></i> Undo (0)' +
          '</a>' +
        '</li>';
      $('#wp-admin-bar-top-second').append(undoHtml);
    }

    $(document).on('click', '#ybt-undo-btn', function (e) {
      e.preventDefault();
      if (!undoStack.length) return;

      var action = undoStack.pop();
      updateUndoUI();

      switch (action.type) {
        case 'edit':
          $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
              action: 'ybt_update_item_details',
              nonce: nonce,
              id: action.id,
              field: action.field,
              value: action.oldVal,
            },
            success: function (response) {
              if (response.success) {
                if (action.$row && action.$row.length) {
                  action.$row.find('[data-field="' + action.field + '"]').text(action.oldVal);
                }
                notify('info', 'Undo: ' + action.field + ' restored');
              } else {
                notify('error', 'Undo failed');
              }
            },
            error: function () {
              notify('error', 'Undo network error');
            },
          });
          break;

        case 'bulk-status':
          // Revert bulk status change
          $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
              action: 'ybt_bulk_update_status',
              nonce: nonce,
              tracking_ids: action.ids.join(','),
              status: action.oldStatus,
            },
            success: function (response) {
              if (response.success) {
                notify('info', 'Undo: Bulk status reverted to ' + action.oldStatus);
                location.reload();
              }
            },
          });
          break;
      }
    });

    // Track bulk status changes for undo
    $(document).on('click', '.ybt-bulk-action-btn[data-action="ybt_bulk_update_status"]', function () {
      var $btn = $(this);
      var oldStatus = $btn.data('old-status') || 'received';
      var ids = [];
      $('.ybt-bulk-select:checked:visible').each(function () {
        ids.push($(this).val() || $(this).data('id'));
      });

      if (ids.length) {
        pushUndo({
          type: 'bulk-status',
          ids: ids,
          oldStatus: oldStatus,
          newStatus: $btn.data('status') || '',
        });
      }
    });
  }

  // ===========================================================================
  // 16. ❓ KEYBOARD SHORTCUTS HELP MODAL
  // ===========================================================================
  var shortcutsHelpShown = false;

  function showShortcutsHelp() {
    if (shortcutsHelpShown) return;
    shortcutsHelpShown = true;

    var html =
      '<div class="ybt-modal-overlay ybt-shortcuts-modal" style="display:flex;">' +
        '<div class="ybt-modal" style="max-width:500px;">' +
          '<div class="ybt-modal-header">' +
            '<h3><i class="fas fa-keyboard"></i> Keyboard Shortcuts</h3>' +
            '<button class="ybt-modal-close ybt-shortcuts-close">&times;</button>' +
          '</div>' +
          '<div class="ybt-modal-body" style="padding:20px;">' +
            '<table class="ybt-shortcuts-table" style="width:100%;border-collapse:collapse;">';

    var shortcuts = [
      { key: 'Ctrl + Enter', desc: 'Submit current form' },
      { key: 'Ctrl + S', desc: 'Save current form' },
      { key: 'Escape', desc: 'Close modals / notifications' },
      { key: '/', desc: 'Focus search bar' },
      { key: '?', desc: 'Show this help' },
      { key: 'Ctrl + Z', desc: 'Undo last action' },
    ];

    shortcuts.forEach(function (s) {
      html += '<tr>' +
        '<td style="padding:8px 12px;border-bottom:1px solid #f1f5f9;"><kbd class="ybt-kbd">' + escapeHtml(s.key) + '</kbd></td>' +
        '<td style="padding:8px 12px;border-bottom:1px solid #f1f5f9;color:#475569;">' + escapeHtml(s.desc) + '</td>' +
      '</tr>';
    });

    html +=
            '</table>' +
          '</div>' +
          '<div class="ybt-modal-footer">' +
            '<button class="ybt-btn ybt-btn-primary ybt-shortcuts-close">Got it!</button>' +
          '</div>' +
        '</div>' +
      '</div>';

    $(html).appendTo('body').hide().fadeIn(200);

    $(document).on('click', '.ybt-shortcuts-close, .ybt-shortcuts-modal', function (e) {
      if (e.target === this || $(e.target).closest('.ybt-shortcuts-close').length) {
        $('.ybt-shortcuts-modal').fadeOut(200, function () { $(this).remove(); shortcutsHelpShown = false; });
      }
    });
  }

  // Register ? key for help (already handled in keyboard shortcuts, but we add the handler here)
  // The existing initKeyboardShortcuts already handles the ? key via the switch below.
  // We just need to add a case for '?' in the keydown handler.
  // Actually, let's patch it by extending the existing handler.

  // ===========================================================================
  // 17. 📥 SMART IMPORT PREVIEW
  // ===========================================================================
  function initSmartImportPreview() {
    $(document).on('change', '.ybt-import-preview', function () {
      var $input = $(this);
      var $preview = $($input.data('preview') || '#import-preview');
      var file = $input[0].files?.[0];
      if (!file) return;

      $preview.html('<div class="ybt-search-loading"><i class="fas fa-spinner fa-spin"></i> Previewing...</div>');

      var formData = new FormData();
      formData.append('action', 'ybt_preview_import');
      formData.append('nonce', nonce);
      formData.append('import_file', file);

      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
          if (!response.success) {
            $preview.html('<div class="ybt-search-error">' + escapeHtml(response.data || 'Preview failed') + '</div>');
            return;
          }

          var data = response.data;
          var html = '<div class="ybt-search-results-card">' +
            '<div style="padding:12px;background:#f8fafc;border-bottom:1px solid #e2e8f0;">' +
              '<strong>' + escapeHtml(data.total || 0) + ' records found</strong>' +
              ' | <span class="text-success">' + escapeHtml(data.valid || 0) + ' valid</span>' +
              ' | <span class="text-danger">' + escapeHtml(data.errors?.length || 0) + ' errors</span>' +
            '</div>';

          if (data.preview?.length) {
            html += '<div style="max-height:300px;overflow-y:auto;"><table class="wp-list-table widefat striped"><thead><tr>';
            Object.keys(data.preview[0]).forEach(function (key) {
              html += '<th>' + escapeHtml(key) + '</th>';
            });
            html += '</tr></thead><tbody>';
            data.preview.forEach(function (row) {
              html += '<tr>';
              Object.values(row).forEach(function (val) {
                html += '<td>' + escapeHtml(String(val || '')) + '</td>';
              });
              html += '</tr>';
            });
            html += '</tbody></table></div>';
          }

          if (data.errors?.length) {
            html += '<div style="padding:12px;">';
            data.errors.forEach(function (err) {
              html += '<div class="ybt-search-error" style="margin:4px 0;">' + escapeHtml(err) + '</div>';
            });
            html += '</div>';
          }

          html += '</div>';
          $preview.html(html);
        },
        error: function () {
          $preview.html('<div class="ybt-search-error">Failed to read file</div>');
        },
      });
    });
  }

  // ===========================================================================
  // 18. 🏷️ QUICK FILTERS BAR (sticky)
  // ===========================================================================
  function initQuickFiltersBar() {
    $('.ybt-quick-filters').each(function () {
      var $bar = $(this);
      var $table = $($bar.data('target') || $bar.next('.ybt-table-container').find('table'));

      // Make filters sticky on scroll
      var barTop = $bar.offset().top;
      $(window).on('scroll', function () {
        if ($(window).scrollTop() > barTop) {
          $bar.addClass('ybt-filters-sticky');
        } else {
          $bar.removeClass('ybt-filters-sticky');
        }
      });

      // Auto-apply filters on change
      $bar.find('select, input').on('change', function () {
        applyFilters();
      });

      var applyFilters = debounce(function () {
        var filters = {};
        $bar.find('[name]').each(function () {
          var val = $(this).val();
          if (val) filters[$(this).attr('name')] = val;
        });

        // Store filters in session
        try {
          sessionStorage.setItem('ybt_quick_filters', JSON.stringify(filters));
        } catch (e) { /* ignore */ }

        // Trigger custom event for table to reload
        $table.trigger('ybt:filter', filters);
      }, 400);

      // Restore filters from session
      try {
        var saved = JSON.parse(sessionStorage.getItem('ybt_quick_filters') || '{}');
        Object.keys(saved).forEach(function (key) {
          $bar.find('[name="' + key + '"]').val(saved[key]);
        });
        if (Object.keys(saved).length) applyFilters();
      } catch (e) { /* ignore */ }
    });
  }

  // ===========================================================================
  // PATCH: Add ? and Ctrl+Z to keyboard shortcuts
  // ===========================================================================
  // Extend the existing keydown handler with ? for help and Ctrl+Z for undo
  $(document).on('keydown', function (e) {
    // ? — Show shortcuts help (when not typing)
    if (e.key === '?' && !e.ctrlKey && !e.metaKey && !e.altKey) {
      var tag = e.target.tagName;
      var isInput = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT';
      if (!isInput) {
        e.preventDefault();
        showShortcutsHelp();
      }
    }

    // Ctrl+Z — Undo
    if ((e.ctrlKey || e.metaKey) && e.key === 'z') {
      e.preventDefault();
      $('#ybt-undo-btn').trigger('click');
    }
  });

  // ===========================================================================
  // INIT
  // ===========================================================================
  function init() {
    initKeyboardShortcuts();
    initDashboardAutoRefresh();
    initSmartAutocomplete();
    initInfiniteScroll();
    initAutoSave();
    initBulkActionProgress();
    initNotificationPolling();
    initSmartDefaults();
    initProgressiveEnhancement();
    initSessionState();
    initQuickActionFab();
    initNotificationCenter();
    initInlineEditing();
    initColumnToggler();
    initUndoSystem();
    initSmartImportPreview();
    initQuickFiltersBar();

    var moduleCount = 18;
    if (typeof WP_DEBUG !== 'undefined' && WP_DEBUG) console.log(
      '[YBT Automation] Engine v1.1 initialized — ' +
        moduleCount +
        ' active modules'
    );
  }

  $(document).ready(init);
})(jQuery);
