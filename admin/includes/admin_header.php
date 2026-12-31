<?php
// admin/includes/admin_header.php
require_once 'admin_auth.php';
requireAdminLogin();

$current_page = basename($_SERVER['PHP_SELF']);
$admin = getCurrentAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Grand Hotel</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>🏨 Grand Hotel</h2>
                <p>Admin Panel</p>
            </div>
            
            <div class="admin-info">
                <div class="admin-avatar">👤</div>
                <div class="admin-details">
                    <strong><?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?></strong>
                    <span><?php echo htmlspecialchars($admin['role_name']); ?></span>
                </div>
            </div>
            
            <ul class="nav-menu">
                <li class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                    <a href="dashboard.php"><i class="fa fa-dashboard"></i> Dashboard</a>
                </li>
                
                <li class="nav-header">BOOKINGS</li>
                <li class="<?php echo $current_page == 'bookings.php' ? 'active' : ''; ?>">
                    <a href="bookings.php"><i class="fa fa-calendar"></i> All Bookings</a>
                </li>

                <li class="nav-header">FRONT DESK</li>
                <li class="<?php echo $current_page == 'checkin.php' ? 'active' : ''; ?>">
                    <a href="checkin.php"><i class="fa fa-sign-in"></i> Check-In (Online)</a>
                </li>
                <li class="<?php echo $current_page == 'walkin-checkin.php' ? 'active' : ''; ?>">
                    <a href="walkin-checkin.php"><i class="fa fa-user-plus"></i> Walk-in Check-In</a>
                </li>
                <li class="<?php echo $current_page == 'checkout.php' ? 'active' : ''; ?>">
                    <a href="checkout.php"><i class="fa fa-sign-out"></i> Check-Out</a>
                </li>
                
                <li class="nav-header">ROOMS</li>
                <li class="<?php echo $current_page == 'rooms.php' ? 'active' : ''; ?>">
                    <a href="rooms.php"><i class="fa fa-bed"></i> Room Status</a>
                </li>
                <li class="<?php echo $current_page == 'maintenance.php' ? 'active' : ''; ?>">
                    <a href="maintenance.php"><i class="fa fa-wrench"></i> Maintenance</a>
                </li>
                
                <li class="nav-header">GUESTS</li>
                <li class="<?php echo $current_page == 'guests.php' ? 'active' : ''; ?>">
                    <a href="guests.php"><i class="fa fa-users"></i> Guest List</a>
                </li>
                <li class="<?php echo $current_page == 'folio.php' ? 'active' : ''; ?>">
                    <a href="folio.php"><i class="fa fa-file-text"></i> Folio/Bills</a>
                </li>
                
                <li class="nav-header">REPORTS</li>
                <li class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                    <a href="reports.php"><i class="fa fa-bar-chart"></i> Daily Reports</a>
                </li>
                <li class="<?php echo $current_page == 'shift.php' ? 'active' : ''; ?>">
                    <a href="shift.php"><i class="fa fa-clock-o"></i> Shift Management</a>
                </li>
                
                <li class="nav-header">ACCOUNT</li>
                <li>
                    <a href="logout.php"><i class="fa fa-sign-out"></i> Logout</a>
                </li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="top-bar">
                <div class="page-title">
                    <h1><?php echo $page_title ?? 'Dashboard'; ?></h1>
                </div>
                <div class="top-bar-right">
                    <span class="date-display"><?php echo date('l, F d, Y'); ?></span>
                </div>
            </div>
            
            <div class="content-wrapper">