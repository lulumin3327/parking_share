<?php
// db_test.php

// 載入資料庫連線設定
include 'config/db_config.php';

echo "<h2>資料庫連線測試結果</h2>";

if ($conn) {
    echo "<p style='color: green;'>✅ 資料庫連線成功！</p>";

    // 執行一個簡單查詢來測試資料庫是否可用
    $result = $conn->query("SELECT user_id FROM users LIMIT 1");
    
    if ($result) {
        echo "<p style='color: green;'>✅ 成功讀取 users 表格資料。</p>";
        $result->close();
    } else {
        echo "<p style='color: red;'>❌ 讀取 users 表格失敗: " . $conn->error . "</p>";
    }
    
    // 關閉連線
    $conn->close();
} else {
    // connect_error 在 db_config.php 已經處理，這裡只是以防萬一
    echo "<p style='color: red;'>❌ 資料庫連線物件不存在。</p>";
}

?>