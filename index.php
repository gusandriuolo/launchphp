<?php
// Landing pública — sin guard
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}
$app  = defined('APP_NOMBRE')  ? APP_NOMBRE  : 'LaunchPHP';
$base = defined('BASE_URL')    ? BASE_URL    : '';
$ver  = defined('APP_VERSION') ? APP_VERSION : '1.0.0';

// Redirigir sesiones activas al panel correspondiente
if (session_status() === PHP_SESSION_NONE) {
    session_name(defined('SESION_NOMBRE') ? SESION_NOMBRE : 'launchphp_sess');
    session_start();
}
if (!empty($_SESSION['admin']))  { header("Location: {$base}/panel/admin/dashboard.php");  exit; }
if (!empty($_SESSION['usuario'])) { header("Location: {$base}/panel/usuario/dashboard.php"); exit; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="LaunchPHP — Boilerplate de arranque para SaaS en PHP puro. Multi-tenant, módulos, suscripciones y panel admin incluidos. Sin composer, sin npm.">
    <title><?= htmlspecialchars($app) ?> — Tu SaaS en PHP, listo para lanzar</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400;1,600&family=Jost:wght@300;400;500;600&family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">

    <style>
    /* ── Reset & variables ──────────────────────────────────────── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
        --bg:         #0b0a09;
        --bg2:        #131210;
        --bg3:        #1c1a17;
        --border:     #2c2924;
        --border2:    #3a3630;
        --amber:      #f5a623;
        --amber-dim:  #b07618;
        --amber-glow: rgba(245, 166, 35, 0.12);
        --green:      #3ecf6e;
        --red:        #e05252;
        --text-1:     #f0ebe3;
        --text-2:     #a39d94;
        --text-3:     #6b6560;
        --text-4:     #3d3a36;
        --serif: 'Cormorant Garamond', Georgia, serif;
        --sans:  'Jost', system-ui, sans-serif;
        --mono:  'Fira Code', 'Consolas', monospace;
    }

    html { scroll-behavior: smooth; }

    body {
        background: var(--bg);
        color: var(--text-1);
        font-family: var(--sans);
        font-size: 16px;
        line-height: 1.6;
        overflow-x: hidden;
        /* grain texture via SVG filter */
    }

    /* grain overlay */
    body::before {
        content: '';
        position: fixed;
        inset: 0;
        background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='1'/%3E%3C/svg%3E");
        opacity: 0.028;
        pointer-events: none;
        z-index: 9999;
    }

    a { color: inherit; text-decoration: none; }
    img { display: block; max-width: 100%; }
    code { font-family: var(--mono); }

    /* ── Animations ─────────────────────────────────────────────── */
    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(28px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    @keyframes fadeIn {
        from { opacity: 0; } to { opacity: 1; }
    }
    @keyframes glowPulse {
        0%, 100% { opacity: 0.6; }
        50%       { opacity: 1; }
    }
    @keyframes blink {
        0%, 100% { opacity: 1; } 50% { opacity: 0; }
    }
    @keyframes scanline {
        0%   { transform: translateY(-100%); }
        100% { transform: translateY(100vh); }
    }

    .reveal {
        opacity: 0;
        animation: fadeUp 0.7s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
    .d1 { animation-delay: 0.1s; }
    .d2 { animation-delay: 0.22s; }
    .d3 { animation-delay: 0.36s; }
    .d4 { animation-delay: 0.52s; }
    .d5 { animation-delay: 0.68s; }
    .d6 { animation-delay: 0.84s; }

    /* ── NAV ────────────────────────────────────────────────────── */
    .nav {
        position: fixed;
        top: 0; left: 0; right: 0;
        z-index: 100;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 1.25rem 4rem;
        background: linear-gradient(to bottom, rgba(11,10,9,0.95) 0%, transparent 100%);
        backdrop-filter: blur(2px);
    }

    .nav-logo {
        font-family: var(--serif);
        font-size: 1.5rem;
        font-weight: 600;
        color: var(--text-1);
        letter-spacing: -0.02em;
    }
    .nav-logo span { color: var(--amber); font-style: italic; }

    .nav-links {
        display: flex;
        align-items: center;
        gap: 2rem;
        font-size: .85rem;
        font-weight: 500;
        letter-spacing: 0.04em;
        color: var(--text-2);
    }
    .nav-links a { transition: color 0.2s; }
    .nav-links a:hover { color: var(--text-1); }
    .nav-links .nav-cta {
        color: var(--amber);
        border: 1px solid var(--amber-dim);
        padding: .4rem 1.1rem;
        border-radius: 4px;
        transition: background 0.2s, color 0.2s;
    }
    .nav-links .nav-cta:hover {
        background: var(--amber);
        color: var(--bg);
    }

    /* ── HERO ───────────────────────────────────────────────────── */
    .hero {
        min-height: 100vh;
        display: grid;
        grid-template-columns: 1fr 1fr;
        align-items: center;
        gap: 4rem;
        padding: 8rem 4rem 6rem;
        position: relative;
        overflow: hidden;
    }

    /* ambient glow */
    .hero::before {
        content: '';
        position: absolute;
        top: -20%;
        right: -10%;
        width: 60%;
        height: 80%;
        background: radial-gradient(ellipse at center, var(--amber-glow) 0%, transparent 70%);
        pointer-events: none;
    }
    .hero::after {
        content: '';
        position: absolute;
        bottom: 0; left: 0; right: 0;
        height: 1px;
        background: linear-gradient(to right, transparent, var(--border2), transparent);
    }

    /* scanline effect (subtle) */
    .hero-scanline {
        position: absolute;
        inset: 0;
        overflow: hidden;
        pointer-events: none;
    }
    .hero-scanline::after {
        content: '';
        position: absolute;
        left: 0; right: 0;
        height: 2px;
        background: linear-gradient(to bottom, transparent, rgba(245,166,35,0.04), transparent);
        animation: scanline 8s linear infinite;
    }

    .hero-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        font-size: .72rem;
        font-family: var(--mono);
        color: var(--amber);
        letter-spacing: 0.12em;
        text-transform: uppercase;
        border: 1px solid var(--amber-dim);
        padding: .3rem .8rem;
        border-radius: 3px;
        margin-bottom: 1.75rem;
        background: rgba(245, 166, 35, 0.06);
    }
    .hero-eyebrow::before {
        content: '';
        width: 6px; height: 6px;
        background: var(--amber);
        border-radius: 50%;
        animation: glowPulse 2s ease-in-out infinite;
    }

    .hero-headline {
        font-family: var(--serif);
        font-size: clamp(3.5rem, 6vw, 5.5rem);
        font-weight: 300;
        line-height: 1.0;
        letter-spacing: -0.03em;
        margin-bottom: 1.75rem;
        color: var(--text-1);
    }
    .hero-headline em {
        font-style: italic;
        color: var(--amber);
        font-weight: 400;
    }

    .hero-body {
        font-size: 1.05rem;
        color: var(--text-2);
        line-height: 1.75;
        max-width: 42ch;
        margin-bottom: 2.5rem;
        font-weight: 300;
    }
    .hero-body strong { color: var(--text-1); font-weight: 500; }

    .hero-actions {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .btn-primary {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        background: var(--amber);
        color: #1a1200;
        font-family: var(--sans);
        font-size: .875rem;
        font-weight: 600;
        padding: .75rem 1.75rem;
        border-radius: 5px;
        letter-spacing: 0.02em;
        transition: transform 0.15s, box-shadow 0.15s;
        position: relative;
        overflow: hidden;
    }
    .btn-primary::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, rgba(255,255,255,0.15) 0%, transparent 50%);
    }
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(245, 166, 35, 0.35);
    }

    .btn-secondary {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        background: transparent;
        color: var(--text-2);
        font-family: var(--sans);
        font-size: .875rem;
        font-weight: 500;
        padding: .75rem 1.5rem;
        border-radius: 5px;
        border: 1px solid var(--border2);
        letter-spacing: 0.02em;
        transition: border-color 0.2s, color 0.2s;
    }
    .btn-secondary:hover {
        border-color: var(--text-3);
        color: var(--text-1);
    }

    /* ── TERMINAL BLOCK ─────────────────────────────────────────── */
    .terminal {
        background: var(--bg2);
        border: 1px solid var(--border);
        border-radius: 10px;
        overflow: hidden;
        font-family: var(--mono);
        font-size: .78rem;
        box-shadow:
            0 0 0 1px rgba(0,0,0,0.5),
            0 24px 64px rgba(0,0,0,0.6),
            0 0 80px rgba(245,166,35,0.05);
        position: relative;
    }
    .terminal::before {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: 10px;
        background: linear-gradient(135deg, rgba(245,166,35,0.04) 0%, transparent 40%);
        pointer-events: none;
    }

    .terminal-bar {
        display: flex;
        align-items: center;
        gap: .5rem;
        padding: .75rem 1rem;
        border-bottom: 1px solid var(--border);
        background: var(--bg3);
    }
    .terminal-dot {
        width: 10px; height: 10px;
        border-radius: 50%;
    }
    .terminal-dot.red    { background: #e05252; }
    .terminal-dot.yellow { background: #f5a623; }
    .terminal-dot.green  { background: #3ecf6e; }
    .terminal-title {
        margin-left: auto;
        color: var(--text-3);
        font-size: .7rem;
        letter-spacing: 0.06em;
    }

    .terminal-body {
        padding: 1.25rem 1.5rem;
        line-height: 1.9;
    }

    .tree-line { display: block; white-space: pre; }
    .tree-dir  { color: var(--amber); }
    .tree-file { color: var(--text-2); }
    .tree-comment { color: var(--text-4); font-style: italic; }

    .terminal-divider {
        height: 1px;
        background: var(--border);
        margin: .75rem 0;
    }

    .term-prompt {
        display: flex;
        align-items: flex-start;
        gap: .4rem;
        margin-top: .25rem;
    }
    .term-ps { color: var(--green); }
    .term-cmd { color: var(--text-1); }
    .term-out { color: var(--text-3); display: block; padding-left: 1.2rem; }
    .cursor {
        display: inline-block;
        width: .55em; height: 1em;
        background: var(--amber);
        vertical-align: text-bottom;
        animation: blink 1.1s step-end infinite;
    }

    /* ── SECTION base ───────────────────────────────────────────── */
    .section {
        padding: 6rem 4rem;
        position: relative;
    }
    .section-label {
        font-family: var(--mono);
        font-size: .7rem;
        color: var(--amber);
        letter-spacing: 0.15em;
        text-transform: uppercase;
        margin-bottom: .75rem;
    }
    .section-headline {
        font-family: var(--serif);
        font-size: clamp(2.5rem, 4vw, 3.75rem);
        font-weight: 300;
        line-height: 1.05;
        letter-spacing: -0.03em;
        color: var(--text-1);
        margin-bottom: 1rem;
    }
    .section-headline em {
        font-style: italic;
        color: var(--amber);
    }
    .section-sub {
        font-size: .95rem;
        color: var(--text-2);
        max-width: 50ch;
        line-height: 1.7;
        font-weight: 300;
    }

    /* ── FEATURES ───────────────────────────────────────────────── */
    .features-section {
        background: var(--bg2);
        border-top: 1px solid var(--border);
        border-bottom: 1px solid var(--border);
    }

    .features-header {
        max-width: 1200px;
        margin: 0 auto 4rem;
    }

    .features-grid {
        max-width: 1200px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0;
        border: 1px solid var(--border);
        border-radius: 8px;
        overflow: hidden;
    }

    .feature-card {
        padding: 2.25rem 2rem;
        border-right: 1px solid var(--border);
        border-bottom: 1px solid var(--border);
        position: relative;
        transition: background 0.25s;
    }
    .feature-card:hover { background: rgba(245,166,35,0.03); }
    .feature-card:nth-child(3n)  { border-right: none; }
    .feature-card:nth-child(n+4) { border-bottom: none; }

    .feature-num {
        font-family: var(--mono);
        font-size: .68rem;
        color: var(--text-4);
        letter-spacing: 0.1em;
        margin-bottom: 1.25rem;
    }

    .feature-icon {
        width: 36px; height: 36px;
        border-radius: 8px;
        background: var(--amber-glow);
        border: 1px solid rgba(245,166,35,0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        margin-bottom: 1.1rem;
    }

    .feature-title {
        font-family: var(--serif);
        font-size: 1.35rem;
        font-weight: 600;
        color: var(--text-1);
        margin-bottom: .6rem;
        line-height: 1.2;
    }

    .feature-desc {
        font-size: .85rem;
        color: var(--text-2);
        line-height: 1.65;
        font-weight: 300;
    }

    /* ── TECH BANNER ────────────────────────────────────────────── */
    .tech-banner {
        max-width: 1200px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        align-items: center;
        gap: 3rem;
        padding: 4rem 0;
        border-bottom: 1px solid var(--border);
    }

    .tech-col { }
    .tech-col-title {
        font-family: var(--mono);
        font-size: .68rem;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        margin-bottom: 1.25rem;
    }
    .tech-col-title.no  { color: var(--red); }
    .tech-col-title.yes { color: var(--green); }

    .tech-list {
        list-style: none;
        display: flex;
        flex-direction: column;
        gap: .6rem;
    }
    .tech-list li {
        display: flex;
        align-items: center;
        gap: .75rem;
        font-size: .9rem;
        color: var(--text-2);
        font-weight: 300;
    }
    .tech-list li .icon-no  { color: var(--red); font-size: .8rem; opacity: 0.8; }
    .tech-list li .icon-yes { color: var(--green); font-size: .85rem; }

    .tech-divider {
        width: 1px;
        height: 120px;
        background: linear-gradient(to bottom, transparent, var(--border2), transparent);
    }

    .tech-vs {
        font-family: var(--serif);
        font-size: 2.5rem;
        font-style: italic;
        color: var(--text-4);
        text-align: center;
        line-height: 1;
    }

    /* ── QUICKSTART ─────────────────────────────────────────────── */
    .quickstart-section { }

    .quickstart-content {
        max-width: 1200px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 1fr 1.5fr;
        gap: 6rem;
        align-items: start;
    }

    .quickstart-steps {
        display: flex;
        flex-direction: column;
        gap: 2rem;
    }

    .step {
        display: flex;
        gap: 1.25rem;
        align-items: flex-start;
        opacity: 0;
        animation: fadeUp 0.6s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
    .step-num {
        flex-shrink: 0;
        width: 32px; height: 32px;
        border-radius: 50%;
        border: 1px solid var(--border2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: var(--mono);
        font-size: .72rem;
        color: var(--amber);
        margin-top: .1rem;
    }
    .step-title {
        font-size: 1rem;
        font-weight: 500;
        color: var(--text-1);
        margin-bottom: .25rem;
    }
    .step-desc {
        font-size: .85rem;
        color: var(--text-2);
        line-height: 1.6;
        font-weight: 300;
    }

    .code-blocks {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    .code-block {
        background: var(--bg2);
        border: 1px solid var(--border);
        border-radius: 8px;
        overflow: hidden;
        font-family: var(--mono);
        font-size: .8rem;
        opacity: 0;
        animation: fadeUp 0.6s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
    .code-block-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: .6rem 1rem;
        border-bottom: 1px solid var(--border);
        background: var(--bg3);
    }
    .code-block-label {
        font-size: .68rem;
        color: var(--text-3);
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }
    .code-block-step {
        font-size: .68rem;
        color: var(--amber);
        letter-spacing: 0.06em;
    }
    .code-block-body {
        padding: 1rem 1.25rem;
        line-height: 2;
    }
    .code-comment { color: var(--text-4); }
    .code-cmd     { color: var(--text-1); }
    .code-str     { color: var(--green); }
    .code-key     { color: var(--amber); }
    .code-block-body .line { display: block; }

    /* ── CTA FINAL ──────────────────────────────────────────────── */
    .cta-section {
        background: var(--bg2);
        border-top: 1px solid var(--border);
        text-align: center;
        padding: 7rem 4rem;
    }
    .cta-headline {
        font-family: var(--serif);
        font-size: clamp(3rem, 5vw, 4.5rem);
        font-weight: 300;
        line-height: 1.05;
        letter-spacing: -0.03em;
        margin-bottom: 1.25rem;
    }
    .cta-headline em { font-style: italic; color: var(--amber); }
    .cta-sub {
        font-size: .95rem;
        color: var(--text-2);
        margin-bottom: 2.5rem;
        font-weight: 300;
    }
    .cta-actions {
        display: flex;
        justify-content: center;
        gap: 1rem;
        flex-wrap: wrap;
    }

    /* ── FOOTER ─────────────────────────────────────────────────── */
    footer {
        padding: 2rem 4rem;
        border-top: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .footer-logo {
        font-family: var(--serif);
        font-size: 1rem;
        color: var(--text-3);
    }
    .footer-logo span { color: var(--amber); font-style: italic; }
    .footer-links {
        display: flex;
        gap: 1.5rem;
        font-size: .8rem;
        color: var(--text-3);
    }
    .footer-links a:hover { color: var(--text-2); }
    .footer-meta {
        font-family: var(--mono);
        font-size: .68rem;
        color: var(--text-4);
    }

    /* ── Responsive ─────────────────────────────────────────────── */
    @media (max-width: 900px) {
        .nav { padding: 1rem 1.5rem; }
        .nav-links .nav-hide { display: none; }

        .hero {
            grid-template-columns: 1fr;
            padding: 7rem 1.5rem 4rem;
            gap: 3rem;
        }
        .hero::before { opacity: 0.5; }
        .hero-body { max-width: 100%; }

        .section { padding: 4rem 1.5rem; }

        .features-grid { grid-template-columns: 1fr; }
        .feature-card { border-right: none; }
        .feature-card:nth-child(n) { border-bottom: 1px solid var(--border); }
        .feature-card:last-child { border-bottom: none; }

        .tech-banner { grid-template-columns: 1fr; gap: 2rem; }
        .tech-divider, .tech-vs { display: none; }

        .quickstart-content { grid-template-columns: 1fr; gap: 3rem; }

        footer {
            flex-direction: column;
            gap: 1rem;
            text-align: center;
            padding: 2rem 1.5rem;
        }
    }
    </style>
</head>
<body>

<!-- ── NAV ──────────────────────────────────────────────────── -->
<nav class="nav">
    <a href="<?= $base ?>/" class="nav-logo">
        Launch<span>PHP</span>
    </a>
    <div class="nav-links">
        <a href="https://github.com/gusandriuolo/launchphp" target="_blank" rel="noopener" class="nav-hide">GitHub ↗</a>
        <a href="<?= $base ?>/CLAUDE.md" class="nav-hide">Documentación</a>
        <a href="<?= $base ?>/login.php" class="nav-cta">Entrar →</a>
    </div>
</nav>

<!-- ── HERO ─────────────────────────────────────────────────── -->
<section class="hero">
    <div class="hero-scanline"></div>

    <!-- Left -->
    <div>
        <div class="hero-eyebrow reveal d1">
            v<?= htmlspecialchars($ver) ?> &nbsp;·&nbsp; Open Source &nbsp;·&nbsp; PHP 8+
        </div>

        <h1 class="hero-headline reveal d2">
            Tu SaaS en<br>
            <em>PHP</em>, listo<br>
            para lanzar.
        </h1>

        <p class="hero-body reveal d3">
            <strong>LaunchPHP</strong> es una base de arranque completa para construir
            SaaS multi-tenant. Autenticación, módulos por plan, suscripciones y panel admin
            incluidos. <strong>Sin composer. Sin npm. Solo PHP puro.</strong>
        </p>

        <div class="hero-actions reveal d4">
            <a href="https://github.com/gusandriuolo/launchphp" target="_blank" rel="noopener" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.477 2 2 6.477 2 12c0 4.42 2.865 8.164 6.839 9.489.5.09.682-.218.682-.483 0-.237-.009-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844a9.59 9.59 0 012.504.337c1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12c0-5.523-4.477-10-10-10z"/></svg>
                Ver en GitHub
            </a>
            <a href="<?= $base ?>/login.php" class="btn-secondary">
                Panel demo →
            </a>
        </div>
    </div>

    <!-- Terminal -->
    <div class="reveal d5">
        <div class="terminal">
            <div class="terminal-bar">
                <div class="terminal-dot red"></div>
                <div class="terminal-dot yellow"></div>
                <div class="terminal-dot green"></div>
                <span class="terminal-title">launchphp — estructura</span>
            </div>
            <div class="terminal-body">
<span class="tree-line"><span class="tree-dir">launchphp/</span></span>
<span class="tree-line"><span class="tree-file">├── config.php</span>          <span class="tree-comment">← tu configuración</span></span>
<span class="tree-line"><span class="tree-file">├── install.php</span>         <span class="tree-comment">← setup inicial</span></span>
<span class="tree-line"><span class="tree-dir">├── includes/</span></span>
<span class="tree-line"><span class="tree-file">│   ├── auth.php</span>         <span class="tree-comment">← guards + sesiones</span></span>
<span class="tree-line"><span class="tree-file">│   ├── db.php</span>           <span class="tree-comment">← PDO singleton</span></span>
<span class="tree-line"><span class="tree-file">│   └── functions.php</span>    <span class="tree-comment">← helpers globales</span></span>
<span class="tree-line"><span class="tree-dir">├── panel/</span></span>
<span class="tree-line"><span class="tree-dir">│   ├── admin/</span>           <span class="tree-comment">← panel SaaS owner</span></span>
<span class="tree-line"><span class="tree-dir">│   └── tenant/</span>          <span class="tree-comment">← panel cliente</span></span>
<span class="tree-line"><span class="tree-dir">└── public/</span></span>
<span class="tree-line"><span class="tree-file">    ├── css/</span>             <span class="tree-comment">← base, panel, app</span></span>
<span class="tree-line"><span class="tree-file">    └── js/app.js</span>        <span class="tree-comment">← toast, confirm...</span></span>

                <div class="terminal-divider"></div>

                <div class="term-prompt">
                    <span class="term-ps">$</span>
                    <span class="term-cmd" id="typed-cmd"></span><span class="cursor"></span>
                </div>
                <span class="term-out" id="typed-out" style="display:none">
                    ✓ Base de datos creada<br>
                    ✓ Admin configurado<br>
                    ✓ Listo en localhost/launchphp
                </span>
            </div>
        </div>
    </div>
</section>

<!-- ── FEATURES ──────────────────────────────────────────────── -->
<section class="section features-section">
    <div class="features-header">
        <div class="section-label">Lo que viene incluido</div>
        <h2 class="section-headline">Todo lo que<br>necesitás <em>desde el día 1.</em></h2>
        <p class="section-sub">Sin reinventar la rueda en cada proyecto. LaunchPHP resuelve la infraestructura para que vos te enfoques en tu producto.</p>
    </div>

    <div class="features-grid" style="max-width:1200px;margin:0 auto">

        <div class="feature-card">
            <div class="feature-num">01</div>
            <div class="feature-icon">🏢</div>
            <div class="feature-title">Multi-tenant real</div>
            <p class="feature-desc">Cada cliente tiene sus propios datos, plan y módulos. Filtrado automático por <code style="color:var(--amber)">tenant_id</code> en todas las queries.</p>
        </div>

        <div class="feature-card">
            <div class="feature-num">02</div>
            <div class="feature-icon">🔐</div>
            <div class="feature-title">Auth completo</div>
            <p class="feature-desc">Registro con verificación de email, login seguro, recuperación de contraseña, CSRF en todos los formularios y APIs.</p>
        </div>

        <div class="feature-card">
            <div class="feature-num">03</div>
            <div class="feature-icon">🧩</div>
            <div class="feature-title">Sistema de módulos</div>
            <p class="feature-desc">Módulos como registros en BD, no columnas hardcodeadas. Agregar una feature = 1 INSERT + tus archivos PHP. El sidebar se actualiza solo.</p>
        </div>

        <div class="feature-card">
            <div class="feature-num">04</div>
            <div class="feature-icon">💳</div>
            <div class="feature-title">Suscripciones y trial</div>
            <p class="feature-desc">Planes configurables, período de prueba, estados de cuenta (trial / activo / suspendido) y historial de cobros por tenant.</p>
        </div>

        <div class="feature-card">
            <div class="feature-num">05</div>
            <div class="feature-icon">⚙️</div>
            <div class="feature-title">Panel admin completo</div>
            <p class="feature-desc">Listado de tenants con ficha individual, CRUD de planes y módulos, asignación de módulos por plan, auditoría integrada.</p>
        </div>

        <div class="feature-card">
            <div class="feature-num">06</div>
            <div class="feature-icon">📋</div>
            <div class="feature-title">Auditoría y CSRF</div>
            <p class="feature-desc">Toda acción crítica queda registrada en <code style="color:var(--amber)">auditoria</code>. CSRF verificado en formularios y JSON APIs. <code style="color:var(--green)">password_hash()</code> siempre.</p>
        </div>

    </div>

    <!-- Tech comparison -->
    <div class="tech-banner">
        <div class="tech-col">
            <div class="tech-col-title no">✗ &nbsp;No necesitás</div>
            <ul class="tech-list">
                <li><span class="icon-no">✗</span> Composer / autoload</li>
                <li><span class="icon-no">✗</span> npm / node_modules</li>
                <li><span class="icon-no">✗</span> Build steps o bundlers</li>
                <li><span class="icon-no">✗</span> Frameworks PHP (Laravel, Symfony)</li>
                <li><span class="icon-no">✗</span> ORM ni query builders</li>
            </ul>
        </div>

        <div style="display:flex;flex-direction:column;align-items:center;gap:.5rem">
            <div class="tech-divider"></div>
            <div class="tech-vs">vs</div>
            <div class="tech-divider"></div>
        </div>

        <div class="tech-col">
            <div class="tech-col-title yes">✓ &nbsp;Lo que sí tenés</div>
            <ul class="tech-list">
                <li><span class="icon-yes">✓</span> PHP 8+ puro con PDO</li>
                <li><span class="icon-yes">✓</span> MySQL / MariaDB</li>
                <li><span class="icon-yes">✓</span> Bootstrap Icons (CDN)</li>
                <li><span class="icon-yes">✓</span> Vanilla JS moderno</li>
                <li><span class="icon-yes">✓</span> XAMPP compatible desde el día 1</li>
            </ul>
        </div>
    </div>
</section>

<!-- ── QUICKSTART ────────────────────────────────────────────── -->
<section class="section quickstart-section">
    <div class="quickstart-content">

        <!-- Pasos -->
        <div>
            <div class="section-label">Inicio rápido</div>
            <h2 class="section-headline" style="margin-bottom:2.5rem">
                Tres pasos<br>y <em>ya estás.</em>
            </h2>

            <div class="quickstart-steps">
                <div class="step" style="animation-delay:.1s">
                    <div class="step-num">01</div>
                    <div>
                        <div class="step-title">Clonar el repositorio</div>
                        <p class="step-desc">Clonalo en tu carpeta <code style="color:var(--amber)">htdocs/</code> o en el servidor. Sin instalaciones previas.</p>
                    </div>
                </div>
                <div class="step" style="animation-delay:.2s">
                    <div class="step-num">02</div>
                    <div>
                        <div class="step-title">Configurar y ejecutar install.php</div>
                        <p class="step-desc">Editá <code style="color:var(--amber)">config.php</code> con tu BD y dominio, abrí <code style="color:var(--amber)">install.php</code> en el browser. Crea todo automáticamente.</p>
                    </div>
                </div>
                <div class="step" style="animation-delay:.3s">
                    <div class="step-num">03</div>
                    <div>
                        <div class="step-title">Borrar install.php y construir</div>
                        <p class="step-desc">Ya tenés admin, planes de ejemplo y un tenant de prueba. Empezá a construir tus módulos.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Code blocks -->
        <div class="code-blocks">

            <div class="code-block" style="animation-delay:.15s">
                <div class="code-block-header">
                    <span class="code-block-label">Terminal</span>
                    <span class="code-block-step">Paso 1</span>
                </div>
                <div class="code-block-body">
<span class="line"><span class="code-comment"># Clonar en htdocs/</span></span>
<span class="line"><span class="code-key">git</span> <span class="code-cmd">clone</span> <span class="code-str">https://github.com/gusandriuolo/launchphp.git</span> <span class="code-cmd">mi-saas</span></span>
                </div>
            </div>

            <div class="code-block" style="animation-delay:.25s">
                <div class="code-block-header">
                    <span class="code-block-label">config.php</span>
                    <span class="code-block-step">Paso 2</span>
                </div>
                <div class="code-block-body">
<span class="line"><span class="code-key">define</span><span class="code-cmd">(</span><span class="code-str">'BASE_URL'</span><span class="code-cmd">,</span>  <span class="code-str">'http://localhost/mi-saas'</span><span class="code-cmd">);</span></span>
<span class="line"><span class="code-key">define</span><span class="code-cmd">(</span><span class="code-str">'DB_NOMBRE'</span><span class="code-cmd">,</span> <span class="code-str">'mi_saas_db'</span><span class="code-cmd">);</span></span>
<span class="line"><span class="code-key">define</span><span class="code-cmd">(</span><span class="code-str">'DB_USUARIO'</span><span class="code-cmd">,</span><span class="code-str">'root'</span><span class="code-cmd">);</span></span>
<span class="line"><span class="code-key">define</span><span class="code-cmd">(</span><span class="code-str">'DB_PASS'</span><span class="code-cmd">,</span>    <span class="code-str">''</span><span class="code-cmd">);</span></span>
<span class="line"><span class="code-comment">// Después: abrir install.php en el browser</span></span>
                </div>
            </div>

            <div class="code-block" style="animation-delay:.35s">
                <div class="code-block-header">
                    <span class="code-block-label">panel/usuario/mi-modulo.php</span>
                    <span class="code-block-step">Paso 3</span>
                </div>
                <div class="code-block-body">
<span class="line"><span class="code-comment">// Cada módulo empieza así:</span></span>
<span class="line"><span class="code-key">$tenant</span> <span class="code-cmd">=</span> <span class="code-key">tenant_guard</span><span class="code-cmd">();</span></span>
<span class="line"><span class="code-key">modulo_guard</span><span class="code-cmd">(</span><span class="code-str">'mi-modulo'</span><span class="code-cmd">);</span></span>
<span class="line"><span class="code-comment">// El sidebar lo muestra automáticamente 🎉</span></span>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ── CTA ───────────────────────────────────────────────────── -->
<section class="cta-section">
    <h2 class="cta-headline reveal">
        El próximo SaaS<br>empieza <em>hoy.</em>
    </h2>
    <p class="cta-sub reveal d2">
        Gratis, open source, sin dependencias. Todo lo que necesitás para arrancar.
    </p>
    <div class="cta-actions reveal d3">
        <a href="https://github.com/gusandriuolo/launchphp" target="_blank" rel="noopener" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.477 2 2 6.477 2 12c0 4.42 2.865 8.164 6.839 9.489.5.09.682-.218.682-.483 0-.237-.009-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844a9.59 9.59 0 012.504.337c1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12c0-5.523-4.477-10-10-10z"/></svg>
            Ver en GitHub
        </a>
        <a href="<?= $base ?>/login.php" class="btn-secondary">
            Entrar al panel demo →
        </a>
    </div>
</section>

<!-- ── FOOTER ────────────────────────────────────────────────── -->
<footer>
    <div class="footer-logo">Launch<span>PHP</span></div>
    <div class="footer-links">
        <a href="https://github.com/gusandriuolo/launchphp" target="_blank" rel="noopener">GitHub</a>
        <a href="<?= $base ?>/CLAUDE.md">Documentación</a>
        <a href="<?= $base ?>/login.php">Entrar</a>
        <a href="<?= $base ?>/registro.php">Registrarse</a>
    </div>
    <div class="footer-meta">v<?= htmlspecialchars($ver) ?> · PHP 8+ · MIT</div>
</footer>

<script>
// Typewriter effect en el terminal del hero
(function () {
    const el  = document.getElementById('typed-cmd');
    const out = document.getElementById('typed-out');
    if (!el) return;

    const cmd  = 'open install.php';
    let   i    = 0;
    let   done = false;

    // Esperar a que la animación del terminal termine
    setTimeout(() => {
        const iv = setInterval(() => {
            if (i < cmd.length) {
                el.textContent += cmd[i++];
            } else if (!done) {
                done = true;
                clearInterval(iv);
                // Mostrar output después de un breve delay
                setTimeout(() => {
                    out.style.display = 'block';
                    out.style.animation = 'fadeIn 0.5s ease forwards';
                }, 600);
            }
        }, 60);
    }, 1600);
})();

// Intersection Observer para scroll reveals
(function () {
    const cards = document.querySelectorAll('.feature-card, .step, .code-block');
    if (!('IntersectionObserver' in window)) {
        cards.forEach(el => { el.style.opacity = '1'; });
        return;
    }
    const obs = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.animation = 'fadeUp 0.6s cubic-bezier(0.22,1,0.36,1) forwards';
                obs.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15 });

    cards.forEach(el => {
        el.style.opacity = '0';
        el.style.animation = 'none';
        obs.observe(el);
    });
})();
</script>
</body>
</html>
