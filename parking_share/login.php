<?php
// login.php
// 啟動 Session 以追蹤使用者登入狀態
session_start();
include 'config/db_config.php';

$message = "";

if (isset($_GET['registered'])) {
    $message = "<p style='color: green;'>✅ 註冊成功！請使用您的新帳號登入。</p>";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];

    // 1. 查詢資料庫，找到對應的 email
    // 【修正點：將 password 改為 password_hash】
    $sql = "SELECT user_id, name, password_hash, type FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    
    // 錯誤檢查：檢查 prepare 是否成功
    if ($stmt === FALSE) {
        die("致命錯誤：SQL 預處理失敗 (" . htmlspecialchars($sql) . ") -> 原因: " . $conn->error); 
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // 2. 驗證密碼
        // 【修正點：使用 $user['password_hash'] 進行驗證】
        if (password_verify($password, $user['password_hash'])) {
            // 3. 密碼驗證成功，設定 Session 變數
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_type'] = $user['type']; // 儲存身份：owner 或 renter
            
            // 4. 跳轉到首頁
            header("Location: index.php");
            exit;
        } else {
            $message = "<p style='color: red;'>❌ 密碼錯誤。</p>";
        }
    } else {
        // 找不到此信箱！執行自動跳轉到註冊頁面
        $stmt->close();
        $conn->close();
        
        // 將信箱資訊帶到註冊頁面，並執行跳轉
        header("Location: register.php?email=" . urlencode($email));
        exit;
    }

    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>使用者登入</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container"><h1>使用者登入</h1>
    <?php echo $message; ?>
    <form method="POST" action="login.php">
        <label for="email">信箱 (Email):</label>
        <input type="email" id="email" name="email" required><br><br>

        <label for="password">密碼:</label>
        <input type="password" id="password" name="password" required><br><br>

        <button type="submit">登入</button>
    </form>
    <p>還沒有帳號？<a href="register.php">點此註冊</a></p>
    </div>
</body>
</html>