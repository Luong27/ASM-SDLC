<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['teacher', 'admin'])) {
    header('Location: login.php');
    exit();
}
require_once "includes/db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $course_id = $_POST["course_id"] ?? '';
    $day_of_week = $_POST["day_of_week"] ?? '';
    $slot = $_POST["slot"] ?? '';
    $start_time = '';
    $end_time = '';
    if ($slot) {
        $times = explode('-', $slot);
        if (count($times) == 2) {
            $start_time = $times[0];
            $end_time = $times[1];
        }
    }
    $room = $_POST["room"] ?? '';
    $errors = [];
    // Kiểm tra dữ liệu
    if (!$course_id || !$day_of_week || !$start_time || !$end_time || !$room) {
        $errors[] = "Vui lòng nhập đầy đủ thông tin.";
    }
    if (empty($errors)) {
        $sql = "INSERT INTO Schedule (course_id, day_of_week, start_time, end_time, room) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issss", $course_id, $day_of_week, $start_time, $end_time, $room);
        if ($stmt->execute()) {
            // Hiển thị bảng thông tin buổi học vừa tạo và toàn bộ lịch học
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Buổi học đã tạo</title>';
            echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
            echo '<style>body{background:#f8f9fa;font-family:Segoe UI,Arial,sans-serif;} .center-page{max-width:600px;margin:40px auto;text-align:center;} h2{color:#ff8800;font-weight:bold;margin-bottom:24px;} table{margin:0 auto;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,0.08);} th,td{padding:12px 18px;text-align:left;} th{background:#ff8800;color:#fff;} </style></head><body>';
            echo '<div class="center-page">';
            echo '<h2>Buổi học đã tạo thành công!</h2>';
            echo '<table class="table table-bordered">';
            echo '<tr><th>Mã khoá học</th><td>' . htmlspecialchars($_POST['course_id']) . '</td></tr>';
            echo '<tr><th>Thứ trong tuần</th><td>' . htmlspecialchars($_POST['day_of_week']) . '</td></tr>';
            echo '<tr><th>Ca học</th><td>' . htmlspecialchars($_POST['slot']) . '</td></tr>';
            echo '<tr><th>Phòng học</th><td>' . htmlspecialchars($_POST['room']) . '</td></tr>';
            echo '</table>';
            echo '<a href="dashboard_teacher.php" class="btn btn-primary mt-4">Về trang chủ</a>';
            echo '<hr style="margin:40px 0;">';
            // Hiển thị toàn bộ lịch học
            require_once "includes/db.php";
            $sql = "SELECT s.*, c.course_code, c.course_name, c.class_name FROM Schedule s JOIN Course c ON s.course_id = c.course_id ORDER BY s.day_of_week, s.start_time";
            $result = $conn->query($sql);
            echo '<h2 class="mb-4">Toàn bộ lịch học</h2>';
            echo '<table class="table table-bordered"><thead><tr><th>Mã khoá học</th><th>Tên khoá học</th><th>Lớp</th><th>Thứ</th><th>Ca học</th><th>Phòng</th><th>Hành động</th></tr></thead><tbody>';
            while ($row = $result->fetch_assoc()) {
                $slot = $row['start_time'] . "-" . $row['end_time'];
                echo '<tr>';
                echo '<td>' . htmlspecialchars($row['course_code']) . '</td>';
                echo '<td>' . htmlspecialchars($row['course_name']) . '</td>';
                echo '<td>' . htmlspecialchars($row['class_name']) . '</td>';
                echo '<td>' . htmlspecialchars($row['day_of_week']) . '</td>';
                echo '<td>' . htmlspecialchars($slot) . '</td>';
                echo '<td>' . htmlspecialchars($row['room']) . '</td>';
                echo '<td>';
                echo '<a href="edit_schedule.php?schedule_id=' . $row['schedule_id'] . '" class="btn btn-warning btn-sm me-1">Sửa</a>';
                echo '<a href="delete_schedule.php?schedule_id=' . $row['schedule_id'] . '" class="btn btn-danger btn-sm" onclick="return confirm(\'Bạn có chắc chắn muốn xoá buổi học này?\');">Xoá</a>';
                echo '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
            echo '</div></body></html>';
            exit();
        } else {
            $errors[] = "Lỗi khi tạo buổi học: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Kết quả tạo buổi học</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h2 class="mb-4">Kết quả tạo buổi học</h2>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"> <?php echo $success; ?> </div>
        <a href="create_schedule.php" class="btn btn-primary">Tạo buổi học khác</a>
    <?php else: ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $err) echo $err . '<br>'; ?>
            </div>
        <?php endif; ?>
        <a href="create_schedule.php" class="btn btn-secondary">Quay lại</a>
    <?php endif; ?>
</div>
</body>
</html>
<?php
// Hiển thị bảng thời khoá biểu tuần sau khi tạo buổi học
require_once "includes/db.php";
$sql = "SELECT s.*, c.course_code, c.course_name, c.class_name FROM Schedule s JOIN Course c ON s.course_id = c.course_id";
$result = $conn->query($sql);
$schedule = [];
while ($row = $result->fetch_assoc()) {
    $slot = "{$row['start_time']}-{$row['end_time']}";
    $schedule[$slot][$row['day_of_week']][] = $row;
}
$slots = [
    "07:15:00-09:15:00" => "Slot 1 (7:15-9:15)",
    "09:25:00-11:25:00" => "Slot 2 (9:25-11:25)",
    "12:00:00-14:00:00" => "Slot 3 (12:00-14:00)",
    "14:10:00-16:10:00" => "Slot 4 (14:10-16:10)",
    "16:20:00-18:20:00" => "Slot 5 (16:20-18:20)",
    "18:30:00-20:30:00" => "Slot 6 (18:30-20:30)",
    "20:30:00-22:30:00" => "Slot 7 (20:30-22:30)"
];
$days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];
?>
<div class="container mt-5">
    <h2 class="mb-4">Thời khoá biểu tuần</h2>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th></th>
                <?php foreach ($days as $day): ?>
                    <th><?php echo $day; ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($slots as $slot_time => $slot_label): ?>
                <tr>
                    <td><?php echo $slot_label; ?></td>
                    <?php foreach ($days as $day): ?>
                        <td>
                            <?php
                            if (!empty($schedule[$slot_time][$day])) {
                                foreach ($schedule[$slot_time][$day] as $row) {
                                    echo "<b>{$row['course_code']}</b> ({$row['class_name']})<br>";
                                    echo "{$row['room']}<br>";
                                }
                            }
                            ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
