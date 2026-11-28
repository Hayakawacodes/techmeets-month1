<?php
require_once 'db.php';

// HTMLエスケープ用の短縮関数（NULL の場合は空文字にする）
function h($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// index.php から送られてきた id を整数として受け取る（数字でなければ false）
// ※ form に action を書かないので、POST のときも URL の ?id=... がそのまま残る
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($id === false) {
    header('Location: index.php');
    exit;
}

$errors = [];
$conn   = getDBConnection();

// 編集対象のユーザーを取得（プリペアドステートメント）
$stmt = $conn->prepare("SELECT id, username, email, age FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user   = $result->fetch_assoc();
$stmt->close();

// ユーザーが存在しない場合は一覧に戻す
if (!$user) {
    $conn->close();
    header('Location: index.php');
    exit;
}

// フォームに表示する値（最初は DB の現在の値）
$username = $user['username'];
$email    = $user['email'];
$age      = (string)$user['age'];

// フォームが送信されたとき（POSTリクエスト）
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $age      = trim($_POST['age'] ?? '');

    // 入力チェック（create.php と同じルール）
    if ($username === '') {
        $errors[] = 'ユーザー名を入力してください。';
    } elseif (!preg_match('/\A.{1,50}\z/us', $username)) {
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

    // エラーがなければ更新する（プリペアドステートメント）
    if (empty($errors)) {
        $ageInt = (int)$age;

        try {
            $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, age = ? WHERE id = ?");
            $stmt->bind_param("ssii", $username, $email, $ageInt, $id);
            $stmt->execute();
            $stmt->close();
            $conn->close();

            // 更新成功したら一覧ページに戻る
            header('Location: index.php');
            exit;
        } catch (mysqli_sql_exception $e) {
            // 1062 = UNIQUE制約違反（他のユーザーと同じユーザー名かメールアドレス）
            if ($e->getCode() === 1062) {
                $errors[] = 'このユーザー名またはメールアドレスは既に登録されています。';
            } else {
                $errors[] = '更新に失敗しました: ' . $e->getMessage();
            }
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>ユーザー編集</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>ユーザー編集</h1>
    <a href="index.php">← 一覧に戻る</a>

    <?php if (!empty($errors)): ?>
    <ul class="error">
        <?php foreach ($errors as $error): ?>
        <li><?php echo h($error); ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <!-- value には「POSTで送られた値」か「DBから取得した現在の値」を表示する -->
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
        <button type="submit" class="btn-edit">更新する</button>
    </form>
</body>
</html>
