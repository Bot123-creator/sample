<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/Models.php';

requireLogin();

$action = $_GET['action'] ?? '';

if ($action === 'sales') {
    $startDate = $_GET['start'] ?? date('Y-m-d');
    $endDate   = $_GET['end']   ?? date('Y-m-d');
    
    $saleModel = new SaleModel($conn);
    $sales = $saleModel->getAll($startDate, $endDate, 10000);
    $profit = $saleModel->getTotalProfit($startDate, $endDate);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sales_' . $startDate . '_to_' . $endDate . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    
    // Store info header
    fputcsv($output, [STORE_NAME . ' — Sales Report']);
    fputcsv($output, ['Period:', $startDate . ' to ' . $endDate]);
    fputcsv($output, ['Generated:', date('Y-m-d H:i:s')]);
    fputcsv($output, []);
    
    // Column headers
    fputcsv($output, ['Invoice', 'Date', 'Customer', 'Cashier', 'Subtotal', 'Discount', 'Tax', 'Total', 'Payment', 'Status']);
    
    $totalRevenue = 0;
    $totalDiscount = 0;
    $totalTax = 0;
    
    foreach ($sales as $sale) {
        fputcsv($output, [
            $sale['invoice_number'],
            date('Y-m-d H:i:s', strtotime($sale['created_at'])),
            $sale['customer_name'],
            $sale['cashier_name'],
            $sale['subtotal'],
            $sale['discount_amount'],
            $sale['tax_amount'],
            $sale['total_amount'],
            strtoupper($sale['payment_method']),
            ucfirst($sale['status']),
        ]);
        $totalRevenue  += $sale['total_amount'];
        $totalDiscount += $sale['discount_amount'];
        $totalTax      += $sale['tax_amount'];
    }
    
    fputcsv($output, []);
    fputcsv($output, ['', '', '', 'TOTALS', '', number_format($totalDiscount, 2), number_format($totalTax, 2), number_format($totalRevenue, 2)]);
    fputcsv($output, ['', '', '', 'PROFIT', '', '', '', number_format($profit, 2)]);
    
    fclose($output);
    exit;
}

if ($action === 'inventory') {
    $invModel = new InventoryModel($conn);
    $history = $invModel->getHistory(null, 10000);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="inventory_log_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Date', 'Product', 'Type', 'Before', 'Change', 'After', 'By', 'Notes']);
    
    foreach ($history as $log) {
        fputcsv($output, [
            date('Y-m-d H:i:s', strtotime($log['created_at'])),
            $log['product_name'],
            $log['type'],
            $log['quantity_before'],
            $log['quantity_change'],
            $log['quantity_after'],
            $log['user_name'],
            $log['notes'] ?? '',
        ]);
    }
    
    fclose($output);
    exit;
}

redirect(BASE_URL . '/views/dashboard/index.php');
