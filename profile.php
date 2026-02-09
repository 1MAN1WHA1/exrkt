<?php
session_start();
require 'dp.php';

// CSRF (нужно, т.к. delete_order.php ожидает csrf_token)
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Получаем заказы пользователя + данные товара (включая is_course и product_id)
$sql = "
SELECT 
    orders.id,
    orders.product_id,
    orders.created_at,
    orders.status,
    products.title,
    products.price,
    products.is_course
FROM orders
JOIN products ON products.id = orders.product_id
WHERE orders.user_id = ?
ORDER BY orders.id DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Функция: красивое имя статуса
function renderStatus(string $status): string {
    return match ($status) {
        'paid' => 'Оплачен',
        'new'  => 'Новый',
        default => $status,
    };
}

// Функция: bootstrap-класс для бейджа статуса
function statusBadgeClass(string $status): string {
    return match ($status) {
        'paid' => 'bg-success',
        'new'  => 'bg-secondary',
        default => 'bg-dark',
    };
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Личный кабинет</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <!-- Навигация -->
    <div class="d-flex justify-content-between mb-3">
        <a href="index.php" class="btn btn-secondary">&larr; Назад на главную</a>
        <a href="change_password.php" class="btn btn-warning">Сменить пароль</a>
    </div>

    <h2>Мои заказы</h2>

    <?php if (empty($orders)): ?>
        <p>Вы пока не сделали ни одного заказа.</p>
    <?php endif; ?>

    <?php foreach ($orders as $order): ?>
        <?php
            $isCourse = (int)($order['is_course'] ?? 0) === 1;

            // "Подробнее":
            // - если это курс: ведём на course.php (страница курса проверит paid-доступ)
            // - если обычный товар: как раньше, order_details.php по id заказа
            $detailsUrl = $isCourse
                ? "course.php?id=" . (int)$order['product_id']
                : "order_details.php?id=" . (int)$order['id'];

            // Если это курс и заказ НЕ оплачен — можно сразу вести на оплату
            if ($isCourse && $order['status'] !== 'paid') {
                $detailsUrl = "buy_course.php?id=" . (int)$order['product_id'];
            }
        ?>

        <div class="card mb-3 shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-1">
                        <?= htmlspecialchars($order['title']) ?>
                        <?php if ($isCourse): ?>
                            <span class="badge bg-warning text-dark ms-2">Курс</span>
                        <?php endif; ?>
                    </h5>
                    <small class="text-muted">
                        <?= htmlspecialchars($order['created_at']) ?>
                    </small>
                    <div class="mt-2">
                        <span class="badge <?= statusBadgeClass((string)$order['status']) ?>">
                            <?= htmlspecialchars(renderStatus((string)$order['status'])) ?>
                        </span>
                    </div>
                </div>

                <div class="text-end">
                    <strong><?= htmlspecialchars($order['price']) ?> ₽</strong><br>

                    <a href="<?= htmlspecialchars($detailsUrl) ?>" class="btn btn-outline-primary btn-sm mt-2">
                        Подробнее
                    </a>

                    <!-- Кнопка удаления -->
                    <form action="delete_order.php" method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                        <button type="submit"
                                class="btn btn-danger btn-sm mt-2"
                                onclick="return confirm('Вы уверены, что хотите удалить этот заказ?');">
                            Удалить
                        </button>
                    </form>

                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

</body>
</html>
