
<?php
require __DIR__ . '/connect.php';

$search = trim($_GET['q'] ?? '');
$level = trim($_GET['level'] ?? '');
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);

if ($page === false || $page < 1) {
    $page = 1;
}

$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(Title LIKE :search OR Description LIKE :search)';
    $params['search'] = '%' . $search . '%';
}

if ($level !== '') {
    $where[] = 'Level = :level';
    $params['level'] = $level;
}

$whereSQL = '';

if ($where) {
    $whereSQL = ' WHERE ' . implode(' AND ', $where);
}

$countStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM Courses' . $whereSQL
);
$countStmt->execute($params);

$totalCourses = $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalCourses / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$stmt = $pdo->prepare(
    'SELECT CourseID, CategoryID, Title, Description, Image, AltText, Level, DurationWeeks
     FROM Courses'
     . $whereSQL .
    ' ORDER BY CourseID DESC LIMIT :limit OFFSET :offset'
);

foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$rows = $stmt->fetchAll();

$beginnerCourses = [];
$courseSummaries = [];
$totalWeeks = 0;

foreach ($rows as $course) {
    if ($course['Level'] === 'Beginner') {
        $beginnerCourses[] = $course;
    }

    $courseSummaries[] = $course['Title'] . ' - ' . $course['Level'];
    $totalWeeks += (int) $course['DurationWeeks'];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BB Elearning Website</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>

<header>
    <nav class="navbar">
        <a href="#home" class="logo">BisestaBasnet</a>

        <ul class="nav-list">
            <li><a href="#home">Home</a></li>
            <li><a href="#courses">Courses</a></li>
            <li><a href="#beginner">Beginner Courses</a></li>
            <li><a href="#glance">Course Summary</a></li>
            <li><a href="#about">About</a></li>
            <li><a href="add.php">Add Course</a></li>
        </ul>
    </nav>
</header>

<section class="hero" id="home">
    <p class="welcome"></p>
    <h1>Explore Elearning</h1>
    <p>Start your learning journey with BB Elearning.</p>
</section>

<main>

    <section class="courses-section" id="courses">

        <div class="section-heading">
            <h2>Explore Our Topics</h2>
        </div>

        <form method="GET" action="index.php">

            <input
                type="text"
                name="q"
                class="search-input"
                placeholder="Search courses..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <select name="level">
                <option value="">All Levels</option>
                <option value="Beginner" <?= $level === 'Beginner' ? 'selected' : '' ?>>Beginner</option>
                <option value="Intermediate" <?= $level === 'Intermediate' ? 'selected' : '' ?>>Intermediate</option>
                <option value="Advanced" <?= $level === 'Advanced' ? 'selected' : '' ?>>Advanced</option>
            </select>

            <button type="submit">Search</button>

            <a href="index.php">Clear</a>

            <a href="form.php" class="add-resource-btn">+ Add New Resource</a>

        </form>

        <div class="course-grid">

            <?php if (!$rows): ?>
                <p>No records found.</p>
            <?php endif; ?>

            <?php foreach ($rows as $course): ?>

                <article class="course-card">

                    <div class="course-image">

                        <?php if (!empty($course['Image'])): ?>
                            <?php
                            $imageSrc = $course['Image'];

                            if (strpos($imageSrc, '/') === false) {
                                $imageSrc = 'uploads/' . $imageSrc;
                            }
                            ?>

                            <img
                                src="<?= htmlspecialchars($imageSrc) ?>"
                                alt="<?= htmlspecialchars($course['AltText'] ?? '') ?>"
                            >
                        <?php endif; ?>

                    </div>

                    <div class="course-content">

                        <h3><?= htmlspecialchars($course['Title']) ?></h3>

                        <p><?= htmlspecialchars($course['Description'] ?? '') ?></p>

                        <p class="course-detail">
                            Category ID: <?= htmlspecialchars($course['CategoryID']) ?>
                        </p>

                        <p class="course-detail">
                            Level: <?= htmlspecialchars($course['Level']) ?>
                        </p>

                        <p class="course-detail">
                            Duration: <?= htmlspecialchars($course['DurationWeeks']) ?> weeks
                        </p>

                        <a href="edit.php?id=<?= $course['CourseID'] ?>">Edit Course</a>
                        <a href="delete.php?id=<?= $course['CourseID'] ?>">Delete Course</a>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

        <div class="pagination">

            <?php if ($page > 1): ?>
                <a href="?q=<?= urlencode($search) ?>&level=<?= urlencode($level) ?>&page=<?= $page - 1 ?>">Previous</a>
            <?php endif; ?>

            <span>Page <?= $page ?> of <?= $totalPages ?></span>

            <?php if ($page < $totalPages): ?>
                <a href="?q=<?= urlencode($search) ?>&level=<?= urlencode($level) ?>&page=<?= $page + 1 ?>">Next</a>
            <?php endif; ?>

        </div>

    </section>

    <section class="extra-section" id="beginner">

        <div class="section-heading">
            <h2>Beginner Courses</h2>
        </div>

        <div class="course-grid">

            <?php if (!$beginnerCourses): ?>
                <p>No beginner courses found.</p>
            <?php endif; ?>

            <?php foreach ($beginnerCourses as $course): ?>

                <article class="course-card">

                    <div class="course-image">

                        <?php if (!empty($course['Image'])): ?>
                            <?php
                            $imageSrc = $course['Image'];

                            if (strpos($imageSrc, '/') === false) {
                                $imageSrc = 'uploads/' . $imageSrc;
                            }
                            ?>

                            <img
                                src="<?= htmlspecialchars($imageSrc) ?>"
                                alt="<?= htmlspecialchars($course['AltText'] ?? '') ?>"
                            >
                        <?php endif; ?>

                    </div>

                    <div class="course-content">

                        <h3><?= htmlspecialchars($course['Title']) ?></h3>

                        <p><?= htmlspecialchars($course['Description'] ?? '') ?></p>

                        <p class="course-detail">
                            Level: <?= htmlspecialchars($course['Level']) ?>
                        </p>

                        <p class="course-detail">
                            Duration: <?= htmlspecialchars($course['DurationWeeks']) ?> weeks
                        </p>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

    <section class="extra-section" id="glance">

        <div class="section-heading">
            <h2>Course at a Glance</h2>
        </div>

        <ul class="summary-list">

            <?php foreach ($courseSummaries as $summary): ?>
                <li><?= htmlspecialchars($summary) ?></li>
            <?php endforeach; ?>

        </ul>

        <div class="total-time">
            <h3>Total study time: <?= $totalWeeks ?> weeks</h3>
        </div>

    </section>

    <section class="information-section" id="about">

        <h2>About Us</h2>

        <p>BB Elearning provides learning resources to help students understand computing and technology.</p>

    </section>

</main>

<footer>
    <p>© 2026 BB Elearning Website. All Rights Reserved.</p>
</footer>

</body>
</html>
