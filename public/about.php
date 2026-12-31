<?php
// public/about.php
$page_title = 'About Us';
$meta_description = 'Learn more about Grand Hotel, our history, mission, and commitment to exceptional hospitality.';
$body_class = 'inner_page';

require_once 'includes/db_connect.php';
include 'includes/header.php';
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2>About Us</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- about -->
<div class="about">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-5">
                <div class="titlepage">
                    <h2>Our Story</h2>
                    <p class="margin_0">Welcome to Grand Hotel, where luxury meets comfort in the heart of the city. Since our establishment in 1995, we have been dedicated to providing exceptional hospitality and unforgettable experiences to our guests.</p>
                    <p class="margin_0 mt-3">Our journey began with a simple vision: to create a haven where travelers could feel at home while enjoying world-class amenities and service. Over the years, we have grown from a small boutique hotel to one of the city's most prestigious addresses, all while maintaining our commitment to personalized service and attention to detail.</p>
                    <p class="margin_0 mt-3">Today, Grand Hotel stands as a testament to timeless elegance and modern luxury. Our 120 beautifully appointed rooms and suites, award-winning restaurant, state-of-the-art fitness center, and serene spa offer everything you need for a perfect stay, whether you're traveling for business or pleasure.</p>
                    <a class="read_more" href="rooms.php">View Our Rooms</a>
                </div>
            </div>
            <div class="col-md-7">
                <div class="about_img">
                    <figure><img src="assets/images/about.png" alt="#"/></figure>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- end about -->

<!-- Our Values -->
<div class="our_room" style="margin-top:0;">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="titlepage">
                    <h2>Our Values</h2>
                    <p>What makes us different</p>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <div class="room text-center p-4">
                    <i class="fa fa-heart fa-3x" style="color:#fe0000; margin-bottom:20px;"></i>
                    <h3>Exceptional Service</h3>
                    <p>We believe in going above and beyond for our guests, anticipating needs and exceeding expectations.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="room text-center p-4">
                    <i class="fa fa-leaf fa-3x" style="color:#fe0000; margin-bottom:20px;"></i>
                    <h3>Sustainability</h3>
                    <p>Committed to eco-friendly practices and reducing our environmental footprint.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="room text-center p-4">
                    <i class="fa fa-users fa-3x" style="color:#fe0000; margin-bottom:20px;"></i>
                    <h3>Community</h3>
                    <p>Proud supporters of local initiatives and cultural preservation.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>