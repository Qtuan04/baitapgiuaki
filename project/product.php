<?php
/**
 * product.php - Trang quản lý sản phẩm
 * Tích hợp form thêm/sửa inline, tìm kiếm debounce, phân trang, sắp xếp
 */

session_start();
require_once 'includes/db.php';

// ---- Kiểm tra đăng nhập ----
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId   = (int)$_SESSION['user_id'];
$userName = $_SESSION['user_name'];

// ---- Tham số URL ----
$keyword = trim($_GET['keyword'] ?? '');
$sort    = $_GET['sort']   ?? 'newest';
$page    = max(1, (int)($_GET['page'] ?? 1));
$action  = $_GET['action'] ?? ''; // 'add' | 'edit'
$editId  = (int)($_GET['id'] ?? 0);
$perPage = 5;

// ---- Lấy lỗi / dữ liệu cũ từ session (sau redirect từ actions/) ----
$formErrors   = $_SESSION['form_errors']   ?? [];
$formOldInput = $_SESSION['form_oldInput'] ?? [];
$formAction   = $_SESSION['form_action']   ?? '';
$formEditId   = $_SESSION['form_editId']   ?? 0;
unset($_SESSION['form_errors'], $_SESSION['form_oldInput'], $_SESSION['form_action'], $_SESSION['form_editId']);

// ---- ORDER BY ----
$orderMap = [
    'newest'     => 'p.created_at DESC',
    'oldest'     => 'p.created_at ASC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
];
$orderBy = $orderMap[$sort] ?? 'p.created_at DESC';

$conn = getConnection();

// ---- Đếm tổng ----
$countSql = "SELECT COUNT(*) AS total FROM products p WHERE p.user_id = ?";
$cParams  = [$userId];
$cTypes   = 'i';
if (!empty($keyword)) {
    $countSql .= " AND p.name LIKE ?";
    $cParams[] = '%' . $keyword . '%';
    $cTypes   .= 's';
}
$stmtC = $conn->prepare($countSql);
$stmtC->bind_param($cTypes, ...$cParams);
$stmtC->execute();
$totalRows  = $stmtC->get_result()->fetch_assoc()['total'];
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;
$stmtC->close();

// ---- Danh sách sản phẩm ----
$sql    = "SELECT p.id, p.name, p.description, p.price, p.created_at FROM products p WHERE p.user_id = ?";
$params = [$userId];
$types  = 'i';
if (!empty($keyword)) {
    $sql     .= " AND p.name LIKE ?";
    $params[] = '%' . $keyword . '%';
    $types   .= 's';
}
$sql     .= " ORDER BY {$orderBy} LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;
$types   .= 'ii';
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ---- Lấy dữ liệu sản phẩm khi sửa ----
$editProduct = null;
if ($action === 'edit' && $editId > 0) {
    $stmtE = $conn->prepare("SELECT id, name, description, price FROM products WHERE id = ? AND user_id = ? LIMIT 1");
    $stmtE->bind_param('ii', $editId, $userId);
    $stmtE->execute();
    $editProduct = $stmtE->get_result()->fetch_assoc();
    $stmtE->close();
    // Nếu có lỗi từ session thì dùng dữ liệu cũ
    if ($editProduct && !empty($formOldInput)) {
        $editProduct = array_merge($editProduct, $formOldInput);
    }
}

$conn->close();

// ---- Thông báo ----
$successMsg = '';
if (isset($_GET['msg'])) {
    $msgMap = ['added' => '✅ Thêm sản phẩm thành công!', 'updated' => '✅ Cập nhật sản phẩm thành công!', 'deleted' => '✅ Xóa sản phẩm thành công!'];
    $successMsg = $msgMap[$_GET['msg']] ?? '';
}

// ---- Helper URL ----
function buildUrl(array $override = []): string {
    $p = array_merge($_GET, $override);
    $p = array_filter($p, fn($v) => $v !== '' && $v !== null);
    return 'product.php?' . http_build_query($p);
}

// ---- Header ----
$pageTitle = 'Quản lý sản phẩm';
$isAuth    = true;
require_once 'includes/header.php';
?>

<div class="container">

    <?php if ($successMsg): ?>
        <div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div>
    <?php endif; ?>

    <!-- ======== FORM THÊM / SỬA ======== -->
    <?php
    $showAdd  = ($action === 'add');
    $showEdit = ($action === 'edit' && $editProduct);
    $showForm = $showAdd || $showEdit;
    ?>

    <?php if ($showForm): ?>
    <div class="card" style="margin-bottom:24px;">
        <div class="card-title">
            <?= $showEdit ? '✏️ Chỉnh sửa sản phẩm' : '➕ Thêm sản phẩm mới' ?>
        </div>

        <?php if (!empty($formErrors)): ?>
            <div class="alert alert-error">
                <?php foreach ($formErrors as $err): ?>
                    <div>⚠️ <?= htmlspecialchars($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST"
              action="<?= $showEdit ? 'actions/edit_product.php' : 'actions/add_product.php' ?>"
              novalidate>

            <?php if ($showEdit): ?>
                <input type="hidden" name="id" value="<?= (int)$editProduct['id'] ?>">
            <?php endif; ?>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Tên sản phẩm <span style="color:red">*</span></label>
                    <input type="text" name="name"
                           placeholder="Nhập tên sản phẩm"
                           value="<?= htmlspecialchars($showEdit ? ($editProduct['name'] ?? '') : ($formOldInput['name'] ?? '')) ?>"
                           maxlength="150" required autofocus>
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Mô tả</label>
                    <textarea name="description" rows="3"
                              placeholder="Mô tả chi tiết..."><?= htmlspecialchars($showEdit ? ($editProduct['description'] ?? '') : ($formOldInput['description'] ?? '')) ?></textarea>
                </div>
                <div class="form-group">
                    <label>Giá (VNĐ) <span style="color:red">*</span></label>
                    <input type="number" name="price"
                           placeholder="0"
                           value="<?= htmlspecialchars($showEdit ? ($editProduct['price'] ?? '') : ($formOldInput['price'] ?? '')) ?>"
                           min="0" step="1000" required>
                </div>
            </div>

            <div style="display:flex; gap:12px; margin-top:4px;">
                <button type="submit" class="btn <?= $showEdit ? 'btn-warning' : 'btn-success' ?>">
                    <?= $showEdit ? '💾 Cập nhật' : '💾 Lưu sản phẩm' ?>
                </button>
                <a href="product.php?<?= http_build_query(array_filter(['keyword'=>$keyword,'sort'=>$sort,'page'=>$page])) ?>"
                   class="btn btn-secondary">✖ Hủy</a>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- ======== TIÊU ĐỀ + NÚT THÊM ======== -->
    <div class="page-header">
        <h2>📦 Danh sách sản phẩm</h2>
        <?php if (!$showAdd): ?>
            <a href="product.php?action=add&<?= http_build_query(array_filter(['keyword'=>$keyword,'sort'=>$sort,'page'=>$page])) ?>"
               class="btn btn-success">➕ Thêm sản phẩm</a>
        <?php endif; ?>
    </div>

    <!-- ======== THANH TÌM KIẾM & SẮP XẾP ======== -->
    <div class="card" style="padding:20px 24px; margin-bottom:20px;">
        <form method="GET" action="product.php" class="search-form" id="searchForm">
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">

            <div style="position:relative; flex:1; min-width:200px;">
                <input type="text" name="keyword" id="keywordInput"
                       placeholder="🔍 Tìm kiếm theo tên sản phẩm..."
                       value="<?= htmlspecialchars($keyword) ?>"
                       autocomplete="off"
                       style="width:100%; padding-right:36px;">
                <span id="searchSpinner" style="display:none;position:absolute;right:10px;top:50%;
                    transform:translateY(-50%);width:16px;height:16px;border:2px solid #dde1e7;
                    border-top-color:#1a73e8;border-radius:50%;animation:spin 0.6s linear infinite;"></span>
            </div>

            <select name="sort" onchange="this.form.submit()">
                <option value="newest"     <?= $sort==='newest'     ?'selected':'' ?>>📅 Mới nhất</option>
                <option value="oldest"     <?= $sort==='oldest'     ?'selected':'' ?>>📅 Cũ nhất</option>
                <option value="price_asc"  <?= $sort==='price_asc'  ?'selected':'' ?>>💰 Giá tăng dần</option>
                <option value="price_desc" <?= $sort==='price_desc' ?'selected':'' ?>>💰 Giá giảm dần</option>
            </select>

            <button type="submit" class="btn btn-primary">Tìm kiếm</button>

            <?php if (!empty($keyword)): ?>
                <a href="product.php?sort=<?= htmlspecialchars($sort) ?>" class="btn btn-secondary">✖ Xóa lọc</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- ======== BẢNG SẢN PHẨM ======== -->
    <div class="card" style="padding:0; overflow:hidden;">
        <?php if (empty($products)): ?>
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <p><?= !empty($keyword)
                    ? 'Không tìm thấy sản phẩm nào với từ khóa "<strong>' . htmlspecialchars($keyword) . '</strong>".'
                    : 'Bạn chưa có sản phẩm nào. <a href="product.php?action=add">Thêm ngay!</a>'
                ?></p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th><a href="<?= buildUrl(['sort'=>$sort==='newest'?'oldest':'newest','page'=>1]) ?>">
                                Tên sản phẩm <?= in_array($sort,['newest','oldest'])?($sort==='newest'?'↓':'↑'):'' ?>
                            </a></th>
                            <th>Mô tả</th>
                            <th><a href="<?= buildUrl(['sort'=>$sort==='price_asc'?'price_desc':'price_asc','page'=>1]) ?>">
                                Giá <?= in_array($sort,['price_asc','price_desc'])?($sort==='price_asc'?'↑':'↓'):'' ?>
                            </a></th>
                            <th>Ngày tạo</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $i => $p): ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                            <td style="max-width:220px;color:#666;">
                                <?= htmlspecialchars(mb_substr($p['description'] ?? '', 0, 70)) ?>
                                <?= mb_strlen($p['description'] ?? '') > 70 ? '…' : '' ?>
                            </td>
                            <td class="price"><?= number_format((float)$p['price'], 0, ',', '.') ?> ₫</td>
                            <td style="white-space:nowrap;color:#888;font-size:0.85rem;">
                                <?= date('d/m/Y H:i', strtotime($p['created_at'])) ?>
                            </td>
                            <td>
                                <div class="td-actions">
                                    <a href="<?= buildUrl(['action'=>'edit','id'=>(int)$p['id']]) ?>"
                                       class="btn btn-warning btn-sm">✏️ Sửa</a>
                                    <button type="button" class="btn btn-danger btn-sm"
                                        onclick="confirmDelete(
                                            '<?= htmlspecialchars(addslashes($p['name'])) ?>',
                                            'actions/delete_product.php?id=<?= (int)$p['id'] ?>&<?= http_build_query(array_filter(['keyword'=>$keyword,'sort'=>$sort,'page'=>$page])) ?>'
                                        )">🗑️ Xóa</button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Phân trang -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination" style="padding:16px;">
                <?php if ($page > 1): ?>
                    <a href="<?= buildUrl(['page'=>$page-1]) ?>">‹</a>
                <?php else: ?>
                    <span class="disabled">‹</span>
                <?php endif; ?>

                <?php
                $sp = max(1, $page-2);
                $ep = min($totalPages, $page+2);
                ?>
                <?php if ($sp > 1): ?>
                    <a href="<?= buildUrl(['page'=>1]) ?>">1</a>
                    <?php if ($sp > 2): ?><span class="disabled">…</span><?php endif; ?>
                <?php endif; ?>

                <?php for ($i = $sp; $i <= $ep; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= buildUrl(['page'=>$i]) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($ep < $totalPages): ?>
                    <?php if ($ep < $totalPages-1): ?><span class="disabled">…</span><?php endif; ?>
                    <a href="<?= buildUrl(['page'=>$totalPages]) ?>"><?= $totalPages ?></a>
                <?php endif; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= buildUrl(['page'=>$page+1]) ?>">›</a>
                <?php else: ?>
                    <span class="disabled">›</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

</div><!-- /.container -->

<!-- ======== MODAL XÁC NHẬN XÓA ======== -->
<div id="deleteModal" style="display:none;position:fixed;inset:0;z-index:999;
    background:rgba(0,0,0,0.45);align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;padding:36px 32px;max-width:420px;width:90%;
        box-shadow:0 8px 40px rgba(0,0,0,0.18);text-align:center;animation:modalIn 0.2s ease;">
        <div style="font-size:3rem;margin-bottom:12px;">🗑️</div>
        <h3 style="font-size:1.2rem;font-weight:700;color:#333;margin-bottom:8px;">Xác nhận xóa sản phẩm</h3>
        <p style="color:#666;font-size:0.95rem;margin-bottom:6px;">Bạn có chắc muốn xóa sản phẩm:</p>
        <p id="modalProductName" style="font-weight:700;color:#ea4335;font-size:1rem;margin-bottom:20px;
            padding:8px 14px;background:#fce8e6;border-radius:8px;word-break:break-word;"></p>
        <p style="color:#999;font-size:0.85rem;margin-bottom:24px;">⚠️ Hành động này không thể hoàn tác!</p>
        <div style="display:flex;gap:12px;justify-content:center;">
            <button onclick="closeModal()" class="btn btn-secondary" style="min-width:110px;">✖ Hủy</button>
            <a id="modalConfirmBtn" href="#" class="btn btn-danger" style="min-width:110px;">🗑️ Xóa</a>
        </div>
    </div>
</div>

<style>
@keyframes spin    { to { transform: translateY(-50%) rotate(360deg); } }
@keyframes modalIn { from { transform:scale(0.85);opacity:0; } to { transform:scale(1);opacity:1; } }
</style>

<script>
/* ---- Modal xóa ---- */
function confirmDelete(name, url) {
    document.getElementById('modalProductName').textContent = name;
    document.getElementById('modalConfirmBtn').href = url;
    document.getElementById('deleteModal').style.display = 'flex';
}
function closeModal() {
    document.getElementById('deleteModal').style.display = 'none';
}
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});

/* ---- Debounce tìm kiếm ---- */
(function () {
    const input   = document.getElementById('keywordInput');
    const form    = document.getElementById('searchForm');
    const spinner = document.getElementById('searchSpinner');
    let timer = null;
    if (!input || !form) return;
    input.addEventListener('input', function () {
        spinner.style.display = 'block';
        clearTimeout(timer);
        timer = setTimeout(function () {
            spinner.style.display = 'none';
            form.querySelectorAll('input[name="page"]').forEach(el => el.remove());
            form.submit();
        }, 400);
    });
    input.addEventListener('search', function () {
        clearTimeout(timer);
        spinner.style.display = 'none';
        form.submit();
    });
})();
</script>

<?php require_once 'includes/footer.php'; ?>
