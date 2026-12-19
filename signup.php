<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

start_secure_session();

$existingUser = current_user();
if ($existingUser !== null) {
    if ($existingUser['role'] === 'admin' && strtolower($existingUser['email']) === ADMIN_ALLOWED_EMAIL) {
        header('Location: src/admin module/admindashboard.php');
        exit;
    }
    if ($existingUser['role'] === 'user') {
        header('Location: src/user module/dashboard.php');
        exit;
    }
}

$errorMessage = '';
$nameValue = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nameValue = trim((string) ($_POST['name'] ?? ''));
    $emailValue = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if ($nameValue === '' || $emailValue === '' || $password === '' || $confirm === '') {
        $errorMessage = 'Please complete all required fields.';
    } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please enter a valid email address.';
    } elseif (strtolower($emailValue) === ADMIN_ALLOWED_EMAIL) {
        $errorMessage = 'This email is reserved and cannot be used for registration.';
    } elseif (strlen($password) < 6) {
        $errorMessage = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm) {
        $errorMessage = 'Passwords do not match. Please re-enter them.';
    } else {
        try {
            $pdo = get_db_connection();
            $check = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
            $check->execute([$emailValue]);
            if ($check->fetch()) {
                $errorMessage = 'An account with this email already exists.';
            } else {
                $countRow = $pdo->query('SELECT COALESCE(MAX(id), 0) AS max_id FROM users')->fetch();
                $nextNum = 1001 + (int) ($countRow['max_id'] ?? 0);
                $userCode = 'USR-' . $nextNum;
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $insert = $pdo->prepare(
                    'INSERT INTO users (user_code, name, email, password_hash, role, phone, company, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insert->execute([
                    $userCode,
                    $nameValue,
                    strtolower($emailValue),
                    $hash,
                    'user',
                    '',
                    '',
                    'Active',
                ]);

                $newId = (int) $pdo->lastInsertId();
                $fetchNew = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                $fetchNew->execute([$newId]);
                $newUser = $fetchNew->fetch();

                if ($newUser) {
                    login_user($newUser);
                    header('Location: src/user module/dashboard.php');
                    exit;
                }
                $errorMessage = 'Account created, please sign in.';
            }
        } catch (Throwable $e) {
            $errorMessage = 'Unable to create account right now. Please try again.';
        }
    }
}
?>
<!DOCTYPE html><html lang="en" class="dark"><head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account — Reka AI Portal</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">/** @type {import('tailwindcss').Config} */
globalThis.tailwind = globalThis.tailwind || {};
globalThis.tailwind.config = {
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        'accent': '#006A63',
        'glow-teal': '#0F5257',
        'glow-blue': '#0C3B8C',
        'glow-plum': '#4A1E42',
        'light-primary': '#0B0D0F',
        'light-on-primary': '#FFFFFF',
        'light-primary-container': '#E0E3E1',
        'light-on-primary-container': '#181C1C',
        'light-secondary': '#466460',
        'light-on-secondary': '#FFFFFF',
        'light-error': '#BA1A1A',
        'light-on-error': '#FFFFFF',
        'light-background': '#F7FAF8',
        'light-on-background': '#181C1C',
        'light-surface': '#FFFFFF',
        'light-surface-container-lowest': '#FFFFFF',
        'light-surface-container-low': '#F1F4F3',
        'light-surface-container': '#EBEFED',
        'light-surface-container-high': '#E5E9E7',
        'light-on-surface': '#181C1C',
        'light-on-surface-variant': '#4B5563',
        'light-outline': '#6E7977',
        'light-outline-variant': '#D1D5DB',
        'light-inverse-surface': '#181C1C',
        'light-inverse-on-surface': '#F7FAF8',
        'dark-primary': '#F1F3F5',
        'dark-on-primary': '#0B0D0F',
        'dark-primary-container': '#1E242B',
        'dark-on-primary-container': '#F1F3F5',
        'dark-secondary': '#14181E',
        'dark-on-secondary': '#F1F3F5',
        'dark-error': '#FFB4AB',
        'dark-on-error': '#690005',
        'dark-background': '#07090C',
        'dark-on-background': '#F1F3F5',
        'dark-surface': '#0B0E12',
        'dark-surface-container-lowest': '#07090C',
        'dark-surface-container-low': '#12161B',
        'dark-surface-container': '#161B21',
        'dark-surface-container-high': '#1E242B',
        'dark-on-surface': '#F1F3F5',
        'dark-on-surface-variant': '#9CA3AF',
        'dark-outline': '#6B7280',
        'dark-outline-variant': '#262B33',
        'dark-inverse-surface': '#F5F7F8',
        'dark-inverse-on-surface': '#0B0D0F',
      },
      borderRadius: {
        'sm': '4px',
        'DEFAULT': '8px',
        'md': '8px',
        'lg': '12px',
        'xl': '16px',
        'full': '9999px',
      },
      spacing: {
        'gutter-xs': '4px',
        'gutter-sm': '8px',
        'gutter-md': '16px',
        'gutter-lg': '24px',
        'gutter-xl': '32px',
        'section': '48px',
        'page-margin': '24px',
      },
      fontFamily: {
        'headline': ['"Red Hat Display"', 'sans-serif'],
        'body': ['"Commissioner"', 'sans-serif'],
        'label': ['"Commissioner"', 'sans-serif'],
        'mono': ['"Source Code Pro"', 'monospace'],
      },
      fontSize: {
        'headline-lg': ['28px', { lineHeight: '34px', letterSpacing: '-0.4px', fontWeight: '700' }],
        'headline-lg-mobile': ['24px', { lineHeight: '30px', letterSpacing: '-0.3px', fontWeight: '700' }],
        'headline-sm': ['20px', { lineHeight: '26px', letterSpacing: '-0.2px', fontWeight: '600' }],
        'body-md': ['14px', { lineHeight: '21px', letterSpacing: '0px', fontWeight: '400' }],
        'body-sm': ['12px', { lineHeight: '18px', letterSpacing: '0px', fontWeight: '400' }],
        'label-lg': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '600' }],
        'label-md': ['13px', { lineHeight: '18px', letterSpacing: '0px', fontWeight: '500' }],
        'label-sm': ['11px', { lineHeight: '16px', letterSpacing: '1.2px', fontWeight: '600' }],
        'mono-sm': ['12px', { lineHeight: '16px', letterSpacing: '0px', fontWeight: '400' }],
      },
      transitionDuration: {
        'state-change': '150ms',
        'surface-enter': '220ms',
      },
      transitionDelay: {
        'state-change': '0ms',
        'surface-enter': '0ms',
      },
      transitionTimingFunction: {
        'state-change': 'ease-out',
        'surface-enter': 'cubic-bezier(0.2, 0, 0, 1)',
      },
    },
  },
};
if (typeof module !== 'undefined') module.exports = globalThis.tailwind.config;
</script>
  <link href="https://fonts.googleapis.com/css2?family=Commissioner:wght@400;500;600;700&amp;family=Red+Hat+Display:wght@600;700&amp;family=Source+Code+Pro:wght@400;500&amp;display=swap" rel="stylesheet">
  <style>
    [hidden] { display: none !important; }
  </style>
</head>
<body class="bg-light-background dark:bg-dark-background text-light-on-background dark:text-dark-on-background font-body antialiased transition-colors duration-state-change ease-state-change">

  <div class="relative min-h-screen w-full overflow-hidden flex flex-col justify-center">
    <!-- Subtle atmospheric radial glows behind the centered portal card -->
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
      <div class="absolute -top-24 left-1/4 -translate-x-1/2 w-[520px] h-[520px] rounded-full bg-glow-teal opacity-15 dark:opacity-45 blur-3xl"></div>
      <div class="absolute bottom-8 left-1/4 -translate-x-1/3 w-[440px] h-[440px] rounded-full bg-glow-plum opacity-10 dark:opacity-35 blur-3xl"></div>
      <div class="absolute top-1/3 right-1/4 translate-x-1/3 w-[500px] h-[500px] rounded-full bg-glow-blue opacity-15 dark:opacity-45 blur-3xl"></div>
    </div>

    <!-- Top Utility Header -->
    <div class="absolute top-4 left-4 sm:top-6 sm:left-6 z-20">
      <a href="index.php" class="inline-flex items-center justify-center rounded-md bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant px-3.5 py-1.5 font-label text-label-md text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-container-high dark:hover:bg-dark-surface-container-high transition-colors duration-state-change ease-state-change">
        <span>Back</span>
      </a>
    </div>

    <!-- Centered Registration Card -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-gutter-md py-gutter-md">
      <article data-component-id="card-elevated" data-component-type="card" data-component-variant="elevated" class="w-full max-w-[440px] rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-6 shadow-2xl">
        <header class="flex flex-col items-center text-center gap-1.5 mb-4">
          <span data-design-text-token="label-sm" class="font-label text-label-sm uppercase text-light-on-surface-variant dark:text-dark-on-surface-variant">CUSTOMER PORTAL</span>
          <h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile md:text-headline-lg text-light-on-surface dark:text-dark-on-surface text-balance">Create an account</h1>
          <p data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty max-w-xs">
            Sign up to manage your AI agents, orders, and billing.
          </p>
        </header>

        <form id="signup-form" method="POST" action="signup.php" class="flex flex-col gap-3" novalidate>
          <!-- Name -->
          <label class="flex flex-col gap-1.5 w-full">
            <span data-design-text-token="label-md" class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface">Name</span>
            <input id="signup-name" name="name" type="text" autocomplete="name" value="<?= htmlspecialchars($nameValue, ENT_QUOTES, 'UTF-8') ?>" placeholder="Enter your full name" required
              class="w-full rounded-md bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant px-gutter-md py-2 min-h-[40px] font-body text-body-md text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant dark:placeholder:text-dark-on-surface-variant focus:border-light-primary dark:focus:border-dark-primary focus:ring-0 focus:outline-none transition-colors duration-state-change ease-state-change">
          </label>

          <!-- Email -->
          <label class="flex flex-col gap-1.5 w-full">
            <span data-design-text-token="label-md" class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface">Email</span>
            <input id="signup-email" name="email" type="email" autocomplete="email" value="<?= htmlspecialchars($emailValue, ENT_QUOTES, 'UTF-8') ?>" placeholder="Enter your email address" required
              class="w-full rounded-md bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant px-gutter-md py-2 min-h-[40px] font-body text-body-md text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant dark:placeholder:text-dark-on-surface-variant focus:border-light-primary dark:focus:border-dark-primary focus:ring-0 focus:outline-none transition-colors duration-state-change ease-state-change">
          </label>

          <!-- Password -->
          <div class="flex flex-col gap-1.5 w-full">
            <label for="signup-password" data-design-text-token="label-md" class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface">Password</label>
            <div class="relative flex items-center">
              <input id="signup-password" name="password" type="password" autocomplete="new-password" placeholder="Create a password" required
                class="w-full rounded-md bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant pl-gutter-md pr-16 py-2 min-h-[40px] font-body text-body-md text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant dark:placeholder:text-dark-on-surface-variant focus:border-light-primary dark:focus:border-dark-primary focus:ring-0 focus:outline-none transition-colors duration-state-change ease-state-change">
              <button type="button" data-toggle-pw="signup-password" aria-label="Show password"
                class="absolute right-gutter-md font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant hover:text-light-on-surface dark:hover:text-dark-on-surface transition-colors duration-state-change ease-state-change rounded-sm">
                <span>Show</span>
              </button>
            </div>
          </div>

          <!-- Confirm Password -->
          <div class="flex flex-col gap-1.5 w-full">
            <label for="signup-confirm" data-design-text-token="label-md" class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface">Confirm password</label>
            <div class="relative flex items-center">
              <input id="signup-confirm" name="confirm_password" type="password" autocomplete="new-password" placeholder="Re-enter your password" required
                class="w-full rounded-md bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant pl-gutter-md pr-16 py-2 min-h-[40px] font-body text-body-md text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant dark:placeholder:text-dark-on-surface-variant focus:border-light-primary dark:focus:border-dark-primary focus:ring-0 focus:outline-none transition-colors duration-state-change ease-state-change">
              <button type="button" data-toggle-pw="signup-confirm" aria-label="Show confirm password"
                class="absolute right-gutter-md font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant hover:text-light-on-surface dark:hover:text-dark-on-surface transition-colors duration-state-change ease-state-change rounded-sm">
                <span>Show</span>
              </button>
            </div>
          </div>

          <!-- Inline feedback message -->
          <p id="signup-feedback" role="status" <?= $errorMessage === '' ? 'hidden' : '' ?> class="font-body text-body-sm text-center rounded-md px-gutter-md py-2 bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface dark:text-dark-on-surface"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>

          <!-- Submit -->
          <button type="submit" class="mt-1 w-full inline-flex items-center justify-center rounded-md bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary px-gutter-lg py-2 min-h-[40px] font-label text-label-lg transition-opacity duration-state-change ease-state-change hover:opacity-90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-primary dark:focus-visible:outline-dark-primary">
            <span data-design-text-token="label-lg">Create account</span>
          </button>
        </form>

        <footer class="mt-4 flex flex-col items-center text-center gap-2">
          <p class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant">
            <span>Already have an account?</span>
            <a href="signin.php" class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface underline underline-offset-4 hover:opacity-80 transition-opacity duration-state-change ease-state-change ml-1">
              <span>Sign in</span>
            </a>
          </p>

          <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty max-w-xs">
            <span>By creating an account, you agree to the Reka AI terms and acknowledge the privacy policy.</span>
          </p>
        </footer>
      </article>
    </main>
  </div>

  <script>
    (function () {
      document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var input = document.getElementById(btn.getAttribute('data-toggle-pw'));
          if (!input) return;
          var isPw = input.type === 'password';
          input.type = isPw ? 'text' : 'password';
          var label = btn.querySelector('span');
          if (label) label.textContent = isPw ? 'Hide' : 'Show';
        });
      });

      var form = document.getElementById('signup-form');
      var feedback = document.getElementById('signup-feedback');
      if (form && feedback) {
        form.addEventListener('submit', function (e) {
          var name = document.getElementById('signup-name').value.trim();
          var email = document.getElementById('signup-email').value.trim();
          var pw = document.getElementById('signup-password').value;
          var confirm = document.getElementById('signup-confirm').value;

          if (!name || !email || !pw || !confirm) {
            e.preventDefault();
            feedback.hidden = false;
            feedback.textContent = 'Please complete all required fields.';
          } else if (pw !== confirm) {
            e.preventDefault();
            feedback.hidden = false;
            feedback.textContent = 'Passwords do not match. Please re-enter them.';
          }
        });
      }
    })();
  </script>
</body></html>
