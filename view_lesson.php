<?php
session_start();
require 'dp.php';

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) { header("Location: login.php"); exit; }

$lesson_id = (int)($_GET['id'] ?? 0);
if ($lesson_id <= 0) die("Урок не найден");

$stmt = $pdo->prepare("SELECT * FROM lessons WHERE id = ?");
$stmt->execute([$lesson_id]);
$lesson = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$lesson) die("Урок не найден");

$access_check = $pdo->prepare("
    SELECT id FROM orders
    WHERE user_id = ? AND product_id = ? AND status = 'paid'
    LIMIT 1
");
$access_check->execute([$user_id, (int)$lesson['course_id']]);
$has_access = (bool)$access_check->fetchColumn();

if ($has_access) {
    echo "<h1>" . htmlspecialchars($lesson['title']) . "</h1>";
    echo "<video src='" . htmlspecialchars($lesson['video_url']) . "' controls></video>";
} else {
    echo "<h1>Доступ закрыт</h1>";
    echo "<p>Чтобы посмотреть этот урок, купите курс.</p>";
    echo "<a href='buy_course.php?id=" . (int)$lesson['course_id'] . "'>Купить курс</a>";
}
