<?php
/**
 * Blog & News Page
 */
session_start();
require_once 'config/database.php';

$user_id = $_SESSION['user_id'] ?? null;
$user_name = $_SESSION['user_name'] ?? null;
$is_logged_in = isset($_SESSION['user_id']);

$conn = getDBConnection();

// Get current category filter
$current_kategori = $_GET['kategori'] ?? '';
$search = $_GET['q'] ?? '';

// Build query
$where = "WHERE bp.published = 1";
$params = [];
$types = "";

if ($current_kategori) {
    $where .= " AND bp.kategori = ?";
    $params[] = $current_kategori;
    $types .= "s";
}

if ($search) {
    $where .= " AND (bp.judul LIKE ? OR bp.konten LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

// Fetch blog posts
$posts_sql = "SELECT bp.*, u.nama as author_name, u.avatar 
              FROM blog_posts bp 
              JOIN users u ON bp.author_id = u.user_id 
              $where 
              ORDER BY bp.created_at DESC 
              LIMIT 10";

if ($params) {
    $stmt = $conn->prepare($posts_sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $posts_result = $stmt->get_result();
} else {
    $posts_result = $conn->query($posts_sql);
}
$posts = $posts_result ? $posts_result->fetch_all(MYSQLI_ASSOC) : [];

// Fetch categories with counts
$categories_sql = "SELECT kategori, COUNT(*) as count 
                   FROM blog_posts 
                   WHERE published = 1 AND kategori IS NOT NULL 
                   GROUP BY kategori 
                   ORDER BY count DESC";
$categories_result = $conn->query($categories_sql);
$categories = $categories_result ? $categories_result->fetch_all(MYSQLI_ASSOC) : [];

// Fetch popular posts
$popular_sql = "SELECT post_id, judul, slug, kategori 
                FROM blog_posts 
                WHERE published = 1 
                ORDER BY views DESC 
                LIMIT 5";
$popular_result = $conn->query($popular_sql);
$popular_posts = $popular_result ? $popular_result->fetch_all(MYSQLI_ASSOC) : [];

$conn->close();

// Category icons
$category_icons = [
    'Tips & Tricks' => 'fas fa-lightbulb',
    'Gear Update' => 'fas fa-gamepad',
    'Community Stories' => 'fas fa-users',
    'News' => 'fas fa-newspaper',
    'default' => 'fas fa-tag'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog & News - Z-Flask</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #0D1117; color: white; }
        
        .article-card {
            background: #161B22;
            border: 1px solid #30363D;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s;
        }
        .article-card:hover {
            border-color: #00D67E;
            transform: translateY(-3px);
        }
        
        .sidebar-card {
            background: #161B22;
            border: 1px solid #30363D;
            border-radius: 12px;
            padding: 1.5rem;
        }
        
        .category-tag {
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="min-h-screen">
        <!-- Hero Section -->
        <section class="py-12 text-center">
            <div class="container mx-auto px-4">
                <h1 class="text-4xl md:text-5xl font-bold text-white mb-4 italic">Blog & News</h1>
                <p class="text-gray-400 text-lg max-w-2xl mx-auto">
                    Update terbaru seputar gear, tips gaming, dan kisah dari komunitas Z-Flask.
                </p>
            </div>
        </section>

        <!-- Content -->
        <section class="pb-16">
            <div class="container mx-auto px-4">
                <div class="flex flex-col lg:flex-row gap-8">
                    
                    <!-- Main Content -->
                    <div class="lg:w-2/3 space-y-6">
                        <?php if (count($posts) > 0): ?>
                            <?php foreach ($posts as $post): 
                                $icon = $category_icons[$post['kategori']] ?? $category_icons['default'];
                                $excerpt = mb_substr(strip_tags($post['konten']), 0, 150) . '...';
                            ?>
                            <article class="article-card flex flex-col md:flex-row">
                                <!-- Thumbnail -->
                                <div class="md:w-1/3 h-48 md:h-auto bg-[#0D1117] flex-shrink-0">
                                    <?php if ($post['thumbnail']): ?>
                                    <img src="<?= htmlspecialchars($post['thumbnail']) ?>" alt="<?= htmlspecialchars($post['judul']) ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center">
                                        <i class="<?= $icon ?> text-4xl text-gray-600"></i>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Content -->
                                <div class="p-5 md:p-6 flex-1">
                                    <span class="category-tag text-[#00D67E]"><?= htmlspecialchars($post['kategori'] ?? 'Artikel') ?></span>
                                    <h2 class="text-xl font-bold text-white mt-2 mb-2 line-clamp-2">
                                        <?= htmlspecialchars($post['judul']) ?>
                                    </h2>
                                    <p class="text-gray-400 text-sm mb-4 line-clamp-2">
                                        <?= htmlspecialchars($excerpt) ?>
                                    </p>
                                    <a href="blog-detail.php?slug=<?= urlencode($post['slug']) ?>" class="text-[#00D67E] text-sm font-medium hover:underline inline-flex items-center gap-1">
                                        Baca Selengkapnya <i class="fas fa-arrow-right text-xs"></i>
                                    </a>
                                </div>
                            </article>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <!-- No posts placeholder -->
                            <?php for ($i = 0; $i < 3; $i++): ?>
                            <article class="article-card flex flex-col md:flex-row">
                                <div class="md:w-1/3 h-48 md:h-auto bg-[#0D1117] flex-shrink-0 flex items-center justify-center">
                                    <i class="fas fa-newspaper text-4xl text-gray-600"></i>
                                </div>
                                <div class="p-5 md:p-6 flex-1">
                                    <span class="category-tag text-[#00D67E]">TIPS & TRICKS</span>
                                    <h2 class="text-xl font-bold text-white mt-2 mb-2">
                                        Cara Gamer Pro Tetap Fokus di Turnamen Panjang
                                    </h2>
                                    <p class="text-gray-400 text-sm mb-4">
                                        Hidrasi adalah kunci. Simak bagaimana pro player menjaga performa puncak mereka selama berjam-jam...
                                    </p>
                                    <a href="#" class="text-[#00D67E] text-sm font-medium hover:underline inline-flex items-center gap-1">
                                        Baca Selengkapnya <i class="fas fa-arrow-right text-xs"></i>
                                    </a>
                                </div>
                            </article>
                            <?php endfor; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Sidebar -->
                    <aside class="lg:w-1/3 space-y-6">
                        <!-- Search -->
                        <div class="sidebar-card">
                            <form action="" method="GET" class="flex gap-2">
                                <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari artikel..." class="flex-1 bg-[#0D1117] border border-[#30363D] rounded-lg px-4 py-2 text-white text-sm focus:outline-none focus:border-[#00D67E]">
                                <button type="submit" class="px-4 py-2 bg-[#21262D] hover:bg-[#30363D] text-gray-400 hover:text-white rounded-lg transition">
                                    <i class="fas fa-search"></i>
                                </button>
                            </form>
                        </div>

                        <!-- Categories -->
                        <div class="sidebar-card">
                            <h3 class="text-lg font-bold text-white mb-4">Kategori</h3>
                            <ul class="space-y-3">
                                <?php if (count($categories) > 0): ?>
                                    <?php foreach ($categories as $cat): 
                                        $cat_icon = $category_icons[$cat['kategori']] ?? $category_icons['default'];
                                    ?>
                                    <li>
                                        <a href="?kategori=<?= urlencode($cat['kategori']) ?>" class="flex items-center justify-between text-gray-400 hover:text-white transition <?= $current_kategori === $cat['kategori'] ? 'text-[#00D67E]' : '' ?>">
                                            <span class="flex items-center gap-2">
                                                <i class="<?= $cat_icon ?> text-sm w-4"></i>
                                                <?= htmlspecialchars($cat['kategori']) ?>
                                            </span>
                                            <span class="text-xs bg-[#21262D] px-2 py-1 rounded-full"><?= $cat['count'] ?></span>
                                        </a>
                                    </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li class="flex items-center justify-between text-gray-400">
                                        <span class="flex items-center gap-2"><i class="fas fa-lightbulb text-sm w-4"></i> Tips & Tricks</span>
                                        <span class="text-xs bg-[#21262D] px-2 py-1 rounded-full">5</span>
                                    </li>
                                    <li class="flex items-center justify-between text-gray-400">
                                        <span class="flex items-center gap-2"><i class="fas fa-gamepad text-sm w-4"></i> Gear Update</span>
                                        <span class="text-xs bg-[#21262D] px-2 py-1 rounded-full">3</span>
                                    </li>
                                    <li class="flex items-center justify-between text-gray-400">
                                        <span class="flex items-center gap-2"><i class="fas fa-users text-sm w-4"></i> Community Stories</span>
                                        <span class="text-xs bg-[#21262D] px-2 py-1 rounded-full">1</span>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </div>

                        <!-- Popular Posts -->
                        <div class="sidebar-card">
                            <h3 class="text-lg font-bold text-white mb-4">Artikel Populer</h3>
                            <ul class="space-y-4">
                                <?php if (count($popular_posts) > 0): ?>
                                    <?php foreach ($popular_posts as $pp): ?>
                                    <li>
                                        <a href="blog-detail.php?slug=<?= urlencode($pp['slug']) ?>" class="group">
                                            <span class="text-[#00D67E] text-xs font-medium"><?= htmlspecialchars($pp['kategori'] ?? 'Artikel') ?></span>
                                            <p class="text-gray-300 text-sm group-hover:text-white transition line-clamp-2"><?= htmlspecialchars($pp['judul']) ?></p>
                                        </a>
                                    </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li>
                                        <span class="text-[#00D67E] text-xs font-medium">Fokus</span>
                                        <p class="text-gray-300 text-sm">Tips & Tricks - Cara Gamer Pro Tetap Fokus...</p>
                                    </li>
                                    <li>
                                        <span class="text-[#00D67E] text-xs font-medium">Titan</span>
                                        <p class="text-gray-300 text-sm">Tips & Tricks - Cara Gamer Pro Tetap Fokus...</p>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </div>

                        <!-- Newsletter -->
                        <div class="sidebar-card text-center">
                            <h3 class="text-lg font-bold text-white mb-2">Berlangganan Newsletter</h3>
                            <p class="text-gray-400 text-sm mb-4">Tips & Tricks</p>
                            <form class="space-y-3">
                                <input type="email" placeholder="Email kamu..." class="w-full bg-[#0D1117] border border-[#30363D] rounded-lg px-4 py-2 text-white text-sm focus:outline-none focus:border-[#00D67E]">
                                <button type="submit" class="w-full py-2 bg-[#00D67E] hover:bg-[#00C271] text-white font-bold rounded-lg transition">
                                    Subscribe
                                </button>
                            </form>
                        </div>
                    </aside>

                </div>
            </div>
        </section>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
