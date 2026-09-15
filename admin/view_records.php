<?php
require_once __DIR__ . '/../config/db_connect.php';

// Start session for admin check

// Verify admin status
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == "" || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle logout action
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit();
}


$message = "";
$error = "";

// Handle return status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_id']) && isset($_POST['return_status'])) {
    verify_csrf();
    $returnId=(int)$_POST['return_id'];
    $status=trim($_POST['return_status']);
    $allowed=array('Requested','Under Inspection','Refund/Replacement Approved','Completed','Rejected','Pending','Approved');
    if($returnId>0 && in_array($status,$allowed,true)){
        $info=mysqli_query($conn,"SELECT r.order_id,r.user_id,r.status AS old_status,o.order_number FROM returns r JOIN orders o ON o.id=r.order_id WHERE r.id=$returnId LIMIT 1");
        if($info && mysqli_num_rows($info)>0){
            $ri=mysqli_fetch_assoc($info); $old_status=$ri['old_status'];
            $normalized_old=$old_status; if($normalized_old=='Pending'){$normalized_old='Requested';} else if($normalized_old=='Approved'){$normalized_old='Refund/Replacement Approved';}
            $normalized_new=$status; if($normalized_new=='Pending'){$normalized_new='Requested';} else if($normalized_new=='Approved'){$normalized_new='Refund/Replacement Approved';}
            $valid_transition=false;
            if($normalized_old=='Requested' && ($normalized_new=='Under Inspection' || $normalized_new=='Rejected')){$valid_transition=true;}
            else if($normalized_old=='Under Inspection' && ($normalized_new=='Refund/Replacement Approved' || $normalized_new=='Rejected')){$valid_transition=true;}
            else if($normalized_old=='Refund/Replacement Approved' && $normalized_new=='Completed'){$valid_transition=true;}
            if(!$valid_transition){$error='That return lifecycle transition is not available from the current stage.';}
            $safe_status=mysqli_real_escape_string($conn,$normalized_new);
            if($error=='' && mysqli_query($conn,"UPDATE returns SET status='$safe_status' WHERE id=$returnId")){
                $display_status=$status; if($status=='Approved'){$display_status='Refund/Replacement Approved';}
                add_return_status_history($conn,$returnId,$old_status,$display_status,'Admin updated the return request.');
                add_notification($conn,'customer',(int)$ri['user_id'],'Return update','Your return/replacement request for order #'.$ri['order_number'].' is now '.$display_status.'.','feedback_return.php?order='.(int)$ri['order_id']);
                audit_log($conn,'return_status_updated','return',$returnId,'Return status changed from '.$old_status.' to '.$display_status.'.');
                $message='Return request updated successfully.';
            }else{$error='Unable to update the return request.';}
        }else{$error='Return request not found.';}
    }else{$error='Invalid return status.';}
}

// 1. Fetch payments
$payments = array();
$pay_res = mysqli_query($conn, "SELECT * FROM payments ORDER BY id DESC");
if ($pay_res) {
    while ($row = mysqli_fetch_assoc($pay_res)) {
        $payments[] = $row;
    }
}

// 2. Fetch returns
$returns = array();
$ret_query = "SELECT r.id, r.order_id, r.request_type, r.reason, r.status, r.request_date, o.order_number, u.name AS customer_name, u.email AS customer_email 
              FROM returns r 
              JOIN orders o ON o.id=r.order_id 
              JOIN users u ON u.id=r.user_id 
              ORDER BY r.id DESC";
$ret_res = mysqli_query($conn, $ret_query);
if ($ret_res) {
    while ($row = mysqli_fetch_assoc($ret_res)) {
        $cust = "Customer";
        if ($row['customer_name'] != "") {
            $cust = $row['customer_name'];
        } else if ($row['customer_email'] != "") {
            $cust = $row['customer_email'];
        }
        $row['customer_name'] = $cust;
        $returns[] = $row;
    }
}

// 3. Fetch feedback
$feedbacks = array();
$fb_query = "SELECT f.id, f.message, f.rating, f.feedback_date, u.name AS customer_name 
            FROM feedback f 
            JOIN users u ON f.user_id = u.id 
            ORDER BY f.id DESC";
$fb_res = mysqli_query($conn, $fb_query);
if ($fb_res) {
    while ($row = mysqli_fetch_assoc($fb_res)) {
        $feedbacks[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VEYRA - Records Overview</title>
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
            <a href="view_records.php?logout=1" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container section-padding">
    <?php if ($message != ""): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <?php if ($error != ""): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 style="font-family: 'Playfair Display', Georgia, serif; color: #800020;">Records Overview</h2>
        <a href="admin_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <!-- Payments Table -->
    <h4 class="mb-3" style="font-family: 'Playfair Display', Georgia, serif; color: #800020;">Payment Records</h4>
    <div class="card mb-5">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Order ID</th>
                            <th>Payment Method</th>
                            <th>Payment Status</th>
                            <th>Payment Date</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($payments) == 0): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No payment records found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($payment['id']); ?></td>
                                    <td><?php echo htmlspecialchars($payment['order_id']); ?></td>
                                    <td><?php echo htmlspecialchars($payment['payment_method']); ?></td>
                                    <td>
                                        <span class="badge badge-veyra-<?php echo ($payment['payment_status'] == 'Completed' ? 'primary' : 'secondary'); ?>">
                                            <?php echo htmlspecialchars($payment['payment_status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($payment['payment_date']); ?></td>
                                    <td><?php echo htmlspecialchars($payment['details'] != "" ? $payment['details'] : 'N/A'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Returns Table -->
    <h4 class="mb-3" style="font-family: 'Playfair Display', Georgia, serif; color: #800020;">Return / Replacement Requests</h4>
    <div class="card mb-5">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Type</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Requested</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($returns) == 0): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No return requests found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($returns as $r): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($r['order_number']); ?></td>
                                    <td><?php echo htmlspecialchars($r['customer_name']); ?></td>
                                    <td><?php echo htmlspecialchars($r['request_type']); ?></td>
                                    <td><?php echo htmlspecialchars($r['reason']); ?></td>
                                    <td><span class="badge badge-veyra-secondary"><?php echo htmlspecialchars($r['status']); ?></span></td>
                                    <td><?php echo htmlspecialchars($r['request_date']); ?></td>
                                    <td>
                                        <?php if ($r['status'] != 'Completed' && $r['status'] != 'Rejected'): ?>
                                            <form method="POST" action="view_records.php" class="d-flex gap-2">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                                <input type="hidden" name="return_id" value="<?php echo $r['id']; ?>">
                                                <select name="return_status" class="form-select form-select-sm">
                                                    <option value="Under Inspection">Under Inspection</option>
                                                    <option value="Refund/Replacement Approved">Approve</option>
                                                    <option value="Rejected">Reject</option>
                                                    <option value="Completed">Complete</option>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Feedback Table -->
    <h4 class="mb-3" style="font-family: 'Playfair Display', Georgia, serif; color: #800020;">Customer Feedback</h4>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Message</th>
                            <th>Rating</th>
                            <th>Feedback Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($feedbacks) == 0): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No feedback found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($feedbacks as $fb): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($fb['id']); ?></td>
                                    <td><?php echo htmlspecialchars($fb['customer_name']); ?></td>
                                    <td><?php echo htmlspecialchars($fb['message']); ?></td>
                                    <td><?php echo htmlspecialchars($fb['rating']); ?> / 5</td>
                                    <td><?php echo htmlspecialchars($fb['feedback_date']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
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