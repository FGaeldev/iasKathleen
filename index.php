<?php
/**
 * index.php — Landing Page
 *
 * Purpose:
 *   Public-facing entry point of the site.
 *   Redirects already-logged-in admins to the dashboard.
 *   Shows a rich landing hero to guests.
 *   Shows a personalized welcome to logged-in users.
 *
 * Flow:
 *   Logged in as admin → redirect to admin/dashboard.php
 *   Logged in as user  → welcome state with profile link
 *   Guest              → full hero landing with Register (primary) + Login (secondary)
 *
 * Dependencies:
 *   - includes/db.php
 *   - includes/auth.php
 *   - Bootstrap 5 CDN
 *   - assets/css/style.css
 *
 * Environment: XAMPP Portable on localhost
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$current_user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paradise Garden</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">

    <!-- Google Fonts: Cormorant Garamond for display, Lato for body -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=Lato:wght@300;400&display=swap" rel="stylesheet">

    <style>
        /* ===================================================================
         * Landing page — page-scoped styles
         * Tone: organic luxury — editorial stillness, botanical warmth
         * =================================================================== */

        :root {
            --cream:    #EADDCB;
            --sage:     #AFB388;
            --charcoal: #36454F;
            --cream-dk: #ddd0b8;
            --sage-lt:  #c9cba8;
            --ink:      #2a3a42;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background-color: var(--cream);
            font-family: 'Lato', sans-serif;
            font-weight: 300;
            color: var(--charcoal);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* ------------------------------------------------------------------
         * Background — layered botanical texture
         * Three overlapping radial gradients give depth without images
         * ------------------------------------------------------------------ */
        .pg-bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;

            background:
                /* Warm glow top-right */
                radial-gradient(ellipse 60% 50% at 80% 10%, rgba(175,179,136,0.22) 0%, transparent 70%),
                /* Cool depth bottom-left */
                radial-gradient(ellipse 50% 60% at 10% 90%, rgba(54,69,79,0.10) 0%, transparent 60%),
                /* Base cream */
                var(--cream);
        }

        /* Fine grain overlay — gives a paper/linen feel */
        .pg-bg::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='200' height='200'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3CfeColorMatrix type='saturate' values='0'/%3E%3C/filter%3E%3Crect width='200' height='200' filter='url(%23noise)' opacity='0.035'/%3E%3C/svg%3E");
            opacity: 1;
        }

        /* ------------------------------------------------------------------
         * Botanical SVG — large decorative leaf cluster, right side
         * ------------------------------------------------------------------ */
        .pg-botanical {
            position: fixed;
            right: -60px;
            top: 50%;
            transform: translateY(-50%);
            width: min(480px, 45vw);
            opacity: 0.13;
            pointer-events: none;
            z-index: 0;
        }

        /* Small botanical — top left corner accent */
        .pg-botanical-sm {
            position: fixed;
            left: -30px;
            top: -30px;
            width: min(220px, 25vw);
            opacity: 0.09;
            pointer-events: none;
            z-index: 0;
            transform: rotate(180deg);
        }

        /* ------------------------------------------------------------------
         * Layout shell
         * ------------------------------------------------------------------ */
        .pg-shell {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ------------------------------------------------------------------
         * Hero
         * ------------------------------------------------------------------ */
        .pg-hero {
            flex: 1;
            display: flex;
            align-items: center;
            padding: 5rem 2rem 4rem;
        }

        .pg-hero-inner {
            max-width: 620px;
        }

        /* Thin horizontal rule above eyebrow */
        .pg-rule {
            width: 40px;
            height: 1px;
            background-color: var(--sage);
            margin-bottom: 1.5rem;
        }

        .pg-eyebrow {
            font-family: 'Lato', sans-serif;
            font-weight: 400;
            font-size: 0.7rem;
            letter-spacing: 0.28em;
            text-transform: uppercase;
            color: var(--sage);
            margin-bottom: 1.25rem;
        }

        .pg-title {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 300;
            font-size: clamp(3.5rem, 7vw, 6rem);
            line-height: 1.0;
            letter-spacing: -0.01em;
            color: var(--ink);
            margin-bottom: 0.2rem;
        }

        /* Italic accent word */
        .pg-title em {
            font-style: italic;
            font-weight: 300;
            color: var(--charcoal);
        }

        .pg-subtitle {
            font-family: 'Lato', sans-serif;
            font-weight: 300;
            font-size: 1rem;
            line-height: 1.75;
            color: #5a6e78;
            max-width: 400px;
            margin: 1.75rem 0 2.75rem;
        }

        /* ------------------------------------------------------------------
         * CTA buttons
         * ------------------------------------------------------------------ */
        .pg-cta-group {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            flex-wrap: wrap;
        }

        /* Primary — solid charcoal pill */
        .pg-btn-primary {
            display: inline-block;
            background-color: var(--charcoal);
            color: var(--cream);
            font-family: 'Lato', sans-serif;
            font-weight: 400;
            font-size: 0.82rem;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            text-decoration: none;
            padding: 0.8rem 2.2rem;
            border-radius: 2px;
            transition: background-color 0.2s, transform 0.15s;
        }
        .pg-btn-primary:hover {
            background-color: var(--ink);
            color: var(--cream);
            transform: translateY(-1px);
        }

        /* Secondary — text link with animated underline */
        .pg-btn-secondary {
            display: inline-block;
            color: var(--charcoal);
            font-family: 'Lato', sans-serif;
            font-weight: 400;
            font-size: 0.82rem;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            text-decoration: none;
            position: relative;
            padding-bottom: 2px;
        }
        .pg-btn-secondary::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 1px;
            background-color: var(--sage);
            transition: width 0.25s ease;
        }
        .pg-btn-secondary:hover::after { width: 100%; }
        .pg-btn-secondary:hover { color: var(--charcoal); }

        /* ------------------------------------------------------------------
         * Feature strip — three small pillars below the hero
         * ------------------------------------------------------------------ */
        .pg-features {
            display: flex;
            gap: 0;
            border-top: 1px solid rgba(175,179,136,0.35);
            padding: 2.5rem 2rem;
            background-color: rgba(54,69,79,0.03);
        }

        .pg-feature {
            flex: 1;
            padding: 0 2rem;
            border-right: 1px solid rgba(175,179,136,0.25);
        }
        .pg-feature:first-child { padding-left: 0; }
        .pg-feature:last-child  { border-right: none; }

        .pg-feature-num {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2rem;
            font-weight: 300;
            color: var(--sage);
            line-height: 1;
            margin-bottom: 0.4rem;
        }

        .pg-feature-label {
            font-size: 0.72rem;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: var(--charcoal);
            margin-bottom: 0.5rem;
        }

        .pg-feature-desc {
            font-size: 0.82rem;
            color: #5a6e78;
            line-height: 1.6;
        }

        /* ------------------------------------------------------------------
         * Logged-in welcome state
         * ------------------------------------------------------------------ */
        .pg-welcome {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4rem 2rem;
        }

        .pg-welcome-card {
            text-align: center;
            max-width: 420px;
        }

        .pg-welcome-initial {
            /* Large initial letter as avatar */
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background-color: var(--charcoal);
            color: var(--cream);
            font-family: 'Cormorant Garamond', serif;
            font-size: 2rem;
            font-weight: 300;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            border: 2px solid var(--sage);
        }

        .pg-welcome-card h2 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 300;
            font-size: 2rem;
            color: var(--ink);
            margin-bottom: 0.5rem;
        }

        .pg-welcome-card p {
            font-size: 0.9rem;
            color: #5a6e78;
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        /* ------------------------------------------------------------------
         * Page-load animation — staggered fade-up
         * ------------------------------------------------------------------ */
        .fade-up {
            opacity: 0;
            transform: translateY(18px);
            animation: fadeUp 0.7s ease forwards;
        }
        .fade-up:nth-child(1) { animation-delay: 0.05s; }
        .fade-up:nth-child(2) { animation-delay: 0.15s; }
        .fade-up:nth-child(3) { animation-delay: 0.25s; }
        .fade-up:nth-child(4) { animation-delay: 0.35s; }
        .fade-up:nth-child(5) { animation-delay: 0.45s; }

        @keyframes fadeUp {
            to { opacity: 1; transform: translateY(0); }
        }

        /* ------------------------------------------------------------------
         * Responsive
         * ------------------------------------------------------------------ */
        @media (max-width: 640px) {
            .pg-botanical    { display: none; }
            .pg-botanical-sm { display: none; }
            .pg-features {
                flex-direction: column;
                gap: 1.5rem;
            }
            .pg-feature {
                border-right: none;
                border-bottom: 1px solid rgba(175,179,136,0.25);
                padding: 0 0 1.5rem;
            }
            .pg-feature:last-child { border-bottom: none; }
            .pg-hero { padding-top: 3rem; }
        }
    </style>
</head>
<body>

<!-- Layered background -->
<div class="pg-bg"></div>

<!-- Botanical SVG decorations — large leaf cluster -->
<svg class="pg-botanical" viewBox="0 0 400 500" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <!-- Main large leaf -->
    <path d="M200 480 C200 480 20 380 30 200 C40 60 180 20 200 20 C220 20 360 60 370 200 C380 380 200 480 200 480Z"
          fill="#36454F" opacity="0.6"/>
    <!-- Left secondary leaf -->
    <path d="M140 420 C140 420 10 310 40 180 C65 80 130 50 155 60 C135 150 130 300 140 420Z"
          fill="#AFB388" opacity="0.5"/>
    <!-- Right secondary leaf -->
    <path d="M260 420 C260 420 390 310 360 180 C335 80 270 50 245 60 C265 150 270 300 260 420Z"
          fill="#AFB388" opacity="0.5"/>
    <!-- Stem -->
    <line x1="200" y1="480" x2="200" y2="20" stroke="#36454F" stroke-width="1.5" opacity="0.3"/>
    <!-- Veins -->
    <path d="M200 200 Q150 170 100 190" stroke="#36454F" stroke-width="0.8" opacity="0.25" fill="none"/>
    <path d="M200 250 Q155 220 110 240" stroke="#36454F" stroke-width="0.8" opacity="0.25" fill="none"/>
    <path d="M200 300 Q160 270 120 290" stroke="#36454F" stroke-width="0.8" opacity="0.25" fill="none"/>
    <path d="M200 200 Q250 170 300 190" stroke="#36454F" stroke-width="0.8" opacity="0.25" fill="none"/>
    <path d="M200 250 Q245 220 290 240" stroke="#36454F" stroke-width="0.8" opacity="0.25" fill="none"/>
    <path d="M200 300 Q240 270 280 290" stroke="#36454F" stroke-width="0.8" opacity="0.25" fill="none"/>
</svg>

<!-- Small corner botanical -->
<svg class="pg-botanical-sm" viewBox="0 0 400 500" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <path d="M200 480 C200 480 20 380 30 200 C40 60 180 20 200 20 C220 20 360 60 370 200 C380 380 200 480 200 480Z"
          fill="#36454F" opacity="0.8"/>
    <path d="M140 420 C140 420 10 310 40 180 C65 80 130 50 155 60 C135 150 130 300 140 420Z"
          fill="#AFB388" opacity="0.6"/>
    <path d="M260 420 C260 420 390 310 360 180 C335 80 270 50 245 60 C265 150 270 300 260 420Z"
          fill="#AFB388" opacity="0.6"/>
</svg>

<!-- Everything visible sits above the bg -->
<div class="pg-shell">

    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <?php if (isLoggedIn()): ?>
    <!-- ================================================================
         LOGGED-IN STATE
    ================================================================ -->
    <div class="pg-welcome">
        <div class="pg-welcome-card">
            <!-- Initial avatar -->
            <div class="pg-welcome-initial fade-up">
                <?= strtoupper(substr(htmlspecialchars($current_user['username']), 0, 1)) ?>
            </div>

            <h2 class="fade-up">Welcome back,<br><?= htmlspecialchars($current_user['username']) ?>.</h2>

            <p class="fade-up">
                You're signed in as a <strong><?= htmlspecialchars($current_user['role']) ?></strong>.<br>
                Your garden awaits.
            </p>

            <div class="pg-cta-group justify-content-center fade-up">
                <a href="/profile.php" class="pg-btn-primary">My Profile</a>
                <a href="/logout.php"  class="pg-btn-secondary">Sign Out</a>
            </div>
        </div>
    </div>

    <?php else: ?>
    <!-- ================================================================
         GUEST STATE — full hero
    ================================================================ -->
    <div class="pg-hero">
        <div class="pg-hero-inner">

            <div class="pg-rule fade-up"></div>

            <p class="pg-eyebrow fade-up">Welcome to</p>

            <h1 class="pg-title fade-up">
                Paradise<br><em>Garden</em>
            </h1>

            <p class="pg-subtitle fade-up">
                A curated space to connect, grow, and belong.
                Join our community and cultivate something beautiful.
            </p>

            <div class="pg-cta-group fade-up">
                <a href="/register.php" class="pg-btn-primary">Create Account</a>
                <a href="/login.php"    class="pg-btn-secondary">Sign In</a>
            </div>

        </div>
    </div>

    <!-- Feature strip -->
    <div class="pg-features">

        <div class="pg-feature">
            <div class="pg-feature-num">01</div>
            <div class="pg-feature-label">Secure</div>
            <p class="pg-feature-desc">Two-step login and encrypted credentials keep your account protected.</p>
        </div>

        <div class="pg-feature">
            <div class="pg-feature-num">02</div>
            <div class="pg-feature-label">Personal</div>
            <p class="pg-feature-desc">Your profile, your security settings — everything customisable from one place.</p>
        </div>

        <div class="pg-feature">
            <div class="pg-feature-num">03</div>
            <div class="pg-feature-label">Simple</div>
            <p class="pg-feature-desc">Clean, thoughtful design. No noise — just what you need, when you need it.</p>
        </div>

    </div>

    <?php endif; ?>

</div><!-- /.pg-shell -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>