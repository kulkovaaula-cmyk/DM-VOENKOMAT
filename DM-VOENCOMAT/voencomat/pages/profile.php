<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: auth.php'); exit; }
require_once __DIR__ . '/../helpers/db.php';
$pdo = db_connect();

// Получаем данные воинского учёта
$stmt = $pdo->prepare("SELECT md.*, ct.type_name
                       FROM military_data md
                       LEFT JOIN change_types ct ON 1=1
                       WHERE md.user_id = :user_id");
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$militaryData = $stmt->fetch();

// Получаем последние заявки пользователя
$stmt = $pdo->prepare("SELECT a.*, ct.type_name
                       FROM applications a
                       JOIN change_types ct ON a.change_type_id = ct.id_type
                       WHERE a.user_id = :user_id
                       ORDER BY a.created_at DESC LIMIT 5");
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$myApplications = $stmt->fetchAll();

// Обработка отзыва
$reviewSuccess = false;
$reviewError   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $stars   = (int)($_POST['stars'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($stars < 1 || $stars > 5) {
        $reviewError = 'Оценка от 1 до 5';
    } elseif ($comment === '') {
        $reviewError = 'Введите комментарий';
    } else {
        // Проверяем, есть ли уже отзыв
        $stmt = $pdo->prepare("SELECT id_review FROM reviews WHERE user_id = :user_id");
        $stmt->execute([':user_id' => $_SESSION['user_id']]);
        if ($stmt->fetch()) {
            // Обновляем
            $stmt = $pdo->prepare("UPDATE reviews SET rating = :rating, comment = :comment WHERE user_id = :user_id");
            $stmt->execute([':rating' => $stars, ':comment' => $comment, ':user_id' => $_SESSION['user_id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO reviews (user_id, rating, comment) VALUES (:user_id, :rating, :comment)");
            $stmt->execute([':user_id' => $_SESSION['user_id'], ':rating' => $stars, ':comment' => $comment]);
        }
        $reviewSuccess = true;
    }
}

// Получаем существующий отзыв
$stmt = $pdo->prepare("SELECT * FROM reviews WHERE user_id = :user_id");
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$myReview = $stmt->fetch();

// Можно ли оставить отзыв (только если статус Подтверждено)
$canReview = ($militaryData && $militaryData['status'] === 'Подтверждено');

$title       = 'Военкомат — Мои данные';
$page_title  = 'Данные воинского учёта';
$breadcrumbs = ['Главная' => 'index.php', 'Мои данные' => ''];
$nav_buttons = [
    ['title' => 'Новая заявка',   'url' => 'new_application.php', 'active' => false],
    ['title' => 'Выход',          'url' => 'logout.php',          'active' => false],
];

ob_start();
?>
<section class="profile-page">

    <?php if ($reviewSuccess): ?><div class="success-message">✅ Отзыв сохранён!</div><?php endif; ?>
    <?php if ($reviewError): ?><div class="error-message">❌ <?= htmlspecialchars($reviewError) ?></div><?php endif; ?>

    <!-- Данные воинского учёта -->
    <div class="profile-card">
        <h3>🪖 Данные воинского учёта</h3>
        <?php if ($militaryData): ?>
            <div class="data-grid">
                <div class="data-item">
                    <span class="data-label">Номер приписного:</span>
                    <span class="data-value"><?= htmlspecialchars($militaryData['prpisnoy_number'] ?? '—') ?></span>
                </div>
                <div class="data-item">
                    <span class="data-label">Военкомат:</span>
                    <span class="data-value"><?= htmlspecialchars($militaryData['voenkomat'] ?? '—') ?></span>
                </div>
                <div class="data-item">
                    <span class="data-label">Категория годности:</span>
                    <span class="data-value"><?= htmlspecialchars($militaryData['category'] ?? '—') ?></span>
                </div>
                <div class="data-item">
                    <span class="data-label">Дата переосвидетельствования:</span>
                    <span class="data-value"><?= $militaryData['reexam_date'] ? date('d.m.Y', strtotime($militaryData['reexam_date'])) : '—' ?></span>
                </div>
                <div class="data-item">
                    <span class="data-label">Статус проверки:</span>
                    <span class="status-badge status-<?= $militaryData['status'] === 'Подтверждено' ? 'confirmed' : ($militaryData['status'] === 'Отклонено' ? 'rejected' : 'pending') ?>">
                        <?= htmlspecialchars($militaryData['status']) ?>
                    </span>
                </div>
            </div>
        <?php else: ?>
            <p class="text-muted">Данные воинского учёта ещё не внесены</p>
        <?php endif; ?>
    </div>

    <!-- Мои заявки -->
    <div class="profile-card">
        <h3>📋 Мои заявки (<?= count($myApplications) ?>)</h3>
        <?php if (empty($myApplications)): ?>
            <p class="text-muted">У вас нет заявок</p>
        <?php else: ?>
            <div class="applications-list">
                <?php foreach ($myApplications as $app): ?>
                    <div class="application-card">
                        <div class="app-header">
                            <strong><?= htmlspecialchars($app['type_name']) ?></strong>
                            <span class="status-badge status-<?= $app['status'] === 'Подтверждено' ? 'confirmed' : ($app['status'] === 'Отклонено' ? 'rejected' : 'pending') ?>">
                                <?= htmlspecialchars($app['status']) ?>
                            </span>
                        </div>
                        <div class="app-body">
                            <p><strong>Новые данные:</strong> <?= htmlspecialchars($app['new_data']) ?></p>
                            <p><strong>Причина:</strong> <?= htmlspecialchars($app['reason']) ?></p>
                            <?php if ($app['admin_comment']): ?>
                                <p class="admin-comment"><strong>Комментарий специалиста:</strong> <?= htmlspecialchars($app['admin_comment']) ?></p>
                            <?php endif; ?>
                            <small class="text-muted">Подана: <?= date('d.m.Y H:i', strtotime($app['created_at'])) ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Отзыв -->
    <div class="profile-card">
        <h3>⭐ Отзыв о работе специалиста</h3>
        <?php if ($canReview): ?>
            <?php if ($myReview): ?>
                <div class="review-display">
                    <div class="review-stars">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <span class="star <?= $i <= (int)$myReview['rating'] ? 'filled' : '' ?>">★</span>
                        <?php endfor; ?>
                    </div>
                    <p><?= nl2br(htmlspecialchars($myReview['comment'])) ?></p>
                    <small class="text-muted">Оставлен: <?= date('d.m.Y', strtotime($myReview['created_at'])) ?></small>
                </div>
            <?php else: ?>
                <form method="POST" action="profile.php" class="auth-form review-form">
                    <div class="form-group">
                        <label>Оценка (1-5):</label>
                        <input type="number" name="stars" min="1" max="5" value="5" required>
                    </div>
                    <div class="form-group">
                        <label>Комментарий:</label>
                        <textarea name="comment" rows="3" placeholder="Ваш отзыв о работе специалиста..." required></textarea>
                    </div>
                    <button type="submit" name="submit_review" class="btn btn-primary">Отправить отзыв</button>
                </form>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-muted">Отзыв можно оставить после подтверждения данных специалистом</p>
        <?php endif; ?>
    </div>

</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';