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

// Total records
$totalResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM students $query");
$totalRow = mysqli_fetch_assoc($totalResult);
$totalRecords = $totalRow['total'];
$totalPages = ceil($totalRecords / $limit);

if ($page > $totalPages && $totalPages > 0) $page = $totalPages;

// Get students with pagination + search
$students = mysqli_query($conn, "SELECT * FROM students $query ORDER BY id DESC LIMIT $start, $limit");

// SAVE ATTENDANCE
if(isset($_POST['submit'])){
    $date = $_POST['date'];

    foreach($_POST['status'] as $student_id => $status){
        mysqli_query($conn, "INSERT INTO attendance (student_id, date, status)
                             VALUES ('$student_id', '$date', '$status')");
    }

    echo "<script>alert('Attendance Saved Successfully!');</script>";
}
?>

<link rel="stylesheet" href="style.css">
<?php include 'navbar.php'; ?>

<div class="container">

<h2>Record Attendance</h2>

<!-- SEARCH -->
<form method="GET" style="margin-bottom:15px;">
    <input type="text" name="search" placeholder="Search by Name or ID"
           value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit" class="btn">Search</button>
</form>

<form method="POST">

<label>Date:</label>
<input type="date" name="date" required>

<table>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Course</th>
    <th>Last Status</th>
    <th>New Status</th>
</tr>

<?php
if(mysqli_num_rows($students) > 0){

while($row = mysqli_fetch_assoc($students)){

    $student_id = $row['id'];

    // Get last attendance
    $last = mysqli_query($conn, "SELECT status FROM attendance
                                 WHERE student_id=$student_id
                                 ORDER BY date DESC LIMIT 1");

    $lastStatus = mysqli_fetch_assoc($last);
    $statusText = $lastStatus ? $lastStatus['status'] : "No Record";

    $class = "";
    if($statusText == "Present") $class = "status-present";
    elseif($statusText == "Absent") $class = "status-absent";
    elseif($statusText == "Late") $class = "status-late";
?>

<tr>
    <td><?php echo $row['student_id']; ?></td>
    <td><?php echo $row['name']; ?></td>
    <td><?php echo $row['course']; ?></td>

    <td>
        <?php if($statusText != "No Record"){ ?>
            <span class="<?php echo $class; ?>">
                <?php echo $statusText; ?>
            </span>
        <?php } else { echo "No Record"; } ?>
    </td>

    <td>
        <select name="status[<?php echo $student_id; ?>]">
            <option value="Present">Present</option>
            <option value="Absent">Absent</option>
            <option value="Late">Late</option>
        </select>
    </td>
</tr>

<?php
}
} else {
    echo "<tr><td colspan='5'>No students found</td></tr>";
}
?>
</table>

<br>
<button type="submit" name="submit" class="btn">Save Attendance</button>
</form>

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