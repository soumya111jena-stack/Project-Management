<?php
session_start();
include "DB_connection.php";

// Check if the user is logged in and is an admin
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle remark submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['task_id'], $_POST['remark'])) {
    $task_id = $_POST['task_id'];
    $remark = $_POST['remark'];

    $update_query = "UPDATE daily_tasks SET remark = ? WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->execute([$remark, $task_id]);

    echo "<script>alert('Remark added successfully!'); window.location.href = 'admin-daily-tasks.php';</script>";
}

// Handle task deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['task_id'], $_POST['action']) && $_POST['action'] === 'delete') {
    $task_id = $_POST['task_id'];
    $delete_query = "DELETE FROM daily_tasks WHERE id = ?";
    $stmt = $conn->prepare($delete_query);
    $stmt->execute([$task_id]);
    echo "<script>alert('Task deleted.'); window.location.href = 'admin-daily-tasks.php';</script>";
}

// Handle date filtering
$fromDate = $_GET['from'] ?? '';
$toDate = $_GET['to'] ?? '';
$filterClause = '';
$params = [];

if (!empty($fromDate) && !empty($toDate)) {
    $filterClause = "WHERE dt.task_date BETWEEN ? AND ?";
    $params = [$fromDate, $toDate];
}

$query = "SELECT dt.id, u.full_name AS employee_name, dt.task_name, dt.task_description, dt.task_date, dt.status, dt.progress, dt.remark
          FROM daily_tasks dt
          JOIN users u ON dt.user_id = u.id 
          $filterClause
          ORDER BY dt.task_date DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Admin - Daily Task Management</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <style>
        body { font-family: Arial; margin: 20px; text-align: center; }
        input, button { padding: 8px; margin: 5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: center; }
        th { background-color: #4CAF50; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        .progress-container { width: 100px; background: #e0e0e0; border-radius: 5px; height: 20px; margin: auto; }
        .progress-bar { height: 100%; text-align: center; color: white; font-size: 12px; background: green; }
        .remark-box { width: 100%; height: 40px; font-size: 14px; }
        .delete-btn { background: red; color: white; }
        .delete-btn:hover { background: darkred; }
        .completed { color: green; font-weight: bold; }
        .pending { color: red; font-weight: bold; }
    </style>
</head>
<body>

<h2>Employee Daily Task Records</h2>

<!-- Search and Filter Section -->
<form method="GET" style="margin-bottom: 15px;">
    <input type="date" name="from" value="<?= htmlspecialchars($fromDate) ?>" required>
    <input type="date" name="to" value="<?= htmlspecialchars($toDate) ?>" required>
    <button type="submit">🔎 Filter</button>
    <button type="button" onclick="window.location='admin-daily-tasks.php'">Reset</button>
    <input type="text" id="search" onkeyup="searchTable()" placeholder="🔍 Search tasks or employees">
    <button type="button" onclick="exportToExcel()">📊 Export to Excel</button>
</form>

<!-- Task Table -->
<table id="taskTable">
    <thead>
        <tr>
            <th>Employee Name</th>
            <th>Task Name</th>
            <th>Description</th>
            <th>Task Date</th>
            <th>Status</th>
            <th>Progress</th>
            <th>Remark</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($tasks as $task) { ?>
            <tr>
                <td><?= htmlspecialchars($task['employee_name']) ?></td>
                <td><?= htmlspecialchars($task['task_name']) ?></td>
                <td><?= htmlspecialchars($task['task_description']) ?></td>
                <td><?= htmlspecialchars($task['task_date']) ?></td>
                <td class="<?= $task['status'] === 'Completed' ? 'completed' : 'pending' ?>">
                    <?= htmlspecialchars($task['status']) ?>
                </td>
                <td>
                    <div class="progress-container">
                        <div class="progress-bar" style="width: <?= $task['progress'] ?>%;">
                            <?= $task['progress'] ?>%
                        </div>
                    </div>
                </td>
                <td>
                    <form method="POST">
                        <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                        <textarea class="remark-box" name="remark" required><?= htmlspecialchars($task['remark']) ?></textarea><br>
                        <button type="submit">Save</button>
                    </form>
                </td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                        <button type="submit" name="action" value="delete" class="delete-btn"
                                onclick="return confirm('Are you sure you want to delete this task?');">
                            Delete
                        </button>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </tbody>
</table>

<!-- Scripts -->
<script>
    function searchTable() {
        var input = document.getElementById("search").value.toUpperCase();
        var table = document.getElementById("taskTable");
        var tr = table.getElementsByTagName("tr");

        for (var i = 1; i < tr.length; i++) {
            tr[i].style.display = "none";
            var td = tr[i].getElementsByTagName("td");
            for (var j = 0; j < td.length; j++) {
                if (td[j] && td[j].innerText.toUpperCase().includes(input)) {
                    tr[i].style.display = "";
                    break;
                }
            }
        }
    }

    function exportToExcel() {
        let table = document.getElementById("taskTable");
        let wb = XLSX.utils.table_to_book(table, { sheet: "Daily Tasks" });
        XLSX.writeFile(wb, "Filtered_Daily_Tasks.xlsx");
    }
</script>

</body>
</html>
