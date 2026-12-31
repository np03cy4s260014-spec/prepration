

<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT CourseID, CategoryID, Title, Description, Image, AltText, Level, DurationWeeks
     FROM Courses WHERE CourseID = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    exit('Course not found.');
}

$title = $record['Title'];
$description = $record['Description'];
$categoryID = $record['CategoryID'];
$image = $record['Image'];
$altText = $record['AltText'];
$level = $record['Level'];
$duration = $record['DurationWeeks'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryID = $_POST['categoryID'] ?? '';
    $altText = trim($_POST['altText'] ?? '');
    $level = trim($_POST['level'] ?? '');
    $duration = $_POST['duration'] ?? '';

    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Title is required.';
    }

    if ($description === '' || $categoryID === '' ||
        $altText === '' || $level === '' || $duration === '') {
        $errors[] = 'Please fill in all fields.';
    }

    $maxSize = 2 * 1024 * 1024;

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $imageFile = null;
    $imagePath = null;
    $mime = null;
    $file = $_FILES['file'] ?? null;

    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;

        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE Courses
                 SET CategoryID = :categoryID,
                     Title = :title,
                     Description = :description,
                     Image = COALESCE(:image, Image),
                     AltText = :altText,
                     Level = :level,
                     DurationWeeks = :duration
                 WHERE CourseID = :id'
            );

            $stmt->execute([
                'categoryID' => $categoryID,
                'title' => $title,
                'description' => $description,
                'image' => $imageFile,
                'altText' => $altText,
                'level' => $level,
                'duration' => $duration,
                'id' => $id
            ]);

            if ($imageFile !== null && !empty($record['Image'])) {
                $oldPath = __DIR__ . '/uploads/'
                    . basename($record['Image']);

                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }

            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}

require __DIR__ . '/form.php';
?>
