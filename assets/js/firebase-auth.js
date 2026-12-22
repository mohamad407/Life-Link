/* Firebase email and Google sign-in. The server verifies the token and starts the PHP session. */
import { initializeApp } from 'https://www.gstatic.com/firebasejs/13.4.0/firebase-app.js';
import {
  initializeAuth, inMemoryPersistence, browserPopupRedirectResolver, GoogleAuthProvider,
  signInWithPopup, signInWithEmailAndPassword, createUserWithEmailAndPassword,
  sendEmailVerification, sendPasswordResetEmail, updateProfile, signOut
} from 'https://www.gstatic.com/firebasejs/13.4.0/firebase-auth.js';

const $ = (id) => document.getElementById(id);
const config = { ...$('fbConfig').dataset };
const msg = $('authMsg');

function say(type, text) {
  msg.className = 'alert alert-' + type;
  msg.textContent = text;
  msg.hidden = false;
}

const friendly = {
  'auth/invalid-credential': 'Email or password is incorrect.',
  'auth/email-already-in-use': 'This email already has an account. Log in instead.',
  'auth/invalid-email': 'Enter a valid email address.',
  'auth/weak-password': 'Choose a stronger password.',
  'auth/password-does-not-meet-requirements': 'Choose a stronger password.',
  'auth/too-many-requests': 'Too many attempts. Please wait a few minutes.',
  'auth/popup-closed-by-user': 'The Google window was closed before sign-in finished.',
  'auth/popup-blocked': 'Allow pop-ups for this site, then try again.',
  'auth/unauthorized-domain': 'This domain is not authorised in the Firebase console.',
  'auth/operation-not-allowed': 'This sign-in method is not enabled in the Firebase console.'
};

if (!config.apiKey || !config.projectId) {
  say('error', 'Sign-in is not set up yet. Add the Firebase values to config/.env.');
  document.querySelectorAll('button').forEach((b) => { if (b.closest('.auth-card, #reauthForm')) b.disabled = true; });
  throw new Error('Firebase not configured');
}

const auth = initializeAuth(initializeApp(config), {
  persistence: inMemoryPersistence,           // the PHP session is the only session
  popupRedirectResolver: browserPopupRedirectResolver
});
const reauth = $('reauthForm');

async function startSession(user) {
  const body = new URLSearchParams({ id_token: await user.getIdToken(true) });
  if (reauth) body.set('purpose', 'reauth');
  const res = await fetch('api/firebase_session.php', {
    method: 'POST',
    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content },
    body
  });
  const data = await res.json();
  if (!res.ok) throw new Error(data.error);
  window.location.assign(data.redirect);
}

// Disables every button while one sign-in attempt is running
async function run(task) {
  const buttons = document.querySelectorAll('.auth-card button, #reauthForm button');
  buttons.forEach((b) => { b.disabled = true; });
  msg.hidden = true;
  try {
    await task();
  } catch (err) {
    say('error', friendly[err.code] || (err.code ? 'Sign-in failed. Please try again.' : err.message));
  } finally {
    buttons.forEach((b) => { b.disabled = false; });
  }
}

$('googleBtn')?.addEventListener('click', () => run(async () => {
  const result = await signInWithPopup(auth, new GoogleAuthProvider());
  await startSession(result.user);
}));

async function loginWithEmail(email, password) {
  const { user } = await signInWithEmailAndPassword(auth, email, password);
  if (!user.emailVerified) {
    await sendEmailVerification(user);
    await signOut(auth);
    say('info', 'Check your inbox and open the verification link, then log in.');
    return;
  }
  await startSession(user);
}

$('loginForm')?.addEventListener('submit', (event) => {
  event.preventDefault();
  run(() => loginWithEmail($('email').value.trim(), $('password').value));
});

reauth?.addEventListener('submit', (event) => {
  event.preventDefault();
  run(() => loginWithEmail(reauth.dataset.email, $('pw').value));
});

$('registerForm')?.addEventListener('submit', (event) => {
  event.preventDefault();
  run(async () => {
    const name = $('name').value.trim();
    const password = $('password').value;
    if (name.length < 3) throw new Error('Enter your full name (at least 3 characters).');
    if (password.length < 8 || !/[A-Za-z]/.test(password) || !/\d/.test(password)) {
      throw new Error('Use at least 8 characters, with a letter and a number.');
    }
    if (password !== $('confirm').value) throw new Error('Passwords do not match.');
    const { user } = await createUserWithEmailAndPassword(auth, $('email').value.trim(), password);
    await updateProfile(user, { displayName: name });
    await sendEmailVerification(user);
    await signOut(auth);
    event.target.reset();
    say('success', 'Account created. Open the link we emailed you, then log in.');
  });
});

$('resetBtn')?.addEventListener('click', () => run(async () => {
  const email = $('email').value.trim();
  if (!email) throw new Error('Type your email first, then press the reset link.');
  await sendPasswordResetEmail(auth, email);
  say('success', 'If that email has an account, a reset link is on its way.');
}));
