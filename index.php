<?php
require_once "config.php";
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Круизы</title>
    <link rel="stylesheet" href="cssstyles.css">
</head>
<body>

<?php include "header.php"; ?>

<main>
<h1 style="margin-top:20px;">Доступные круизы</h1>

<div class="cruise-container">

<?php
$sql = "SELECT id, title, ship_name, start_date, end_date, base_price 
        FROM cruises 
        WHERE is_active = 1";
$result = $conn->query($sql);

if ($result->num_rows > 0):
    while ($row = $result->fetch_assoc()):
        $imagePath = "img/cruises/cruise" . $row['id'] . ".jpg";
?>

    <div class="cruise-card">
        <img src="<?= $imagePath ?>" alt="Фото круиза">

        <div class="cruise-info">
            <h2><?= htmlspecialchars($row['title']) ?></h2>
            <p>Судно: <strong><?= htmlspecialchars($row['ship_name']) ?></strong></p>
            <p>Даты: <?= $row['start_date'] ?> — <?= $row['end_date'] ?></p>
            <p>Цена: <strong><?= number_format($row['base_price'], 0, ".", " ") ?> ₽</strong></p>

            <a href="booking.php?cruise_id=<?= $row['id'] ?>" class="btn-book">Забронировать</a>
        </div>
    </div>

<?php endwhile; else: ?>

<p style="text-align:center;">Нет доступных круизов</p>

<?php endif; ?>

</div>
</main>

<?php include "footer.php"; ?>
</body>
</html>
