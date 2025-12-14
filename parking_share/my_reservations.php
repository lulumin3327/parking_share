<?php
// my_reservations.php
session_start();
include 'config/db_config.php';

// 權限檢查：僅限 Renter 身份
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'renter') {
    header("Location: login.php");
    exit;
}
$renter_id = $_SESSION['user_id'];
$message = "";
$reservations = [];

// 查詢該 Renter 的所有預約記錄
$sql = "SELECT r.reservation_id, r.start_time, r.end_time, r.total_amount, r.status, 
               ps.description AS space_desc, l.city, l.address 
        FROM reservations r
        JOIN parking_spaces ps ON r.space_id = ps.space_id
        JOIN locations l ON ps.location_id = l.location_id
        WHERE r.renter_id = ? 
        ORDER BY r.start_time DESC";

$stmt = $conn->prepare($sql);

if ($stmt === FALSE) {
    die("致命錯誤：SQL 預處理失敗 (" . htmlspecialchars($sql) . ") -> 原因: " . $conn->error);
}

$stmt->bind_param("i", $renter_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $reservations[] = $row;
}
$stmt->close();
$conn->close();

function getStatusColor($status) {
    switch ($status) {
        case 'paid': return 'green';
        case 'pending': return 'orange';
        case 'cancelled': return 'red';
        default: return 'black';
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>我的預約</title>
    <link rel="stylesheet" href="style.css">
    <style>
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #444; padding: 12px; text-align: left; }
        th { background-color: #333; color: #fff; }
        tr:nth-child(even) { background-color: #2a2a2a; } /* 交錯行背景 */
        tr:hover { background-color: #3d3d3d; } /* 懸停效果 */
    </style>
</head>
<body>
    <div class="container">
        <h1>📝 我的預約記錄 (Renter)</h1>
        
        <?php if (empty($reservations)): ?>
            <p>您目前沒有任何預約記錄。</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>開始時間</th>
                        <th>結束時間</th>
                        <th>車位描述</th>
                        <th>地點 (城市/地址)</th>
                        <th>總金額 (TWD)</th>
                        <th>狀態</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservations as $res): ?>
                    <tr>
                        <td><?php echo $res['reservation_id']; ?></td>
                        <td><?php echo htmlspecialchars($res['start_time']); ?></td>
                        <td><?php echo htmlspecialchars($res['end_time']); ?></td>
                        <td><?php echo htmlspecialchars($res['space_desc']); ?></td>
                        <td><?php echo htmlspecialchars($res['city'] . ' / ' . $res['address']); ?></td>
                        <td><?php echo number_format($res['total_amount'], 2); ?></td>
                        <td style="color: <?php echo getStatusColor($res['status']); ?>; font-weight: bold;">
                            <?php echo htmlspecialchars($res['status']); ?>
                        </td>
                        <td>
                            <?php if ($res['status'] === 'pending'): ?>
                                <a href="payment_page.php?res_id=<?php echo $res['reservation_id']; ?>">去付款</a> | 
                                <a href="cancel_reservation.php?res_id=<?php echo $res['reservation_id']; ?>" 
                                   onclick="return confirm('確定要取消此筆待付款的預約嗎？');" 
                                   style="color: #ff8585;">取消預約</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <div class="nav-section">
            <p><a href="index.php">返回首頁</a></p>
        </div>
    </div>
</body>
</html>