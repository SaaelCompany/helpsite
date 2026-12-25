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
    <form method="get" class="print-toolbar" id="printFilter">
        <select name="project" style="max-width:320px;margin:0" onchange="this.form.submit()">
            <?php foreach ($projects as $item): ?>
                <?php $itemCount = count(loadCatalog($item['key'])['assets']); ?>
                <option value="<?= h($item['key']) ?>" <?= $item['key'] === $projectKey ? 'selected' : '' ?>><?= h($item['name']) ?> · <?= (int)$itemCount ?> QR</option>
            <?php endforeach; ?>
        </select>
        <select name="site" id="siteFilter" style="max-width:320px;margin:0" onchange="this.form.submit()">
            <option value="">Все площадки</option>
            <?php foreach ($sites as $item): ?>
                <option value="<?= h($item) ?>" <?= $item === $site ? 'selected' : '' ?>><?= h($item) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="search" name="q" id="queryFilter" value="<?= h($query) ?>" placeholder="Ключ, название, площадка, S/N" style="max-width:280px;margin:0">
        <button type="submit">Найти</button>
        <button type="button" id="printBtn">Печать выбранных</button>
    </form>
    <p class="muted">Найдено <strong id="foundCount">0</strong> из <strong><?= (int)$catalogCount ?></strong> в проекте «<?= h($project['name'] ?? $projectKey) ?>». Показаны <strong id="pageRange">0</strong>. Отметьте только те QR, которые нужно напечатать. Сейчас выбрано: <strong id="selectedCount">0</strong>.</p>
    <?php if ($catalogCount === 0): ?>
        <p style="margin-top:10px">Справочник проекта пуст. <a href="catalog.php?project=<?= h(urlencode($projectKey)) ?>">Загрузите Excel или добавьте оборудование вручную</a>.</p>
    <?php endif; ?>
    <div class="card-actions" style="margin-top:12px">
        <button type="button" class="btn-secondary" id="selectFoundBtn">Отметить найденные</button>
        <button type="button" class="btn-secondary" id="selectNoneBtn">Снять все</button>
    </div>
    <div class="qr-pick" id="qrPick"><p class="muted">Загружаем список QR...</p></div>
    <div class="print-pager">
        <button type="button" class="btn-secondary" id="prevPageBtn">Назад</button>
        <span class="muted" id="pageLabel">Страница 1</span>
        <button type="button" class="btn-secondary" id="nextPageBtn">Дальше</button>
    </div>
    <p class="muted" id="printStatus" style="margin-top:10px"></p>
    <?php endif; ?>
</div>
<div class="card">
    <div class="labels" id="labelList"></div>
</div>
<script src="../js/qr-code.js"></script>
<script src="../js/card-designer.js"></script>
<script>
    window.HelpPrint = {
        csrf: <?= json_encode(csrfToken(), JSON_UNESCAPED_UNICODE) ?>,
        layout: <?= json_encode($layout, JSON_UNESCAPED_UNICODE) ?>,
        siteUrl: <?= json_encode($siteUrl, JSON_UNESCAPED_UNICODE) ?>,
        projectKey: <?= json_encode($projectKey, JSON_UNESCAPED_UNICODE) ?>,
        query: <?= json_encode($query, JSON_UNESCAPED_UNICODE) ?>,
        site: <?= json_encode($site, JSON_UNESCAPED_UNICODE) ?>,
        logoUrl: <?= json_encode(cardLogoUrl(true), JSON_UNESCAPED_UNICODE) ?>,
        enabled: <?= $projects ? 'true' : 'false' ?>
    };
</script>
<script src="../js/print.js"></script>
<?php adminFooter(); ?>
