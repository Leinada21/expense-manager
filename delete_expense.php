<?php
session_start();
include 'config.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if(isset($_GET['id'])){
    $expense_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];

    // Kontrollo që expense i përket user-it
    $sql = "DELETE FROM expenses WHERE id='$expense_id' AND user_id='$user_id'";
    if($conn->query($sql) === TRUE){
        header("Location: dashboard.php"); // kthehu tek dashboard
    } else {
        echo "Error deleting expense: " . $conn->error;
    }
} else {
    header("Location: dashboard.php");
}
?>