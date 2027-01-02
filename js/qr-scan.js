(function () {
    var video = document.getElementById('scanVideo');
    var canvas = document.getElementById('scanCanvas');
    var status = document.getElementById('scanStatus');
    var startBtn = document.getElementById('scanStart');
    var stopBtn = document.getElementById('scanStop');
    var fileInput = document.getElementById('scanFile');
    var manualForm = document.getElementById('manualForm');
    var manualKey = document.getElementById('manualKey');
    var stream = null;
    var timer = null;
    var detector = null;
    var busy = false;
    var preferredProject = new URLSearchParams(window.location.search).get('project') || '';

    function setStatus(text, kind) {
        status.textContent = text;
        status.dataset.kind = kind || '';
    }

    function openTicket(raw) {
        var target = window.ticketTargetFromQr(raw, window.location.href);
        if (!target) {
            setStatus('Этот QR-код не открывает заявку. Наведите камеру на наклейку оборудования.', 'error');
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
        if (timer) {
            clearTimeout(timer);
            timer = null;
        }
        if (stream) {
            stream.getTracks().forEach(function (track) { track.stop(); });
            stream = null;
        }
        video.srcObject = null;
        video.hidden = true;
        startBtn.hidden = false;
        stopBtn.hidden = true;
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

    async function startCamera() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus('Этот браузер не даёт доступ к камере. Выберите фото QR-кода или введите ключ.', 'error');
            return;
        }
        setStatus('Разрешите доступ к камере и наведите её на QR-код.', '');
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }
            });
        } catch (error) {
            setStatus('Камера недоступна. Можно выбрать фото QR-кода или ввести ключ вручную.', 'error');
            return;
        }
        video.srcObject = stream;
        video.hidden = false;
        startBtn.hidden = true;
        stopBtn.hidden = false;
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
        setStatus('Наведите камеру на QR-код наклейки.', '');
        readFrame();
    }

    function decodeFile(file) {
        if (!file) return;
        var image = new Image();
        var url = URL.createObjectURL(file);
        image.onload = function () {
            canvas.width = image.naturalWidth;
            canvas.height = image.naturalHeight;
            var context = canvas.getContext('2d', { willReadFrequently: true });
            context.drawImage(image, 0, 0);
            URL.revokeObjectURL(url);
            var text = decodeImage(context.getImageData(0, 0, canvas.width, canvas.height));
            if (!text || !openTicket(text)) {
                setStatus('На фото не найден QR-код заявки. Снимите наклейку ближе и ровнее.', 'error');
            }
        };
        image.onerror = function () {
            URL.revokeObjectURL(url);
            setStatus('Не удалось прочитать фото.', 'error');
        };
        image.src = url;
    }

    startBtn.addEventListener('click', startCamera);
    stopBtn.addEventListener('click', function () {
        stopCamera();
        setStatus('Сканирование остановлено.', '');
    });
    fileInput.addEventListener('change', function () {
        decodeFile(fileInput.files && fileInput.files[0]);
        fileInput.value = '';
    });
    manualForm.addEventListener('submit', function (event) {
        event.preventDefault();
        if (!openTicket(manualKey.value)) {
            setStatus('Введите ключ с наклейки, например BZSO-10.', 'error');
        }
    });
    window.addEventListener('pagehide', stopCamera);
})();
