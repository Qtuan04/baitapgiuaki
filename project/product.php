<?php
/**
 * product.php - Trang quản lý sản phẩm
 * Hiển thị danh sách sản phẩm của user hiện tại
 * Hỗ trợ: tìm kiếm, sắp xếp, phân trang
 */

session_start();
require_once 'config/database.php';

// ---- Kiểm tra đăng nhập ----
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId   = (int)$_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name']);

// ---- Lấy tham số tìm kiếm, sắp xếp, phân trang ----
$keyword  = trim($_GET['keyword'] ?? '');
$sort     = $_GET['sort']    ?? 'newest';   // newest | oldest | price_asc | price_desc
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 5; // Số sản phẩm mỗi trang

// ---- Xây dựng điều kiện ORDER BY ----
$orderMap = [
    'newest'     => 'p.created_at DESC',
    'oldest'     => 'p.created_at ASC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
];
$orderBy = $orderMap[$sort] ?? 'p.created_at DESC';

// ---- Kết nối database ----
$conn = getConnection();

// ---- Đếm tổng số sản phẩm (để tính phân trang) ----
$countSql = "SELECT COUNT(*) AS total FROM products p
             WHERE p.user_id = ?";
$params   = [$userId];
$types    = 'i';

if (!empty($keyword)) {
    $countSql .= " AND p.name LIKE ?";
    $params[]  = '%' . $keyword . '%';
    $types    .= 's';
}

$stmtCount = $conn->prepare($countSql);
$stmtCount->bind_param($types, ...$params);
$stmtCount->execute();
$totalRows  = $stmtCount->get_result()->fetch_assoc()['total'];
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page       = min($page, $totalPages); // Đảm bảo page không vượt quá tổng
$offset     = ($page - 1) * $perPage;
$stmtCount->close();

// ---- Truy vấn danh sách sản phẩm ----
$sql = "SELECT p.id, p.name, p.description, p.price, p.created_at, p.updated_at
        FROM products p
        WHERE p.user_id = ?";
$params2 = [$userId];
$types2  = 'i';

if (!empty($keyword)) {
    $sql     .= " AND p.name LIKE ?";
    $params2[] = '%' . $keyword . '%';
    $types2   .= 's';
}

$sql .= " ORDER BY {$orderBy} LIMIT ? OFFSET ?";
$params2[] = $perPage;
$params2[] = $offset;
$types2   .= 'ii';

$stmt = $conn->prepare($sql);
$stmt->bind_param($types2, ...$params2);
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

// ---- Thông báo từ các trang khác ----
$successMsg = '';
if (isset($_GET['msg'])) {
    $msgMap = [
        'added'   => '✅ Thêm sản phẩm thành công!',
        'updated' => '✅ Cập nhật sản phẩm thành công!',
        'deleted' => '✅ Xóa sản phẩm thành công!',
    ];
    $successMsg = $msgMap[$_GET['msg']] ?? '';
}

/**
 * Hàm tạo URL phân trang giữ nguyên các tham số hiện tại
 */
function buildUrl(array $override = []): string {
    $params = array_merge($_GET, $override);
    // Loại bỏ tham số rỗng
    $params = array_filter($params, fn($v) => $v !== '');
    return 'product.php?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý sản phẩm</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<!-- ---- Navbar ---- -->
<nav class="navbar">
    <div class="brand"><span>🛒</span> Quản lý sản phẩm</div>
    <ul class="nav-links">
        <li class="user-info">👋 Xin chào, <strong><?= $userName ?></strong></li>
        <li><a href="logout.php" class="btn-logout">🚪 Đăng xuất</a></li>
    </ul>
</nav>

<div class="container">

    <!-- ---- Thông báo thành công ---- -->
    <?php if ($successMsg): ?>
        <div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div>
    <?php endif; ?>

    <!-- ---- Tiêu đề trang ---- -->
    <div class="page-header">
        <h2>📦 Danh sách sản phẩm</h2>
        <a href="add_product.php" class="btn btn-success">➕ Thêm sản phẩm</a>
    </div>

    <!-- ---- Thanh tìm kiếm & sắp xếp ---- -->
    <div class="card" style="padding: 20px 24px; margin-bottom: 20px;">
        <form method="GET" action="product.php" class="search-form" id="searchForm">
            <!-- Giữ lại sort khi tìm kiếm -->
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">

            <!-- Wrapper để đặt spinner bên trong ô input -->
            <div style="position:relative; flex:1; min-width:200px;">
                <input type="text" name="keyword" id="keywordInput"
                       placeholder="🔍 Tìm kiếm theo tên sản phẩm..."
                       value="<?= htmlspecialchars($keyword) ?>"
                       autocomplete="off"
                       style="width:100%; padding-right:36px;">
                <!-- Spinner hiện khi đang chờ debounce -->
                <span id="searchSpinner" style="
                    display:none;
                    position:absolute;
                    right:10px; top:50%;
                    transform:translateY(-50%);
                    width:16px; height:16px;
                    border:2px solid #dde1e7;
                    border-top-color:#1a73e8;
                    border-radius:50%;
                    animation:spin 0.6s linear infinite;">
                </span>
            </div>

            <select name="sort" onchange="this.form.submit()">
                <option value="newest"     <?= $sort === 'newest'     ? 'selected' : '' ?>>📅 Mới nhất</option>
                <option value="oldest"     <?= $sort === 'oldest'     ? 'selected' : '' ?>>📅 Cũ nhất</option>
                <option value="price_asc"  <?= $sort === 'price_asc'  ? 'selected' : '' ?>>💰 Giá tăng dần</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>💰 Giá giảm dần</option>
            </select>

            <button type="submit" class="btn btn-primary">Tìm kiếm</button>

            <?php if (!empty($keyword)): ?>
                <a href="product.php?sort=<?= htmlspecialchars($sort) ?>" class="btn btn-secondary">✖ Xóa lọc</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- ---- Bảng sản phẩm ---- -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <?php if (empty($products)): ?>
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <p>
                    <?= !empty($keyword)
                        ? 'Không tìm thấy sản phẩm nào với từ khóa "<strong>' . htmlspecialchars($keyword) . '</strong>".'
                        : 'Bạn chưa có sản phẩm nào. <a href="add_product.php">Thêm ngay!</a>'
                    ?>
                </p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>
                                <a href="<?= buildUrl(['sort' => $sort === 'newest' ? 'oldest' : 'newest', 'page' => 1]) ?>">
                                    Tên sản phẩm
                                    <?= in_array($sort, ['newest','oldest']) ? ($sort === 'newest' ? '↓' : '↑') : '' ?>
                                </a>
                            </th>
                            <th>Mô tả</th>
                            <th>
                                <a href="<?= buildUrl(['sort' => $sort === 'price_asc' ? 'price_desc' : 'price_asc', 'page' => 1]) ?>">
                                    Giá
                                    <?= in_array($sort, ['price_asc','price_desc']) ? ($sort === 'price_asc' ? '↑' : '↓') : '' ?>
                                </a>
                            </th>
                            <th>Ngày tạo</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $index => $product): ?>
                            <tr>
                                <td><?= $offset + $index + 1 ?></td>
                                <td><strong><?= htmlspecialchars($product['name']) ?></strong></td>
                                <td style="max-width:250px; color:#666;">
                                    <?= nl2br(htmlspecialchars(mb_substr($product['description'] ?? '', 0, 80))) ?>
                                    <?= mb_strlen($product['description'] ?? '') > 80 ? '...' : '' ?>
                                </td>
                                <td class="price">
                                    <?= number_format((float)$product['price'], 0, ',', '.') ?> ₫
                                </td>
                                <td style="white-space:nowrap; color:#888; font-size:0.85rem;">
                                    <?= date('d/m/Y H:i', strtotime($product['created_at'])) ?>
                                </td>
                                <td>
                                    <div class="td-actions">
                                        <a href="edit_product.php?id=<?= (int)$product['id'] ?>"
                                           class="btn btn-warning btn-sm">✏️ Sửa</a>
                                        <a href="delete_product.php?id=<?= (int)$product['id'] ?>&<?= http_build_query(array_filter(['keyword'=>$keyword,'sort'=>$sort,'page'=>$page])) ?>"
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('⚠️ Bạn có chắc muốn xóa sản phẩm \"<?= htmlspecialchars(addslashes($product['name'])) ?>\"?\nHành động này không thể hoàn tác!')">
                                           🗑️ Xóa
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- ---- Phân trang ---- -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination" style="padding: 16px;">
                    <!-- Nút Trước -->
                    <?php if ($page > 1): ?>
                        <a href="<?= buildUrl(['page' => $page - 1]) ?>">‹</a>
                    <?php else: ?>
                        <span class="disabled">‹</span>
                    <?php endif; ?>

                    <!-- Các số trang -->
                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage   = min($totalPages, $page + 2);
                    ?>

                    <?php if ($startPage > 1): ?>
                        <a href="<?= buildUrl(['page' => 1]) ?>">1</a>
                        <?php if ($startPage > 2): ?>
                            <span class="disabled">…</span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="<?= buildUrl(['page' => $i]) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($endPage < $totalPages): ?>
                        <?php if ($endPage < $totalPages - 1): ?>
                            <span class="disabled">…</span>
                        <?php endif; ?>
                        <a href="<?= buildUrl(['page' => $totalPages]) ?>"><?= $totalPages ?></a>
                    <?php endif; ?>

                    <!-- Nút Sau -->
                    <?php if ($page < $totalPages): ?>
                        <a href="<?= buildUrl(['page' => $page + 1]) ?>">›</a>
                    <?php else: ?>
                        <span class="disabled">›</span>
                    <?php endif; ?>
                </div>


            <?php endif; ?>
        <?php endif; ?>
    </div>

</div><!-- /.container -->

<style>
/* Animation spinner tìm kiếm */
@keyframes spin {
    to { transform: translateY(-50%) rotate(360deg); }
}
</style>

<script>
(function () {
    const input   = document.getElementById('keywordInput');
    const form    = document.getElementById('searchForm');
    const spinner = document.getElementById('searchSpinner');
    let debounceTimer = null;

    if (!input || !form) return;

    input.addEventListener('input', function () {
        // Hiện spinner báo hiệu đang chờ
        spinner.style.display = 'block';

        // Xóa timer cũ nếu người dùng vẫn đang gõ
        clearTimeout(debounceTimer);

        // Đặt timer mới: sau 400ms không gõ thêm thì submit
        debounceTimer = setTimeout(function () {
            spinner.style.display = 'none';
            // Reset về trang 1 khi tìm kiếm mới
            const pageInputs = form.querySelectorAll('input[name="page"]');
            pageInputs.forEach(el => el.remove());
            form.submit();
        }, 400);
    });

    // Khi xóa hết từ khóa → submit ngay để hiện lại toàn bộ
    input.addEventListener('search', function () {
        clearTimeout(debounceTimer);
        spinner.style.display = 'none';
        form.submit();
    });
})();
</script>

</body>
</html>
