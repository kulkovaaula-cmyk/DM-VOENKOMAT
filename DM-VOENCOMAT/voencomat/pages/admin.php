<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] !== 2) {
    header('Location: auth.php');
    exit;
}
require_once __DIR__ . '/../helpers/db.php';
$pdo = db_connect();

$successMsg = '';
$errorMsg   = '';

// ---------- Обработка POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Смена статуса заявки
    if (isset($_POST['application_id']) && isset($_POST['status'])) {
        $appId   = (int)$_POST['application_id'];
        $status  = $_POST['status'];
        $comment = trim($_POST['admin_comment'] ?? '');

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("UPDATE applications SET status = :status, admin_comment = :comment, reviewed_at = NOW() WHERE id_application = :id");
            $stmt->execute([':status' => $status, ':comment' => $comment, ':id' => $appId]);

            // Если подтверждено — обновляем данные воинского учёта
            if ($status === 'Подтверждено') {
                $stmt = $pdo->prepare("SELECT a.change_type_id, a.new_data, a.user_id FROM applications a WHERE a.id_application = :id");
                $stmt->execute([':id' => $appId]);
                $app = $stmt->fetch();

                if ($app) {
                    $updateField = '';
                    switch ($app['change_type_id']) {
                        case 1: $updateField = 'prpisnoy_number'; break;
                        case 2: $updateField = 'category'; break;
                        case 3: $updateField = 'voenkomat'; break;
                        case 4: $updateField = 'reexam_date'; break;
                    }
                    if ($updateField) {
                        $stmt = $pdo->prepare("UPDATE military_data SET $updateField = :value, status = 'Подтверждено' WHERE user_id = :user_id");
                        $stmt->execute([':value' => $app['new_data'], ':user_id' => $app['user_id']]);
                    }
                }
            }

            $pdo->commit();
            $successMsg = "Статус заявки №{$appId} изменён на «{$status}».";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errorMsg = 'Ошибка: ' . $e->getMessage();
        }
    }
    // Удаление отзыва
    elseif (isset($_POST['delete_review'])) {
        $reviewId = (int)$_POST['delete_review'];
        $pdo->prepare("DELETE FROM reviews WHERE id_review = :id")->execute([':id' => $reviewId]);
        $successMsg = "Отзыв удалён.";
    }
}

// ---------- Фильтры ----------
$filterType   = (int)($_GET['type'] ?? 0);
$filterStatus = $_GET['status'] ?? '';

$where  = "WHERE 1=1";
$params = [];
if ($filterType > 0) {
    $where .= " AND a.change_type_id = :type_id";
    $params[':type_id'] = $filterType;
}
if ($filterStatus !== '') {
    $where .= " AND a.status = :status";
    $params[':status'] = $filterStatus;
}

// ---------- Пагинация ----------
$perPage  = 5;
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $perPage;

$countSql  = "SELECT COUNT(*) AS cnt FROM applications a $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total      = (int)$countStmt->fetch()['cnt'];
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) $page = $totalPages;

$sql = "SELECT a.*, u.fio AS user_fio, u.login AS user_login, ct.type_name
        FROM applications a
        JOIN users u ON a.user_id = u.id_user
        JOIN change_types ct ON a.change_type_id = ct.id_type
        $where
        ORDER BY a.created_at DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$applications = $stmt->fetchAll();

// ---------- Статистика ----------
$totalApps     = (int)$pdo->query("SELECT COUNT(*) AS cnt FROM applications")->fetch()['cnt'];
$pendingApps   = (int)$pdo->query("SELECT COUNT(*) AS cnt FROM applications WHERE status = 'Ожидает'")->fetch()['cnt'];
$confirmedApps = (int)$pdo->query("SELECT COUNT(*) AS cnt FROM applications WHERE status = 'Подтверждено'")->fetch()['cnt'];
$totalReviews  = (int)$pdo->query("SELECT COUNT(*) AS cnt FROM reviews")->fetch()['cnt'];

// ---------- Отзывы ----------
$reviews = $pdo->query("SELECT rv.*, u.fio AS user_fio, u.login AS user_login
                        FROM reviews rv
                        JOIN users u ON rv.user_id = u.id_user
                        ORDER BY rv.created_at DESC")->fetchAll();

// ---------- Типы изменений для фильтра ----------
$changeTypes = $pdo->query('SELECT * FROM change_types ORDER BY type_name')->fetchAll();

$title       = 'Военкомат — Панель специалиста';
$page_title  = 'Панель специалиста по воинскому учёту';
$breadcrumbs = ['Главная' => 'index.php', 'Админ-панель' => ''];
$nav_buttons = [
    ['title' => 'Главная', 'url' => 'index.php',  'active' => false],
    ['title' => 'Выход',   'url' => 'logout.php', 'active' => false],
];

ob_start();
?>
<section class="admin-page">

    <?php if ($successMsg): ?><div class="success-message">✅ <?= $successMsg ?></div><?php endif; ?>
    <?php if ($errorMsg): ?><div class="error-message">❌ <?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

    <!-- Статистика -->
    <div class="admin-info">
        <p>Специалист: <strong><?= htmlspecialchars($_SESSION['user_fio']) ?></strong>
           (<?= htmlspecialchars($_SESSION['role_name']) ?>)</p>
        <div class="stats-grid">
            <div class="stat-card"><span class="stat-num"><?= $totalApps ?></span><span class="stat-label">📋 Всего заявок</span></div>
            <div class="stat-card stat-pending"><span class="stat-num"><?= $pendingApps ?></span><span class="stat-label">⏳ Ожидают</span></div>
            <div class="stat-card stat-confirmed"><span class="stat-num"><?= $confirmedApps ?></span><span class="stat-label">✅ Подтверждено</span></div>
            <div class="stat-card stat-reviews"><span class="stat-num"><?= $totalReviews ?></span><span class="stat-label">⭐ Отзывов</span></div>
        </div>
    </div>

    <!-- Отзывы -->
    <div class="admin-section">
        <h3>⭐ Отзывы студентов (<?= $totalReviews ?>)</h3>
        <?php if (empty($reviews)): ?>
            <p class="text-muted">Отзывов пока нет</p>
        <?php else: ?>
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr><th>Дата</th><th>Студент</th><th>Оценка</th><th>Комментарий</th><th>Действие</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $rev): ?>
                            <tr>
                                <td><?= date('d.m.Y', strtotime($rev['created_at'])) ?></td>
                                <td>
                                    <?= htmlspecialchars($rev['user_fio']) ?><br>
                                    <small class="text-muted"><?= htmlspecialchars($rev['user_login']) ?></small>
                                </td>
                                <td>
                                    <div class="review-stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <span class="star <?= $i <= (int)$rev['rating'] ? 'filled' : '' ?>">★</span>
                                        <?php endfor; ?>
                                    </div>
                                </td>
                                <td class="review-comment"><?= nl2br(htmlspecialchars($rev['comment'])) ?></td>
                                <td>
                                    <form method="POST" action="admin.php" style="display:inline" onsubmit="return confirm('Удалить отзыв?');">
                                        <input type="hidden" name="delete_review" value="<?= (int)$rev['id_review'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">🗑</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Заявки -->
    <div class="admin-section">
        <h3>📋 Заявки на изменение данных</h3>

        <div class="filter-bar">
            <form method="GET" action="admin.php" class="filter-form">
                <label for="typeFilter">Тип изменения:</label>
                <select name="type" id="typeFilter" onchange="this.form.submit()">
                    <option value="0" <?= $filterType === 0 ? 'selected' : '' ?>>Все типы</option>
                    <?php foreach ($changeTypes as $ct): ?>
                        <option value="<?= (int)$ct['id_type'] ?>" <?= $filterType === (int)$ct['id_type'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ct['type_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="statusFilter">Статус:</label>
                <select name="status" id="statusFilter" onchange="this.form.submit()">
                    <option value="" <?= $filterStatus === '' ? 'selected' : '' ?>>Все статусы</option>
                    <option value="Ожидает" <?= $filterStatus === 'Ожидает' ? 'selected' : '' ?>>Ожидает</option>
                    <option value="Подтверждено" <?= $filterStatus === 'Подтверждено' ? 'selected' : '' ?>>Подтверждено</option>
                    <option value="Отклонено" <?= $filterStatus === 'Отклонено' ? 'selected' : '' ?>>Отклонено</option>
                </select>

                <button type="submit" class="btn btn-sm">Применить</button>
                <a href="admin.php" class="btn btn-sm btn-secondary">Сбросить</a>
            </form>
        </div>

        <?php if (empty($applications)): ?>
            <p class="text-muted">Заявок не найдено</p>
        <?php else: ?>
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr><th>№</th><th>Студент</th><th>Тип</th><th>Новые данные</th><th>Причина</th><th>Документ</th><th>Статус</th><th>Действие</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <td><?= (int)$app['id_application'] ?></td>
                                <td>
                                    <?= htmlspecialchars($app['user_fio']) ?><br>
                                    <small class="text-muted"><?= htmlspecialchars($app['user_login']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($app['type_name']) ?></td>
                                <td class="review-comment"><?= htmlspecialchars($app['new_data']) ?></td>
                                <td class="review-comment"><?= htmlspecialchars($app['reason']) ?></td>
                                <td>
                                    <?php if ($app['document_path']): ?>
                                        <a href="/DM-VOENCOMAT/<?= htmlspecialchars($app['document_path']) ?>" target="_blank" class="link-primary">📎 Скачать</a>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?= $app['status'] === 'Подтверждено' ? 'confirmed' : ($app['status'] === 'Отклонено' ? 'rejected' : 'pending') ?>">
                                        <?= htmlspecialchars($app['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="admin.php" class="admin-action-form">
                                        <input type="hidden" name="application_id" value="<?= (int)$app['id_application'] ?>">
                                        <select name="status">
                                            <option value="Ожидает" <?= $app['status'] === 'Ожидает' ? 'selected' : '' ?>>Ожидает</option>
                                            <option value="Подтверждено" <?= $app['status'] === 'Подтверждено' ? 'selected' : '' ?>>Подтверждено</option>
                                            <option value="Отклонено" <?= $app['status'] === 'Отклонено' ? 'selected' : '' ?>>Отклонено</option>
                                        </select>
                                        <input type="text" name="admin_comment" placeholder="Комментарий..." value="<?= htmlspecialchars($app['admin_comment'] ?? '') ?>">
                                        <button type="submit" class="btn btn-sm">OK</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&type=<?= $filterType ?>&status=<?= urlencode($filterStatus) ?>" class="page-link">&lt;</a>
                    <?php else: ?>
                        <span class="page-link disabled">&lt;</span>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?= $i ?>&type=<?= $filterType ?>&status=<?= urlencode($filterStatus) ?>"
                           class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>&type=<?= $filterType ?>&status=<?= urlencode($filterStatus) ?>" class="page-link">&gt;</a>
                    <?php else: ?>
                        <span class="page-link disabled">&gt;</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';