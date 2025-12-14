<?php
// cancel_reservation.php
session_start();
include 'config/db_config.php';

// 權限檢查：僅限 Renter 身份
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'renter') {
    header("Location: login.php");
    exit;
}

$renter_id = $_SESSION['user_id'];
$message = "";

if (isset($_GET['res_id'])) {
    $reservation_id = (int)$_GET['res_id'];

    // 1. 查詢預約狀態，確保只能取消 'pending' 的預約
    $sql_check = "SELECT status FROM reservations WHERE reservation_id = ? AND renter_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    
    if ($stmt_check === FALSE) {
        $message = "<p class='message error'>SQL 錯誤: " . $conn->error . "</p>";
    } else {
        $stmt_check->bind_param("ii", $reservation_id, $renter_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows === 0) {
            $message = "<p class='message error'>❌ 找不到預約記錄或您沒有權限。</p>";
        } else {
            $reservation = $result_check->fetch_assoc();
            
            if ($reservation['status'] === 'pending') {
                // 2. 執行取消操作 (更新狀態為 'cancelled')
                $sql_cancel = "UPDATE reservations SET status = 'cancelled' WHERE reservation_id = ?";
                $stmt_cancel = $conn->prepare($sql_cancel);
                $stmt_cancel->bind_param("i", $reservation_id);
                
                if ($stmt_cancel->execute() && $stmt_cancel->affected_rows > 0) {
                    $message = "<p class='message success'>✅ 預約 ID: {$reservation_id} 已成功取消。</p>";
                } else {
                    $message = "<p class='message error'>❌ 取消失敗，請重試。</p>";
                }
                $stmt_cancel->close();
            } else {
                $message = "<p class='message error'>❌ 只有 **待付款 (pending)** 的預約才能取消。目前狀態為：{$reservation['status']}。</p>";
            }
        }
        $stmt_check->close();
    }
} else {
    $message = "<p class='message error'>❌ 錯誤：缺少預約 ID。</p>";
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>取消預約</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>🚫 取消預約</h1>
        <?php echo $message; ?>
        
        <div class="nav-section">
            <p><a href="my_reservations.php">返回我的預約列表</a> | <a href="index.php">返回首頁</a></p>
        </div>
    </div>
</body>
</html>