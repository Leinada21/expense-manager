<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "expense_manager";

// Krijo lidhjen me databazën
$conn = new mysqli($servername, $username, $password, $dbname);

// Kontrollo lidhjen
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
