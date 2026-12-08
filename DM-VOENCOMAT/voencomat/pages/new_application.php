<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id'])) { header('Location: auth.php'); exit; }
require_once __DIR__ . '/../helpers/db.php';
$pdo = db_connect();

$errors = [];
$success = false;
$changeTypeId = $newData = $reason = '';

$changeTypes = $pdo->query('SELECT * FROM change_types ORDER BY id_type')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $changeTypeId = (int)($_POST['change_type_id'] ?? 0);
    $newData      = trim($_POST['new_data'] ?? '');
    $reason       = trim($_POST['reason'] ?? '');

    if ($changeTypeId <= 0) $errors['change_type_id'] = 'Выберите тип изменения';
    if ($newData === '') $errors['new_data'] = 'Введите новые данные';
    if ($reason === '') $errors['reason'] = 'Укажите причину изменения';

    // ===== ОБРАБОТКА ФАЙЛА =====
    $documentPath = null;

    if (isset($_FILES['document'])) {
        // Отладка: что реально пришло
        error_log('FILES: ' . print_r($_FILES['document'], true));

        if ($_FILES['document']['error'] === UPLOAD_ERR_NO_FILE) {
            // Файл не выбран — это не ошибка, файл необязателен
            $documentPath = null;
        } elseif ($_FILES['document']['error'] !== UPLOAD_ERR_OK) {
            $errors['document'] = 'Ошибка загрузки (код: ' . $_FILES['document']['error'] . ')';
        } else {
            $file = $_FILES['document'];
            $allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
            $maxSize = 10 * 1024 * 1024; // 10 МБ

            if (!in_array($file['type'], $allowedTypes)) {
                $errors['document'] = 'Допустимы только PDF, JPG, PNG';
            } elseif ($file['size'] > $maxSize) {
                $errors['document'] = 'Файл не должен превышать 10 МБ';
            } else {
                // ПРАВИЛЬНЫЙ ПУТЬ: два уровня вверх (pages -> voencomat -> DM-VOENCOMAT)
                $uploadDir = __DIR__ . '/../../uploads/';

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $fileName = 'doc_' . time() . '_' . uniqid() . '.' . $ext;
                $targetPath = $uploadDir . $fileName;

                if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                    // Путь для сохранения в БД (относительный)
                    $documentPath = 'uploads/' . $fileName;
                } else {
                    $errors['document'] = 'Не удалось сохранить файл. Проверьте права и SELinux.';
                }
            }
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO applications (user_id, change_type_id, new_data, reason, document_path, status)
                                   VALUES (:user_id, :change_type_id, :new_data, :reason, :document_path, 'Ожидает')");
            $stmt->execute([
                ':user_id'        => $_SESSION['user_id'],
                ':change_type_id' => $changeTypeId,
                ':new_data'       => $newData,
                ':reason'         => $reason,
                ':document_path'  => $documentPath,
            ]);
            $success = true;
            $changeTypeId = $newData = $reason = '';
        } catch (PDOException $e) {
            $errors['db'] = 'Ошибка БД: ' . $e->getMessage();
        }
    }
}

$title       = 'Военкомат — Новая заявка';
$page_title  = 'Заявка на изменение данных';
$breadcrumbs = ['Главная' => 'index.php', 'Мои данные' => 'profile.php', 'Новая заявка' => ''];
$nav_buttons = [
    ['title' => 'Мои данные', 'url' => 'profile.php', 'active' => false],
    ['title' => 'Выход',      'url' => 'logout.php',  'active' => false],
];

ob_start();
?>
<section class="new-application-page">
    <div class="form-wrapper">
        <?php if ($success): ?>
            <div class="success-message">
                <p>✅ Заявка успешно отправлена на рассмотрение!</p>
                <p><a href="profile.php">Просмотреть мои заявки</a></p>
            </div>
        <?php else: ?>
        <?php if (!empty($errors['db'])): ?>
            <div class="error-message">❌ <?= htmlspecialchars($errors['db']) ?></div>
        <?php endif; ?>
        <form class="auth-form" method="POST" action="new_application.php" enctype="multipart/form-data" novalidate>
            <div class="form-group">
                <label for="change_type_id">📋 Тип изменения</label>
                <select id="change_type_id" name="change_type_id"
                        class="<?= isset($errors['change_type_id']) ? 'is-invalid' : '' ?>" required>
                    <option value="">-- Выберите тип --</option>
                    <?php foreach ($changeTypes as $ct): ?>
                        <option value="<?= (int)$ct['id_type'] ?>"
                            <?= (int)$changeTypeId === (int)$ct['id_type'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ct['type_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['change_type_id'])): ?>
                    <span class="error-text"><?= htmlspecialchars($errors['change_type_id']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="new_data">📝 Новые данные</label>
                <textarea id="new_data" name="new_data" rows="4"
                          placeholder="Введите новые данные..."
                          class="<?= isset($errors['new_data']) ? 'is-invalid' : '' ?>"
                          required><?= htmlspecialchars($newData) ?></textarea>
                <?php if (!empty($errors['new_data'])): ?>
                    <span class="error-text"><?= htmlspecialchars($errors['new_data']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="reason">💬 Причина изменения</label>
                <textarea id="reason" name="reason" rows="3"
                          placeholder="Укажите причину изменения..."
                          class="<?= isset($errors['reason']) ? 'is-invalid' : '' ?>"
                          required><?= htmlspecialchars($reason) ?></textarea>
                <?php if (!empty($errors['reason'])): ?>
                    <span class="error-text"><?= htmlspecialchars($errors['reason']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="document">📎 Скан документа (PDF/JPG/PNG, до 10 МБ)</label>
                <input type="file" id="document" name="document"
                       accept=".pdf,.jpg,.jpeg,.png"
                       class="<?= isset($errors['document']) ? 'is-invalid' : '' ?>">
                <?php if (!empty($errors['document'])): ?>
                    <span class="error-text"><?= htmlspecialchars($errors['document']) ?></span>
                <?php endif; ?>
                <small class="text-muted">Допустимые форматы: PDF, JPG, PNG. Максимальный размер: 10 МБ.</small>
            </div>

            <button type="submit" class="btn btn-primary btn-block">📤 Отправить заявку</button>
            <p class="auth-hint">
                Уже есть заявка?<br>
                <a href="profile.php">Просмотреть мои заявки</a>
            </p>
        </form>
        <?php endif; ?>
    </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';