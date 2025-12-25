<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != "employee") {
    header("Location: login.php");
    exit();
}

include "DB_connection.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['id'];
    $status = $_POST['status'];

    if ($status == "Present") {
        // Check if user has already checked in today
        $checkQuery = "SELECT * FROM attendance WHERE user_id = ? AND date = CURDATE()";
        $stmt = $conn->prepare($checkQuery);
        $stmt->execute([$user_id]);
        $existingRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$existingRecord) {
            // Insert new check-in record
            $query = "INSERT INTO attendance (user_id, date, status, check_in_time) VALUES (?, CURDATE(), 'Present', NOW())";
            $stmt = $conn->prepare($query);
            $stmt->execute([$user_id]);
            header("Location: employee-attendance.php?success=Check-in successful!");
        } else {
            header("Location: employee-attendance.php?error=You have already checked in today.");
        }
    } elseif ($status == "Check-out") {
        // Ensure that a check-in exists before checking out
        $checkQuery = "SELECT * FROM attendance WHERE user_id = ? AND date = CURDATE() AND check_in_time IS NOT NULL AND check_out_time IS NULL";
        $stmt = $conn->prepare($checkQuery);
        $stmt->execute([$user_id]);
        $existingRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingRecord) {
            // Update record with check-out time
            $query = "UPDATE attendance SET check_out_time = NOW() WHERE user_id = ? AND date = CURDATE()";
            $stmt = $conn->prepare($query);
            $stmt->execute([$user_id]);
            header("Location: employee-attendance.php?success=Check-out successful!");
        } else {
            header("Location: employee-attendance.php?error=You need to check-in before checking out.");
        }
    } elseif ($status == "Absent" || $status == "Leave") {
        // Handle Absent or Leave status
        $query = "INSERT INTO attendance (user_id, date, status) VALUES (?, CURDATE(), ?)";
        $stmt = $conn->prepare($query);
        $stmt->execute([$user_id, $status]);
        header("Location: employee-attendance.php?success=Attendance recorded!");
    } else {
        header("Location: employee-attendance.php?error=Invalid attendance status.");
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Employee Attendance</title>
    <link rel="stylesheet" href="CSS/Style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 20px;
            text-align: center;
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
        .alert {
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 5px;
            font-weight: bold;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
        }
        form {
            text-align: left;
            margin-bottom: 20px;
        }
        label {
            font-weight: bold;
        }
        select, button {
            width: 100%;
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        button {
            background: #007bff;
            color: white;
            font-weight: bold;
            cursor: pointer;
            border: none;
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
        .present { color: green; font-weight: bold; }
        .absent { color: red; font-weight: bold; }
        .leave { color: orange; font-weight: bold; }
    </style>
</head>
<body>

    <div class="container">
        <h2>Mark Your Attendance</h2>

        <?php if (isset($_GET['success'])) { ?>
            <div class="alert success"><?= htmlspecialchars($_GET['success']); ?></div>
        <?php } elseif (isset($_GET['error'])) { ?>
            <div class="alert error"><?= htmlspecialchars($_GET['error']); ?></div>
        <?php } ?>

        <form method="POST">
            <label>Status:</label>
            <select name="status" required>
                <option value="Present">Check-in</option>
                <option value="Check-out">Check-out</option>
                <option value="Absent">Absent</option>
                <option value="Leave">Leave</option>
            </select>
            <button type="submit">Submit</button>
            <button type="button" onclick="window.location.href='index.php';">Back to Dashboard</button>
        </form>

        <h2>Your Attendance Records</h2>
        <table>
            <tr><th>Date</th><th>Status</th><th>Check-in</th><th>Check-out</th></tr>
            <?php
            $stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? ORDER BY date DESC");
            $stmt->execute([$_SESSION['id']]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $statusClass = strtolower($row['status']); // Convert status to lowercase for CSS class
                echo "<tr>
                    <td>{$row['date']}</td>
                    <td class='$statusClass'>{$row['status']}</td>
                    <td>" . ($row['check_in_time'] ? $row['check_in_time'] : "—") . "</td>
                    <td>" . ($row['check_out_time'] ? $row['check_out_time'] : "—") . "</td>
                </tr>";
            }
            ?>
        </table>
    </div>

</body>
</html>
