<?php
require_once 'config.php';

$error = '';
$is_update_mode = isLoggedIn();

$form_full_name = $_POST['full_name'] ?? '';
$form_username = $_POST['username'] ?? '';
$form_email = $_POST['email'] ?? '';

if ($is_update_mode && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT full_name, username, email FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $stmt->bind_result($r_full_name, $r_username, $r_email);
    if ($stmt->fetch()) {
        $form_full_name = $r_full_name;
        $form_username = $r_username;
        $form_email = $r_email;
    }
    $stmt->close();
    $conn->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($full_name) || empty($username) || empty($email)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (!$is_update_mode && (empty($password) || empty($confirm_password))) {
        $error = 'Please provide and confirm your password.';
    } elseif (!empty($password) && strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif (!empty($password) && $password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        $conn = getDBConnection();
        $is_valid = true;

        if ($is_update_mode) {
            $stmt_user = $conn->prepare("SELECT COUNT(*) AS cnt FROM users WHERE username = ? AND id <> ?");
            $stmt_user->bind_param("si", $username, $_SESSION['user_id']);
        } else {
            $stmt_user = $conn->prepare("SELECT COUNT(*) AS cnt FROM users WHERE username = ?");
            $stmt_user->bind_param("s", $username);
        }
        $stmt_user->execute();
        $stmt_user->bind_result($cnt_user);
        $stmt_user->fetch();
        if (($cnt_user ?? 0) > 0) {
            $error = 'Username is already taken.';
            $is_valid = false;
        }
        $stmt_user->close();

        if ($is_valid) {
            if ($is_update_mode) {
                $stmt_email = $conn->prepare("SELECT COUNT(*) AS cnt FROM users WHERE email = ? AND id <> ?");
                $stmt_email->bind_param("si", $email, $_SESSION['user_id']);
            } else {
                $stmt_email = $conn->prepare("SELECT COUNT(*) AS cnt FROM users WHERE email = ?");
                $stmt_email->bind_param("s", $email);
            }
            $stmt_email->execute();
            $stmt_email->bind_result($cnt_email);
            $stmt_email->fetch();
            if (($cnt_email ?? 0) > 0) {
                $error = 'Email is already registered.';
                $is_valid = false;
            }
            $stmt_email->close();
        }

        if ($is_valid) {
            if ($is_update_mode) {
                if (!empty($password)) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt_update = $conn->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, password = ? WHERE id = ?");
                    $stmt_update->bind_param("ssssi", $full_name, $username, $email, $hashed_password, $_SESSION['user_id']);
                } else {
                    $stmt_update = $conn->prepare("UPDATE users SET full_name = ?, username = ?, email = ? WHERE id = ?");
                    $stmt_update->bind_param("sssi", $full_name, $username, $email, $_SESSION['user_id']);
                }
                if ($stmt_update->execute()) {
                    $_SESSION['username'] = $username;
                    $_SESSION['full_name'] = $full_name;
                    header('Location: index.php');
                    exit();
                } else {
                    $error = 'Update failed due to a database error.';
                }
                $stmt_update->close();
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt_insert = $conn->prepare("INSERT INTO users (full_name, username, email, password) VALUES (?, ?, ?, ?)");
                $stmt_insert->bind_param("ssss", $full_name, $username, $email, $hashed_password);
                if ($stmt_insert->execute()) {
                    $_SESSION['user_id'] = $conn->insert_id;
                    $_SESSION['username'] = $username;
                    $_SESSION['full_name'] = $full_name;
                    header('Location: index.php');
                    exit();
                } else {
                    $error = 'Registration failed due to a database error.';
                }
                $stmt_insert->close();
            }
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_update_mode ? 'Update Account' : 'Sign Up'; ?> - M-Travel Bus and Travel</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="login-container">
            <h1>M-Travel Bus and Travel</h1>
            <h2><?php echo $is_update_mode ? 'Update Account' : 'Create New Account'; ?></h2>
            <?php if ($error): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST" action="signup.php">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($form_full_name); ?>" required autofocus>
                </div>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($form_username); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($form_email); ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">Password (min 6 characters)</label>
                    <input type="password" id="password" name="password"<?php echo $is_update_mode ? '' : ' required'; ?>>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password"<?php echo $is_update_mode ? '' : ' required'; ?>>
                </div>
                <button type="submit" class="btn btn-primary"><?php echo $is_update_mode ? 'Update' : 'Sign Up'; ?></button>
            </form>
            <p class="info-text">
                Already have an account? <a href="login.php" style="color: var(--primary-color); font-weight: 600;">Log In here</a>
            </p>
        </div>
    </div>
</body>
</html>
