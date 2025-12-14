<?php
// publish_space.php
session_start();
include 'config/db_config.php';

// 1. 權限檢查：只有登入且身份為 owner 的使用者才能發布車位
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'owner') {
    header("Location: login.php");
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 取得使用者 ID
    $owner_id = $_SESSION['user_id'];
    
    // 取得並清潔 locations 相關輸入
    $city = $conn->real_escape_string($_POST['city']);
    $address = $conn->real_escape_string($_POST['address']);
    
    // 取得並清潔 parking_spaces 相關輸入
    $description = $conn->real_escape_string($_POST['description']);
    $hourly_rate = (float)$_POST['hourly_rate']; // 轉換為浮點數

    // 啟動事務 (Transaction)：確保 locations 和 parking_spaces 兩個操作同時成功或同時失敗
    $conn->begin_transaction();
    $location_id = null;

    try {
        // --- 寫入 locations 表格 ---
        $stmt_loc = $conn->prepare("INSERT INTO locations (address, city) VALUES (?, ?)");
        $stmt_loc->bind_param("ss", $address, $city);
        
        if (!$stmt_loc->execute()) {
            throw new Exception("新增地點失敗: " . $stmt_loc->error);
        }
        $location_id = $conn->insert_id; // 取得剛剛新增的 location_id (主鍵)
        $stmt_loc->close();

        // --- 寫入 parking_spaces 表格 ---
        $stmt_space = $conn->prepare("INSERT INTO parking_spaces (owner_id, location_id, description, hourly_rate) VALUES (?, ?, ?, ?)");
        // "isd" 代表 int, int, string, double
        $stmt_space->bind_param("iids", $owner_id, $location_id, $description, $hourly_rate);
        
        if (!$stmt_space->execute()) {
            throw new Exception("新增車位失敗: " . $stmt_space->error);
        }
        $stmt_space->close();
        
        // 兩個操作都成功，提交事務
        $conn->commit();
        $message = "<p style='color: green;'>✅ 車位發布成功！</p>";
        
    } catch (Exception $e) {
        // 任何操作失敗，回滾事務
        $conn->rollback();
        $message = "<p style='color: red;'>❌ 發布失敗：" . $e->getMessage() . "</p>";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>發布您的車位</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container"><h1>發布新車位</h1>
    <?php echo $message; ?>
    <form method="POST" action="publish_space.php">
        <h2>地點資訊 (Location)</h2>
        <label for="city">城市:</label>
        <input type="text" id="city" name="city" required><br><br>

        <label for="address">詳細地址:</label>
        <input type="text" id="address" name="address" required><br><br>
        
        <h2>車位詳情 (Space Details)</h2>
        <label for="description">車位描述:</label>
        <textarea id="description" name="description" required></textarea><br><br>
        
        <label for="hourly_rate">每小時費率 (TWD):</label>
        <input type="number" step="0.01" id="hourly_rate" name="hourly_rate" required><br><br>

        <button type="submit">確認發布</button>
    </form>
    <p><a href="index.php">返回首頁</a></p>
    </div>
</body>
</html>