<?php
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/admin_ui.php';
require_once dirname(__DIR__) . '/lib/card.php';
require_once dirname(__DIR__) . '/lib/projects.php';
requireAdmin();

$layout = loadCardLayout();
$previewProject = defaultProjectKey();
$logoUrl = cardLogoUrl(true);
adminHeader('Печатная карточка', 'card');
?>
<div class="card">
    <p class="muted">Соберите наклейку: блоки двигаются и меняют размер на листе. Вид, тип блока и поле выбираются списками, размеры — ползунками. Логотип загружается отдельно и ставится на карточку блоком «Логотип».</p>
    <form id="logoForm" class="logo-form" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <label for="cardLogo">Логотип для печатной карточки</label>
        <input id="cardLogo" name="logo" type="file" accept=".png,.jpg,.jpeg,.webp,.ico,image/png,image/jpeg,image/webp,image/x-icon">
        <div class="card-actions">
            <button type="submit">Загрузить логотип</button>
            <button type="button" class="btn-secondary" id="clearLogo">Убрать логотип</button>
        </div>
        <div id="logoPreview" class="logo-preview"><?php if ($logoUrl): ?><img src="<?= h($logoUrl) ?>" alt=""><?php else: ?>Логотип ещё не загружен.<?php endif; ?></div>
    </form>
</div>
<div id="cardDesigner" class="designer" data-csrf="<?= h(csrfToken()) ?>" data-project="<?= h($previewProject) ?>" data-logo="<?= h($logoUrl) ?>" data-layout="<?= h(json_encode($layout, JSON_UNESCAPED_UNICODE)) ?>">
    <div>
        <div class="card">
            <div class="grid">
                <div>
                    <label for="modeSelect">Режим</label>
                    <select id="modeSelect">
                        <option value="edit">Правка</option>
                        <option value="preview">Просмотр</option>
                    </select>
                </div>
                <div>
                    <label for="widthRange">Ширина листа, мм <span class="range-value" data-for="widthRange"></span></label>
                    <input id="widthRange" type="range" min="40" max="120" step="1">
                </div>
                <div>
                    <label for="heightRange">Высота листа, мм <span class="range-value" data-for="heightRange"></span></label>
                    <input id="heightRange" type="range" min="25" max="90" step="1">
                </div>
            </div>
            <div class="grid">
                <div>
                    <label for="addKind">Новый блок</label>
                    <select id="addKind">
                        <option value="field">Поле оборудования</option>
                        <option value="text">Текст</option>
                        <option value="qr">QR-код</option>
                        <option value="logo">Логотип</option>
                    </select>
                </div>
                <div class="card-actions">
                    <button type="button" id="addBlock">Добавить</button>
                    <button type="button" class="btn-secondary" id="deleteBlock">Удалить выбранный</button>
                    <button type="button" id="saveCard">Сохранить</button>
                </div>
            </div>
            <div id="cardStatus" class="muted"></div>
        </div>
        <div class="canvas-wrap">
            <div id="cardSheet" class="sheet"></div>
        </div>
    </div>
    <div class="card props">
        <label for="propKind">Тип блока</label>
        <select id="propKind">
            <option value="field">Поле оборудования</option>
            <option value="text">Текст</option>
            <option value="qr">QR-код</option>
            <option value="logo">Логотип</option>
        </select>
        <div id="tokenRow">
            <label for="propToken">Поле</label>
            <select id="propToken">
                <option value="key">Ключ</option>
                <option value="name">Название</option>
                <option value="type">Тип</option>
                <option value="status">Статус</option>
                <option value="site">Площадка</option>
                <option value="branch">Филиал</option>
                <option value="room">Кабинет</option>
                <option value="model">Модель</option>
                <option value="vendor">Производитель</option>
                <option value="sn">S/N</option>
                <option value="inv">Инвентарный номер</option>
                <option value="mol">МОЛ</option>
            </select>
        </div>
        <div id="textRow">
            <label for="propText">Текст</label>
            <input id="propText" type="text">
        </div>
        <label for="propAlign">Выравнивание</label>
        <select id="propAlign">
            <option value="left">Слева</option>
            <option value="center">По центру</option>
            <option value="right">Справа</option>
        </select>
        <label for="propBold">Начертание</label>
        <select id="propBold">
            <option value="0">Обычный</option>
            <option value="1">Жирный</option>
        </select>
        <label for="propColor">Цвет</label>
        <input id="propColor" type="color">
        <label for="propX">Слева, мм <span class="range-value" data-for="propX"></span></label>
        <input id="propX" type="range" min="0" max="120" step="0.5">
        <label for="propY">Сверху, мм <span class="range-value" data-for="propY"></span></label>
        <input id="propY" type="range" min="0" max="90" step="0.5">
        <label for="propW">Ширина, мм <span class="range-value" data-for="propW"></span></label>
        <input id="propW" type="range" min="4" max="120" step="0.5">
        <label for="propH">Высота, мм <span class="range-value" data-for="propH"></span></label>
        <input id="propH" type="range" min="4" max="90" step="0.5">
        <label for="propFont">Шрифт, pt <span class="range-value" data-for="propFont"></span></label>
        <input id="propFont" type="range" min="5" max="22" step="0.5">
    </div>
</div>
<script src="../js/qr-code.js"></script>
<script src="../js/card-designer.js"></script>
<?php adminFooter(); ?>
