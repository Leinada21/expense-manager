<?php
session_start();
include 'config.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard - Expense Manager</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<a href="logout.php" class="logout-btn">Logout</a>
<button id="darkToggle" class="dark-toggle">🌙</button>

<h2>Welcome, <?php echo $_SESSION['name']; ?></h2>

<form action="set_budget.php" method="POST" class="budget-form">
    <input type="number" step="0.01" name="budget" placeholder="Set Monthly Budget (€)" required>
    <button type="submit">Save Budget</button>
</form>

<form action="add_expense.php" method="POST">
    <input type="text" name="title" placeholder="Title" required>
    <input type="number" step="0.01" name="amount" placeholder="Amount (€)" required>
    <input type="date" name="date" required>

    <select name="category" required>
        <option value="">Category</option>
        <option>Food</option>
        <option>Transport</option>
        <option>Entertainment</option>
        <option>Bills</option>
        <option>Other</option>
    </select>

    <button type="submit">Add</button>
</form>

<form method="GET">
<input type="text" name="search" placeholder="Search expense..."
value="<?= $_GET['search'] ?? '' ?>">

<select name="filter_category">
    <option value="">All</option>
    <?php
    $cat_sql = "SELECT DISTINCT category FROM expenses WHERE user_id='$user_id'";
    $cat_result = $conn->query($cat_sql);
    while($cat = $cat_result->fetch_assoc()){
        $sel = ($_GET['filter_category'] ?? '') == $cat['category'] ? 'selected':'';
        echo "<option $sel>{$cat['category']}</option>";
    }
    ?>
</select>

<div class="date-group">
<div>
<label>Start</label>
<input type="date" name="filter_start" value="<?= $_GET['filter_start'] ?? '' ?>">
</div>

<div>
<label>End</label>
<input type="date" name="filter_end" value="<?= $_GET['filter_end'] ?? '' ?>">
</div>
</div>

<button type="submit">Filter</button>
</form>

<?php
$sql = "SELECT * FROM expenses WHERE user_id='$user_id'";
$conditions = [];

if(!empty($_GET['search'])){
    $search = $conn->real_escape_string($_GET['search']);
    $conditions[] = "(title LIKE '%$search%' 
                    OR category LIKE '%$search%' 
                    OR amount LIKE '%$search%')";
}

if(!empty($_GET['filter_category']))
    $conditions[] = "category='{$_GET['filter_category']}'";

if(!empty($_GET['filter_start']))
    $conditions[] = "DATE(date) >= '{$_GET['filter_start']}'";

if(!empty($_GET['filter_end']))
    $conditions[] = "DATE(date) <= '{$_GET['filter_end']}'";

if($conditions)
    $sql .= " AND ".implode(" AND ",$conditions);

$sql .= " ORDER BY date DESC";
$result = $conn->query($sql);
?>

<table>
<tr>
<th>Title</th>
<th>Amount</th>
<th>Date</th>
<th>Category</th>
<th>Action</th>
</tr>

<?php
if($result->num_rows>0){
while($row=$result->fetch_assoc()){
echo "<tr>
<td>{$row['title']}</td>
<td>€{$row['amount']}</td>
<td>{$row['date']}</td>
<td>{$row['category']}</td>
<td>
<a href='edit_expense.php?id={$row['id']}'>Edit</a>
<a href='delete_expense.php?id={$row['id']}' onclick=\"return confirm('Delete expense?')\">Delete</a>
</td>
</tr>";
}
}else{
echo "<tr><td colspan='5'>No expenses found</td></tr>";
}
?>
</table>

<?php
$total = $conn->query("SELECT SUM(amount) t FROM expenses WHERE user_id='$user_id'")
              ->fetch_assoc()['t'] ?? 0;

$currentMonth = date('Y-m');

$monthly = $conn->query("SELECT SUM(amount) m FROM expenses
                         WHERE user_id='$user_id'
                         AND DATE_FORMAT(date,'%Y-%m')='$currentMonth'")
                ->fetch_assoc()['m'] ?? 0;

$budget = 0;
$q = $conn->query("SELECT budget FROM budgets
                   WHERE user_id='$user_id'
                   AND month='$currentMonth'");
if($q && $q->num_rows>0){
    $budget = $q->fetch_assoc()['budget'];
}

$remaining = $budget - $monthly;
?>

<div class="totals-container">
<div class="total-card">
<span>Total</span>
<strong>€<?= number_format($total,2) ?></strong>
</div>

<div class="total-card">
<span>This Month</span>
<strong>€<?= number_format($monthly,2) ?></strong>
</div>

<div class="total-card">
<span>Budget</span>
<strong>€<?= number_format($budget,2) ?></strong>
</div>

<div class="total-card <?= $remaining<0?'danger-card':'' ?>">
<span>Remaining</span>
<strong>€<?= number_format($remaining,2) ?></strong>
</div>
</div>

<?php if($budget > 0): ?>

    <?php if($monthly >= $budget): ?>
        <div class="budget-alert">
            ⚠ You exceeded your monthly budget by 
            <strong>€<?= number_format($monthly - $budget,2) ?></strong>
        </div>

    <?php elseif($monthly >= ($budget * 0.8)): ?>
        <div class="budget-warning">
            ⚠ Warning: You used 
            <strong><?= round(($monthly/$budget)*100) ?>%</strong>
            of your budget.
        </div>
    <?php endif; ?>

<?php endif; ?>

<?php
$chart = $conn->query("SELECT category, SUM(amount) total
                       FROM expenses
                       WHERE user_id='$user_id'
                       GROUP BY category");

$labels=[];
$data=[];

while($c=$chart->fetch_assoc()){
    $labels[]=$c['category'];
    $data[]=$c['total'];
}
?>

<h3>Expense Statistics</h3>
<div class="chart-box">
<canvas id="expenseChart"></canvas>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('expenseChart'),{
    type:'bar',
    data:{
        labels: <?= json_encode($labels) ?>,
        datasets:[{
            data: <?= json_encode($data) ?>,
            borderRadius:6
        }]
    },
    options:{
        plugins:{legend:{display:false}},
        scales:{y:{beginAtZero:true}}
    }
});
</script>

<script>
document.addEventListener("DOMContentLoaded", function(){
    const toggle = document.getElementById("darkToggle");

    if(localStorage.getItem("darkMode") === "on"){
        document.body.classList.add("dark");
        toggle.textContent = "☀️";
    }

    toggle.addEventListener("click", function(){
        document.body.classList.toggle("dark");

        if(document.body.classList.contains("dark")){
            localStorage.setItem("darkMode","on");
            toggle.textContent = "☀️";
        } else {
            localStorage.setItem("darkMode","off");
            toggle.textContent = "🌙";
        }
    });
});
</script>

</body>
</html>