<?php
session_start();
require_once 'db.php'; // load db.php to query SQL

$ADMIN_PASS = 'matcha2026'; // admin password

// login info
if (isset($_POST['login_password'])) {
    if ($_POST['login_password'] === $ADMIN_PASS) {
        $_SESSION['is_admin'] = true; // login is password is correct 
    } 
	else {
        $login_error = "Incorrect admin password."; // incorrect password error msg
    }
}

// end session when admin clicks logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

// admin invetory duties
//only admin can can modify the db
if (!empty($_SESSION['is_admin']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
	// new product form to SQL
    if (isset($_POST['add_product'])) {
        $stmt = $pdo->prepare("INSERT INTO products (name, description, category, price, stock_quantity, image_url) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            trim($_POST['name']),
            trim($_POST['description']),
            trim($_POST['category']),
            floatval($_POST['price']),
            intval($_POST['stock_quantity']),
            trim($_POST['image_url'])
        ]);
        $flash = "Product added successfully!";
    } 
	// updating stock function
	elseif (isset($_POST['update_stock'])) {
        $stmt = $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");
        $stmt->execute([intval($_POST['stock_quantity']), intval($_POST['product_id'])]);
        $flash = "Stock updated!";
    } 
	// deleting product function
	elseif (isset($_POST['delete_product'])) {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([intval($_POST['product_id'])]);
        $flash = "Product deleted.";
    }
}
// admin sees product and orders when logged in
$products = [];
$orders = [];
if (!empty($_SESSION['is_admin'])) {
    $products = $pdo->query("SELECT * FROM products ORDER BY id ASC")->fetchAll();
    $orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC")->fetchAll(); // order sorted by most recent
}
?>
<!---incorporating admin panel in html web interface --->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | Garden State Teas</title>
    <script src="https://cdn.tailwindcss.com"></script> <!--tailwind css for clean design -->
</head>

<body class="bg-[#FAF9F6] text-stone-800 min-h-screen">

    <header class="bg-white border-b border-stone-200 px-6 py-4 flex justify-between items-center">
        <div class="flex items-center gap-2">
            <span class="text-2xl">🍵</span>
            <h1 class="text-lg font-bold text-[#3A5A40]">Garden State Teas — Admin Panel</h1>
        </div>
        <div class="flex items-center gap-4 text-sm">
            <a href="index.html" class="text-[#3A5A40] font-medium hover:underline">← Back to Storefront</a>
            <?php if (!empty($_SESSION['is_admin'])): ?> <!---display login window if admin is not logged in --->
                <a href="?logout=1" class="text-red-600 hover:underline">Logout</a>
            <?php endif; ?> <!---show prod. inventory/order info when admin logs in --->
        </div>
    </header>

    <main class="max-w-6xl mx-auto p-6">
        <?php if (empty($_SESSION['is_admin'])): ?>
            <div class="max-w-sm mx-auto mt-16 bg-white p-6 rounded-xl border border-stone-200 shadow-sm">
                <h2 class="text-xl font-bold mb-2">Owner Login</h2>
                <p class="text-xs text-stone-500 mb-4">Demo password: <code class="bg-stone-100 px-1.5 py-0.5 rounded">matcha2026</code></p>
                <?php if (!empty($login_error)): ?>
                    <p class="text-red-600 text-sm mb-3"><?= htmlspecialchars($login_error) ?></p>
                <?php endif; ?>
                <form method="POST" class="space-y-4">
                    <input type="password" name="login_password" required placeholder="Enter admin password" class="w-full border border-stone-300 rounded-lg px-3 py-2 text-sm">
                    <button type="submit" class="w-full bg-[#3A5A40] hover:bg-[#2D4732] text-white py-2 rounded-lg text-sm font-medium">Sign In</button>
                </form>
            </div>
        <?php else: ?>
            <?php if (!empty($flash)): ?>
                <div class="bg-[#E9EFE6] border border-[#3A5A40] text-[#3A5A40] px-4 py-3 rounded-lg mb-6 text-sm font-medium">
                    <?= htmlspecialchars($flash) ?>
                </div>
            <?php endif; ?>

            <!-- addin a new product to inventory -->
            <section class="bg-white p-6 rounded-xl border border-stone-200 shadow-sm mb-8">
                <h2 class="text-lg font-bold mb-4">Add New Product</h2>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <input type="hidden" name="add_product" value="1">
                    <input type="text" name="name" required placeholder="Product Name (e.g. Kyoto Genmaicha)" class="border border-stone-300 rounded-lg px-3 py-2 text-sm">
                    <select name="category" class="border border-stone-300 rounded-lg px-3 py-2 text-sm">
                        <option value="Matcha">Matcha</option>
                        <option value="Green & Oolong">Green & Oolong</option>
                        <option value="Black & Herbal">Black & Herbal</option>
                        <option value="Teaware">Teaware</option>
                    </select>
                    <input type="number" step="0.01" name="price" required placeholder="Price ($)" class="border border-stone-300 rounded-lg px-3 py-2 text-sm">
                    <input type="number" name="stock_quantity" required placeholder="Initial Stock" class="border border-stone-300 rounded-lg px-3 py-2 text-sm">
					<input type="text" name="image_url" required placeholder="Image path (e.g. images/uji-matcha.jpg)" class="border border-stone-300 rounded-lg px-3 py-2 text-sm md:col-span-2">
                    <input type="text" name="description" required placeholder="Short product description..." class="border border-stone-300 rounded-lg px-3 py-2 text-sm md:col-span-2">
                    <button type="submit" class="bg-[#3A5A40] hover:bg-[#2D4732] text-white py-2 px-4 rounded-lg text-sm font-medium">+ Add Product</button>
                </form>
            </section>

            <!-- edit inventory -->
            <section class="bg-white p-6 rounded-xl border border-stone-200 shadow-sm mb-8 overflow-x-auto">
                <h2 class="text-lg font-bold mb-4">Manage Inventory (<?= count($products) ?> Items)</h2>
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-200 text-stone-500">
                        <tr>
                            <th class="py-2">ID</th>
                            <th class="py-2">Product</th>
                            <th class="py-2">Category</th>
                            <th class="py-2">Price</th>
                            <th class="py-2">Stock</th>
                            <th class="py-2">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <?php foreach ($products as $p): ?>
                        <tr>
                            <td class="py-3"><?= $p['id'] ?></td>
                            <td class="py-3 font-medium"><?= htmlspecialchars($p['name']) ?></td>
                            <td class="py-3"><?= htmlspecialchars($p['category']) ?></td>
                            <td class="py-3">$<?= number_format($p['price'], 2) ?></td>
                            <td class="py-3">
                                <form method="POST" class="flex items-center gap-2">
                                    <input type="hidden" name="update_stock" value="1"> <!--- hidden db ID link--->
                                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                    <input type="number" name="stock_quantity" value="<?= $p['stock_quantity'] ?>" class="w-16 border border-stone-300 rounded px-2 py-1 text-xs">
                                    <button type="submit" class="bg-stone-200 hover:bg-stone-300 px-2 py-1 rounded text-xs font-medium">Save</button>
                                </form>
                            </td>
                            <td class="py-3">
                                <form method="POST" onsubmit="return confirm('Delete this product?');"> <!---prompt to confirm deletion of product--->
                                    <input type="hidden" name="delete_product" value="1">
                                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="text-red-600 hover:underline text-xs">Delete</button> <!---- delete button in red-->
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <!-- customer orders -->
            <section class="bg-white p-6 rounded-xl border border-stone-200 shadow-sm overflow-x-auto">
                <h2 class="text-lg font-bold mb-4">Customer Orders (<?= count($orders) ?>)</h2> <!---count of orders --->
                <?php if (empty($orders)): ?> <!-- checking if orders are empty-->
                    <p class="text-stone-500 text-sm">No orders placed yet.</p> <!--if empty display this message -->
                <?php else: ?> <!--if there are orders, display the below table with info-->
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-stone-200 text-stone-500">
                            <tr>
                                <th class="py-2">Order #</th>
                                <th class="py-2">Customer</th>
                                <th class="py-2">Items</th>
                                <th class="py-2">Total</th>
                                <th class="py-2">Date</th>
                            </tr>
                        </thead>
						<!-- order table setup -->
						<tbody class="divide-y divide-stone-100">
						<?php foreach ($orders as $o): ?>
						    <tr>
						    	<td class="py-3 font-bold">#<?= $o['id'] ?></td>
						        <td class="py-3"><?= htmlspecialchars($o['customer_name']) ?><br><span class="text-xs text-stone-500"><?= htmlspecialchars($o['customer_email']) ?></span></td>
						        <td class="py-3 text-xs">
						        	<?php
						            $items = json_decode($o['order_items_json'], true) ?: [];
						            foreach ($items as $item) {
						            	echo htmlspecialchars($item['name']) . " (x" . intval($item['quantity']) . ")<br>";
						                }
						            ?>
						        </td>
						        <td class="py-3 font-bold">$<?= number_format($o['total_amount'], 2) ?></td>
						        <td class="py-3 text-xs text-stone-500"><?= $o['created_at'] ?></td> <!--data and time of order recorded in sql-->
						  	</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<?php endif; ?>
			</section>
			<?php endif; ?>
		</main>
	</body>
</html>
                        