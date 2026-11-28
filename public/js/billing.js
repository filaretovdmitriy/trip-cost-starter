$(function () {
    var $form = $('#billing-filter');
    var $period = $('#billing-period');
    var $preview = $('#billing-preview');
    var $tbody = $('#billing-table tbody');
    var $apply = $('#billing-apply');
    var $show = $form.find('button[type="submit"]');
    var $message = $('#billing-message');
    var previewPeriod = null;

    function message(text, isError) {
        $message.removeClass('msg error').text(text);
        if (text) {
            $message.addClass('msg');
            if (isError) {
                $message.addClass('error');
            }
        }
    }

    function errorText(xhr) {
        return xhr.responseJSON && xhr.responseJSON.error || 'Не удалось выполнить запрос';
    }

    function render(data) {
        $tbody.empty();
        if (!data.clients.length) {
            $tbody.append($('<tr>').append($('<td>').attr('colspan', 4)
                .addClass('empty').text('Счетов за этот месяц нет')));
        }
        $.each(data.clients, function (i, client) {
            var name = client.name + (client.action === 'skipped' ? ' (не изменяется)' : '');
            var $row = $('<tr>');
            $row.append($('<td>').text(name));
            $row.append($('<td>').addClass('r').text(money(client.before)));
            $row.append($('<td>').addClass('r').text(money(client.after)));
            $row.append($('<td>').addClass('r').text(money(client.diff)));
            $tbody.append($row);
        });
        var $total = $('<tr>').addClass('total');
        $total.append($('<td>').text('Итого'));
        $total.append($('<td>').addClass('r').text(money(data.total_before)));
        $total.append($('<td>').addClass('r').text(money(data.total_after)));
        $total.append($('<td>').addClass('r').text(money(data.total_diff)));
        $tbody.append($total);
        $preview.prop('hidden', false);
    }

    $period.on('change', function () {
        previewPeriod = null;
        $preview.prop('hidden', true);
        message('');
    });

    $form.on('submit', function (event) {
        event.preventDefault();
        var period = $period.val();
        if (!period) {
            message('Выберите месяц', true);
            return;
        }
        previewPeriod = null;
        $preview.prop('hidden', true);
        message('Загрузка...');
        $.getJSON('api/billing_preview.php', { period: period })
            .done(function (data) {
                if ($period.val() !== period) {
                    return;
                }
                render(data);
                $('#billing-table-title').text('Было / стало');
                $apply.prop('disabled', false);
                previewPeriod = period;
                message('');
            })
            .fail(function (xhr) {
                if ($period.val() === period) {
                    message(errorText(xhr), true);
                }
            });
    });

    $apply.on('click', function () {
        if (!previewPeriod || $period.val() !== previewPeriod) {
            return;
        }
        if (!window.confirm('Применить изменения счетов за ' + previewPeriod + '?')) {
            return;
        }
        $apply.prop('disabled', true);
        $period.prop('disabled', true);
        $show.prop('disabled', true);
        message('Применение...');
        $.ajax({
            url: 'api/billing_apply.php',
            method: 'POST',
            data: { period: previewPeriod },
            dataType: 'json'
        }).done(function (data) {
            $period.prop('disabled', false);
            $show.prop('disabled', false);
            render(data);
            $('#billing-table-title').text('Применённые изменения');
            previewPeriod = null;
            message('Создано: ' + data.created + ', обновлено: ' + data.updated +
                ', без изменений: ' + data.unchanged + ', пропущено: ' + data.skipped + '.');
        }).fail(function (xhr) {
            $period.prop('disabled', false);
            $show.prop('disabled', false);
            $apply.prop('disabled', false);
            message(errorText(xhr), true);
        });
    });
});
