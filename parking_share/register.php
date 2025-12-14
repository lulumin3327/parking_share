<?php
// register.php
// 載入資料庫連線設定
include 'config/db_config.php';

$message = "";
$prefill_email = "";

// 檢查 URL 中是否有 email 參數，如果有則預填 (來自 login.php 的跳轉)
if (isset($_GET['email'])) {
    $prefill_email = htmlspecialchars($_GET['email']);
    $message = "<p style='color: blue;'>此信箱尚未註冊，請完成註冊流程。</p>";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. 取得並清潔使用者輸入
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password']; 
    $type = $conn->real_escape_string($_POST['type']); // 'owner' 或 'renter'

    // 2. 密碼雜湊 (Hashing)
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // 3. 建立 SQL 語句
    // 【修正點：將 password 改為 password_hash】
    $sql = "INSERT INTO users (name, email, password_hash, type) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    // 錯誤檢查：檢查 prepare 是否成功
    if ($stmt === FALSE) {
        // 如果 prepare 失敗，則 $conn->error 會包含具體原因
        die("致命錯誤：SQL 預處理失敗 (" . htmlspecialchars($sql) . ") -> 原因: " . $conn->error); 
    }
    
    // 4. 綁定參數並執行
    $stmt->bind_param("ssss", $name, $email, $hashed_password, $type);

    if ($stmt->execute()) {
        $message = "<p style='color: green;'>✅ 註冊成功！歡迎加入。</p>";
        // 註冊成功後跳轉到登入頁面
        header("Location: login.php?registered=true");
        exit;
    } else {
        // 檢查是否是 UNIQUE 錯誤（例如信箱重複）
        if ($conn->errno == 1062) {
            $message = "<p style='color: red;'>❌ 註冊失敗：此信箱已被註冊。</p>";
        } else {
            $message = "<p style='color: red;'>❌ 註冊失敗: " . $stmt->error . "</p>";
        }
    }

    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>使用者註冊</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container"><h1>新使用者註冊</h1>
    <?php echo $message; ?>
    <form method="POST" action="register.php">
        <label for="name">名稱:</label>
        <input type="text" id="name" name="name" required><br><br>

        <label for="email">信箱 (Email):</label>
        <input type="email" id="email" name="email" value="<?php echo $prefill_email; ?>" required><br><br>

        <label for="password">密碼:</label>
        <input type="password" id="password" name="password" required><br><br>

        <label for="type">身份:</label>
        <select id="type" name="type" required>
            <option value="renter">租用者 (Renter)</option>
            <option value="owner">車位擁有者 (Owner)</option>
        </select><br><br>

        <button type="submit">註冊</button>
    </form>
    <p>已經有帳號？<a href="login.php">點此登入</a></p>
    </div>
</body>
</html>