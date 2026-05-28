<?php
session_start();
require_once 'config/db.php';

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['login','name','phone','email','password'] as $field) {
        $old[$field] = trim($_POST[$field] ?? '');
    }

    // Валидация
    if (empty($old['login'])) {
        $errors['login'] = 'Введите логин.';
    } elseif (!preg_match('/^[a-zA-Z0-9]{6,}$/', $old['login'])) {
        $errors['login'] = 'Только латиница и цифры, минимум 6 знаков.';
    }

    if (empty($old['name'])) {
        $errors['name'] = 'Введите ФИО.';
    }
    if (empty($old['phone'])) {
        $errors['phone'] = 'Введите телефон.';
    }
    if (empty($old['email'])) {
        $errors['email'] = 'Введите email.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Некорректный email.';
    }
    if (empty($old['password'])) {
        $errors['password'] = 'Введите пароль.';
    } elseif (strlen($old['password']) < 8) {
        $errors['password'] = 'Минимум 8 символов.';
    }

    if (!isset($errors['login'])) {
        $stmt = $pdo->prepare('SELECT id FROM user WHERE login = ?');
        $stmt->execute([$old['login']]);
        if ($stmt->fetch()) {
            $errors['login'] = 'Такой логин уже занят.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($old['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO user (login, password, name, phone, email) VALUES (?,?,?,?,?)');
        $stmt->execute([$old['login'], $hash, $old['name'], $old['phone'], $old['email']]);
        $_SESSION['user_id'] = $pdo->lastInsertId();
        $_SESSION['name'] = $old['name'];
        $_SESSION['role'] = 'user';
        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — Учусь.РФ</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="container">
        <h1>Регистрация</h1>
        <form method="post" novalidate>
            <input type="text" name="login" placeholder="Логин (лат. буквы и цифры, от 6)"
                   value="<?= htmlspecialchars($old['login'] ?? '') ?>">
            <?php if (isset($errors['login'])): ?>
                <span class="field-error"><?= $errors['login'] ?></span>
            <?php endif; ?>

            <input type="text" name="name" placeholder="ФИО"
                   value="<?= htmlspecialchars($old['name'] ?? '') ?>">
            <?php if (isset($errors['name'])): ?>
                <span class="field-error"><?= $errors['name'] ?></span>
            <?php endif; ?>

            <input type="tel" name="phone" placeholder="Номер телефона"
                   value="<?= htmlspecialchars($old['phone'] ?? '') ?>">
            <?php if (isset($errors['phone'])): ?>
                <span class="field-error"><?= $errors['phone'] ?></span>
            <?php endif; ?>

            <input type="email" name="email" placeholder="E-mail"
                   value="<?= htmlspecialchars($old['email'] ?? '') ?>">
            <?php if (isset($errors['email'])): ?>
                <span class="field-error"><?= $errors['email'] ?></span>
            <?php endif; ?>

            <input type="password" name="password" placeholder="Пароль (минимум 8 символов)">
            <?php if (isset($errors['password'])): ?>
                <span class="field-error"><?= $errors['password'] ?></span>
            <?php endif; ?>

            <button type="submit">Зарегистрироваться</button>
        </form>
        <p style="text-align:center; margin-top:12px;">
            Уже зарегистрированы? <a href="login.php">Войти</a>
        </p>
    </div>
</body>
</html>