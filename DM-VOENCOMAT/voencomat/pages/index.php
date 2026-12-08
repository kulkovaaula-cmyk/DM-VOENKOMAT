<?php
session_start();

$title       = 'Военкомат — Главная';
$page_title  = '';
$breadcrumbs = ['Главная' => ''];

if (!empty($_SESSION['user_id'])) {
    $nav_buttons = [
        ['title' => 'Мои данные',     'url' => 'profile.php',         'active' => false],
        ['title' => 'Новая заявка',   'url' => 'new_application.php', 'active' => false],
        ['title' => 'Выход',          'url' => 'logout.php',          'active' => false],
    ];
} else {
    $nav_buttons = [
        ['title' => 'Регистрация', 'url' => 'register.php', 'active' => false],
        ['title' => 'Вход',        'url' => 'auth.php',     'active' => false],
    ];
}

require_once __DIR__ . '/../helpers/db.php';
$pdo = db_connect();

$news = $pdo->query("SELECT * FROM news WHERE is_active = 1 ORDER BY published_at DESC LIMIT 3")->fetchAll();

ob_start();
?>

<section class="hero">
    <div class="hero-inner">
        <h2 class="hero-title">Портал «Военкомат»</h2>
        <p class="hero-text">
            Информационная система для ведения воинского учёта студентов техникума.
            Подавайте заявки на изменение данных, отслеживайте статус и получайте обратную связь от специалиста.
        </p>

        <div class="slider" id="mainSlider">
            <button type="button" class="slider-arrow slider-prev" id="sliderPrev" aria-label="Предыдущий слайд">&#10094;</button>
            <div class="slider-track" id="sliderTrack">
                <img src="/DM-VOENCOMAT/voencomat/media/1.jpg" alt="Слайд 1" class="slider-image">
                <img src="/DM-VOENCOMAT/voencomat/media/2.jpg" alt="Слайд 2" class="slider-image">
                <img src="/DM-VOENCOMAT/voencomat/media/3.jpg" alt="Слайд 3" class="slider-image">
                <img src="/DM-VOENCOMAT/voencomat/media/4.jpg" alt="Слайд 4" class="slider-image">
                <img src="/DM-VOENCOMAT/voencomat/media/5.jpg" alt="Слайд 5" class="slider-image">
                <img src="/DM-VOENCOMAT/voencomat/media/6.jpg" alt="Слайд 6" class="slider-image">
            </div>
            <button type="button" class="slider-arrow slider-next" id="sliderNext" aria-label="Следующий слайд">&#10095;</button>
            <div class="slider-dots" id="sliderDots">
                <span class="dot active" data-slide="0"></span>
                <span class="dot" data-slide="1"></span>
                <span class="dot" data-slide="2"></span>
                <span class="dot" data-slide="3"></span>
                <span class="dot" data-slide="4"></span>
                <span class="dot" data-slide="5"></span>
            </div>
        </div>
    </div>
</section>

<section class="news-section">
    <h2 class="section-title">📰 Новости</h2>
    <div class="news-grid">
        <?php foreach ($news as $item): ?>
            <div class="news-card">
                <h3><?= htmlspecialchars($item['title']) ?></h3>
                <p><?= htmlspecialchars($item['content']) ?></p>
                <small class="text-muted"><?= date('d.m.Y', strtotime($item['published_at'])) ?></small>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="info-section">
    <h2 class="section-title">📌 Как это работает</h2>
    <div class="info-grid">
        <div class="info-card">
            <div class="info-icon">1️⃣</div>
            <h3>Регистрация</h3>
            <p>Создайте аккаунт, указав ФИО и контактные данные</p>
        </div>
        <div class="info-card">
            <div class="info-icon">2️⃣</div>
            <h3>Просмотр данных</h3>
            <p>Проверьте актуальные данные воинского учёта в личном кабинете</p>
        </div>
        <div class="info-card">
            <div class="info-icon">3️⃣</div>
            <h3>Подача заявки</h3>
            <p>Заполните заявку на изменение данных и приложите скан документа</p>
        </div>
        <div class="info-card">
            <div class="info-icon">4️⃣</div>
            <h3>Проверка специалистом</h3>
            <p>Специалист по воинскому учёту рассмотрит заявку и изменит статус</p>
        </div>
    </div>
</section>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';