(function () {
    var banner = document.getElementById('installBanner');
    var installBtn = document.getElementById('installApp');
    var dismissBtn = document.getElementById('installDismiss');
    var hint = document.getElementById('installHint');
    var deferredPrompt = null;
    var dismissed = false;
    try {
        dismissed = sessionStorage.getItem('helpsite-install-dismissed') === '1';
    } catch (error) {}

    function isStandalone() {
        return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    }

    function isIos() {
        return /iphone|ipad|ipod/i.test(window.navigator.userAgent) || (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);
    }

    function showBanner(text, canInstall) {
        if (!banner || dismissed || isStandalone()) return;
        if (hint) hint.textContent = text;
        if (installBtn) installBtn.hidden = !canInstall;
        banner.hidden = false;
    }

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('sw.js').catch(function () {});
        });
    }

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredPrompt = event;
        showBanner('Установите сайт на телефон, чтобы сканировать QR с главного экрана.', true);
    });

    if (installBtn) {
        installBtn.addEventListener('click', function () {
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            deferredPrompt.userChoice.finally(function () {
                deferredPrompt = null;
                if (banner) banner.hidden = true;
            });
        });
    }

    if (dismissBtn) {
        dismissBtn.addEventListener('click', function () {
            dismissed = true;
            try { sessionStorage.setItem('helpsite-install-dismissed', '1'); } catch (error) {}
            if (banner) banner.hidden = true;
        });
    }

    if (isIos() && !isStandalone()) {
        showBanner('На iPhone нажмите «Поделиться», затем «На экран Домой».', false);
    }
})();
