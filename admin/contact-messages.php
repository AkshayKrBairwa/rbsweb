<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';

requireAdminLogin();

$db = getDB();
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$id = $_POST['id'] ?? $_GET['id'] ?? 0;
$view = $_POST['view'] ?? $_GET['view'] ?? 0;

// Mark message as read when viewing
if ($view) {
    $stmt = $db->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
    $stmt->bind_param("i", $view);
    $stmt->execute();
}

if ($action === 'delete' && $id) {
    $stmt = $db->prepare("DELETE FROM contact_messages WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = 'Message deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete message.';
    }
    
    redirect(ADMIN_URL . '/contact-messages.php');
}

if ($action === 'mark_read' && $id) {
    $stmt = $db->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = 'Message marked as read!';
    } else {
        $_SESSION['error'] = 'Failed to update message.';
    }
    
    redirect(ADMIN_URL . '/contact-messages.php');
}

if ($action === 'mark_all_read') {
    $db->query("UPDATE contact_messages SET is_read = 1");
    $_SESSION['success'] = 'All messages marked as read!';
    redirect(ADMIN_URL . '/contact-messages.php');
}

$current_page = 'contact-messages.php';
include '../layout/admin/header.php';

$page_title = $view ? 'View Message' : 'Contact Messages';
?>

<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="page-title">Contact Messages</h1>
        
        <?php if (!$view): ?>
            <div class="btn-group">
                <a href="?action=mark_all_read" class="btn btn-outline-success">
                    <i class="fas fa-check-double me-2"></i> Mark All Read
                </a>
                <?php
                $result = $db->query("SELECT COUNT(*) as unread FROM contact_messages WHERE is_read = 0");
                $unread = $result->fetch_assoc()['unread'];
                
                if ($unread > 0):
                ?>
                    <button type="button" class="btn btn-warning">
                        <i class="fas fa-envelope me-2"></i> <?php echo $unread; ?> Unread
                    </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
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

<?php if ($view): ?>
<?php
$stmt = $db->prepare("SELECT * FROM contact_messages WHERE id = ?");
$stmt->bind_param("i", $view);
$stmt->execute();
$result = $stmt->get_result();
$message = $result->fetch_assoc();

if ($message):
?>
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 border-bottom">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h5 class="card-title mb-0">
                <i class="fas fa-envelope-open-text me-2 text-primary"></i>Message Details
            </h5>
            <div class="btn-group">
                <a href="contact-messages.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
                <a href="mailto:<?php echo htmlspecialchars($message['email']); ?>" 
                   class="btn btn-primary">
                    <i class="fas fa-reply me-1"></i> Reply
                </a>
                <a href="?action=delete&id=<?php echo $message['id']; ?>" 
                   class="btn btn-danger" 
                   onclick="return confirm('Are you sure you want to delete this message?')">
                    <i class="fas fa-trash me-1"></i> Delete
                </a>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="p-3 bg-light rounded-3">
                    <label class="form-label text-muted small fw-bold">From</label>
                    <p class="fs-5 mb-0 fw-semibold">
                        <i class="fas fa-user-circle me-2 text-primary"></i>
                        <?php echo htmlspecialchars($message['first_name'] . ' ' . $message['last_name']); ?>
                    </p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 bg-light rounded-3">
                    <label class="form-label text-muted small fw-bold">Email</label>
                    <p class="fs-5 mb-0">
                        <a href="mailto:<?php echo htmlspecialchars($message['email']); ?>" class="text-decoration-none">
                            <i class="fas fa-envelope me-2 text-primary"></i>
                            <?php echo htmlspecialchars($message['email']); ?>
                        </a>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="row g-4 mt-1">
            <div class="col-md-6">
                <div class="p-3 bg-light rounded-3">
                    <label class="form-label text-muted small fw-bold">Phone</label>
                    <p class="fs-5 mb-0">
                        <a href="tel:<?php echo htmlspecialchars($message['phone']); ?>" class="text-decoration-none">
                            <i class="fas fa-phone me-2 text-primary"></i>
                            <?php echo htmlspecialchars($message['phone']); ?>
                        </a>
                    </p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 bg-light rounded-3">
                    <label class="form-label text-muted small fw-bold">City</label>
                    <p class="fs-5 mb-0">
                        <i class="fas fa-map-marker-alt me-2 text-primary"></i>
                        <?php echo htmlspecialchars($message['city']); ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <div class="d-flex align-items-center mb-3">
                <label class="form-label text-muted small fw-bold mb-0 me-3">Service Interested In</label>
                <span class="badge bg-primary fs-6"><?php echo htmlspecialchars($message['service']); ?></span>
            </div>
            
            <div class="card bg-primary bg-opacity-10 border-primary">
                <div class="card-header bg-transparent border-primary py-2">
                    <label class="form-label text-muted small fw-bold mb-0">
                        <i class="fas fa-message me-2"></i>Message
                    </label>
                </div>
                <div class="card-body">
                    <p class="mb-0 lh-lg"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                </div>
            </div>
        </div>
        
        <div class="row g-4 mt-4">
            <div class="col-md-6">
                <div class="d-flex align-items-center text-muted">
                    <i class="fas fa-globe me-2"></i>
                    <span class="small">IP: <code><?php echo htmlspecialchars($message['ip_address']); ?></code></span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="d-flex align-items-center text-muted justify-content-md-end">
                    <i class="far fa-clock me-2"></i>
                    <span class="small">Submitted on <?php echo formatDate($message['created_at'], 'F j, Y g:i A'); ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle me-2"></i> Message not found.
    </div>
<?php endif; ?>

<?php else: ?>
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <ul class="nav nav-tabs card-header-tabs border-0" id="messagesTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active rounded-pill px-4" id="all-tab" data-bs-toggle="tab" data-bs-target="#all" type="button">
                    <i class="fas fa-inbox me-2"></i>All Messages
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill px-4" id="unread-tab" data-bs-toggle="tab" data-bs-target="#unread" type="button">
                    <i class="fas fa-envelope me-2"></i>Unread Messages
                    <?php if ($unread > 0): ?>
                        <span class="badge bg-danger ms-2"><?php echo $unread; ?></span>
                    <?php endif; ?>
                </button>
            </li>
        </ul>
    </div>
    <div class="card-body p-0">
        <div class="tab-content" id="messagesContent">
            <div class="tab-pane fade show active" id="all" role="tabpanel">
                <?php
                $result = $db->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
                $messages = [];
                while ($row = $result->fetch_assoc()) {
                    $messages[] = $row;
                }
                
                if (empty($messages)):
                ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-inbox fa-4x mb-3 opacity-50"></i>
                        <p class="mb-0">No messages found.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4 align-middle" style="width: 60px;" data-sort="number">#</th>
                                    <th class="align-middle">Name</th>
                                    <th class="align-middle">Email</th>
                                    <th class="align-middle">Service</th>
                                    <th class="d-none d-lg-table-cell align-middle" data-sort="date">Date</th>
                                    <th class="d-none d-md-table-cell align-middle">Status</th>
                                    <th class="text-end pe-4 align-middle" style="width: 140px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $serial = 1; foreach ($messages as $msg): ?>
                                <tr class="<?php echo !$msg['is_read'] ? 'table-warning' : ''; ?>">
                                    <td class="ps-4 text-muted align-middle"><?php echo $serial++; ?></td>
                                    <td class="align-middle">
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-primary bg-opacity-10 text-primary rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; flex-shrink: 0;">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <span class="text-nowrap"><?php echo htmlspecialchars($msg['first_name'] . ' ' . $msg['last_name']); ?>
                                                <?php if (!$msg['is_read']): ?>
                                                    <span class="badge bg-danger ms-2" style="font-size: 10px;">New</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="align-middle">
                                        <a href="mailto:<?php echo htmlspecialchars($msg['email']); ?>" class="text-decoration-none d-flex align-items-center">
                                            <i class="fas fa-envelope me-2 text-muted flex-shrink-0"></i>
                                            <span class="text-truncate" style="max-width: 200px;"><?php echo htmlspecialchars($msg['email']); ?></span>
                                        </a>
                                    </td>
                                    <td class="align-middle">
                                        <span class="badge bg-primary bg-opacity-10 text-primary"><?php echo htmlspecialchars($msg['service']); ?></span>
                                    </td>
                                    <td class="d-none d-lg-table-cell text-muted align-middle">
                                        <span class="d-flex align-items-center" style="white-space: nowrap;"><i class="far fa-clock me-1"></i><?php echo formatDate($msg['created_at']); ?></span>
                                    </td>
                                    <td class="d-none d-md-table-cell align-middle">
                                        <?php if ($msg['is_read']): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success">
                                                <i class="fas fa-check-circle me-1"></i>Read
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning bg-opacity-10 text-warning">
                                                <i class="fas fa-eye me-1"></i>Unread
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group btn-group-sm">
                                            <a href="?view=<?php echo $msg['id'];; ?>" class="btn btn-outline-primary" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if (!$msg['is_read']): ?>
                                                <a href="?action=mark_read&id=<?php echo $msg['id']; ?>" 
                                                   class="btn btn-outline-success" title="Mark as Read">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                            <?php endif; ?>
                                            <form method="POST" style="display:inline;" class="d-inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $msg['id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger" 
                                                        onclick="return confirm('Are you sure you want to delete this message?')" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="tab-pane fade" id="unread" role="tabpanel">
                <?php
                $stmt = $db->prepare("SELECT * FROM contact_messages WHERE is_read = 0 ORDER BY created_at DESC");
                $stmt->execute();
                $result = $stmt->get_result();
                $unread_messages = [];
                while ($row = $result->fetch_assoc()) {
                    $unread_messages[] = $row;
                }
                
                if (empty($unread_messages)):
                ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-check-circle fa-4x mb-3 opacity-50"></i>
                        <p class="mb-0">No unread messages.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4 align-middle" style="width: 60px;" data-sort="number">#</th>
                                    <th class="align-middle">Name</th>
                                    <th class="align-middle">Email</th>
                                    <th class="align-middle">Service</th>
                                    <th class="d-none d-lg-table-cell align-middle" data-sort="date">Date</th>
                                    <th class="text-end pe-4 align-middle" style="width: 140px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $serial = 1; foreach ($unread_messages as $msg): ?>
                                <tr class="table-warning">
                                    <td class="ps-4 text-muted align-middle"><?php echo $serial++; ?></td>
                                    <td class="align-middle">
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-danger bg-opacity-10 text-danger rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; flex-shrink: 0;">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <span class="text-nowrap"><?php echo htmlspecialchars($msg['first_name'] . ' ' . $msg['last_name']); ?></span>
                                        </div>
                                    </td>
                                    <td class="align-middle">
                                        <a href="mailto:<?php echo htmlspecialchars($msg['email']); ?>" class="text-decoration-none d-flex align-items-center">
                                            <i class="fas fa-envelope me-2 text-muted flex-shrink-0"></i>
                                            <span class="text-truncate" style="max-width: 200px;"><?php echo htmlspecialchars($msg['email']); ?></span>
                                        </a>
                                    </td>
                                    <td class="align-middle">
                                        <span class="badge bg-primary bg-opacity-10 text-primary"><?php echo htmlspecialchars($msg['service']); ?></span>
                                    </td>
                                    <td class="d-none d-lg-table-cell text-muted align-middle">
                                        <span class="d-flex align-items-center" style="white-space: nowrap;"><i class="far fa-clock me-1"></i><?php echo formatDate($msg['created_at']); ?></span>
                                    </td>
                                    <td class="text-end pe-4 align-middle">
                                        <div class="btn-group btn-group-sm">
                                            <a href="?view=<?php echo $msg['id']; ?>" class="btn btn-outline-primary" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?action=mark_read&id=<?php echo $msg['id']; ?>" 
                                               class="btn btn-outline-success" title="Mark as Read">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <form method="POST" style="display:inline;" class="d-inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $msg['id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger" 
                                                        onclick="return confirm('Are you sure you want to delete this message?')" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include '../layout/admin/footer.php'; ?>