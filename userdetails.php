<?php
include 'includes/header.php';
include 'config/database.php';

/* ---------------------------
   AUTH CHECK
---------------------------- */
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$conn = getDBConnection();
$username = $_SESSION['username'];

/* ---------------------------
   FETCH USER DATA
---------------------------- */
$sql = "SELECT * FROM user WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("User not found.");
}

$user = $result->fetch_assoc();

/* ---------------------------
   UPDATE PROFILE
---------------------------- */
if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST['delete_account'])) {

    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $faculty  = trim($_POST['faculty']);
    $role     = trim($_POST['role']);
    $newUser  = trim($_POST['username']);

    $updateSql = "UPDATE user 
                  SET name = ?, email = ?, phone = ?, faculty = ?, role = ?, username = ?
                  WHERE username = ?";

    $updateStmt = $conn->prepare($updateSql);
    $updateStmt->bind_param(
        "sssssss",
        $name,
        $email,
        $phone,
        $faculty,
        $role,
        $newUser,
        $username
    );

    if ($updateStmt->execute()) {
        $_SESSION['username'] = $newUser;
        header("Location: userdetails.php?update=success");
        exit();
    } else {
        $error = "Failed to update profile.";
    }
}

/* ---------------------------
   DELETE ACCOUNT
---------------------------- */
if (isset($_POST['delete_account'])) {

    $deleteSql = "DELETE FROM user WHERE username = ?";
    $deleteStmt = $conn->prepare($deleteSql);
    $deleteStmt->bind_param("s", $username);

    if ($deleteStmt->execute()) {
        session_destroy();
        header("Location: login.php?deleted=success");
        exit();
    } else {
        $error = "Failed to delete account.";
    }
}

$conn->close();
?>

<style>
.page-background {
    background-image: url('bc2.jpeg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    min-height: 100vh;
    padding: 60px 0;
    position: relative;
}

.page-background::before {
    content: "";
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.55);
    z-index: 0;
}

.page-content {
    position: relative;
    z-index: 1;
}

/* Glass card */
.card {
    backdrop-filter: blur(10px);
    background: rgba(255, 255, 255, 0.95);
    border-radius: 18px;
    box-shadow: 0 20px 45px rgba(0,0,0,0.3);
    animation: fadeIn 0.8s ease-in-out;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
}
</style>

<!-- =========================
     PAGE CONTENT
========================= -->
<div class="page-background">
    <div class="container page-content">

        <div class="row mb-4">
            <div class="col text-center text-white">
                <h2 class="fw-bold">Profile</h2>
                <p class="opacity-75">Manage your personal information</p>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['update'])): ?>
            <div class="alert alert-success">Profile updated successfully.</div>
        <?php endif; ?>

        <div class="row justify-content-center">
            <div class="col-md-8">

                <div class="card border-0">
                    <div class="card-header bg-primary text-white text-center rounded-top">
                        <h5 class="mb-0">Welcome, <?php echo htmlspecialchars($user['username']); ?></h5>
                    </div>

                    <div class="card-body p-4">

                        <form method="POST">

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Name</label>
                                    <input type="text" name="name" class="form-control"
                                           value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control"
                                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="phone" class="form-control"
                                           value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Faculty</label>
                                    <select name="faculty" class="form-control" required>
                                        <option value="kolejjasmine" <?= $user['faculty']=='kolejjasmine'?'selected':'' ?>>Kolej Jasmine</option>
                                        <option value="uitmpuncakperdana" <?= $user['faculty']=='uitmpuncakperdana'?'selected':'' ?>>UiTM Puncak Perdana</option>
                                        <option value="facultyofinfoscience" <?= $user['faculty']=='facultyofinfoscience'?'selected':'' ?>>Faculty of Information Science</option>
                                        <option value="facultyoffilmtheatreanimation" <?= $user['faculty']=='facultyoffilmtheatreanimation'?'selected':'' ?>>Faculty of Film, Theatre & Animation</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Role</label>
                                    <select name="role" class="form-control" required>
                                        <option value="student" <?= $user['role']=='student'?'selected':'' ?>>Student</option>
                                        <option value="staff" <?= $user['role']=='staff'?'selected':'' ?>>Staff</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Username</label>
                                    <input type="text" name="username" class="form-control"
                                           value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-success">
                                    Update Profile
                                </button>
                            </div>

                        </form>

                        <hr class="my-4">

                        <form method="POST"
                              onsubmit="return confirm('Are you sure you want to delete your account?');">
                            <div class="d-grid">
                                <button type="submit" name="delete_account" class="btn btn-outline-danger">
                                    Delete Account
                                </button>
                            </div>
                        </form>

                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>