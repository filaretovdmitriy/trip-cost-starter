<?php
require __DIR__ . '/../../lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    json_out(array('error' => 'Метод не поддерживается'), 405);
}

try {
    json_out(billing_apply_period(isset($_POST['period']) ? $_POST['period'] : null));
} catch (InvalidArgumentException $e) {
    json_out(array('error' => $e->getMessage()), 400);
} catch (DomainException $e) {
    json_out(array('error' => $e->getMessage()), 409);
}
