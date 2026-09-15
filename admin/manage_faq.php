<?php
require_once __DIR__ . '/../config/db_connect.php';

// Start session for admin check

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == "" || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}


$message = "";
$error = "";

// Handle form submission for Save or Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
$action = isset($_POST['action']) ? $_POST['action'] : '';
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $question = trim(isset($_POST['question']) ? $_POST['question'] : '');
    $answer = trim(isset($_POST['answer']) ? $_POST['answer'] : '');
    $safe_question = mysqli_real_escape_string($conn, $question);
    $safe_answer = mysqli_real_escape_string($conn, $answer);

    if ($action == 'save') {
        if ($question == "" || $answer == "") {
            $error = "Question and answer are required.";
        } else {
            if ($id > 0) {
                // Update existing FAQ
                $update_sql = "UPDATE faq SET question='$safe_question', answer='$safe_answer' WHERE id=$id";
                if (mysqli_query($conn, $update_sql)) {
                    $message = "FAQ updated.";
                } else {
                    $error = "Unable to update FAQ.";
                }
            } else {
                // Insert new FAQ
                $insert_sql = "INSERT INTO faq (question, answer) VALUES ('$safe_question', '$safe_answer')";
                if (mysqli_query($conn, $insert_sql)) {
                    $message = "FAQ added.";
                } else {
                    $error = "Unable to add FAQ.";
                }
            }
        }
    } else if ($action == 'delete' && $id > 0) {
        // Delete FAQ
        $delete_sql = "DELETE FROM faq WHERE id='$id'";
        if (mysqli_query($conn, $delete_sql)) {
            $message = "FAQ deleted.";
        } else {
            $error = "Unable to delete FAQ.";
        }
    }
}

// Fetch all FAQs
$faqs = array();
$faq_query = "SELECT id, question, answer FROM faq ORDER BY id DESC";
$faq_result = mysqli_query($conn, $faq_query);

if ($faq_result) {
    while ($row = mysqli_fetch_assoc($faq_result)) {
        $faqs[] = $row;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VEYRA — FAQ Management</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/finishing-touches.css">
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-premium">
        <div class="container">
            <a class="navbar-brand" href="admin_dashboard.php">VEYRA</a>
            <div>
                <a class="btn btn-outline-light btn-sm" href="admin_dashboard.php">Dashboard</a>
            </div>
        </div>
    </nav>

    <!-- Main Content Area -->
    <main class="container section-padding">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <span class="badge badge-veyra-secondary">CONTENT CONTROL</span>
                <h1 class="mt-2">FAQ Management</h1>
            </div>
            <a href="../faq.php" class="btn btn-outline-secondary">View Public FAQ</a>
        </div>

        <?php if ($message != ""): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($error != ""): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Add FAQ Form -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="POST" action="manage_faq.php">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <input type="hidden" name="action" value="save">
                    <div class="mb-3">
                        <label class="form-label">Question</label>
                        <input class="form-control" name="question" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Answer</label>
                        <textarea class="form-control" name="answer" rows="4" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Add FAQ</button>
                </form>
            </div>
        </div>

        <!-- FAQ List Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Question</th>
                                <th>Answer</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($faqs) == 0): ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">No database FAQs yet; public FAQ fallback content will be used.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($faqs as $faq): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($faq['question']); ?></strong></td>
                                        <td><?php echo nl2br(htmlspecialchars($faq['answer'])); ?></td>
                                        <td>
                                            <form method="POST" action="manage_faq.php" onsubmit="return confirm('Delete this FAQ?')">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $faq['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script src="../assets/js/app.js"></script>
</body>
</html>