<?php
// Start the session to access session variables
session_start();

// Get the current user role from session
$userRole = isset($_SESSION['role']) ? $_SESSION['role'] : null;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gear Exchange</title>
    <!-- Bootstrap CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icon -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <style>
     
        .navbar {
            background-color: #003366 !important;
            color: white !important;
            padding-top: 10px; 
            padding-bottom: 10px; 
        }

        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem; 
            color: white;
        }

        .nav-link {
            color: white;
            font-size: 1rem; 
        }

        .nav-link:hover {
            color: #f9f9f9;
        }

        .navbar-nav.ml-auto {
            margin-left: auto !important;
        }

        .navbar-nav .ms-3 {
            margin-left: 1rem;
        }

        /* Hide navbar links if on index.php */
        <?php if (basename($_SERVER['PHP_SELF']) == 'index.php'): ?>
            .navbar-nav {
                display: none;
            }
        <?php endif; ?>
    </style>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container-fluid">
            <!-- Navbar Brand -->
            <a class="navbar-brand" href="#">SELMS</a>

            <!-- Toggle button for smaller screens (shows only logo initially) -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Navbar Links (Only show if not on index.php) -->
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <?php if ($userRole == 'staff'): ?>
                        <!-- Staff Specific Links -->
                        <li class="nav-item">
                            <a class="nav-link" href="staffdashboard.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="equipmentlist.php">Equipment</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="categorylist.php">Category</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="equipmentborrowlist.php">Borrow</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="equipmentreturnlist.php">Return</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="userdetails.php">User Management</a>
                        </li>
                    <?php elseif ($userRole == 'student'): ?>
                        <!-- Student Specific Links -->
                        <li class="nav-item">
                            <a class="nav-link" href="studentdashboard.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="equipmentborrowlist.php">Borrow</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="equipmentreturnlist.php">Return</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="userdetails.php">User Management</a>
                        </li>
                    <?php endif; ?>
                </ul>
                <!-- Aligning the Logout to the right (Hide on index.php) -->
                <?php if (basename($_SERVER['PHP_SELF']) != 'index.php'): ?>
                    <div class="navbar-nav ml-auto d-flex align-items-center">
                        <!-- Logout Link -->
                        <a class="nav-link ms-3" href="logout.php">Logout</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Bootstrap JavaScript CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-oP6m67EdXY3SZZoe6A0aKNwg6S45FDR0VC/3pTdsJ6/JzAfn9INjT6pYjjHFbhBz" crossorigin="anonymous"></script>

</body>

</html>