<?php
// search_space.php
session_start();
include 'config/db_config.php';

// 1. 權限檢查：只有登入的使用者才能搜尋
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$search_results = [];
$search_performed = false;
$message = "";

// 預設變數，用於保留搜尋條件
$search_city = ''; 
$start_date = date('Y-m-d');
$start_time_part = '09:00';
$end_date = date('Y-m-d', strtotime('+1 day'));
$end_time_part = '17:00';


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $search_performed = true;
    
    // 取得並清潔輸入
    $search_city = $conn->real_escape_string($_POST['search_city']);
    
    // 【修正點 1：取得日期和時間的獨立部分】
    $start_date = $conn->real_escape_string($_POST['start_date']);
    $start_time_part = $conn->real_escape_string($_POST['start_time_part']);
    $end_date = $conn->real_escape_string($_POST['end_date']);
    $end_time_part = $conn->real_escape_string($_POST['end_time_part']);

    // 【修正點 2：組合為完整的 DATETIME 字串】
    $start_time = $start_date . " " . $start_time_part . ":00";
    $end_time = $end_date . " " . $end_time_part . ":00";

    // 檢查時間有效性
    if (strtotime($start_time) === false || strtotime($end_time) === false || strtotime($start_time) >= strtotime($end_time)) {
        $message = "<p style='color: red;'>❌ 請輸入有效的時間範圍 (開始時間必須早於結束時間)。</p>";
    } else {
        // --- 核心查詢：使用 JOIN 連接三個表格並篩選時段 ---
        $sql_search = "
            SELECT 
                p.space_id, 
                p.description, 
                p.hourly_rate, 
                l.city, 
                l.address,
                a.availability_id
            FROM parking_spaces p
            JOIN locations l ON p.location_id = l.location_id
            JOIN space_availabilities a ON p.space_id = a.space_id
            WHERE 
                l.city LIKE ? AND 
                a.start_time <= ? AND 
                a.end_time >= ?
            
            -- 排除掉已被部分時間預約的時段 (簡化衝突檢查)
            AND p.space_id NOT IN (
                SELECT space_id FROM reservations 
                WHERE 
                    (start_time < ? AND end_time > ?) OR
                    (start_time BETWEEN ? AND ?) OR
                    (end_time BETWEEN ? AND ?)
            )
            GROUP BY p.space_id
        ";
        
        $stmt_search = $conn->prepare($sql_search);

        if ($stmt_search === FALSE) {
            die("致命錯誤：SQL 預處理失敗 (" . htmlspecialchars($sql_search) . ") -> 原因: " . $conn->error);
        }

        $city_like = "%{$search_city}%";
        $stmt_search->bind_param("sssssssss", 
            $city_like, $start_time, $end_time, // WHERE 條件
            $end_time, $start_time,             // NOT IN 條件 1
            $start_time, $end_time,             // NOT IN 條件 2
            $start_time, $end_time              // NOT IN 條件 3
        );
        
        $stmt_search->execute();
        $search_results = $stmt_search->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_search->close();

        if (empty($search_results)) {
            $message = "<p style='color: orange;'>⚠️ 在您選擇的時段和城市內，沒有找到符合條件的車位。</p>";
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>搜尋車位</title>
    <link rel="stylesheet" href="style.css">

</head>
<body>
    <div class="container"><h1>搜尋可租用車位</h1>

    <form method="POST" action="search_space.php">
        <label for="search_city">城市 (部分名稱可接受):</label>
        <input type="text" id="search_city" name="search_city" required 
               value="<?php echo htmlspecialchars($search_city); ?>"><br><br>

        <label for="start_date">預計開始日期:</label>
        <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" required>

        <label for="start_time_part">時分:</label>
        <input type="time" id="start_time_part" name="start_time_part" value="<?php echo htmlspecialchars($start_time_part); ?>" required><br><br>
        
        <label for="end_date">預計結束日期:</label>
        <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" required>
        
        <label for="end_time_part">時分:</label>
        <input type="time" id="end_time_part" name="end_time_part" value="<?php echo htmlspecialchars($end_time_part); ?>" required><br><br>
        <button type="submit">開始搜尋</button>
    </form>
    
    <?php echo $message; ?>

    <?php if ($search_performed && !empty($search_results)): ?>
        <h2>搜尋結果 (共 <?php echo count($search_results); ?> 筆)</h2>
        <table border="1" cellpadding="10">
            <tr>
                <th>車位 ID</th>
                <th>描述</th>
                <th>城市/地址</th>
                <th>費率 (時)</th>
                <th>操作</th>
            </tr>
            <?php foreach ($search_results as $space): ?>
                <tr>
                    <td><?php echo $space['space_id']; ?></td>
                    <td><?php echo htmlspecialchars($space['description']); ?></td>
                    <td><?php echo htmlspecialchars($space['city']) . " - " . htmlspecialchars($space['address']); ?></td>
                    <td>TWD <?php echo number_format($space['hourly_rate'], 2); ?></td>
                    <td>
                        <a href="reserve.php?space_id=<?php echo $space['space_id']; ?>&avail_id=<?php echo $space['availability_id']; ?>&start=<?php echo urlencode($start_time); ?>&end=<?php echo urlencode($end_time); ?>">
                            預約
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <p><a href="index.php">返回首頁</a></p>
    </div>
</body>
</html>