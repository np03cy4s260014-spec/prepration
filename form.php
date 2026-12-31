
<?php
require __DIR__ . '/connect.php';

$categoryStmt = $pdo->query(
    'SELECT CategoryID, CategoryName FROM Categories ORDER BY CategoryName'
);

$categories = $categoryStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= isset($record) ? 'Edit Course' : 'Add Course' ?></title>
</head>
<body>

<h1><?= isset($record) ? 'Edit Course' : 'Add New Course' ?></h1>

<?php if (!empty($errors)): ?>
    <?php foreach ($errors as $error): ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php endforeach; ?>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" action="<?= isset($record) ? 'edit.php?id=' . $record['CourseID'] : 'add.php' ?>">

    <label>Course Title</label>
    <input type="text" name="title" value="<?= htmlspecialchars($title ?? '') ?>" required>

    <br><br>

    <label>Description</label>
    <textarea name="description" required><?= htmlspecialchars($description ?? '') ?></textarea>

    <br><br>

    <label>Category</label>
    <select name="categoryID" required>
        <option value="">Select Category</option>

        <?php foreach ($categories as $category): ?>
            <option value="<?= $category['CategoryID'] ?>"
                <?= (string)($categoryID ?? '') === (string)$category['CategoryID'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($category['CategoryName']) ?>
            </option>
        <?php endforeach; ?>

    </select>

    <br><br>

    <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
    <input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">

    <br><br>

    <label>Alt Text</label>
    <input type="text" name="altText" value="<?= htmlspecialchars($altText ?? '') ?>" required>

    <br><br>

    <label>Level</label>
    <input type="text" name="level" value="<?= htmlspecialchars($level ?? '') ?>" required>

    <br><br>

    <label>Duration (Weeks)</label>
    <input type="number" name="duration" value="<?= htmlspecialchars($duration ?? '') ?>" required>

    <br><br>

    <button type="submit">
        <?= isset($record) ? 'Update Course' : 'Add Course' ?>
    </button>

</form>

<p><a href="index.php">Back to Courses</a></p>

</body>
</html>
```