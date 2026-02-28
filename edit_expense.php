<?php
session_start();
include 'config.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if(isset($_GET['id'])){
    $id = $_GET['id'];
    $sql = "SELECT * FROM expenses WHERE id='$id' AND user_id='$user_id'";
    $result = $conn->query($sql);
    $expense = $result->fetch_assoc();
}

if(isset($_POST['update'])){
    $id = $_POST['id'];
    $title = $_POST['title'];
    $amount = $_POST['amount'];
    $date = $_POST['date'];
    $category = $_POST['category'];

    $sql = "UPDATE expenses 
            SET title='$title', amount='$amount', date='$date', category='$category'
            WHERE id='$id' AND user_id='$user_id'";

    if($conn->query($sql) === TRUE){
        header("Location: dashboard.php");
        exit();
    } else {
        echo "Error updating!";
    }
}
?>
<h2>Edit Expense</h2>

<form method="POST">
    <input type="hidden" name="id" value="<?php echo $expense['id']; ?>">

    Title:<br>
    <input type="text" name="title" value="<?php echo $expense['title']; ?>" required><br><br>

    Amount:<br>
    <input type="number" step="0.01" name="amount" value="<?php echo $expense['amount']; ?>" required><br><br>

    Date:<br>
    <input type="date" name="date" value="<?php echo $expense['date']; ?>" required><br><br>

    Category:<br>
<select name="category" required>
    <option value="Food" <?php if($row['category']=="Food") echo "selected"; ?>>Food</option>
    <option value="Transport" <?php if($row['category']=="Transport") echo "selected"; ?>>Transport</option>
    <option value="Entertainment" <?php if($row['category']=="Entertainment") echo "selected"; ?>>Entertainment</option>
    <option value="Bills" <?php if($row['category']=="Bills") echo "selected"; ?>>Bills</option>
    <option value="Other" <?php if($row['category']=="Other") echo "selected"; ?>>Other</option>
</select><br><br>

    <button type="submit" name="update">Update Expense</button>
</form>