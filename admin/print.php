<?php
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/admin_ui.php';
require_once dirname(__DIR__) . '/lib/card.php';
require_once dirname(__DIR__) . '/lib/catalog.php';
require_once dirname(__DIR__) . '/lib/store.php';
requireAdmin();

$projects = array_values(array_filter(loadProjects(), 'projectUsesQr'));
$projectKey = requestedProjectKey();
if (!projectUsesQr($projectKey) && $projects) {
    $projectKey = $projects[0]['key'];
}
$project = findProject($projectKey);
$query = trim((string)($_GET['q'] ?? ''));
$site = trim((string)($_GET['site'] ?? ''));
$sites = $project && projectUsesQr($project) ? catalogSites($projectKey) : [];
if ($site !== '' && !in_array($site, $sites, true)) {
    $site = '';
}
$assets = ($project && projectUsesQr($project)) ? searchAssets($query, 0, $projectKey, $site) : [];
$catalogCount = ($project && projectUsesQr($project)) ? count(loadCatalog($projectKey)['assets']) : 0;
$layout = loadCardLayout();
$siteUrl = publicSiteUrl();
adminHeader('Печать QR', 'print');
?>
<div class="card no-print">
    <?php if (!$projects): ?>
        <p>QR-коды сейчас не включены ни в одном проекте. Включите их в карточке нужного проекта.</p>
        <p style="margin-top:12px"><a class="btn" href="projects.php">Открыть проекты</a></p>
    <?php else: ?>
    <form method="get" class="print-toolbar">
        <select name="project" style="max-width:320px;margin:0" onchange="this.form.submit()">
            <?php foreach ($projects as $item): ?>
                <?php $itemCount = count(loadCatalog($item['key'])['assets']); ?>
                <option value="<?= h($item['key']) ?>" <?= $item['key'] === $projectKey ? 'selected' : '' ?>><?= h($item['name']) ?> · <?= (int)$itemCount ?> QR</option>
            <?php endforeach; ?>
        </select>
        <select name="site" style="max-width:320px;margin:0" onchange="this.form.submit()">
            <option value="">Все площадки</option>
            <?php foreach ($sites as $item): ?>
                <option value="<?= h($item) ?>" <?= $item === $site ? 'selected' : '' ?>><?= h($item) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="search" name="q" value="<?= h($query) ?>" placeholder="Ключ, название, площадка, S/N" style="max-width:280px;margin:0">
        <button type="submit">Найти</button>
        <button type="button" id="printBtn">Печать выбранных</button>
    </form>
    <p class="muted">Найдено <strong><?= count($assets) ?></strong> из <strong><?= (int)$catalogCount ?></strong> в проекте «<?= h($project['name'] ?? $projectKey) ?>». Отметьте только те QR, которые нужно напечатать. Сейчас выбрано: <strong id="selectedCount">0</strong>.</p>
    <?php if ($catalogCount === 0): ?>
        <p style="margin-top:10px">Справочник проекта пуст. <a href="catalog.php?project=<?= h(urlencode($projectKey)) ?>">Загрузите Excel или добавьте оборудование вручную</a>.</p>
    <?php endif; ?>
    <div class="card-actions" style="margin-top:12px">
        <button type="button" class="btn-secondary" id="selectFoundBtn">Отметить найденные</button>
        <button type="button" class="btn-secondary" id="selectNoneBtn">Снять все</button>
    </div>
    <div class="qr-pick" id="qrPick"></div>
    <?php endif; ?>
</div>
<div class="card">
    <div class="labels" id="labelList"></div>
</div>
<script src="../js/qr-code.js"></script>
<script src="../js/card-designer.js"></script>
<script>
    const layout = <?= json_encode($layout, JSON_UNESCAPED_UNICODE) ?>;
    const assets = <?= json_encode($assets, JSON_UNESCAPED_UNICODE) ?>;
    const siteUrl = <?= json_encode($siteUrl, JSON_UNESCAPED_UNICODE) ?>;
    const projectKey = <?= json_encode($projectKey, JSON_UNESCAPED_UNICODE) ?>;
    const list = document.getElementById('labelList');
    const pick = document.getElementById('qrPick');
    const selectedCount = document.getElementById('selectedCount');
    const selected = {};

    function siteLabel(asset) {
        return (asset.site || '').trim() || 'Без площадки';
    }

    function selectedAssets() {
        return assets.filter(function(asset) { return selected[asset.key]; });
    }

    function renderLabel(asset) {
        const wrap = document.createElement('div');
        wrap.className = 'label-sheet';
        wrap.style.width = layout.width + 'mm';
        wrap.style.height = layout.height + 'mm';
        const sheet = document.createElement('div');
        sheet.className = 'sheet';
        sheet.style.boxShadow = 'none';
        wrap.appendChild(sheet);
        HelpCard.renderSheet(sheet, layout, asset, {
            ticketUrl: siteUrl.replace(/\/$/, '') + '/form.html?project=' + encodeURIComponent(projectKey) + '&key=' + encodeURIComponent(asset.key),
            logoUrl: <?= json_encode(cardLogoUrl(true), JSON_UNESCAPED_UNICODE) ?>
        });
        return wrap;
    }

    function refreshPreview() {
        const chosen = selectedAssets();
        if (selectedCount) selectedCount.textContent = String(chosen.length);
        if (!list) return;
        list.innerHTML = '';
        if (!chosen.length) {
            list.innerHTML = '<p class="muted no-print">Отметьте нужные QR в списке выше. Печатаются только выбранные наклейки.</p>';
            return;
        }
        let currentSite = '';
        chosen.forEach(function(asset) {
            const site = siteLabel(asset);
            if (site !== currentSite) {
                currentSite = site;
                const heading = document.createElement('h2');
                heading.className = 'site-heading';
                heading.textContent = site;
                list.appendChild(heading);
            }
            list.appendChild(renderLabel(asset));
        });
    }

    if (pick) {
        if (!assets.length) {
            pick.innerHTML = '<p class="muted">Ничего не найдено.</p>';
        } else {
            let currentSite = '';
            assets.forEach(function(asset) {
                const site = siteLabel(asset);
                if (site !== currentSite) {
                    currentSite = site;
                    const heading = document.createElement('div');
                    heading.className = 'qr-pick-site';
                    const siteCheck = document.createElement('input');
                    siteCheck.type = 'checkbox';
                    siteCheck.addEventListener('change', function() {
                        assets.forEach(function(item) {
                            if (siteLabel(item) === site) selected[item.key] = siteCheck.checked;
                        });
                        pick.querySelectorAll('input[data-site]').forEach(function(input) {
                            if (input.dataset.site === site) input.checked = siteCheck.checked;
                        });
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
                check.dataset.site = site;
                check.addEventListener('change', function() {
                    selected[asset.key] = check.checked;
                    refreshPreview();
                });
                row.appendChild(check);
                row.appendChild(document.createTextNode(asset.key + ' · ' + (asset.name || 'Без названия')));
                pick.appendChild(row);
            });
        }
    }

    function setFound(checked) {
        assets.forEach(function(asset) { selected[asset.key] = checked; });
        if (pick) {
            pick.querySelectorAll('input[type=checkbox]').forEach(function(input) { input.checked = checked; });
        }
        refreshPreview();
    }
    const selectFoundBtn = document.getElementById('selectFoundBtn');
    const selectNoneBtn = document.getElementById('selectNoneBtn');
    const printBtn = document.getElementById('printBtn');
    if (selectFoundBtn) selectFoundBtn.addEventListener('click', function() { setFound(true); });
    if (selectNoneBtn) selectNoneBtn.addEventListener('click', function() { setFound(false); });
    if (printBtn) printBtn.addEventListener('click', function() {
        if (!selectedAssets().length) {
            alert('Отметьте хотя бы один QR для печати.');
            return;
        }
        window.print();
    });
    refreshPreview();
</script>
<?php adminFooter(); ?>
