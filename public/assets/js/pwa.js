(function () {
    'use strict';

    var DISMISS_KEY = 'crm_pwa_install_dismissed_at';
    var DISMISS_TTL_MS = 7 * 24 * 60 * 60 * 1000;
    var deferredPrompt = null;
    var waitingWorker = null;
    var refreshing = false;
    var bannerShownManually = false;
    var defaultSubtitle = null;

    function t(key, fallback) {
        if (window.CRM && typeof window.CRM.t === 'function') {
            var translated = window.CRM.t(key);
            if (translated && translated !== key) {
                return translated;
            }
        }
        return fallback || key;
    }

    function isStandalone() {
        return (typeof window.matchMedia === 'function' && window.matchMedia('(display-mode: standalone)').matches)
            || window.navigator.standalone === true;
    }

    function getIosContext() {
        var ua = window.navigator.userAgent || '';
        var isIpadOs = /Macintosh/i.test(ua) && Number(window.navigator.maxTouchPoints || 0) > 1;
        var isIos = /iPhone|iPad|iPod/i.test(ua) || isIpadOs;
        if (!isIos) {
            return { isIos: false, browser: null };
        }
        if (/CriOS/i.test(ua)) {
            return { isIos: true, browser: 'chrome' };
        }
        if (/EdgiOS/i.test(ua)) {
            return { isIos: true, browser: 'edge' };
        }
        if (/FxiOS/i.test(ua)) {
            return { isIos: true, browser: 'firefox' };
        }
        if (/OPiOS/i.test(ua)) {
            return { isIos: true, browser: 'opera' };
        }
        if (/FBAN|FBAV|Instagram|WhatsApp|Line\/|Snapchat|Twitter|LinkedInApp/i.test(ua)
            || (!/Safari/i.test(ua) && /AppleWebKit/i.test(ua))) {
            return { isIos: true, browser: 'inapp' };
        }
        return { isIos: true, browser: 'safari' };
    }

    function wasRecentlyDismissed() {
        try {
            var raw = window.localStorage.getItem(DISMISS_KEY);
            if (!raw) return false;
            var ts = parseInt(raw, 10);
            if (isNaN(ts)) return false;
            return (Date.now() - ts) < DISMISS_TTL_MS;
        } catch (_e) {
            return false;
        }
    }

    function markDismissed() {
        try {
            window.localStorage.setItem(DISMISS_KEY, String(Date.now()));
        } catch (_e) {
            // ignore storage restrictions
        }
    }

    function getInstallButtons() {
        var nodes = document.querySelectorAll('[data-pwa-install-btn], #crm-pwa-install-btn');
        var buttons = [];
        for (var i = 0; i < nodes.length; i++) {
            if (buttons.indexOf(nodes[i]) === -1) {
                buttons.push(nodes[i]);
            }
        }
        return buttons;
    }

    function hideBanner() {
        var banner = document.getElementById('crm-pwa-install-banner');
        if (banner) {
            banner.style.display = 'none';
        }
    }

    function closeIosModal() {
        var modal = document.getElementById('crm-pwa-ios-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    function openIosModal(browser) {
        var modal = document.getElementById('crm-pwa-ios-modal');
        if (!modal) {
            return;
        }

        var noteEl = document.getElementById('crm-pwa-ios-browser-note');
        if (noteEl) {
            var attr = 'data-note-safari';
            if (browser === 'chrome') {
                attr = 'data-note-chrome';
            } else if (browser === 'inapp') {
                attr = 'data-note-inapp';
            } else if (browser !== 'safari') {
                attr = 'data-note-other';
            }
            var noteText = noteEl.getAttribute(attr);
            if (noteText) {
                noteEl.textContent = noteText;
            }
        }

        var openNav = document.querySelector('.lp-nav.is-open');
        if (openNav) {
            openNav.classList.remove('is-open');
            var toggle = openNav.querySelector('[data-lp-nav-toggle]');
            if (toggle) {
                toggle.setAttribute('aria-expanded', 'false');
            }
        }

        modal.style.display = 'flex';
    }

    function hideAllInstallPrompts() {
        bannerShownManually = false;
        hideBanner();
        closeIosModal();
        var buttons = getInstallButtons();
        for (var i = 0; i < buttons.length; i++) {
            buttons[i].style.display = 'none';
        }
    }

    function syncInstallUi() {
        if (document.readyState === 'loading') {
            return;
        }

        var banner = document.getElementById('crm-pwa-install-banner');
        var triggerBtn = document.getElementById('crm-pwa-install-trigger');
        var subtitle = document.getElementById('crm-pwa-install-subtitle');

        if (subtitle && defaultSubtitle === null) {
            defaultSubtitle = subtitle.textContent;
        }

        if (isStandalone()) {
            document.documentElement.classList.add('crm-pwa-standalone');
            hideAllInstallPrompts();
            return;
        }

        var ios = getIosContext();
        var canInstallViaPrompt = Boolean(deferredPrompt);
        var canInstallOnIos = ios.isIos;
        var canShowButton = canInstallViaPrompt || canInstallOnIos;

        var buttons = getInstallButtons();
        for (var i = 0; i < buttons.length; i++) {
            buttons[i].style.display = canShowButton
                ? (buttons[i].getAttribute('data-pwa-display') || 'inline-flex')
                : 'none';
        }

        if (!banner) {
            return;
        }

        if (canInstallViaPrompt) {
            if (subtitle && defaultSubtitle !== null) {
                subtitle.textContent = defaultSubtitle;
            }
            if (triggerBtn) {
                triggerBtn.style.display = '';
                var defaultLabel = triggerBtn.getAttribute('data-default-label');
                if (defaultLabel) {
                    triggerBtn.textContent = defaultLabel;
                }
            }
            banner.style.display = wasRecentlyDismissed() ? 'none' : 'flex';
            return;
        }

        if (canInstallOnIos) {
            if (triggerBtn) {
                triggerBtn.style.display = '';
                var iosLabel = triggerBtn.getAttribute('data-ios-label');
                if (iosLabel) {
                    triggerBtn.textContent = iosLabel;
                }
            }
            if (bannerShownManually && subtitle) {
                subtitle.textContent = subtitle.getAttribute('data-ios-prompt-manual') || t(
                    'Tap the Share icon and choose "Add to Home Screen" to install.',
                    'Tap the Share icon and choose "Add to Home Screen" to install.'
                );
                banner.style.display = 'flex';
            } else if (!wasRecentlyDismissed() && subtitle) {
                subtitle.textContent = subtitle.getAttribute('data-ios-prompt-auto') || t(
                    'Tap Share then "Add to Home Screen" for quick app access.',
                    'Tap Share then "Add to Home Screen" for quick app access.'
                );
                banner.style.display = 'flex';
            } else {
                banner.style.display = 'none';
            }
            return;
        }

        banner.style.display = 'none';
    }

    function promptInstall() {
        if (deferredPrompt) {
            var promptEvent = deferredPrompt;
            deferredPrompt = null;
            promptEvent.prompt();
            Promise.resolve(promptEvent.userChoice)
                .then(function (choiceResult) {
                    if (choiceResult && choiceResult.outcome === 'accepted') {
                        hideAllInstallPrompts();
                    } else {
                        syncInstallUi();
                    }
                })
                .catch(function () {
                    syncInstallUi();
                });
            return;
        }

        var ios = getIosContext();
        if (ios.isIos) {
            bannerShownManually = true;
            syncInstallUi();
            openIosModal(ios.browser);
        }
    }

    // Capture install lifecycle events immediately so early events are never missed
    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredPrompt = event;
        syncInstallUi();
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        hideAllInstallPrompts();
    });

    if (typeof window.matchMedia === 'function') {
        var standaloneQuery = window.matchMedia('(display-mode: standalone)');
        if (typeof standaloneQuery.addEventListener === 'function') {
            standaloneQuery.addEventListener('change', syncInstallUi);
        }
    }

    function initOfflineIndicator() {
        var bar = document.getElementById('crm-pwa-offline-bar');
        if (!bar) return;

        function syncOnlineState() {
            bar.style.display = navigator.onLine ? 'none' : 'flex';
        }

        syncOnlineState();
        window.addEventListener('online', syncOnlineState);
        window.addEventListener('offline', syncOnlineState);
    }

    function showUpdateToast(worker) {
        waitingWorker = worker;
        var toast = document.getElementById('crm-pwa-update-toast');
        if (toast) {
            toast.style.display = 'flex';
        }
    }

    function initInstallUi() {
        syncInstallUi();

        document.addEventListener('click', function (event) {
            var target = event.target;
            if (!target || typeof target.closest !== 'function') {
                return;
            }

            if (target.closest('[data-pwa-install-btn], #crm-pwa-install-btn, #crm-pwa-install-trigger')) {
                promptInstall();
                return;
            }

            if (target.closest('#crm-pwa-install-dismiss')) {
                bannerShownManually = false;
                markDismissed();
                hideBanner();
                return;
            }

            if (target.closest('#crm-pwa-ios-modal-close, #crm-pwa-ios-modal-done')) {
                closeIosModal();
                return;
            }

            var iosModal = document.getElementById('crm-pwa-ios-modal');
            if (iosModal && target === iosModal) {
                closeIosModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeIosModal();
            }
        });
    }

    function initServiceWorker() {
        if (!('serviceWorker' in navigator)) {
            return;
        }

        var reloadBtn = document.getElementById('crm-pwa-update-reload');
        var dismissToastBtn = document.getElementById('crm-pwa-update-dismiss');
        var toast = document.getElementById('crm-pwa-update-toast');

        if (reloadBtn) {
            reloadBtn.addEventListener('click', function () {
                if (waitingWorker) {
                    waitingWorker.postMessage({ type: 'SKIP_WAITING' });
                } else {
                    window.location.reload();
                }
            });
        }

        if (dismissToastBtn && toast) {
            dismissToastBtn.addEventListener('click', function () {
                toast.style.display = 'none';
            });
        }

        navigator.serviceWorker.addEventListener('controllerchange', function () {
            if (refreshing) return;
            refreshing = true;
            window.location.reload();
        });

        window.addEventListener('load', function () {
            navigator.serviceWorker
                .register('/sw.js', { scope: '/' })
                .then(function (registration) {
                    if (registration.waiting) {
                        showUpdateToast(registration.waiting);
                    }

                    registration.addEventListener('updatefound', function () {
                        var newWorker = registration.installing;
                        if (!newWorker) return;

                        newWorker.addEventListener('statechange', function () {
                            if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                                showUpdateToast(newWorker);
                            }
                        });
                    });
                })
                .catch(function () {
                    // Registration may fail on non-HTTPS origins other than localhost
                });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initOfflineIndicator();
        initInstallUi();
        initServiceWorker();
    });
})();
