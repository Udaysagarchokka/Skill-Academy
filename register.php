<?php
require_once 'config/db.php';
require_once 'includes/session.php';
startSecureSession();
if (isLoggedIn()) { header('Location: dashboard.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create Account – SkillAcademy</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="container">
    <a class="navbar-brand" href="index.php">Skill<span>Academy</span></a>
    <div class="navbar-nav">
      <a href="login.php">Sign In</a>
    </div>
  </div>
</nav>

<div class="auth-wrapper">
  <div class="auth-card">
    <h2>Create Your Account</h2>
    <p class="sub">Join SkillAcademy and start learning today</p>

    <form id="register-form" novalidate>
      <div class="form-group">
        <label for="name">Full Name</label>
        <input type="text" id="name" name="name" class="form-control" placeholder="Your name" required>
      </div>
      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" class="form-control" placeholder="you@example.com" required>
      </div>
      <div class="form-group">
        <label for="role">I want to</label>
        <select id="role" name="role" class="form-control">
          <option value="student">Learn (Student)</option>
          <option value="instructor">Teach (Instructor)</option>
        </select>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <div class="pw-wrap">
          <input type="password" id="password" name="password" class="form-control" placeholder="At least 8 characters" required>
          <button type="button" class="pw-toggle">👁</button>
        </div>
        <p class="form-hint">Minimum 8 characters with an uppercase letter and a number</p>
      </div>
      <div class="form-group">
        <label for="confirm_password">Confirm Password</label>
        <div class="pw-wrap">
          <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Repeat your password" required>
          <button type="button" class="pw-toggle">👁</button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Create Account</button>
    </form>

    <p class="mt-2 text-center" style="font-size:13px;">
      Already have an account? <a href="login.php">Sign in</a>
    </p>
  </div>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>
