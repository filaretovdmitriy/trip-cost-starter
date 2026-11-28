<?php
require __DIR__ . '/../../lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    json_out(array('error' => 'Метод не поддерживается'), 405);
}

try {
    $plan = billing_plan_period(isset($_GET['period']) ? $_GET['period'] : null);
    json_out(billing_public_plan($plan));
} catch (InvalidArgumentException $e) {
    json_out(array('error' => $e->getMessage()), 400);
} catch (DomainException $e) {
    json_out(array('error' => $e->getMessage()), 409);
}
