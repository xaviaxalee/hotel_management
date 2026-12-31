<?php
// public/includes/footer.php
?>
    <!--  footer -->
    <footer>
        <div class="footer">
            <div class="container">
                <div class="row">
                    <div class=" col-md-4">
                        <h3>Contact US</h3>
                        <ul class="conta">
                            <li><i class="fa fa-map-marker" aria-hidden="true"></i> <?php echo $hotel_address; ?></li>
                            <li><i class="fa fa-mobile" aria-hidden="true"></i> <?php echo $hotel_phone; ?></li>
                            <li> <i class="fa fa-envelope" aria-hidden="true"></i><a href="mailto:<?php echo $hotel_email; ?>"> <?php echo $hotel_email; ?></a></li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h3>Menu Link</h3>
                        <ul class="link_menu">
                            <li class="<?php echo $current_page == 'index.php' ? 'active' : ''; ?>"><a href="index.php">Home</a></li>
                            <li class="<?php echo $current_page == 'about.php' ? 'active' : ''; ?>"><a href="about.php">About</a></li>
                            <li class="<?php echo $current_page == 'rooms.php' ? 'active' : ''; ?>"><a href="rooms.php">Our Room</a></li>
                            <li class="<?php echo $current_page == 'gallery.php' ? 'active' : ''; ?>"><a href="gallery.php">Gallery</a></li>
                            <li class="<?php echo $current_page == 'blog.php' ? 'active' : ''; ?>"><a href="blog.php">Blog</a></li>
                            <li class="<?php echo $current_page == 'contact.php' ? 'active' : ''; ?>"><a href="contact.php">Contact Us</a></li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h3>News letter</h3>
                        <form class="bottom_form" action="subscribe.php" method="POST" id="newsletter-form">
                            <input class="enter" placeholder="Enter your email" type="email" name="email" id="newsletter-email" required>
                            <button class="sub_btn" type="submit">subscribe</button>
                        </form>
                        <ul class="social_icon">
                            <li><a href="#"><i class="fa fa-facebook" aria-hidden="true"></i></a></li>
                            <li><a href="#"><i class="fa fa-twitter" aria-hidden="true"></i></a></li>
                            <li><a href="#"><i class="fa fa-linkedin" aria-hidden="true"></i></a></li>
                            <li><a href="#"><i class="fa fa-youtube-play" aria-hidden="true"></i></a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="copyright">
                <div class="container">
                    <div class="row">
                        <div class="col-md-10 offset-md-1">
                            <p>
                                © <?php echo date('Y'); ?> All Rights Reserved. Design by <a href="https://html.design/">Free Html Templates</a>
                                <br><br>
                                Distributed by <a href="https://themewagon.com/" target="_blank">ThemeWagon</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- end footer -->
    
    <!-- Javascript files-->
    <script src="assets/js/jquery.min.js"></script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/jquery-3.0.0.min.js"></script>
    <!-- sidebar -->
    <script src="assets/js/jquery.mCustomScrollbar.concat.min.js"></script>
    <script src="assets/js/custom.js"></script>
    
    <!-- Newsletter AJAX -->
    <script>
    $(document).ready(function() {
        $('#newsletter-form').on('submit', function(e) {
            e.preventDefault();
            var email = $('#newsletter-email').val();
            
            $.ajax({
                url: 'subscribe.php',
                type: 'POST',
                data: { email: email },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('Thank you for subscribing!');
                        $('#newsletter-email').val('');
                    } else {
                        alert(response.message || 'Subscription failed. Please try again.');
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                }
            });
        });
    });
    </script>
    
    <?php if (isset($custom_js)): ?>
        <script><?php echo $custom_js; ?></script>
    <?php endif; ?>
</body>
</html>