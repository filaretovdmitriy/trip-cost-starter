<?php
require __DIR__ . '/../../lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    json_out(array('error' => 'Метод не поддерживается'), 405);
}

$raw_id = isset($_GET['trip_id']) ? $_GET['trip_id'] : null;
$trip_id = is_string($raw_id) ? filter_var($raw_id, FILTER_VALIDATE_INT, array(
    'options' => array('min_range' => 1),
)) : false;
if ($trip_id === false) {
    json_out(array('error' => 'Укажите корректный trip_id'), 400);
}

$st = db()->prepare('SELECT id, number, cost FROM trips WHERE id = ?');
$st->execute(array($trip_id));
$trip = $st->fetch();
if (!$trip) {
    json_out(array('error' => 'Рейс не найден'), 404);
}

try {
    $shares = calc_share($trip_id);
} catch (DomainException $e) {
    json_out(array('error' => $e->getMessage()), 422);
}

$clients = array();
$total_kopecks = 0;
foreach ($shares as $client_id => $share) {
    $clients[] = array(
        'client_id' => (int)$client_id,
        'name' => $share['name'],
        'cargo_count' => $share['cargo_count'],
        'weight_kg' => $share['weight_kg'],
        'volume_m3' => $share['volume_m3'],
        'share' => $share['share'],
        'amount' => $share['amount'],
    );
    $total_kopecks += $share['amount_kopecks'];
}

$cost_kopecks = getMoney($trip['cost']);
if ($total_kopecks !== $cost_kopecks) {
    json_out(array('error' => 'Сумма долей не совпадает со стоимостью рейса'), 500);
}

json_out(array(
    'trip_id' => (int)$trip['id'],
    'number' => $trip['number'],
    'cost' => putMoney($cost_kopecks),
    'clients_total' => putMoney($total_kopecks),
    'clients' => $clients,
));
