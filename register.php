<?php
require_once "config.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login      = trim($_POST["login"]);
    $password   = trim($_POST["password"]);
    $password2  = trim($_POST["password_confirm"]);
    $full_name  = trim($_POST["full_name"]);
    $email      = trim($_POST["email"]);
    $phone      = trim($_POST["phone"]);

    if ($password !== $password2) {
        $message = "Пароли не совпадают";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE login=? OR email=?");
        $stmt->bind_param("ss", $login, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = "Такой логин или email уже существует";
        } else {
            $insert = $conn->prepare("
                INSERT INTO users (login, password_hash, full_name, phone, email, role)
                VALUES (?, ?, ?, ?, ?, 'client')
            ");
            $insert->bind_param("sssss", $login, $password, $full_name, $phone, $email);

            if ($insert->execute()) {
                $_SESSION["user_id"] = $insert->insert_id;
                $_SESSION["login"] = $login;
                $_SESSION["role"] = "client";
                header("Location: profile.php");
                exit();
            } else {
                $message = "Ошибка регистрации";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
    <link rel="stylesheet" href="cssstyles.css">
</head>
<body>

<?php include "header.php"; ?>

<main>
<div class="booking-wrapper" style="max-width:450px;">
    <h2>Регистрация</h2>

    <form method="POST" class="booking-form">
        <label>ФИО:</label>
        <input type="text" name="full_name" required>
        <label>Телефон:</label>
        <input type="text" name="phone" required>
        <label>Email:</label>
        <input type="email" name="email" required>
        <label>Логин:</label>
        <input type="text" name="login" required>
        <label>Пароль:</label>
        <input type="password" name="password" required>
        <label>Повторите пароль:</label>
        <input type="password" name="password_confirm" required>

        <button type="submit">Зарегистрироваться</button>
    </form>

    <p style="text-align:center; color:red;"><?= htmlspecialchars($message) ?></p>
</div>
</main>

<?php include "footer.php"; ?>
</body>
</html>
