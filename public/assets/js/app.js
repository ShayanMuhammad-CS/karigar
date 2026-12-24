/* Karigar base application scripts */
$(function () {
    // Smart debounced search autocomplete for any input with [data-karigar-suggest]
    var suggestUrl = (window.KARIGAR_URLS && window.KARIGAR_URLS.suggest) ? window.KARIGAR_URLS.suggest : '/search/suggest';
    var searchUrl  = (window.KARIGAR_URLS && window.KARIGAR_URLS.search) ? window.KARIGAR_URLS.search : '/search';
    var serviceBase = (window.KARIGAR_URLS && window.KARIGAR_URLS.services) ? window.KARIGAR_URLS.services : '/services';
    var providerBase = (window.KARIGAR_URLS && window.KARIGAR_URLS.providers) ? window.KARIGAR_URLS.providers : '/providers';

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function renderSuggestions($menu, data) {
        var html = [];

        if (data.tags && data.tags.length > 0) {
            html.push('<div class="suggest-group-title"><i class="bi bi-tags me-1"></i>Tags &amp; Skills</div>');
            data.tags.forEach(function (t) {
                html.push(
                    '<a class="suggest-item" href="' + searchUrl + '?tag=' + encodeURIComponent(t.slug) + '">' +
                        '<span class="suggest-item-main"><i class="bi bi-hash text-primary me-1"></i>' + escapeHtml(t.name) + '</span>' +
                        '<span class="badge bg-light text-muted border">' + escapeHtml(t.type) + '</span>' +
                    '</a>'
                );
            });
        }

        if (data.services && data.services.length > 0) {
            html.push('<div class="suggest-group-title"><i class="bi bi-grid me-1"></i>Services</div>');
            data.services.forEach(function (s) {
                var href = s.slug ? (serviceBase + '/' + encodeURIComponent(s.slug)) : (serviceBase + '?q=' + encodeURIComponent(s.name));
                html.push(
                    '<a class="suggest-item" href="' + href + '">' +
                        '<span class="suggest-item-main">' + escapeHtml(s.name) + '</span>' +
                        '<span class="text-muted small">' + escapeHtml(s.category_name) + '</span>' +
                    '</a>'
                );
            });
        }

        if (data.providers && data.providers.length > 0) {
            html.push('<div class="suggest-group-title"><i class="bi bi-person-badge me-1"></i>Providers</div>');
            data.providers.forEach(function (p) {
                html.push(
                    '<a class="suggest-item" href="' + providerBase + '/' + encodeURIComponent(p.id) + '">' +
                        '<span class="suggest-item-main">' + escapeHtml(p.name) +
                        (p.verification_status === 'verified' ? ' <i class="bi bi-patch-check-fill text-success small"></i>' : '') +
                        '</span>' +
                        '<span class="text-muted small"><i class="bi bi-geo-alt me-1"></i>' + escapeHtml(p.city) + '</span>' +
                    '</a>'
                );
            });
        }

        if (data.categories && data.categories.length > 0) {
            html.push('<div class="suggest-group-title"><i class="bi bi-folder me-1"></i>Categories</div>');
            data.categories.forEach(function (c) {
                html.push(
                    '<a class="suggest-item" href="' + searchUrl + '?category_id=' + encodeURIComponent(c.id) + '">' +
                        '<span class="suggest-item-main">' + escapeHtml(c.name) + '</span>' +
                        '<span class="text-muted small">Browse</span>' +
                    '</a>'
                );
            });
        }

        if (data.locations && data.locations.length > 0) {
            html.push('<div class="suggest-group-title"><i class="bi bi-geo-alt me-1"></i>Locations</div>');
            data.locations.forEach(function (loc) {
                html.push(
                    '<a class="suggest-item" href="' + searchUrl + '?city=' + encodeURIComponent(loc) + '">' +
                        '<span class="suggest-item-main">' + escapeHtml(loc) + '</span>' +
                        '<span class="text-muted small">City</span>' +
                    '</a>'
                );
            });
        }

        if (html.length === 0) {
            html.push('<div class="px-3 py-2 text-muted small">No matching suggestions. Press Enter to search everything.</div>');
        }

        $menu.html(html.join('')).show();
    }

    $('[data-karigar-suggest]').each(function () {
        var $input = $(this);
        var $wrapper = $input.closest('.karigar-suggest-wrap');
        if ($wrapper.length === 0) {
            $input.wrap('<div class="karigar-suggest-wrap position-relative flex-grow-1"></div>');
            $wrapper = $input.parent();
        }
        var $menu = $('<div class="karigar-suggest-menu shadow" role="listbox"></div>').hide();
        $wrapper.append($menu);

        var timer = null;
        var activeXhr = null;

        function fetchSuggestions(q) {
            if (activeXhr) {
                activeXhr.abort();
            }
            activeXhr = $.getJSON(suggestUrl, { q: q })
                .done(function (data) {
                    renderSuggestions($menu, data);
                })
                .always(function () {
                    activeXhr = null;
                });
        }

        $input.on('input', function () {
            var q = $.trim($input.val() || '');
            clearTimeout(timer);
            timer = setTimeout(function () {
                fetchSuggestions(q);
            }, 180);
        });

        $input.on('focus', function () {
            var q = $.trim($input.val() || '');
            if (q.length === 0 && $menu.is(':hidden')) {
                fetchSuggestions('');
            }
        });

        $input.on('keydown', function (e) {
            if (e.key === 'Escape') {
                $menu.hide();
            }
        });

        $(document).on('click', function (e) {
            if (!$(e.target).closest($wrapper).length) {
                $menu.hide();
            }
        });
    });
});
