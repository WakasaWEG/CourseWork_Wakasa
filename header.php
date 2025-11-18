<?php
if (!session_id()) {
    session_start();
}
?>

<header>
    <nav>
        <a href="index.php">Главная</a>
        <a href="booking.php">Бронирование</a>

        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="profile.php">Профиль</a>
        <?php endif; ?>

        <?php if (isset($_SESSION["role"]) && $_SESSION["role"] === 'admin'): ?>
            <a href="admin.php" style="color: red; font-weight:bold;">Админ-панель</a>
        <?php endif; ?>

        <?php if (isset($_SESSION["user_id"])): ?>
            <span class="nav-user"><?= htmlspecialchars($_SESSION["login"]) ?></span>
            <a href="logout.php">Выйти</a>
        <?php else: ?>
            <a href="login.php">Войти</a>
        <?php endif; ?>
    </nav>
</header>
