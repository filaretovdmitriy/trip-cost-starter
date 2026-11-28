<?php

/**
 * Доли клиентов в стоимости рейса по объёму груза.
 *
 * Возвращает [client_id => [name, cargo_count, weight_kg, volume_m3,
 * share, amount_kopecks, amount]]. amount хранится в рублях для вывода.
 */
function calc_share($trip_id)
{
    $db = db();
    $trip_st = $db->prepare('SELECT cost FROM trips WHERE id = ?');
    $trip_st->execute(array((int)$trip_id));
    $trip = $trip_st->fetch();
    if (!$trip) {
        throw new InvalidArgumentException('Рейс не найден');
    }

    $st = $db->prepare("SELECT c.client_id, cl.name, COUNT(c.id) AS cargo_count,
            SUM(c.weight_kg) AS weight_kg, SUM(c.volume_m3) AS volume_m3,
            SUM(CASE WHEN c.volume_m3 IS NULL OR c.volume_m3 <= 0 THEN 1 ELSE 0 END) AS invalid_volume
        FROM cargo c
        JOIN clients cl ON cl.id = c.client_id
        WHERE c.trip_id = ?
        GROUP BY c.client_id, cl.name
        ORDER BY c.client_id");
    $st->execute(array((int)$trip_id));
    $rows = $st->fetchAll();

    $total_volume = 0.0;
    foreach ($rows as $row) {
        if ($row['invalid_volume'] > 0) {
            throw new DomainException('У каждого груза должен быть положительный объём');
        }
        $total_volume += (float)$row['volume_m3'];
    }
    if (!is_finite($total_volume) || $total_volume <= 0) {
        throw new DomainException('Общий объём рейса должен быть положительным');
    }

    $cost_kopecks = getMoney($trip['cost']);
    if ($cost_kopecks < 0) {
        throw new DomainException('Стоимость рейса не может быть отрицательной');
    }

    $result = array();
    $remainders = array();
    $allocated = 0;
    foreach ($rows as $row) {
        $client_id = (int)$row['client_id'];
        $share = (float)$row['volume_m3'] / $total_volume;
        $quota = $cost_kopecks * $share;
        $base = (int)floor($quota);
        $allocated += $base;
        $remainders[] = array('client_id' => $client_id, 'fraction' => $quota - $base);
        $result[$client_id] = array(
            'name' => $row['name'],
            'cargo_count' => (int)$row['cargo_count'],
            'weight_kg' => (float)$row['weight_kg'],
            'volume_m3' => (float)$row['volume_m3'],
            'share' => $share,
            'amount_kopecks' => $base,
        );
    }

    $left = $cost_kopecks - $allocated;
    if ($left < 0 || $left > count($remainders)) {
        throw new DomainException('Не удалось распределить стоимость рейса');
    }
    usort($remainders, function ($a, $b) {
        $by_fraction = $b['fraction'] <=> $a['fraction'];
        return $by_fraction ?: ($a['client_id'] <=> $b['client_id']);
    });
    for ($i = 0; $i < $left; $i++) {
        $result[$remainders[$i]['client_id']]['amount_kopecks']++;
    }
    foreach ($result as &$share) {
        $share['amount'] = putMoney($share['amount_kopecks']);
    }
    unset($share);

    return $result;
}

function billing_validate_period($period)
{
    if (!is_string($period) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
        throw new InvalidArgumentException('Неверный месяц');
    }
    return $period;
}

/** Read-only calculation shared by the preview and apply endpoints. */
function billing_plan_period($period)
{
    $period = billing_validate_period($period);
    $db = db();
    $trips_st = $db->prepare("SELECT DISTINCT t.id FROM trips t
        JOIN cargo c ON c.trip_id = t.id
        WHERE c.client_id = ? AND t.departure_date LIKE ? AND t.status <> 'cancelled'
        ORDER BY t.departure_date, t.id");
    $invoice_st = $db->prepare('SELECT * FROM invoices WHERE client_id = ? AND period = ? ORDER BY id');
    $lines_st = $db->prepare('SELECT trip_id, amount FROM invoice_lines WHERE invoice_id = ?');
    $clients = array();
    $total_before = 0;
    $total_after = 0;

    foreach (get_clients() as $client) {
        $trips_st->execute(array($client['id'], $period . '%'));
        $trips = $trips_st->fetchAll(PDO::FETCH_COLUMN);
        $invoice_st->execute(array($client['id'], $period));
        $invoices = $invoice_st->fetchAll();
        if (count($invoices) > 1) {
            throw new DomainException('Найдены повторные счета для клиента и месяца');
        }
        $invoice = $invoices ? $invoices[0] : null;
        if (!$invoice && !$trips) {
            continue;
        }

        $before = $invoice ? getMoney($invoice['total']) : 0;
        $after = $before;
        $lines = array();
        $lines_match = true;
        if ($invoice && ($invoice['status'] !== 'draft' || $invoice['exported_at'] !== null)) {
            $action = 'skipped';
        } else {
            $after = 0;
            foreach ($trips as $trip_id) {
                $shares = calc_share($trip_id);
                $amount = $shares[$client['id']]['amount_kopecks'];
                $lines[(int)$trip_id] = $amount;
                $after += $amount;
            }
            if ($invoice) {
                $lines_st->execute(array($invoice['id']));
                $saved_lines = $lines_st->fetchAll();
                $saved = array();
                foreach ($saved_lines as $line) {
                    $trip_id = (int)$line['trip_id'];
                    if (isset($saved[$trip_id])) {
                        $lines_match = false;
                    }
                    $saved[$trip_id] = getMoney($line['amount']);
                }
                $desired = $lines;
                ksort($saved);
                ksort($desired);
                $lines_match = $lines_match && $saved === $desired;
                $action = $before === $after && $lines_match ? 'unchanged' : 'updated';
            } else {
                $action = 'created';
            }
        }

        $clients[] = array(
            'client_id' => (int)$client['id'],
            'name' => $client['name'],
            'invoice_id' => $invoice ? (int)$invoice['id'] : null,
            'before_kopecks' => $before,
            'after_kopecks' => $after,
            'action' => $action,
            'lines' => $lines,
            'lines_match' => $lines_match,
        );
        $total_before += $before;
        $total_after += $after;
    }

    return array(
        'period' => $period,
        'clients' => $clients,
        'total_before_kopecks' => $total_before,
        'total_after_kopecks' => $total_after,
    );
}

function billing_public_plan($plan)
{
    $clients = array();
    foreach ($plan['clients'] as $client) {
        $clients[] = array(
            'client_id' => $client['client_id'],
            'name' => $client['name'],
            'invoice_id' => $client['invoice_id'],
            'before' => putMoney($client['before_kopecks']),
            'after' => putMoney($client['after_kopecks']),
            'diff' => putMoney($client['after_kopecks'] - $client['before_kopecks']),
            'action' => $client['action'],
        );
    }
    return array(
        'period' => $plan['period'],
        'clients' => $clients,
        'total_before' => putMoney($plan['total_before_kopecks']),
        'total_after' => putMoney($plan['total_after_kopecks']),
        'total_diff' => putMoney($plan['total_after_kopecks'] - $plan['total_before_kopecks']),
    );
}

/** Apply exactly the changes reported by a fresh plan, without rewriting unchanged invoices. */
function billing_apply_period($period)
{
    $period = billing_validate_period($period);
    $db = db();
    $db->beginTransaction();
    try {
        $plan = billing_plan_period($period);
        $insert_invoice = $db->prepare("INSERT INTO invoices (client_id, period, status, total, created_at)
            VALUES (?, ?, 'draft', ?, datetime('now', 'localtime'))");
        $delete_lines = $db->prepare('DELETE FROM invoice_lines WHERE invoice_id = ?');
        $insert_line = $db->prepare('INSERT INTO invoice_lines (invoice_id, trip_id, amount) VALUES (?, ?, ?)');
        $update_total = $db->prepare('UPDATE invoices SET total = ? WHERE id = ?');
        $counts = array('created' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => 0);

        foreach ($plan['clients'] as &$client) {
            $action = $client['action'];
            $counts[$action]++;
            if ($action === 'created') {
                $insert_invoice->execute(array($client['client_id'], $period, putMoney($client['after_kopecks'])));
                $client['invoice_id'] = (int)$db->lastInsertId();
            } elseif ($action === 'updated') {
                if (!$client['lines_match']) {
                    $delete_lines->execute(array($client['invoice_id']));
                }
                if ($client['before_kopecks'] !== $client['after_kopecks']) {
                    $update_total->execute(array(putMoney($client['after_kopecks']), $client['invoice_id']));
                }
            } else {
                continue;
            }
            if ($action === 'created' || !$client['lines_match']) {
                foreach ($client['lines'] as $trip_id => $amount) {
                    $insert_line->execute(array($client['invoice_id'], $trip_id, putMoney($amount)));
                }
            }
        }
        unset($client);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    return array_merge(billing_public_plan($plan), $counts);
}

/** Existing PHP callers use the same apply path. */
function billing_run_period($period)
{
    return billing_apply_period($period);
}
