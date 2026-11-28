<?php
require_once 'db.php';

// HTMLエスケープ用の短縮関数（NULL の場合は空文字にする）
function h($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// show.php から送られてきた id を整数として受け取る（数字でなければ false）
// ※ form に action を書かないので、POST のときも URL の ?id=... がそのまま残る
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

// id が正しくない場合は一覧に戻す
if ($id === false) {
    header('Location: index.php');
    exit;
}

$errors = [];
$conn   = getDBConnection();

// 編集対象の記事を取得（プリペアドステートメント）
$stmt = $conn->prepare("SELECT id, title, content, author FROM posts WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$post   = $result->fetch_assoc();
$stmt->close();

// 記事が存在しない場合は show.php に送り、「記事が見つかりません」を表示させる
if (!$post) {
    $conn->close();
    header('Location: show.php?id=' . $id);
    exit;
}

// フォームに表示する値（最初は DB の現在の値）
$title   = $post['title'];
$content = $post['content'];
$author  = $post['author'];

// フォームが送信されたとき（POSTリクエスト）
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $author  = trim($_POST['author'] ?? '');

    // 入力チェック（create.php と同じルール）
    if ($title === '') {
        $errors[] = 'タイトルを入力してください。';
    }
    if ($content === '') {
        $errors[] = '本文を入力してください。';
    }
    if ($author === '') {
        $errors[] = '投稿者を入力してください。';
    }

    // エラーがなければ更新する（プリペアドステートメント）
    // updated_at も現在日時で更新する
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("UPDATE posts
                                    SET title = ?, content = ?, author = ?, updated_at = CURRENT_TIMESTAMP
                                    WHERE id = ?");
            $stmt->bind_param("sssi", $title, $content, $author, $id);
            $stmt->execute();
            $stmt->close();
            $conn->close();

            // 更新成功したら記事詳細ページに戻る
            header('Location: show.php?id=' . $id);
            exit;
        } catch (mysqli_sql_exception $e) {
            $errors[] = '更新に失敗しました: ' . $e->getMessage();
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>記事の編集</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <h1>記事の編集</h1>
    <a href="show.php?id=<?php echo h($id); ?>">← 記事に戻る</a>

    <?php if (!empty($errors)): ?>
    <ul class="error">
        <?php foreach ($errors as $error): ?>
        <li><?php echo h($error); ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <!-- value には「POSTで送られた値」か「DBから取得した現在の値」を表示する -->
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
        <button type="submit" class="btn-edit">更新する</button>
    </form>
</body>
</html>
