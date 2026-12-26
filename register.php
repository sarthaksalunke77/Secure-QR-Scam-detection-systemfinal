<?php
require_once __DIR__ . '/api/auth.php';
fraudeyeStartSession();

if (!empty($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header('Location: index.php');
    exit();
}

if (empty($_SESSION['csrf_register'])) {
    $_SESSION['csrf_register'] = bin2hex(random_bytes(32));
}

$adminEmail = strtolower(trim((string)(getenv('ADMIN_EMAIL') ?: '')));
$registerError = '';
$fullName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCsrf = (string)($_POST['csrf_token'] ?? '');
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($submittedCsrf === '' || !hash_equals($_SESSION['csrf_register'], $submittedCsrf)) {
        $registerError = 'Your session expired. Please refresh the page and try again.';
    } elseif (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 80) {
        $registerError = 'Please enter your full name (2 to 80 characters).';
    } elseif ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $registerError = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $registerError = 'Password must be at least 8 characters long.';
    } elseif (strlen($password) > 72) {
        $registerError = 'Password must be 72 characters or fewer.';
    } elseif (!hash_equals($password, $confirmPassword)) {
        $registerError = 'Passwords do not match.';
    } elseif ($adminEmail !== '' && hash_equals($adminEmail, $email)) {
        $registerError = 'An account with this email already exists.';
    } else {
        require_once __DIR__ . '/api/db.php';
        try {
            $checkStmt = $db->prepare('SELECT user_id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
            $checkStmt->execute([$email]);
            if ($checkStmt->fetchColumn() !== false) {
                $registerError = 'An account with this email already exists.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                $insertStmt = $db->prepare('INSERT INTO users (email, full_name, password_hash, role) VALUES (?, ?, ?, ?)');
                $insertStmt->execute([$email, $fullName, $passwordHash, 'User']);

                session_regenerate_id(true);
                unset($_SESSION['csrf_register']);
                $_SESSION['logged_in'] = true;
                $_SESSION['user_id'] = (int)$db->lastInsertId();
                $_SESSION['username'] = $fullName;
                $_SESSION['role'] = 'User';
                header('Location: index.php');
                exit();
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000' || stripos($e->getMessage(), 'UNIQUE') !== false) {
                $registerError = 'An account with this email already exists.';
            } else {
                error_log('FraudEye registration error: ' . $e->getMessage());
                $registerError = 'Unable to create account right now. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - FraudEye</title>
    <!-- Tailwind CSS Browser Compiler -->
    <script src="https://unpkg.com/@tailwindcss/browser@4"></script>
    <!-- Using Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    </style>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen m-0 p-4">

    <div class="w-full max-w-md p-8 bg-white rounded-2xl shadow-xl shadow-indigo-500/5 border border-gray-100">
        <!-- Logo -->
        <div class="flex flex-col items-center mb-8 text-center">
            <div class="w-16 h-16 rounded-xl bg-[#0f152a] flex items-center justify-center shadow-lg mb-4">
                <i class="ph-fill ph-shield-check text-3xl text-white"></i>
            </div>
            <h1 class="text-2xl font-black text-gray-800 tracking-tight m-0">Create Account</h1>
            <p class="text-sm text-gray-500 font-medium mt-1">Sign up to access FraudEye Dashboard</p>
        </div>

        <!-- Form -->
        <?php if ($registerError !== ''): ?>
            <div class="mb-5 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs font-semibold">
                <?php echo htmlspecialchars($registerError, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        <form method="POST" action="register.php" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_register'], ENT_QUOTES, 'UTF-8'); ?>">

            <div>
                <label for="full-name-input" class="block text-xs font-bold text-gray-700 mb-2">Full Name</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="ph-fill ph-user"></i>
                    </div>
                    <input type="text" id="full-name-input" name="full_name" value="<?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?>" required minlength="2" maxlength="80" autocomplete="name" placeholder="Jane Doe"
                        class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 text-gray-700 transition-colors" />
                </div>
            </div>

            <div>
                <label for="email-input" class="block text-xs font-bold text-gray-700 mb-2">Email Address</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="ph-fill ph-envelope"></i>
                    </div>
                    <input type="email" id="email-input" name="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required maxlength="190" autocomplete="email" placeholder="you@example.com"
                        class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 text-gray-700 transition-colors" />
                </div>
            </div>

            <div>
                <label for="password-input" class="block text-xs font-bold text-gray-700 mb-2">Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="ph-fill ph-lock-key"></i>
                    </div>
                    <input type="password" id="password-input" name="password" value="" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="At least 8 characters"
                        class="w-full pl-10 pr-10 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 text-gray-700 transition-colors" />
                    <button type="button" onclick="toggleField('password-input', 'password-icon')" tabindex="-1" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer border-none bg-transparent">
                        <i id="password-icon" class="ph-fill ph-eye text-lg"></i>
                    </button>
                </div>
            </div>

            <div>
                <label for="confirm-password-input" class="block text-xs font-bold text-gray-700 mb-2">Confirm Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="ph-fill ph-lock-key"></i>
                    </div>
                    <input type="password" id="confirm-password-input" name="confirm_password" value="" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="Re-enter your password"
                        class="w-full pl-10 pr-10 py-2.5 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 text-gray-700 transition-colors" />
                    <button type="button" onclick="toggleField('confirm-password-input', 'confirm-password-icon')" tabindex="-1" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer border-none bg-transparent">
                        <i id="confirm-password-icon" class="ph-fill ph-eye text-lg"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors cursor-pointer mt-2">
                Create Account
            </button>
        </form>

        <div class="mt-8 text-center border-t border-gray-50 pt-6">
            <p class="text-xs text-gray-500 font-medium m-0">
                Already have an account? <a href="login.php" class="font-bold text-indigo-600 hover:text-indigo-800 no-underline">Sign In</a>
            </p>
        </div>
    </div>

    <script>
        function toggleField(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('ph-eye', 'ph-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('ph-eye-slash', 'ph-eye');
            }
        }
    </script>

</body>
</html>
