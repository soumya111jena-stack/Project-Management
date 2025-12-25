<?php
session_start();
include "DB_connection.php";

// Check if the user is logged in and is an employee
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'employee') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['id'];

// Handle task submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['task_name'], $_POST['task_description'], $_POST['task_date'], $_POST['progress'])) {
    $task_name = trim($_POST['task_name']);
    $task_description = trim($_POST['task_description']);
    $task_date = $_POST['task_date'];
    $progress = intval($_POST['progress']);

    if ($progress < 0 || $progress > 100) {
        echo "<script>alert('Invalid progress value.');</script>";
    } else {
        $query = "INSERT INTO daily_tasks (user_id, task_name, task_description, task_date, status, progress) 
                  VALUES (?, ?, ?, ?, 'Pending', ?)";
        $stmt = $conn->prepare($query);
        if ($stmt->execute([$user_id, $task_name, $task_description, $task_date, $progress])) {
            echo "<script>
                    alert('Task submitted successfully!');
                    window.location.href = 'employee-daily-tasks.php';
                  </script>";
        } else {
            echo "<script>alert('Failed to submit the task.');</script>";
        }
    }
}

// Handle progress update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_progress'], $_POST['task_id'], $_POST['progress'])) {
    $task_id = intval($_POST['task_id']);
    $progress = intval($_POST['progress']);
    $status = ($progress == 100) ? 'Completed' : 'Pending';

    if ($progress < 0 || $progress > 100) {
        echo "<script>alert('Invalid progress value.');</script>";
    } else {
        $update_query = "UPDATE daily_tasks SET progress = ?, status = ? WHERE id = ? AND user_id = ?";
        $stmt = $conn->prepare($update_query);
        if ($stmt->execute([$progress, $status, $task_id, $user_id])) {
            echo "<script>
                    alert('Progress updated successfully!');
                    window.location.href = 'employee-daily-tasks.php';
                  </script>";
        }
    }
}

// Fetch all tasks for the employee
$query = "SELECT id, task_name, task_description, task_date, status, progress, remark 
          FROM daily_tasks WHERE user_id = ? ORDER BY task_date DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$user_id]);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Daily Tasks</title>
    <link rel="stylesheet" href="CSS/Style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            text-align: center;
            background: #f4f4f4;
        }
        .container {
            width: 80%;
            margin: auto;
            padding: 20px;
            border-radius: 8px;
            background: white;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        h2 {
            color: #333;
        }
        .form-container {
            text-align: left;
            padding: 15px;
        }
        label {
            font-weight: bold;
        }
        input, textarea {
            width: 100%;
            padding: 10px;
            margin: 5px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        button {
            padding: 10px 15px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }
        button:hover {
            background: #0056b3;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            padding: 10px;
            border: 1px solid #ddd;
        }
        th {
            background: #007bff;
            color: white;
        }
        .progress-container {
            width: 150px;
            background-color: #e0e0e0;
            border-radius: 5px;
            height: 20px;
            position: relative;
            overflow: hidden;
        }
        .progress-bar {
            height: 100%;
            text-align: center;
            line-height: 20px;
            font-size: 12px;
            font-weight: bold;
            color: white;
            background-color: green;
            transition: width 0.5s;
        }
        .completed { color: green; font-weight: bold; }
        .pending { color: red; font-weight: bold; }
    </style>
</head>
<body>

    <div class="container">
        <h2>Submit Your Daily Task</h2>
        <div class="form-container">
            <form method="POST">
                <label>Task Name:</label>
                <input type="text" name="task_name" required>
                
                <label>Task Description:</label>
                <textarea name="task_description" required></textarea>
                
                <label>Task Date:</label>
                <input type="date" name="task_date" required>

                <label>Progress (%):</label>
                <input type="number" name="progress" min="0" max="100" value="0" required>
                
                <button type="submit">Submit Task</button>
                <button type="button" onclick="window.location.href='index.php';">Back to Dashboard</button>
            </form>
        </div>

        <h2>Your Submitted Tasks</h2>
        <table>
            <tr>
                <th>Task Name</th>
                <th>Description</th>
                <th>Task Date</th>
                <th>Status</th>
                <th>Progress</th>
                <th>Admin Remark</th>
                <th>Action</th>
            </tr>
            <?php foreach ($tasks as $task) { ?>
                <tr>
                    <td><?= htmlspecialchars($task['task_name']) ?></td>
                    <td><?= htmlspecialchars($task['task_description']) ?></td>
                    <td><?= htmlspecialchars($task['task_date']) ?></td>
                    <td class="<?= ($task['status'] === 'Completed') ? 'completed' : 'pending' ?>">
                        <?= htmlspecialchars($task['status']) ?>
                    </td>
                    <td>
                        <div class="progress-container">
                            <div class="progress-bar" style="width: <?= $task['progress'] ?>%;">
                                <?= $task['progress'] ?>%
                            </div>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($task['remark']) ?: 'No remarks yet' ?></td>
                    <td>
                        <?php if ($task['status'] !== 'Completed') { ?>
                            <form method="POST">
                                <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                <input type="number" name="progress" min="0" max="100" value="<?= $task['progress'] ?>" required>
                                <button type="submit" name="update_progress">Update</button>
                            </form>
                        <?php } else { ?>
                            ✅ Completed
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>

</body>
</html>
