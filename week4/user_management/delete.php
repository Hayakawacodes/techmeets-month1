<?php
require_once 'db.php';

// POST 以外（URL を直接開いた場合など）は削除せずに一覧に戻す
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// index.php から POST で送られてきた id を整数として受け取る（数字でなければ false）
$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

// id が正しくない場合は一覧に戻す
if ($id === false) {
    header('Location: index.php');
    exit;
}

// プリペアドステートメントで指定 id のユーザーを削除
$conn = getDBConnection();
$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();
$conn->close();

// 削除後は一覧ページに移動
header('Location: index.php');
exit;
