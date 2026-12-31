<?php
// public/index.php
$page_title = 'Home';
$meta_description = 'Experience luxury and comfort at Grand Hotel. Book your stay online for the best rates and exclusive offers.';
$body_class = '';

// Include database connection
require_once 'includes/db_connect.php';

// Get featured rooms from database
$stmt = $db->prepare("SELECT * FROM rooms WHERE is_featured = 1 ORDER BY sort_order LIMIT 6");
$stmt->execute();
$featured_rooms = $stmt->fetchAll();

// Get latest blog posts
$stmt = $db->prepare("SELECT * FROM blog_posts WHERE is_published = 1 ORDER BY published_date DESC LIMIT 3");
$stmt->execute();
$latest_posts = $stmt->fetchAll();

include 'includes/header.php';
?>

<!-- banner -->
<section class="banner_main">
    <div id="myCarousel" class="carousel slide banner" data-ride="carousel">
        <ol class="carousel-indicators">
            <li data-target="#myCarousel" data-slide-to="0" class="active"></li>
            <li data-target="#myCarousel" data-slide-to="1"></li>
            <li data-target="#myCarousel" data-slide-to="2"></li>
        </ol>
        <div class="carousel-inner">
            <div class="carousel-item active">
                <img class="first-slide" src="assets/images/banner1.jpg" alt="First slide">
                <div class="container">
                </div>
            </div>
            <div class="carousel-item">
                <img class="second-slide" src="assets/images/banner2.jpg" alt="Second slide">
            </div>
            <div class="carousel-item">
                <img class="third-slide" src="assets/images/banner3.jpg" alt="Third slide">
            </div>
        </div>
        <a class="carousel-control-prev" href="#myCarousel" role="button" data-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="sr-only">Previous</span>
        </a>
        <a class="carousel-control-next" href="#myCarousel" role="button" data-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="sr-only">Next</span>
        </a>
    </div>
    
    <div class="booking_ocline">
        <div class="container">
            <div class="row">
                <div class="col-md-5">
                    <div class="book_room">
                        <h1>Book a Room Online</h1>
                        <form class="book_now" action="booking/availability.php" method="GET">
                            <div class="row">
                                <div class="col-md-12 position-relative">
                                    <span>Arrival</span>
                                    <img class="date_cua" src="assets/images/date.png" alt="date">
                                    <input class="online_book" placeholder="dd/mm/yyyy" type="date" name="check_in" id="check_in" required 
                                           min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                                <div class="col-md-12 position-relative">
                                    <span>Departure</span>
                                    <img class="date_cua" src="assets/images/date.png" alt="date">
                                    <input class="online_book" placeholder="dd/mm/yyyy" type="date" name="check_out" id="check_out" required
                                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" value="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                                </div>
                                <div class="col-md-12">
                                    <span>Guests</span>
                                    <select class="online_book" name="guests" required>
                                        <option value="1">1 Guest</option>
                                        <option value="2" selected>2 Guests</option>
                                        <option value="3">3 Guests</option>
                                        <option value="4">4 Guests</option>
                                    </select>
                                </div>
                                <div class="col-md-12">
                                    <button class="book_btn" type="submit">Check Availability</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- end banner -->

<!-- about -->
<div class="about">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-5">
                <div class="titlepage">
                    <h2>About Us</h2>
                    <p>The passage experienced a surge in popularity during the 1960s when Letraset used it on their dry-transfer sheets, and again during the 90s as desktop publishers bundled the text with their software. Today it's seen all around the web; on templates, websites, and stock designs. Use our generator to get your own, or read on for the authoritative history of lorem ipsum.</p>
                    <a class="read_more" href="about.php">Read More</a>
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

<!-- our_room -->
<div class="our_room">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="titlepage">
                    <h2>Our Room</h2>
                    <p>Lorem Ipsum available, but the majority have suffered</p>
                </div>
            </div>
        </div>
        <div class="row">
            <?php foreach ($featured_rooms as $room): ?>
            <div class="col-md-4 col-sm-6">
                <div id="serv_hover" class="room">
                    <div class="room_img">
                        <figure><img src="assets/images/<?php echo $room['featured_image']; ?>" alt="<?php echo $room['name']; ?>"/></figure>
                    </div>
                    <div class="bed_room">
                        <h3><?php echo $room['name']; ?></h3>
                        <p><?php echo $room['short_description']; ?></p>
                        <div class="price mt-2" style="color: #fe0000; font-weight: bold;">
                            $<?php echo number_format($room['price_per_night'], 2); ?>/night
                        </div>
                        <a href="room-detail.php?slug=<?php echo $room['slug']; ?>" class="read_more mt-3" style="margin-top:15px; display:inline-block;">View Details</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<!-- end our_room -->

<!-- gallery -->
<div class="gallery">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="titlepage">
                    <h2>gallery</h2>
                </div>
            </div>
        </div>
        <div class="row">
            <?php
            // Get gallery images
            $stmt = $db->prepare("SELECT * FROM gallery WHERE is_active = 1 ORDER BY sort_order LIMIT 8");
            $stmt->execute();
            $gallery_images = $stmt->fetchAll();
            
            foreach ($gallery_images as $image):
            ?>
            <div class="col-md-3 col-sm-6">
                <div class="gallery_img">
                    <figure><img src="assets/images/<?php echo $image['image_path']; ?>" alt="<?php echo $image['title']; ?>"/></figure>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<!-- end gallery -->

<!-- blog -->
<div class="blog">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="titlepage">
                    <h2>Blog</h2>
                    <p>Latest news and updates from our hotel</p>
                </div>
            </div>
        </div>
        <div class="row">
            <?php foreach ($latest_posts as $post): ?>
            <div class="col-md-4">
                <div class="blog_box">
                    <div class="blog_img">
                        <figure><img src="assets/images/<?php echo $post['featured_image']; ?>" alt="<?php echo $post['title']; ?>"/></figure>
                    </div>
                    <div class="blog_room">
                        <h3><?php echo $post['title']; ?></h3>
                        <span><?php echo date('F d, Y', strtotime($post['published_date'])); ?></span>
                        <p><?php echo substr($post['excerpt'], 0, 100); ?>...</p>
                        <a href="blog-detail.php?slug=<?php echo $post['slug']; ?>" class="read_more mt-2" style="font-size:14px; padding:5px 15px;">Read More</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<!-- end blog -->

<!-- contact -->
<div class="contact">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="titlepage">
                    <h2>Contact Us</h2>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <form id="request" class="main_form" action="contact.php" method="POST">
                    <div class="row">
                        <div class="col-md-12">
                            <input class="contactus" placeholder="Name" type="text" name="name" required> 
                        </div>
                        <div class="col-md-12">
                            <input class="contactus" placeholder="Email" type="email" name="email" required> 
                        </div>
                        <div class="col-md-12">
                            <input class="contactus" placeholder="Phone Number" type="tel" name="phone">                          
                        </div>
                        <div class="col-md-12">
                            <textarea class="textarea" placeholder="Message" name="message" required></textarea>
                        </div>
                        <div class="col-md-12">
                            <button class="send_btn" type="submit">Send</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-md-6">
                <div class="map_main">
                    <div class="map-responsive">
                        <iframe src="https://www.google.com/maps/embed/v1/place?key=AIzaSyA0s1a7phLN0iaD6-UE7m4qP-z21pH0eSc&amp;q=Eiffel+Tower+Paris+France" width="600" height="400" frameborder="0" style="border:0; width: 100%;" allowfullscreen=""></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- end contact -->

<script>
// Date validation
document.addEventListener('DOMContentLoaded', function() {
    const checkIn = document.getElementById('check_in');
    const checkOut = document.getElementById('check_out');
    
    if (checkIn && checkOut) {
        checkIn.addEventListener('change', function() {
            checkOut.min = this.value;
            if (checkOut.value < this.value) {
                checkOut.value = this.value;
            }
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>