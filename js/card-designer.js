(function () {
    const FIELD_LABELS = {
        key: 'Ключ',
        name: 'Название',
        type: 'Тип',
        status: 'Статус',
        site: 'Площадка',
        branch: 'Филиал',
        room: 'Кабинет',
        model: 'Модель',
        vendor: 'Производитель',
        sn: 'S/N',
        inv: 'Инвентарный номер',
        mol: 'МОЛ'
    };

    const SAMPLE = {
        key: 'BZSO-10',
        name: 'Аппарат рентгенографический цифровой',
        type: 'ОЛД',
        status: 'В эксплуатации',
        site: 'Регионы / Усть-Лабинск / ОЛД',
        branch: 'Усть-Лабинск',
        room: '185 (комната управления)',
        model: 'Brivo XR575',
        vendor: 'GE',
        sn: 'W1SS2400014',
        inv: '',
        mol: ''
    };

    function mm(value) {
        return value + 'mm';
    }

    function fieldText(asset, element, placeholders) {
        if (element.kind === 'text') return element.text || '';
        if (element.kind === 'qr') return '';
        const value = asset && asset[element.token] ? String(asset[element.token]) : '';
        if (value) return value;
        return placeholders ? (FIELD_LABELS[element.token] || '') : '';
    }

    function qrSvg(text) {
        if (window.AssetTreeQr && typeof window.AssetTreeQr.svg === 'function') {
            return window.AssetTreeQr.svg(text) || '';
        }
        return '';
    }

    window.HelpCard = {
        FIELD_LABELS: FIELD_LABELS,
        SAMPLE: SAMPLE,
        renderSheet: function (sheet, layout, asset, options) {
            const opts = options || {};
            sheet.innerHTML = '';
            sheet.style.width = mm(layout.width);
            sheet.style.height = mm(layout.height);
            sheet.style.background = layout.background || '#ffffff';
            (layout.elements || []).forEach(function (element) {
                const item = document.createElement('div');
                item.className = 'sheet-item' + (opts.selectedId === element.id ? ' selected' : '');
                item.dataset.id = element.id;
                item.style.left = mm(element.x);
                item.style.top = mm(element.y);
                item.style.width = mm(element.w);
                item.style.height = mm(element.h);
                item.style.color = element.color || '#0f172a';
                item.style.fontSize = (element.fontSize || 8) + 'pt';
                item.style.fontWeight = element.bold ? '700' : '500';
                item.style.textAlign = element.align || 'left';
                item.style.lineHeight = '1.2';
                if (element.kind === 'qr') {
                    const url = (opts.ticketUrl || ('form.html?key=' + ((asset && asset.key) || SAMPLE.key)));
                    item.innerHTML = qrSvg(url);
                    const svg = item.querySelector('svg');
                    if (svg) {
                        svg.style.width = '100%';
                        svg.style.height = '100%';
                    }
                } else if (element.kind === 'logo') {
                    if (opts.logoUrl) {
                        const image = document.createElement('img');
                        image.src = opts.logoUrl;
                        image.alt = '';
                        image.style.width = '100%';
                        image.style.height = '100%';
                        image.style.objectFit = 'contain';
                        item.appendChild(image);
                    } else if (opts.placeholders) {
                        item.textContent = 'Логотип';
                    }
                } else {
                    item.textContent = fieldText(asset, element, !!opts.placeholders);
                }
                if (opts.editable) {
                    const handle = document.createElement('span');
                    handle.className = 'handle';
                    item.appendChild(handle);
                }
                sheet.appendChild(item);
            });
        }
    };

    const root = document.getElementById('cardDesigner');
    if (!root) return;

    const csrf = root.dataset.csrf;
    const sheet = document.getElementById('cardSheet');
    const status = document.getElementById('cardStatus');
    let layout = JSON.parse(root.dataset.layout);
    let selectedId = layout.elements[0] ? layout.elements[0].id : '';
    let drag = null;

    const modeSelect = document.getElementById('modeSelect');
    const addKind = document.getElementById('addKind');
    const widthRange = document.getElementById('widthRange');
    const heightRange = document.getElementById('heightRange');
    const propKind = document.getElementById('propKind');
    const propToken = document.getElementById('propToken');
    const propAlign = document.getElementById('propAlign');
    const propBold = document.getElementById('propBold');
    const propText = document.getElementById('propText');
    const propColor = document.getElementById('propColor');
    const propX = document.getElementById('propX');
    const propY = document.getElementById('propY');
    const propW = document.getElementById('propW');
    const propH = document.getElementById('propH');
    const propFont = document.getElementById('propFont');

    function selected() {
        return layout.elements.find(function (element) { return element.id === selectedId; }) || null;
    }

    function setRangeLabel(input) {
        const label = document.querySelector('[data-for="' + input.id + '"]');
        if (label) label.textContent = input.value;
    }

    function fillProps() {
        const element = selected();
        const disabled = !element || modeSelect.value !== 'edit';
        [propKind, propToken, propAlign, propBold, propText, propColor, propX, propY, propW, propH, propFont].forEach(function (input) {
            input.disabled = disabled;
        });
        if (!element) return;
        propKind.value = element.kind;
        propToken.value = element.token || 'name';
        propAlign.value = element.align || 'left';
        propBold.value = element.bold ? '1' : '0';
        propText.value = element.text || '';
        propColor.value = element.color || '#0f172a';
        propX.value = element.x;
        propY.value = element.y;
        propW.value = element.w;
        propH.value = element.h;
        propFont.value = element.fontSize;
        [propX, propY, propW, propH, propFont, widthRange, heightRange].forEach(setRangeLabel);
        document.getElementById('textRow').style.display = element.kind === 'text' ? 'block' : 'none';
        document.getElementById('tokenRow').style.display = element.kind === 'field' ? 'block' : 'none';
    }

    function draw() {
        const preview = modeSelect.value === 'preview';
        window.HelpCard.renderSheet(sheet, layout, SAMPLE, {
            editable: !preview,
            selectedId: preview ? '' : selectedId,
            placeholders: true,
            ticketUrl: 'form.html?project=' + encodeURIComponent(root.dataset.project || '') + '&key=' + SAMPLE.key,
            logoUrl: root.dataset.logo || ''
        });
        widthRange.value = layout.width;
        heightRange.value = layout.height;
        setRangeLabel(widthRange);
        setRangeLabel(heightRange);
        fillProps();
        root.classList.toggle('is-preview', preview);
    }

    function bindRange(input, apply) {
        input.addEventListener('input', function () {
            setRangeLabel(input);
            apply(Number(input.value));
            draw();
        });
    }

    modeSelect.addEventListener('change', draw);
    document.getElementById('addBlock').addEventListener('click', function () {
        const kind = addKind.value;
        const id = 'el' + Date.now();
        layout.elements.push({
            id: id,
            kind: kind,
            token: kind === 'qr' ? 'asset' : 'name',
            text: kind === 'text' ? 'Текст' : '',
            x: kind === 'logo' ? 4 : 6,
            y: kind === 'logo' ? 36 : 6,
            w: kind === 'qr' ? 24 : (kind === 'logo' ? 22 : 36),
            h: kind === 'qr' ? 24 : (kind === 'logo' ? 14 : 8),
            fontSize: 8,
            color: '#0f172a',
            align: 'left',
            bold: false
        });
        selectedId = id;
        draw();
    });
    document.getElementById('deleteBlock').addEventListener('click', function () {
        layout.elements = layout.elements.filter(function (element) { return element.id !== selectedId; });
        selectedId = layout.elements[0] ? layout.elements[0].id : '';
        draw();
    });
    document.getElementById('saveCard').addEventListener('click', async function () {
        status.textContent = 'Сохранение...';
        const response = await fetch('api.php?action=card', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
            body: JSON.stringify(layout)
        });
        const result = await response.json();
        status.textContent = result.success ? 'Макет сохранён.' : (result.message || 'Ошибка сохранения.');
        if (result.layout) layout = result.layout;
        draw();
    });

    bindRange(widthRange, function (value) { layout.width = value; });
    bindRange(heightRange, function (value) { layout.height = value; });
    bindRange(propX, function (value) { const element = selected(); if (element) element.x = value; });
    bindRange(propY, function (value) { const element = selected(); if (element) element.y = value; });
    bindRange(propW, function (value) { const element = selected(); if (element) element.w = value; });
    bindRange(propH, function (value) { const element = selected(); if (element) element.h = value; });
    bindRange(propFont, function (value) { const element = selected(); if (element) element.fontSize = value; });

    propKind.addEventListener('change', function () {
        const element = selected();
        if (!element) return;
        element.kind = propKind.value;
        if (element.kind === 'qr') element.token = 'asset';
        if (element.kind === 'logo') element.token = 'logo';
        if (element.kind === 'field' && !element.token) element.token = 'name';
        draw();
    });
    propToken.addEventListener('change', function () { const element = selected(); if (element) { element.token = propToken.value; draw(); } });
    propAlign.addEventListener('change', function () { const element = selected(); if (element) { element.align = propAlign.value; draw(); } });
    propBold.addEventListener('change', function () { const element = selected(); if (element) { element.bold = propBold.value === '1'; draw(); } });
    propText.addEventListener('input', function () { const element = selected(); if (element) { element.text = propText.value; draw(); } });
    propColor.addEventListener('input', function () { const element = selected(); if (element) { element.color = propColor.value; draw(); } });

    sheet.addEventListener('mousedown', function (event) {
        if (modeSelect.value !== 'edit') return;
        const item = event.target.closest('.sheet-item');
        if (!item) return;
        selectedId = item.dataset.id;
        const element = selected();
        if (!element) return;
        const rect = sheet.getBoundingClientRect();
        const scaleX = layout.width / rect.width;
        const scaleY = layout.height / rect.height;
        drag = {
            id: element.id,
            resize: event.target.classList.contains('handle'),
            startX: event.clientX,
            startY: event.clientY,
            origX: element.x,
            origY: element.y,
            origW: element.w,
            origH: element.h,
            scaleX: scaleX,
            scaleY: scaleY
        };
        draw();
        event.preventDefault();
    });

    window.addEventListener('mousemove', function (event) {
        if (!drag) return;
        const element = layout.elements.find(function (item) { return item.id === drag.id; });
        if (!element) return;
        const dx = (event.clientX - drag.startX) * drag.scaleX;
        const dy = (event.clientY - drag.startY) * drag.scaleY;
        if (drag.resize) {
            element.w = Math.max(4, drag.origW + dx);
            element.h = Math.max(4, drag.origH + dy);
        } else {
            element.x = Math.max(0, drag.origX + dx);
            element.y = Math.max(0, drag.origY + dy);
        }
        draw();
    });
    window.addEventListener('mouseup', function () { drag = null; });

    const logoForm = document.getElementById('logoForm');
    const logoPreview = document.getElementById('logoPreview');
    function showLogo(url) {
        root.dataset.logo = url || '';
        if (!logoPreview) return;
        logoPreview.innerHTML = url ? '<img src="' + url + '?t=' + Date.now() + '" alt="">' : 'Логотип ещё не загружен.';
        draw();
    }
    if (logoForm) {
        logoForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            const data = new FormData(logoForm);
            const response = await fetch('api.php?action=logo', {
                method: 'POST',
                headers: { 'X-CSRF-Token': csrf },
                body: data
            });
            const result = await response.json();
            status.textContent = result.success ? 'Логотип сохранён.' : (result.message || 'Не удалось сохранить логотип.');
            if (result.success) showLogo(result.logo || '');
        });
    }
    const clearLogo = document.getElementById('clearLogo');
    if (clearLogo) {
        clearLogo.addEventListener('click', async function () {
            const data = new FormData();
            data.append('csrf', csrf);
            data.append('clear', '1');
            const response = await fetch('api.php?action=logo', {
                method: 'POST',
                headers: { 'X-CSRF-Token': csrf },
                body: data
            });
            const result = await response.json();
            status.textContent = result.success ? 'Логотип убран.' : (result.message || 'Не удалось убрать логотип.');
            if (result.success) showLogo('');
        });
    }

    draw();
})();
