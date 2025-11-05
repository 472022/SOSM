<?php
// Script to fix the student dashboard.php file

// Define the file path
$file_path = 'C:\xampp\htdocs\integrate\student\dashboard.php';

// Check if the file exists
if (!file_exists($file_path)) {
    die("Error: The file $file_path does not exist.");
}

// Read the file content
$content = file_get_contents($file_path);
if ($content === false) {
    die("Error: Unable to read the file $file_path.");
}

// Create a backup of the original file
$backup_path = $file_path . '.bak';
if (!file_put_contents($backup_path, $content)) {
    die("Error: Unable to create backup file $backup_path.");
}

// Replace the problematic lines
$content = str_replace(
    "\$student_year = \$student['year'];", 
    "\$student_year = \$student['present_class'] ?? '';", 
    $content
);

$content = str_replace(
    "\$student_batch = \$student['batch'];", 
    "\$student_batch = ''; // Batch column was dropped", 
    $content
);

// Write the modified content back to the file
if (!file_put_contents($file_path, $content)) {
    die("Error: Unable to write to the file $file_path.");
}

echo "Success: The dashboard.php file has been fixed. A backup was created at $backup_path.";
?>