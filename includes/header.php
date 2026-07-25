<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GreenLeaf - Smart Plant Care</title>
    <meta name="description" content="GreenLeaf helps you track, monitor and take care of your plants with rich metrics, schedules, alerts, and trackers.">
    <!-- Font Awesome (for icons) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Main Stylesheet -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/style.css'); ?>">
</head>
<body>

    <!-- Header & Navigation Bar -->
    <nav class="navbar" id="navbar">
        <a href="index.php" class="nav-logo" id="nav-logo-link">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M17,8C8,10 5.9,16.17 3.82,21.34L5.71,22L6.66,19.7C12,19.7 18,17.2 21,12C21,9 20,8.25 17,8M15,11C11.5,12 8,15 7,16C7,16 9.5,13.5 13.5,12.5C14.5,12.25 15,11.5 15,11Z"/>
            </svg>
            GreenLeaf
        </a>
        
        <ul class="nav-menu" id="nav-menu-list">
            <li class="nav-item"><a href="index.php" id="nav-home">Home</a></li>
            <li class="nav-item"><a href="plant-library.php" id="nav-library"><i class="fa-solid fa-book-open" style="margin-right: 4px;"></i> Plant Library</a></li>
            <li class="nav-item"><a href="water-reminder.php" id="nav-reminder"><i class="fa-solid fa-droplet" style="margin-right: 4px;"></i> Water Reminder</a></li>
            <li class="nav-item"><a href="my-plants.php" id="nav-myplants"><i class="fa-solid fa-seedling" style="margin-right: 4px;"></i> My Plants</a></li>
            <li class="nav-item"><a href="plant-health.php" id="nav-health"><i class="fa-solid fa-heart-pulse" style="margin-right: 4px;"></i> Plant Health</a></li>
            <li class="nav-item"><a href="plant-calendar.php" id="nav-calendar"><i class="fa-solid fa-calendar-days" style="margin-right: 4px;"></i> Plant Calendar</a></li>
            <li class="nav-item"><a href="growth-tracker.php" id="nav-tracker"><i class="fa-solid fa-chart-line" style="margin-right: 4px;"></i> Growth Tracker</a></li>
            <li class="nav-item"><a href="admin.php" class="profile-nav-item" id="nav-admin" style="background: #4A5D52; color: #FFF5E7;"><i class="fa-solid fa-sliders"></i> Admin Panel</a></li>
        </ul>

        <div class="menu-toggle" id="menu-toggle-btn" aria-label="Toggle navigation menu">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </nav>

