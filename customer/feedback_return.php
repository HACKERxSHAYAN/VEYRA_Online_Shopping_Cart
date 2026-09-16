<?php
require_once __DIR__ . '/../config/db_connect.php';

// Start session for customer login management

// Redirect to login page if user is not logged in or not a customer
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == "" || $_SESSION['role'] != 'customer') {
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


$user_id = (int)$_SESSION['user_id'];
$selected_order_id = isset($_GET['order']) ? (int)$_GET['order'] : 0;
$message = "";
$error = "";

// Fetch user's orders for the dropdown
$userOrders = array();
$orders_query = "SELECT id, order_number FROM orders WHERE user_id = '$user_id' ORDER BY id DESC";
$orders_result = mysqli_query($conn, $orders_query);

if ($orders_result) {
    while ($row = mysqli_fetch_assoc($orders_result)) {
        $userOrders[] = $row;
    }
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        verify_csrf();
// 1. Handle Return / Replace Request
    if (isset($_POST['return_submit'])) {
        $orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
        $requestType = trim(isset($_POST['request_type']) ? $_POST['request_type'] : '');
        $reason = trim(isset($_POST['reason']) ? $_POST['reason'] : '');

        if ($orderId <= 0 || $requestType == "" || $reason == "") {
            $error = "Please fill in all return fields.";
        } elseif ($requestType != 'Return' && $requestType != 'Replace') {
            $error = "Please select Return or Replace.";
        } else {
            // Check if order exists and is delivered
            $check_query = "SELECT id, order_status FROM orders WHERE id = '$orderId' AND user_id = '$user_id' LIMIT 1";
            $check_result = mysqli_query($conn, $check_query);

            if ($check_result && mysqli_num_rows($check_result) > 0) {
                $order_data = mysqli_fetch_assoc($check_result);

                if ($order_data['order_status'] != 'Delivered') {
                    $error = "A return/replacement request is available only for delivered orders.";
                } else {
                    // Check if a request is already active
                    $already_query = "SELECT id FROM returns WHERE order_id = '$orderId' AND user_id = '$user_id' AND status IN ('Requested','Under Inspection','Refund/Replacement Approved','Pending','Approved') LIMIT 1";
                    $already_result = mysqli_query($conn, $already_query);

                    if ($already_result && mysqli_num_rows($already_result) > 0) {
                        $error = "A return or replacement request is already active for this order.";
                    } else {
                        // Insert return request
                        $safe_type=mysqli_real_escape_string($conn,$requestType);
                        $safe_reason=mysqli_real_escape_string($conn,$reason);
                        $insert_return = "INSERT INTO returns (order_id, user_id, request_type, reason, status, request_date) VALUES ($orderId,$user_id,'$safe_type','$safe_reason','Requested',CURDATE())";
                        if (mysqli_query($conn, $insert_return)) {
                            $return_id=mysqli_insert_id($conn);
                            add_return_status_history($conn, $return_id, '', 'Requested', 'Customer submitted a return/replacement request.');
                            $follow=mysqli_prepare($conn, "INSERT INTO follow_up_requests (order_id, customer_id, request_type, priority, title, details, status) VALUES (?, ?, 'RETURN', 'High', 'Customer return/replacement request', ?, 'Open')");
                            if($follow){$follow_details='Return request #'.$return_id.' needs review for order #'.$orderId.'.';mysqli_stmt_bind_param($follow,'iis',$orderId,$user_id,$follow_details);mysqli_stmt_execute($follow);mysqli_stmt_close($follow);}
                            $admin_result=mysqli_query($conn, "SELECT id FROM users WHERE role='admin'");
                            if($admin_result){while($admin_row=mysqli_fetch_assoc($admin_result)){add_notification($conn,'admin',(int)$admin_row['id'],'Return request','A customer submitted a return/replacement request for order #'.$orderId.'.','view_records.php');}}
                            audit_log($conn,'return_requested','return',$return_id,'Customer submitted a return/replacement request.');
                            $message = "Return request submitted successfully.";
                        } else {
                            $error = "Something went wrong while submitting your request.";
                        }
                    }
                }
            } else {
                $error = "Order not found.";
            }
        }
    }

    // 2. Handle Feedback Submission
    if (isset($_POST['feedback_submit'])) {
        $messageText = isset($_POST['message']) ? $_POST['message'] : "";
        $rating = isset($_POST['rating']) ? $_POST['rating'] : "";

        if ($messageText == "" || $rating == "") {
            $error = "Please fill in all feedback fields.";
        } else {
            $safe_message=mysqli_real_escape_string($conn,$messageText);
            $rating = (int)$rating;
            if($rating<1 || $rating>5){ $error = "Please select a rating from 1 to 5."; }
            if($error == '') {
            $insert_feedback = "INSERT INTO feedback (user_id, message, rating, feedback_date) VALUES ($user_id,'$safe_message',$rating,CURDATE())";
            if (mysqli_query($conn, $insert_feedback)) {
                $message = "Feedback submitted successfully.";
            } else {
                $error = "Something went wrong while submitting your feedback.";
            }
            }
        }
    }
}
$returnRequests=array();
$return_result=mysqli_query($conn, "SELECT r.id, r.order_id, r.request_type, r.reason, r.status, r.request_date, o.order_number FROM returns r JOIN orders o ON o.id=r.order_id WHERE r.user_id=$user_id ORDER BY id DESC LIMIT 10");
if($return_result){while($rr=mysqli_fetch_assoc($return_result)){$returnRequests[]=$rr;}}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VEYRA - Return / Feedback</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/finishing-touches.css">
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-premium">
        <div class="container">
            <a class="navbar-brand" href="customer_dashboard.php">VEYRA</a>
            <div class="d-flex align-items-center gap-1 me-3 flex-wrap">
                <a class="nav-link d-inline-block" href="customer_dashboard.php">Dashboard</a>
                <a class="nav-link d-inline-block" href="shop.php">Shop</a>
                <a class="nav-link d-inline-block" href="cart.php">Cart</a>
                <a class="nav-link d-inline-block" href="my_orders.php">Orders</a>
            </div>
            <div class="ms-auto">
                <a href="feedback_return.php?logout=1" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container section-padding">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 style="font-family: 'Playfair Display', Georgia, serif; color: #800020;">Return / Feedback Requests</h2>
            <a href="customer_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>

        <?php if ($message != ""): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error != ""): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Return / Replace Request Column -->
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header" style="font-family: 'Playfair Display', Georgia, serif; color: #800020; font-weight: 600;">
                        Submit a Return / Replace Request
                    </div>
                    <div class="card-body">
                        <form action="feedback_return.php" method="POST">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                            <div class="mb-3">
                                <label for="order_id" class="form-label">Order <span class="text-danger">*</span></label>
                                <select class="form-select" id="order_id" name="order_id" required>
                                    <option value="">Select Order</option>
                                    <?php foreach ($userOrders as $ord): ?>
                                        <option value="<?php echo htmlspecialchars($ord['id']); ?>" <?php echo ((int)$ord['id'] === $selected_order_id) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($ord['order_number']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="request_type" class="form-label">Request Type <span class="text-danger">*</span></label>
                                <select class="form-select" id="request_type" name="request_type" required>
                                    <option value="">Select Type</option>
                                    <option value="Return">Return</option>
                                    <option value="Replace">Replace</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="reason" class="form-label">Reason <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="reason" name="reason" placeholder="Brief reason for return/replace" required>
                            </div>

                            <div class="d-grid">
                                <button type="submit" name="return_submit" class="btn btn-primary">Submit Return Request</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Feedback Submission Column -->
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header" style="font-family: 'Playfair Display', Georgia, serif; color: #800020; font-weight: 600;">
                        Submit Feedback
                    </div>
                    <div class="card-body">
                        <form action="feedback_return.php" method="POST">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                            <div class="mb-3">
                                <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="message" name="message" rows="4" placeholder="Share your experience..." required></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="rating" class="form-label">Rating <span class="text-danger">*</span></label>
                                <select class="form-select" id="rating" name="rating" required>
                                    <option value="">Select Rating</option>
                                    <option value="5">5 - Excellent</option>
                                    <option value="4">4 - Very Good</option>
                                    <option value="3">3 - Good</option>
                                    <option value="2">2 - Fair</option>
                                    <option value="1">1 - Poor</option>
                                </select>
                            </div>

                            <div class="d-grid">
                                <button type="submit" name="feedback_submit" class="btn btn-primary">Submit Feedback</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php if(count($returnRequests)>0): ?>
        <div class="card mt-4 p-3" data-live-return="1">
            <div class="mb-3"><span class="badge badge-veyra-secondary">AFTER-SALES TRACKING</span><h4 class="mt-2 mb-1" style="font-family:'Playfair Display',Georgia,serif;color:#800020;">Return & replacement progress</h4><p class="text-muted mb-0 small">Your request stays visible while staff review and complete it. <span class="text-muted">Live refresh every 30 seconds.</span></p></div>
            <?php foreach($returnRequests as $rr): ?>
                <?php $steps=array('Requested','Under Inspection','Refund/Replacement Approved','Completed'); $alias=$rr['status']; if($alias=='Pending'){$alias='Requested';} else if($alias=='Approved'){$alias='Refund/Replacement Approved';} $currentIndex=0; foreach($steps as $si=>$sv){if($sv==$alias){$currentIndex=$si;}} ?>
                <div class="veyra-tracking-card mb-3">
                    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3"><div><strong>Order #<?php echo htmlspecialchars($rr['order_number']); ?></strong><div class="small text-muted"><?php echo htmlspecialchars($rr['request_type']); ?> · <?php echo htmlspecialchars($rr['reason']); ?></div></div><span class="badge badge-veyra-primary"><?php echo htmlspecialchars($alias); ?></span></div>
                    <div class="veyra-return-timeline">
                        <?php foreach($steps as $si=>$sv): ?><div class="veyra-return-step <?php echo $si<=$currentIndex?'done':''; ?> <?php echo $si==$currentIndex?'current':''; ?>"><div class="step-dot"><?php echo $si<=$currentIndex?'✓':($si+1); ?></div><strong class="d-block small"><?php echo htmlspecialchars($sv); ?></strong><span class="small text-muted"><?php echo $si<$currentIndex?'Completed':($si==$currentIndex?'Current stage':'Next stage'); ?></span></div><?php endforeach; ?>
                    </div>
                    <?php $rh=mysqli_query($conn,"SELECT old_status,new_status,created_at FROM return_status_history WHERE return_id=".(int)$rr['id']." ORDER BY created_at DESC LIMIT 6"); if($rh && mysqli_num_rows($rh)>0): ?>
                        <div class="mt-3 pt-3 border-top border-secondary border-opacity-25"><div class="small text-muted mb-2">Recent status activity</div><?php while($rh_row=mysqli_fetch_assoc($rh)): ?><div class="d-flex justify-content-between gap-3 small py-1"><span><?php echo htmlspecialchars($rh_row['new_status']); ?></span><span class="text-muted"><?php echo htmlspecialchars($rh_row['created_at']); ?></span></div><?php endwhile; ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script id="live-return-refresh">setTimeout(function(){if(document.querySelector('[data-live-return="1"]')){window.location.reload();}},30000);</script>
    <script src="../assets/js/app.js"></script>
</body>
</html>