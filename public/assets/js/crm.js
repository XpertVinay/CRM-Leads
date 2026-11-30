(function ($) {
    'use strict';

    var csrfToken = $('meta[name="csrf-token"]').attr('content');
    if (csrfToken) {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });
    }

    window.CrmUi = {
        flash: function (message, type) {
            type = type || 'success';
            var $container = $('#crm-flash-area');
            if (!$container.length) {
                $container = $('<div id="crm-flash-area"></div>').prependTo('.crm-content');
            }
            var cls = type === 'error' ? 'crm-alert-error' : (type === 'warning' ? 'crm-alert-warning' : 'crm-alert-success');
            var $alert = $('<div class="crm-alert ' + cls + '"></div>').text(message);
            $container.empty().append($alert);
        },

        renderErrors: function ($target, xhr) {
            var message = window.CRM ? window.CRM.t('Request failed.') : 'Request failed.';
            if (xhr && xhr.responseJSON) {
                if (xhr.responseJSON.errors) {
                    var msgs = [];
                    $.each(xhr.responseJSON.errors, function (_field, list) {
                        $.each(list, function (_idx, msg) {
                            msgs.push(msg);
                        });
                    });
                    message = msgs.join(' ');
                } else if (xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
            }
            if ($target && $target.length) {
                $target.html($('<div class="crm-alert crm-alert-error"></div>').text(message));
            } else {
                window.CrmUi.flash(message, 'error');
            }
        },

        openModal: function (selector) {
            $(selector).addClass('open');
        },

        closeModal: function (selector) {
            $(selector).removeClass('open');
        }
    };

    window.CRM = {
        t: function (key, replacements) {
            var dict = window.CRM_I18N || {};
            var text = Object.prototype.hasOwnProperty.call(dict, key) ? dict[key] : key;
            if (replacements && typeof replacements === 'object') {
                Object.keys(replacements).forEach(function (k) {
                    text = text.replace(new RegExp(':' + k, 'g'), replacements[k]);
                });
            }
            return text;
        },
        flash: function (message, type) {
            window.CrmUi.flash(message, type);
        },
        modal: function (id) {
            $('#' + id).addClass('open');
        },
        closeModal: function (id) {
            $('#' + id).removeClass('open');
        },
        escapeHtml: function (value) {
            if (value === null || value === undefined) return '';
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        },
        loadTimeline: function (selector) {
            var $el = $(selector);
            if (!$el.length) return;
            var type = $el.data('type');
            var id = $el.data('id');
            $.get('/ajax/activities', { activitable_type: type, activitable_id: id }, function (resp) {
                var items = resp.data || [];
                if (!items.length) {
                    $el.html('<p class="crm-muted">' + window.CRM.escapeHtml(window.CRM.t('No activities recorded yet.')) + '</p>');
                    return;
                }
                var esc = window.CRM.escapeHtml;
                var html = items.map(function (a) {
                    var actor = a.user ? a.user.name : window.CRM.t('System');
                    var ts = a.created_at ? new Date(a.created_at).toLocaleString() : '';
                    return '<div class="crm-list-item"><strong>' + esc(a.action) + '</strong> — ' + esc(a.description || '') + ' <span class="crm-muted">(' + esc(actor) + ', ' + esc(ts) + ')</span></div>';
                }).join('');
                $el.html(html);
            });
        },
        renderPagination: function (selector, meta, onChange) {
            var $el = $(selector);
            if (!$el.length) return;
            if (!meta || !meta.total || meta.total <= 0) {
                $el.empty();
                return;
            }
            var esc = window.CRM.escapeHtml;
            var current = parseInt(meta.current_page, 10) || 1;
            var last = parseInt(meta.last_page, 10) || 1;
            var perPage = parseInt(meta.per_page, 10) || 25;
            var total = parseInt(meta.total, 10) || 0;
            var from = meta.from ? parseInt(meta.from, 10) : ((current - 1) * perPage + 1);
            var to = meta.to ? parseInt(meta.to, 10) : Math.min(current * perPage, total);

            // Build smart page list with ellipsis (e.g. 1 ... 4 5 [6] 7 8 ... 100)
            var pages = [];
            if (last <= 7) {
                for (var p = 1; p <= last; p++) pages.push(p);
            } else {
                pages.push(1);
                var start = Math.max(2, current - 1);
                var end = Math.min(last - 1, current + 1);
                if (start > 2) pages.push('...');
                for (var i = start; i <= end; i++) pages.push(i);
                if (end < last - 1) pages.push('...');
                pages.push(last);
            }

            var pageButtonsHtml = pages.map(function (p) {
                if (p === '...') {
                    return '<span class="crm-page-ellipsis" aria-hidden="true">&hellip;</span>';
                }
                var isActive = p === current;
                return '<button type="button" class="crm-page-btn js-crm-page-num' + (isActive ? ' active' : '') + '" data-page="' + p + '"' +
                    (isActive ? ' aria-current="page"' : '') + '>' + p.toLocaleString() + '</button>';
            }).join('');

            var prevDisabled = current <= 1 ? ' disabled' : '';
            var nextDisabled = current >= last ? ' disabled' : '';
            var html = '<nav class="crm-pagination" role="navigation" aria-label="' + esc(window.CRM.t('Pagination Navigation')) + '">' +
                '<div class="crm-pagination-info">' +
                esc(window.CRM.t('Showing')) + ' <strong>' + from.toLocaleString() + '</strong>&ndash;<strong>' + to.toLocaleString() + '</strong> ' +
                esc(window.CRM.t('of')) + ' <strong>' + total.toLocaleString() + '</strong>' +
                '</div>' +
                '<div class="crm-pagination-controls">' +
                '<select class="crm-select crm-pagination-per-page js-crm-per-page" aria-label="' + esc(window.CRM.t('Rows per page')) + '">' +
                [15, 25, 50, 100].map(function (n) {
                    return '<option value="' + n + '"' + (n === perPage ? ' selected' : '') + '>' + n + ' / ' + esc(window.CRM.t('page')) + '</option>';
                }).join('') +
                '</select>' +
                '<div class="crm-pagination-pages">' +
                '<button type="button" class="crm-page-btn js-crm-page-prev"' + prevDisabled + '>&lsaquo; ' + esc(window.CRM.t('Prev')) + '</button>' +
                pageButtonsHtml +
                '<button type="button" class="crm-page-btn js-crm-page-next"' + nextDisabled + '>' + esc(window.CRM.t('Next')) + ' &rsaquo;</button>' +
                '</div>' +
                '</div>' +
                '</nav>';
            $el.html(html);
            $el.find('.js-crm-page-prev').on('click', function () {
                if (current > 1 && typeof onChange === 'function') {
                    onChange(current - 1, perPage);
                }
            });
            $el.find('.js-crm-page-next').on('click', function () {
                if (current < last && typeof onChange === 'function') {
                    onChange(current + 1, perPage);
                }
            });
            $el.find('.js-crm-page-num').on('click', function () {
                var targetPage = parseInt($(this).data('page'), 10);
                if (targetPage && targetPage !== current && typeof onChange === 'function') {
                    onChange(targetPage, perPage);
                }
            });
            $el.find('.js-crm-per-page').on('change', function () {
                var nextPerPage = parseInt($(this).val(), 10) || 25;
                if (typeof onChange === 'function') {
                    onChange(1, nextPerPage);
                }
            });
        }
    };

    $(function () {
        $(document).on('click', '[data-crm-modal-close]', function () {
            $(this).closest('.crm-modal-backdrop').removeClass('open');
        });

        $(document).on('click', '.crm-modal-backdrop[id]', function (e) {
            if (e.target === this) {
                $(this).removeClass('open');
            }
        });

        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                $('.crm-modal-backdrop[id].open').removeClass('open');
                $('#crm-user-menu-panel').hide();
                $('#crm-user-menu-btn').attr('aria-expanded', 'false');
                $('#crm-global-search-results').hide();
            }
        });
    });
})(window.jQuery);


(function ($) {
    'use strict';

    window.CrmCharts = {
        renderBars: function (containerSelector, items, color) {
            var $el = $(containerSelector);
            if (!$el.length) return;
            if (!items || !items.length) {
                $el.html('<p class="crm-muted">' + window.CRM.escapeHtml(window.CRM.t('No data for selected filters.')) + '</p>');
                return;
            }
            var max = Math.max.apply(null, items.map(function (i) { return Number(i.value) || 0; })) || 1;
            var fill = color || '#4f46e5';
            var html = items.map(function (i) {
                var val = Number(i.value) || 0;
                var pct = Math.round((val / max) * 100);
                return '<div class="crm-bar-row">' +
                    '<span title="' + $('<div>').text(i.label).html() + '" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + $('<div>').text(i.label).html() + '</span>' +
                    '<div class="crm-bar-track"><div class="crm-bar-fill" style="width:' + pct + '%;background:' + fill + ';"></div></div>' +
                    '<strong style="text-align:right;">' + val + '</strong>' +
                    '</div>';
            }).join('');
            $el.html(html);
        }
    };

    $(function () {
        var searchTimer = null;
        $('#crm-global-search-input').on('input', function () {
            var q = $(this).val().trim();
            var $panel = $('#crm-global-search-results');
            clearTimeout(searchTimer);
            if (q.length < 2) {
                $panel.hide().empty();
                return;
            }
            searchTimer = setTimeout(function () {
                $.get('/ajax/search', { q: q }, function (resp) {
                    var data = resp.data || {};
                    var html = '';
                    $.each(['leads', 'contacts', 'deals', 'campaigns'], function (_i, group) {
                        var list = data[group] || [];
                        if (list.length) {
                            html += '<div class="crm-dropdown-group">' + group + '</div>';
                            $.each(list, function (_j, item) {
                                html += '<a class="crm-dropdown-item" href="' + item.url + '"><strong>' + $('<div>').text(item.title).html() + '</strong><div class="crm-muted" style="font-size:0.78rem;">' + $('<div>').text(item.subtitle || '').html() + '</div></a>';
                            });
                        }
                    });
                    if (!html) {
                        html = '<div class="crm-muted" style="padding:0.5rem;">' + window.CRM.escapeHtml(window.CRM.t('No matches found.')) + '</div>';
                    }
                    $panel.html(html).show();
                });
            }, 220);
        });

        function loadNotifications() {
            var $btn = $('#crm-notif-btn');
            if (!$btn.length) return;
            $.get('/ajax/notifications', function (resp) {
                var items = resp.data || [];
                var unread = typeof resp.unread_count === 'number'
                    ? resp.unread_count
                    : items.filter(function (n) { return !n.read_at; }).length;
                var $count = $('#crm-notif-count');
                var $dot = $('#crm-user-notif-dot');
                if (unread > 0) {
                    $count.text(unread).show();
                    $dot.show();
                } else {
                    $count.hide();
                    $dot.hide();
                }
                var esc = window.CRM.escapeHtml;
                var html = '<div style="display:flex;justify-content:space-between;align-items:center;padding:0.35rem 0.5rem;border-bottom:1px solid #e2e8f0;"><strong>' + esc(window.CRM.t('Notifications')) + '</strong><button type="button" id="crm-notif-read-all" class="crm-btn crm-btn-secondary crm-btn-sm">' + esc(window.CRM.t('Mark all read')) + '</button></div>';
                if (!items.length) {
                    html += '<div class="crm-muted" style="padding:0.65rem;">' + esc(window.CRM.t('No notifications.')) + '</div>';
                } else {
                    $.each(items.slice(0, 15), function (_i, n) {
                        var d = n.data || {};
                        var title = d.title || '';
                        var msg = d.message || (n.type || window.CRM.t('Notification'));
                        var targetUrl = d.url || d.action_url || '';
                        var cat = d.category ? '<span class="crm-badge" style="font-size:0.68rem;margin-right:0.35rem;">' + esc(String(d.category).replace('_', ' ').toUpperCase()) + '</span>' : '';
                        var unreadStyle = !n.read_at ? 'background:#f8fafc;border-left:3px solid #4f46e5;' : 'opacity:0.8;';
                        var ts = n.created_at ? new Date(n.created_at).toLocaleString() : '';
                        html += '<div class="crm-dropdown-item crm-notif-item" data-id="' + esc(n.id) + '" data-url="' + esc(targetUrl) + '" style="cursor:pointer;' + unreadStyle + '">' +
                            (title ? '<div style="font-size:0.8rem;font-weight:600;margin-bottom:0.15rem;">' + cat + esc(title) + '</div>' : '') +
                            '<div style="font-size:0.78rem;">' + esc(msg) + '</div>' +
                            (ts ? '<div class="crm-muted" style="font-size:0.7rem;margin-top:0.15rem;">' + esc(ts) + '</div>' : '') +
                            '</div>';
                    });
                }
                $('#crm-notif-panel').html(html);
            });
        }

        $(document).on('click', '.crm-notif-item', function (e) {
            e.stopPropagation();
            var id = $(this).data('id');
            var url = $(this).data('url');
            $.ajax({
                url: '/ajax/notifications/' + encodeURIComponent(id) + '/read',
                method: 'PATCH'
            }).always(function () {
                if (url) {
                    window.location.href = url;
                } else {
                    loadNotifications();
                }
            });
        });

        $('#crm-user-menu-btn').on('click', function (e) {
            e.stopPropagation();
            var $panel = $('#crm-user-menu-panel');
            var willOpen = !$panel.is(':visible');
            $('#crm-global-search-results').hide();
            $panel.toggle(willOpen);
            $(this).attr('aria-expanded', willOpen ? 'true' : 'false');
        });

        $('#crm-notif-btn').on('click', function (e) {
            e.stopPropagation();
            var $panel = $('#crm-notif-panel');
            var willOpen = !$panel.is(':visible');
            $panel.toggle(willOpen);
            $(this).attr('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen) {
                loadNotifications();
            }
        });

        $(document).on('click', '#crm-notif-read-all', function (e) {
            e.stopPropagation();
            $.post('/ajax/notifications/read-all', function () {
                loadNotifications();
            });
        });

        $(document).on('click', function (e) {
            if (!$(e.target).closest('.crm-global-search').length) {
                $('#crm-global-search-results').hide();
            }
            if (!$(e.target).closest('.crm-user-menu-wrap').length) {
                $('#crm-user-menu-panel').hide();
                $('#crm-user-menu-btn').attr('aria-expanded', 'false');
            }
        });

        loadNotifications();

        // Mobile sidebar drawer toggle
        function toggleSidebar(forceOpen) {
            var $sidebar = $('#crm-sidebar');
            var $backdrop = $('#crm-sidebar-backdrop');
            if (!$sidebar.length) return;
            var isOpen = typeof forceOpen === 'boolean' ? forceOpen : !$sidebar.hasClass('open');
            $sidebar.toggleClass('open', isOpen);
            $backdrop.toggleClass('open', isOpen);
        }

        $('#crm-mobile-menu-btn, #crm-bottom-menu-btn').on('click', function () {
            toggleSidebar();
        });

        $('#crm-sidebar-backdrop').on('click', function () {
            toggleSidebar(false);
        });

        // Password visibility toggle
        $(document).on('click', '[data-toggle-password]', function () {
            var targetSelector = $(this).data('toggle-password');
            var $input = $(targetSelector);
            var $icon = $(this).find('.material-symbols-outlined');
            if (!$input.length) return;
            if ($input.attr('type') === 'password') {
                $input.attr('type', 'text');
                $icon.text('visibility_off');
            } else {
                $input.attr('type', 'password');
                $icon.text('visibility');
            }
        });

        // Password strength indicator
        $(document).on('input', '[data-password-strength]', function () {
            var val = $(this).val() || '';
            var $bars = $($(this).data('password-strength')).find('.crm-strength-bar');
            var score = 0;
            if (val.length >= 6) score++;
            if (val.length >= 8) score++;
            if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
            if (/[0-9]/.test(val) || /[^A-Za-z0-9]/.test(val)) score++;
            var cls = score <= 1 ? 'weak' : (score <= 3 ? 'medium' : 'strong');
            $bars.each(function (idx) {
                $(this).removeClass('weak medium strong');
                if (val.length > 0 && idx < score) {
                    $(this).addClass(cls);
                }
            });
        });
    });
})(window.jQuery);
