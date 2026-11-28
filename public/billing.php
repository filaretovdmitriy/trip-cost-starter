<?php
require __DIR__ . '/../lib/bootstrap.php';

$periods = db()->query("SELECT period FROM (
    SELECT substr(departure_date, 1, 7) AS period FROM trips
    UNION
    SELECT period FROM invoices
) ORDER BY period DESC")->fetchAll(PDO::FETCH_COLUMN);
$period = isset($_GET['period']) && is_string($_GET['period']) ? $_GET['period'] : '';
if (!in_array($period, $periods, true)) {
    $period = $periods ? $periods[0] : '';
}

page_header('Счета за месяц');
?>
<h1>Счета за месяц</h1>

<form class="filter" id="billing-filter">
    <label for="billing-period">Месяц:</label>
    <select id="billing-period" name="period">
        <?php foreach ($periods as $p): ?>
            <option value="<?= h($p) ?>"<?= $p === $period ? ' selected' : '' ?>><?= h($p) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit"<?= $periods ? '' : ' disabled' ?>>Показать</button>
</form>

<div id="billing-message" role="status" aria-live="polite"></div>

<section id="billing-preview" hidden>
    <h2 id="billing-table-title">Было / стало</h2>
    <table class="grid" id="billing-table">
        <thead>
        <tr>
            <th>Клиент</th>
            <th class="r">Сумма сейчас, ₽</th>
            <th class="r">Сумма по новому правилу, ₽</th>
            <th class="r">Разница, ₽</th>
        </tr>
        </thead>
        <tbody></tbody>
    </table>
    <p class="actions"><button type="button" id="billing-apply">Применить</button></p>
</section>

<script src="js/billing.js"></script>
<?php page_footer();
