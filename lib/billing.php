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

/** Сформировать счета клиентов за месяц из долей стоимости рейсов. */
function billing_run_period($period)
{
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
        throw new InvalidArgumentException('Неверный месяц');
    }

    $db = db();
    $created = 0;
    $updated = 0;
    $skipped = 0;
    $trips_st = $db->prepare("SELECT DISTINCT t.id FROM trips t
        JOIN cargo c ON c.trip_id = t.id
        WHERE c.client_id = ? AND t.departure_date LIKE ? AND t.status <> 'cancelled'
        ORDER BY t.departure_date");
    $invoice_st = $db->prepare('SELECT * FROM invoices WHERE client_id = ? AND period = ?');
    $delete_lines = $db->prepare('DELETE FROM invoice_lines WHERE invoice_id = ?');
    $insert_invoice = $db->prepare("INSERT INTO invoices (client_id, period, status, total, created_at)
        VALUES (?, ?, 'draft', 0, datetime('now', 'localtime'))");
    $insert_line = $db->prepare('INSERT INTO invoice_lines (invoice_id, trip_id, amount) VALUES (?, ?, ?)');
    $update_total = $db->prepare('UPDATE invoices SET total = ? WHERE id = ?');

    $db->beginTransaction();
    try {
        foreach (get_clients() as $client) {
            $trips_st->execute(array($client['id'], $period . '%'));
            $trips = $trips_st->fetchAll(PDO::FETCH_COLUMN);
            if (!$trips) {
                continue;
            }

            $invoice_st->execute(array($client['id'], $period));
            $invoice = $invoice_st->fetch();
            if ($invoice && ($invoice['status'] === 'sent' || $invoice['exported_at'] !== null)) {
                $skipped++;
                continue;
            }
            if ($invoice) {
                $invoice_id = $invoice['id'];
                $delete_lines->execute(array($invoice_id));
                $updated++;
            } else {
                $insert_invoice->execute(array($client['id'], $period));
                $invoice_id = $db->lastInsertId();
                $created++;
            }

            $total_kopecks = 0;
            foreach ($trips as $trip_id) {
                $shares = calc_share($trip_id);
                $amount_kopecks = $shares[$client['id']]['amount_kopecks'];
                $insert_line->execute(array($invoice_id, $trip_id, putMoney($amount_kopecks)));
                $total_kopecks += $amount_kopecks;
            }
            $update_total->execute(array(putMoney($total_kopecks), $invoice_id));
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    return array('created' => $created, 'updated' => $updated, 'skipped' => $skipped);
}
