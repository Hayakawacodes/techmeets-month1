<?php
require_once 'db.php';
$conn = getDBConnection();

// 全ユーザーを登録日の新しい順に取得
$query = "SELECT id, username, email, age, created_at FROM users ORDER BY created_at DESC";
$result = $conn->query($query);

// HTMLエスケープ用の短縮関数（NULL の場合は空文字にする）
function h($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>ユーザー管理システム</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>ユーザー一覧</h1>
    <a href="create.php">新規ユーザー登録</a>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>ユーザー名</th>
                <th>メール</th>
                <th>年齢</th>
                <th>登録日</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows === 0): ?>
            <tr>
                <td colspan="6">登録されているユーザーはいません。</td>
            </tr>
            <?php endif; ?>

            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo h($row['id']); ?></td>
                <td><?php echo h($row['username']); ?></td>
                <td><?php echo h($row['email']); ?></td>
                <td><?php echo h($row['age']); ?></td>
                <td><?php echo h($row['created_at']); ?></td>
                <td>
                    <form action="edit.php" method="get" style="display:inline;">
                        <input type="hidden" name="id" value="<?php echo h($row['id']); ?>">
                        <button type="submit" class="btn-edit">編集</button>
                    </form>
                    <form action="delete.php" method="post" style="display:inline;" onsubmit="return confirm('本当に削除しますか？');">
                        <input type="hidden" name="id" value="<?php echo h($row['id']); ?>">
                        <button type="submit" class="btn-delete">削除</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</body>
</html>
<?php
$conn->close();
?>
