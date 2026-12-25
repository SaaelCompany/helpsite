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
$assets = searchAssets($query, 60, $projectKey);
$layout = loadCardLayout();
$siteUrl = publicSiteUrl();
adminHeader('Печать QR', 'print');
?>
<div class="card no-print">
    <form method="get" class="print-toolbar">
        <select name="project" style="max-width:240px;margin:0" onchange="this.form.submit()">
            <?php foreach ($projects as $item): ?>
                <option value="<?= h($item['key']) ?>" <?= $item['key'] === $projectKey ? 'selected' : '' ?>><?= h($item['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="search" name="q" value="<?= h($query) ?>" placeholder="Ключ, название, площадка, S/N" style="max-width:360px;margin:0">
        <button type="submit">Найти</button>
        <button type="button" onclick="window.print()">Печать</button>
    </form>
    <p class="muted">Отметьте оборудование и распечатайте наклейки. QR открывает заявку проекта «<?= h($project['name'] ?? $projectKey) ?>»: <?= h($siteUrl) ?>/index.html?project=<?= h($projectKey) ?>&amp;key=...</p>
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
    assets.forEach(function(asset) {
        const wrap = document.createElement('div');
        wrap.className = 'label-sheet';
        wrap.style.width = layout.width + 'mm';
        wrap.style.height = layout.height + 'mm';
        const sheet = document.createElement('div');
        sheet.className = 'sheet';
        sheet.style.boxShadow = 'none';
        HelpCard.renderSheet(sheet, layout, asset, {
            ticketUrl: siteUrl.replace(/\/$/, '') + '/index.html?project=' + encodeURIComponent(projectKey) + '&key=' + encodeURIComponent(asset.key)
        });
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
        list.appendChild(wrap);
    });
    if (!assets.length) {
        list.innerHTML = '<p class="muted">Ничего не найдено.</p>';
    }
</script>
<?php adminFooter(); ?>
