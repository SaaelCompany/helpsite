(function () {
    var stage = document.getElementById('scanStage');
    var video = document.getElementById('scanVideo');
    var canvas = document.getElementById('scanCanvas');
    var status = document.getElementById('scanStatus');
    var tap = document.getElementById('scanTap');
    var stream = null;
    var timer = null;
    var detector = null;
    var busy = false;
    var starting = false;
    var gestureStart = false;
    var hintTimer = null;
    var preferredProject = new URLSearchParams(window.location.search).get('project') || '';
    var cameraKey = 'helpsite-camera-allowed';

    video.setAttribute('playsinline', '');
    video.setAttribute('webkit-playsinline', '');
    video.muted = true;
    video.autoplay = true;
    video.playsInline = true;

    function setStatus(text, kind) {
        status.textContent = text || '';
        status.dataset.kind = kind || '';
    }

    function rememberCamera() {
        try { localStorage.setItem(cameraKey, '1'); } catch (error) {}
    }

    function showTap(text) {
        tap.hidden = false;
        tap.textContent = text || 'Нажмите на экран, чтобы включить камеру';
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
        if (hintTimer) {
            clearTimeout(hintTimer);
            hintTimer = null;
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

    function requestStream() {
        var attempts = [
            { audio: false, video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } } },
            { audio: false, video: { facingMode: 'environment' } },
            { audio: false, video: true }
        ];
        function next(index) {
            return navigator.mediaDevices.getUserMedia(attempts[index]).catch(function (error) {
                var retry = error && (error.name === 'OverconstrainedError' || error.name === 'ConstraintNotSatisfiedError' || error.name === 'NotFoundError' || error.name === 'NotReadableError');
                if (retry && index + 1 < attempts.length) return next(index + 1);
                throw error;
            });
        }
        return next(0);
    }

    function cameraWasAllowed() {
        try { return localStorage.getItem(cameraKey) === '1'; } catch (error) { return false; }
    }

    function startCamera(fromGesture) {
        if (stream) return;
        if (starting && (!fromGesture || gestureStart)) return;
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus('Этот браузер не даёт доступ к камере.', 'error');
            showTap('Нажмите на экран, чтобы включить камеру');
            return;
        }
        starting = true;
        gestureStart = !!fromGesture;
        setStatus('');
        var request = requestStream();
        request.then(function (mediaStream) {
            if (stream) {
                mediaStream.getTracks().forEach(function (track) { track.stop(); });
                return;
            }
            stream = mediaStream;
            rememberCamera();
            video.srcObject = stream;
            var play = video.play();
            if (play && play.catch) play.catch(function () {});
            if (window.BarcodeDetector) {
                try {
                    detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                } catch (error) {
                    detector = null;
                }
            }
            starting = false;
            gestureStart = false;
            hideTap();
            setStatus('');
            readFrame();
        }).catch(function (error) {
            if (stream) return;
            starting = false;
            gestureStart = false;
            var denied = error && (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError' || error.name === 'SecurityError');
            if (!fromGesture) {
                showTap('Нажмите на экран, чтобы включить камеру');
                setStatus('');
                return;
            }
            setStatus(denied ? 'Доступ к камере не выдан.' : 'Камера недоступна.', 'error');
            showTap('Нажмите на экран, чтобы включить камеру');
        });
    }

    function onGesture(event) {
        if (stream) return;
        if (event.target && event.target.closest && event.target.closest('.back')) return;
        startCamera(true);
    }

    stage.addEventListener('click', onGesture);
    stage.addEventListener('touchend', onGesture);

    window.addEventListener('pagehide', stopCamera);
    window.addEventListener('pageshow', function (event) {
        if ((event.persisted || !stream) && cameraWasAllowed()) startCamera(false);
    });
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible' && !stream && cameraWasAllowed()) startCamera(false);
    });

    if (cameraWasAllowed()) {
        startCamera(false);
        hintTimer = setTimeout(function () {
            if (!stream) showTap('Нажмите на экран, чтобы включить камеру');
        }, 400);
    } else {
        showTap('Нажмите на экран, чтобы разрешить камеру');
    }
})();
