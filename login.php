<?php
require_once "config.php";
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login = $_POST["login"];
    $password = $_POST["password"];

    $stmt = $conn->prepare("SELECT id, login, password_hash, role FROM users WHERE login=?");
    $stmt->bind_param("s", $login);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $login_db, $stored_password, $role);
        $stmt->fetch();

        if ($password === $stored_password) {
            $_SESSION["user_id"] = $id;
            $_SESSION["login"] = $login_db;
            $_SESSION["role"] = $role;

            header("Location: index.php");
            exit();
        } else {
            $message = "Неверный пароль";
        }
    } else {
        $message = "Пользователь не найден";
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Авторизация</title>
    <link rel="stylesheet" href="cssstyles.css">
</head>
<body>
<?php include "header.php"; ?>

<main>
<div class="booking-wrapper" style="max-width:400px;">
    <h2>Авторизация</h2>

    <form method="POST" class="booking-form">
        <label>Логин:</label>
        <input type="text" name="login" required>

        <label>Пароль:</label>
        <input type="password" name="password" required>

        <button type="submit">Войти</button>
    </form>

    <p style="color:red; text-align:center;"><?= htmlspecialchars($message) ?></p>

    <p style="text-align:center; margin-top:10px;">
        Нет аккаунта?
        <a href="register.php" style="color:#005fcc;">Зарегистрироваться</a>
    </p>
</div>
</main>

<?php include "footer.php"; ?>
</body>
</html>
