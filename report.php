<?php
include 'config.php';

$limit = 6;

// Safe page number
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

$start = ($page - 1) * $limit;

// Search
$search = "";
$query = "";

if (isset($_GET['search']) && $_GET['search'] != "") {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $query = "WHERE name LIKE '%$search%' OR student_id LIKE '%$search%'";
}

// Total students count
$totalResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM students $query");
$totalRow = mysqli_fetch_assoc($totalResult);
$totalRecords = $totalRow['total'];
$totalPages = ceil($totalRecords / $limit);

if ($page > $totalPages && $totalPages > 0) $page = $totalPages;

// Get students with pagination + search
$students = mysqli_query($conn, "SELECT * FROM students $query ORDER BY id DESC LIMIT $start, $limit");
?>

<link rel="stylesheet" href="style.css">
<?php include 'navbar.php'; ?>

<div class="container">

<h2>Attendance Report</h2>

<!-- SEARCH -->
<form method="GET" style="margin-bottom:15px;">
    <input type="text" name="search" placeholder="Search by Name or ID"
           value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit" class="btn">Search</button>
</form>

<table>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Course</th>
    <th>Attendance %</th>
</tr>

<?php
if(mysqli_num_rows($students) > 0){

while($row = mysqli_fetch_assoc($students)){

    $id = $row['id'];

    // Total classes
    $total = mysqli_query($conn, "SELECT COUNT(*) as total FROM attendance WHERE student_id=$id");
    $totalRow = mysqli_fetch_assoc($total);
    $totalClasses = $totalRow['total'];

    // Present classes
    $present = mysqli_query($conn, "SELECT COUNT(*) as present FROM attendance 
                                    WHERE student_id=$id AND status='Present'");
    $presentRow = mysqli_fetch_assoc($present);
    $presentClasses = $presentRow['present'];

    // Calculate percentage
    $percentage = 0;
    if($totalClasses > 0){
        $percentage = ($presentClasses / $totalClasses) * 100;
    }

    $class = ($percentage < 75) ? "low-attendance" : "";
?>

<tr class="<?php echo $class; ?>">
    <td><?php echo $row['student_id']; ?></td>
    <td><?php echo $row['name']; ?></td>
    <td><?php echo $row['course']; ?></td>
    <td><?php echo round($percentage,2); ?>%</td>
</tr>

<?php
}
} else {
    echo "<tr><td colspan='4'>No students found</td></tr>";
}
?>
</table>

<br>

<?php
$showingStart = $totalRecords > 0 ? $start + 1 : 0;
$showingEnd = ($start + $limit > $totalRecords) ? $totalRecords : $start + $limit;
?>

<p>
Showing <?php echo $showingStart; ?> to <?php echo $showingEnd; ?>
of <?php echo $totalRecords; ?> entries
</p>

<!-- PAGINATION -->
<div>

<?php if($page > 1){ ?>
    <a class="btn" href="?page=<?php echo $page-1; ?>&search=<?php echo $search; ?>">Previous</a>
<?php } ?>

<?php for($i = 1; $i <= $totalPages; $i++){ ?>
    <a class="btn"
       style="<?php if($page == $i) echo 'background:#28a745;'; ?>"
       href="?page=<?php echo $i; ?>&search=<?php echo $search; ?>">
       <?php echo $i; ?>
    </a>
<?php } ?>

<?php if($page < $totalPages){ ?>
    <a class="btn" href="?page=<?php echo $page+1; ?>&search=<?php echo $search; ?>">Next</a>
<?php } ?>

</div>

</div>