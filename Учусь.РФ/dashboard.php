<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit;
}
$userId = $_SESSION['user_id'];
$name = $_SESSION['name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['application_id'], $_POST['rating'], $_POST['comment'])) {
    $appId = (int)$_POST['application_id'];
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);

    $check = $pdo->prepare('SELECT id FROM applications WHERE id = ? AND user_id = ? AND status != "Новая"');
    $check->execute([$appId, $userId]);
    if ($check->fetch()) {
        $rev = $pdo->prepare('SELECT id FROM reviews WHERE application_id = ?');
        $rev->execute([$appId]);
        if (!$rev->fetch()) {
            $stmt = $pdo->prepare('INSERT INTO reviews (application_id, user_id, rating, comment) VALUES (?,?,?,?)');
            $stmt->execute([$appId, $userId, $rating, $comment]);
        }
    }
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare('
    SELECT a.id, c.title AS course_title, a.start_date, a.payment_method, a.status
    FROM applications a
    JOIN courses c ON a.course_id = c.id
    WHERE a.user_id = ?
    ORDER BY a.created_at DESC
');
$stmt->execute([$userId]);
$applications = $stmt->fetchAll();

// Отзывы
$revStmt = $pdo->prepare('SELECT application_id, rating, comment FROM reviews WHERE user_id = ?');
$revStmt->execute([$userId]);
$reviews = [];
foreach ($revStmt->fetchAll() as $r) {
    $reviews[$r['application_id']] = $r;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет — Учусь.РФ</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="container">
        <a class="logout-link" href="logout.php">Выйти</a>
        <h1>Добро пожаловать, <?= htmlspecialchars($name) ?>!</h1>

        <!-- Слайдер -->
        <div class="slider">
            <div class="slides">
                <img src="images/slider1.jpg" alt="Онлайн обучение">
                <img src="images/slider2.jpg" alt="Повышение квалификации">
                <img src="images/slider3.jpg" alt="Переподготовка">
                <img src="images/slider4.jpg" alt="Охрана труда">
            </div>
            <button class="slider-btn prev" onclick="moveSlide(-1)">&#10094;</button>
            <button class="slider-btn next" onclick="moveSlide(1)">&#10095;</button>
        </div>

        <h3>Мои заявки</h3>
        <?php if (empty($applications)): ?>
            <p>Нет заявок. <a href="new_application.php">Подать заявку</a></p>
        <?php else: ?>
            <table>
                <tr><th>Курс</th><th>Дата</th><th>Оплата</th><th>Статус</th><th>Отзыв</th></tr>
                <?php foreach ($applications as $app): ?>
                <tr>
                    <td><?= htmlspecialchars($app['course_title']) ?></td>
                    <td><?= htmlspecialchars($app['start_date']) ?></td>
                    <td><?= htmlspecialchars($app['payment_method']) ?></td>
                    <td><?= htmlspecialchars($app['status']) ?></td>
                    <td>
                        <?php if ($app['status'] !== 'Новая' && !isset($reviews[$app['id']])): ?>
                            <details>
                                <summary>Оставить</summary>
                                <form method="post">
                                    <input type="hidden" name="application_id" value="<?= $app['id'] ?>">
                                    <label>Оценка:
                                        <select name="rating" required>
                                            <option value="5">5</option><option value="4">4</option>
                                            <option value="3">3</option><option value="2">2</option>
                                            <option value="1">1</option>
                                        </select>
                                    </label>
                                    <textarea name="comment" rows="2" placeholder="Комментарий"></textarea>
                                    <button type="submit">Отправить</button>
                                </form>
                            </details>
                        <?php elseif (isset($reviews[$app['id']])): ?>
                            Оценка <?= $reviews[$app['id']]['rating'] ?>/5
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
            <p><a href="new_application.php">+ Новая заявка</a></p>
        <?php endif; ?>
    </div>

    <script>
        let slideIndex = 0;
        const slides = document.querySelector('.slides');
        const totalSlides = document.querySelectorAll('.slides img').length;

        function showSlide(index) {
            if (index >= totalSlides) slideIndex = 0;
            else if (index < 0) slideIndex = totalSlides - 1;
            else slideIndex = index;
            slides.style.transform = `translateX(-${slideIndex * 100}%)`;
        }

        function moveSlide(step) {
            showSlide(slideIndex + step);
        }

        setInterval(() => moveSlide(1), 3000);

    </script>
</body>
</html>