<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$status_filter = $_GET['status'] ?? '';
$sort = $_GET['sort'] ?? 'id';
$order = $_GET['order'] ?? 'DESC';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 5;
$offset = ($page - 1) * $perPage;

$allowed_sorts = ['id', 'user_name', 'course_title', 'start_date', 'status'];
if (!in_array($sort, $allowed_sorts)) $sort = 'id';
$order = ($order === 'ASC') ? 'ASC' : 'DESC';

$where = '';
$params = [];
if (!empty($status_filter)) {
    $where = 'WHERE a.status = ?';
    $params[] = $status_filter;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM applications a $where");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $perPage);

$query = "
    SELECT a.id, u.name AS user_name, c.title AS course_title, a.start_date, a.payment_method, a.status
    FROM applications a
    JOIN user u ON a.user_id = u.id
    JOIN courses c ON a.course_id = c.id
    $where
    ORDER BY $sort $order
    LIMIT $perPage OFFSET $offset
";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$applications = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['app_id'], $_POST['new_status'])) {
    $appId = (int)$_POST['app_id'];
    $newStatus = $_POST['new_status'];
    if (in_array($newStatus, ['Новая','Идет обучение','Обучение завершено'])) {
        $upd = $pdo->prepare('UPDATE applications SET status = ? WHERE id = ?');
        $upd->execute([$newStatus, $appId]);
        $_SESSION['toast'] = 'Статус заявки #'.$appId.' изменён на «'.$newStatus.'»';
    }
    header('Location: admin.php?'.http_build_query($_GET));
    exit;
}
$toast = $_SESSION['toast'] ?? '';
unset($_SESSION['toast']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель — Учусь.РФ</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="container">
        <a class="logout-link" href="logout.php">Выйти</a>
        <h2>Панель администратора</h2>

        <?php if ($toast): ?>
            <div id="toast" class="toast show"><?= htmlspecialchars($toast) ?></div>
        <?php endif; ?>

        <form class="admin-controls" method="get">
            <select name="status">
                <option value="">Все статусы</option>
                <option value="Новая" <?= $status_filter==='Новая'?'selected':'' ?>>Новая</option>
                <option value="Идет обучение" <?= $status_filter==='Идет обучение'?'selected':'' ?>>Идет обучение</option>
                <option value="Обучение завершено" <?= $status_filter==='Обучение завершено'?'selected':'' ?>>Обучение завершено</option>
            </select>
            <button type="submit" style="width:auto;">Применить</button>
        </form>

        <table>
            <tr>
                <th><a href="?<?= http_build_query(array_merge($_GET, ['sort'=>'id','order'=>($sort=='id'&&$order=='ASC'?'DESC':'ASC')])) ?>">ID</a></th>
                <th><a href="?<?= http_build_query(array_merge($_GET, ['sort'=>'user_name','order'=>($sort=='user_name'&&$order=='ASC'?'DESC':'ASC')])) ?>">Пользователь</a></th>
                <th><a href="?<?= http_build_query(array_merge($_GET, ['sort'=>'course_title','order'=>($sort=='course_title'&&$order=='ASC'?'DESC':'ASC')])) ?>">Курс</a></th>
                <th><a href="?<?= http_build_query(array_merge($_GET, ['sort'=>'start_date','order'=>($sort=='start_date'&&$order=='ASC'?'DESC':'ASC')])) ?>">Дата</a></th>
                <th><a href="?<?= http_build_query(array_merge($_GET, ['sort'=>'status','order'=>($sort=='status'&&$order=='ASC'?'DESC':'ASC')])) ?>">Статус</a></th>
                <th>Действие</th>
            </tr>
            <?php foreach ($applications as $app): ?>
            <tr>
                <td><?= $app['id'] ?></td>
                <td><?= htmlspecialchars($app['user_name']) ?></td>
                <td><?= htmlspecialchars($app['course_title']) ?></td>
                <td><?= htmlspecialchars($app['start_date']) ?></td>
                <td><?= htmlspecialchars($app['status']) ?></td>
                <td>
                    <form method="post" style="display:flex; gap:4px;">
                        <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                        <select name="new_status" style="width:auto;">
                            <option value="Новая" <?= $app['status']=='Новая'?'selected':'' ?>>Новая</option>
                            <option value="Идет обучение" <?= $app['status']=='Идет обучение'?'selected':'' ?>>Идет обучение</option>
                            <option value="Обучение завершено" <?= $app['status']=='Обучение завершено'?'selected':'' ?>>Обучение завершено</option>
                        </select>
                        <button type="submit" style="width:auto; padding:6px 10px;">OK</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>

        <div class="pagination">
            <?php for ($i=1; $i<=$totalPages; $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="current"><?= $i ?></span>
                <?php else: ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$i])) ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </div>
    </div>

    <script>
        const toast = document.getElementById('toast');
        if (toast) {
            setTimeout(() => toast.classList.remove('show'), 3000);
        }
    </script>
</body>
</html>