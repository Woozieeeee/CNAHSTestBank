<?php

// Determine login state based on session user_id
$isLoggedIn = isset($_SESSION['user_id']);
?>
<!-- Header -->
<header class="header">
    <nav class="navbar px-4">
        <div class="container-fluid">
            <a href="/NewFolder/" class="navbar-brand text-white fw-semibold">TestBank</a>
            <div class="d-flex gap-4">
                <!-- Only show notification bell if logged in -->
                <?php if ($isLoggedIn): ?>
                <button class="btn btn-link text-white p-0 position-relative">
                    <i class="fas fa-bell"></i>
                    <!-- Notification count badge -->
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                        9+
                    </span>
                </button>
                <?php endif; ?>
                

                <!-- Theme toggle button - always visible -->
                <div class="theme-toggle" @click="theme = theme === 'dark' ? 'light' : 'dark'; localStorage.setItem('theme', theme)" :data-theme="theme">
                    <i class="fas fa-moon"></i>
                    <div class="theme-toggle-ball"></div>
                    <i class="fas fa-sun"></i>
                </div>
            </div>
        </div>
    </nav>
</header>