<?php
// public/blog-detail.php
require_once 'includes/db_connect.php';

$slug = isset($_GET['slug']) ? $_GET['slug'] : '';

if (empty($slug)) {
    header('Location: blog.php');
    exit;
}

// Get post details
$stmt = $db->prepare("SELECT * FROM blog_posts WHERE slug = :slug AND is_published = 1");
$stmt->execute([':slug' => $slug]);
$post = $stmt->fetch();

if (!$post) {
    header('Location: blog.php');
    exit;
}

// Update view count
$update = $db->prepare("UPDATE blog_posts SET views_count = views_count + 1 WHERE id = :id");
$update->execute([':id' => $post['id']]);

$page_title = $post['title'];
$meta_description = $post['meta_description'] ?: $post['excerpt'];
$body_class = 'inner_page';

include 'includes/header.php';

// Get recent posts
$recent_query = "SELECT * FROM blog_posts WHERE is_published = 1 AND id != :id ORDER BY published_date DESC LIMIT 3";
$recent_stmt = $db->prepare($recent_query);
$recent_stmt->execute([':id' => $post['id']]);
$recent_posts = $recent_stmt->fetchAll();
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2>Blog Detail</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Blog Detail -->
<div class="container" style="padding: 50px 0;">
    <div class="row">
        <!-- Main Content -->
        <div class="col-md-8">
            <div class="blog-detail">
                <!-- Featured Image -->
                <div class="featured-image mb-4">
                    <img src="assets/images/<?php echo $post['featured_image']; ?>" alt="<?php echo $post['title']; ?>" class="img-fluid w-100" style="border-radius:10px;">
                </div>
                
                <!-- Meta Info -->
                <div class="blog-meta mb-4">
                    <span class="mr-4"><i class="fa fa-calendar"></i> <?php echo date('F d, Y', strtotime($post['published_date'])); ?></span>
                    <span class="mr-4"><i class="fa fa-user"></i> By <?php echo $post['author']; ?></span>
                    <span><i class="fa fa-eye"></i> <?php echo $post['views_count']; ?> views</span>
                </div>
                
                <!-- Title -->
                <h1 style="font-size:36px; margin-bottom:30px;"><?php echo $post['title']; ?></h1>
                
                <!-- Content -->
                <div class="blog-content" style="line-height:1.8; font-size:16px;">
                    <?php echo nl2br($post['content']); ?>
                </div>
                
                <!-- Share Buttons -->
                <div class="share-section mt-5 pt-4" style="border-top:1px solid #eee;">
                    <h4 style="margin-bottom:20px;">Share This Post</h4>
                    <div class="share-buttons">
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                           target="_blank" class="btn btn-primary mr-2" style="background:#3b5998; border:none;">
                            <i class="fa fa-facebook"></i> Facebook
                        </a>
                        <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($post['title']); ?>" 
                           target="_blank" class="btn btn-info mr-2" style="background:#1da1f2; border:none;">
                            <i class="fa fa-twitter"></i> Twitter
                        </a>
                        <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                           target="_blank" class="btn btn-secondary" style="background:#0077b5; border:none;">
                            <i class="fa fa-linkedin"></i> LinkedIn
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="col-md-4">
            <div class="blog-sidebar" style="position:sticky; top:100px;">
                <!-- Recent Posts -->
                <div class="recent-posts mb-4" style="background:#f8f9fa; padding:25px; border-radius:10px;">
                    <h4 style="margin-bottom:20px;">Recent Posts</h4>
                    <?php foreach ($recent_posts as $recent): ?>
                    <div class="recent-post mb-3 pb-3" style="border-bottom:1px solid #dee2e6;">
                        <a href="blog-detail.php?slug=<?php echo $recent['slug']; ?>" style="color:#333; text-decoration:none;">
                            <h5 style="font-size:16px; margin-bottom:5px;"><?php echo $recent['title']; ?></h5>
                            <small style="color:#fe0000;"><?php echo date('M d, Y', strtotime($recent['published_date'])); ?></small>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Categories -->
                <div class="categories mb-4" style="background:#f8f9fa; padding:25px; border-radius:10px;">
                    <h4 style="margin-bottom:20px;">Categories</h4>
                    <?php
                    $cat_query = "SELECT DISTINCT author as category, COUNT(*) as count FROM blog_posts WHERE is_published = 1 GROUP BY author";
                    $cat_stmt = $db->query($cat_query);
                    $categories = $cat_stmt->fetchAll();
                    ?>
                    <ul style="list-style:none; padding:0;">
                        <?php foreach ($categories as $cat): ?>
                        <li class="mb-2">
                            <a href="blog.php?author=<?php echo urlencode($cat['category']); ?>" style="color:#666; text-decoration:none;">
                                <?php echo $cat['category']; ?> (<?php echo $cat['count']; ?>)
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <!-- Newsletter Signup -->
                <div class="newsletter-box" style="background:#fe0000; color:white; padding:25px; border-radius:10px;">
                    <h4 style="color:white; margin-bottom:20px;">Subscribe to Our Newsletter</h4>
                    <p style="color:rgba(255,255,255,0.9); margin-bottom:20px;">Get the latest updates and offers directly in your inbox.</p>
                    <form action="subscribe.php" method="POST" id="sidebar-newsletter">
                        <input type="email" name="email" class="form-control mb-3" placeholder="Your Email" required style="border:none;">
                        <button type="submit" class="btn btn-block" style="background:white; color:#fe0000; font-weight:bold;">Subscribe</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>