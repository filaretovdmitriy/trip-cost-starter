<?php
// Legacy form action: send users to the preview page without changing invoices.
$period = isset($_POST['period']) && is_string($_POST['period']) ? $_POST['period'] : '';
$target = 'billing.php' . ($period !== '' ? '?period=' . urlencode($period) : '');
header('Location: ' . $target, true, 303);
exit;
