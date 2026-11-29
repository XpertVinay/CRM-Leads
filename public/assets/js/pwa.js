(function () {
    'use strict';

    var DISMISS_KEY = 'crm_pwa_install_dismissed_at';
    var DISMISS_TTL_MS = 7 * 24 * 60 * 60 * 1000;
    var deferredPrompt = null;
    var waitingWorker = null;
    var refreshing = false;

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
        return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    }

    function isIosSafari() {
        var ua = window.navigator.userAgent || '';
        var isIos = /iPhone|iPad|iPod/i.test(ua);
        var isWebkit = /WebKit/i.test(ua);
        var isOtherIosBrowser = /CriOS|FxiOS|OPiOS|EdgiOS/i.test(ua);
        return isIos && isWebkit && !isOtherIosBrowser;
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
        var installBtn = document.getElementById('crm-pwa-install-btn');
        var banner = document.getElementById('crm-pwa-install-banner');
        var triggerBtn = document.getElementById('crm-pwa-install-trigger');
        var dismissBtn = document.getElementById('crm-pwa-install-dismiss');
        var subtitle = document.getElementById('crm-pwa-install-subtitle');

        if (isStandalone()) {
            document.documentElement.classList.add('crm-pwa-standalone');
            return;
        }

        function hideBanner() {
            if (banner) banner.style.display = 'none';
        }

        function hideAllInstallPrompts() {
            hideBanner();
            if (installBtn) installBtn.style.display = 'none';
        }

        function promptInstall() {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then(function (choiceResult) {
                    if (choiceResult && choiceResult.outcome === 'accepted') {
                        hideAllInstallPrompts();
                    }
                    deferredPrompt = null;
                });
                return;
            }

            if (isIosSafari() && banner && subtitle) {
                subtitle.textContent = t(
                    'Tap the Share icon and choose "Add to Home Screen" to install.',
                    'Tap the Share icon and choose "Add to Home Screen" to install.'
                );
                if (triggerBtn) triggerBtn.style.display = 'none';
                banner.style.display = 'flex';
            }
        }

        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            deferredPrompt = event;

            if (installBtn) {
                installBtn.style.display = 'inline-flex';
            }

            if (banner && !wasRecentlyDismissed()) {
                banner.style.display = 'flex';
            }
        });

        window.addEventListener('appinstalled', function () {
            deferredPrompt = null;
            hideAllInstallPrompts();
        });

        if (isIosSafari() && !wasRecentlyDismissed() && banner && subtitle) {
            subtitle.textContent = t(
                'Tap Share then "Add to Home Screen" for quick app access.',
                'Tap Share then "Add to Home Screen" for quick app access.'
            );
            if (triggerBtn) triggerBtn.style.display = 'none';
            banner.style.display = 'flex';
        }

        if (installBtn) {
            installBtn.addEventListener('click', promptInstall);
        }

        if (triggerBtn) {
            triggerBtn.addEventListener('click', promptInstall);
        }

        if (dismissBtn) {
            dismissBtn.addEventListener('click', function () {
                markDismissed();
                hideBanner();
            });
        }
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
