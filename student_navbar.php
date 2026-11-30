<nav class="navbar navbar-expand-lg navbar-dark shadow-sm custom-navbar" style="background-color: #0f172a;">
    <div class="container-fluid px-3 px-md-4">
        <!-- Sidebar Toggle for Mobile -->
        <button class="btn btn-outline-light btn-sm me-2 d-lg-none" id="mobileSidebarToggle" type="button" aria-label="Toggle Sidebar">
            <i class="bi bi-list fs-5"></i>
        </button>

        <!-- Logo and System Title -->
        <a class="navbar-brand d-flex align-items-center fw-bold" href="dashboard.php">
            <img src="../images/logo.png?v=<?php echo time(); ?>" alt="Logo" class="img-fluid rounded me-2 navbar-logo" style="width: 38px; height: 38px; object-fit: contain;">
            <span class="system-title d-none d-sm-inline">Smart Academic Timetable</span>
            <span class="system-title d-inline d-sm-none">Timetable</span>
        </a>

        <!-- Mobile Toggle Button for Navbar items -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#studentNavbarContent" aria-controls="studentNavbarContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Right Side User & Controls -->
        <div class="collapse navbar-collapse" id="studentNavbarContent">
            <div class="ms-auto d-flex align-items-center gap-2 mt-2 mt-lg-0">
                <!-- Dark Mode Toggle Button -->
                <button id="themeToggleBtn" class="btn btn-sm btn-outline-light theme-toggle-btn" type="button">
                    🌙 Dark Mode
                </button>

                <!-- Profile Link Button -->
                <a href="profile.php" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-person-badge me-1"></i> Profile
                </a>

                <!-- User Profile Pill -->
                <div class="user-pill d-flex align-items-center text-white px-2 py-1 rounded border border-secondary border-opacity-25 bg-dark bg-opacity-25">
                    <i class="bi bi-person-circle me-1 text-info"></i>
                    <span class="small fw-semibold"><?php echo htmlspecialchars($_SESSION['student_name'] ?? 'Student'); ?></span>
                    <span class="badge bg-info text-dark ms-2 small">Student</span>
                </div>

                <!-- Logout Button -->
                <a href="logout.php" class="btn btn-danger btn-sm fw-semibold">
                    <i class="bi bi-box-arrow-right me-1"></i> Logout
                </a>
            </div>
        </div>
    </div>
</nav>
