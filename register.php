<?php
// Start the session to handle redirection after successful registration
session_start();


include('config/database.php'); 

$conn = getDBConnection(); 


if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST['name']);
    $matrixnumber = trim($_POST['matrixnumber']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $faculty = trim($_POST['faculty']);
    $role = trim($_POST['role']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

  
    $name = mysqli_real_escape_string($conn, $name);
    $matrixnumber = mysqli_real_escape_string($conn, $matrixnumber);
    $email = mysqli_real_escape_string($conn, $email);
    $phone = mysqli_real_escape_string($conn, $phone);
    $faculty = mysqli_real_escape_string($conn, $faculty);
    $role = mysqli_real_escape_string($conn, $role);
    $username = mysqli_real_escape_string($conn, $username);
    $password = mysqli_real_escape_string($conn, $password);


    $hashed_password = password_hash($password, PASSWORD_DEFAULT);


    $sql = "INSERT INTO user (name, matrixnumber, email, phone, faculty, role, username, password) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";


    if ($stmt = mysqli_prepare($conn, $sql)) {

        mysqli_stmt_bind_param($stmt, "ssssssss", $name, $matrixnumber, $email, $phone, $faculty, $role, $username, $hashed_password);


        if (mysqli_stmt_execute($stmt)) {
 
            header("Location: login.php?register=success");
            exit();
        } else {

            $error_message = "Error: " . mysqli_stmt_error($stmt);
        }


        mysqli_stmt_close($stmt);
    } else {

        $error_message = "Error preparing the statement: " . mysqli_error($conn);
    }
}


mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register</title>

  <!-- Bootstrap and Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"> 
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Merriweather&family=Roboto&display=swap" rel="stylesheet">

  <style>
    body {
      background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)),
      url('loginge.jpeg') no-repeat center center fixed;
      background-size: cover; 
      font-family: 'Segoe UI', sans-serif;
      height: 100vh;
      margin: 0;
      padding-top: 10%; 
    }

    .container-box {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      height: 100vh;
    }

    .register-title {
      font-size: 4rem;
      font-weight: 700;
      color: white;
      text-shadow: 1px 1px 3px rgba(0,0,0,0.6);
      margin-bottom: 20px;
    }

    .register-box {
      background: rgba(0, 0, 0, 0.5);
      border-radius: 15px;
      padding: 30px;
      max-width: 400px;
      width: 100%;
      color: #fff;
      box-shadow: 0 0 30px rgba(0,0,0,0.4);
    }

    .register-box .form-control {
      background-color: rgba(255, 255, 255, 0.1);
      border: none;
      color: white;
    }

    .register-box .form-control::placeholder {
      color: #ccc;
    }

    .register-box .input-group-text {
      background: transparent;
      border: none;
      color: white;
    }

    .toggle-password {
      cursor: pointer;
    }


    .register-box select.form-control option {
      background-color: #333; 
      color: white; 
    }

    .error-message {
      color: red;
      text-align: center;
    }
  </style>
</head>
<body>
  <div class="container-box">

    <!-- Title -->
    <h1 class="register-title">SELMS</h1>

    <!-- Register Box -->
    <div class="register-box">
      <h2 class="text-center mb-4">Register</h2>

      <!-- Display error message if any -->
      <?php if (isset($error_message)) {
        echo "<p class='error-message'>$error_message</p>";
      } ?>

      <form method="POST" action="">
        <!-- Name Input -->
        <div class="mb-3 input-group">
          <span class="input-group-text"><i class="fa fa-user"></i></span>
          <input type="text" class="form-control" id="name" name="name" placeholder="Name" required />
        </div>

        <!-- Matrix Number Input -->
        <div class="mb-3 input-group">
          <span class="input-group-text"><i class="fa fa-id-badge"></i></span>
          <input type="text" class="form-control" id="matrixnumber" name="matrixnumber" placeholder="Matrix Number" required />
        </div>

        <!-- Email Input -->
        <div class="mb-3 input-group">
          <span class="input-group-text"><i class="fa fa-envelope"></i></span>
          <input type="email" class="form-control" id="email" name="email" placeholder="Email" required />
        </div>

        <!-- Phone Input -->
        <div class="mb-3 input-group">
          <span class="input-group-text"><i class="fa fa-phone"></i></span>
          <input type="text" class="form-control" id="phone" name="phone" placeholder="Phone" required />
        </div>

        <!-- Faculty Input -->
        <div class="mb-3 input-group">
          <span class="input-group-text"><i class="fa fa-graduation-cap"></i></span>
          <select class="form-control" id="faculty" name="faculty" required>
            <option value="" disabled selected>Choose Faculty</option>
            <option value="kolejjasmine">Kolej Jasmine</option>
            <option value="uitmpuncakperdana">UiTM Puncak Perdana</option>
            <option value="facultyofinfoscience">Faculty of Information Science</option>
            <option value="facultyoffilmtheatreanimation">Faculty of Film, Theatre and Animation</option>
          </select>
        </div>

        <!-- Role Select -->
        <div class="mb-3 input-group">
          <span class="input-group-text"><i class="fa fa-users"></i></span>
          <select class="form-control" id="role" name="role" required>
            <option value="" disabled selected>Type of Role</option>
            <option value="staff">Staff</option>
            <option value="student">Student</option>
          </select>
        </div>

        <!-- Username Input -->
        <div class="mb-3 input-group">
          <span class="input-group-text"><i class="fa fa-user"></i></span>
          <input type="text" class="form-control" id="username" name="username" placeholder="Username" required />
        </div>

        <!-- Password Input -->
        <div class="mb-3 input-group">
          <span class="input-group-text"><i class="fa fa-lock"></i></span>
          <input type="password" class="form-control" id="password" name="password" placeholder="Password" required />
          <span class="input-group-text toggle-password" onclick="togglePassword()">
            <i class="fa fa-eye-slash" id="eyeIcon"></i>
          </span>
        </div>

        <button type="submit" class="btn btn-light w-100">Register</button>
      </form>

      <p class="text-center mt-3">Already have an account? <a href="login.php">Log In</a></p>
    </div>
  </div>

  <!-- Password Show or Hide -->
  <script>
    function togglePassword() {
      const pwd = document.getElementById('password');
      const icon = document.getElementById('eyeIcon');

      if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
      } else {
        pwd.type = 'password';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
      }
    }
  </script>
</body>
</html>
