// SkillAcademy – Milestone 1 JavaScript

// ── Toast ─────────────────────────────────────────────────
function showToast(msg, type = 'info') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }
  const t = document.createElement('div');
  t.className = 'toast ' + type;
  t.textContent = msg;
  container.appendChild(t);
  setTimeout(() => t.remove(), 3500);
}

// ── Password Toggle ───────────────────────────────────────
document.querySelectorAll('.pw-toggle').forEach(btn => {
  btn.addEventListener('click', () => {
    const input = btn.previousElementSibling;
    if (input.type === 'password') { input.type = 'text'; btn.textContent = '🙈'; }
    else                           { input.type = 'password'; btn.textContent = '👁'; }
  });
});

// ── Login Form ────────────────────────────────────────────
const loginForm = document.getElementById('login-form');
if (loginForm) {
  loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = loginForm.querySelector('button[type=submit]');
    btn.disabled = true;
    btn.textContent = 'Signing in…';
    clearErrors(loginForm);

    const body = {
      email:    loginForm.email.value.trim(),
      password: loginForm.password.value,
    };

    try {
      const res  = await fetch('api/auth/login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body)
      });
      const data = await res.json();
      if (res.ok) {
        showToast('Login successful!', 'success');
        window.location.href = data.redirect || 'dashboard.php';
      } else {
        showError(loginForm, data.error || 'Login failed.');
      }
    } catch {
      showError(loginForm, 'Network error. Please try again.');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Sign In';
    }
  });
}

// ── Register Form ─────────────────────────────────────────
const regForm = document.getElementById('register-form');
if (regForm) {
  regForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearErrors(regForm);

    const password = regForm.password.value;
    const confirm  = regForm.confirm_password.value;
    if (password !== confirm) {
      showError(regForm, 'Passwords do not match.'); return;
    }

    const btn = regForm.querySelector('button[type=submit]');
    btn.disabled = true;
    btn.textContent = 'Creating account…';

    const body = {
      name:     regForm.name.value.trim(),
      email:    regForm.email.value.trim(),
      password: password,
      role:     regForm.role.value,
    };

    try {
      const res  = await fetch('api/auth/register.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body)
      });
      const data = await res.json();
      if (res.ok) {
        showToast('Account created!', 'success');
        window.location.href = data.redirect || 'dashboard.php';
      } else {
        showError(regForm, data.error || 'Registration failed.');
      }
    } catch {
      showError(regForm, 'Network error. Please try again.');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Create Account';
    }
  });
}

// ── Course Search (courses.php) ───────────────────────────
const searchInput  = document.getElementById('search-input');
const levelFilter  = document.getElementById('level-filter');
const catFilter    = document.getElementById('cat-filter');
const coursesGrid  = document.getElementById('courses-grid');

if (coursesGrid) {
  const allCards = Array.from(coursesGrid.querySelectorAll('.course-card'));

  function filterCourses() {
    const q     = searchInput ? searchInput.value.toLowerCase() : '';
    const level = levelFilter ? levelFilter.value : '';
    const cat   = catFilter   ? catFilter.value   : '';

    allCards.forEach(card => {
      const title = card.dataset.title || '';
      const cardLevel = card.dataset.level || '';
      const cardCat   = card.dataset.cat   || '';
      const visible =
        (!q     || title.includes(q)) &&
        (!level || cardLevel === level) &&
        (!cat   || cardCat === cat);
      card.style.display = visible ? '' : 'none';
    });
  }

  if (searchInput) searchInput.addEventListener('input', filterCourses);
  if (levelFilter) levelFilter.addEventListener('change', filterCourses);
  if (catFilter)   catFilter.addEventListener('change', filterCourses);
}

// ── Enroll Button ─────────────────────────────────────────
async function enrollCourse(courseId) {
  const btn = document.getElementById('enroll-btn');
  if (btn) { btn.disabled = true; btn.textContent = 'Enrolling…'; }

  try {
    const res  = await fetch('api/courses/enroll.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ course_id: courseId })
    });
    const data = await res.json();
    if (res.ok) {
      showToast('Enrolled successfully!', 'success');
      setTimeout(() => window.location.href = 'dashboard.php', 1200);
    } else if (res.status === 401) {
      window.location.href = 'login.php?msg=login_required';
    } else {
      showToast(data.error || 'Enrollment failed.', 'error');
      if (btn) { btn.disabled = false; btn.textContent = 'Enroll Now'; }
    }
  } catch {
    showToast('Network error.', 'error');
    if (btn) { btn.disabled = false; btn.textContent = 'Enroll Now'; }
  }
}

// ── Logout ────────────────────────────────────────────────
document.querySelectorAll('.logout-btn').forEach(btn => {
  btn.addEventListener('click', (e) => {
    e.preventDefault();
    window.location.href = 'api/auth/logout.php';
  });
});

// ── Helpers ───────────────────────────────────────────────
function showError(form, msg) {
  let el = form.querySelector('.alert-danger');
  if (!el) {
    el = document.createElement('div');
    el.className = 'alert alert-danger';
    form.prepend(el);
  }
  el.textContent = msg;
}
function clearErrors(form) {
  form.querySelectorAll('.alert-danger').forEach(el => el.remove());
}
