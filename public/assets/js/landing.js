(function ($) {
    'use strict';

    $(function () {
        // Mobile navigation toggle
        $('[data-lp-nav-toggle]').on('click', function () {
            var $nav = $('.lp-nav');
            var isOpen = $nav.toggleClass('is-open').hasClass('is-open');
            $(this).attr('aria-expanded', isOpen ? 'true' : 'false');
        });

        function closeMobileNav() {
            $('.lp-nav').removeClass('is-open');
            $('[data-lp-nav-toggle]').attr('aria-expanded', 'false');
        }

        // Close mobile nav when clicking an anchor link, pressing Escape, or clicking outside
        $('.lp-nav-links a').on('click', closeMobileNav);

        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                closeMobileNav();
            }
        });

        $(document).on('click', function (e) {
            if (!$(e.target).closest('.lp-nav').length) {
                closeMobileNav();
            }
        });

        // Smooth scrolling for in-page anchor links
        $('a[href^="#"]').on('click', function (e) {
            var targetId = $(this).attr('href');
            if (!targetId || targetId === '#') {
                return;
            }
            var $target = $(targetId);
            if ($target.length) {
                e.preventDefault();
                $('html, body').animate({
                    scrollTop: $target.offset().top - 76
                }, 320);
            }
        });

        // B2B / B2C interactive workflow mode switcher with deterministic state & keyboard navigation
        function activateModeTab(mode) {
            var $tabs = $('[data-lp-mode-btn]');
            var $panels = $('[data-lp-mode-panel]');
            if (!$tabs.length || !$panels.filter('[data-lp-mode-panel="' + mode + '"]').length) {
                return;
            }

            $tabs.removeClass('is-active').attr({ 'aria-selected': 'false', tabindex: '-1' });
            $tabs.filter('[data-lp-mode-btn="' + mode + '"]')
                .addClass('is-active')
                .attr({ 'aria-selected': 'true', tabindex: '0' });

            $panels.removeClass('is-active').attr('hidden', true);
            $panels.filter('[data-lp-mode-panel="' + mode + '"]')
                .addClass('is-active')
                .removeAttr('hidden');
        }

        $('[data-lp-mode-btn]').on('click', function () {
            activateModeTab($(this).data('lp-mode-btn'));
        });

        $('[data-lp-mode-btn]').on('keydown', function (e) {
            var $tabs = $('[data-lp-mode-btn]');
            var idx = $tabs.index(this);
            var nextIdx = null;
            if (e.key === 'ArrowRight') nextIdx = (idx + 1) % $tabs.length;
            if (e.key === 'ArrowLeft') nextIdx = (idx - 1 + $tabs.length) % $tabs.length;
            if (e.key === 'Home') nextIdx = 0;
            if (e.key === 'End') nextIdx = $tabs.length - 1;
            if (nextIdx !== null) {
                e.preventDefault();
                var $next = $tabs.eq(nextIdx);
                activateModeTab($next.data('lp-mode-btn'));
                $next.trigger('focus');
            }
        });

        // Interactive industry pills: single source of truth from window.landingI18n
        var i18n = window.landingI18n || {};
        var industryProfiles = i18n.industries || {};
        var defaultIndustry = i18n.defaultIndustry || Object.keys(industryProfiles)[0] || 'saas';
        var extraLeadSuffix = i18n.extraLeadSuffix || ' / extra lead';
        var extraUserSuffix = i18n.extraUserSuffix || ' / extra user / mo';

        function formatInr(amount) {
            return '₹' + Number(amount).toLocaleString('en-IN');
        }

        function activateIndustry(key) {
            var profile = industryProfiles[key] || industryProfiles[defaultIndustry];
            if (!profile) {
                return;
            }

            var $pills = $('[data-lp-industry]');
            $pills.removeClass('is-active').attr({ 'aria-selected': 'false', tabindex: '-1' });
            $pills.filter('[data-lp-industry="' + key + '"]')
                .addClass('is-active')
                .attr({ 'aria-selected': 'true', tabindex: '0' });

            $('[data-lp-industry-label]').text(profile.label);
            $('[data-lp-rate-starter]').text(formatInr(profile.starterLead) + extraLeadSuffix);
            $('[data-lp-rate-gold]').text(formatInr(profile.goldLead) + extraLeadSuffix);
            $('[data-lp-seat-starter]').text(formatInr(profile.starterSeat) + extraUserSuffix);
            $('[data-lp-seat-gold]').text(formatInr(profile.goldSeat) + extraUserSuffix);

            if (profile.fieldsHint) {
                $('[data-lp-industry-fields]').text(profile.fieldsHint);
            }
            if (profile.sampleStage) {
                $('[data-lp-industry-stage]').text(profile.sampleStage);
            }
            if (profile.fitNote) {
                $('[data-lp-industry-fit]').text(profile.fitNote);
            }
        }

        $('[data-lp-industry]').on('click', function () {
            activateIndustry($(this).data('lp-industry'));
        });

        $('[data-lp-industry]').on('keydown', function (e) {
            var $pills = $('[data-lp-industry]');
            var idx = $pills.index(this);
            var nextIdx = null;
            if (e.key === 'ArrowRight') nextIdx = (idx + 1) % $pills.length;
            if (e.key === 'ArrowLeft') nextIdx = (idx - 1 + $pills.length) % $pills.length;
            if (e.key === 'Home') nextIdx = 0;
            if (e.key === 'End') nextIdx = $pills.length - 1;
            if (nextIdx !== null) {
                e.preventDefault();
                var $next = $pills.eq(nextIdx);
                activateIndustry($next.data('lp-industry'));
                $next.trigger('focus');
            }
        });

        // Synchronize initial tab & industry states on load
        var initialMode = $('[data-lp-mode-btn].is-active').data('lp-mode-btn') || 'b2b';
        activateModeTab(initialMode);
        var initialIndustry = $('[data-lp-industry].is-active').data('lp-industry') || defaultIndustry;
        activateIndustry(initialIndustry);

        // FAQ Accordion
        $('[data-lp-faq-btn]').on('click', function () {
            var $item = $(this).closest('.lp-faq-item');
            var willOpen = !$item.hasClass('is-open');

            $('.lp-faq-item').removeClass('is-open').find('[data-lp-faq-btn]').attr('aria-expanded', 'false');
            if (willOpen) {
                $item.addClass('is-open');
                $(this).attr('aria-expanded', 'true');
            }
        });
    });
})(jQuery);
