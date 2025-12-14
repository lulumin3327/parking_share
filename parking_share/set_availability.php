<?php
// set_availability.php
session_start();
include 'config/db_config.php';

// 1. 權限檢查：只有登入且身份為 owner 的使用者才能設定時段
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'owner') {
    header("Location: login.php");
    exit;
}

$owner_id = $_SESSION['user_id'];
$message = "";
$parking_spaces = [];

// 取得該 owner 擁有的所有車位
$sql_spaces = "SELECT space_id, description FROM parking_spaces WHERE owner_id = ?";
$stmt_spaces = $conn->prepare($sql_spaces);

if ($stmt_spaces === FALSE) {
    die("致命錯誤：SQL 預處理失敗 (" . htmlspecialchars($sql_spaces) . ") -> 原因: " . $conn->error);
}

$stmt_spaces->bind_param("i", $owner_id);
$stmt_spaces->execute();
$result_spaces = $stmt_spaces->get_result();

while ($row = $result_spaces->fetch_assoc()) {
    $parking_spaces[] = $row;
}
$stmt_spaces->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 取得並清潔輸入
    $space_id = (int)$_POST['space_id'];
    
    // 【修正點：將日期和時間零件組合起來】
    $start_date = $conn->real_escape_string($_POST['start_date']);
    $start_time_part = $conn->real_escape_string($_POST['start_time_part']);
    $start_time = $start_date . " " . $start_time_part . ":00";

    $end_date = $conn->real_escape_string($_POST['end_date']);
    $end_time_part = $conn->real_escape_string($_POST['end_time_part']);
    $end_time = $end_date . " " . $end_time_part . ":00";
    // 修正點結束

    // 檢查輸入是否為有效日期時間
    if (strtotime($start_time) === false || strtotime($end_time) === false) {
        $message = "<p style='color: red;'>❌ 錯誤：開始時間或結束時間格式無效。</p>";
    } elseif (strtotime($start_time) >= strtotime($end_time)) {
        $message = "<p style='color: red;'>❌ 錯誤：開始時間必須早於結束時間。</p>";
    } else {
        // --- 寫入 space_availabilities 表格 ---
        $sql_insert = "INSERT INTO space_availabilities (space_id, start_time, end_time) VALUES (?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);

        if ($stmt_insert === FALSE) {
            die("致命錯誤：SQL 預處理失敗 (" . htmlspecialchars($sql_insert) . ") -> 原因: " . $conn->error);
        }

        // "iss" 代表 integer, string (datetime), string (datetime)
        $stmt_insert->bind_param("iss", $space_id, $start_time, $end_time);

        if ($stmt_insert->execute()) {
            $message = "<p style='color: green;'>✅ 時段設定成功！車位 ID: {$space_id}</p>";
        } else {
            $message = "<p style='color: red;'>❌ 設定失敗: " . $stmt_insert->error . "</p>";
        }
        $stmt_insert->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>設定可用時段</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container"><h1>設定車位可用時段</h1>
    <?php echo $message; ?>
    
    <?php if (empty($parking_spaces)): ?>
        <p style='color: orange;'>⚠️ 您尚未發布任何車位。請先 <a href="publish_space.php">發布車位</a>。</p>
    <?php else: ?>
        <form method="POST" action="set_availability.php">
            <label for="space_id">選擇車位:</label>
            <select id="space_id" name="space_id" required>
                <?php foreach ($parking_spaces as $space): ?>
                    <option value="<?php echo $space['space_id']; ?>">
                        ID: <?php echo $space['space_id']; ?> - <?php echo htmlspecialchars($space['description']); ?>
                    </option>
                <?php endforeach; ?>
            </select><br><br>

            <label for="start_date">開始日期:</label>
            <input type="date" id="start_date" name="start_date" required>
            
            <label for="start_time_part">時分:</label>
            <input type="time" id="start_time_part" name="start_time_part" required><br><br>

            <label for="end_date">結束日期:</label>
            <input type="date" id="end_date" name="end_date" required>
            
            <label for="end_time_part">時分:</label>
            <input type="time" id="end_time_part" name="end_time_part" required><br><br>
            <button type="submit">設定時段</button>
        </form>
    <?php endif; ?>

    <p><a href="index.php">返回首頁</a></p>
    </div>
</body>
</html>