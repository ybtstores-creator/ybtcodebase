/**
 * YBT Packer Service - Admin Shell
 * Collapsible right-side panel that coexists with WordPress admin chrome.
 */

(function($) {
    'use strict';

    var config = window.ybt_admin_shell || {};
    var nav = $.isArray(config.nav) ? config.nav : [];
    var ajaxUrl = config.ajaxUrl || (window.ybt_admin && window.ybt_admin.ajax_url) || '';
    var nonce = config.nonce || (window.ybt_admin && window.ybt_admin.nonce) || '';

    var escapeHtml = function(value) {
        return String(value || '').replace(/[&<>"']/g, function(match) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[match];
        });
    };

    var getIcon = function(icon, fallback) {
        icon = icon || fallback || 'fa-cube';
        if (icon.indexOf(' ') === -1) {
            icon = 'fa-' + icon;
        }
        return 'fas ' + icon;
    };

    function renderNavGroup(group) {
        if (!group || !group.items || !group.items.length) {
            return '';
        }

        var html = '<div class="ybt-shell-nav-group" role="group" aria-label="' + escapeHtml(group.title || 'Navigation') + '">';
        if (group.title) {
            html += '<div class="ybt-shell-nav-section" role="presentation">' + escapeHtml(group.title) + '</div>';
        }

        $.each(group.items, function(index, item) {
            var active = window.location.href.indexOf(item.url) !== -1 ? ' is-active' : '';
            html += '<a class="ybt-shell-nav-link' + active + '" href="' + escapeHtml(item.url) + '" data-ybt-shell-link="' + escapeHtml(item.key || item.title) + '">';
            html += '<span class="ybt-shell-nav-icon"><i class="' + getIcon(item.icon) + '"></i></span>';
            html += '<span class="ybt-shell-nav-copy"><span>' + escapeHtml(item.title) + '</span>';
            if (item.subtitle) {
                html += '<small>' + escapeHtml(item.subtitle) + '</small>';
            }
            html += '</span>';
            html += '<span class="ybt-shell-nav-chevron"><i class="fas fa-chevron-right"></i></span>';
            html += '</a>';
        });

        html += '</div>';
        return html;
    }

    function buildShell() {
        if ($('#ybt-admin-shell').length) {
            return true;
        }

        // Don't render if config not localized
        if (!window.ybt_admin_shell) {
            return false;
        }

        var navHtml = '';
        $.each(nav, function(index, group) {
            navHtml += renderNavGroup(group);
        });

        var html =
            '<div id="ybt-admin-shell">' +
                '<a href="#wpcontent" class="ybt-shell-skip-link">Skip to content</a>' +
                '<aside class="ybt-shell-sidebar" role="navigation" aria-label="YBT admin navigation">' +
                    '<div class="ybt-shell-brand">' +
                        '<div class="ybt-shell-logo"><i class="fas fa-boxes-stacked"></i></div>' +
                        '<div class="ybt-shell-brand-text">' +
                            '<strong>YBT Packer</strong>' +
                            '<span>Operations Console</span>' +
                        '</div>' +
                    '</div>' +
                    '<div class="ybt-shell-search-wrap">' +
                        '<div class="ybt-shell-search">' +
                            '<i class="fas fa-search"></i>' +
                            '<input type="search" placeholder="Search tracking #…" aria-label="Search tracking number" />' +
                            '<kbd>/</kbd>' +
                        '</div>' +
                        '<div class="ybt-shell-search-dropdown" role="listbox" aria-label="Search results"></div>' +
                    '</div>' +
                    '<div class="ybt-shell-sidebar-scroll">' +
                        navHtml +
                        '<div class="ybt-shell-live-panel">' +
                            '<div class="ybt-shell-live-panel-title"><span>Live Ops</span><span>Auto-refresh</span></div>' +
                            '<ul id="ybt-shell-activity-list" class="ybt-shell-activity-list" aria-live="polite" aria-relevant="additions" aria-label="Recent activity">' +
                                '<li class="ybt-shell-activity-item"><span class="ybt-shell-activity-dot"></span><div><strong>Operations center</strong><small>Waiting for live data</small></div></li>' +
                            '</ul>' +
                        '</div>' +
                    '</div>' +
                    '<div class="ybt-shell-sidebar-footer">' +
                        '<div class="ybt-shell-version"><i class="fas fa-code-branch"></i> v' + escapeHtml(config.version || '') + '</div>' +
                    '</div>' +
                '</aside>' +
                '<div class="ybt-shell-mobile-scrim" tabindex="-1"></div>' +
            '</div>' +
            '<button class="ybt-shell-toggle" type="button" aria-label="Open navigation panel" aria-expanded="false">' +
                '<i class="fas fa-bars"></i>' +
            '</button>';

        $('body').append(html);

        return true;
    }

    function initShellInteractions() {
        // Toggle sidebar open/close
        $(document).on('click', '.ybt-shell-toggle', function() {
            var $body = $('body');
            var isOpen = $body.hasClass('ybt-shell-sidebar-open');
            $body.toggleClass('ybt-shell-sidebar-open');
            $(this).attr('aria-expanded', !isOpen).toggleClass('is-open');
        });

        // Close on scrim click
        $(document).on('click', '.ybt-shell-mobile-scrim', function() {
            $('body').removeClass('ybt-shell-sidebar-open');
            $('.ybt-shell-toggle').attr('aria-expanded', 'false').removeClass('is-open');
        });

        // Close on Escape
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && $('body').hasClass('ybt-shell-sidebar-open')) {
                $('body').removeClass('ybt-shell-sidebar-open');
                $('.ybt-shell-toggle').attr('aria-expanded', 'false').removeClass('is-open');
            }
        });

        // Make nav links focusable for keyboard navigation
        $('.ybt-shell-nav-link').attr('tabindex', '0');

        // Arrow key navigation through sidebar nav items
        $(document).on('keydown', '.ybt-shell-nav-link', function(e) {
            if (!$('body').hasClass('ybt-shell-sidebar-open')) {
                return;
            }

            var $links = $('.ybt-shell-nav-link');
            var currentIndex = $links.index(this);

            if (e.key === 'ArrowDown' || e.key === 'ArrowRight') {
                e.preventDefault();
                var next = currentIndex < $links.length - 1 ? currentIndex + 1 : 0;
                $links.eq(next).focus();
            } else if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') {
                e.preventDefault();
                var prev = currentIndex > 0 ? currentIndex - 1 : $links.length - 1;
                $links.eq(prev).focus();
            } else if (e.key === 'Home') {
                e.preventDefault();
                $links.first().focus();
            } else if (e.key === 'End') {
                e.preventDefault();
                $links.last().focus();
            }
        });

        // Sidebar search: live results + recent searches + Enter fallback
        var searchTimer = null;
        var $searchDropdown = $('.ybt-shell-search-dropdown');
        var STORAGE_KEY = 'ybt_shell_recent_searches';
        var MAX_RECENT = 5;

        function getRecentSearches() {
            try {
                return JSON.parse(localStorage.getItem(STORAGE_KEY)) || [];
            } catch (e) {
                return [];
            }
        }

        function saveRecentSearch(query) {
            query = $.trim(query);
            if (!query) return;
            var recent = getRecentSearches().filter(function(item) {
                return item !== query;
            });
            recent.unshift(query);
            if (recent.length > MAX_RECENT) {
                recent = recent.slice(0, MAX_RECENT);
            }
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(recent));
            } catch (e) { }
        }

        function renderRecentSearches() {
            var recent = getRecentSearches();
            if (!recent.length) {
                closeSearchDropdown();
                return;
            }

var html = '<div class="ybt-shell-search-recent-header"><span>Recent searches</span></div>';
            $.each(recent, function(i, query) {
                var url = config.adminUrl + '?page=ybt-manage-tracking&search=' + encodeURIComponent(query);
                html += '<a class="ybt-shell-search-result ybt-shell-search-recent" role="option" href="' + url + '">';
                html += '<div class="ybt-shell-search-result-info">';
                html += '<span class="ybt-shell-search-result-tn">' + escapeHtml(query) + '</span>';
                html += '</div>';
                html += '<i class="fas fa-arrow-up-left"></i>';
                html += '</a>';
            });

            $searchDropdown.html(html).addClass('is-visible');
        }

        function renderSearchResults(results) {
            if (!results || !results.length) {
                $searchDropdown.empty().removeClass('is-visible');
                return;
            }

            var html = '';
            $.each(results, function(i, item) {
                var tn = escapeHtml(item.tracking_number || '');
                var user = escapeHtml(item.username || item.user_display_name || '—');
                var status = escapeHtml((item.status || 'unknown').replace(/_/g, ' '));
                var detailUrl = config.adminUrl + '?page=ybt-manage-tracking&search=' + encodeURIComponent(item.tracking_number || '');
                html += '<a class="ybt-shell-search-result" role="option" href="' + detailUrl + '">';
                html += '<div class="ybt-shell-search-result-info">';
                html += '<span class="ybt-shell-search-result-tn">' + tn + '</span>';
                html += '<span class="ybt-shell-search-result-meta">' + user + ' · ' + status + '</span>';
                html += '</div>';
                html += '<i class="fas fa-arrow-right"></i>';
                html += '</a>';
            });

            $searchDropdown.html(html).addClass('is-visible');
        }

        function closeSearchDropdown() {
            $searchDropdown.removeClass('is-visible');
        }

        // Search input keyboard handler (single handler for all keys)
        $(document).on('keydown', '.ybt-shell-search input', function(e) {
            // Cancel pending search when navigating so results don't replace mid-nav
            if ($searchDropdown.hasClass('is-visible')) {
                clearTimeout(searchTimer);
            }

            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                var $items = $searchDropdown.find('.ybt-shell-search-result');
                if ($items.length && $searchDropdown.hasClass('is-visible')) {
                    var $focused = $items.filter('.is-focused');
                    var idx = $items.index($focused);
                    $focused.removeClass('is-focused');
                    if (e.key === 'ArrowDown') {
                        idx = idx < $items.length - 1 ? idx + 1 : 0;
                    } else {
                        idx = idx > 0 ? idx - 1 : $items.length - 1;
                    }
                    $items.eq(idx).addClass('is-focused').focus();
                    // Scroll focused item into view within the dropdown
                    $items.eq(idx)[0].scrollIntoView({ block: 'nearest' });
                    e.preventDefault();
                }
                return;
            }

            if (e.key === 'Escape') {
                closeSearchDropdown();
                return;
            }

            if (e.key === 'Enter') {
                var $focusedResult = $searchDropdown.find('.ybt-shell-search-result.is-focused');
                if ($focusedResult.length) {
                    e.preventDefault();
                    // Save clicked result to recent searches
                    var clickedQuery = $focusedResult.find('.ybt-shell-search-result-tn').text();
                    if (clickedQuery) saveRecentSearch(clickedQuery);
                    window.location.href = $focusedResult.attr('href');
                    return;
                }
                var query = $.trim($(this).val());
                if (query) {
                    saveRecentSearch(query);
                    window.location.href = config.adminUrl + '?page=ybt-manage-tracking&search=' + encodeURIComponent(query);
                }
            }
        });

        // Focus: show recent searches if input is empty
        $(document).on('focusin', '.ybt-shell-search input', function() {
            if ($.trim($(this).val()).length < 2) {
                renderRecentSearches();
            }
        });

        // Debounced live search on keyup
        $(document).on('keyup', '.ybt-shell-search input', function(e) {
            // Skip navigation keys
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Escape' || e.key === 'Enter') {
                return;
            }

            var query = $.trim($(this).val());
            if (query.length < 2) {
                renderRecentSearches();
                return;
            }

            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() {
                if (!ajaxUrl || !nonce) return;
                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'ybt_smart_search',
                        nonce: nonce,
                        query: query
                    },
                    success: function(response) {
                        if (response && response.success && response.data && response.data.results) {
                            renderSearchResults(response.data.results);
                        } else {
                            closeSearchDropdown();
                        }
                    },
                    error: function() {
                        closeSearchDropdown();
                    }
                });
            }, 250);
        });

        // Click on result
        $(document).on('click', '.ybt-shell-search-result', function(e) {
            e.preventDefault();
            window.location.href = $(this).attr('href');
        });

        // Close dropdown on outside click
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.ybt-shell-search-wrap').length) {
                closeSearchDropdown();
            }
        });

        // Global '/' shortcut: focus sidebar search when sidebar is open
        $(document).on('keydown', function(e) {
            if (e.key === '/' && !$('body').hasClass('ybt-shell-sidebar-open')) {
                // Don't capture if user is typing in an input/textarea/select
                var tag = (e.target.tagName || '').toLowerCase();
                if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable) {
                    return;
                }
                e.preventDefault();
                $('body').addClass('ybt-shell-sidebar-open');
                $('.ybt-shell-toggle').attr('aria-expanded', 'true').addClass('is-open');
                setTimeout(function() {
                    $('.ybt-shell-search input').focus();
                }, 350);
            }
        });

        // Close sidebar on window resize above breakpoint
        $(window).on('resize', function() {
            if (window.innerWidth > 782) {
                $('body').removeClass('ybt-shell-sidebar-open');
                $('.ybt-shell-toggle').attr('aria-expanded', 'false').removeClass('is-open');
            }
        });
    }

    function animateCards() {
        var items = $('.ybt-admin-wrapper').find('.ybt-card, .ybt-stat-card, .ybt-flow-card, .ybt-action-item, .ybt-tool-item, .ybt-glass-card, .insight-card, .optimization-panel, .analytics-chart-container, .ybt-form-card');
        items.addClass('ybt-shell-animate-ready');

        if (!('IntersectionObserver' in window)) {
            items.addClass('ybt-shell-visible');
            return;
        }

        var observer = new IntersectionObserver(function(entries) {
            $.each(entries, function(index, entry) {
                if (entry.isIntersecting) {
                    $(entry.target).addClass('ybt-shell-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

        items.each(function(index) {
            $(this).css('animation-delay', Math.min(index * 0.035, 0.45) + 's');
            observer.observe(this);
        });
    }

    function fetchRecentActivity() {
        if (!ajaxUrl || !nonce) {
            return;
        }

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'ybt_get_recent_activity',
                nonce: nonce,
                limit: 4
            },
            error: function() {
                // Silently fail — activity panel stays in default state
            },
            success: function(response) {
                var container = $('#ybt-shell-activity-list');
                if (!response || !response.success || !response.data || !response.data.activity || !container.length) {
                    return;
                }

                var html = '';
                $.each(response.data.activity, function(index, item) {
                    var status = escapeHtml((item.status || 'unknown').replace(/_/g, ' '));
                    var user = escapeHtml(item.user_display_name || item.username || 'Guest');
                    var tracking = escapeHtml(item.tracking_number || 'No tracking');
                    html += '<li class="ybt-shell-activity-item">';
                    html += '<span class="ybt-shell-activity-dot"></span>';
                    html += '<div><strong>' + tracking + '</strong><small>' + user + ' · ' + status + '</small></div>';
                    html += '</li>';
                });

                container.html(html);
            }
        });
    }

    function highlightActiveNav() {
        var currentUrl = window.location.href;
        var activeLink = null;

        $('.ybt-shell-nav-link').each(function() {
            var href = $(this).attr('href') || '';
            if (href && currentUrl.indexOf(href) !== -1) {
                activeLink = $(this);
                return false;
            }
        });

        if (activeLink) {
            activeLink.attr('aria-current', 'page');

            var $group = activeLink.closest('.ybt-shell-nav-group');
            $group.addClass('is-open');

            var scrollContainer = $('.ybt-shell-sidebar-scroll');
            if (scrollContainer.length) {
                var linkTop = activeLink.position().top + scrollContainer.scrollTop();
                var containerHeight = scrollContainer.height();
                var linkHeight = activeLink.outerHeight();
                if (linkTop < scrollContainer.scrollTop() || linkTop + linkHeight > scrollContainer.scrollTop() + containerHeight) {
                    scrollContainer.animate({ scrollTop: linkTop - containerHeight / 2 + linkHeight / 2 }, 200);
                }
            }

            var groupTitle = $group.find('.ybt-shell-nav-section').first().text() || '';
            var linkTitle = activeLink.find('.ybt-shell-nav-copy span').first().text() || '';

            if (groupTitle && groupTitle !== linkTitle) {
                document.title = linkTitle + ' - ' + groupTitle + ' - YBT Packer';
            } else {
                document.title = (linkTitle || 'Dashboard') + ' - YBT Packer';
            }
        }

        $('.ybt-shell-action').each(function() {
            var href = $(this).attr('href') || '';
            if (href && currentUrl.indexOf(href) !== -1) {
                $(this).addClass('is-active');
            }
        });
    }

    function init() {
        var shellRendered = buildShell();
        if (!shellRendered) {
            return;
        }

        initShellInteractions();
        highlightActiveNav();

        var $skipTarget = $('#wpcontent');
        if ($skipTarget.length && !$skipTarget.attr('tabindex')) {
            $skipTarget.attr('tabindex', '-1');
        }

        // Pre-fill search input from URL param if present
        var urlParams = new URLSearchParams(window.location.search);
        var existingSearch = urlParams.get('search');
        if (existingSearch) {
            $('.ybt-shell-search input').val(existingSearch);
        }

        animateCards();
        fetchRecentActivity();
    }

    // =====================================================================
    // Global Event Delegation for data-action and data-fullscreen attributes
    // (replaces inline onclick handlers across admin templates)
    // =====================================================================

    // Open fullscreen image viewer
    $(document).on('click', '[data-fullscreen]', function(e) {
        e.preventDefault();
        var src = $(this).data('fullscreen');
        if (typeof openImageFullscreen === 'function') {
            openImageFullscreen(src);
        }
    });

    // Generic action-based delegation
    $(document).on('click', '[data-action]', function(e) {
        var action = $(this).data('action');
        var target = $(this).data('target');
        
        switch (action) {
            case 'close-modal':
                if (target) {
                    $('#' + target).fadeOut(200);
                }
                break;
            case 'dismiss-banner':
                $(this).closest('.ybt-update-banner, [id*="Banner"]').hide();
                break;
            case 'toggle-cartons':
                if (typeof toggleCartons === 'function') {
                    toggleCartons($(this).data('id'));
                }
                break;
            case 'open-fullscreen':
                if (typeof openFullscreen === 'function') {
                    openFullscreen($(this).data('src'));
                }
                break;
            case 'show-payment':
                if (typeof showPaymentImage === 'function') {
                    showPaymentImage($(this).data('src'));
                }
                break;
            case 'toggle-user-details':
                if (typeof toggleUserDetails === 'function') {
                    toggleUserDetails($(this).data('user'));
                }
                break;
            case 'window-print':
                window.print();
                break;
            case 'open-link':
                window.open($(this).data('href'), $(this).attr('target') || '_blank');
                break;
            case 'stop-propagation':
                e.stopPropagation();
                break;
        }
    });

    $(init);
})(jQuery);
