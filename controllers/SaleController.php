<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/Models.php';

requireLogin();

$action = $_GET['action'] ?? '';
$saleModel     = new SaleModel($conn);
$invModel      = new InventoryModel($conn);
$customerModel = new CustomerModel($conn);

// Process new sale
if ($action === 'process' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cartJson = $_POST['cart_data'] ?? '[]';
    $cart = json_decode($cartJson, true);

    if (empty($cart)) {
        setFlash('error', 'Cart is empty.');
        redirect(BASE_URL . '/views/pos/index.php');
    }

    $customer_id     = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
    $subtotal        = (float)$_POST['subtotal_val'];
    $tax_rate        = (float)$_POST['tax_rate'];
    $tax_amount      = (float)$_POST['tax_amount_val'];
    $discount_amount = (float)$_POST['discount_val'];
    $total_amount    = (float)$_POST['total_val'];
    $amount_paid     = (float)$_POST['amount_paid'];
    $change_amount   = (float)$_POST['change_val'];
    $payment_method  = esc($conn, $_POST['payment_method'] ?? 'cash');
    $notes           = esc($conn, $_POST['notes'] ?? '');

    if ($amount_paid < $total_amount) {
        setFlash('error', 'Insufficient payment amount.');
        redirect(BASE_URL . '/views/pos/index.php');
    }

    $invoice = generateInvoice();

    $saleData = [
        'invoice_number'  => $invoice,
        'customer_id'     => $customer_id,
        'cashier_id'      => $_SESSION['user_id'],
        'subtotal'        => $subtotal,
        'tax_rate'        => $tax_rate,
        'tax_amount'      => $tax_amount,
        'discount_amount' => $discount_amount,
        'total_amount'    => $total_amount,
        'amount_paid'     => $amount_paid,
        'change_amount'   => $change_amount,
        'payment_method'  => $payment_method,
        'notes'           => $notes,
    ];

    $items = array_map(fn($i) => [
        'product_id'   => $i['product_id'],
        'product_name' => $i['product_name'],
        'barcode'      => $i['barcode'] ?? '',
        'quantity'     => $i['quantity'],
        'cost_price'   => $i['cost_price'],
        'selling_price' => $i['selling_price'],
        'subtotal'     => $i['selling_price'] * $i['quantity'],
    ], $cart);

    $sale_id = $saleModel->createSale($saleData, $items);

    if ($sale_id) {
        // Log inventory for each item
        foreach ($items as $item) {
            $pid = (int)$item['product_id'];
            $result = mysqli_query($conn, "SELECT stock_quantity FROM products WHERE id=$pid LIMIT 1");
            $prod = mysqli_fetch_assoc($result);
            $after = $prod ? $prod['stock_quantity'] : 0;
            $invModel->log([
                'product_id'      => $pid,
                'user_id'         => $_SESSION['user_id'],
                'type'            => 'sale',
                'quantity_before' => $after + $item['quantity'],
                'quantity_change' => -$item['quantity'],
                'quantity_after'  => $after,
                'reference_id'    => $sale_id,
                'reference_type'  => 'sale',
                'notes'           => 'Sold via POS - Invoice: ' . $invoice,
            ]);
        }

        // Update customer loyalty points & spending
        if ($customer_id) {
            $points = (int)floor($total_amount / 100); // 1 point per ₱100
            $customerModel->addLoyaltyPoints($customer_id, $points);
            $customerModel->updateTotalSpent($customer_id, $total_amount);
        }

        setFlash('success', 'Sale completed. Invoice: ' . $invoice);
        redirect(BASE_URL . '/views/pos/receipt.php?id=' . $sale_id);
    } else {
        setFlash('error', 'Failed to save sale. Please try again.');
        redirect(BASE_URL . '/views/pos/index.php');
    }
}

// Void sale
if ($action === 'void') {
    requireAdmin();
    $id = (int)$_GET['id'];
    if (mysqli_query($conn, "UPDATE sales SET status='voided' WHERE id=$id")) {
        setFlash('success', 'Sale voided.');
    } else {
        setFlash('error', 'Failed to void sale.');
    }
    redirect(BASE_URL . '/views/sales/index.php');
}
