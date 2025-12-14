<?php
// my_spaces.php
session_start();
include 'config/db_config.php';

// 權限檢查：僅限 Owner 身份
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'owner') {
    header("Location: login.php");
    exit;
}
$owner_id = $_SESSION['user_id'];
$spaces = [];

// 查詢該 Owner 的所有車位記錄，並連接地點資訊
$sql = "SELECT ps.space_id, ps.description, ps.hourly_rate, 
               l.city, l.address 
        FROM parking_spaces ps
        JOIN locations l ON ps.location_id = l.location_id
        WHERE ps.owner_id = ? 
        ORDER BY ps.space_id ASC";

$stmt = $conn->prepare($sql);

if ($stmt === FALSE) {
    die("致命錯誤：SQL 預處理失敗 (" . htmlspecialchars($sql) . ") -> 原因: " . $conn->error);
}

$stmt->bind_param("i", $owner_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $spaces[] = $row;
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>我的車位</title>
    <style>
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container"><h1>我的車位 (Owner)</h1>
    
    <?php if (empty($spaces)): ?>
        <p>您尚未發布任何車位。請 <a href="publish_space.php">點此發布您的車位</a>。</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>描述</th>
                    <th>地點 (城市/地址)</th>
                    <th>每小時費率 (TWD)</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($spaces as $space): ?>
                <tr>
                    <td><?php echo $space['space_id']; ?></td>
                    <td><?php echo htmlspecialchars($space['description']); ?></td>
                    <td><?php echo htmlspecialchars($space['city'] . ' / ' . $space['address']); ?></td>
                    <td><?php echo number_format($space['hourly_rate'], 2); ?></td>
                    <td>
                        <a href="set_availability.php">設定時段</a> | 
                        <a href="view_reservations.php?space_id=<?php echo $space['space_id']; ?>">查看預約</a> 
                        </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    
    <p><a href="index.php">返回首頁</a></p>
    </div>
</body>
</html>