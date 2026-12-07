<?php
$id = (string) $row['id'];
$item = '/admin/' . $key . '/' . $id;
$detail = match ($key) {
    'bookings' => '/admin/bookings/' . $row['code'],
    'payments', 'tickets' => $item,
    default => null,
};
$supportsEdit = $detail === null && ($key !== 'users' || $id !== $actor) && ($key !== 'seats' || !$row['status']);
$supportsDelete = $supportsEdit && $key !== 'users';
if ($key === 'seats') {
    $item = '/admin/rooms/' . $row['room_id'] . '/seats/' . $id;
}
$more = [];
if ($key === 'rooms') {
    $more['Sơ đồ ghế'] = $item . '/seats?view=map';
    if ($row['open_count']) {
        $more['Đóng bán các suất'] = $link($item . '/close-sales');
    }
}
if ($supportsDelete) {
    $more['Xóa'] = $link($item . '/delete');
}
?>
<div class="dt-row-actions">
    <?php if ($detail !== null) : ?>
        <a class="text-link" href="<?= $escape($link($detail)) ?>">Xem chi tiết</a>
    <?php elseif ($key !== 'showtimes' || ($calendar ?? false) === false) : ?>
        <button type="button" class="dt-action-button" data-dt-open hidden>Xem chi tiết</button>
    <?php endif; ?>
    <?php if ($supportsEdit) : ?><a class="text-link" href="<?= $escape($link($item . '/edit')) ?>">Chỉnh sửa</a><?php endif; ?>
    <?php if ($more !== []) : ?>
        <details class="dt-more"><summary aria-label="Thao tác khác"><span aria-hidden="true">⋯</span></summary>
            <div><?php foreach ($more as $label => $href) : ?><a href="<?= $escape($href) ?>"><?= $escape($label) ?></a><?php endforeach; ?></div>
        </details>
    <?php endif; ?>
</div>
