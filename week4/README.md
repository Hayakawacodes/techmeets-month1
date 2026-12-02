# ユーザー管理システム（week4）

## 概要

PHP と MySQL で作った、ユーザー情報の登録・一覧・編集・削除（CRUD）ができる Web アプリです。
MySQL と phpMyAdmin は Docker（docker-compose）で起動し、PHP は手元の PHP で動かします。

## 機能

| 機能 | ファイル | 内容 |
| --- | --- | --- |
| 一覧表示 | `index.php` | 全ユーザーを登録日の新しい順に表示。0件のときはメッセージを表示 |
| 新規登録 | `create.php` | ユーザー名・メールアドレス・年齢を入力して登録 |
| 編集 | `edit.php` | 一覧の「編集」から、選んだユーザーの情報を更新 |
| 削除 | `delete.php` | 一覧の「削除」から、確認ダイアログを出したうえで削除 |

入力チェック（登録・編集で共通）

- ユーザー名：必須、50文字以内（日本語も1文字として数える）
- メールアドレス：必須、メール形式、100文字以内
- 年齢：必須、0〜150 の整数
- メールアドレスが既に登録されている場合はエラーメッセージを表示
- エラー時は入力した値をフォームに残したまま再表示

## 使用技術

- PHP（mysqli 拡張を使用。8.1 以上を想定）
- MySQL 8.0（Docker イメージ `mysql:8.0`）
- phpMyAdmin（Docker イメージ `phpmyadmin/phpmyadmin`）
- Docker / Docker Compose
- HTML / CSS

## ファイル構成

```
week4/
├── README.md             … このファイル
├── docker-compose.yml    … MySQL と phpMyAdmin のコンテナ定義
├── create_users.sql      … users テーブルを作る SQL
├── db_test.php           … DB に接続できるか確認するためのテスト用ファイル
└── user_management/
    ├── db.php            … DB 接続情報と接続用の関数 getDBConnection()
    ├── index.php         … ユーザー一覧
    ├── create.php        … 新規登録フォームと登録処理
    ├── edit.php          … 編集フォームと更新処理
    ├── delete.php        … 削除処理（POST のみ受け付け）
    └── style.css         … 見た目のスタイル
```

### Docker の構成（docker-compose.yml）

| サービス | コンテナ名 | ポート | 内容 |
| --- | --- | --- | --- |
| db | `week4_db` | 3306 | MySQL 8.0。データベース `myapp_db` を作成。root パスワードは `root` |
| phpmyadmin | `week4_phpmyadmin` | 8080 | ブラウザから DB を操作できる管理画面 |

DB のデータは名前付きボリューム `db_data` に保存されるので、コンテナを止めても消えません。

## セキュリティ対策

| 対策 | 内容 |
| --- | --- |
| SQL インジェクション対策 | DB に値を渡す SQL（登録・取得・更新・削除）はすべてプリペアドステートメント（`prepare` + `bind_param`）を使用 |
| XSS 対策 | 画面に出す値はすべて `h()` 関数（`htmlspecialchars` / `ENT_QUOTES` / UTF-8）でエスケープ |
| 入力値の検証 | ブラウザ側（`maxlength` / `type="email"` / `min`・`max`）だけでなく、PHP 側でも必須・文字数・形式・範囲をチェック |
| ID の検証 | `edit.php` / `delete.php` で受け取る id は `filter_var(..., FILTER_VALIDATE_INT)` で整数かチェックし、不正なら一覧に戻す |
| 削除は POST のみ | `delete.php` は POST 以外のリクエストでは削除せず一覧に戻す（URL を開いただけで削除されない） |
| 削除前の確認 | 削除ボタンを押すと確認ダイアログを表示 |
| 重複登録の防止 | メールアドレスに UNIQUE 制約を付け、重複時（エラーコード 1062）はわかりやすいメッセージを表示 |
| 文字コード | DB 接続とテーブルを `utf8mb4` に統一し、文字化けを防止 |

ブランチの練習で追記しました。