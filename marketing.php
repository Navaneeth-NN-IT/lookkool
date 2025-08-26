<?php
// Ensure this file is included within the admin panel and not accessed directly
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!defined('IS_ADMIN_PATH')) {
    // If not defined, redirect to the main admin page or show an error
    die("Direct access is not permitted.");
    // Alternatively, you could redirect them:
    // header("Location: admin.php");
    // exit();
}

// Include your PDO database connection file
require_once 'connection.php'; // Using your PDO connection file

// --- FORM HANDLING LOGIC (ADD/UPDATE/DELETE) ---

$edit_mode = false;
$offer_data = [
    'offer_id' => '', 'product_id' => '', 'offer_text' => '', 
    'coupon_code' => '', 'is_active' => 1
];

// Handle Delete Action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $offer_id_to_delete = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($offer_id_to_delete) {
        $stmt = $pdo->prepare("DELETE FROM offers WHERE offer_id = ?");
        if ($stmt->execute([$offer_id_to_delete])) {
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Offer deleted successfully!'];
        } else {
            $_SESSION['message'] = ['type' => 'danger', 'text' => 'Error deleting offer.'];
        }
    }
    header("Location: admin.php?section=marketing");
    exit();
}

// Handle Add/Update Post Request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and retrieve POST data
    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $offer_text = trim($_POST['offer_text']);
    $coupon_code = trim($_POST['coupon_code']);
    $is_active = filter_input(INPUT_POST, 'is_active', FILTER_VALIDATE_INT);
    $offer_id = filter_input(INPUT_POST, 'offer_id', FILTER_VALIDATE_INT);

    // Update existing offer
    if ($offer_id) {
        $sql = "UPDATE offers SET product_id = ?, offer_text = ?, coupon_code = ?, is_active = ? WHERE offer_id = ?";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$product_id, $offer_text, $coupon_code, $is_active, $offer_id])) {
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Offer updated successfully!'];
        } else {
            $_SESSION['message'] = ['type' => 'danger', 'text' => 'Error updating offer.'];
        }
    } 
    // Add new offer
    else {
        $sql = "INSERT INTO offers (product_id, offer_text, coupon_code, is_active) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$product_id, $offer_text, $coupon_code, $is_active])) {
            $_SESSION['message'] = ['type' => 'success', 'text' => 'New offer added successfully!'];
        } else {
            $_SESSION['message'] = ['type' => 'danger', 'text' => 'Error adding new offer.'];
        }
    }
    header("Location: admin.php?section=marketing");
    exit();
}

// Handle Edit Action (Fetch data for the form)
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $edit_mode = true;
    $offer_id_to_edit = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($offer_id_to_edit) {
        $stmt = $pdo->prepare("SELECT * FROM offers WHERE offer_id = ?");
        $stmt->execute([$offer_id_to_edit]);
        $offer_data = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// Fetch all products for the dropdown
$product_stmt = $pdo->query("SELECT product_id, product_name FROM products ORDER BY product_name ASC");
$products = $product_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all offers to display in the table
$offers_stmt = $pdo->query("SELECT o.*, p.product_name FROM offers o LEFT JOIN products p ON o.product_id = p.product_id ORDER BY o.offer_id DESC");
$offers = $offers_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- --- HTML CONTENT --- -->

<div class="container-fluid">
    <h3 class="mb-4">Manage Marketing Offers</h3>

    <?php
    // Display session messages
    if (isset($_SESSION['message'])) {
        echo '<div class="alert alert-' . htmlspecialchars($_SESSION['message']['type']) . ' alert-dismissible fade show" role="alert">';
        echo htmlspecialchars($_SESSION['message']['text']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
        unset($_SESSION['message']); // Clear message after displaying
    }
    ?>

    <!-- Add/Edit Offer Form -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><?php echo $edit_mode ? 'Edit Offer' : 'Add New Offer'; ?></h5>
        </div>
        <div class="card-body">
            <form action="admin.php?section=marketing" method="POST">
                <?php if ($edit_mode): ?>
                    <input type="hidden" name="offer_id" value="<?php echo htmlspecialchars($offer_data['offer_id']); ?>">
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="product_id" class="form-label">Associated Product</label>
                        <select class="form-select" id="product_id" name="product_id" required>
                            <option value="">Select a Product</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo $product['product_id']; ?>" <?php echo ($offer_data['product_id'] == $product['product_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($product['product_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="offer_text" class="form-label">Offer Text</label>
                        <input type="text" class="form-control" id="offer_text" name="offer_text" value="<?php echo htmlspecialchars($offer_data['offer_text']); ?>" placeholder="e.g., 25% OFF Floral Maxi" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="coupon_code" class="form-label">Coupon Code</label>
                        <input type="text" class="form-control" id="coupon_code" name="coupon_code" value="<?php echo htmlspecialchars($offer_data['coupon_code']); ?>" placeholder="e.g., FLORAL25" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="is_active" class="form-label">Status</label>
                        <select class="form-select" id="is_active" name="is_active" required>
                            <option value="1" <?php echo ($offer_data['is_active'] == 1) ? 'selected' : ''; ?>>Active</option>
                            <option value="0" <?php echo ($offer_data['is_active'] == 0) ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex justify-content-end">
                    <?php if ($edit_mode): ?>
                        <a href="admin.php?section=marketing" class="btn btn-secondary me-2">Cancel Edit</a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary"><?php echo $edit_mode ? 'Update Offer' : 'Add Offer'; ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Offers List Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Existing Offers</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Product</th>
                            <th>Offer Text</th>
                            <th>Coupon Code</th>
                            <th>Status</th>
                            <th>Date Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($offers) > 0): ?>
                            <?php foreach($offers as $row): ?>
                                <tr>
                                    <td><?php echo $row['offer_id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['product_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($row['offer_text']); ?></td>
                                    <td><?php echo htmlspecialchars($row['coupon_code']); ?></td>
                                    <td>
                                        <?php if ($row['is_active'] == 1): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date("Y-m-d H:i", strtotime($row['date_created'])); ?></td>
                                    <td>
                                        <a href="admin.php?section=marketing&action=edit&id=<?php echo $row['offer_id']; ?>" class="btn btn-sm btn-warning mb-1">Edit</a>
                                        <a href="admin.php?section=marketing&action=delete&id=<?php echo $row['offer_id']; ?>" class="btn btn-sm btn-danger mb-1" onclick="return confirm('Are you sure you want to delete this offer?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">No offers found. Add one using the form above.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
// Close the PDO connection by setting the object to null
$pdo = null;
?>