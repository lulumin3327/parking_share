<?php
// payment_page.php
session_start();
include 'config/db_config.php';

// 權限檢查
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$renter_id = $_SESSION['user_id'];
$message = "";
$show_form = true;
$reservation = null;

// 1. 取得並驗證預約 ID
if (isset($_GET['res_id'])) {
    $reservation_id = (int)$_GET['res_id'];

    // 查詢預約詳情，確保該預約屬於當前使用者且狀態為 'pending'
    $sql_res = "SELECT r.total_amount, r.status, ps.description, l.city, l.address
                FROM reservations r
                JOIN parking_spaces ps ON r.space_id = ps.space_id
                JOIN locations l ON ps.location_id = l.location_id
                WHERE r.reservation_id = ? AND r.renter_id = ?";
    $stmt_res = $conn->prepare($sql_res);
    
    if ($stmt_res === FALSE) {
        die("致命錯誤：SQL 預處理失敗 (" . htmlspecialchars($sql_res) . ") -> 原因: " . $conn->error);
    }
    
    $stmt_res->bind_param("ii", $reservation_id, $renter_id);
    $stmt_res->execute();
    $result_res = $stmt_res->get_result();

    if ($result_res->num_rows === 0) {
        $message = "<p style='color: red;'>❌ 錯誤：找不到預約記錄或您沒有權限。</p>";
        $show_form = false;
    } else {
        $reservation = $result_res->fetch_assoc();
        if ($reservation['status'] === 'paid') {
            $message = "<p style='color: blue;'>ℹ️ 此預約 (ID: {$reservation_id}) 已經付款成功。</p>";
            $show_form = false;
        } elseif ($reservation['status'] === 'cancelled') {
             $message = "<p style='color: orange;'>⚠️ 此預約 (ID: {$reservation_id}) 已被取消。</p>";
             $show_form = false;
        }
    }
    $stmt_res->close();

} else {
    $message = "<p style='color: red;'>❌ 錯誤：缺少必要的預約 ID。</p>";
    $show_form = false;
}

// 2. 處理表單提交 (模擬支付成功)
if ($show_form && $_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 啟動事務 (Transaction)
    $conn->begin_transaction();

    try {
        // Step A: 更新 reservations 表格的 status 為 'paid'
        $sql_update = "UPDATE reservations SET status = 'paid' WHERE reservation_id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("i", $reservation_id);
        if (!$stmt_update->execute() || $stmt_update->affected_rows === 0) {
            throw new Exception("更新預約狀態失敗。");
        }
        $stmt_update->close();

        // Step B: 新增記錄到 payments 表格
        $total_amount = $reservation['total_amount']; // 使用查詢到的金額
        $sql_payment = "INSERT INTO payments (res_id, amount) VALUES (?, ?)";
        $stmt_payment = $conn->prepare($sql_payment);

        // 'id' 代表 integer, double
        $stmt_payment->bind_param("id", $reservation_id, $total_amount); 
        if (!$stmt_payment->execute()) {
             throw new Exception("新增付款記錄失敗: " . $stmt_payment->error);
        }
        $stmt_payment->close();

        // 提交事務
        $conn->commit();
        $message = "<p style='color: green;'>✅ **付款成功！** 交易記錄已建立，預約已確認。</p>";
        $show_form = false; // 成功後不再顯示表單
        
    } catch (Exception $e) {
        // 任何操作失敗，回滾事務
        $conn->rollback();
        $message = "<p style='color: red;'>❌ 交易失敗：請重試。錯誤訊息：" . $e->getMessage() . "</p>";
        // 失敗後仍顯示表單讓使用者重試 (此處為模擬)
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>付款確認</title>
    <style>
        .summary { border: 1px solid #ccc; padding: 15px; margin-bottom: 20px; background-color: #f9f9f9; }
        .amount { font-size: 2em; color: green; font-weight: bold; }
    </style>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container"><h1>付款確認頁面 (模擬)</h1>
    <?php echo $message; ?>
    
    <?php if ($show_form && $reservation): ?>
        <div class="summary">
            <h3>預約資訊 (ID: <?php echo $reservation_id; ?>)</h3>
            <p>車位: <?php echo htmlspecialchars($reservation['description']); ?></p>
            <p>地點: <?php echo htmlspecialchars($reservation['city'] . ' - ' . $reservation['address']); ?></p>
            <p>狀態: <strong style="color: orange;"><?php echo htmlspecialchars($reservation['status']); ?> (待付款)</strong></p>
            <p>應付總金額:</p>
            <p class="amount">TWD <?php echo number_format($reservation['total_amount'], 2); ?></p>
        </div>
        
        <p>請點擊下方按鈕模擬完成支付流程：</p>
        
        <form method="POST" action="payment_page.php?res_id=<?php echo $reservation_id; ?>">
            <button type="submit" style="padding: 10px 20px; background-color: green; color: white; border: none; cursor: pointer;">
                模擬支付 TWD <?php echo number_format($reservation['total_amount'], 2); ?>
            </button>
        </form>
        
    <?php endif; ?>
    
    <p><a href="index.php">返回首頁</a> | <a href="my_reservations.php">查看我的預約</a></p>
    </div>
</body>
</html>