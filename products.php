<?php

if (!defined('IS_ADMIN_PATH')) {
    // If not defined, redirect to the main admin page or show an error
    die("Direct access is not permitted.");
    // Alternatively, you could redirect them:
    // header("Location: admin.php");
    // exit();
}
require 'connection.php';
// Fetch categories for the edit modal
$categories = $pdo->query("SELECT category_id, category_name FROM categories ORDER BY category_name ASC")->fetchAll(PDO::FETCH_ASSOC);
// Fetch products, ordered by priority for initial display
$query = "SELECT p.product_id, p.product_name, p.is_active, p.priority FROM products p ORDER BY p.priority ASC, p.product_name ASC";
$products = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Product Management</title>
    
    <!-- CSS LIBRARIES -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    <script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>

    <!-- PAGE-SPECIFIC STYLES -->
    <style>
        body { background-color: #f8f9fa; }
        .main-layout { display: flex; height: calc(100vh - 20px); gap: 20px; margin: 10px; }
        .product-list-panel { flex: 0 0 350px; display: flex; flex-direction: column; }
        .product-list { overflow-y: auto; flex-grow: 1; }
        .list-group-item { cursor: grab; }
        .ui-sortable-helper { cursor: grabbing; box-shadow: 0 4px 8px rgba(0,0,0,0.2); }
        .list-group-item.active { background-color: #470b49; color: white; border-color: #470b49; cursor: default; }
        .details-panel { flex-grow: 1; display: flex; flex-direction: column; }
        .details-panel .card-body { overflow-y: auto; }
        .image-gallery-item { position: relative; display: inline-block; margin-bottom: 5px; }
        .image-thumbnail { width: 50px; height: 50px; object-fit: cover; border-radius: .25rem; margin-right: 5px; }
        .delete-image-btn { position: absolute; top: -5px; right: 0px; background-color: rgba(220, 53, 69, 0.8); color: white; border: none; border-radius: 50%; width: 20px; height: 20px; font-size: 12px; display: none; align-items: center; justify-content: center; line-height: 1; cursor: pointer; }
        .image-gallery-item:hover .delete-image-btn { display: inline-flex; }
        #variant-details-placeholder { display: flex; align-items: center; justify-content: center; height: 100%; color: #6c757d; }
        .stock-input { width: 70px; text-align: center; } /* Style for the new stock input */
        .add-images-btn { display: none; } /* Hide the file input */
    </style>
</head>
<body>

<div class="main-layout">
    <!-- MASTER LIST (LEFT) -->
    <div class="card product-list-panel">
        <div class="card-header"><h5 class="mb-0">Products (Drag to Reorder)</h5></div>
        <div class="p-3"><input type="text" id="searchInput" class="form-control" placeholder="Search products..."></div>
        <div class="list-group list-group-flush product-list">
            <?php foreach ($products as $product): ?>
                <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" data-product-id="<?= $product['product_id'] ?>">
                    <span><i class="fas fa-grip-vertical me-2 text-muted" title="Drag to reorder"></i><?= htmlspecialchars($product['product_name']) ?></span>
                    <span class="badge bg-<?= $product['is_active'] ? 'success' : 'danger' ?> rounded-pill"><?= $product['is_active'] ? 'Active' : 'Inactive' ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- DETAIL VIEW (RIGHT) -->
    <div class="card details-panel" id="variant-details-panel">
        <div class="card-body" id="variant-details-placeholder">
            <div><i class="fas fa-arrow-left fs-3 me-2"></i><span class="fs-5">Select a product to view its variants</span></div>
        </div>
    </div>
</div>

<!-- All Modals for this page -->
<!-- MODAL: Edit Product -->
<div class="modal fade" id="productModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="productForm">
                <div class="modal-header"><h5 class="modal-title" id="productModalTitle">Edit Product</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="product_id" id="productId">
                    <div class="mb-3"><label for="productName" class="form-label">Product Name</label><input type="text" class="form-control" id="productName" name="product_name" required></div>
                    <div class="mb-3"><label for="productDescription" class="form-label">Description</label><textarea class="form-control" id="productDescription" name="description" rows="3"></textarea></div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label for="productMrp" class="form-label">MRP (Original Price)</label><input type="number" class="form-control" id="productMrp" name="mrp" step="0.01" required></div>
                        <div class="col-md-6 mb-3"><label for="productPrice" class="form-label">Base Price (Selling Price)</label><input type="number" class="form-control" id="productPrice" name="base_price" step="0.01" required></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label for="productLabel" class="form-label">Label</label><input type="text" class="form-control" id="productLabel" name="label" placeholder="e.g., Trending, Hot"></div>
                        <div class="col-md-6 mb-3"><label for="productPriority" class="form-label">Priority</label><input type="number" class="form-control" id="productPriority" name="priority" required></div>
                    </div>
                     <div class="row">
                        <div class="col-md-6 mb-3"><label for="productCategory" class="form-label">Category</label><select class="form-select" id="productCategory" name="category_id" required><?php foreach ($categories as $category): ?><option value="<?= $category['category_id'] ?>"><?= htmlspecialchars($category['category_name']) ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-6 mb-3"><label for="productStatus" class="form-label">Status</label><select class="form-select" id="productStatus" name="is_active" required><option value="1">Active</option><option value="0">Inactive</option></select></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-primary">Save Changes</button></div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: Add Variant by Color -->
<div class="modal fade" id="bulkVariantModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="bulkVariantForm" enctype="multipart/form-data">
                <div class="modal-header"><h5 class="modal-title">Add Variant by Color</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="product_id" id="bulkVariantProductId">
                    <div class="row">
                        <div class="col-md-6 mb-3"><label for="bulkVariantColor" class="form-label">Color</label><input type="text" class="form-control" id="bulkVariantColor" name="color" required></div>
                        <div class="col-md-6 mb-3"><label for="bulkVariantHex" class="form-label">Hex Code</label><input type="text" class="form-control" id="bulkVariantHex" name="hexcode" placeholder="#FFFFFF"></div>
                    </div>
                    <div class="mb-3"><label for="bulkVariantImages" class="form-label">Images for this Color (Optional)</label><input type="file" class="form-control" id="bulkVariantImages" name="images[]" multiple></div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="mb-0">Available Sizes & Stock</h6>
                        <button type="button" class="btn btn-sm btn-outline-success" id="addSizeBtn"><i class="fas fa-plus"></i> Add Size</button>
                    </div>
                    <div id="sizeStockContainer"></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-primary">Save All Variants</button></div>
            </form>
        </div>
    </div>
</div>

<!-- JAVASCRIPT LIBRARIES -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.js"></script>

<!-- PAGE-SPECIFIC JAVASCRIPT -->
<script>
$(document).ready(function() {
    let currentProductId = null;
    const variantDetailsPanel = $('#variant-details-panel');

    // Drag-and-Drop functionality
    $(".product-list").sortable({
        axis: 'y',
        update: function(event, ui) {
            const productOrder = $(this).sortable('toArray', { attribute: 'data-product-id' });
            $.ajax({
                url: 'update_priority.php', type: 'POST', data: { product_ids: productOrder }, dataType: 'json',
                success: (r) => { if (!r.success) { alert('Error: ' + r.message); $(".product-list").sortable('cancel'); } },
                error: () => { alert('Server error while saving order.'); $(".product-list").sortable('cancel'); }
            });
        }
    }).disableSelection();

    // Load variants for a selected product
    function loadVariants(productId) {
        currentProductId = productId;
        variantDetailsPanel.html('<div class="d-flex justify-content-center align-items-center h-100"><div class="spinner-border" role="status"></div></div>');
        $.ajax({
            url: 'get_variants.php', type: 'GET', data: { product_id: productId }, dataType: 'json',
            success: (r) => { (r && r.success) ? renderVariantPanel(r) : variantDetailsPanel.html(`<div class="alert alert-danger m-3">${r.message || 'Could not load variants.'}</div>`); },
            error: () => variantDetailsPanel.html('<div class="alert alert-danger m-3">A server error occurred.</div>')
        });
    }

    $('.product-list').on('click', '.list-group-item', function() {
        if ($(this).hasClass('ui-sortable-helper')) return;
        $('.list-group-item').removeClass('active');
        $(this).addClass('active');
        loadVariants($(this).data('product-id'));
    });

    // Render the details panel with variants and new controls
    function renderVariantPanel(data) {
        let html = `
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Variants for: ${data.product.product_name}</h5>
                <div>
                    <button class="btn btn-outline-primary btn-sm edit-product-btn"><i class="fas fa-edit"></i> Edit</button>
                    <button class="btn btn-outline-danger btn-sm delete-product-btn" data-product-id="${data.product.product_id}" data-product-name="${data.product.product_name}"><i class="fas fa-trash"></i> Delete</button>
                    <button class="btn btn-primary btn-sm" id="addNewVariantBtn"><i class="fas fa-plus"></i> Add Variant by Color</button>
                </div>
            </div>
            <div class="card-body" style="overflow-y: auto;">
                <table class="table table-sm table-hover align-middle">
                    <thead><tr><th>Images</th><th>Color</th><th>Size</th><th>Stock</th><th>Actions</th></tr></thead>
                    <tbody>`;
        if (data.variants && data.variants.length > 0) {
            data.variants.forEach(v => {
                let imagesHtml = v.images && v.images.length > 0
                    ? v.images.map(img => `<div class="image-gallery-item"><img src="${img.image_path}" class="image-thumbnail"><button class="delete-image-btn" data-image-id="${img.image_id}">×</button></div>`).join('')
                    : '<span class="text-muted small">No images</span>';
                
                html += `<tr data-variant-id="${v.variant_id}">
                            <td class="image-cell">${imagesHtml}</td>
                            <td><div style="display:inline-block; width:12px; height:12px; border-radius:50%; background-color:${v.hexcode || '#ccc'}; border: 1px solid #666; margin-right:5px;"></div>${v.color}</td>
                            <td>${v.size}</td>
                            <td><input type="number" class="form-control form-control-sm stock-input" value="${v.stock_count}" data-variant-id="${v.variant_id}" /></td>
                            <td>
                                <label for="add-images-${v.variant_id}" class="btn btn-outline-success btn-sm" title="Add Images to this variant"> <i class="fas fa-plus"></i> </label>
                                <input type="file" id="add-images-${v.variant_id}" class="add-images-btn" data-variant-id="${v.variant_id}" multiple />
                                <button class="btn btn-outline-danger btn-sm delete-variant-btn" data-variant-id="${v.variant_id}" title="Delete this size"><i class="fas fa-trash"></i></button>
                            </td>
                         </tr>`;
            });
        } else {
            html += '<tr><td colspan="5" class="text-center p-4">No variants found. Click "Add Variant by Color" to create one.</td></tr>';
        }
        html += `</tbody></table></div>`;
        variantDetailsPanel.html(html);
        variantDetailsPanel.find('.edit-product-btn').data('product', data.product);
    }
    
    // --- EVENT HANDLERS ---
    $('#searchInput').on('keyup', function() {
        const query = $(this).val().toLowerCase();
        $('.product-list .list-group-item').filter(function() { $(this).toggle($(this).text().toLowerCase().indexOf(query) > -1); });
    });

    variantDetailsPanel.on('click', '.edit-product-btn', function() {
        const productData = $(this).data('product');
        $('#productModalTitle').text('Edit Product: ' + productData.product_name);
        $('#productId').val(productData.product_id);
        $('#productName').val(productData.product_name);
        $('#productDescription').val(productData.description);
        $('#productPrice').val(parseFloat(productData.base_price).toFixed(2));
        $('#productMrp').val(parseFloat(productData.mrp).toFixed(2));
        $('#productLabel').val(productData.label);
        $('#productPriority').val(productData.priority);
        $('#productCategory').val(productData.category_id);
        $('#productStatus').val(productData.is_active);
        $('#productModal').modal('show');
    });

    variantDetailsPanel.on('click', '.delete-product-btn', function() {
        const productId = $(this).data('product-id'); const productName = $(this).data('product-name');
        if (!confirm(`Permanently delete "${productName}" and all its variants? This cannot be undone.`)) return;
        $.ajax({
            url: 'delete_product.php', type: 'POST', data: { product_id: productId }, dataType: 'json',
            success: (r) => { r.success ? (alert('Product deleted.'), window.location.reload()) : alert('Error: ' + r.message); },
            error: () => alert('Server error deleting product.')
        });
    });

    // --- FIX: ADDED EVENT HANDLER FOR DELETING A SINGLE VARIANT ---
    variantDetailsPanel.on('click', '.delete-variant-btn', function() {
        const variantId = $(this).data('variant-id');
        if (!confirm('Are you sure you want to delete this specific variant (e.g., Size L)? This will also delete any images attached ONLY to this variant.')) return;
        
        const button = $(this);
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>');

        $.ajax({
            url: 'delete_variant.php', // IMPORTANT: You must create this PHP file on your server.
            type: 'POST',
            data: { variant_id: variantId },
            dataType: 'json',
            success: (r) => {
                if (r.success) {
                    alert('Variant deleted successfully.');
                    loadVariants(currentProductId); // The easiest way to refresh the list
                } else {
                    alert('Error: ' + (r.message || 'Could not delete the variant.'));
                    button.prop('disabled', false).html('<i class="fas fa-trash"></i>');
                }
            },
            error: () => {
                alert('A server error occurred while trying to delete the variant.');
                button.prop('disabled', false).html('<i class="fas fa-trash"></i>');
            }
        });
    });
    
    variantDetailsPanel.on('blur', '.stock-input', function() {
        const input = $(this);
        const variantId = input.data('variant-id');
        const newStock = input.val();
        input.prop('disabled', true).css('opacity', 0.5);
        $.ajax({
            url: 'update_stock.php', type: 'POST',
            data: { variant_id: variantId, stock_count: newStock }, dataType: 'json',
            success: (r) => { if (!r.success) { alert('Error: ' + r.message); input.val(r.original_stock || 0); } },
            error: () => alert('Server error updating stock.'),
            complete: () => input.prop('disabled', false).css('opacity', 1)
        });
    });

    variantDetailsPanel.on('change', '.add-images-btn', function(e) {
        const variantId = $(this).data('variant-id');
        const files = e.target.files; if (!files.length) return;
        const formData = new FormData();
        formData.append('variant_id', variantId);
        for (let i = 0; i < files.length; i++) { formData.append('images[]', files[i]); }
        const imageCell = $(this).closest('tr').find('.image-cell');
        imageCell.html('<div class="spinner-border spinner-border-sm" role="status"></div>');
        $.ajax({
            url: 'add_images_to_variant.php', type: 'POST', data: formData,
            processData: false, contentType: false, dataType: 'json',
            success: (r) => { r.success ? loadVariants(currentProductId) : (alert('Error: ' + r.message), loadVariants(currentProductId)); },
            error: () => { alert('Server error adding images.'); loadVariants(currentProductId); }
        });
    });

    variantDetailsPanel.on('click', '.delete-image-btn', function() {
        if (!confirm('Are you sure you want to delete this specific image?')) return;
        const imageId = $(this).data('image-id');
        const imageItem = $(this).closest('.image-gallery-item');
        $.ajax({
            url: 'delete_image.php', 
            type: 'POST',
            data: { image_id: imageId },
            dataType: 'json',
            success: function(r) {
                if (r.success) {
                    imageItem.fadeOut(300, () => imageItem.remove());
                } else {
                    alert('Error deleting image: ' + r.message);
                }
            },
            error: () => alert('Server error while deleting image.')
        });
    });
    
    // Bulk Variant Modal Logic
    variantDetailsPanel.on('click', '#addNewVariantBtn', function() {
        $('#bulkVariantForm')[0].reset();
        $('#bulkVariantProductId').val(currentProductId);
        $('#sizeStockContainer').empty(); addSizeRow();
        $('#bulkVariantModal').modal('show');
    });

    function addSizeRow() {
        $('#sizeStockContainer').append(`<div class="row align-items-center mb-2 dynamic-size-row"><div class="col-5"><input type="text" class="form-control" name="sizes[]" placeholder="e.g., M, L" required></div><div class="col-5"><input type="number" class="form-control" name="stocks[]" placeholder="Stock Count" required></div><div class="col-2"><button type="button" class="btn btn-sm btn-outline-danger remove-size-btn"><i class="fas fa-times"></i></button></div></div>`);
    }
    $('#addSizeBtn').on('click', addSizeRow);
    $('#sizeStockContainer').on('click', '.remove-size-btn', function() {
        if ($('.dynamic-size-row').length > 1) { $(this).closest('.dynamic-size-row').remove(); } 
        else { alert("You must have at least one size."); }
    });

    // --- FORM SUBMISSIONS ---
    $('#productForm').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: 'update_product.php', type: 'POST', data: $(this).serialize(), dataType: 'json',
            success: (r) => { r.success ? (alert('Product updated!'), window.location.reload()) : alert('Error: ' + r.message); },
            error: () => alert('Server error updating product.')
        });
    });
    
    $('#bulkVariantForm').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: 'add_bulk_variants.php', type: 'POST', data: new FormData(this), processData: false, contentType: false, dataType: 'json',
            success: (r) => { r.success ? (alert('Variants added!'), $('#bulkVariantModal').modal('hide'), loadVariants(currentProductId)) : alert('Error: ' + r.message); },
            error: () => alert('Server error saving variants.')
        });
    });
});


</script>

</body>
</html>