<?php
    declare(strict_types=1);

    // Define Base Directory
    define(
        'BASE_DIR', 
        dirname(__DIR__, 2)
    );

    include_once BASE_DIR. '/includes/errors/data.php'; 
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title><?= $appName ?> | <?= $status ?> — Page not found</title>
    <!-- Include Head Section -->
    <?php include_once BASE_DIR . '/includes/public/head.php'; ?>
</head>

<body>

    <!-- Include Header Section -->
    <?php include_once BASE_DIR. '/includes/public/header.php'; ?>

    <!-- Single Page Header start -->
    <div class="container-fluid page-header py-5">
        <h1 class="text-center text-white display-6 wow fadeInUp" data-wow-delay="0.1s">Error <?= $status ?> Page</h1>
        <ol class="breadcrumb justify-content-center mb-0 wow fadeInUp" data-wow-delay="0.3s">
            <li class="breadcrumb-item"><a href="/">Home</a></li>
            <li class="breadcrumb-item"><a href="#">Pages</a></li>
            <li class="breadcrumb-item active text-white">Error <?= $status ?></li>
        </ol>
    </div>
    <!-- Single Page Header End -->

    <!-- 404 Start -->
    <div class="container-fluid py-5">
        <div class="container py-5 text-center">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <i class="bi bi-exclamation-triangle display-1 text-secondary"></i>
                    <h1 class="display-1">Error <?= $status ?></h1>
                    <h2>This requested route, <b><?= $path ?></b> doesn't exist.</h2>
                    
                    <?php if ($debug && !empty($exception)): ?>
                        <p class="mb-4"><?= htmlspecialchars(is_string($exception) ? $exception : $exception->getMessage()) ?></p>
                        <?php else: ?>
                        <p class="mb-4">
                            The page you're looking for may have been moved, renamed,
                            or never registered in your routes file.
                        </p>
                    <?php endif; ?>

                    <p class="mb-4 hint">
                        Developer? Check <code>routes/web.php</code> — this path isn't defined.
                    </p>

                    <a class="btn btn-primary rounded-pill py-3 px-5" href="/">Go Back To Home</a>
                </div>
            </div>
        </div>
    </div>
    <!-- 404 End -->

    <!-- Include Footer Section -->
    <?php include_once BASE_DIR . '/includes/public/footer.php'; ?>

</body>
</html>