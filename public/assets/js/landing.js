(function ($) {
    'use strict';

    $(function () {
        // Mobile navigation & grouped dropdown toggle
        function closeAllNavGroups($exceptGroup) {
            $('[data-lp-nav-group]').each(function () {
                if ($exceptGroup && $exceptGroup[0] === this) {
                    return;
                }
                $(this).removeClass('is-open')
                    .find('[data-lp-nav-group-btn]')
                    .attr('aria-expanded', 'false');
            });
        }

        function setNavGroupOpen($group, shouldOpen) {
            if (shouldOpen) {
                closeAllNavGroups($group);
            }
            $group.toggleClass('is-open', shouldOpen)
                .find('[data-lp-nav-group-btn]')
                .attr('aria-expanded', shouldOpen ? 'true' : 'false');
        }

        $('[data-lp-nav-toggle]').on('click', function () {
            var $nav = $('.lp-nav');
            var isOpen = $nav.toggleClass('is-open').hasClass('is-open');
            $(this).attr('aria-expanded', isOpen ? 'true' : 'false');
            if (!isOpen) {
                closeAllNavGroups();
            }
        });

        $('[data-lp-nav-group-btn]').on('click', function (e) {
            e.stopPropagation();
            var $group = $(this).closest('[data-lp-nav-group]');
            var willOpen = !$group.hasClass('is-open');
            setNavGroupOpen($group, willOpen);
        });

        $('[data-lp-nav-group]').on('mouseenter', function () {
            if (window.innerWidth > 1080) {
                setNavGroupOpen($(this), true);
            }
        }).on('mouseleave', function () {
            if (window.innerWidth > 1080) {
                setNavGroupOpen($(this), false);
            }
        });

        function closeMobileNav() {
            $('.lp-nav').removeClass('is-open');
            $('[data-lp-nav-toggle]').attr('aria-expanded', 'false');
            closeAllNavGroups();
        }

        // Close mobile nav & dropdowns when clicking a link, pressing Escape, or clicking outside
        $('.lp-nav-links a').on('click', closeMobileNav);

        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                closeMobileNav();
            }
        });

        $(document).on('click', function (e) {
            if (!$(e.target).closest('.lp-nav').length) {
                closeMobileNav();
            } else if (!$(e.target).closest('[data-lp-nav-group]').length) {
                closeAllNavGroups();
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

        // Interactive Pipeline Stage Stepper inside B2B/B2C mode cards
        $('[data-lp-stage-btn], [data-lp-stage-idx]').on('click', function () {
            var $btn = $(this);
            var $board = $btn.closest('[data-lp-stage-board]');
            var $all = $board.find('[data-lp-stage-idx]');
            var targetIdx = Number($btn.data('lp-stage-idx'));
            $all.each(function () {
                var idx = Number($(this).data('lp-stage-idx'));
                $(this)
                    .toggleClass('is-done', idx < targetIdx)
                    .toggleClass('is-current', idx === targetIdx);
            });
            var pct = Math.round(((targetIdx + 1) / Math.max(1, $all.length)) * 100);
            $board.find('.lp-stage-progress i').css('width', pct + '%');
        });

        // Interactive 4-Stage Attribution Flow Diagram
        $('[data-lp-flow-step]').on('click', function () {
            var $node = $(this);
            var detail = $node.attr('data-flow-detail') || '';
            $('[data-lp-flow-step]').removeClass('is-active').attr('aria-selected', 'false');
            $node.addClass('is-active').attr('aria-selected', 'true');
            $('[data-lp-flow-detail]').text(detail);
        });

        // WhatsApp 2-Mode Visual Switcher
        $('[data-lp-wa-mode]').on('click', function () {
            var mode = $(this).data('lp-wa-mode');
            $('[data-lp-wa-mode]').removeClass('is-active').attr('aria-selected', 'false');
            $(this).addClass('is-active').attr('aria-selected', 'true');
            $('[data-lp-wa-panel]').removeClass('is-active').attr('hidden', true);
            $('[data-lp-wa-panel="' + mode + '"]').addClass('is-active').removeAttr('hidden');
        });

        // Interactive 80% / 100% Quota Shield Simulator
        var quotaSimCopy = i18n.quotaSim || {};
        function updateQuotaSim(level) {
            var key = String(level);
            var copy = quotaSimCopy[key] || {};
            var $sim = $('[data-lp-quota-sim]');
            if (!$sim.length) {
                return;
            }
            $sim.find('[data-lp-sim-level]').removeClass('is-active');
            $sim.find('[data-lp-sim-level="' + key + '"]').addClass('is-active');

            var $bar = $sim.find('[data-lp-sim-bar]');
            $bar.css('width', key + '%')
                .toggleClass('is-warn', key === '80')
                .toggleClass('is-paused', key === '100');

            var showChannels = key === '80' || key === '100';
            $sim.find('[data-lp-sim-channel]').toggleClass('is-lit', showChannels);

            if (copy.status) { $sim.find('[data-lp-sim-status-label]').text(copy.status); }
            if (copy.count) { $sim.find('[data-lp-sim-count]').text(copy.count); }
            if (copy.note) { $sim.find('[data-lp-sim-note]').text(copy.note); }
        }

        $('[data-lp-sim-level]').on('click', function () {
            updateQuotaSim($(this).data('lp-sim-level'));
        });
        updateQuotaSim(80);

        // Scroll Reveal Animations (with instant fallback if IntersectionObserver unavailable)
        var revealNodes = document.querySelectorAll('[data-lp-reveal]');
        if ('IntersectionObserver' in window && revealNodes.length) {
            var revealObserver = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        revealObserver.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

            revealNodes.forEach(function (el) {
                if (!el.classList.contains('is-visible')) {
                    revealObserver.observe(el);
                }
            });
        } else {
            revealNodes.forEach(function (el) {
                el.classList.add('is-visible');
            });
        }
    });
})(jQuery);

/* ════════════════════════════════════════════════════════════
   VIDEO DEMO MODAL — hero section
   ════════════════════════════════════════════════════════════
   To wire up a real video:
   1. Set your YouTube/Vimeo embed URL as data-src on the iframe.
   2. Remove the .lp-video-placeholder div and uncomment the <iframe>.
   The JS below handles open/close and stops the video on close
   by clearing the iframe src (prevents background audio).
   ============================================================ */
(function () {
    'use strict';

    var modal      = document.getElementById('lp-video-modal');
    var openBtn    = document.getElementById('lp-watch-demo-btn');
    var closeBtn   = document.getElementById('lp-video-close-btn');
    var backdrop   = document.getElementById('lp-video-backdrop');
    var iframe     = document.getElementById('lp-demo-iframe'); // null until real video added

    if (!modal || !openBtn) return;

    function openModal() {
        modal.removeAttribute('hidden');
        modal.classList.add('lp-modal-entering');
        document.body.style.overflow = 'hidden';

        // Always inject the YouTube src fresh on every open
        // (src="" in HTML resolves to the page URL in browsers, so we never store src there)
        if (iframe && iframe.dataset.src) {
            iframe.setAttribute('src', iframe.dataset.src);
        }

        // Focus the close button for keyboard users
        if (closeBtn) {
            setTimeout(function () { closeBtn.focus(); }, 60);
        }
    }

    function closeModal() {
        modal.setAttribute('hidden', '');
        modal.classList.remove('lp-modal-entering');
        document.body.style.overflow = '';

        // Blank the src — stops YouTube audio/video immediately
        if (iframe) {
            iframe.removeAttribute('src');
        }

        // Return focus to the button that opened the modal
        if (openBtn) openBtn.focus();
    }

    openBtn.addEventListener('click', openModal);

    if (closeBtn)   closeBtn.addEventListener('click', closeModal);
    if (backdrop)   backdrop.addEventListener('click', closeModal);

    // Close on Escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hasAttribute('hidden')) {
            closeModal();
        }
    });
}());
