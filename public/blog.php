<?php
// public/blog.php
$page_title = 'Blog';
$meta_description = 'Read the latest news, updates, and articles from Grand Hotel.';
$body_class = 'inner_page';

require_once 'includes/db_connect.php';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 6;
$offset = ($page - 1) * $per_page;

// Get total posts
$count_query = "SELECT COUNT(*) as total FROM blog_posts WHERE is_published = 1";
$count_stmt = $db->query($count_query);
$total_posts = $count_stmt->fetch()['total'];
$total_pages = ceil($total_posts / $per_page);

// Get posts for current page
$query = "SELECT * FROM blog_posts WHERE is_published = 1 ORDER BY published_date DESC LIMIT :offset, :per_page";
$stmt = $db->prepare($query);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2>Our Blog</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- blog -->
<div class="blog">
    <div class="container">
        <div class="row">
            <?php if (empty($posts)): ?>
            <div class="col-md-12 text-center py-5">
                <h3>No blog posts yet</h3>
                <p>Check back soon for updates!</p>
            </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                <div class="col-md-4">
                    <div class="blog_box">
                        <div class="blog_img">
                            <figure><img src="assets/images/<?php echo $post['featured_image']; ?>" alt="<?php echo $post['title']; ?>"/></figure>
                            <div class="date-badge" style="position:absolute; top:10px; left:10px; background:#fe0000; color:white; padding:5px 15px; border-radius:25px;">
                                <?php echo date('M d, Y', strtotime($post['published_date'])); ?>
                            </div>
                        </div>
                        <div class="blog_room">
                            <h3><?php echo $post['title']; ?></h3>
                            <span>By <?php echo $post['author']; ?></span>
                            <p><?php echo substr($post['excerpt'], 0, 150); ?>...</p>
                            <div class="blog-meta mt-3" style="border-top:1px solid #eee; padding-top:15px;">
                                <span class="mr-3"><i class="fa fa-eye"></i> <?php echo $post['views_count']; ?> views</span>
                                <a href="blog-detail.php?slug=<?php echo $post['slug']; ?>" class="read_more" style="float:right;">Read More</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="row mt-5">
            <div class="col-md-12">
                <nav aria-label="Blog pagination">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page-1; ?>" style="color:#fe0000;">Previous</a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>" style="<?php echo $i == $page ? 'background:#fe0000; border-color:#fe0000;' : 'color:#fe0000;'; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page+1; ?>" style="color:#fe0000;">Next</a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<!-- end blog -->

<style>
.pagination .page-link {
    color: #fe0000;
    border: 1px solid #dee2e6;
    margin: 0 3px;
    border-radius: 5px;
}
.pagination .page-item.active .page-link {
    background: #fe0000;
    border-color: #fe0000;
    color: white;
}
.pagination .page-link:hover {
    background: #fe0000;
    color: white;
    border-color: #fe0000;
}
</style>

<?php include 'includes/footer.php'; ?>