<?php
// reserve.php
session_start();
include 'config/db_config.php';

// 1. 權限檢查：只有登入的使用者才能預約
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$renter_id = $_SESSION['user_id'];
$message = "";
$error = false;
$reservation_id = null; // 用於儲存預約成功後的 ID

// 2. 取得並驗證 URL 參數
// 【修正點 1：新增檢查 availability_id】
if (isset($_GET['space_id']) && isset($_GET['start']) && isset($_GET['end']) && isset($_GET['avail_id'])) {
    $space_id = (int)$_GET['space_id'];
    $start_time = urldecode($_GET['start']);
    $end_time = urldecode($_GET['end']);
    $availability_id = (int)$_GET['avail_id']; // 接收外鍵約束所需的 ID

    // 重新檢查時間有效性
    if (strtotime($start_time) === false || strtotime($end_time) === false || strtotime($start_time) >= strtotime($end_time)) {
        $message = "<p style='color: red;'>❌ 錯誤：時間參數無效。</p>";
        $error = true;
    }

} else {
    $message = "<p style='color: red;'>❌ 錯誤：缺少必要的預約資訊 (Space ID, Time, 或 Availability ID)。</p>";
    $error = true;
}

// 3. 獲取車位費率並計算金額
if (!$error) {
    // 查詢車位費率
    $sql_rate = "SELECT hourly_rate, description FROM parking_spaces WHERE space_id = ?";
    $stmt_rate = $conn->prepare($sql_rate);
    
    if ($stmt_rate === FALSE) {
        die("致命錯誤：SQL 預處理失敗 (" . htmlspecialchars($sql_rate) . ") -> 原因: " . $conn->error);
    }

    $stmt_rate->bind_param("i", $space_id);
    $stmt_rate->execute();
    $result_rate = $stmt_rate->get_result();

    if ($result_rate->num_rows === 0) {
        $message = "<p style='color: red;'>❌ 找不到該車位資訊。</p>";
        $error = true;
    } else {
        $space = $result_rate->fetch_assoc();
        $hourly_rate = $space['hourly_rate'];
        $space_description = $space['description'];
        $stmt_rate->close();

        // 計算總時長 (小時)
        $start_ts = strtotime($start_time);
        $end_ts = strtotime($end_time);
        $duration_seconds = $end_ts - $start_ts;
        
        $duration_hours = $duration_seconds / 3600; 
        $total_amount = round($duration_hours * $hourly_rate, 2); 
    }
}


// 4. 處理表單提交 (確認預約)
if (!$error && $_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 啟動事務 (Transaction)
    $conn->begin_transaction();

    try {
        // --- 寫入 reservations 表格 ---
        // 【修正點 2：在 SQL 語句中包含 availability_id】
        $sql_res = "INSERT INTO reservations (renter_id, space_id, availability_id, start_time, end_time, total_amount, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')";
        $stmt_res = $conn->prepare($sql_res);

        if ($stmt_res === FALSE) {
            throw new Exception("SQL 預處理失敗: " . $conn->error);
        }

        // 【修正點 3：在 bind_param 中包含 availability_id (iiissd)】
        // 'iiissd' 代表 integer, integer, integer, string, string, double
        $stmt_res->bind_param("iiissd", $renter_id, $space_id, $availability_id, $start_time, $end_time, $total_amount);

        if (!$stmt_res->execute()) {
             throw new Exception("新增預約記錄失敗: " . $stmt_res->error);
        }
        $reservation_id = $conn->insert_id;
        $stmt_res->close();

        // 提交事務
        $conn->commit();
        
        // 跳轉到付款頁面
        header("Location: payment_page.php?res_id=" . $reservation_id);
        exit;
        
    } catch (Exception $e) {
        // 任何操作失敗，回滾事務
        $conn->rollback();
        $message = "<p style='color: red;'>❌ 預約失敗：" . $e->getMessage() . "</p>";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>確認預約</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container"><h1>確認預約資訊</h1>
    <?php echo $message; ?>
    
    <?php if (!$error): ?>
        <h2>車位：<?php echo htmlspecialchars($space_description); ?> (ID: <?php echo $space_id; ?>)</h2>
        <p>所選可用時段 ID: <strong><?php echo $availability_id; ?></strong></p>
        <p>預約開始時間: <strong><?php echo htmlspecialchars($start_time); ?></strong></p>
        <p>預約結束時間: <strong><?php echo htmlspecialchars($end_time); ?></strong></p>
        <p>預計時長: <strong><?php echo round($duration_hours, 2); ?> 小時</strong></p>
        <p>每小時費率: <strong>TWD <?php echo number_format($hourly_rate, 2); ?></strong></p>
        <h2>總金額: <span style="color: blue;">TWD <?php echo number_format($total_amount, 2); ?></span></h2>
        
        <p style="color: red;">🚨 注意：點擊下方按鈕將建立預約記錄，並導向付款流程。</p>
        
        <form method="POST" action="reserve.php?space_id=<?php echo $space_id; ?>&start=<?php echo urlencode($start_time); ?>&end=<?php echo urlencode($end_time); ?>&avail_id=<?php echo $availability_id; ?>">
            <button type="submit">確認預約並前往付款</button>
        </form>
        
    <?php endif; ?>
    
    <p><a href="search_space.php">返回搜尋頁面</a></p>
    </div>
</body>
</html>