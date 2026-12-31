<?php
// public/gallery.php
$page_title = 'Gallery';
$meta_description = 'Browse our photo gallery and see the beauty of Grand Hotel.';
$body_class = 'inner_page';

require_once 'includes/db_connect.php';

// Get category filter
$category = isset($_GET['category']) ? $_GET['category'] : '';

// Build query
$query = "SELECT * FROM gallery WHERE is_active = 1";
$params = [];

if (!empty($category)) {
    $query .= " AND category = :category";
    $params[':category'] = $category;
}

$query .= " ORDER BY sort_order, created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$gallery_images = $stmt->fetchAll();

// Get categories for filter
$cat_query = "SELECT DISTINCT category, COUNT(*) as count FROM gallery WHERE is_active = 1 GROUP BY category";
$cat_stmt = $db->query($cat_query);
$categories = $cat_stmt->fetchAll();

include 'includes/header.php';
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2>Gallery</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- gallery -->
<div class="gallery">
    <div class="container">
        <!-- Category Filter -->
        <div class="row mb-4">
            <div class="col-md-12 text-center">
                <div class="filter-buttons">
                    <a href="gallery.php" class="btn <?php echo empty($category) ? 'btn-danger' : 'btn-outline-danger'; ?> mr-2 mb-2">All</a>
                    <?php foreach ($categories as $cat): ?>
                    <a href="gallery.php?category=<?php echo $cat['category']; ?>" 
                       class="btn <?php echo $category == $cat['category'] ? 'btn-danger' : 'btn-outline-danger'; ?> mr-2 mb-2">
                        <?php echo ucfirst($cat['category']); ?> (<?php echo $cat['count']; ?>)
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <div class="row">
            <?php if (empty($gallery_images)): ?>
            <div class="col-md-12 text-center py-5">
                <h3>No images found</h3>
            </div>
            <?php else: ?>
                <?php foreach ($gallery_images as $image): ?>
                <div class="col-md-3 col-sm-6">
                    <div class="gallery_img">
                        <a href="assets/images/<?php echo $image['image_path']; ?>" data-fancybox="gallery" data-caption="<?php echo $image['title']; ?>">
                            <figure>
                                <img src="assets/images/<?php echo $image['image_path']; ?>" alt="<?php echo $image['title']; ?>"/>
                                <?php if ($image['title']): ?>
                                <div class="gallery-caption" style="position:absolute; bottom:0; left:0; right:0; background:rgba(0,0,0,0.7); color:white; padding:10px; opacity:0; transition:0.3s;">
                                    <h5><?php echo $image['title']; ?></h5>
                                </div>
                                <?php endif; ?>
                            </figure>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<!-- end gallery -->

<!-- Add Fancybox for lightbox -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.min.css" />

<script>
$(document).ready(function() {
    $('[data-fancybox="gallery"]').fancybox({
        buttons: [
            'zoom',
            'slideShow',
            'thumbs',
            'close'
        ],
        loop: true,
        protect: true
    });
    
    // Hover effect for gallery captions
    $('.gallery_img').hover(
        function() { $(this).find('.gallery-caption').css('opacity', '1'); },
        function() { $(this).find('.gallery-caption').css('opacity', '0'); }
    );
});
</script>

<style>
.gallery_img {
    position: relative;
    overflow: hidden;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: transform 0.3s;
}
.gallery_img:hover {
    transform: translateY(-5px);
}
.gallery_img img {
    transition: transform 0.5s;
}
.gallery_img:hover img {
    transform: scale(1.1);
}
.btn-outline-danger {
    color: #fe0000;
    border-color: #fe0000;
}
.btn-outline-danger:hover {
    background: #fe0000;
    color: white;
}
.btn-danger {
    background: #fe0000;
    border-color: #fe0000;
}
</style>

<?php include 'includes/footer.php'; ?>