/**
 * YBT Packer Service — Advanced UI Enhancements
 * Version: 1.0
 *
 * Features:
 *   🍞  Toast notification system (polished, animated, stacked)
 *   📊  Dashboard sparkline KPI cards with trend indicators
 *   🔎  Smart Table Explorer — multi-criteria filter bar with chips
 *   👁️  Quick Preview Modal — click any row to inspect
 *   ⏳  Skeleton loaders & empty/error states
 *   🧭  Dynamic breadcrumb navigation
 *   🖱️  Right-click context menu on data rows
 *   ✨  Animated page transitions (enter/exit)
 *   💡  Rich HTML tooltips (hover cards)
 *   📝  Inline form validation with floating labels
 */

(function ($) {
  'use strict';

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

  function debounce(fn, delay) {
    var timer = null;
    return function () {
      var ctx = this,
        args = arguments;
      clearTimeout(timer);
      timer = setTimeout(function () {
        fn.apply(ctx, args);
      }, delay);
    };
  }

  // ===========================================================================
  // 1. 🍞 TOAST NOTIFICATION SYSTEM
  // ===========================================================================
  // Replaces / enhances the existing YBTToast with a polished, stacking system
  var toastId = 0;

  function showToast(type, message, title, duration) {
    type = type || 'info';
    title = title || '';
    duration = duration || 4000;
    toastId++;

    var icons = {
      success: '<i class="fas fa-check-circle"></i>',
      error: '<i class="fas fa-exclamation-circle"></i>',
      warning: '<i class="fas fa-exclamation-triangle"></i>',
      info: '<i class="fas fa-info-circle"></i>',
      debug: '<i class="fas fa-bug"></i>',
    };

    var icon = icons[type] || icons.info;

    var $toast = $(
      '<div class="ybt-toast-new ybt-toast-' +
        type +
        '" data-toast-id="' +
        toastId +
        '">' +
        '<div class="ybt-toast-icon">' +
        icon +
        '</div>' +
        '<div class="ybt-toast-body">' +
        (title ? '<div class="ybt-toast-title">' + escapeHtml(title) + '</div>' : '') +
        '<div class="ybt-toast-msg">' +
        escapeHtml(message) +
        '</div>' +
        '</div>' +
        '<button class="ybt-toast-close">&times;</button>' +
        '<div class="ybt-toast-timer"></div>' +
        '</div>'
    );

    // Find or create container
    var $container = $('#ybt-toast-container');
    if (!$container.length) {
      $container = $('<div id="ybt-toast-container" class="ybt-toast-container"></div>');
      $('body').append($container);
    }

    $container.append($toast);
    $toast
      .css('opacity', 0)
      .animate({ opacity: 1, marginTop: '0px' }, 250, 'swing');

    // Auto-dismiss
    var timerId = setTimeout(function () {
      dismissToast($toast);
    }, duration);

    // Store timer ID for manual dismiss
    $toast.data('timer', timerId);

    // Click to dismiss early
    $toast.on('click', '.ybt-toast-close', function () {
      clearTimeout(timerId);
      dismissToast($toast);
    });

    // Pause timer on hover
    $toast.on('mouseenter', function () {
      clearTimeout(timerId);
    });
    $toast.on('mouseleave', function () {
      var remaining = $toast.data('remaining') || duration;
      var newTimer = setTimeout(function () {
        dismissToast($toast);
      }, remaining);
      $toast.data('timer', newTimer);
    });

    return $toast;
  }

  function dismissToast($toast) {
    $toast
      .addClass('ybt-toast-exit')
      .animate({ opacity: 0, marginTop: '-20px' }, 200, function () {
        $toast.remove();
        // Clean up container if empty
        if (!$('#ybt-toast-container .ybt-toast-new').length) {
          $('#ybt-toast-container').remove();
        }
      });
  }

  // Override existing YBTToast if it exists
  if (window.YBTToast) {
    window.YBTToast.show = function (opts) {
      return showToast(opts.type || 'info', opts.message, opts.title, opts.duration);
    };
  } else {
    window.YBTToast = {
      show: function (opts) {
        return showToast(opts.type || 'info', opts.message, opts.title, opts.duration);
      },
      success: function (msg, title) {
        return showToast('success', msg, title);
      },
      error: function (msg, title) {
        return showToast('error', msg, title);
      },
      warning: function (msg, title) {
        return showToast('warning', msg, title);
      },
      info: function (msg, title) {
        return showToast('info', msg, title);
      },
    };
  }

  // Replace legacy showAlert function
  if (window.showAlert) {
    window.showAlert = function (type, msg) {
      showToast(type, msg);
    };
  }

  // ===========================================================================
  // 2. 📊 SPARKLINE KPI CARDS
  // ===========================================================================
  function initSparklineCards() {
    $('.ybt-kpi-card').each(function () {
      var $card = $(this);
      if ($card.data('spark-initialized')) return;
      $card.data('spark-initialized', true);

      // Read trend data from data attribute
      var trendData = $card.data('trend');
      if (!trendData) return;

      try {
        if (typeof trendData === 'string') trendData = JSON.parse(trendData);
      } catch (e) { return; }

      if (!Array.isArray(trendData) || trendData.length < 2) return;

      // Build mini sparkline SVG
      var width = $card.width() || 140;
      var height = 40;
      var max = Math.max.apply(null, trendData);
      var min = Math.min.apply(null, trendData);
      var range = max - min || 1;
      var stepX = width / (trendData.length - 1 || 1);

      var points = trendData.map(function (val, i) {
        var x = i * stepX;
        var y = height - ((val - min) / range) * (height - 4) - 2;
        return x + ',' + y;
      });

      var isUp = trendData[trendData.length - 1] >= trendData[0];
      var strokeColor = isUp ? 'var(--ybt-primary, #0B7A70)' : '#ef4444';
      var fillColor = isUp ? 'rgba(13,148,136,0.08)' : 'rgba(239,68,68,0.08)';

      var svg =
        '<svg class="ybt-sparkline" viewBox="0 0 ' +
        width +
        ' ' +
        height +
        '" style="width:100%;height:' +
        height +
        'px;overflow:visible;">' +
        '<defs><linearGradient id="spark-fill-' +
        $card.index() +
        '" x1="0" y1="0" x2="0" y2="1">' +
        '<stop offset="0%" stop-color="' +
        strokeColor +
        '" stop-opacity="0.3"/>' +
        '<stop offset="100%" stop-color="' +
        strokeColor +
        '" stop-opacity="0.02"/>' +
        '</linearGradient></defs>' +
        '<polygon fill="url(#spark-fill-' +
        $card.index() +
        ')" points="' +
        points.join(' ') +
        ' ' +
        width +
        ',' +
        height +
        ' 0,' +
        height +
        '"/>' +
        '<polyline fill="none" stroke="' +
        strokeColor +
        '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" points="' +
        points.join(' ') +
        '"/>' +
        '</svg>';

      $card.find('.ybt-kpi-spark').html(svg);
    });
  }

  // ===========================================================================
  // 3. 🔎 SMART TABLE EXPLORER — Advanced multi-criteria filter bar
  // ===========================================================================
  function initSmartTableExplorer() {
    $('.ybt-table-explorer').each(function () {
      var $explorer = $(this);
      if ($explorer.data('explorer-init')) return;
      $explorer.data('explorer-init', true);

      var $table = $($explorer.data('target') || $explorer.next('table'));
      var activeFilters = {};

      // Build filter chips container
      var $chips = $explorer.find('.ybt-explorer-chips');
      if (!$chips.length) {
        $chips = $('<div class="ybt-explorer-chips"></div>');
        $explorer.prepend($chips);
      }

      // Watch for changes on filter inputs
      $explorer.on('change input', '.ybt-explorer-filter', function () {
        var $input = $(this);
        var field = $input.data('field') || $input.attr('name');
        var val = $input.val();
        var label = $input.data('label') || field;

        if (val) {
          activeFilters[field] = { value: val, label: label, $input: $input };
        } else {
          delete activeFilters[field];
        }

        renderFilterChips();
        filterTable();
      });

      function renderFilterChips() {
        $chips.empty();
        Object.keys(activeFilters).forEach(function (field) {
          var f = activeFilters[field];
          var $chip = $(
            '<span class="ybt-filter-chip">' +
              '<span class="ybt-chip-label">' +
              escapeHtml(f.label) +
              ':</span> ' +
              '<span class="ybt-chip-value">' +
              escapeHtml(f.value) +
              '</span>' +
              '<button class="ybt-chip-remove" data-field="' +
              field +
              '">&times;</button>' +
              '</span>'
          );
          $chips.append($chip);
        });
      }

      // Remove chip click
      $chips.on('click', '.ybt-chip-remove', function () {
        var field = $(this).data('field');
        if (activeFilters[field]) {
          activeFilters[field].$input.val('').trigger('change');
        }
      });

      function filterTable() {
        var $rows = $table.find('tbody tr');

        $rows.each(function () {
          var $row = $(this);
          var show = true;

          Object.keys(activeFilters).forEach(function (field) {
            var f = activeFilters[field];
            var cellVal = $row
              .find('[data-field="' + field + '"]')
              .text()
              .toLowerCase()
              .trim();
            var filterVal = f.value.toLowerCase();

            if (cellVal.indexOf(filterVal) === -1) {
              show = false;
            }
          });

          $row.toggle(show);
        });

        // Update row count
        var visible = $rows.filter(':visible').length;
        var total = $rows.length;
        var $count = $explorer.find('.ybt-explorer-count');
        if ($count.length) {
          $count.text(visible + ' / ' + total + ' rows');
        }

        // Show/hide empty state
        var $empty = $table.next('.ybt-table-empty');
        if (visible === 0) {
          if (!$empty.length) {
            $empty = $(
              '<div class="ybt-table-empty">🔍 No records match your filters</div>'
            );
            $table.after($empty);
          }
          $empty.show();
        } else {
          if ($empty.length) $empty.hide();
        }
      }
    });
  }

  // ===========================================================================
  // 4. 👁️ QUICK PREVIEW MODAL (row click)
  // ===========================================================================
  function initQuickPreview() {
    $(document).on('click', '.ybt-preview-row', function (e) {
      // Don't trigger if clicking a link, button, or input
      if (
        $(e.target).is('a, button, input, select, textarea, .ybt-editable')
      )
        return;

      var $row = $(this).closest('tr');
      var id = $row.data('id') || $row.find('.ybt-row-id').val();

      if (!id) return;

      // Fetch preview via AJAX
      var $overlay = $(
        '<div class="ybt-modal-overlay ybt-preview-overlay" style="display:none;">' +
          '<div class="ybt-modal ybt-preview-modal">' +
            '<div class="ybt-modal-header">' +
              '<h3><i class="fas fa-search"></i> Record #' +
              escapeHtml(String(id)) +
              '</h3>' +
              '<button class="ybt-modal-close ybt-preview-close">&times;</button>' +
            '</div>' +
            '<div class="ybt-modal-body ybt-preview-body">' +
              '<div class="ybt-skeleton" style="height:20px;width:60%;margin-bottom:12px;"></div>' +
              '<div class="ybt-skeleton" style="height:16px;width:80%;margin-bottom:8px;"></div>' +
              '<div class="ybt-skeleton" style="height:16px;width:40%;margin-bottom:8px;"></div>' +
              '<div class="ybt-skeleton" style="height:100px;width:100%;"></div>' +
            '</div>' +
            '<div class="ybt-modal-footer">' +
              '<button class="ybt-btn ybt-btn-primary ybt-preview-goto">View Full Details</button>' +
              '<button class="ybt-btn ybt-preview-close">Close</button>' +
            '</div>' +
          '</div>' +
        '</div>'
      );

      $('body').append($overlay);
      $overlay.fadeIn(200);

      // Load data
      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: {
          action: 'ybt_get_tracking_details',
          nonce: nonce,
          tracking_id: id,
        },
        success: function (response) {
          if (!response.success || !response.data) {
            $overlay
              .find('.ybt-preview-body')
              .html(
                '<div class="ybt-search-error">Failed to load record details.</div>'
              );
            return;
          }

          var d = response.data;
          var statusClass = (d.status || '').toLowerCase().replace(/_/g, '-');

          var html =
            '<div class="ybt-preview-grid">' +
            '<div class="ybt-preview-field"><span class="ybt-preview-label">Tracking #</span><span class="ybt-preview-value"><strong>' +
            escapeHtml(d.tracking_number || '-') +
            '</strong></span></div>' +
            '<div class="ybt-preview-field"><span class="ybt-preview-label">Status</span><span class="ybt-preview-value"><span class="ybt-badge status-' +
            statusClass +
            '">' +
            escapeHtml((d.status || '').replace(/_/g, ' ')) +
            '</span></span></div>' +
            '<div class="ybt-preview-field"><span class="ybt-preview-label">Username</span><span class="ybt-preview-value">' +
            escapeHtml(d.username || d.user_name || 'Anonymous') +
            '</span></div>' +
            '<div class="ybt-preview-field"><span class="ybt-preview-label">Date Added</span><span class="ybt-preview-value">' +
            escapeHtml(d.date_added || '-') +
            '</span></div>' +
            '<div class="ybt-preview-field"><span class="ybt-preview-label">Description</span><span class="ybt-preview-value">' +
            escapeHtml(d.description || '-') +
            '</span></div>' +
            '<div class="ybt-preview-field"><span class="ybt-preview-label">Last Updated</span><span class="ybt-preview-value">' +
            escapeHtml(d.last_update || d.date_updated || '-') +
            '</span></div>' +
            '</div>';

          if (d.notes) {
            html +=
              '<div class="ybt-preview-notes"><strong>Notes:</strong><br>' +
              escapeHtml(d.notes) +
              '</div>';
          }

          $overlay.find('.ybt-preview-body').html(html);

          // Set the "View Full Details" link
          var editUrl =
            ajaxUrl.replace('admin-ajax.php', 'admin.php') +
            '?page=ybt-add-tracking&id=' +
            encodeURIComponent(id);
          $overlay.find('.ybt-preview-goto').attr('data-href', editUrl);
        },
        error: function () {
          $overlay
            .find('.ybt-preview-body')
            .html(
              '<div class="ybt-search-error">Network error loading details.</div>'
            );
        },
      });

      // Close handlers
      $overlay.on('click', '.ybt-preview-close', function () {
        $overlay.fadeOut(200, function () { $overlay.remove(); });
      });
      $overlay.on('click', function (e) {
        if (e.target === this) {
          $overlay.fadeOut(200, function () { $overlay.remove(); });
        }
      });

      // Navigate to detail page
      $overlay.on('click', '.ybt-preview-goto', function () {
        var href = $(this).data('href');
        if (href) window.location.href = href;
      });
    });
  }

  // ===========================================================================
  // 5. ⏳ SKELETON LOADERS & STATE PLACEHOLDERS
  // ===========================================================================
  function initStatePlaceholders() {
    // Auto-hide skeletons once content loads
    $('.ybt-skeleton-container').each(function () {
      var $container = $(this);
      var delay = parseInt($container.data('delay'), 10) || 600;

      setTimeout(function () {
        $container
          .find('.ybt-skeleton')
          .fadeOut(300, function () {
            $(this).remove();
          });
        $container
          .find('.ybt-skeleton-content')
          .fadeIn(300);
      }, delay);
    });

    // Empty state: if table has .ybt-table-empty-state, show it when no rows
    $('.ybt-table-empty-state').each(function () {
      var $empty = $(this);
      var $table = $($empty.data('target') || $empty.prev('table'));
      if ($table.length && !$table.find('tbody tr').length) {
        $empty.show();
      }
    });
  }

  // ===========================================================================
  // 6. 🧭 DYNAMIC BREADCRUMB
  // ===========================================================================
  function initBreadcrumbs() {
    if ($('#ybt-breadcrumbs').length) return;

    // Build breadcrumbs from page title + URL
    var pageTitle = $('.ybt-page-title').first().text().trim() ||
      document.title.replace(/[‹»].*$/, '').trim() ||
      'Dashboard';
    var $h1 = $('h1:first');
    if ($h1.length) pageTitle = $h1.text().trim();

    // Get URL params for sub-location
    var params = new URLSearchParams(window.location.search);
    var action = params.get('action');
    var page = params.get('page') || '';

    var crumbs = [
      { label: '🏠 Home', url: ajaxUrl.replace('admin-ajax.php', '') },
      { label: '📦 YBT Packer', url: ajaxUrl.replace('admin-ajax.php', 'admin.php?page=ybt-packer') },
    ];

    if (page) {
      var pageLabel = page.replace(/ybt-?/gi, '').replace(/-/g, ' ').replace(/\b\w/g, function (l) { return l.toUpperCase(); });
      crumbs.push({ label: pageLabel });
    }

    if (action) {
      crumbs.push({ label: action.replace(/-/g, ' ') });
    }

    var html =
      '<nav id="ybt-breadcrumbs" class="ybt-breadcrumbs" aria-label="Breadcrumb">' +
      '<ol>';

    crumbs.forEach(function (crumb, i) {
      if (i < crumbs.length - 1) {
        html +=
          '<li><a href="' +
          escapeHtml(crumb.url) +
          '">' +
          escapeHtml(crumb.label) +
          '</a></li>';
      } else {
        html +=
          '<li class="ybt-breadcrumb-current" aria-current="page">' +
          escapeHtml(crumb.label) +
          '</li>';
      }
    });

    html += '</ol></nav>';

    // Insert before first h1 or .ybt-page-header
    var $target = $('.ybt-page-header').first();
    if (!$target.length) $target = $('h1:first').parent();
    if ($target.length) {
      $target.prepend(html);
    }
  }

  // ===========================================================================
  // 7. 🖱️ RIGHT-CLICK CONTEXT MENU
  // ===========================================================================
  function initContextMenu() {
    $(document).on('contextmenu', '.ybt-context-row, .ybt-table tbody tr', function (e) {
      // Don't show if clicking a link/button/input
      if ($(e.target).is('a, button, input, select, textarea, .ybt-editable'))
        return;

      e.preventDefault();

      var $row = $(this).closest('tr');
      var id = $row.data('id') || $row.find('.ybt-row-id').val() || '';
      var tn = $row.find('[data-field="tracking_number"]').text().trim() ||
        $row.find('td:first').text().trim() ||
        'Record';

      // Remove existing context menu
      $('.ybt-context-menu').remove();

      var $menu = $(
        '<div class="ybt-context-menu" style="top:' +
          e.pageY +
          'px;left:' +
          e.pageX +
          'px;">' +
          '<div class="ybt-context-header">' +
            escapeHtml(tn) +
          '</div>' +
          '<div class="ybt-context-item" data-action="preview" data-id="' +
          escapeHtml(id) +
          '"><i class="fas fa-eye"></i> Quick Preview</div>' +
          '<div class="ybt-context-item" data-action="edit" data-id="' +
          escapeHtml(id) +
          '"><i class="fas fa-edit"></i> Edit</div>' +
          '<div class="ybt-context-divider"></div>' +
          '<div class="ybt-context-item" data-action="duplicate" data-id="' +
          escapeHtml(id) +
          '"><i class="fas fa-copy"></i> Duplicate</div>' +
          '<div class="ybt-context-item" data-action="delete" data-id="' +
          escapeHtml(id) +
          '" style="color:#ef4444;"><i class="fas fa-trash"></i> Delete</div>' +
          '<div class="ybt-context-divider"></div>' +
          '<div class="ybt-context-item" data-action="status-received" data-id="' +
          escapeHtml(id) +
          '"><i class="fas fa-inbox"></i> Set: Received</div>' +
          '<div class="ybt-context-item" data-action="status-packing" data-id="' +
          escapeHtml(id) +
          '"><i class="fas fa-box-open"></i> Set: Packing</div>' +
          '<div class="ybt-context-item" data-action="status-packed" data-id="' +
          escapeHtml(id) +
          '"><i class="fas fa-box"></i> Set: Packed</div>' +
          '<div class="ybt-context-item" data-action="status-completed" data-id="' +
          escapeHtml(id) +
          '"><i class="fas fa-check-circle"></i> Set: Completed</div>' +
        '</div>'
      );

      $('body').append($menu);

      // Click item handler
      $menu.on('click', '.ybt-context-item', function () {
        var action = $(this).data('action');
        var itemId = $(this).data('id');

        switch (action) {
          case 'preview':
            $row.trigger('click');
            break;
          case 'edit':
            var editUrl =
              ajaxUrl.replace('admin-ajax.php', 'admin.php') +
              '?page=ybt-add-tracking&id=' +
              encodeURIComponent(itemId);
            window.location.href = editUrl;
            break;
          case 'duplicate':
            showToast('info', 'Duplicate not available');
            break;
          case 'delete':
            if (confirm('Delete ' + tn + '? This cannot be undone.')) {
              $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                  action: 'ybt_delete_tracking_item',
                  nonce: nonce,
                  id: itemId,
                },
                success: function (resp) {
                  if (resp.success) {
                    showToast('success', 'Deleted');
                    $row.fadeOut(300, function () { $(this).remove(); });
                  } else {
                    showToast('error', resp.data || 'Delete failed');
                  }
                },
              });
            }
            break;
          default:
            // Status changes
            var statusMap = {
              'status-received': 'received',
              'status-packing': 'packing_in_progress',
              'status-packed': 'packed',
              'status-completed': 'completed',
            };
            var newStatus = statusMap[action];
            if (newStatus) {
              $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                  action: 'ybt_update_item_details',
                  nonce: nonce,
                  tracking_id: itemId,
                  field: 'status',
                  value: newStatus,
                },
                success: function (resp) {
                  if (resp.success) {
                    showToast('success', 'Status updated to ' + newStatus.replace(/_/g, ' '));
                    location.reload();
                  } else {
                    showToast('error', resp.data || 'Update failed');
                  }
                },
              });
            }
        }

        $menu.remove();
      });

      // Position menu within viewport
      var mw = $menu.outerWidth();
      var mh = $menu.outerHeight();
      var ww = $(window).width();
      var wh = $(window).height();
      if (e.pageX + mw > ww) $menu.css('left', ww - mw - 8);
      if (e.pageY + mh > wh) $menu.css('top', wh - mh - 8);
    });

    // Close context menu on outside click
    $(document).on('click', function (e) {
      if (!$(e.target).closest('.ybt-context-menu').length) {
        $('.ybt-context-menu').remove();
      }
    });

    // Close on Escape
    $(document).on('keydown', function (e) {
      if (e.key === 'Escape') $('.ybt-context-menu').remove();
    });
  }

  // ===========================================================================
  // 8. ✨ PAGE TRANSITION ANIMATIONS
  // ===========================================================================
  function initPageTransitions() {
    $('.ybt-admin-wrapper, .ybt-admin-container').addClass('ybt-page-enter');
    setTimeout(function () {
      $('.ybt-page-enter').addClass('ybt-page-enter-active');
    }, 10);
  }

  // ===========================================================================
  // 9. 💡 RICH TOOLTIPS
  // ===========================================================================
  function initRichTooltips() {
    $(document).on('mouseenter', '.ybt-tip', function () {
      var $el = $(this);
      var title = $el.data('tip-title') || '';
      var body = $el.data('tip') || $el.attr('title') || '';
      if (!body) return;
      $el.removeAttr('title');

      if ($el.data('tip-active')) return;
      $el.data('tip-active', true);

      var $tip = $(
        '<div class="ybt-rich-tip">' +
          (title ? '<div class="ybt-tip-title">' + escapeHtml(title) + '</div>' : '') +
          '<div class="ybt-tip-body">' +
            escapeHtml(body) +
          '</div>' +
        '</div>'
      );

      $('body').append($tip);

      var pos = $el.offset();
      var top = pos.top - $tip.outerHeight() - 8;
      var left = pos.left + $el.outerWidth() / 2 - $tip.outerWidth() / 2;

      // Clamp to viewport
      if (left < 4) left = 4;
      if (left + $tip.outerWidth() > $(window).width() - 4) {
        left = $(window).width() - $tip.outerWidth() - 4;
      }
      if (top < 4) {
        top = pos.top + $el.outerHeight() + 8;
        $tip.addClass('ybt-tip-below');
      }

      $tip
        .css({ top: top, left: left, opacity: 0 })
        .animate({ opacity: 1 }, 150);
    });

    $(document).on('mouseleave', '.ybt-tip', function () {
      var $el = $(this);
      $el.data('tip-active', false);
      $('.ybt-rich-tip').fadeOut(150, function () { $(this).remove(); });
    });
  }

  // ===========================================================================
  // 10. 📝 FORM ENHANCEMENTS
  // ===========================================================================
  function initFormEnhancements() {
    // Floating labels for .ybt-float-label inputs
    $(document).on('focus', '.ybt-float-label input, .ybt-float-label textarea, .ybt-float-label select', function () {
      $(this).closest('.ybt-float-label').addClass('ybt-float-active');
    });

    $(document).on('blur', '.ybt-float-label input, .ybt-float-label textarea, .ybt-float-label select', function () {
      if (!$(this).val()) {
        $(this).closest('.ybt-float-label').removeClass('ybt-float-active');
      }
    });

    // Pre-fill on page load
    $('.ybt-float-label input, .ybt-float-label textarea, .ybt-float-label select').each(function () {
      if ($(this).val()) {
        $(this).closest('.ybt-float-label').addClass('ybt-float-active');
      }
    });

    // Inline validation: show/hide error messages
    $(document).on('blur', '.ybt-validate', function () {
      var $input = $(this);
      var $group = $input.closest('.ybt-form-group');
      var pattern = $input.data('pattern');
      var required = $input.prop('required');
      var val = $input.val().trim();
      var errors = [];

      if (required && !val) {
        errors.push('This field is required');
      }
      if (pattern && val) {
        var re = new RegExp(pattern);
        if (!re.test(val)) {
          errors.push($input.data('error-msg') || 'Invalid format');
        }
      }

      $group.find('.ybt-field-error').remove();
      if (errors.length) {
        $group.addClass('ybt-field-invalid');
        $group.append(
          '<div class="ybt-field-error"><i class="fas fa-exclamation-circle"></i> ' +
            errors.join(', ') +
          '</div>'
        );
      } else {
        $group.removeClass('ybt-field-invalid');
      }
    });
  }

  // ===========================================================================
  // INIT
  // ===========================================================================
  function init() {
    // 1. Toast system (always active)
    // Already set up via window.YBTToast

    // 2. Sparkline KPI cards
    initSparklineCards();

    // 3. Smart Table Explorer
    initSmartTableExplorer();

    // 4. Quick Preview Modal
    initQuickPreview();

    // 5. State placeholders
    initStatePlaceholders();

    // 6. Breadcrumbs
    initBreadcrumbs();

    // 7. Context menu
    initContextMenu();

    // 8. Page transitions
    initPageTransitions();

    // 9. Rich tooltips
    initRichTooltips();

    // 10. Form enhancements
    initFormEnhancements();

    if (typeof WP_DEBUG !== 'undefined' && WP_DEBUG) console.log('[YBT UI] Enhancements loaded — 10 modules active');
  }

  $(document).ready(init);
})(jQuery);
