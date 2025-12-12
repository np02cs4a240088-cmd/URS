<?php
// registration.php - simple user registration storing users in users.json

$errors = [
    'name' => '',
    'email' => '',
    'password' => '',
    'confirm' => '',
    'file' => ''
];
$success = '';
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Validation
    if ($name === '') {
        $errors['name'] = 'Please enter your name.';
    }

    if ($email === '') {
        $errors['email'] = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors['password'] = 'Password must include at least one special character.';
    }

    if ($password !== $confirm) {
        $errors['confirm'] = 'Passwords do not match.';
    }

    // If no validation errors so far, proceed to save
    $hasError = false;
    foreach ($errors as $e) {
        if ($e !== '') { $hasError = true; break; }
    }

    if (!$hasError) {
        $usersFile = __DIR__ . DIRECTORY_SEPARATOR . 'users.json';

        // Ensure file exists
        if (!file_exists($usersFile)) {
            if (false === @file_put_contents($usersFile, json_encode([], JSON_PRETTY_PRINT))) {
                $errors['file'] = 'Failed to create users.json on server.';
                $hasError = true;
            }
        }

        if (!$hasError) {
            $json = @file_get_contents($usersFile);
            if ($json === false) {
                $errors['file'] = 'Failed to read users.json.';
                $hasError = true;
            } else {
                $users = json_decode($json, true);
                if (!is_array($users)) { $users = []; }

                // Optional: prevent duplicate email registrations
                foreach ($users as $u) {
                    if (isset($u['email']) && strcasecmp($u['email'], $email) === 0) {
                        $errors['email'] = 'This email is already registered.';
                        $hasError = true;
                        break;
                    }
                }

                if (!$hasError) {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $newUser = [
                        'name' => $name,
                        'email' => $email,
                        'password' => $passwordHash,
                        'registered_at' => date('c')
                    ];

                    $users[] = $newUser;
                    $out = json_encode($users, JSON_PRETTY_PRINT);
                    if ($out === false || file_put_contents($usersFile, $out, LOCK_EX) === false) {
                        $errors['file'] = 'Failed to write to users.json.';
                    } else {
                        $success = 'Registration successful! You may now log in.';
                        // clear fields
                        $name = $email = '';
                    }
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>User Registration</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; max-width:700px; margin:40px auto; padding:0 16px; }
        form { background:#f9f9f9; padding:20px; border-radius:6px; }
        label { display:block; margin-top:12px; }
        input[type="text"], input[type="email"], input[type="password"] { width:100%; padding:8px; box-sizing:border-box; }
        .error { color:#b00020; font-size:0.9em; }
        .success { background:#e6ffed; border:1px solid #b6f2c9; padding:10px; margin-bottom:12px; }
        .submit { margin-top:16px; }
    </style>
</head>
<body>
    <h1>User Registration</h1>

    <?php if ($success): ?>
        <div class="success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if ($errors['file']): ?>
        <div class="error"><?php echo htmlspecialchars($errors['file']); ?></div>
    <?php endif; ?>

    <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" novalidate>
        <label for="name">Name</label>
        <input id="name" name="name" type="text" value="<?php echo htmlspecialchars($name); ?>">
        <?php if ($errors['name']): ?><div class="error"><?php echo htmlspecialchars($errors['name']); ?></div><?php endif; ?>

        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="<?php echo htmlspecialchars($email); ?>">
        <?php if ($errors['email']): ?><div class="error"><?php echo htmlspecialchars($errors['email']); ?></div><?php endif; ?>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="new-password">
        <?php if ($errors['password']): ?><div class="error"><?php echo htmlspecialchars($errors['password']); ?></div><?php endif; ?>

        <label for="confirm_password">Confirm Password</label>
        <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password">
        <?php if ($errors['confirm']): ?><div class="error"><?php echo htmlspecialchars($errors['confirm']); ?></div><?php endif; ?>

        <div class="submit">
            <button type="submit">Register</button>
        </div>
    </form>

    <hr>
    <p>To inspect stored users, open <code>users.json</code>. Passwords are stored hashed.</p>
</body>
</html>
choco install php -ygit initgit initgit initgit initgit init