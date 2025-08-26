<?php
// Ensure this script is run within the admin context
if (!defined('IS_ADMIN_PATH')) {
    die("Direct access is not permitted.");
}
require_once 'connection.php'; // Your database connection

// --- Data Fetching for the Page ---
try {
    // Main query to fetch all coupons with their related data for the display table
    $stmt = $pdo->query("
        SELECT 
            c.*,
            (SELECT COUNT(*) FROM coupon_usage cu WHERE cu.coupon_id = c.id) as times_used,
            (SELECT COUNT(*) FROM coupon_products cp WHERE cp.coupon_id = c.id) as product_count,
            (SELECT COUNT(*) FROM coupon_categories cc WHERE cc.coupon_id = c.id) as category_count,
            (SELECT COUNT(*) FROM coupon_customers cus WHERE cus.coupon_id = c.id) as customer_count
        FROM coupons c
        ORDER BY c.created_at DESC
    ");
    $coupons = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch data for form dropdowns
    $products = $pdo->query("SELECT product_id, product_name FROM products ORDER BY product_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $categories = $pdo->query("SELECT category_id, category_name FROM categories ORDER BY category_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $customers = $pdo->query("SELECT id, name, email FROM users ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC); // Assuming 'users' table

} catch (Exception $e) {
    // A more user-friendly error for a production environment
    error_log("Coupon Page Error: " . $e->getMessage());
    die("A database error occurred. Please check the logs or contact support.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Coupon Management</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- Tom Select CSS for advanced dropdowns -->
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .card { box-shadow: 0 2px 10px rgba(0,0,0,0.05); border: none; }
        .form-label { font-weight: 500; }
        .nav-tabs .nav-link { color: #6c757d; }
        .nav-tabs .nav-link.active { color: #000; font-weight: 600; }
        .ts-control { padding: 0.375rem 0.75rem; min-height: calc(1.5em + 0.75rem + 2px); }
        .form-section { display: none; }
        .form-section.active { display: block; }
        .table th { white-space: nowrap; }
        .badge { font-size: 0.8rem; }
    </style>
</head>
<body>

<div class="container-fluid mt-4 mb-5 p-lg-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">Coupon Management</h2>
        <button id="showCreateFormBtn" class="btn btn-primary"><i class="bi bi-plus-circle-fill me-2"></i>Create New Coupon</button>
    </div>

    <!-- Success or Error Messages -->
    <div id="messages" class="mb-3"></div>

    <!-- Coupon Form (Initially Hidden) -->
    <div class="card mb-4" id="couponFormCard" style="display: none;">
        <div class="card-header bg-light">
            <h4 class="card-title mb-0" id="formTitle">Create New Coupon</h4>
        </div>
        <div class="card-body">
            <form id="couponForm">
                <input type="hidden" name="coupon_id" id="couponId">

                <!-- Tab Navigation -->
                <ul class="nav nav-tabs mb-3" id="couponTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="details-tab" data-bs-toggle="tab" data-bs-target="#details" type="button" role="tab">Core Details</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="rules-tab" data-bs-toggle="tab" data-bs-target="#rules" type="button" role="tab">Usage Rules</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="restrictions-tab" data-bs-toggle="tab" data-bs-target="#restrictions" type="button" role="tab">Restrictions</button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="couponTabContent">
                    <!-- Tab 1: Core Details -->
                    <div class="tab-pane fade show active" id="details" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="code" class="form-label">Coupon Code <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="code" name="code" placeholder="e.g., DIWALI25" required style="text-transform:uppercase">
                            </div>
                            <div class="col-md-6">
                                <label for="description" class="form-label">Description (for internal use)</label>
                                <input type="text" class="form-control" id="description" name="description" placeholder="e.g., Diwali campaign for all users">
                            </div>
                            <div class="col-md-6">
                                <label for="discount_type" class="form-label">Discount Type <span class="text-danger">*</span></label>
                                <select class="form-select" id="discount_type" name="discount_type" required>
                                    <option value="percentage">Percentage (%)</option>
                                    <option value="fixed_amount">Fixed Amount (₹)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="discount_value" class="form-label">Discount Value <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="discount_value" name="discount_value" step="0.01" min="0" required>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Usage Rules -->
                    <div class="tab-pane fade" id="rules" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="valid_from" class="form-label">Valid From (Optional)</label>
                                <input type="datetime-local" class="form-control" id="valid_from" name="valid_from">
                                <small class="form-text text-muted">Leave blank for the coupon to be active immediately.</small>
                            </div>
                            <div class="col-md-6">
                                <label for="valid_till" class="form-label">Valid Until (Optional)</label>
                                <input type="datetime-local" class="form-control" id="valid_till" name="valid_till">
                                <small class="form-text text-muted">Leave blank for no expiry date.</small>
                            </div>
                            <div class="col-md-6">
                                <label for="min_purchase_amount" class="form-label">Minimum Purchase Amount (₹)</label>
                                <input type="number" class="form-control" id="min_purchase_amount" name="min_purchase_amount" step="0.01" min="0" placeholder="e.g., 1500">
                                <small class="form-text text-muted">Leave as 0 or blank for no minimum.</small>
                            </div>
                             <div class="col-md-6">
                                <label for="max_discount_amount" class="form-label">Max Discount (₹) (for % coupons)</label>
                                <input type="number" class="form-control" id="max_discount_amount" name="max_discount_amount" step="0.01" min="0" placeholder="e.g., 500">
                                <small class="form-text text-muted">e.g., "20% off up to a maximum of ₹500".</small>
                            </div>
                            <div class="col-md-6">
                                <label for="usage_limit_total" class="form-label">Total Usage Limit</label>
                                <input type="number" class="form-control" id="usage_limit_total" name="usage_limit_total" min="1" placeholder="e.g., 100">
                                <small class="form-text text-muted">Total times this coupon can be used by anyone.</small>
                            </div>
                            <div class="col-md-6">
                                <label for="usage_limit_per_customer" class="form-label">Usage Limit Per Customer</label>
                                <input type="number" class="form-control" id="usage_limit_per_customer" name="usage_limit_per_customer" min="1" placeholder="Usually 1">
                                <small class="form-text text-muted">How many times a single customer can use this coupon.</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Tab 3: Restrictions -->
                    <div class="tab-pane fade" id="restrictions" role="tabpanel">
                        <p class="fw-bold">Which products can this coupon be applied to?</p>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="restriction_type" id="applyToAll" value="all" checked>
                            <label class="form-check-label" for="applyToAll">All Products (Site-wide)</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="restriction_type" id="applyToProducts" value="products">
                            <label class="form-check-label" for="applyToProducts">Specific Products</label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="restriction_type" id="applyToCategories" value="categories">
                            <label class="form-check-label" for="applyToCategories">Specific Categories</label>
                        </div>

                        <!-- Conditional Inputs -->
                        <div id="productSelector" class="mb-3" style="display: none;">
                            <label for="product_ids" class="form-label">Select Products</label>
                            <select id="product_ids" name="product_ids[]" multiple>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= htmlspecialchars($product['product_id']) ?>"><?= htmlspecialchars($product['product_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div id="categorySelector" class="mb-3" style="display: none;">
                            <label for="category_ids" class="form-label">Select Categories</label>
                            <select id="category_ids" name="category_ids[]" multiple>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= htmlspecialchars($category['category_id']) ?>"><?= htmlspecialchars($category['category_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <hr>
                        <p class="fw-bold">Is this coupon for specific customers?</p>
                         <div class="form-check">
                            <input class="form-check-input" type="radio" name="customer_restriction_type" id="customerAll" value="all" checked>
                            <label class="form-check-label" for="customerAll">All Customers</label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="customer_restriction_type" id="customerSpecific" value="specific">
                            <label class="form-check-label" for="customerSpecific">Specific Customers (for VIP, loyalty, or personal coupons)</label>
                        </div>
                        
                        <div id="customerSelector" style="display: none;">
                             <label for="customer_ids" class="form-label">Select Customers</label>
                             <select id="customer_ids" name="customer_ids[]" multiple>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?= htmlspecialchars($customer['id']) ?>"><?= htmlspecialchars($customer['name'] . ' (' . $customer['email'] . ')') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <hr>
                <div class="d-flex justify-content-end align-items-center">
                     <div class="form-check form-switch me-auto">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" checked>
                        <label class="form-check-label" for="is_active">Coupon is Active</label>
                    </div>
                    <button type="button" class="btn btn-secondary me-2" id="cancelBtn">Cancel</button>
                    <button type="submit" class="btn btn-success" id="saveBtn"><i class="bi bi-check-circle-fill me-2"></i>Save Coupon</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Coupons List -->
    <div class="card">
        <div class="card-header bg-light">
            <h4 class="card-title mb-0">Available Coupons</h4>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="couponsTable">
                    <thead class="table-light">
                        <tr>
                            <th>Code</th>
                            <th>Discount</th>
                            <th>Applies To</th>
                            <th>Usage</th>
                            <th>Validity</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Rows populated by JavaScript -->
                    </tbody>
                </table>
            </div>
             <div id="no-coupons-message" class="text-center p-4" style="display: none;">No coupons have been created yet.</div>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
<script>
$(document).ready(function() {
    // --- INITIALIZATION ---
    let initialCoupons = <?= json_encode($coupons) ?>;
    
    // Initialize TomSelect for advanced dropdowns
    const tsProducts = new TomSelect('#product_ids', { create: false, placeholder: 'Search for products...' });
    const tsCategories = new TomSelect('#category_ids', { create: false, placeholder: 'Search for categories...' });
    const tsCustomers = new TomSelect('#customer_ids', { create: false, placeholder: 'Search for customers by name or email...' });
    const tomSelects = [tsProducts, tsCategories, tsCustomers];

    // --- UTILITY FUNCTIONS ---
    function showMessage(message, type = 'success') {
        const messageDiv = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
        $('#messages').html(messageDiv);
        setTimeout(() => $('#messages .alert').alert('close'), 5000);
    }

    function formatDate(dateString) {
        if (!dateString || dateString === '0000-00-00 00:00:00') return 'N/A';
        const date = new Date(dateString);
        return date.toLocaleDateString('en-GB', { year: 'numeric', month: 'short', day: 'numeric' });
    }

    function resetForm() {
        $('#couponForm')[0].reset();
        $('#couponId').val('');
        $('#formTitle').text('Create New Coupon');
        
        tomSelects.forEach(ts => ts.clear());
        
        // Reset radio buttons and conditional visibility
        $('#applyToAll').prop('checked', true).trigger('change');
        $('#customerAll').prop('checked', true).trigger('change');
        $('#is_active').prop('checked', true);

        // Reset tabs to the first one
        $('#couponTab button[data-bs-target="#details"]').tab('show');
    }

    function hideForm() {
        $('#couponFormCard').slideUp();
        resetForm();
    }

    function showForm() {
        $('#couponFormCard').slideDown();
        $('#showCreateFormBtn').hide();
    }
    
    // --- RENDERING FUNCTION ---
    function renderCoupons(coupons) {
        const tableBody = $('#couponsTable tbody');
        tableBody.empty();

        if (coupons.length === 0) {
            $('#no-coupons-message').show();
            $('#couponsTable').hide();
            return;
        }

        $('#no-coupons-message').hide();
        $('#couponsTable').show();

        coupons.forEach(coupon => {
            // Discount display
            let discountDisplay = coupon.discount_type === 'percentage'
                ? `${parseFloat(coupon.discount_value).toFixed(2)}%`
                : `₹${parseFloat(coupon.discount_value).toFixed(2)}`;

            // Restriction summary
            let appliesTo = '<span class="text-success">All Products</span>';
            if (parseInt(coupon.product_count) > 0) {
                appliesTo = `${coupon.product_count} specific product(s)`;
            } else if (parseInt(coupon.category_count) > 0) {
                appliesTo = `${coupon.category_count} specific category(s)`;
            }
            if(parseInt(coupon.customer_count) > 0) {
                appliesTo += `<br><small class="text-muted">(${coupon.customer_count} customer(s))</small>`;
            }

            // Usage display
            let usage = `${coupon.times_used} used`;
            if (coupon.usage_limit_total) {
                usage = `${coupon.times_used} / ${coupon.usage_limit_total}`;
            }

            // Validity period
            let validity = `${formatDate(coupon.valid_from)} - ${formatDate(coupon.valid_till)}`;
            if (!coupon.valid_from && !coupon.valid_till) validity = 'Always active';
            else if (!coupon.valid_from) validity = `Expires ${formatDate(coupon.valid_till)}`;
            else if (!coupon.valid_till) validity = `Starts ${formatDate(coupon.valid_from)}`;

            // Status badge
            const now = new Date();
            const validTill = coupon.valid_till ? new Date(coupon.valid_till) : null;
            let status = '';
            if (!parseInt(coupon.is_active)) {
                status = '<span class="badge bg-secondary">Inactive</span>';
            } else if (validTill && validTill < now) {
                status = '<span class="badge bg-danger">Expired</span>';
            } else {
                status = '<span class="badge bg-success">Active</span>';
            }

            const row = `
                <tr>
                    <td><strong>${coupon.code}</strong><br><small class="text-muted">${coupon.description || ''}</small></td>
                    <td>${discountDisplay}</td>
                    <td>${appliesTo}</td>
                    <td>${usage}</td>
                    <td>${validity}</td>
                    <td>${status}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary edit-btn" data-id="${coupon.id}" title="Edit"><i class="bi bi-pencil-fill"></i></button>
                        <button class="btn btn-sm btn-outline-danger delete-btn" data-id="${coupon.id}" title="Delete"><i class="bi bi-trash-fill"></i></button>
                    </td>
                </tr>
            `;
            tableBody.append(row);
        });
    }

    // --- EVENT HANDLERS ---
    
    // Show/Hide create form
    $('#showCreateFormBtn').on('click', showForm);
    $('#cancelBtn').on('click', () => {
        hideForm();
        $('#showCreateFormBtn').show();
    });

    // Handle restriction type changes to show/hide selectors
    $('input[name="restriction_type"]').on('change', function() {
        $('#productSelector').toggle(this.value === 'products');
        $('#categorySelector').toggle(this.value === 'categories');
    });
     $('input[name="customer_restriction_type"]').on('change', function() {
        $('#customerSelector').toggle(this.value === 'specific');
    });

    // Handle Form Submission (Create and Update)
    $('#couponForm').on('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        // We add an 'action' field to tell the backend what to do
        const action = $('#couponId').val() ? 'update_coupon' : 'create_coupon';
        formData.append('action', action);

        $.ajax({
            url: 'ajax_handler.php', // A single handler for all coupon actions
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showMessage(response.message, 'success');
                    renderCoupons(response.data); // Server returns the updated list
                    hideForm();
                    $('#showCreateFormBtn').show();
                } else {
                    showMessage(response.message, 'danger');
                }
            },
            error: function(jqXHR) {
                showMessage(`An error occurred: ${jqXHR.responseText}`, 'danger');
            }
        });
    });

    // Handle Edit Button Click
    $(document).on('click', '.edit-btn', function() {
        const couponId = $(this).data('id');
        
        // Fetch full coupon details for editing
        $.getJSON('ajax_handler.php', { action: 'get_coupon', id: couponId }, function(response) {
            if (response.success) {
                const coupon = response.data.coupon;
                const relations = response.data.relations;

                resetForm(); // Start with a clean slate
                
                // Populate form
                $('#couponId').val(coupon.id);
                $('#formTitle').text(`Edit Coupon: ${coupon.code}`);
                $('#code').val(coupon.code);
                $('#description').val(coupon.description);
                $('#discount_type').val(coupon.discount_type);
                $('#discount_value').val(parseFloat(coupon.discount_value).toFixed(2));
                $('#valid_from').val(coupon.valid_from ? coupon.valid_from.replace(' ', 'T') : '');
                $('#valid_till').val(coupon.valid_till ? coupon.valid_till.replace(' ', 'T') : '');
                $('#min_purchase_amount').val(coupon.min_purchase_amount > 0 ? parseFloat(coupon.min_purchase_amount).toFixed(2) : '');
                $('#max_discount_amount').val(coupon.max_discount_amount > 0 ? parseFloat(coupon.max_discount_amount).toFixed(2) : '');
                $('#usage_limit_total').val(coupon.usage_limit_total);
                $('#usage_limit_per_customer').val(coupon.usage_limit_per_customer);
                $('#is_active').prop('checked', parseInt(coupon.is_active) === 1);

                // Populate restrictions
                if(relations.products && relations.products.length > 0) {
                    $('#applyToProducts').prop('checked', true).trigger('change');
                    tsProducts.setValue(relations.products);
                } else if (relations.categories && relations.categories.length > 0) {
                    $('#applyToCategories').prop('checked', true).trigger('change');
                    tsCategories.setValue(relations.categories);
                } else {
                     $('#applyToAll').prop('checked', true).trigger('change');
                }

                if(relations.customers && relations.customers.length > 0){
                    $('#customerSpecific').prop('checked', true).trigger('change');
                    tsCustomers.setValue(relations.customers);
                } else {
                    $('#customerAll').prop('checked', true).trigger('change');
                }
                
                showForm(); // Show the populated form
            } else {
                showMessage(response.message, 'danger');
            }
        });
    });

    // Handle Deletion
    $(document).on('click', '.delete-btn', function() {
        if (!confirm('Are you sure you want to permanently delete this coupon?')) return;
        
        const couponId = $(this).data('id');
        $.post('ajax_handler.php', { action: 'delete_coupon', coupon_id: couponId }, function(response) {
            if (response.success) {
                showMessage(response.message, 'info');
                renderCoupons(response.data); // Re-render with the updated list
            } else {
                showMessage(response.message, 'danger');
            }
        }, 'json').fail(function(jqXHR) {
            showMessage(`An error occurred: ${jqXHR.responseText}`, 'danger');
        });
    });

    // --- INITIAL RENDER ---
    renderCoupons(initialCoupons);
});
</script>
</body>
</html>