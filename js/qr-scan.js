(function () {
    var video = document.getElementById('scanVideo');
    var canvas = document.getElementById('scanCanvas');
    var status = document.getElementById('scanStatus');
    var tap = document.getElementById('scanTap');
    var stream = null;
    var timer = null;
    var detector = null;
    var busy = false;
    var starting = false;
    var preferredProject = new URLSearchParams(window.location.search).get('project') || '';
    var cameraKey = 'helpsite-camera-allowed';

    function setStatus(text, kind) {
        status.textContent = text || '';
        status.dataset.kind = kind || '';
    }

    function rememberCamera() {
        try { localStorage.setItem(cameraKey, '1'); } catch (error) {}
    }

    function cameraWasAllowed() {
        try { return localStorage.getItem(cameraKey) === '1'; } catch (error) { return false; }
    }

    function showTap(text) {
        tap.hidden = false;
        tap.textContent = text;
    }

    function hideTap() {
        tap.hidden = true;
    }

    function openTicket(raw) {
        var target = window.ticketTargetFromQr(raw, window.location.href);
        if (!target) {
            setStatus('Этот QR-код не открывает заявку.', 'error');
            return false;
        }
        if (!target.project && preferredProject) {
            target.href += '&project=' + encodeURIComponent(preferredProject);
        }
        stopCamera();
        window.location.href = target.href;
        return true;
    }

    function stopCamera() {
        busy = false;
        starting = false;
        if (timer) {
            clearTimeout(timer);
            timer = null;
        }
        if (stream) {
            stream.getTracks().forEach(function (track) { track.stop(); });
            stream = null;
        }
        video.srcObject = null;
    }

    function drawFrame() {
        var width = video.videoWidth;
        var height = video.videoHeight;
        if (!width || !height) return null;
        var maxSide = 720;
        var scale = Math.min(1, maxSide / Math.max(width, height));
        canvas.width = Math.max(1, Math.round(width * scale));
        canvas.height = Math.max(1, Math.round(height * scale));
        var context = canvas.getContext('2d', { willReadFrequently: true });
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        return context.getImageData(0, 0, canvas.width, canvas.height);
    }

    function decodeImage(imageData) {
        if (!imageData || typeof window.jsQR !== 'function') return '';
        var result = window.jsQR(imageData.data, imageData.width, imageData.height, { inversionAttempts: 'attemptBoth' });
        return result && result.data ? result.data : '';
    }

    async function readFrame() {
        if (!stream || busy) return;
        busy = true;
        try {
            if (detector) {
                var codes = await detector.detect(video);
                if (codes && codes[0] && codes[0].rawValue && openTicket(codes[0].rawValue)) return;
            }
            var imageData = drawFrame();
            var text = decodeImage(imageData);
            if (text && openTicket(text)) return;
        } catch (error) {
            detector = null;
        }
        busy = false;
        timer = setTimeout(readFrame, 180);
    }

    async function cameraPermission() {
        if (!navigator.permissions || !navigator.permissions.query) {
            return cameraWasAllowed() ? 'granted' : 'prompt';
        }
        try {
            var result = await navigator.permissions.query({ name: 'camera' });
            return result.state;
        } catch (error) {
            return cameraWasAllowed() ? 'granted' : 'prompt';
        }
    }

    async function startCamera(fromTap) {
        if (starting || stream) return;
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus('Этот браузер не даёт доступ к камере.', 'error');
            return;
        }
        starting = true;
        hideTap();
        setStatus('');
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }
            });
        } catch (error) {
            starting = false;
            stream = null;
            var denied = error && (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError');
            if (denied && !fromTap) {
                showTap('Нажмите, чтобы включить камеру');
                setStatus('');
                return;
            }
            setStatus(denied ? 'Доступ к камере не выдан.' : 'Камера недоступна.', 'error');
            if (denied) showTap('Нажмите, чтобы включить камеру');
            return;
        }
        rememberCamera();
        video.srcObject = stream;
        try {
            await video.play();
        } catch (error) {}
        if (window.BarcodeDetector) {
            try {
                detector = new window.BarcodeDetector({ formats: ['qr_code'] });
            } catch (error) {
                detector = null;
            }
        }
        starting = false;
        setStatus('');
        readFrame();
    }

    tap.addEventListener('click', function () {
        startCamera(true);
    });

    window.addEventListener('pagehide', stopCamera);
    window.addEventListener('pageshow', function () {
        if (!stream) bootCamera();
    });

    async function bootCamera() {
        var permission = await cameraPermission();
        if (permission === 'denied') {
            setStatus('Доступ к камере не выдан.', 'error');
            showTap('Нажмите, чтобы включить камеру');
            return;
        }
        if (permission === 'granted' || cameraWasAllowed()) {
            startCamera(false);
            return;
        }
        startCamera(false);
    }

    bootCamera();
})();
