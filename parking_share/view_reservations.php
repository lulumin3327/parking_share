<?php
// view_reservations.php
session_start();
include 'config/db_config.php';

// 權限檢查：僅限 Owner 身份
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'owner') {
    header("Location: login.php");
    exit;
}

$owner_id = $_SESSION['user_id'];
$reservations = [];
$space_id = null;
$message = "";

// 1. 取得並驗證 space_id
if (isset($_GET['space_id'])) {
    $space_id = (int)$_GET['space_id'];

    // 2. 檢查此車位是否屬於當前 Owner
    $sql_check = "SELECT space_id, description FROM parking_spaces WHERE space_id = ? AND owner_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    if ($stmt_check === FALSE) {
        die("SQL 預處理失敗: " . $conn->error);
    }
    $stmt_check->bind_param("ii", $space_id, $owner_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows === 0) {
        $message = "<p class='message error'>❌ 錯誤：找不到此車位，或您無權查看。</p>";
        $space_id = null;
    } else {
        $space_info = $result_check->fetch_assoc();
        $space_desc = htmlspecialchars($space_info['description']);
    }
    $stmt_check->close();

    // 3. 查詢該車位的所有預約記錄 (如果檢查通過)
    if ($space_id !== null) {
        $sql_reservations = "
            SELECT r.reservation_id, r.start_time, r.end_time, r.total_amount, r.status, 
                   u.name AS renter_name, u.email AS renter_email 
            FROM reservations r
            JOIN users u ON r.renter_id = u.user_id
            WHERE r.space_id = ?
            ORDER BY r.start_time DESC";

        $stmt_reservations = $conn->prepare($sql_reservations);
        $stmt_reservations->bind_param("i", $space_id);
        $stmt_reservations->execute();
        $reservations = $stmt_reservations->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_reservations->close();
    }
} else {
    $message = "<p class='message error'>❌ 錯誤：缺少車位 ID。</p>";
}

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
    <title>查看車位預約</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>📑 車位預約列表 (Owner)</h1>
        <?php echo $message; ?>

        <?php if ($space_id !== null): ?>
            <h2>車位: <?php echo $space_desc; ?> (ID: <?php echo $space_id; ?>)</h2>

            <?php if (empty($reservations)): ?>
                <p>此車位目前沒有任何預約記錄。</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>預約 ID</th>
                            <th>租用者</th>
                            <th>聯絡信箱</th>
                            <th>預約時段</th>
                            <th>總金額 (TWD)</th>
                            <th>狀態</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $res): ?>
                        <tr>
                            <td><?php echo $res['reservation_id']; ?></td>
                            <td><?php echo htmlspecialchars($res['renter_name']); ?></td>
                            <td><?php echo htmlspecialchars($res['renter_email']); ?></td>
                            <td><?php echo htmlspecialchars($res['start_time']) . ' ~ ' . htmlspecialchars($res['end_time']); ?></td>
                            <td><?php echo number_format($res['total_amount'], 2); ?></td>
                            <td style="color: <?php echo getStatusColor($res['status']); ?>; font-weight: bold;">
                                <?php echo htmlspecialchars($res['status']); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>

        <div class="nav-section">
            <p><a href="my_spaces.php">返回我的車位列表</a> | <a href="index.php">返回首頁</a></p>
        </div>
    </div>
</body>
</html>