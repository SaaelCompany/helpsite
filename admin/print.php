<?php
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/admin_ui.php';
require_once dirname(__DIR__) . '/lib/card.php';
require_once dirname(__DIR__) . '/lib/catalog.php';
require_once dirname(__DIR__) . '/lib/store.php';
requireAdmin();

$projectKey = requestedProjectKey();
$project = findProject($projectKey);
$projects = loadProjects();
$query = trim((string)($_GET['q'] ?? ''));
$site = trim((string)($_GET['site'] ?? ''));
$sites = catalogSites($projectKey);
if ($site !== '' && !in_array($site, $sites, true)) {
    $site = '';
}
$assets = searchAssets($query, 0, $projectKey, $site);
$catalogCount = count(loadCatalog($projectKey)['assets']);
$layout = loadCardLayout();
$siteUrl = publicSiteUrl();
adminHeader('Печать QR', 'print');
?>
<div class="card no-print">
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
        <button type="button" onclick="window.print()">Печать</button>
    </form>
    <p class="muted">Показано <strong><?= count($assets) ?></strong> из <strong><?= (int)$catalogCount ?></strong> <?= ((int)$catalogCount % 10 === 1 && (int)$catalogCount % 100 !== 11) ? 'единицы' : 'единиц' ?> проекта «<?= h($project['name'] ?? $projectKey) ?>». Список отсортирован по площадке и ключу. QR открывает заявку этого проекта: <?= h($siteUrl) ?>/index.html?project=<?= h($projectKey) ?>&amp;key=...</p>
    <?php if ($catalogCount === 0): ?>
        <p style="margin-top:10px">У проекта «<?= h($project['name'] ?? $projectKey) ?>» пока нет QR: справочник пуст. <a href="catalog.php?project=<?= h(urlencode($projectKey)) ?>">Загрузите Excel или добавьте оборудование вручную</a>.</p>
    <?php endif; ?>
    <table style="margin-top:14px">
        <thead><tr><th>Проект</th><th>QR</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($projects as $item): ?>
            <?php $itemCount = count(loadCatalog($item['key'])['assets']); ?>
            <tr>
                <td><?= h($item['name']) ?></td>
                <td><?= $itemCount > 0 ? ((int)$itemCount . ' QR') : 'нет QR, справочник пуст' ?></td>
                <td><a href="print.php?project=<?= h(urlencode($item['key'])) ?>">Открыть печать</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="card-actions" style="margin-top:12px">
        <button type="button" class="btn-secondary" id="selectAllBtn">Отметить все</button>
        <button type="button" class="btn-secondary" id="selectNoneBtn">Снять все</button>
    </div>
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
    const wraps = [];

    function siteLabel(asset) {
        return (asset.site || '').trim() || 'Без площадки';
    }

    function renderLabel(wrap, asset) {
        if (wrap.dataset.ready === '1') return;
        const sheet = wrap.querySelector('.sheet');
        HelpCard.renderSheet(sheet, layout, asset, {
            ticketUrl: siteUrl.replace(/\/$/, '') + '/index.html?project=' + encodeURIComponent(projectKey) + '&key=' + encodeURIComponent(asset.key)
        });
        wrap.dataset.ready = '1';
    }

    let currentSite = '';
    assets.forEach(function(asset) {
        const site = siteLabel(asset);
        if (site !== currentSite) {
            currentSite = site;
            const heading = document.createElement('h2');
            heading.className = 'site-heading';
            heading.textContent = site;
            list.appendChild(heading);
        }
        const wrap = document.createElement('div');
        wrap.className = 'label-sheet';
        wrap.style.width = layout.width + 'mm';
        wrap.style.height = layout.height + 'mm';
        wrap.dataset.site = site;
        const sheet = document.createElement('div');
        sheet.className = 'sheet';
        sheet.style.boxShadow = 'none';
        wrap.appendChild(sheet);
        const check = document.createElement('input');
        check.type = 'checkbox';
        check.checked = true;
        check.className = 'no-print';
        check.style.width = 'auto';
        check.style.margin = '6px';
        check.addEventListener('change', function() {
            wrap.style.display = check.checked ? '' : 'none';
        });
        wrap.appendChild(check);
        wrap._asset = asset;
        wrap._check = check;
        list.appendChild(wrap);
        wraps.push(wrap);
    });

    if (!assets.length) {
        list.innerHTML = '<p class="muted">Ничего не найдено.</p>';
    } else if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    renderLabel(entry.target, entry.target._asset);
                    observer.unobserve(entry.target);
                }
            });
        }, { rootMargin: '400px' });
        wraps.forEach(function(wrap) { observer.observe(wrap); });
    } else {
        wraps.forEach(function(wrap) { renderLabel(wrap, wrap._asset); });
    }

    function setAll(checked) {
        wraps.forEach(function(wrap) {
            wrap._check.checked = checked;
            wrap.style.display = checked ? '' : 'none';
        });
    }
    document.getElementById('selectAllBtn').addEventListener('click', function() { setAll(true); });
    document.getElementById('selectNoneBtn').addEventListener('click', function() { setAll(false); });
    window.addEventListener('beforeprint', function() {
        wraps.forEach(function(wrap) {
            if (wrap._check.checked) renderLabel(wrap, wrap._asset);
        });
    });
</script>
<?php adminFooter(); ?>
