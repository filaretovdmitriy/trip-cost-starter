$(function () {
    var $table = $('#trip-split');
    var $tbody = $table.find('tbody');
    var tripId = $table.data('trip-id');

    function showMessage(message) {
        $tbody.empty().append(
            $('<tr>').append($('<td>').attr('colspan', 6).addClass('empty').text(message))
        );
    }

    function quantity(value) {
        return Number(value).toLocaleString('ru-RU', { maximumFractionDigits: 3 });
    }

    $.getJSON('api/trip_split.php', { trip_id: tripId })
        .done(function (data) {
            if (!Array.isArray(data.clients) || !data.clients.length) {
                showMessage('Клиентов с грузами нет');
                return;
            }

            $tbody.empty();
            $.each(data.clients, function (i, client) {
                var $row = $('<tr>');
                $row.append($('<td>').text(client.name));
                $row.append($('<td>').addClass('r').text(client.cargo_count));
                $row.append($('<td>').addClass('r').text(quantity(client.weight_kg)));
                $row.append($('<td>').addClass('r').text(quantity(client.volume_m3)));
                $row.append($('<td>').addClass('r').text(quantity(client.share * 100)));
                $row.append($('<td>').addClass('r').text(money(client.amount)));
                $tbody.append($row);
            });

            var $total = $('<tr>').addClass('total');
            $total.append($('<td>').attr('colspan', 3)
                .text('Сумма по клиентам: ' + money(data.clients_total) + ' ₽'));
            $total.append($('<td>').attr('colspan', 3).addClass('r')
                .text('Стоимость рейса: ' + money(data.cost) + ' ₽'));
            if (data.clients_total !== data.cost) {
                $total.addClass('mismatch');
                $total.attr('title', 'Ошибка: сумма по клиентам не равна стоимости рейса');
            }
            $tbody.append($total);
        })
        .fail(function (xhr) {
            var message = xhr.responseJSON && xhr.responseJSON.error;
            showMessage(message || 'Не удалось загрузить распределение стоимости');
        });
});
