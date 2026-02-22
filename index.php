<?php
include 'config.php';

$limit = 6;

// Get current page safely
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

// Total records
$totalResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM students $query");
$totalRow = mysqli_fetch_assoc($totalResult);
$totalRecords = $totalRow['total'];

$totalPages = ceil($totalRecords / $limit);
if ($page > $totalPages && $totalPages > 0) $page = $totalPages;

// Get students
$result = mysqli_query($conn, "SELECT * FROM students $query ORDER BY id DESC LIMIT $start, $limit");
?>

<link rel="stylesheet" href="style.css">
<?php include 'navbar.php'; ?>

<div class="container">

<h2>Student List</h2>

<!-- SEARCH FORM -->
<form method="GET" style="margin-bottom:15px;">
    <input type="text" name="search" placeholder="Search by Name or ID"
           value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit" class="btn">Search</button>
</form>

<a href="add_student.php" class="btn">+ Add Student</a>

<!-- TABLE -->
<table>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Course</th>
</tr>

<?php
if(mysqli_num_rows($result) > 0){
    while($row = mysqli_fetch_assoc($result)){
?>
<tr>
    <td><?php echo $row['student_id']; ?></td>
    <td><?php echo $row['name']; ?></td>
    <td><?php echo $row['course']; ?></td>
</tr>
<?php
    }
} else {
    echo "<tr><td colspan='3'>No students found</td></tr>";
}
?>
</table>

<br>

<!-- SHOWING INFO -->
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