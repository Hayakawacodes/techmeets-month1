<?php
require_once 'db.php';

// HTMLエスケープ用の短縮関数（NULL の場合は空文字にする）
function h($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// index.php から GET で送られてきた id を整数として受け取る（数字でなければ false）
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

$post = null;

// id が正しい場合だけデータベースから記事を探す
if ($id !== false) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id, title, content, author, created_at, updated_at
                            FROM posts
                            WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $post = $result->fetch_assoc(); // 見つからなければ null
    $stmt->close();
    $conn->close();
}

// 記事が見つからない場合はステータスコード 404 を返す
if ($post === null) {
    http_response_code(404);
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title><?php echo $post ? h($post['title']) : '記事が見つかりません'; ?></title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <a href="index.php">← 記事一覧に戻る</a>

    <?php if ($post === null): ?>
        <h1>記事が見つかりません</h1>
        <p>指定された記事は存在しないか、削除された可能性があります。</p>
    <?php else: ?>
    <article>
        <h1><?php echo h($post['title']); ?></h1>
        <p>
            投稿者: <?php echo h($post['author']); ?>
            ／ 投稿日時: <?php echo h($post['created_at']); ?>
            ／ 更新日時: <?php echo h($post['updated_at']); ?>
        </p>

        <!-- nl2br で本文の改行を <br> に変換して、そのまま表示する -->
        <p><?php echo nl2br(h($post['content'])); ?></p>

        <form action="edit.php" method="get" style="display:inline;">
            <input type="hidden" name="id" value="<?php echo h($post['id']); ?>">
            <button type="submit" class="btn-edit">編集</button>
        </form>
        <form action="delete.php" method="post" style="display:inline;" onsubmit="return confirm('本当に削除しますか？');">
            <input type="hidden" name="id" value="<?php echo h($post['id']); ?>">
            <button type="submit" class="btn-delete">削除</button>
        </form>
    </article>
    <?php endif; ?>
</body>
</html>
