<?php
// config/db_config.php
$servername = "localhost";
$username = "root"; // XAMPP 預設使用者名稱
$password = "";     // XAMPP 預設密碼 (通常為空)
$dbname = "parking_share"; // 您的資料庫名稱

// 建立資料庫連線
$conn = new mysqli($servername, $username, $password, $dbname);

// 檢查連線是否成功
if ($conn->connect_error) {
    die("連線失敗: " . $conn->connect_error);
}

// 設定字元集為 UTF-8，防止中文亂碼
$conn->set_charset("utf8mb4");

// 方便在其他檔案 include 時使用 $conn 變數
?>