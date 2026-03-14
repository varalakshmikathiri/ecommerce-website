<?php
session_start();

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../includes/db.php';

$user_id = $_SESSION['user_id'];

/* ================= ADD TO CART ================= */
if (isset($_POST['add_to_cart'])) {

    $product_id = (int)$_POST['product_id'];
    $quantity   = isset($_POST['quantity']) && $_POST['quantity'] > 0 ? (int)$_POST['quantity'] : 1;

    // Check if product already in cart
    $stmt = $conn->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($item) {
        // Increase quantity
        $newQty = $item['quantity'] + $quantity;
        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$newQty, $user_id, $product_id]);
    } else {
        // Insert new product
        $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $product_id, $quantity]);
    }

    header("Location: cart.php");
    exit();
}

/* ================= REMOVE ITEM ================= */
if (isset($_POST['remove_from_cart'])) {
    $product_id = (int)$_POST['product_id'];

    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);

    header("Location: cart.php");
    exit();
}

/* ================= UPDATE QUANTITY ================= */
if (isset($_POST['update_quantity'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity   = (int)$_POST['quantity'];

    if ($quantity < 1) {
        // If quantity is 0 → remove item
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
    } else {
        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$quantity, $user_id, $product_id]);
    }

    header("Location: cart.php");
    exit();
}

/* ================= FETCH CART ITEMS ================= */
$stmt = $conn->prepare("
    SELECT cart.product_id, products.name, products.price, cart.quantity
    FROM cart
    JOIN products ON cart.product_id = products.id
    WHERE cart.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_cost = 0;
?>

<!DOCTYPE html>
<html>
<head>
<title>My Cart</title>
<link rel="stylesheet" href="../css/style.css">
<style>
.cart-container {
    max-width: 800px;
    margin: 20px auto;
    padding: 20px;
    background: #f9f9f9;
    border: 1px solid #ddd;
    border-radius: 8px;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    padding: 10px;
    border-bottom: 1px solid #ccc;
    text-align: center;
}
button {
    padding: 5px 10px;
    background: red;
    color: white;
    border: none;
    cursor: pointer;
}
.update-btn {
    background: green;
}
</style>
</head>

<body>

<div class="cart-container">
<h2>🛒 My Shopping Cart</h2>

<table>
<tr>
    <th>Product</th>
    <th>Price</th>
    <th>Quantity</th>
    <th>Total</th>
    <th>Action</th>
</tr>

<?php foreach ($cart_items as $item): 
    $item_total = $item['price'] * $item['quantity'];
    $total_cost += $item_total;
?>
<tr>
    <td><?= htmlspecialchars($item['name']); ?></td>
    <td>₹<?= number_format($item['price'], 2); ?></td>

    <!-- Update Quantity -->
    <td>
        <form method="POST">
            <input type="hidden" name="product_id" value="<?= $item['product_id']; ?>">
            <input type="number" name="quantity" value="<?= $item['quantity']; ?>" min="1">
            <button type="submit" name="update_quantity" class="update-btn">Update</button>
        </form>
    </td>

    <td>₹<?= number_format($item_total, 2); ?></td>

    <!-- Remove Item -->
    <td>
        <form method="POST">
            <input type="hidden" name="product_id" value="<?= $item['product_id']; ?>">
            <button type="submit" name="remove_from_cart">Remove</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>

</table>

<h3>Total Cost: ₹<?= number_format($total_cost, 2); ?></h3>

</div>

</body>
</html>