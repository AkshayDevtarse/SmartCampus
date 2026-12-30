<?php
// Public landing page. Authentication and database access are intentionally not required here.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isLoggedIn = !empty($_SESSION['user_id']);
$dashboardUrl = $isLoggedIn ? 'src/dashboard.php' : 'login.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b172a">
  <meta name="description" content="Smart Campus Resource Management System — a simpler way to discover, reserve and manage campus laboratories and equipment.">
  <title>Smart Campus | Campus resources, made simple</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <style>
    :root{--navy:#0b172a;--navy2:#10233e;--teal:#14b8a6;--mint:#a7f3d0;--ink:#17243a;--muted:#64748b;--paper:#f7fafc;--line:#e7edf3}
    *{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;font-family:'DM Sans',sans-serif;color:var(--ink);background:#fff}a{text-decoration:none;color:inherit}.container{width:min(1160px,calc(100% - 40px));margin:auto}
    .topbar{position:sticky;top:0;z-index:20;background:rgba(255,255,255,.92);backdrop-filter:blur(14px);border-bottom:1px solid rgba(226,232,240,.8)}
    .nav{height:76px;display:flex;align-items:center;justify-content:space-between;gap:24px}.brand{display:flex;align-items:center;gap:11px;font-family:Manrope,sans-serif;font-weight:800;font-size:20px;letter-spacing:-.6px}.brand-mark{width:42px;height:42px;border-radius:14px;background:linear-gradient(145deg,#0f766e,#14b8a6);display:grid;place-items:center;color:#fff;font-size:21px;box-shadow:0 8px 20px #0f766e30}.brand small{display:block;font:600 10px 'DM Sans';letter-spacing:1.7px;color:#8190a5;text-transform:uppercase;margin-top:1px}
    .navlinks{display:flex;align-items:center;gap:30px;color:#526176;font-size:14px;font-weight:600}.navlinks a:hover{color:#0f9488}.nav-actions{display:flex;align-items:center;gap:11px}.btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;padding:12px 19px;border-radius:10px;font-weight:700;font-size:14px;transition:.2s;border:1px solid transparent;cursor:pointer}.btn:hover{transform:translateY(-2px)}.btn-plain{color:#334155}.btn-outline{border-color:#dbe4eb;color:#1e344b;background:#fff}.btn-primary{background:var(--teal);color:#062d2a;box-shadow:0 8px 22px #14b8a630}.btn-primary:hover{background:#2dd4bf}.menu-toggle{display:none;background:none;border:0;font-size:25px;color:var(--navy)}
    .hero{position:relative;overflow:hidden;background:radial-gradient(ellipse at 78% 20%,#1b4864 0,transparent 36%),linear-gradient(120deg,#091629 0%,#102943 58%,#0d3c46 100%);color:white;padding:94px 0 86px}.hero:before{content:"";position:absolute;width:540px;height:540px;border:1px solid #ffffff12;border-radius:50%;right:-110px;top:-260px;box-shadow:0 0 0 55px #ffffff08,0 0 0 110px #ffffff05}.hero-grid{position:relative;display:grid;grid-template-columns:1.04fr .96fr;align-items:center;gap:56px}.eyebrow{display:inline-flex;align-items:center;gap:9px;border:1px solid #ffffff25;background:#ffffff0d;border-radius:100px;padding:8px 13px;color:#b9f7e5;font-size:12px;font-weight:700;letter-spacing:.8px;text-transform:uppercase}.pulse{width:7px;height:7px;border-radius:50%;background:#5eead4;box-shadow:0 0 0 5px #5eead425}.hero h1{font:800 clamp(42px,5.5vw,66px)/1.08 Manrope,sans-serif;letter-spacing:-2.8px;margin:25px 0 20px;max-width:650px}.hero h1 span{color:#5eead4}.hero-copy{font-size:17px;line-height:1.8;color:#c3d1df;max-width:570px;margin:0 0 30px}.hero-buttons{display:flex;gap:13px;flex-wrap:wrap}.hero .btn{padding:15px 21px}.btn-glass{border-color:#ffffff35;background:#ffffff0b;color:#fff}.trustline{display:flex;align-items:center;gap:12px;color:#9eb2c7;font-size:12px;margin-top:29px}.trustline i{color:#5eead4;font-size:17px}
    .visual{position:relative;min-height:420px;display:grid;place-items:center}.orbit{position:absolute;width:370px;height:370px;border:1px solid #ffffff20;border-radius:50%;box-shadow:0 0 0 38px #ffffff08,0 0 0 76px #ffffff05}.dashboard-card{position:relative;width:min(100%,430px);background:#fff;color:var(--ink);border:1px solid #ffffff50;border-radius:20px;padding:22px;box-shadow:0 28px 80px #02081770;transform:rotate(1.5deg)}.dash-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}.dash-title{font:800 16px Manrope}.live{font-size:10px;color:#0f9488;background:#ccfbf1;padding:6px 9px;border-radius:20px;font-weight:800}.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:9px}.stat{background:#f5f8fb;border:1px solid #edf1f5;border-radius:12px;padding:13px 10px}.stat i{font-size:16px;color:#0d9488}.stat strong{display:block;font:800 23px Manrope;margin:8px 0 2px}.stat span{font-size:10px;color:#718096}.booking-title{font-size:12px;font-weight:800;margin:21px 0 10px}.booking-row{display:flex;align-items:center;gap:11px;border-top:1px solid #edf1f5;padding:12px 0}.booking-icon{width:37px;height:37px;border-radius:11px;background:#e0f2fe;color:#0369a1;display:grid;place-items:center;font-size:17px}.booking-info{flex:1}.booking-info b{display:block;font-size:11px}.booking-info small{font-size:10px;color:#8190a5}.status{font-size:9px;font-weight:800;padding:6px 8px;border-radius:20px;background:#dcfce7;color:#15803d}.status.pending{background:#fef3c7;color:#a16207}.float-note{position:absolute;background:#fff;border:1px solid #e8eef3;border-radius:13px;padding:12px 15px;box-shadow:0 14px 30px #02081730;color:#1e293b;font-size:11px;font-weight:700}.float-note i{color:#0d9488;font-size:16px;margin-right:6px}.note-one{left:-5px;top:58px}.note-two{right:-8px;bottom:53px}
    .strip{border-bottom:1px solid var(--line);background:#fff}.strip-inner{display:grid;grid-template-columns:repeat(4,1fr);padding:24px 0}.strip-item{display:flex;align-items:center;justify-content:center;gap:12px;border-right:1px solid var(--line);color:#506176;font-size:13px;font-weight:700}.strip-item:last-child{border:0}.strip-item i{font-size:21px;color:#0f9488}
    section{padding:88px 0}.section-head{text-align:center;max-width:680px;margin:0 auto 45px}.kicker{font-size:11px;font-weight:800;letter-spacing:1.8px;text-transform:uppercase;color:#0d9488}.section-head h2{font:800 clamp(30px,4vw,42px)/1.2 Manrope;letter-spacing:-1.4px;margin:13px 0;color:#14243a}.section-head p{color:var(--muted);line-height:1.75;margin:0;font-size:15px}
    .features{background:var(--paper)}.feature-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}.feature{background:#fff;border:1px solid var(--line);border-radius:16px;padding:26px;transition:.25s}.feature:hover{transform:translateY(-5px);box-shadow:0 18px 35px #10233e0d;border-color:#b9e8df}.feature-icon{width:48px;height:48px;display:grid;place-items:center;border-radius:14px;background:#e6fffa;color:#0f9488;font-size:22px;margin-bottom:19px}.feature h3{font:800 17px Manrope;margin:0 0 9px}.feature p{font-size:13px;line-height:1.7;color:#718096;margin:0}
    .workflow-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:35px}.step{position:relative;padding:8px 12px}.step-num{width:42px;height:42px;border-radius:13px;background:#0f766e;color:#fff;display:grid;place-items:center;font:800 16px Manrope;margin-bottom:20px;box-shadow:0 8px 20px #0f766e30}.step h3{font:800 18px Manrope;margin:0 0 9px}.step p{color:#718096;font-size:13px;line-height:1.75;margin:0}.step:not(:last-child):after{content:"";position:absolute;width:calc(100% - 75px);border-top:1px dashed #b9c9d5;top:29px;left:75px;transform:translateX(15px)}
    .cta{padding:0 0 88px}.cta-panel{position:relative;overflow:hidden;border-radius:24px;padding:52px 56px;background:linear-gradient(110deg,#0b172a,#123c4b);color:#fff;display:flex;align-items:center;justify-content:space-between;gap:30px}.cta-panel:after{content:"";position:absolute;width:300px;height:300px;border:1px solid #ffffff20;border-radius:50%;right:18%;top:-210px;box-shadow:0 0 0 35px #ffffff08,0 0 0 70px #ffffff05}.cta-panel h2{font:800 clamp(25px,3vw,36px) Manrope;letter-spacing:-1px;margin:0 0 10px;position:relative;z-index:1}.cta-panel p{color:#b7c8d7;margin:0;font-size:14px;position:relative;z-index:1}.cta-panel .btn{position:relative;z-index:1;white-space:nowrap}
    footer{background:#081426;color:#a9b8c9;padding:35px 0}.footer-inner{display:flex;align-items:center;justify-content:space-between;gap:25px}.footer-brand{color:#fff}.footer-copy{font-size:12px;line-height:1.7;text-align:right}.footer-copy a{color:#5eead4}
    @media(max-width:900px){.hero-grid{grid-template-columns:1fr;gap:20px}.hero-copy{max-width:680px}.visual{min-height:390px}.note-one{left:4%}.note-two{right:4%}.navlinks{gap:17px}.feature-grid{grid-template-columns:repeat(2,1fr)}}
    @media(max-width:680px){.container{width:min(100% - 30px,1160px)}.nav{height:68px}.menu-toggle{display:block}.navlinks{display:none;position:absolute;top:68px;left:0;right:0;background:#fff;padding:18px 22px 22px;border-bottom:1px solid var(--line);flex-direction:column;align-items:flex-start;gap:18px}.navlinks.open{display:flex}.nav-actions .btn-plain{display:none}.nav-actions .btn{padding:10px 13px;font-size:12px}.brand{font-size:17px}.brand-mark{width:38px;height:38px}.hero{padding:66px 0 54px}.hero h1{letter-spacing:-1.8px}.hero-copy{font-size:15px}.visual{min-height:345px}.orbit{width:270px;height:270px}.dashboard-card{padding:16px;width:100%;max-width:390px}.float-note{font-size:9px;padding:9px 11px}.note-one{top:16px}.note-two{bottom:20px}.strip-inner{grid-template-columns:repeat(2,1fr);gap:20px;padding:22px 0}.strip-item{justify-content:flex-start;border:0;font-size:11px}.strip-item i{font-size:18px}section{padding:65px 0}.feature-grid,.workflow-grid{grid-template-columns:1fr}.feature{padding:23px}.workflow-grid{gap:28px}.step:not(:last-child):after{display:none}.cta{padding-bottom:65px}.cta-panel{padding:32px 25px;align-items:flex-start;flex-direction:column}.footer-inner{align-items:flex-start;flex-direction:column}.footer-copy{text-align:left}}
    @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*,*:before,*:after{transition:none!important;animation:none!important}}
  </style>
</head>
<body>
<header class="topbar">
  <div class="container nav">
    <a class="brand" href="index.php" aria-label="Smart Campus home"><span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span><span>Smart Campus<small>Resource management</small></span></a>
    <button class="menu-toggle" id="menuToggle" aria-label="Open navigation" aria-expanded="false"><i class="bi bi-list"></i></button>
    <nav class="navlinks" id="navLinks" aria-label="Main navigation">
      <a href="#features">Features</a><a href="#how-it-works">How it works</a><a href="#about">About</a>
    </nav>
    <div class="nav-actions">
      <?php if ($isLoggedIn): ?>
        <a class="btn btn-primary" href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>">Open dashboard <i class="bi bi-arrow-up-right"></i></a>
      <?php else: ?>
        <a class="btn btn-plain" href="login.php">Sign in</a>
        <a class="btn btn-primary" href="src/register.php">Get started <i class="bi bi-arrow-right"></i></a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main>
  <section class="hero" id="about">
    <div class="container hero-grid">
      <div>
        <div class="eyebrow"><span class="pulse"></span> Smarter campus operations</div>
        <h1>Make every campus resource <span>count.</span></h1>
        <p class="hero-copy">One simple place to discover laboratories, reserve equipment, track bookings and keep academic resources running smoothly.</p>
        <div class="hero-buttons">
          <a class="btn btn-primary" href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>">Explore the platform <i class="bi bi-arrow-right"></i></a>
          <a class="btn btn-glass" href="#features"><i class="bi bi-grid"></i> Discover features</a>
        </div>
        <div class="trustline"><i class="bi bi-shield-check"></i> Built for students, lecturers and campus administrators</div>
      </div>
      <div class="visual" aria-label="Illustration of the Smart Campus resource dashboard">
        <div class="orbit"></div>
        <div class="float-note note-one"><i class="bi bi-calendar2-check"></i> Simple resource booking</div>
        <div class="dashboard-card">
          <div class="dash-head"><div class="dash-title">Campus overview</div><span class="live"><i class="bi bi-circle-fill"></i> WORKSPACE</span></div>
          <div class="stats">
            <div class="stat"><i class="bi bi-building"></i><strong>Labs</strong><span>Academic spaces</span></div>
            <div class="stat"><i class="bi bi-pc-display"></i><strong>Gear</strong><span>Shared equipment</span></div>
            <div class="stat"><i class="bi bi-calendar-check"></i><strong>24/7</strong><span>Booking access</span></div>
          </div>
          <div class="booking-title">A clearer booking journey</div>
          <div class="booking-row"><div class="booking-icon"><i class="bi bi-pc-display-horizontal"></i></div><div class="booking-info"><b>Computer Laboratory</b><small>Browse availability and request a slot</small></div><span class="status">Available</span></div>
          <div class="booking-row"><div class="booking-icon" style="background:#f3e8ff;color:#7e22ce"><i class="bi bi-tools"></i></div><div class="booking-info"><b>Equipment resources</b><small>Keep issue and return records</small></div><span class="status pending">Track</span></div>
          <div class="booking-row"><div class="booking-icon" style="background:#fef3c7;color:#a16207"><i class="bi bi-clipboard2-check"></i></div><div class="booking-info"><b>Booking requests</b><small>Follow request status in one place</small></div><span class="status">Manage</span></div>
        </div>
        <div class="float-note note-two"><i class="bi bi-graph-up-arrow"></i> Better resource visibility</div>
      </div>
    </div>
  </section>
  <div class="strip"><div class="container strip-inner">
    <div class="strip-item"><i class="bi bi-calendar2-week"></i> Booking management</div>
    <div class="strip-item"><i class="bi bi-box-seam"></i> Resource catalogue</div>
    <div class="strip-item"><i class="bi bi-qr-code"></i> QR resource labels</div>
    <div class="strip-item"><i class="bi bi-bar-chart-line"></i> Usage insights</div>
  </div></div>
  <section class="features" id="features">
    <div class="container">
      <div class="section-head"><span class="kicker">Everything in one workspace</span><h2>Designed around your campus workflow</h2><p>Reduce manual coordination with connected tools for resource discovery, booking, administration and reporting.</p></div>
      <div class="feature-grid">
        <article class="feature"><div class="feature-icon"><i class="bi bi-search"></i></div><h3>Find the right resource</h3><p>Explore laboratory and equipment listings with descriptions, categories and availability information.</p></article>
        <article class="feature"><div class="feature-icon"><i class="bi bi-calendar2-plus"></i></div><h3>Request bookings</h3><p>Submit date, time and purpose details, while the system helps prevent overlapping reservations.</p></article>
        <article class="feature"><div class="feature-icon"><i class="bi bi-check2-circle"></i></div><h3>Approval workflow</h3><p>Administrators can review requests, approve or reject them and share remarks with users.</p></article>
        <article class="feature"><div class="feature-icon"><i class="bi bi-wrench-adjustable"></i></div><h3>Maintenance tracking</h3><p>Record maintenance activity and resource unavailability to support more reliable planning.</p></article>
        <article class="feature"><div class="feature-icon"><i class="bi bi-qr-code-scan"></i></div><h3>Usage & QR tools</h3><p>Support equipment issue and return records, with QR labels to quickly identify resources.</p></article>
        <article class="feature"><div class="feature-icon"><i class="bi bi-graph-up"></i></div><h3>Reports & insights</h3><p>Review booking activity and resource usage through administrative reports and analytics.</p></article>
        <article class="feature"><div class="feature-icon"><i class="bi bi-bell"></i></div><h3>Notifications</h3><p>Keep track of booking-related updates and important activity inside the platform.</p></article>
        <article class="feature"><div class="feature-icon"><i class="bi bi-chat-square-text"></i></div><h3>Feedback & complaints</h3><p>Give users a channel to raise resource-related concerns and follow their resolution status.</p></article>
        <article class="feature"><div class="feature-icon"><i class="bi bi-person-badge"></i></div><h3>Role-based access</h3><p>Separate student, lecturer and administrator experiences with relevant tools for each role.</p></article>
      </div>
    </div>
  </section>
  <section id="how-it-works">
    <div class="container">
      <div class="section-head"><span class="kicker">A simple process</span><h2>From discovery to availability</h2><p>A transparent workflow helps campus members use shared resources with less back-and-forth.</p></div>
      <div class="workflow-grid">
        <article class="step"><div class="step-num">01</div><h3>Discover</h3><p>Sign in and browse the available laboratories and equipment to find a suitable resource.</p></article>
        <article class="step"><div class="step-num">02</div><h3>Request</h3><p>Choose a date and time, provide the purpose and submit your booking request for review.</p></article>
        <article class="step"><div class="step-num">03</div><h3>Manage</h3><p>Track the request status, receive updates and let administrators coordinate resource usage.</p></article>
      </div>
    </div>
  </section>
  <section class="cta">
    <div class="container"><div class="cta-panel"><div><h2>Ready to make campus resources easier to manage?</h2><p>Sign in to your workspace or create an account to get started.</p></div><a class="btn btn-primary" href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>">Enter Smart Campus <i class="bi bi-arrow-right"></i></a></div></div>
  </section>
</main>
<footer><div class="container footer-inner">
  <a class="brand footer-brand" href="index.php"><span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span><span>Smart Campus<small style="color:#8295aa">Resource management</small></span></a>
  <div class="footer-copy">Smart Campus Resource Management System<br>Academic project · 2026–2027<br><a href="login.php">Sign in</a> · <a href="src/register.php">Create account</a></div>
</div></footer>
<script>
  const menuToggle = document.getElementById('menuToggle');
  const navLinks = document.getElementById('navLinks');
  menuToggle.addEventListener('click', () => {
    const open = navLinks.classList.toggle('open');
    menuToggle.setAttribute('aria-expanded', String(open));
    menuToggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
    menuToggle.innerHTML = open ? '<i class="bi bi-x-lg"></i>' : '<i class="bi bi-list"></i>';
  });
  navLinks.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
    navLinks.classList.remove('open');
    menuToggle.setAttribute('aria-expanded', 'false');
    menuToggle.innerHTML = '<i class="bi bi-list"></i>';
  }));
</script>
</body>
</html>
