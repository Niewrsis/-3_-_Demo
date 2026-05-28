<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';
$courses = $pdo->query('SELECT id, title FROM courses')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = (int)$_POST['course_id'];
    $start_date = trim($_POST['start_date'] ?? '');
    $payment = $_POST['payment_method'] ?? '';

    // Валидация даты ДД.ММ.ГГГГ
    if (!preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $start_date)) {
        $error = 'Дата должна быть в формате ДД.ММ.ГГГГ';
    } elseif (empty($course_id) || empty($payment)) {
        $error = 'Заполните все поля.';
    } else {
        $parts = explode('.', $start_date);
        $mysql_date = "$parts[2]-$parts[1]-$parts[0]";
        $stmt = $pdo->prepare('INSERT INTO applications (user_id, course_id, start_date, payment_method) VALUES (?,?,?,?)');
        $stmt->execute([$_SESSION['user_id'], $course_id, $mysql_date, $payment]);
        $success = 'Заявка отправлена!';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Новая заявка — Учусь.РФ</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="container">
        <h2>Оформление заявки</h2>
        <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
        <form method="post">
            <select name="course_id" required>
                <option value="">— Выберите курс —</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
                <?php endforeach; ?>
            </select>

            <input type="text" name="start_date" placeholder="ДД.ММ.ГГГГ" required
                   pattern="\d{2}\.\d{2}\.\d{4}" title="Введите дату в формате ДД.ММ.ГГГГ">

            <select name="payment_method" required>
                <option value="">— Способ оплаты —</option>
                <option value="Банковская карта">Банковская карта</option>
                <option value="Безналичный расчёт">Безналичный расчёт</option>
                <option value="Наложенный платёж">Наложенный платёж</option>
            </select>

            <button type="submit">Отправить</button>
        </form>
        <a href="dashboard.php">← Назад</a>
    </div>
</body>
</html>