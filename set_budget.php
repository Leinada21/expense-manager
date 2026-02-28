<?php
include "db.php";
session_start();

$user_id = $_SESSION['user_id'];
$amount = $_POST['budget_amount'];
$current_month = date("Y-m");

$query = "INSERT INTO budgets (user_id, month, amount)
          VALUES ('$user_id', '$current_month', '$amount')
          ON DUPLICATE KEY UPDATE amount='$amount'";

mysqli_query($conn, $query);

header("Location: dashboard.php");
?>