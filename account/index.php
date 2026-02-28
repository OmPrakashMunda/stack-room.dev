<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>StackRoom — My Account</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: { accent: '#6366f1' },
          fontFamily: { sans: ['Inter', 'sans-serif'] },
          borderRadius: {
            none: '0px', sm: '0px', DEFAULT: '0px',
            md: '0px', lg: '0px', xl: '0px',
            '2xl': '0px', '3xl': '0px', full: '0px',
          }
        }
      }
    }
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
  <style>
    * { border-radius: 0 !important; box-sizing: border-box; }
    html, body { height: 100%; overflow: hidden; background: #0a0a0a; color: #e5e5e5; }

    input, textarea {
      background: #0a0a0a !important;
      border: 1px solid rgba(255,255,255,0.08) !important;
      color: #e5e5e5 !important;
      outline: none !important;
      transition: border-color 0.2s;
      width: 100%;
    }
    input:focus, textarea:focus { border-color: #6366f1 !important; }
    input::placeholder, textarea::placeholder { color: #3a3a3a !important; }
    input:disabled, textarea:disabled {
      opacity: 0.4 !important;
      cursor: not-allowed !important;
    }

    ::-webkit-scrollbar { width: 3px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: #222; }

    .nav-link {
      color: #555;
      border-left: 2px solid transparent;
      transition: all 0.15s;
    }
    .nav-link:hover { color: #999; background: rgba(255,255,255,0.02); }
    .nav-link.active { color: #e5e5e5; border-left-color: #6366f1; background: rgba(99,102,241,0.06); }

    .spinner {
      border: 2px solid rgba(255,255,255,0.1);
      border-top-color: #6366f1;
      width: 14px; height: 14px;
      animation: spin 0.7s linear infinite;
      display: inline-block; vertical-align: middle;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    @keyframes shake {
      0%,100% { transform: translateX(0); }
      20%,60%  { transform: translateX(-5px); }
      40%,80%  { transform: translateX(5px); }
    }
    .shake { animation: shake 0.35s ease; }

    /* Avatar upload hover */
    #avatar-wrapper:hover #avatar-overlay { opacity: 1; }
    #avatar-overlay { transition: opacity 0.2s; }

    /* Toast */
    #toast {
      transition: all 0.3s ease;
      transform: translateY(20px);
      opacity: 0;
    }
    #toast.show {
      transform: translateY(0);
      opacity: 1;
    }

    .section { display: none; }
    .section.active { display: block; }

    /* Danger zone */
    .danger-btn {
      border: 1px solid rgba(239,68,68,0.3);
      color: #ef4444;
      transition: all 0.2s;
    }
    .danger-btn:hover {
      background: rgba(239,68,68,0.08);
      border-color: rgba(239,68,68,0.6);
    }
  </style>
</head>
<body class="font-sans antialiased">

<div class="flex h-screen w-screen overflow-hidden">

  <!-- ═══════════════════════════════════
       LEFT SIDEBAR
  ════════════════════════════════════ -->
  <div class="flex flex-col w-64 flex-shrink-0 border-r border-white/5 bg-[#0d0d0d]">

    <!-- Logo -->
    <div class="flex items-center gap-2 px-4 py-4 border-b border-white/5">
      <a href="/lobby/" class="flex items-center gap-2">
        <div class="w-6 h-6 bg-accent flex items-center justify-center">
          <svg width="13" height="13" viewBox="0 0 16 16" fill="none">
            <rect x="1" y="1" width="6" height="6" fill="white" opacity="0.9"/>
            <rect x="9" y="1" width="6" height="6" fill="white" opacity="0.5"/>
            <rect x="1" y="9" width="6" height="6" fill="white" opacity="0.5"/>
            <rect x="9" y="9" width="6" height="6" fill="white" opacity="0.9"/>
          </svg>
        </div>
        <span class="text-sm font-semibold text-white">stack-room<span class="text-accent">.dev</span></span>
      </a>
    </div>

    <!-- Avatar + name -->
    <div class="flex flex-col items-center px-4 py-8 border-b border-white/5">
      <div id="avatar-wrapper" class="relative w-20 h-20 cursor-pointer mb-3" onclick="$('#avatar-input').click()">
        <img id="sidebar-avatar" src="" alt=""
             class="w-20 h-20 object-cover border border-white/10"/>
        <div id="avatar-overlay"
             class="absolute inset-0 bg-black/60 flex flex-col items-center justify-center opacity-0">
          <svg class="w-5 h-5 text-white mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
              d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
          </svg>
          <span class="text-white text-[10px]">Change</span>
        </div>
        <!-- Upload spinner overlay -->
        <div id="avatar-uploading" class="hidden absolute inset-0 bg-black/70 flex items-center justify-center">
          <div class="spinner"></div>
        </div>
      </div>
      <input type="file" id="avatar-input" accept="image/jpeg,image/png,image/webp" class="hidden"/>
      <p id="sidebar-name" class="text-sm font-semibold text-white text-center"></p>
      <p id="sidebar-email" class="text-xs text-gray-600 text-center mt-0.5 truncate w-full px-2 text-center"></p>
      <div class="flex items-center gap-1.5 mt-2">
        <div class="w-1.5 h-1.5 bg-green-500"></div>
        <span class="text-xs text-gray-600">Active</span>
      </div>
    </div>

    <!-- Nav -->
    <nav class="flex-1 py-3">
      <button class="nav-link active w-full text-left px-4 py-2.5 text-sm flex items-center gap-3"
              data-section="profile">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
        </svg>
        Profile
      </button>
      <button class="nav-link w-full text-left px-4 py-2.5 text-sm flex items-center gap-3"
              data-section="account">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
        </svg>
        Account
      </button>
      <button class="nav-link w-full text-left px-4 py-2.5 text-sm flex items-center gap-3"
              data-section="stats">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
            d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
        </svg>
        Stats
      </button>
      <button class="nav-link w-full text-left px-4 py-2.5 text-sm flex items-center gap-3"
              data-section="danger">
        <svg class="w-4 h-4 text-red-500/60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
        </svg>
        <span class="text-red-500/60">Danger Zone</span>
      </button>
    </nav>

    <!-- Back to lobby -->
    <div class="px-4 py-4 border-t border-white/5">
      <a href="/lobby/"
         class="flex items-center gap-2 text-xs text-gray-600 hover:text-gray-400 transition-colors">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to Lobby
      </a>
    </div>

  </div>

  <!-- ═══════════════════════════════════
       MAIN CONTENT
  ════════════════════════════════════ -->
  <div class="flex-1 flex flex-col overflow-hidden">

    <!-- Top bar -->
    <div class="flex items-center justify-between px-8 py-4 border-b border-white/5">
      <div>
        <h1 id="section-title" class="text-base font-semibold text-white">Profile</h1>
        <p id="section-subtitle" class="text-xs text-gray-600 mt-0.5">Manage your public profile information</p>
      </div>
    </div>

    <!-- Scrollable content -->
    <div class="flex-1 overflow-y-auto px-8 py-8">
      <div class="max-w-lg">

        <!-- ── PROFILE SECTION ── -->
        <div id="section-profile" class="section active space-y-6">

          <!-- Display Name -->
          <div>
            <label class="text-xs text-gray-500 block mb-1.5">
              Display Name <span class="text-red-500">*</span>
            </label>
            <input id="profile-name" type="text" placeholder="Your name"
                   class="px-4 py-2.5 text-sm" maxlength="100"/>
            <p id="profile-name-error" class="text-xs text-red-400 mt-1.5 hidden"></p>
          </div>

          <!-- About -->
          <div>
            <label class="text-xs text-gray-500 block mb-1.5">
              About
              <span class="text-gray-700 ml-1">— optional</span>
            </label>
            <textarea id="profile-about" rows="4" placeholder="Tell your team a bit about yourself..."
                      class="px-4 py-2.5 text-sm resize-none" maxlength="300"></textarea>
            <div class="flex justify-end mt-1">
              <span id="about-count" class="text-xs text-gray-700">0 / 300</span>
            </div>
          </div>

          <!-- Website / Portfolio -->
          <div>
            <label class="text-xs text-gray-500 block mb-1.5">
              Website / Portfolio
              <span class="text-gray-700 ml-1">— optional</span>
            </label>
            <input id="profile-website" type="url" placeholder="https://yoursite.com"
                   class="px-4 py-2.5 text-sm"/>
            <p id="profile-website-error" class="text-xs text-red-400 mt-1.5 hidden"></p>
          </div>

          <!-- GitHub -->
          <div>
            <label class="text-xs text-gray-500 block mb-1.5">
              GitHub Username
              <span class="text-gray-700 ml-1">— optional</span>
            </label>
            <div class="flex">
              <span class="px-3 py-2.5 text-sm text-gray-600 border border-r-0 border-white/8 bg-white/3 flex-shrink-0">
                github.com/
              </span>
              <input id="profile-github" type="text" placeholder="yourusername"
                     class="flex-1 px-4 py-2.5 text-sm" style="border-left: none !important;"/>
            </div>
          </div>

          <!-- Save -->
          <button id="save-profile-btn"
            class="px-6 py-2.5 bg-accent hover:bg-indigo-500 text-white text-sm font-medium transition-colors flex items-center gap-2">
            Save Changes
          </button>

        </div>

        <!-- ── ACCOUNT SECTION ── -->
        <div id="section-account" class="section space-y-6">

          <!-- Email (readonly) -->
          <div>
            <label class="text-xs text-gray-500 block mb-1.5">Email Address</label>
            <input id="account-email" type="email" disabled
                   class="px-4 py-2.5 text-sm"/>
            <p class="text-xs text-gray-700 mt-1.5">
              Your email is managed by Google and cannot be changed here.
            </p>
          </div>

          <!-- Google account -->
          <div>
            <label class="text-xs text-gray-500 block mb-1.5">Connected Account</label>
            <div class="flex items-center gap-3 px-4 py-3 border border-white/8 bg-white/2">
              <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none">
                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
              </svg>
              <div class="flex-1">
                <p class="text-sm text-white" id="account-google-name"></p>
                <p class="text-xs text-gray-600">Signed in with Google OAuth</p>
              </div>
              <span class="text-xs text-green-500 border border-green-500/30 px-2 py-0.5">Connected</span>
            </div>
          </div>

          <!-- Member since -->
          <div>
            <label class="text-xs text-gray-500 block mb-1.5">Member Since</label>
            <div class="px-4 py-2.5 border border-white/8 bg-white/2">
              <p id="account-since" class="text-sm text-gray-400"></p>
            </div>
          </div>

          <!-- Last login -->
          <div>
            <label class="text-xs text-gray-500 block mb-1.5">Last Login</label>
            <div class="px-4 py-2.5 border border-white/8 bg-white/2">
              <p id="account-last-login" class="text-sm text-gray-400"></p>
            </div>
          </div>

        </div>

        <!-- ── STATS SECTION ── -->
        <div id="section-stats" class="section space-y-4">

          <div class="grid grid-cols-2 gap-4">
            <div class="border border-white/8 p-5">
              <p class="text-xs text-gray-600 uppercase tracking-widest mb-2">Rooms Joined</p>
              <p id="stat-rooms" class="text-3xl font-bold text-white">—</p>
            </div>
            <div class="border border-white/8 p-5">
              <p class="text-xs text-gray-600 uppercase tracking-widest mb-2">Rooms Created</p>
              <p id="stat-created" class="text-3xl font-bold text-white">—</p>
            </div>
            <div class="border border-white/8 p-5">
              <p class="text-xs text-gray-600 uppercase tracking-widest mb-2">Messages Sent</p>
              <p id="stat-messages" class="text-3xl font-bold text-white">—</p>
            </div>
            <div class="border border-white/8 p-5">
              <p class="text-xs text-gray-600 uppercase tracking-widest mb-2">Code Snippets</p>
              <p id="stat-snippets" class="text-3xl font-bold text-white">—</p>
            </div>
          </div>

          <div class="border border-white/8 p-5">
            <p class="text-xs text-gray-600 uppercase tracking-widest mb-2">AI Queries</p>
            <p id="stat-ai" class="text-3xl font-bold text-white">—</p>
            <p class="text-xs text-gray-700 mt-1">Total @ai and private AI messages sent</p>
          </div>

        </div>

        <!-- ── DANGER ZONE ── -->
        <div id="section-danger" class="section space-y-4">

          <div class="border border-red-500/10 p-6">
            <h3 class="text-sm font-semibold text-red-400 mb-1">Leave All Rooms</h3>
            <p class="text-xs text-gray-600 mb-4 leading-relaxed">
              You will be removed from all rooms you are a member of (not admin). This cannot be undone.
            </p>
            <button id="leave-all-btn" class="danger-btn px-4 py-2 text-sm">
              Leave All Rooms
            </button>
          </div>

          <div class="border border-red-500/10 p-6">
            <h3 class="text-sm font-semibold text-red-400 mb-1">Delete Account</h3>
            <p class="text-xs text-gray-600 mb-4 leading-relaxed">
              Permanently delete your account and all data associated with it.
              Rooms you created will also be deleted. This action is irreversible.
            </p>
            <button id="delete-account-btn" class="danger-btn px-4 py-2 text-sm">
              Delete My Account
            </button>
          </div>

        </div>

      </div>
    </div>

    <!-- Bottom status -->
    <div class="px-8 py-2.5 border-t border-white/5 flex items-center justify-between">
      <p class="text-xs text-gray-700">stack-room.dev / account</p>
      <p id="status-msg" class="text-xs text-gray-600"></p>
    </div>

  </div>
</div>

<!-- TOAST -->
<div id="toast"
     class="fixed bottom-6 right-6 px-4 py-3 border text-sm flex items-center gap-3 z-50 pointer-events-none"
     style="background: #111;">
  <span id="toast-icon"></span>
  <span id="toast-msg"></span>
</div>

<!-- CONFIRM MODAL -->
<div id="confirm-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center px-6"
     style="backdrop-filter: blur(6px); background: rgba(0,0,0,0.75);">
  <div class="w-full max-w-sm bg-[#111] border border-white/10 p-6">
    <h3 id="confirm-title" class="text-sm font-semibold text-white mb-2"></h3>
    <p id="confirm-msg" class="text-xs text-gray-500 mb-6 leading-relaxed"></p>
    <div class="flex gap-3">
      <button id="confirm-yes"
        class="flex-1 py-2.5 text-sm font-medium transition-colors danger-btn">
        Confirm
      </button>
      <button id="confirm-no"
        class="flex-1 py-2.5 border border-white/10 hover:border-white/20 text-gray-400 hover:text-white text-sm transition-colors">
        Cancel
      </button>
    </div>
  </div>
</div>

<script>
$(document).ready(function () {

  let currentUser = null;

  const sectionMeta = {
    profile: { title: 'Profile', subtitle: 'Manage your public profile information' },
    account: { title: 'Account', subtitle: 'Your account details and connected services' },
    stats:   { title: 'Stats',   subtitle: 'Your activity across all rooms' },
    danger:  { title: 'Danger Zone', subtitle: 'Irreversible actions — proceed carefully' },
  };

  // ── Auth ───────────────────────────────────
  $.ajax({
    url: '/api/auth/me/',
    method: 'GET',
    xhrFields: { withCredentials: true },
    success: function (user) {
      currentUser = user;
      populateUser(user);
      loadStats();
    },
    error: function () {
      window.location.href = '/auth/google/';
    }
  });

  function populateUser(user) {
    $('#sidebar-avatar').attr('src', user.avatar_url || '');
    $('#sidebar-name').text(user.name);
    $('#sidebar-email').text(user.email);

    // Profile section
    $('#profile-name').val(user.name);
    $('#profile-about').val(user.about || '');
    $('#profile-website').val(user.website || '');
    $('#profile-github').val(user.github_username || '');
    $('#about-count').text(`${(user.about || '').length} / 300`);

    // Account section
    $('#account-email').val(user.email);
    $('#account-google-name').text(user.name);
    $('#account-since').text(formatDate(user.created_at));
    $('#account-last-login').text(user.last_login ? formatDate(user.last_login) : 'Just now');
  }

  // ── Nav ────────────────────────────────────
  $('.nav-link').on('click', function () {
    const section = $(this).data('section');
    $('.nav-link').removeClass('active');
    $(this).addClass('active');
    $('.section').removeClass('active');
    $(`#section-${section}`).addClass('active');
    $('#section-title').text(sectionMeta[section].title);
    $('#section-subtitle').text(sectionMeta[section].subtitle);
  });

  // ── About counter ──────────────────────────
  $('#profile-about').on('input', function () {
    const len = $(this).val().length;
    $('#about-count').text(`${len} / 300`);
    $('#about-count').toggleClass('text-yellow-600', len > 250)
                     .toggleClass('text-gray-700', len <= 250);
  });

  // ── Save Profile ───────────────────────────
  $('#save-profile-btn').on('click', function () {
    const name    = $('#profile-name').val().trim();
    const about   = $('#profile-about').val().trim();
    const website = $('#profile-website').val().trim();
    const github  = $('#profile-github').val().trim();

    $('#profile-name-error, #profile-website-error').addClass('hidden');

    let valid = true;
    if (!name) {
      showFieldError('#profile-name', '#profile-name-error', 'Name is required.');
      valid = false;
    }
    if (website && !/^https?:\/\/.+/.test(website)) {
      showFieldError('#profile-website', '#profile-website-error', 'Enter a valid URL.');
      valid = false;
    }
    if (!valid) return;

    setLoading('#save-profile-btn', true, 'Saving...');

    $.ajax({
      url: '/api/account/update/',
      method: 'POST',
      contentType: 'application/json',
      data: JSON.stringify({ name, about, website, github_username: github }),
      xhrFields: { withCredentials: true },
      success: function (res) {
        setLoading('#save-profile-btn', false, 'Save Changes');
        $('#sidebar-name').text(name);
        showToast('success', 'Profile updated successfully.');
        setStatus('Saved');
      },
      error: function (xhr) {
        setLoading('#save-profile-btn', false, 'Save Changes');
        const msg = xhr.responseJSON?.error || 'Failed to save.';
        showToast('error', msg);
      }
    });
  });

  // ── Avatar Upload ──────────────────────────
  $('#avatar-input').on('change', function () {
    const file = this.files[0];
    if (!file) return;

    const maxSize = 2 * 1024 * 1024; // 2MB
    if (file.size > maxSize) {
      showToast('error', 'Image must be under 2MB.');
      return;
    }

    const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!validTypes.includes(file.type)) {
      showToast('error', 'Only JPG, PNG, or WEBP allowed.');
      return;
    }

    // Preview immediately
    const reader = new FileReader();
    reader.onload = function (e) {
      $('#sidebar-avatar').attr('src', e.target.result);
    };
    reader.readAsDataURL(file);

    // Upload
    $('#avatar-uploading').removeClass('hidden').addClass('flex');

    const formData = new FormData();
    formData.append('avatar', file);

    $.ajax({
      url: '/api/account/avatar/',
      method: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      xhrFields: { withCredentials: true },
      success: function (res) {
        $('#avatar-uploading').addClass('hidden').removeClass('flex');
        $('#sidebar-avatar').attr('src', res.avatar_url);
        showToast('success', 'Profile picture updated.');
      },
      error: function (xhr) {
        $('#avatar-uploading').addClass('hidden').removeClass('flex');
        const msg = xhr.responseJSON?.error || 'Upload failed.';
        showToast('error', msg);
      }
    });
  });

  // ── Load Stats ─────────────────────────────
  function loadStats() {
    $.ajax({
      url: '/api/account/stats/',
      method: 'GET',
      xhrFields: { withCredentials: true },
      success: function (s) {
        $('#stat-rooms').text(s.rooms_joined ?? 0);
        $('#stat-created').text(s.rooms_created ?? 0);
        $('#stat-messages').text(s.messages_sent ?? 0);
        $('#stat-snippets').text(s.code_snippets ?? 0);
        $('#stat-ai').text(s.ai_queries ?? 0);
      }
    });
  }

  // ── Danger: Leave All ─────────────────────
  $('#leave-all-btn').on('click', function () {
    showConfirm(
      'Leave All Rooms?',
      'You will be removed from all rooms where you are a member (not admin). This cannot be undone.',
      function () {
        $.ajax({
          url: '/api/account/leave-all/',
          method: 'POST',
          xhrFields: { withCredentials: true },
          success: function () {
            showToast('success', 'Left all member rooms.');
          },
          error: function () {
            showToast('error', 'Something went wrong.');
          }
        });
      }
    );
  });

  // ── Danger: Delete Account ─────────────────
  $('#delete-account-btn').on('click', function () {
    showConfirm(
      'Delete Your Account?',
      'This will permanently delete your account, all your rooms, and all your messages. This is irreversible.',
      function () {
        $.ajax({
          url: '/api/account/delete/',
          method: 'POST',
          xhrFields: { withCredentials: true },
          success: function () {
            window.location.href = '/auth/logout/';
          },
          error: function () {
            showToast('error', 'Something went wrong.');
          }
        });
      }
    );
  });

  // ── Confirm Modal ──────────────────────────
  function showConfirm(title, msg, onConfirm) {
    $('#confirm-title').text(title);
    $('#confirm-msg').text(msg);
    $('#confirm-modal').removeClass('hidden').addClass('flex');
    $('#confirm-yes').off('click').on('click', function () {
      $('#confirm-modal').addClass('hidden').removeClass('flex');
      onConfirm();
    });
  }
  $('#confirm-no').on('click', function () {
    $('#confirm-modal').addClass('hidden').removeClass('flex');
  });

  // ── Toast ──────────────────────────────────
  function showToast(type, msg) {
    const isSuccess = type === 'success';
    const icon = isSuccess ? '✓' : '✕';
    const borderColor = isSuccess ? 'rgba(34,197,94,0.3)' : 'rgba(239,68,68,0.3)';
    const iconColor = isSuccess ? '#22c55e' : '#ef4444';

    $('#toast')
      .css('border-color', borderColor)
      .find('#toast-icon').css('color', iconColor).text(icon).end()
      .find('#toast-msg').text(msg).end()
      .addClass('show');

    setTimeout(() => $('#toast').removeClass('show'), 3500);
  }

  // ── Helpers ────────────────────────────────
  function showFieldError(inputSel, errorSel, msg) {
    $(errorSel).text(msg).removeClass('hidden');
    $(inputSel).addClass('shake');
    setTimeout(() => $(inputSel).removeClass('shake'), 400);
  }

  function setLoading(btn, loading, label) {
    if (loading) {
      $(btn).prop('disabled', true)
            .html(`<span class="spinner"></span>&nbsp;${label}`)
            .addClass('opacity-60 cursor-not-allowed');
    } else {
      $(btn).prop('disabled', false)
            .html(label)
            .removeClass('opacity-60 cursor-not-allowed');
    }
  }

  function setStatus(msg) {
    $('#status-msg').text(msg);
    setTimeout(() => $('#status-msg').text(''), 4000);
  }

  function formatDate(dateStr) {
    if (!dateStr) return '—';
    return new Date(dateStr).toLocaleDateString('en-IN', {
      year: 'numeric', month: 'long', day: 'numeric',
      hour: '2-digit', minute: '2-digit'
    });
  }

});
</script>
</body>
</html>
