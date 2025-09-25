<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .content-area {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        .card {
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            border: none;
            border-radius: 0.75rem;
        }
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(45deg, #5a6fd8, #6a4190);
        }
        .table th {
            background-color: #667eea;
            color: white;
            border: none;
        }
        .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            transition: all 0.3s;
        }
        .nav-link:hover, .nav-link.active {
            color: white !important;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 0.5rem;
        }
        .stats-card {
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white;
        }
        .stats-card.success {
            background: linear-gradient(135deg, #26de81, #20bf6b);
        }
        .stats-card.warning {
            background: linear-gradient(135deg, #fed330, #f7b731);
        }
        .stats-card.info {
            background: linear-gradient(135deg, #45aaf2, #2d98da);
        }
    </style>
</head>
<body>

<?php
// Database Configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'inventory_system';

// Create connection
$conn = new mysqli($host, $username, $password);

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS $database";
$conn->query($sql);
$conn->select_db($database);

// Create tables
$tables = [
    "CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS suppliers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(20),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        sku VARCHAR(50) UNIQUE NOT NULL,
        category_id INT,
        supplier_id INT,
        quantity INT DEFAULT 0,
        min_stock INT DEFAULT 10,
        price DECIMAL(10,2),
        cost DECIMAL(10,2),
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (category_id) REFERENCES categories(id),
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
    )",
    
    "CREATE TABLE IF NOT EXISTS stock_movements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT,
        movement_type ENUM('IN', 'OUT') NOT NULL,
        quantity INT NOT NULL,
        reason VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id)
    )"
];

foreach ($tables as $table) {
    $conn->query($table);
}

// Insert sample data if tables are empty
$result = $conn->query("SELECT COUNT(*) as count FROM categories");
if ($result->fetch_assoc()['count'] == 0) {
    $sample_data = [
        "INSERT INTO categories (name, description) VALUES 
         ('Electronics', 'Electronic devices and components'),
         ('Clothing', 'Apparel and accessories'),
         ('Books', 'Books and educational materials'),
         ('Home & Garden', 'Home improvement and garden supplies')",
        
        "INSERT INTO suppliers (name, email, phone, address) VALUES 
         ('Tech Supply Co.', 'contact@techsupply.com', '123-456-7890', '123 Tech Street, Silicon Valley'),
         ('Fashion Hub', 'info@fashionhub.com', '098-765-4321', '456 Fashion Ave, New York'),
         ('Book World', 'sales@bookworld.com', '555-123-4567', '789 Library Lane, Boston')",
        
        "INSERT INTO products (name, sku, category_id, supplier_id, quantity, min_stock, price, cost, description) VALUES 
         ('Laptop Dell XPS 13', 'DELL-XPS-13-001', 1, 1, 25, 5, 999.99, 750.00, 'High-performance ultrabook'),
         ('iPhone 14', 'APPLE-IP14-001', 1, 1, 15, 3, 799.99, 650.00, 'Latest iPhone model'),
         ('Cotton T-Shirt', 'TSHIRT-COT-001', 2, 2, 100, 20, 19.99, 8.00, 'Comfortable cotton t-shirt'),
         ('Programming Book', 'BOOK-PROG-001', 3, 3, 50, 10, 49.99, 25.00, 'Learn programming fundamentals')"
    ];
    
    foreach ($sample_data as $data) {
        $conn->query($data);
    }
}

// Handle form submissions
if ($_POST) {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add_product':
            $stmt = $conn->prepare("INSERT INTO products (name, sku, category_id, supplier_id, quantity, min_stock, price, cost, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssiiiidds", $_POST['name'], $_POST['sku'], $_POST['category_id'], $_POST['supplier_id'], $_POST['quantity'], $_POST['min_stock'], $_POST['price'], $_POST['cost'], $_POST['description']);
            $stmt->execute();
            break;
            
        case 'update_stock':
            $product_id = $_POST['product_id'];
            $movement_type = $_POST['movement_type'];
            $quantity = $_POST['quantity'];
            $reason = $_POST['reason'];
            
            // Update product quantity
            if ($movement_type == 'IN') {
                $conn->query("UPDATE products SET quantity = quantity + $quantity WHERE id = $product_id");
            } else {
                $conn->query("UPDATE products SET quantity = quantity - $quantity WHERE id = $product_id");
            }
            
            // Record stock movement
            $stmt = $conn->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, reason) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isis", $product_id, $movement_type, $quantity, $reason);
            $stmt->execute();
            break;
            
        case 'delete_product':
            $conn->query("DELETE FROM products WHERE id = " . $_POST['product_id']);
            break;
    }
    
    // Redirect to prevent form resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Get current page
$page = $_GET['page'] ?? 'dashboard';

// Fetch data for dashboard
$total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$total_value = $conn->query("SELECT SUM(quantity * price) as value FROM products")->fetch_assoc()['value'] ?? 0;
$low_stock = $conn->query("SELECT COUNT(*) as count FROM products WHERE quantity <= min_stock")->fetch_assoc()['count'];
$total_categories = $conn->query("SELECT COUNT(*) as count FROM categories")->fetch_assoc()['count'];

// Fetch products
$products = $conn->query("
    SELECT p.*, c.name as category_name, s.name as supplier_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN suppliers s ON p.supplier_id = s.id 
    ORDER BY p.created_at DESC
");

$categories = $conn->query("SELECT * FROM categories ORDER BY name");
$suppliers = $conn->query("SELECT * FROM suppliers ORDER BY name");
$low_stock_products = $conn->query("SELECT * FROM products WHERE quantity <= min_stock ORDER BY quantity ASC");
$recent_movements = $conn->query("
    SELECT sm.*, p.name as product_name 
    FROM stock_movements sm 
    JOIN products p ON sm.product_id = p.id 
    ORDER BY sm.created_at DESC 
    LIMIT 10
");
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
            <div class="position-sticky pt-3">
                <div class="text-center mb-4">
                    <h4 class="text-white"><i class="fas fa-boxes me-2"></i>Inventory Pro</h4>
                </div>
                
                <ul class="nav flex-column">
                    <li class="nav-item mb-2">
                        <a class="nav-link <?= $page == 'dashboard' ? 'active' : '' ?>" href="?page=dashboard">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link <?= $page == 'products' ? 'active' : '' ?>" href="?page=products">
                            <i class="fas fa-box me-2"></i>Products
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link <?= $page == 'stock' ? 'active' : '' ?>" href="?page=stock">
                            <i class="fas fa-warehouse me-2"></i>Stock Management
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link <?= $page == 'reports' ? 'active' : '' ?>" href="?page=reports">
                            <i class="fas fa-chart-bar me-2"></i>Reports
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Main content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content-area">
            <div class="py-4">
                
                <?php if ($page == 'dashboard'): ?>
                <!-- Dashboard -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</h1>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card info">
                            <div class="card-body text-center">
                                <i class="fas fa-boxes fa-2x mb-2"></i>
                                <h3><?= $total_products ?></h3>
                                <p class="mb-0">Total Products</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card success">
                            <div class="card-body text-center">
                                <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                                <h3>$<?= number_format($total_value, 2) ?></h3>
                                <p class="mb-0">Total Value</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card warning">
                            <div class="card-body text-center">
                                <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                                <h3><?= $low_stock ?></h3>
                                <p class="mb-0">Low Stock Items</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <i class="fas fa-tags fa-2x mb-2"></i>
                                <h3><?= $total_categories ?></h3>
                                <p class="mb-0">Categories</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Low Stock Alerts -->
                <?php if ($low_stock > 0): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Low Stock Alerts</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>SKU</th>
                                                <th>Current Stock</th>
                                                <th>Min Stock</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($row = $low_stock_products->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($row['name']) ?></td>
                                                <td><?= htmlspecialchars($row['sku']) ?></td>
                                                <td><span class="badge bg-danger"><?= $row['quantity'] ?></span></td>
                                                <td><?= $row['min_stock'] ?></td>
                                                <td>
                                                    <?php if ($row['quantity'] == 0): ?>
                                                        <span class="badge bg-danger">Out of Stock</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning">Low Stock</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Recent Stock Movements -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Stock Movements</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Type</th>
                                                <th>Quantity</th>
                                                <th>Reason</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($row = $recent_movements->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($row['product_name']) ?></td>
                                                <td>
                                                    <span class="badge bg-<?= $row['movement_type'] == 'IN' ? 'success' : 'danger' ?>">
                                                        <?= $row['movement_type'] == 'IN' ? 'Stock In' : 'Stock Out' ?>
                                                    </span>
                                                </td>
                                                <td><?= $row['quantity'] ?></td>
                                                <td><?= htmlspecialchars($row['reason'] ?? 'N/A') ?></td>
                                                <td><?= date('M j, Y H:i', strtotime($row['created_at'])) ?></td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php elseif ($page == 'products'): ?>
                <!-- Products Page -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="fas fa-box me-2"></i>Products</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                        <i class="fas fa-plus me-2"></i>Add Product
                    </button>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>SKU</th>
                                        <th>Category</th>
                                        <th>Supplier</th>
                                        <th>Stock</th>
                                        <th>Price</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $products->data_seek(0); // Reset result pointer
                                    while ($row = $products->fetch_assoc()): 
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['name']) ?></td>
                                        <td><?= htmlspecialchars($row['sku']) ?></td>
                                        <td><?= htmlspecialchars($row['category_name'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($row['supplier_name'] ?? 'N/A') ?></td>
                                        <td>
                                            <span class="badge bg-<?= $row['quantity'] <= $row['min_stock'] ? 'danger' : 'success' ?>">
                                                <?= $row['quantity'] ?>
                                            </span>
                                        </td>
                                        <td>$<?= number_format($row['price'], 2) ?></td>
                                        <td>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this product?')">
                                                <input type="hidden" name="action" value="delete_product">
                                                <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <?php elseif ($page == 'stock'): ?>
                <!-- Stock Management -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="fas fa-warehouse me-2"></i>Stock Management</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#stockMovementModal">
                        <i class="fas fa-exchange-alt me-2"></i>Update Stock
                    </button>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>SKU</th>
                                        <th>Current Stock</th>
                                        <th>Min Stock</th>
                                        <th>Status</th>
                                        <th>Value</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $products->data_seek(0); // Reset result pointer
                                    while ($row = $products->fetch_assoc()): 
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['name']) ?></td>
                                        <td><?= htmlspecialchars($row['sku']) ?></td>
                                        <td><strong><?= $row['quantity'] ?></strong></td>
                                        <td><?= $row['min_stock'] ?></td>
                                        <td>
                                            <?php if ($row['quantity'] == 0): ?>
                                                <span class="badge bg-danger">Out of Stock</span>
                                            <?php elseif ($row['quantity'] <= $row['min_stock']): ?>
                                                <span class="badge bg-warning">Low Stock</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">In Stock</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>$<?= number_format($row['quantity'] * $row['price'], 2) ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <?php else: ?>
                <!-- Reports Page -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="fas fa-chart-bar me-2"></i>Reports</h1>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Stock Status Summary</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $stock_summary = $conn->query("
                                    SELECT 
                                        SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END) as out_of_stock,
                                        SUM(CASE WHEN quantity > 0 AND quantity <= min_stock THEN 1 ELSE 0 END) as low_stock,
                                        SUM(CASE WHEN quantity > min_stock THEN 1 ELSE 0 END) as in_stock
                                    FROM products
                                ")->fetch_assoc();
                                ?>
                                <canvas id="stockChart" width="400" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Top Value Products</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Total Value</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $top_products = $conn->query("
                                                SELECT name, quantity * price as total_value 
                                                FROM products 
                                                ORDER BY total_value DESC 
                                                LIMIT 5
                                            ");
                                            while ($row = $top_products->fetch_assoc()):
                                            ?>
                                            <tr>
                                                <td><?= htmlspecialchars($row['name']) ?></td>
                                                <td>$<?= number_format($row['total_value'], 2) ?></td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </main>
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_product">
                    
                    <div class="mb-3">
                        <label class="form-label">Product Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">SKU</label>
                        <input type="text" class="form-control" name="sku" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category_id">
                                <option value="">Select Category</option>
                                <?php 
                                $categories->data_seek(0);
                                while ($cat = $categories->fetch_assoc()): 
                                ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Supplier</label>
                            <select class="form-select" name="supplier_id">
                                <option value="">Select Supplier</option>
                                <?php 
                                $suppliers->data_seek(0);
                                while ($sup = $suppliers->fetch_assoc()): 
                                ?>
                                <option value="<?= $sup['id'] ?>"><?= htmlspecialchars($sup['name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Quantity</label>
                            <input type="number" class="form-control" name="quantity" value="0" min="0">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Min Stock</label>
                            <input type="number" class="form-control" name="min_stock" value="10" min="0">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Price</label>
                            <input type="number" class="form-control" name="price" step="0.01" min="0">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Cost</label>
                        <input type="number" class="form-control" name="cost" step="0.01" min="0">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Stock Movement Modal -->
<div class="modal fade" id="stockMovementModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Update Stock</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_stock">
                    
                    <div class="mb-3">
                        <label class="form-label">Product</label>
                        <select class="form-select" name="product_id" required>
                            <option value="">Select Product</option>
                            <?php 
                            $products->data_seek(0);
                            while ($prod = $products->fetch_assoc()): 
                            ?>
                            <option value="<?= $prod['id'] ?>"><?= htmlspecialchars($prod['name']) ?> (<?= htmlspecialchars($prod['sku']) ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Movement Type</label>
                            <select class="form-select" name="movement_type" required>
                                <option value="">Select Type</option>
                                <option value="IN">Stock In (+)</option>
                                <option value="OUT">Stock Out (-)</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Quantity</label>
                            <input type="number" class="form-control" name="quantity" min="1" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Reason</label>
                        <input type="text" class="form-control" name="reason" placeholder="e.g., Purchase, Sale, Adjustment">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>

<script>
// Initialize stock status chart if on reports page
<?php if ($page == 'reports'): ?>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('stockChart').getContext('2d');
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Out of Stock', 'Low Stock', 'In Stock'],
            datasets: [{
                data: [<?= $stock_summary['out_of_stock'] ?>, <?= $stock_summary['low_stock'] ?>, <?= $stock_summary['in_stock'] ?>],
                backgroundColor: [
                    '#dc3545',  // Red for out of stock
                    '#ffc107',  // Yellow for low stock
                    '#28a745'   // Green for in stock
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});
<?php endif; ?>

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.remove();
            }, 300);
        }, 5000);
    });
});

// Form validation
document.addEventListener('DOMContentLoaded', function() {
    // Add product form validation
    const addProductForm = document.querySelector('#addProductModal form');
    if (addProductForm) {
        addProductForm.addEventListener('submit', function(e) {
            const sku = document.querySelector('input[name="sku"]').value;
            const price = parseFloat(document.querySelector('input[name="price"]').value);
            const cost = parseFloat(document.querySelector('input[name="cost"]').value);
            
            if (price < cost) {
                alert('Warning: Price is lower than cost. This may result in a loss.');
            }
        });
    }
    
    // Stock movement form validation
    const stockForm = document.querySelector('#stockMovementModal form');
    if (stockForm) {
        stockForm.addEventListener('submit', function(e) {
            const movementType = document.querySelector('select[name="movement_type"]').value;
            const quantity = parseInt(document.querySelector('input[name="quantity"]').value);
            
            if (movementType === 'OUT' && quantity > 0) {
                if (!confirm('Are you sure you want to remove ' + quantity + ' items from stock?')) {
                    e.preventDefault();
                }
            }
        });
    }
});

// Search functionality
function filterTable() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toLowerCase();
    const table = document.querySelector('.table tbody');
    const rows = table.getElementsByTagName('tr');
    
    for (let i = 0; i < rows.length; i++) {
        let visible = false;
        const cells = rows[i].getElementsByTagName('td');
        
        for (let j = 0; j < cells.length; j++) {
            if (cells[j].textContent.toLowerCase().includes(filter)) {
                visible = true;
                break;
            }
        }
        
        rows[i].style.display = visible ? '' : 'none';
    }
}

// Add search input to tables
document.addEventListener('DOMContentLoaded', function() {
    const tables = document.querySelectorAll('.table');
    tables.forEach(function(table, index) {
        if (table.closest('.modal')) return; // Skip modal tables
        
        const cardHeader = table.closest('.card').querySelector('.card-header, .card-body');
        if (cardHeader && !cardHeader.querySelector('.search-input')) {
            const searchDiv = document.createElement('div');
            searchDiv.className = 'mb-3 search-input';
            searchDiv.innerHTML = `
                <div class="row">
                    <div class="col-md-4">
                        <input type="text" class="form-control" placeholder="Search..." onkeyup="filterTable()" id="searchInput">
                    </div>
                </div>
            `;
            
            if (cardHeader.classList.contains('card-header')) {
                cardHeader.insertAdjacentElement('afterend', searchDiv);
            } else {
                cardHeader.insertBefore(searchDiv, cardHeader.firstChild);
            }
        }
    });
});

// Export functionality
function exportToCSV() {
    const table = document.querySelector('.table');
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const row = [];
        const cols = rows[i].querySelectorAll('td, th');
        
        for (let j = 0; j < cols.length - 1; j++) { // Exclude last column (actions)
            row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
        }
        
        csv.push(row.join(','));
    }
    
    const csvFile = new Blob([csv.join('\n')], { type: 'text/csv' });
    const downloadLink = document.createElement('a');
    downloadLink.download = 'inventory_report.csv';
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}

// Add export button to reports page
<?php if ($page == 'reports'): ?>
document.addEventListener('DOMContentLoaded', function() {
    const header = document.querySelector('h1.h2');
    if (header) {
        const exportBtn = document.createElement('button');
        exportBtn.className = 'btn btn-outline-primary btn-sm';
        exportBtn.innerHTML = '<i class="fas fa-download me-1"></i>Export CSV';
        exportBtn.onclick = exportToCSV;
        
        const headerContainer = header.parentElement;
        headerContainer.appendChild(exportBtn);
    }
});
<?php endif; ?>

// Notification system
function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '9999';
    notification.style.minWidth = '300px';
    
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(function() {
        notification.remove();
    }, 5000);
}

// Show notification after form submissions
<?php if ($_POST): ?>
<?php if (isset($_POST['action'])): ?>
showNotification('Operation completed successfully!', 'success');
<?php endif; ?>
<?php endif; ?>

// Real-time stock level indicators
function updateStockIndicators() {
    const stockCells = document.querySelectorAll('[data-stock]');
    stockCells.forEach(function(cell) {
        const stock = parseInt(cell.dataset.stock);
        const minStock = parseInt(cell.dataset.minStock);
        
        cell.className = 'badge ';
        if (stock === 0) {
            cell.className += 'bg-danger';
        } else if (stock <= minStock) {
            cell.className += 'bg-warning';
        } else {
            cell.className += 'bg-success';
        }
    });
}

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

// Print functionality
function printReport() {
    window.print();
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + N for new product
    if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
        e.preventDefault();
        const addProductModal = document.getElementById('addProductModal');
        if (addProductModal) {
            new bootstrap.Modal(addProductModal).show();
        }
    }
    
    // Ctrl/Cmd + U for stock update
    if ((e.ctrlKey || e.metaKey) && e.key === 'u') {
        e.preventDefault();
        const stockModal = document.getElementById('stockMovementModal');
        if (stockModal) {
            new bootstrap.Modal(stockModal).show();
        }
    }
});

console.log('Inventory Management System initialized successfully!');
</script>

<?php $conn->close(); ?>
</body>
</html>