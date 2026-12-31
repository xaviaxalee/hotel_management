<?php
// public/includes/header.php
// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get current page filename
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- basic -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <!-- mobile metas -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="viewport" content="initial-scale=1, maximum-scale=1">
    <!-- site metas -->
    <title><?php echo isset($page_title) ? $page_title . ' - ' . $hotel_name : $hotel_name; ?></title>
    <meta name="keywords" content="<?php echo isset($meta_keywords) ? $meta_keywords : 'hotel, luxury, booking, accommodation, rooms'; ?>">
    <meta name="description" content="<?php echo isset($meta_description) ? $meta_description : 'Experience luxury and comfort at Grand Hotel. Book your stay online for best rates.'; ?>">
    <meta name="author" content="">
    <!-- bootstrap css -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <!-- style css -->
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Responsive-->
    <link rel="stylesheet" href="assets/css/responsive.css">
    <!-- fevicon -->
    <link rel="icon" href="assets/images/fevicon.png" type="image/gif" />
    <!-- Scrollbar Custom CSS -->
    <link rel="stylesheet" href="assets/css/jquery.mCustomScrollbar.min.css">
    <!-- Tweaks for older IEs-->
    <link rel="stylesheet" href="https://netdna.bootstrapcdn.com/font-awesome/4.0.3/css/font-awesome.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fancybox/2.1.5/jquery.fancybox.min.css" media="screen">
    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
    <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script><![endif]-->
</head>
<!-- body -->
<body class="main-layout <?php echo isset($body_class) ? $body_class : ''; ?>">
    <!-- loader  -->
    <div class="loader_bg">
        <div class="loader"><img src="assets/images/loading.gif" alt="#"/></div>
    </div>
    <!-- end loader -->
    
    <!-- header -->
    <header>
        <!-- header inner -->
        <div class="header">
            <div class="container">
                <div class="row">
                    <div class="col-xl-3 col-lg-3 col-md-3 col-sm-3 col logo_section">
                        <div class="full">
                            <div class="center-desk">
                                <div class="logo">
                                    <a href="index.php"><img src="assets/images/logo.png" alt="<?php echo $hotel_name; ?>" /></a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-9 col-lg-9 col-md-9 col-sm-9">
                        <nav class="navigation navbar navbar-expand-md navbar-dark ">
                            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarsExample04" aria-controls="navbarsExample04" aria-expanded="false" aria-label="Toggle navigation">
                                <span class="navbar-toggler-icon"></span>
                            </button>
                            <div class="collapse navbar-collapse" id="navbarsExample04">
                                <ul class="navbar-nav mr-auto">
                                    <li class="nav-item <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                                        <a class="nav-link" href="index.php">Home</a>
                                    </li>
                                    <li class="nav-item <?php echo $current_page == 'about.php' ? 'active' : ''; ?>">
                                        <a class="nav-link" href="about.php">About</a>
                                    </li>
                                    <li class="nav-item <?php echo in_array($current_page, ['rooms.php', 'room-detail.php']) ? 'active' : ''; ?>">
                                        <a class="nav-link" href="rooms.php">Our Rooms</a>
                                    </li>
                                    <li class="nav-item <?php echo $current_page == 'gallery.php' ? 'active' : ''; ?>">
                                        <a class="nav-link" href="gallery.php">Gallery</a>
                                    </li>
                                    <li class="nav-item <?php echo $current_page == 'blog.php' ? 'active' : ''; ?>">
                                        <a class="nav-link" href="blog.php">Blog</a>
                                    </li>
                                    <li class="nav-item <?php echo $current_page == 'contact.php' ? 'active' : ''; ?>">
                                        <a class="nav-link" href="contact.php">Contact Us</a>
                                    </li>
                                </ul>
                            </div>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <!-- end header inner -->
    <!-- end header -->