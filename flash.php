<?php
// Usage: include("flash.php");  — place right after <body> or after <h1>

$flash_messages = [
    'purchase_saved'  => 'Car purchase recorded successfully.',
    'repair_saved'    => 'Repair logged successfully.',
    'repair_updated'  => 'Repair cost updated.',
    'sale_saved'      => 'Sale recorded successfully.',
    'payment_saved'   => 'Payment recorded successfully.',
    'customer_saved'  => 'Customer added. You can now select them in the sale form.',
    'warranty_saved'  => 'Warranty saved successfully.',
];

$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
if ($msg && isset($flash_messages[$msg])):
?>
<div style="background:#d4edda;border:1px solid #c3e6cb;color:#155724;
            padding:10px 16px;margin:15px 0;border-radius:4px;">
    <?php echo $flash_messages[$msg]; ?>
</div>
<?php endif; ?>
