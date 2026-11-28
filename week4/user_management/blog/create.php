<?php
require_once 'db.php';

// HTMLエスケープ用の短縮関数（NULL の場合は空文字にする）
function h($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$errors  = [];
$title   = '';
$content = '';
$author  = '';

// フォームが送信されたとき（POSTリクエスト）
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $author  = trim($_POST['author'] ?? '');

    // 入力チェック（未入力の項目ごとにメッセージを出す）
    if ($title === '') {
        $errors[] = 'タイトルを入力してください。';
    }
    if ($content === '') {
        $errors[] = '本文を入力してください。';
    }
    if ($author === '') {
        $errors[] = '投稿者を入力してください。';
    }

    // エラーがなければ登録する
    if (empty($errors)) {
        $conn = getDBConnection();

        try {
            $stmt = $conn->prepare("INSERT INTO posts (title, content, author) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $title, $content, $author);
            $stmt->execute();
            $stmt->close();
            $conn->close();

            // 登録成功したら一覧ページに移動する
            header('Location: index.php');
            exit;
        } catch (mysqli_sql_exception $e) {
            $errors[] = '登録に失敗しました: ' . $e->getMessage();
            $conn->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>新規投稿</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <h1>新規投稿</h1>
    <a href="index.php">← 記事一覧に戻る</a>

    <?php if (!empty($errors)): ?>
    <ul class="error">
        <?php foreach ($errors as $error): ?>
        <li><?php echo h($error); ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <form method="POST">
        <label>タイトル:
            <input type="text" name="title" value="<?php echo h($title); ?>">
        </label><br>
        <label>本文:<br>
            <textarea name="content" rows="10" cols="60"><?php echo h($content); ?></textarea>
        </label><br>
        <label>投稿者:
            <input type="text" name="author" value="<?php echo h($author); ?>">
        </label><br>
        <button type="submit" class="btn-create">投稿する</button>
    </form>
</body>
</html>
