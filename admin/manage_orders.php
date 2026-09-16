<?php
require_once __DIR__ . '/../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == '' || !isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$message=''; $error='';
if(isset($_GET['logout'])){ session_unset(); session_destroy(); header('Location: ../login.php'); exit(); }

if($_SERVER['REQUEST_METHOD']=='POST'){
    verify_csrf();
    $action=isset($_POST['action'])?$_POST['action']:'';
    $order_id=isset($_POST['order_id'])?(int)$_POST['order_id']:0;

    if($action=='override_status' && $order_id>0){
        $new_status=isset($_POST['new_status'])?trim($_POST['new_status']):'';
        $allowed_statuses=array('Pending','Confirmed','Processing','Dispatched','Out for Delivery','Delivered','Cancelled');
        if(in_array($new_status,$allowed_statuses,true)){
            $check=mysqli_query($conn,"SELECT id,order_number,user_id,order_status FROM orders WHERE id=$order_id LIMIT 1");
            if($check && mysqli_num_rows($check)>0){
                $order_info=mysqli_fetch_assoc($check); $old=$order_info['order_status'];
                if($old!=$new_status){
                    if($old=='Cancelled'){
                        $error='Cancelled orders cannot be reactivated through the order status override. Use a new order if the customer needs to purchase again.';
                    } elseif($old=='Delivered' && $new_status=='Cancelled'){
                        $error='Delivered orders cannot be force-cancelled because delivery has already been completed.';
                    }
                    if($error==''){
                    mysqli_begin_transaction($conn); $ok=true;
                    if($new_status=='Cancelled' && $old!='Cancelled' && $old!='Delivered'){
                        $items=mysqli_query($conn,"SELECT product_id,quantity FROM order_items WHERE order_id=$order_id FOR UPDATE");
                        if(!$items){$ok=false;} else {while($it=mysqli_fetch_assoc($items)){ $stmt=mysqli_prepare($conn,'UPDATE products SET stock=stock+? WHERE id=?'); if(!$stmt){$ok=false;break;} mysqli_stmt_bind_param($stmt,'ii',$it['quantity'],$it['product_id']); if(!mysqli_stmt_execute($stmt)){$ok=false;} mysqli_stmt_close($stmt); if(!$ok)break;}}
                    }
                    $stmt=mysqli_prepare($conn,'UPDATE orders SET order_status=? WHERE id=?');
                    if($ok && $stmt){mysqli_stmt_bind_param($stmt,'si',$new_status,$order_id);if(!mysqli_stmt_execute($stmt)){$ok=false;}mysqli_stmt_close($stmt);}elseif($ok){$ok=false;}
                    if($ok){
                        if($new_status=='Cancelled'){mysqli_query($conn,"UPDATE deliveries SET delivery_status='Cancelled' WHERE order_id=$order_id");mysqli_query($conn,"UPDATE payments SET payment_status='Cancelled' WHERE order_id=$order_id AND payment_status NOT IN ('Completed','Cleared','Pay on Delivery')");}
                        else if(in_array($new_status,array('Dispatched','Out for Delivery','Delivered'),true)){mysqli_query($conn,"UPDATE deliveries SET delivery_status='".mysqli_real_escape_string($conn,$new_status)."', dispatch_date=IF('".$new_status."'='Dispatched' AND dispatch_date IS NULL,CURDATE(),dispatch_date), delivery_date=IF('".$new_status."'='Delivered',CURDATE(),delivery_date) WHERE order_id=$order_id");}
                        add_status_history($conn,$order_id,$old,$new_status,'Admin override applied.');
                        add_notification_for_customer($conn,$order_id,'Order status updated','An administrator changed order #'.$order_info['order_number'].' to '.$new_status.'.');
                        audit_log($conn,'admin_order_override','order',$order_id,'Admin changed order #'.$order_info['order_number'].' from '.$old.' to '.$new_status.'.');
                        mysqli_commit($conn); $message='Administrator override applied.';
                    }else{mysqli_rollback($conn);$error='The status override could not be completed safely.';}
                    }
                }else{$message='Order is already at that status.';}
            }else{$error='Order not found.';}
        }else{$error='Invalid order status.';}
    }

    if($action=='delete_order' && $order_id>0){
        $check=mysqli_query($conn,"SELECT id,order_number,user_id,order_status FROM orders WHERE id=$order_id LIMIT 1");
        if($check && mysqli_num_rows($check)>0){
            $order_info=mysqli_fetch_assoc($check);
            mysqli_begin_transaction($conn); $ok=true;
            $items=mysqli_query($conn,"SELECT product_id,quantity FROM order_items WHERE order_id=$order_id FOR UPDATE");
            if($items && $order_info['order_status']!='Delivered' && $order_info['order_status']!='Cancelled'){while($it=mysqli_fetch_assoc($items)){ $stmt=mysqli_prepare($conn,'UPDATE products SET stock=stock+? WHERE id=?'); if(!$stmt){$ok=false;break;} mysqli_stmt_bind_param($stmt,'ii',$it['quantity'],$it['product_id']); if(!mysqli_stmt_execute($stmt)){$ok=false;} mysqli_stmt_close($stmt); if(!$ok)break;}}
            if($ok && !mysqli_query($conn,"DELETE FROM orders WHERE id=$order_id LIMIT 1")){$ok=false;}
            if($ok){audit_log($conn,'admin_order_delete','order',$order_id,'Admin permanently removed order #'.$order_info['order_number'].' and related order records.'); add_notification($conn,'customer',(int)$order_info['user_id'],'Order removed','Order #'.$order_info['order_number'].' was permanently removed by an administrator.','my_orders.php'); mysqli_commit($conn); $message='Order and related records were permanently removed.';}else{mysqli_rollback($conn);$error='Unable to permanently remove the order safely.';}
        }else{$error='Order not found.';}
    }

    if($action=='assign' && $order_id>0){
        $employee_id=isset($_POST['employee_id'])?(int)$_POST['employee_id']:0;
        $order_check=mysqli_query($conn,'SELECT order_number, order_status FROM orders WHERE id='.$order_id.' LIMIT 1');
        if(!$order_check || mysqli_num_rows($order_check)==0){
            $error='Order not found.';
        }else{
            $order_info=mysqli_fetch_assoc($order_check);
            if($order_info['order_status']=='Delivered' || $order_info['order_status']=='Cancelled'){
                $error='Completed or cancelled orders cannot be assigned.';
            }else{
                $employee_ok=true;
                if($employee_id>0){
                    $employee_check=mysqli_query($conn,'SELECT id FROM employees WHERE id='.$employee_id.' LIMIT 1');
                    $employee_ok=($employee_check && mysqli_num_rows($employee_check)>0);
                }
                if(!$employee_ok){
                    $error='Selected employee was not found.';
                }else{
                    $existing=mysqli_query($conn,'SELECT id FROM deliveries WHERE order_id='.$order_id.' LIMIT 1');
                    if($existing && mysqli_num_rows($existing)>0){
                        if($employee_id>0){
                            $stmt=mysqli_prepare($conn,'UPDATE deliveries SET employee_id=? WHERE order_id=?');
                            if($stmt){mysqli_stmt_bind_param($stmt,'ii',$employee_id,$order_id);mysqli_stmt_execute($stmt);mysqli_stmt_close($stmt);}
                        }else{
                            $stmt=mysqli_prepare($conn, "UPDATE deliveries SET employee_id=NULL, delivery_status=IF(delivery_status IN ('Delivered','Cancelled'), delivery_status, 'Pending Dispatch') WHERE order_id=?");
                            if($stmt){mysqli_stmt_bind_param($stmt,'i',$order_id);mysqli_stmt_execute($stmt);mysqli_stmt_close($stmt);}
                        }
                    }else{
                        $delivery_status='Pending Dispatch';
                        $stmt=mysqli_prepare($conn,'INSERT INTO deliveries (order_id, employee_id, delivery_status) VALUES (?, ?, ?)');
                        if($stmt){mysqli_stmt_bind_param($stmt,'iis',$order_id,$employee_id,$delivery_status);mysqli_stmt_execute($stmt);mysqli_stmt_close($stmt);}
                    }
                    $message='Order assignment updated.';
                    if($employee_id>0){ add_notification($conn,'employee',$employee_id,'Order assigned','Order #'.$order_info['order_number'].' has been assigned to you.','manage_orders.php'); }
                    audit_log($conn,'order_assigned','order',$order_id,'Order assignment updated.');
                }
            }
        }
    }

    if($action=='payment' && $order_id>0){
        $payment_status=isset($_POST['payment_status'])?$_POST['payment_status']:'';
        if($payment_status=='Cleared' || $payment_status=='Pending Clearance' || $payment_status=='Rejected'){
            $stmt=mysqli_prepare($conn,'UPDATE payments SET payment_status=? WHERE order_id=?');
            if($stmt){mysqli_stmt_bind_param($stmt,'si',$payment_status,$order_id);if(mysqli_stmt_execute($stmt)){$message='Payment status updated.'; add_notification_for_customer($conn,$order_id,'Payment update','Your payment status is now '.$payment_status.'.');}else{$error='Unable to update payment status.';}mysqli_stmt_close($stmt);}
        }
    }
}

$q=isset($_GET['q'])?trim($_GET['q']):'';
$status=isset($_GET['status'])?trim($_GET['status']):'';
$filter='';
if($q!=''){ $safe=mysqli_real_escape_string($conn,$q); $filter.=" AND (o.order_number LIKE '%$safe%' OR u.name LIKE '%$safe%' OR u.email LIKE '%$safe%')"; }
if($status!=''){ $safe_status=mysqli_real_escape_string($conn,$status); $filter.=" AND o.order_status='$safe_status'"; }

$employees=array();
$emp_result=mysqli_query($conn,'SELECT id,name,username FROM employees ORDER BY name ASC');
if($emp_result){while($e=mysqli_fetch_assoc($emp_result)){$employees[]=$e;}}

$orders=array();
$sql="SELECT o.id,o.order_number,o.total_amount,o.payment_method,o.order_status,o.order_date,u.name AS customer_name,u.email AS customer_email,p.payment_status,d.employee_id,d.delivery_status,e.name AS employee_name FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN payments p ON p.order_id=o.id LEFT JOIN deliveries d ON d.order_id=o.id LEFT JOIN employees e ON e.id=d.employee_id WHERE 1=1 $filter ORDER BY o.id DESC LIMIT 150";
$result=mysqli_query($conn,$sql); if($result){while($row=mysqli_fetch_assoc($result)){$orders[]=$row;}}

function add_notification_for_customer($conn,$order_id,$title,$message){
    $r=mysqli_query($conn,"SELECT user_id FROM orders WHERE id=".(int)$order_id." LIMIT 1");
    if($r && mysqli_num_rows($r)>0){$x=mysqli_fetch_assoc($r);add_notification($conn,'customer',(int)$x['user_id'],$title,$message,'my_orders.php');}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VEYRA - Manage Orders</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/finishing-touches.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-premium">
    <div class="container">
        <a class="navbar-brand" href="admin_dashboard.php">VEYRA</a>
        <div class="ms-auto">
            <a href="manage_orders.php?logout=1" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container section-padding">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 style="font-family: 'Playfair Display', Georgia, serif; color: #800020;">Order Overview</h2>
        <a href="admin_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <?php if ($message != ""): ?><div class="alert alert-success alert-dismissible fade show" role="alert"><?php echo htmlspecialchars($message); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error != ""): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card p-3 mb-4">
        <form method="GET" action="manage_orders.php" class="row g-2 align-items-end">
            <div class="col-lg-6"><label class="form-label">Search order / customer</label><input class="form-control" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="16-digit order number, name or email"></div>
            <div class="col-md-4 col-lg-3"><label class="form-label">Order status</label><select class="form-select" name="status"><option value="">All statuses</option><option value="Pending" <?php echo $status=='Pending'?'selected':''; ?>>Pending</option><option value="Processing" <?php echo $status=='Processing'?'selected':''; ?>>Processing</option><option value="Dispatched" <?php echo $status=='Dispatched'?'selected':''; ?>>Dispatched</option><option value="Out for Delivery" <?php echo $status=='Out for Delivery'?'selected':''; ?>>Out for Delivery</option><option value="Delivered" <?php echo $status=='Delivered'?'selected':''; ?>>Delivered</option><option value="Cancelled" <?php echo $status=='Cancelled'?'selected':''; ?>>Cancelled</option></select></div>
            <div class="col-md-4 col-lg-3 d-flex gap-2"><button class="btn btn-primary flex-grow-1">Filter</button><a class="btn btn-outline-secondary" href="manage_orders.php">Reset</a></div>
        </form>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Order #</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Delivery</th><th>Employee</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php if(count($orders)==0): ?><tr><td colspan="8" class="text-center text-muted py-5">No orders found.</td></tr><?php else: foreach($orders as $order): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong><div class="small text-muted"><?php echo htmlspecialchars($order['order_date']); ?></div></td>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?><div class="small text-muted"><?php echo htmlspecialchars($order['customer_email']); ?></div></td>
                            <td>PKR <?php echo number_format($order['total_amount'],2); ?></td>
                            <td><div><?php echo htmlspecialchars($order['payment_method']); ?></div><div class="small text-muted"><?php echo htmlspecialchars($order['payment_status'] ? $order['payment_status'] : 'No record'); ?></div></td>
                            <td><span class="badge badge-veyra-<?php echo ($order['order_status']=='Pending'?'secondary':'primary'); ?>"><?php echo htmlspecialchars($order['order_status']); ?></span></td>
                            <td><?php echo htmlspecialchars($order['delivery_status'] ? $order['delivery_status'] : 'Pending Dispatch'); ?></td>
                            <td><?php echo htmlspecialchars($order['employee_name'] ? $order['employee_name'] : 'Unassigned'); ?></td>
                            <td>
                                <form method="POST" class="d-flex flex-column gap-1">
                                    <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="action" value="assign"><input type="hidden" name="order_id" value="<?php echo $order['id']; ?>"><input type="hidden" name="order_number" value="<?php echo htmlspecialchars($order['order_number']); ?>">
                                    <select class="form-select form-select-sm" name="employee_id"><option value="0">Unassign</option><?php foreach($employees as $e): ?><option value="<?php echo $e['id']; ?>" <?php echo ((int)$order['employee_id']==(int)$e['id'])?'selected':''; ?>><?php echo htmlspecialchars($e['name']); ?></option><?php endforeach; ?></select>
                                    <button class="btn btn-sm btn-outline-primary">Save Assignment</button>
                                </form>
                                <?php if($order['payment_method']!='VPP / Cash on Delivery'): ?>
                                <form method="POST" class="mt-1 d-flex gap-1"><input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="action" value="payment"><input type="hidden" name="order_id" value="<?php echo $order['id']; ?>"><select class="form-select form-select-sm" name="payment_status"><option value="Pending Clearance" <?php echo $order['payment_status']=='Pending Clearance'?'selected':''; ?>>Pending</option><option value="Cleared" <?php echo $order['payment_status']=='Cleared'?'selected':''; ?>>Cleared</option><option value="Rejected" <?php echo $order['payment_status']=='Rejected'?'selected':''; ?>>Rejected</option></select><button class="btn btn-sm btn-outline-secondary">Payment</button></form>
                                <?php endif; ?>
                                <form method="POST" class="mt-2 d-flex flex-column gap-1">
                                    <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="action" value="override_status"><input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <select class="form-select form-select-sm" name="new_status" aria-label="Admin order status override">
                                        <?php foreach(array('Pending','Confirmed','Processing','Dispatched','Out for Delivery','Delivered','Cancelled') as $ov): ?><option value="<?php echo $ov; ?>" <?php echo $order['order_status']==$ov?'selected':''; ?>><?php echo $ov; ?></option><?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-sm btn-primary">Admin Override</button>
                                </form>
                                <form method="POST" class="mt-1" onsubmit="return confirm('Permanently remove this order and its related records? This cannot be undone.');">
                                    <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="action" value="delete_order"><input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <button class="btn btn-sm btn-outline-danger w-100">Delete Order</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>