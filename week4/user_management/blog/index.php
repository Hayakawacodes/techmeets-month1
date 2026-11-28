<?php
require_once 'db.php';
$conn = getDBConnection();

// 記事を投稿日時の新しい順に取得
$sql = "SELECT id, title, content, author, created_at
        FROM posts
        ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();

// HTMLエスケープ用の短縮関数（NULL の場合は空文字にする）
function h($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// 本文を先頭から指定文字数で切り出す（長い場合は末尾に「…」を付ける）
function excerpt($text, $length = 100) {
    $text = $text ?? '';
    if (mb_strlen($text, 'UTF-8') <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length, 'UTF-8') . '…';
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>ブログ</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <h1>記事一覧</h1>
    <a href="create.php">新規投稿</a>

    <?php if ($result->num_rows === 0): ?>
        <p>投稿された記事はありません。</p>
    <?php endif; ?>

    <?php while ($row = $result->fetch_assoc()): ?>
    <article>
        <h2>
            <a href="show.php?id=<?php echo h($row['id']); ?>"><?php echo h($row['title']); ?></a>
        </h2>
        <p>
            投稿者: <?php echo h($row['author']); ?>
            ／ 投稿日時: <?php echo h($row['created_at']); ?>
        </p>
        <p><?php echo nl2br(h(excerpt($row['content']))); ?></p>
    </article>
    <?php endwhile; ?>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>
