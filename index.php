<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gear Exchange</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather&family=Roboto&display=swap" rel="stylesheet">

    <style>
        /* Body and background */
        body {
            font-family: 'Roboto', sans-serif;
            background-image: url('bckgrd.jpeg');
            background-size: cover;
            background-position: center;
            height: 100vh;
            color: white; /* Ensure the text color is white */
            margin: 0;
            padding: 0;
        }

        /* Container styling */
        .content {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            height: 100%;
            padding: 20px;
        }

        .title {
            font-size: 4rem;
            font-weight: bold;
            letter-spacing: 1.5px;
            color: white; /* Text color is white */
            margin-bottom: 20px;
            /* No text-shadow */
        }

        .sub-title {
            font-size: 1.5rem;
            margin-bottom: 30px;
            max-width: 600px;
            line-height: 1.5;
            color: white; /* Text color is white */
            /* No text-shadow */
        }

        .get-started-btn {
            background-color: #f9f9f9;
            color: #333;
            font-size: 1.2rem;
            font-weight: bold;
            border: none;
            padding: 12px 40px;
            cursor: pointer;
            border-radius: 25px;
            transition: all 0.3s ease;
        }

        .get-started-btn:hover {
            background-color: #003366;
            color: white;
        }
    </style>
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="content">
        <!-- Main Title -->
        <div class="title">
            Borrow, Play, Return <br> Your Gear, Your Game
        </div>

        <!-- Sub Title -->
        <div class="sub-title">
            Experience the thrill of sports with ease. Fast, simple, and accessible, borrow the equipment you need, whenever you need it.
        </div>

        <!-- "Let's Start" Button (Link to login.php) -->
        <a href="login.php">
            <button class="get-started-btn">
                Let's Start
            </button>
        </a>
    </div>

    <!-- Optional: Bootstrap JS-->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>
    <?php include 'includes/footer.php'; ?>