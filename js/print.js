(function () {
    const config = window.HelpPrint || {};
    if (!config.enabled) return;

    const list = document.getElementById('labelList');
    const pick = document.getElementById('qrPick');
    const selectedCount = document.getElementById('selectedCount');
    const foundCount = document.getElementById('foundCount');
    const pageRange = document.getElementById('pageRange');
    const pageLabel = document.getElementById('pageLabel');
    const printStatus = document.getElementById('printStatus');
    const selected = {};
    let page = 1;
    let pages = 1;
    let pageAssets = [];
    let previewToken = 0;

    function siteLabel(asset) {
        return (asset.site || '').trim() || 'Без площадки';
    }

    function selectedKeys() {
        return Object.keys(selected).filter(function (key) { return selected[key]; });
    }

    function setStatus(text) {
        if (printStatus) printStatus.textContent = text || '';
    }

    function renderLabel(asset) {
        const slot = document.createElement('div');
        slot.className = 'label-slot';
        slot.style.setProperty('--label-w', config.layout.width + 'mm');
        slot.style.setProperty('--label-h', config.layout.height + 'mm');
        const wrap = document.createElement('div');
        wrap.className = 'label-sheet';
        wrap.style.width = config.layout.width + 'mm';
        wrap.style.height = config.layout.height + 'mm';
        const sheet = document.createElement('div');
        sheet.className = 'sheet';
        sheet.style.boxShadow = 'none';
        wrap.appendChild(sheet);
        HelpCard.renderSheet(sheet, config.layout, asset, {
            ticketUrl: config.siteUrl.replace(/\/$/, '') + '/form.html?project=' + encodeURIComponent(config.projectKey) + '&key=' + encodeURIComponent(asset.key),
            logoUrl: config.logoUrl || ''
        });
        slot.appendChild(wrap);
        return slot;
    }

    async function fetchJson(url, options) {
        const response = await fetch(url, options || {});
        return response.json();
    }

    async function loadPage() {
        if (!pick) return;
        pick.innerHTML = '<p class="muted">Загружаем список QR...</p>';
        const params = new URLSearchParams({
            action: 'printList',
            project: config.projectKey,
            q: config.query || '',
            site: config.site || '',
            page: String(page)
        });
        try {
            const result = await fetchJson('api.php?' + params.toString());
            if (!result.success) {
                pick.innerHTML = '<p class="muted">' + (result.message || 'Не удалось загрузить QR.') + '</p>';
                return;
            }
            page = result.page || 1;
            pages = result.pages || 1;
            pageAssets = result.assets || [];
            if (foundCount) foundCount.textContent = String(result.total || 0);
            if (pageRange) pageRange.textContent = (result.from || 0) + '–' + (result.to || 0) + ' из ' + (result.total || 0);
            if (pageLabel) pageLabel.textContent = 'Страница ' + page + ' из ' + pages;
            renderPicker();
        } catch (error) {
            pick.innerHTML = '<p class="muted">Не удалось загрузить QR. Обновите страницу.</p>';
        }
    }

    function renderPicker() {
        if (!pick) return;
        if (!pageAssets.length) {
            pick.innerHTML = '<p class="muted">Ничего не найдено.</p>';
            return;
        }
        pick.innerHTML = '';
        const head = document.createElement('div');
        head.className = 'qr-pick-head';
        ['', 'QR', 'Ключ', 'Название', 'Тип', 'Площадка', 'Кабинет', 'S/N'].forEach(function (title) {
            const cell = document.createElement('span');
            cell.textContent = title;
            head.appendChild(cell);
        });
        pick.appendChild(head);
        let currentSite = '';
        pageAssets.forEach(function (asset) {
            const site = siteLabel(asset);
            if (site !== currentSite) {
                currentSite = site;
                const heading = document.createElement('div');
                heading.className = 'qr-pick-site';
                const siteCheck = document.createElement('input');
                siteCheck.type = 'checkbox';
                const siteKeys = pageAssets.filter(function (item) { return siteLabel(item) === site; });
                siteCheck.checked = siteKeys.length > 0 && siteKeys.every(function (item) { return selected[item.key]; });
                siteCheck.addEventListener('change', function () {
                    siteKeys.forEach(function (item) { selected[item.key] = siteCheck.checked; });
                    renderPicker();
                    refreshPreview();
                });
                heading.appendChild(siteCheck);
                heading.appendChild(document.createTextNode(site));
                pick.appendChild(heading);
            }
            const row = document.createElement('label');
            row.className = 'qr-pick-row';
            const check = document.createElement('input');
            check.type = 'checkbox';
            check.checked = !!selected[asset.key];
            check.addEventListener('change', function () {
                selected[asset.key] = check.checked;
                refreshPreview();
            });
            const thumb = document.createElement('span');
            thumb.className = 'qr-pick-thumb';
            const ticketUrl = config.siteUrl.replace(/\/$/, '') + '/form.html?project=' + encodeURIComponent(config.projectKey) + '&key=' + encodeURIComponent(asset.key);
            thumb.innerHTML = (window.AssetTreeQr && AssetTreeQr.svg(ticketUrl)) || '';
            row.appendChild(check);
            row.appendChild(thumb);
            [
                [asset.key, ''],
                [asset.name || 'Без названия', ''],
                [asset.type || '—', 'qr-extra'],
                [site, 'qr-extra'],
                [asset.room || '—', 'qr-extra'],
                [asset.sn || '—', 'qr-extra']
            ].forEach(function (item) {
                const cell = document.createElement('span');
                cell.textContent = item[0];
                if (item[1]) cell.className = item[1];
                row.appendChild(cell);
            });
            pick.appendChild(row);
        });
    }

    async function loadSelectedAssets(keys) {
        const assets = [];
        for (let index = 0; index < keys.length; index += 200) {
            const chunk = keys.slice(index, index + 200);
            const result = await fetchJson('api.php?action=printAssets', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': config.csrf
                },
                body: JSON.stringify({ project: config.projectKey, keys: chunk })
            });
            if (result.success && result.assets) {
                assets.push.apply(assets, result.assets);
            }
        }
        return assets;
    }

    async function renderLabels(keys, previewOnly) {
        const token = ++previewToken;
        if (selectedCount) selectedCount.textContent = String(keys.length);
        if (!list) return [];
        list.innerHTML = '';
        if (!keys.length) {
            list.innerHTML = '<p class="muted no-print">Отметьте нужные QR в списке выше. Печатаются только выбранные наклейки.</p>';
            setStatus('');
            return [];
        }
        const previewKeys = previewOnly ? keys.slice(0, 24) : keys;
        setStatus(previewOnly && keys.length > previewKeys.length
            ? 'В предпросмотре первые ' + previewKeys.length + ' из ' + keys.length + '. На печать уйдут все выбранные.'
            : 'Готовим наклейки...');
        const assets = await loadSelectedAssets(previewKeys);
        if (token !== previewToken) return [];
        let currentSite = '';
        for (let index = 0; index < assets.length; index++) {
            const asset = assets[index];
            const site = siteLabel(asset);
            if (site !== currentSite) {
                currentSite = site;
                const heading = document.createElement('h2');
                heading.className = 'site-heading';
                heading.textContent = site;
                list.appendChild(heading);
            }
            list.appendChild(renderLabel(asset));
            if (index % 8 === 7) {
                await new Promise(function (resolve) { setTimeout(resolve, 0); });
                if (token !== previewToken) return [];
            }
        }
        if (previewOnly && keys.length > previewKeys.length) {
            setStatus('В предпросмотре первые ' + previewKeys.length + ' из ' + keys.length + '. На печать уйдут все выбранные.');
        } else {
            setStatus('');
        }
        return assets;
    }

    function refreshPreview() {
        renderLabels(selectedKeys(), true);
    }

    async function selectFound() {
        setStatus('Отмечаем найденные QR...');
        const params = new URLSearchParams({
            action: 'printKeys',
            project: config.projectKey,
            q: config.query || '',
            site: config.site || ''
        });
        const result = await fetchJson('api.php?' + params.toString());
        (result.keys || []).forEach(function (key) { selected[key] = true; });
        renderPicker();
        refreshPreview();
    }

    function clearSelected() {
        Object.keys(selected).forEach(function (key) { selected[key] = false; });
        renderPicker();
        refreshPreview();
    }

    const selectFoundBtn = document.getElementById('selectFoundBtn');
    const selectNoneBtn = document.getElementById('selectNoneBtn');
    const printBtn = document.getElementById('printBtn');
    const prevPageBtn = document.getElementById('prevPageBtn');
    const nextPageBtn = document.getElementById('nextPageBtn');
    const filterForm = document.getElementById('printFilter');
    if (selectFoundBtn) selectFoundBtn.addEventListener('click', selectFound);
    if (selectNoneBtn) selectNoneBtn.addEventListener('click', clearSelected);
    if (prevPageBtn) prevPageBtn.addEventListener('click', function () {
        if (page > 1) {
            page -= 1;
            loadPage();
        }
    });
    if (nextPageBtn) nextPageBtn.addEventListener('click', function () {
        if (page < pages) {
            page += 1;
            loadPage();
        }
    });
    if (filterForm) {
        filterForm.addEventListener('submit', function () {
            const siteFilter = document.getElementById('siteFilter');
            const queryFilter = document.getElementById('queryFilter');
            if (siteFilter) config.site = siteFilter.value;
            if (queryFilter) config.query = queryFilter.value;
        });
    }
    if (printBtn) printBtn.addEventListener('click', async function () {
        const keys = selectedKeys();
        if (!keys.length) {
            alert('Отметьте хотя бы один QR для печати.');
            return;
        }
        printBtn.disabled = true;
        await renderLabels(keys, false);
        printBtn.disabled = false;
        window.print();
        refreshPreview();
    });

    refreshPreview();
    loadPage();
})();
