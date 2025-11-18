<?php
require_once "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// Получаем данные пользователя
$userQuery = $conn->query("SELECT login, full_name, phone FROM users WHERE id = $user_id");
$user = $userQuery->fetch_assoc();

// Если пользователь не админ — получаем бронирования
if (!$isAdmin) {
    $query = "
        SELECT 
            b.id,
            c.title AS cruise_title,
            cab.cabin_number,
            b.passengers_count,
            b.total_amount,
            b.status,
            b.created_at
        FROM bookings b
        JOIN cruises c ON c.id = b.cruise_id
        JOIN cabins cab ON cab.id = b.cabin_id
        WHERE b.user_id = $user_id
        ORDER BY b.created_at DESC
    ";
    $result = $conn->query($query);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Профиль</title>
    <link rel="stylesheet" href="cssstyles.css">
</head>
<body>

<?php include "header.php"; ?>

<main>
    <h1>Профиль</h1>

    <!-- Карточка пользователя -->
    <div class="booking-wrapper" style="margin-bottom: 30px;">
        <h2 style="text-align:center;">👤 Информация пользователя</h2>
        <p><strong>Логин:</strong> <?= htmlspecialchars($user['login']) ?></p>
        <?php if (!empty($user['full_name'])): ?>
            <p><strong>ФИО:</strong> <?= htmlspecialchars($user['full_name']) ?></p>
        <?php endif; ?>
        <?php if (!empty($user['phone'])): ?>
            <p><strong>Телефон:</strong> <?= htmlspecialchars($user['phone']) ?></p>
        <?php endif; ?>

        <p><strong>Статус:</strong> 
            <?php if ($isAdmin): ?>
                <span style="color:red; font-weight:bold;">Администратор</span>
            <?php else: ?>
                <span style="color:green; font-weight:bold;">Пользователь</span>
            <?php endif; ?>
        </p>

        <?php if (!$isAdmin): ?>
            <p><strong>Количество броней:</strong> <?= $result->num_rows ?></p>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
            <a href="admin.php" class="btn-book" style="max-width:260px; margin-top:15px;">
                Перейти в панель администратора
            </a>
        <?php endif; ?>
    </div>


    <!-- ===== Таблица броней только для пользователя ===== -->
    <?php if (!$isAdmin): ?>
        <h2>Мои бронирования</h2>

        <table class="profile-table">
            <tr>
                <th>ID</th>
                <th>Круиз</th>
                <th>Каюта</th>
                <th>Пасс.</th>
                <th>Стоимость</th>
                <th>Статус</th>
                <th>Дата</th>
            </tr>

            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['cruise_title']) ?></td>
                        <td><?= htmlspecialchars($row['cabin_number']) ?></td>
                        <td><?= $row['passengers_count'] ?></td>
                        <td><?= number_format($row['total_amount'], 0, " ", " ") ?> ₽</td>
                        <td><?= htmlspecialchars($row['status']) ?></td>
                        <td><?= $row['created_at'] ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7">У вас пока нет бронирований.</td></tr>
            <?php endif; ?>
        </table>
    <?php endif; ?>

</main>

<?php include "footer.php"; ?>
</body>
</html>
