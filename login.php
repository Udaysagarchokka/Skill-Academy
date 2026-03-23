<?php
require_once 'config/db.php';
require_once 'includes/session.php';
startSecureSession();
if (isLoggedIn()) { header('Location: dashboard.php'); exit; }

$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign In – SkillAcademy</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="container">
    <a class="navbar-brand" href="index.php">Skill<span>Academy</span></a>
    <div class="navbar-nav">
      <a href="register.php">Create Account</a>
    </div>
  </div>
</nav>

<div class="auth-wrapper">
  <div class="auth-card">
    <h2>Welcome Back</h2>
    <p class="sub">Sign in to your SkillAcademy account</p>

    <?php if ($msg === 'logged_out'): ?>
      <div class="alert alert-info">You have been signed out.</div>
    <?php elseif ($msg === 'login_required'): ?>
      <div class="alert alert-danger">Please sign in to enroll in courses.</div>
    <?php endif; ?>

    <form id="login-form" novalidate>
      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" class="form-control" placeholder="you@example.com" required>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <div class="pw-wrap">
          <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
          <button type="button" class="pw-toggle">👁</button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Sign In</button>
    </form>

    <div class="demo-hint">
      <strong>Demo Credentials</strong>
      Student: alex@skillacademy.dev / password<br>
      Instructor: sarah@skillacademy.dev / password<br>
      Admin: admin@skillacademy.dev / password
    </div>

    <p class="mt-2 text-center" style="font-size:13px;">
      Don't have an account? <a href="register.php">Create one free</a>
    </p>
  </div>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>
