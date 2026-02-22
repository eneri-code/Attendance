<?php
include 'config.php';

if(isset($_POST['submit'])){
    $student_id = $_POST['student_id'];
    $name = $_POST['name'];
    $course = $_POST['course'];

    $sql = "INSERT INTO students (student_id, name, course) 
            VALUES ('$student_id', '$name', '$course')";
    
    mysqli_query($conn, $sql);

    header("Location: index.php");
}
?>

<link rel="stylesheet" href="style.css">
<?php include 'navbar.php'; ?>

<div class="container">
    <h2>Add Student</h2>

    <form method="POST">
        <label>Student ID</label>
        <input type="text" name="student_id" required>

        <label>Name</label>
        <input type="text" name="name" required>

        <label>Course</label>
        <input type="text" name="course" required>

        <button type="submit" name="submit" class="btn">Save Student</button>
    </form>
</div>