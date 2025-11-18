<?php
require_once "config.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("<h2 style='text-align:center; color:red; margin-top:40px;'>Доступ запрещён. Только администратор.</h2>");
}

// ==== УДАЛЕНИЕ БРОНИ (и освобождение каюты) ====
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_booking_id'])) {
    $delete_id = (int)$_POST['delete_booking_id'];

    // узнаём каюту этой брони
    $stmtInfo = $conn->prepare("SELECT cabin_id FROM bookings WHERE id = ?");
    $stmtInfo->bind_param("i", $delete_id);
    $stmtInfo->execute();
    $stmtInfo->bind_result($cabin_id);
    $stmtInfo->fetch();
    $stmtInfo->close();

    // удаляем бронь
    $del = $conn->prepare("DELETE FROM bookings WHERE id = ?");
    $del->bind_param("i", $delete_id);
    $del->execute();
    $del->close();

    // освобождаем каюту
    if (!empty($cabin_id)) {
        $updCabin = $conn->prepare("UPDATE cabins SET is_available = 1 WHERE id = ?");
        $updCabin->bind_param("i", $cabin_id);
        $updCabin->execute();
        $updCabin->close();
    }

    header("Location: admin.php?deleted=1");
    exit();
}

// ==== ОБНОВЛЕНИЕ СТАТУСА БРОНИ ====
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['booking_id'], $_POST['status']) && !isset($_POST['delete_booking_id'])) {
    $booking_id = (int)$_POST['booking_id'];
    $new_status = $_POST['status'];

    $update = $conn->prepare("UPDATE bookings SET status=? WHERE id=?");
    $update->bind_param("si", $new_status, $booking_id);
    $update->execute();
    $update->close();

    header("Location: admin.php?updated=1");
    exit();
}

// ==== ВЫБОРКА ВСЕХ БРОНЕЙ ====
$query = "
    SELECT 
        b.id, 
        u.full_name AS client, 
        u.phone AS phone,
        c.title AS cruise, 
        cab.cabin_number AS cabin, 
        b.passengers_count, 
        b.total_amount, 
        b.status, 
        b.created_at
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN cruises c ON c.id = b.cruise_id
    JOIN cabins cab ON cab.id = b.cabin_id
    ORDER BY b.created_at DESC
";

$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Административная панель</title>
    <link rel="stylesheet" href="cssstyles.css">
</head>
<body>

<?php include "header.php"; ?>

<main>
    <h1>Администрирование бронирований</h1>

    <?php if (isset($_GET['updated'])): ?>
        <p style="text-align:center; color:green; font-weight:bold;">Статус успешно обновлён.</p>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <p style="text-align:center; color:darkred; font-weight:bold;">Бронирование удалено.</p>
    <?php endif; ?>

    <table class="admin-table">
        <tr>
            <th>ID брони</th>
            <th>Клиент</th>
            <th>Телефон</th>
            <th>Круиз</th>
            <th>Каюта</th>
            <th>Пассажиры</th>
            <th>Стоимость</th>
            <th>Статус</th>
            <th>Дата</th>
            <th>Действия</th>
        </tr>

        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['client']) ?></td>
                    <td><?= htmlspecialchars($row['phone']) ?></td>
                    <td><?= htmlspecialchars($row['cruise']) ?></td>
                    <td><?= htmlspecialchars($row['cabin']) ?></td>
                    <td><?= $row['passengers_count'] ?></td>
                    <td><?= number_format($row['total_amount'], 0, " ", " ") ?> ₽</td>
                    <td><?= htmlspecialchars($row['status']) ?></td>
                    <td><?= $row['created_at'] ?></td>
                    <td>
                        <!-- Изменение статуса -->
                        <form method="POST" style="margin-bottom:8px;">
                            <input type="hidden" name="booking_id" value="<?= $row['id'] ?>">

                            <select name="status" required>
                                <option value="new"       <?= $row['status']=="new" ? "selected":"" ?>>Новая</option>
                                <option value="confirmed" <?= $row['status']=="confirmed" ? "selected":"" ?>>Подтверждена</option>
                                <option value="paid"      <?= $row['status']=="paid" ? "selected":"" ?>>Оплачена</option>
                                <option value="cancelled" <?= $row['status']=="cancelled" ? "selected":"" ?>>Отменена</option>
                            </select>

                            <button type="submit" style="margin-top:4px;">Сохранить</button>
                        </form>

                        <!-- Удаление -->
                        <form method="POST" onsubmit="return confirm('Удалить это бронирование?');">
                            <input type="hidden" name="delete_booking_id" value="<?= $row['id'] ?>">
                            <button type="submit" style="background:#c62828; margin-top:2px;">
                                Удалить
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="10">Бронирований пока нет.</td>
            </tr>
        <?php endif; ?>
    </table>
</main>

<?php include "footer.php"; ?>
</body>
</html>
