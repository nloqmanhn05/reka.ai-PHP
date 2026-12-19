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
$identityValue = '';

if (isset($_GET['error']) && $_GET['error'] === 'forbidden') {
    $errorMessage = 'Please sign in with an authorized account to access that page.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identityValue = trim((string) ($_POST['identity'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($identityValue === '' || $password === '') {
        $errorMessage = 'Enter your username or email and password to sign in.';
    } else {
        try {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(?) OR LOWER(name) = LOWER(?) LIMIT 1');
            $stmt->execute([$identityValue, $identityValue]);
            $userRow = $stmt->fetch();

            if (!$userRow || !password_verify($password, (string) $userRow['password_hash'])) {
                $errorMessage = 'Invalid email/username or password.';
            } elseif (($userRow['status'] ?? 'Active') !== 'Active') {
                $errorMessage = 'Your account is currently inactive. Please contact support.';
            } elseif ($userRow['role'] === 'admin' && strtolower((string) $userRow['email']) !== ADMIN_ALLOWED_EMAIL) {
                $errorMessage = 'Administrator access is restricted to the authorized admin account.';
            } else {
                login_user($userRow);
                if ($userRow['role'] === 'admin') {
                    header('Location: src/admin module/admindashboard.php');
                } else {
                    header('Location: src/user module/dashboard.php');
                }
                exit;
            }
        } catch (Throwable $e) {
            $errorMessage = 'Unable to sign in right now. Please check database connection.';
        }
    }
}
?>
<!DOCTYPE html><html lang="en" class="dark"><head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — Reka AI Portal</title>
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
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <style>
    .material-symbols-outlined, .material-symbols-rounded, .material-symbols-sharp, .material-icons {
      display: inline-block;
      width: 1em;
      height: 1em;
      line-height: 1 !important;
      box-sizing: content-box;
      overflow: hidden;
      white-space: nowrap;
      direction: ltr;
      vertical-align: middle;
    }
    [hidden] { display: none !important; }
  </style>
</head>
<body class="bg-light-background dark:bg-dark-background text-light-on-background dark:text-dark-on-background font-body antialiased transition-colors duration-state-change ease-state-change">

  <div class="relative min-h-screen w-full overflow-hidden flex flex-col justify-center" data-stitch-vh="min-h-screen">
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
    

    <!-- Centered Authentication Card -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-gutter-md py-gutter-md">
      <!-- COMPONENT: card-elevated -->
      <article data-component-id="card-elevated" data-component-type="card" data-component-variant="elevated" class="w-full max-w-[440px] rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline-variant p-6 shadow-2xl">
        <header class="flex flex-col items-center text-center gap-1.5 mb-4">
          <h1 data-design-text-token="headline-lg" class="font-headline text-headline-lg-mobile md:text-headline-lg text-light-on-surface dark:text-dark-on-surface text-balance">Welcome back</h1>
          <p data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty max-w-xs">
            Sign in to manage your projects, plans, orders and inquiries.
          </p>
        </header>

        <form id="login-form" method="POST" action="signin.php" class="flex flex-col gap-3" novalidate="">
          <!-- COMPONENT: input-field-text -->
          <label data-component-id="input-field-text" data-component-type="input-field" data-component-variant="text" class="flex flex-col gap-1.5 w-full">
            <span data-design-text-token="label-md" class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface">Username or email</span>
            <input id="identity-input" name="identity" type="text" autocomplete="username" value="<?= htmlspecialchars($identityValue, ENT_QUOTES, 'UTF-8') ?>" placeholder="Enter your username or email" class="w-full rounded-md bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant px-gutter-md py-2 min-h-[40px] font-body text-body-md text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant dark:placeholder:text-dark-on-surface-variant focus:border-light-primary dark:focus:border-dark-primary focus:ring-0 focus:outline-none transition-colors duration-state-change ease-state-change">
          </label>

          <!-- COMPONENT: input-field-password -->
          <div data-component-id="input-field-password" data-component-type="input-field" data-component-variant="password" class="flex flex-col gap-1.5 w-full">
            <label for="password-input" data-design-text-token="label-md" class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface">Password</label>
            <div class="relative flex items-center">
              <input id="password-input" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" class="w-full rounded-md bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant pl-gutter-md pr-16 py-2 min-h-[40px] font-body text-body-md text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant dark:placeholder:text-dark-on-surface-variant focus:border-light-primary dark:focus:border-dark-primary focus:ring-0 focus:outline-none transition-colors duration-state-change ease-state-change">
              <button id="toggle-password" type="button" aria-label="Show password" class="absolute right-gutter-md font-label text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant hover:text-light-on-surface dark:hover:text-dark-on-surface transition-colors duration-state-change ease-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-primary dark:focus-visible:outline-dark-primary rounded-sm">
                <span id="toggle-password-text" data-design-text-token="label-md">Show</span>
              </button>
            </div>
          </div>

          <!-- Remember me & Forgot password -->
          <div class="flex items-center justify-between gap-gutter-sm py-gutter-xs">
            <!-- COMPONENT: checkbox-standard -->
            <label data-component-id="checkbox-standard" data-component-type="checkbox" data-component-variant="standard" class="inline-flex items-center gap-gutter-sm cursor-pointer select-none">
              <input type="checkbox" name="remember" value="yes" class="h-4 w-4 rounded-sm bg-light-surface-container-low dark:bg-dark-surface-container-low border border-light-outline dark:border-dark-outline text-accent focus:ring-0 focus:ring-offset-0">
              <span data-design-text-token="body-sm" class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Remember me</span>
            </label>

            <a href="#forgot-password" class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface underline underline-offset-4 hover:opacity-80 transition-opacity duration-state-change ease-state-change">
              <span data-design-text-token="label-md">Forgot password?</span>
            </a>
          </div>

          <!-- Inline feedback message (hidden by default) -->
          <p id="form-feedback" role="status" <?= $errorMessage === '' ? 'hidden=""' : '' ?> class="font-body text-body-sm text-center rounded-md px-gutter-md py-gutter-sm bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface dark:text-dark-on-surface"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>

          <!-- COMPONENT: button-primary -->
          <button data-component-id="button-primary" data-component-type="button" data-component-variant="primary" type="submit" class="w-full inline-flex items-center justify-center rounded-md bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary px-gutter-lg py-2 min-h-[40px] font-label text-label-lg transition-opacity duration-state-change ease-state-change hover:opacity-90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-primary dark:focus-visible:outline-dark-primary">
            <span data-design-text-token="label-lg">Sign In</span>
          </button>
        </form>

        <footer class="mt-4 flex flex-col items-center text-center gap-2.5">
          <p class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant">
            <span data-design-text-token="body-md">Don't have an account?</span>
            <a href="signup.php" class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface underline underline-offset-4 hover:opacity-80 transition-opacity duration-state-change ease-state-change ml-1">
              <span data-design-text-token="label-md">Create an account</span>
            </a>
          </p>

          <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty max-w-xs">
            <span data-design-text-token="body-sm">By signing in, you agree to the Reka AI terms and acknowledge the privacy policy.</span>
          </p>
        </footer>
      </article>
    </main>
  </div>

  <script>
    (function () {
      const root = document.documentElement;
      const themeToggle = document.getElementById('theme-toggle');
      const themeIcon = document.getElementById('theme-toggle-icon');
      const themeLabel = document.getElementById('theme-toggle-label');
      const passwordInput = document.getElementById('password-input');
      const togglePasswordBtn = document.getElementById('toggle-password');
      const togglePasswordText = document.getElementById('toggle-password-text');
      const loginForm = document.getElementById('login-form');
      const identityInput = document.getElementById('identity-input');
      const formFeedback = document.getElementById('form-feedback');

      if (themeToggle) {
        themeToggle.addEventListener('click', function () {
          const isDark = root.classList.toggle('dark');
          themeIcon.textContent = isDark ? 'light_mode' : 'dark_mode';
          themeLabel.textContent = isDark ? 'Light Mode' : 'Dark Mode';
        });
      }

      if (togglePasswordBtn && passwordInput) {
        togglePasswordBtn.addEventListener('click', function () {
          const isPassword = passwordInput.type === 'password';
          passwordInput.type = isPassword ? 'text' : 'password';
          togglePasswordText.textContent = isPassword ? 'Hide' : 'Show';
          togglePasswordBtn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        });
      }

      if (loginForm && formFeedback) {
        loginForm.addEventListener('submit', function (e) {
          const identity = identityInput ? identityInput.value.trim() : '';
          const password = passwordInput ? passwordInput.value : '';
          if (!identity || !password) {
            e.preventDefault();
            formFeedback.hidden = false;
            formFeedback.textContent = 'Enter your username or email and password to sign in.';
          }
        });
      }

    })();
  </script>


</body></html>