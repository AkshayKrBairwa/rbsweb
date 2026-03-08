<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../app/seo_helper.php';

requireAdminLogin();

// Parameters
$page_type = $_GET['page_type'] ?? '';
$search    = trim($_GET['search'] ?? '');
$page      = max(1, (int)($_GET['page'] ?? 1));
$limit     = 50;
$offset    = ($page - 1) * $limit;

// Simple in-session lock map: page_slug => 0/1 (0=locked,1=unlocked)
if (!isset($_SESSION['seo_locks'])) {
    $_SESSION['seo_locks'] = [];
}
$seoLocks = &$_SESSION['seo_locks'];

// Handle actions (delete / toggle / update / lock-toggle)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $page_slug = trim($_POST['page_slug'] ?? '');

    // Determine lock state: default locked (0) if not set, can be toggled via lock action
    $is_unlocked = isset($seoLocks[$page_slug]) ? (int)$seoLocks[$page_slug] : 0;

    if ($action === 'lock_toggle' && $page_slug !== '') {
        $seoLocks[$page_slug] = $is_unlocked ? 0 : 1;
        redirect(ADMIN_URL . '/seo.php?' . http_build_query(['page_type' => $page_type, 'search' => $search]));
    }

    if ($action === 'delete' && $page_slug !== '' && $is_unlocked) {
        if (deleteSEOData($page_slug)) {
            $_SESSION['success'] = 'SEO record deleted successfully.';
        } else {
            $_SESSION['error'] = 'Failed to delete SEO record.';
        }
        redirect(ADMIN_URL . '/seo.php?' . http_build_query(['page_type' => $page_type, 'search' => $search]));
    }

    if ($action === 'toggle' && $page_slug !== '') {
        $is_active = (int)$_POST['is_active'] ?? 0;
        if (toggleSEOActive($page_slug, $is_active)) {
            $_SESSION['success'] = 'SEO record status updated.';
        } else {
            $_SESSION['error'] = 'Failed to update SEO record status.';
        }
        redirect(ADMIN_URL . '/seo.php?' . http_build_query(['page_type' => $page_type, 'search' => $search]));
    }

    if ($action === 'update' && $page_slug !== '' && $is_unlocked) {
        // Basic editable fields
        $seo_data = [
            'page_title'       => cleanInput($_POST['page_title'] ?? ''),
            'meta_description' => cleanInput($_POST['meta_description'] ?? ''),
            'meta_keywords'    => cleanInput($_POST['meta_keywords'] ?? ''),
            'canonical_url'    => cleanInput($_POST['canonical_url'] ?? ''),
            'og_title'         => cleanInput($_POST['og_title'] ?? ''),
            'og_description'   => cleanInput($_POST['og_description'] ?? ''),
            'og_image'         => cleanInput($_POST['og_image'] ?? ''),
        ];

        // Save without changing page_type
        if (saveSEOData($page_slug, $seo_data, $_POST['page_type'] ?? ($page_type ?: 'page'))) {
            $_SESSION['success'] = 'SEO record updated successfully.';
        } else {
            $_SESSION['error'] = 'Failed to update SEO record.';
        }
        redirect(ADMIN_URL . '/seo.php?' . http_build_query(['page_type' => $page_type, 'search' => $search]));
    }
}

// Fetch records
$records = [];
$total   = 0;

if ($search !== '') {
    // Search ignores page_type filter for simplicity; could be enhanced if needed
    $records = searchSEOData($search);
    $total   = count($records);
} else {
    $records = getAllSEOData($limit, $offset, $page_type ?: null);
    $total   = countSEOData($page_type ?: null);
}

$total_pages = max(1, (int)ceil($total / $limit));

$current_page = 'seo.php';
$page_title   = 'SEO Manager';

include '../layout/admin/header.php';
?>

<div class="page-header mb-4 d-flex justify-content-between align-items-center flex-wrap">
    <div>
        <h1 class="page-title mb-1"><i class="fas fa-search me-2"></i>SEO Manager</h1>
        <p class="text-muted mb-0">Manage per-page SEO records stored in <code>seo_data</code>. Portfolio SEO entries use <code>portfolio/&lt;slug&gt;</code>.</p>
    </div>
    <a href="seo-settings.php" class="btn btn-outline-primary mt-2 mt-md-0">
        <i class="fas fa-cog me-2"></i>Global SEO Settings
    </a>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body">
        <form class="row g-3 align-items-end" method="GET" action="seo.php">
            <div class="col-md-3">
                <label class="form-label">Page Type</label>
                <select name="page_type" class="form-select">
                    <option value="">All Types</option>
                    <option value="portfolio" <?php echo $page_type === 'portfolio' ? 'selected' : ''; ?>>Portfolio</option>
                    <option value="service" <?php echo $page_type === 'service' ? 'selected' : ''; ?>>Service</option>
                    <option value="blog" <?php echo $page_type === 'blog' ? 'selected' : ''; ?>>Blog</option>
                    <option value="page" <?php echo $page_type === 'page' ? 'selected' : ''; ?>>Page</option>
                    <option value="static" <?php echo $page_type === 'static' ? 'selected' : ''; ?>>Static</option>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label">Search (slug, title, description, keywords)</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="form-control" placeholder="e.g. portfolio/amazon-case-study">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="fas fa-search me-2"></i>Filter
                </button>
                <a href="seo.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Page Slug</th>
                    <th>Type</th>
                    <th>Title</th>
                    <th>Active</th>
                    <th>Updated</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($records)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No SEO records found.</td>
                    </tr>
                <?php else: ?>
                    <?php
                    $i = $offset + 1;
                    foreach ($records as $row):
                        $page_slug  = $row['page_slug'];
                        $is_active  = (int)($row['is_active'] ?? 1);
                        $updated_at = $row['updated_at'] ?? $row['created_at'] ?? '';
                        $is_unlocked = isset($seoLocks[$page_slug]) ? (int)$seoLocks[$page_slug] : 0;
                    ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td>
                            <code><?php echo htmlspecialchars($page_slug); ?></code>
                            <?php if (strpos($page_slug, 'portfolio/') === 0): ?>
                                <br><span class="badge bg-info">Portfolio</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($row['page_type'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($row['page_title'] ?? ''); ?></td>
                        <td>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="page_slug" value="<?php echo htmlspecialchars($page_slug); ?>">
                                <input type="hidden" name="is_active" value="<?php echo $is_active ? 0 : 1; ?>">
                                <button type="submit" class="btn btn-sm <?php echo $is_active ? 'btn-success' : 'btn-outline-secondary'; ?>">
                                    <?php if ($is_active): ?>
                                        <i class="fas fa-check"></i> Active
                                    <?php else: ?>
                                        <i class="fas fa-ban"></i> Inactive
                                    <?php endif; ?>
                                </button>
                            </form>
                        </td>
                        <td><?php echo $updated_at ? formatDate($updated_at, 'Y-m-d H:i') : '-'; ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <?php
                                // Try to guess related admin edit link for convenience
                                $editUrl = '';
                                if (strpos($page_slug, 'portfolio/') === 0) {
                                    $slug = substr($page_slug, strlen('portfolio/'));
                                    $db   = getDB();
                                    $stmt = $db->prepare('SELECT id FROM portfolio WHERE slug = ? LIMIT 1');
                                    $stmt->bind_param('s', $slug);
                                    $stmt->execute();
                                    $res = $stmt->get_result();
                                    if ($rowP = $res->fetch_assoc()) {
                                        $editUrl = ADMIN_URL . '/portfolio.php?action=edit&id=' . $rowP['id'];
                                    }
                                    $stmt->close();
                                }
                                ?>
                                <?php if ($editUrl): ?>
                                    <a href="<?php echo $editUrl; ?>" class="btn btn-sm btn-outline-primary" title="Edit related item">
                                        <i class="fas fa-link"></i>
                                    </a>
                                <?php endif; ?>

                                <!-- Lock / Unlock toggle -->
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="lock_toggle">
                                    <input type="hidden" name="page_slug" value="<?php echo htmlspecialchars($page_slug); ?>">
                                    <button type="submit" class="btn btn-sm <?php echo $is_unlocked ? 'btn-outline-success' : 'btn-outline-secondary'; ?>" title="<?php echo $is_unlocked ? 'Unlocked: you can edit/delete' : 'Locked: read-only'; ?>">
                                        <?php if ($is_unlocked): ?>
                                            <i class="fas fa-lock-open"></i>
                                        <?php else: ?>
                                            <i class="fas fa-lock"></i>
                                        <?php endif; ?>
                                    </button>
                                </form>

                                <!-- Edit SEO modal trigger (only enabled when unlocked) -->
                                <button type="button"
                                        class="btn btn-sm btn-warning btn-edit-seo"
                                        <?php echo $is_unlocked ? '' : 'disabled'; ?>
                                        data-bs-toggle="modal"
                                        data-bs-target="#seoEditModal"
                                        data-page-slug="<?php echo htmlspecialchars($page_slug); ?>"
                                        data-page-type="<?php echo htmlspecialchars($row['page_type'] ?? ''); ?>"
                                        data-page-title="<?php echo htmlspecialchars($row['page_title'] ?? ''); ?>"
                                        data-meta-description="<?php echo htmlspecialchars($row['meta_description'] ?? ''); ?>"
                                        data-meta-keywords="<?php echo htmlspecialchars($row['meta_keywords'] ?? ''); ?>"
                                        data-canonical-url="<?php echo htmlspecialchars($row['canonical_url'] ?? ''); ?>"
                                        data-og-title="<?php echo htmlspecialchars($row['og_title'] ?? ''); ?>"
                                        data-og-description="<?php echo htmlspecialchars($row['og_description'] ?? ''); ?>"
                                        data-og-image="<?php echo htmlspecialchars($row['og_image'] ?? ''); ?>"
                                        title="Edit SEO">
                                    <i class="fas fa-edit"></i>
                                </button>

                                <form method="POST" onsubmit="return confirm('Delete this SEO record only? Related portfolio/blog/service will NOT be deleted.');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="page_slug" value="<?php echo htmlspecialchars($page_slug); ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" <?php echo $is_unlocked ? '' : 'disabled'; ?>>
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($search === '' && $total_pages > 1): ?>
<nav aria-label="SEO pagination" class="mt-3">
    <ul class="pagination">
        <?php for ($p = 1; $p <= $total_pages; $p++): ?>
            <li class="page-item <?php echo $p === $page ? 'active' : ''; ?>">
                <a class="page-link" href="seo.php?<?php echo http_build_query(['page_type' => $page_type, 'search' => $search, 'page' => $p]); ?>">
                    <?php echo $p; ?>
                </a>
            </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>

<!-- SEO Edit Modal (compact, always-visible footer) -->
<div class="modal fade" id="seoEditModal" tabindex="-1" aria-labelledby="seoEditModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" action="seo.php">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title" id="seoEditModalLabel">
            <i class="fas fa-search me-2"></i> Edit SEO
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body py-3">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="page_slug" id="seo_page_slug">
          <input type="hidden" name="page_type" id="seo_page_type">

          <div class="mb-2">
            <label class="form-label small text-muted mb-1">Page Slug</label>
            <input type="text" class="form-control form-control-sm" id="seo_page_slug_display" disabled>
          </div>

          <div class="mb-2">
            <label class="form-label">SEO Title</label>
            <input type="text" name="page_title" id="seo_page_title" class="form-control" placeholder="Custom title for search engines">
          </div>

          <div class="mb-2">
            <label class="form-label">Meta Description</label>
            <textarea name="meta_description" id="seo_meta_description" class="form-control" rows="2" placeholder="Short summary for search results"></textarea>
          </div>

          <div class="mb-2">
            <label class="form-label">Meta Keywords</label>
            <input type="text" name="meta_keywords" id="seo_meta_keywords" class="form-control" placeholder="keyword1, keyword2">
          </div>

          <div class="mb-2">
            <label class="form-label">Canonical URL</label>
            <input type="text" name="canonical_url" id="seo_canonical_url" class="form-control" placeholder="https://example.com/your-page">
          </div>

          <hr class="my-3">
          <h6 class="mb-2"><i class="fab fa-facebook me-1"></i> Open Graph</h6>

          <div class="mb-2">
            <label class="form-label">OG Title</label>
            <input type="text" name="og_title" id="seo_og_title" class="form-control" placeholder="Social share title">
          </div>

          <div class="mb-2">
            <label class="form-label">OG Description</label>
            <textarea name="og_description" id="seo_og_description" class="form-control" rows="2" placeholder="Social share description"></textarea>
          </div>

          <div class="mb-1">
            <label class="form-label">OG Image URL</label>
            <input type="text" name="og_image" id="seo_og_image" class="form-control" placeholder="https://example.com/image.jpg">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-save me-1"></i> Save SEO
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Populate SEO edit modal from row data attributes
document.addEventListener('DOMContentLoaded', function () {
  var modal = document.getElementById('seoEditModal');
  var slugInput = document.getElementById('seo_page_slug');
  var slugDisplay = document.getElementById('seo_page_slug_display');
  var typeInput = document.getElementById('seo_page_type');
  var titleInput = document.getElementById('seo_page_title');
  var metaDescInput = document.getElementById('seo_meta_description');
  var metaKeywordsInput = document.getElementById('seo_meta_keywords');
  var canonicalInput = document.getElementById('seo_canonical_url');
  var ogTitleInput = document.getElementById('seo_og_title');
  var ogDescInput = document.getElementById('seo_og_description');
  var ogImageInput = document.getElementById('seo_og_image');

  document.querySelectorAll('.btn-edit-seo').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var pageSlug = this.getAttribute('data-page-slug') || '';
      var pageType = this.getAttribute('data-page-type') || '';
      var pageTitle = this.getAttribute('data-page-title') || '';
      var metaDescription = this.getAttribute('data-meta-description') || '';
      var metaKeywords = this.getAttribute('data-meta-keywords') || '';
      var canonicalUrl = this.getAttribute('data-canonical-url') || '';
      var ogTitle = this.getAttribute('data-og-title') || '';
      var ogDescription = this.getAttribute('data-og-description') || '';
      var ogImage = this.getAttribute('data-og-image') || '';

      slugInput.value = pageSlug;
      slugDisplay.value = pageSlug;
      typeInput.value = pageType;
      titleInput.value = pageTitle;
      metaDescInput.value = metaDescription;
      metaKeywordsInput.value = metaKeywords;
      canonicalInput.value = canonicalUrl;
      ogTitleInput.value = ogTitle;
      ogDescInput.value = ogDescription;
      ogImageInput.value = ogImage;
    });
  });
});
</script>

<?php include '../layout/admin/footer.php'; ?>
