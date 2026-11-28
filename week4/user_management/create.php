<?php
require_once 'db.php';

// HTMLエスケープ用の短縮関数（NULL の場合は空文字にする）
function h($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$errors   = [];
$username = '';
$email    = '';
$age      = '';

// フォームが送信されたとき（POSTリクエスト）
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $age      = trim($_POST['age'] ?? '');

    // 入力チェック（未入力の項目ごとにメッセージを出す）
    if ($username === '') {
        $errors[] = 'ユーザー名を入力してください。';
    } elseif (!preg_match('/\A.{1,50}\z/us', $username)) { // 50文字以内か（日本語も1文字として数える）
        $errors[] = 'ユーザー名は50文字以内で入力してください。';
    }
    if ($email === '') {
        $errors[] = 'メールアドレスを入力してください。';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $errors[] = 'メールアドレスの形式が正しくありません。';
    }
    if ($age === '') {
        $errors[] = '年齢を入力してください。';
    } elseif (!ctype_digit($age) || (int)$age > 150) {
        $errors[] = '年齢は0〜150の整数で入力してください。';
    }

    // エラーがなければ登録する
    if (empty($errors)) {
        $conn = getDBConnection();
        $ageInt = (int)$age;

        try {
            $stmt = $conn->prepare("INSERT INTO users (username, email, age) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $username, $email, $ageInt);
            $stmt->execute();
            $stmt->close();
            $conn->close();

            // 登録成功したら一覧ページに移動する
            header('Location: index.php');
            exit;
        } catch (mysqli_sql_exception $e) {
            // 1062 = UNIQUE制約違反（同じユーザー名かメールアドレスが既にある）
            if ($e->getCode() === 1062) {
                $errors[] = 'このユーザー名またはメールアドレスは既に登録されています。';
            } else {
                $errors[] = '登録に失敗しました: ' . $e->getMessage();
            }
            $conn->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>ユーザー登録</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>新規ユーザー登録</h1>
    <a href="index.php">← 一覧に戻る</a>

    <?php if (!empty($errors)): ?>
    <ul class="error">
        <?php foreach ($errors as $error): ?>
        <li><?php echo h($error); ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <form method="POST">
        <label>ユーザー名:
            <input type="text" name="username" maxlength="50" value="<?php echo h($username); ?>">
        </label><br>
        <label>メール:
            <input type="email" name="email" maxlength="100" value="<?php echo h($email); ?>">
        </label><br>
        <label>年齢:
            <input type="number" name="age" min="0" max="150" value="<?php echo h($age); ?>">
        </label><br>
        <button type="submit" class="btn-create">登録する</button>
    </form>
</body>
</html>
