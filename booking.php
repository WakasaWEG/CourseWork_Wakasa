<?php
require_once "config.php";

// Только авторизованные пользователи
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = "";
$cruise_id = isset($_GET['cruise_id']) ? (int)$_GET['cruise_id'] : 0;

if ($cruise_id <= 0) {
    $error = "Ошибка: круиз не выбран.";
} else {
    $stmt = $conn->prepare("SELECT title, ship_name, base_price FROM cruises WHERE id = ?");
    $stmt->bind_param("i", $cruise_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 0) {
        $error = "Ошибка: указанный круиз не найден.";
    } else {
        $stmt->bind_result($cruise_title, $ship_name, $base_price);
        $stmt->fetch();
    }
    $stmt->close();
}

// Обработка отправки формы
if ($_SERVER["REQUEST_METHOD"] === "POST" && !$error) {

    $user_id    = $_SESSION['user_id'];
    $cabin_id   = isset($_POST['selected_cabin']) ? (int)$_POST['selected_cabin'] : 0;
    $passengers = isset($_POST['passengers']) ? (int)$_POST['passengers'] : 1;
    $request    = isset($_POST['special_requests']) ? trim($_POST['special_requests']) : "";

    if ($cabin_id <= 0) {
        $error = "Не выбрана каюта.";
    } else {

        // Получаем множитель цены и проверяем, не занята ли уже каюта
        $stmtPrice = $conn->prepare("
            SELECT price_multiplier, is_available 
            FROM cabins 
            WHERE id = ? AND cruise_id = ?
        ");
        $stmtPrice->bind_param("ii", $cabin_id, $cruise_id);
        $stmtPrice->execute();
        $stmtPrice->bind_result($multiplier, $is_available);

        if ($stmtPrice->fetch()) {
            if (!$is_available) {
                $error = "Эта каюта уже забронирована. Обновите страницу и выберите другую.";
            } else {
                $final_price = $base_price * $multiplier * $passengers;
            }
        } else {
            $error = "Выбранная каюта не найдена.";
        }
        $stmtPrice->close();

        if (!$error) {
            // Создаём бронь
            $insert = $conn->prepare("
                INSERT INTO bookings 
                    (user_id, cruise_id, cabin_id, passengers_count, total_amount, status, special_requests)
                VALUES (?, ?, ?, ?, ?, 'new', ?)
            ");
            $insert->bind_param("iiiids", $user_id, $cruise_id, $cabin_id, $passengers, $final_price, $request);

            if ($insert->execute()) {
                // Делаем каюту недоступной
                $upd = $conn->prepare("UPDATE cabins SET is_available = 0 WHERE id = ?");
                $upd->bind_param("i", $cabin_id);
                $upd->execute();
                $upd->close();

                header("Location: profile.php?success=1");
                exit();
            } else {
                $error = "Ошибка при создании брони.";
            }
            $insert->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Бронирование круиза</title>
    <link rel="stylesheet" href="cssstyles.css">
</head>
<body>

<?php include "header.php"; ?>

<main>
    <h1>Бронирование круиза</h1>

    <?php if ($error): ?>

        <p class="error-message"><?= htmlspecialchars($error) ?></p>
        <a href="index.php" class="btn-book" style="max-width:260px; margin:15px auto;">Вернуться на главную</a>

    <?php else: ?>

        <div class="booking-wrapper">
            <h3><?= htmlspecialchars($cruise_title) ?> — <?= htmlspecialchars($ship_name) ?></h3>
            <p>Базовая стоимость: <strong><?= number_format($base_price, 0, " ", " ") ?> ₽</strong></p>

            <form method="POST" class="booking-form" id="booking-form">

                <?php
                $stmtCabins = $conn->prepare("
                    SELECT id, cabin_number, deck, is_available, price_multiplier
                    FROM cabins
                    WHERE cruise_id = ?
                    ORDER BY deck, cabin_number
                ");
                $stmtCabins->bind_param("i", $cruise_id);
                $stmtCabins->execute();
                $resultCabins = $stmtCabins->get_result();

                $currentDeck = null;
                $openedGrid = false;

                while ($c = $resultCabins->fetch_assoc()):
                    $deck = (int)$c['deck'];
                    if ($deck === 0) $deck = 1;

                    $cabinPriceOne = $base_price * $c['price_multiplier'];

                    if ($currentDeck !== $deck) {
                        if ($openedGrid) {
                            echo "</div>";
                        }
                        $currentDeck = $deck;
                        echo "<div class='deck-title'>Палуба {$currentDeck}</div>";
                        echo "<div class='deck-grid'>";
                        $openedGrid = true;
                    }

                    $classes = "cabin-btn";
                    if (!(int)$c['is_available']) {
                        $classes .= " cabin-unavailable";
                    }
                    ?>
                    <div class="<?= $classes ?>"
                         data-id="<?= (int)$c['id'] ?>"
                         data-available="<?= (int)$c['is_available'] ?>">
                        <span class="cabin-number"><?= htmlspecialchars($c['cabin_number']) ?></span><br>
                        <span class="cabin-price"><?= number_format($cabinPriceOne, 0, " ", " ") ?> ₽</span>
                    </div>
                <?php endwhile;

                if ($openedGrid) {
                    echo "</div>";
                }

                $stmtCabins->close();
                ?>

                <input type="hidden" name="selected_cabin" id="selected_cabin" value="">

                <label>Количество пассажиров:</label>
                <input type="number" name="passengers" min="1" max="6" value="1" required>

                <label>Особые пожелания (необязательно):</label>
                <textarea name="special_requests" rows="3"></textarea>

                <button type="submit" id="submitBtn" disabled>Подтвердить бронирование</button>
            </form>
        </div>

        <script>
            const cabinButtons = document.querySelectorAll(".cabin-btn");
            const cabinInput   = document.getElementById("selected_cabin");
            const submitBtn    = document.getElementById("submitBtn");

            cabinButtons.forEach(btn => {
                btn.addEventListener("click", () => {
                    if (btn.dataset.available === "0") {
                        return; // занятая каюта не выбирается
                    }
                    cabinButtons.forEach(b => b.classList.remove("cabin-selected"));
                    btn.classList.add("cabin-selected");
                    cabinInput.value = btn.dataset.id;
                    submitBtn.disabled = false;
                });
            });
        </script>

    <?php endif; ?>
</main>

<?php include "footer.php"; ?>
</body>
</html>
