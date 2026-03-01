// public/login.js

// Adjust this if your backend endpoints are elsewhere:
const API_BASE = '../backend';

const globalMsg = document.getElementById('globalMsg');
const loginForm = document.getElementById('loginForm');
const registerForm = document.getElementById('registerForm');

function showMessage(text, type = 'success') {
  globalMsg.className = `msg ${type}`;
  globalMsg.textContent = text;
  globalMsg.style.display = 'block';
}

function clearMessage() {
  globalMsg.className = 'msg';
  globalMsg.textContent = '';
  globalMsg.style.display = 'none';
}

async function postJSON(url, data) {
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    // IMPORTANT: backend should read JSON body
    body: JSON.stringify(data)
  });

  // In case PHP prints warnings/notices, try to still parse safely:
  const text = await res.text();
  let json;
  try {
    json = JSON.parse(text);
  } catch (e) {
    throw new Error(`Server did not return valid JSON. Response was:\n${text}`);
  }

  if (!res.ok) {
    // If server uses HTTP error codes
    const msg = json?.message || json?.error || 'Request failed.';
    throw new Error(msg);
  }
  return json;
}

// -------------------------
// Registration
// -------------------------
registerForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  clearMessage();

  const username = document.getElementById('regUsername').value.trim();
  const password = document.getElementById('regPassword').value;
  const password2 = document.getElementById('regPassword2').value;

  if (!username || !password) {
    showMessage('Please fill out all registration fields.', 'error');
    return;
  }
  if (password !== password2) {
    showMessage('Passwords do not match.', 'error');
    return;
  }

  try {
    // Expected backend JSON responses examples:
    // Success: { "success": true, "message": "Registration successful" }
    // Failure: { "success": false, "message": "Username already exists" }
    const data = await postJSON(`${API_BASE}/register.php`, { username, password });

    if (data.success) {
      showMessage('Registration successful. You can now log in.', 'success');
      registerForm.reset();
      // Optional: auto-fill login username
      document.getElementById('loginUsername').value = username;
      document.getElementById('loginPassword').focus();
    } else {
      showMessage(data.message || 'Registration failed.', 'error');
    }
  } catch (err) {
    showMessage(err.message || 'Registration error.', 'error');
  }
});

// -------------------------
// Login
// -------------------------
loginForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  clearMessage();

  const username = document.getElementById('loginUsername').value.trim();
  const password = document.getElementById('loginPassword').value;

  if (!username || !password) {
    showMessage('Please enter your username and password.', 'error');
    return;
  }

  try {
    // Expected backend JSON responses examples:
    // Success: { "success": true, "message": "Login successful", "username": "bob" }
    // Failure: { "success": false, "message": "Invalid credentials" }
    const data = await postJSON(`${API_BASE}/login.php`, { username, password });

    if (data.success) {
      const nameToStore = data.username || username;

      // Store username so welcome page can personalize message
      localStorage.setItem('auth_username', nameToStore);

      // If later you add JWT/session tokens, store it too:
      if (data.token) localStorage.setItem('auth_token', data.token);

      // Redirect
      window.location.href = 'welcome.html';
    } else {
      showMessage(data.message || 'Login failed.', 'error');
    }
  } catch (err) {
    showMessage(err.message || 'Login error.', 'error');
  }
});