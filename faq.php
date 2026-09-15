<?php
require_once __DIR__ . '/config/db_connect.php';

// Start session for login state


// Fetch FAQ list from database
$sql = "SELECT question, answer FROM faq ORDER BY id";
$result = mysqli_query($conn, $sql);

// Fallback hardcoded FAQs if table is empty
$faqs = array();

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $faqs[] = $row;
    }
} else {
    $faqs = array(
        array(
            "question" => "How do I shop?",
            "answer" => "Sign in through the customer portal, open Shop, add products to your cart and continue to checkout."
        ),
        array(
            "question" => "Can I track my orders?",
            "answer" => "Yes. Your customer dashboard and My Orders area show the current order status."
        ),
        array(
            "question" => "How do returns work?",
            "answer" => "Use the feedback/return area in your customer portal and submit the order plus reason."
        ),
        array(
            "question" => "Who manages deliveries?",
            "answer" => "Employees manage dispatch and delivery status from the operations portal."
        ),
        array(
            "question" => "Is VEYRA mobile friendly?",
            "answer" => "Yes. The interface is responsive across mobile, tablet and desktop layouts."
        )
    );
}
?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VEYRA — FAQ</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
    <link rel="stylesheet" href="assets/css/finishing-touches.css">
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-premium">
        <div class="container">
            <a class="navbar-brand" href="index.php">VEYRA</a>
            <div class="d-flex gap-2">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="about.php">About</a>
                <a class="nav-link" href="contact.php">Contact</a>
                <a class="nav-link active" href="faq.php">FAQ</a>
                <a class="btn btn-primary btn-sm" href="login.php">Login</a>
            </div>
        </div>
    </nav>

    <!-- Hero Banner -->
    <section class="hero-banner">
        <div class="container">
            <span class="badge badge-veyra-secondary">KNOWLEDGE BASE</span>
            <h1>Frequently asked.</h1>
            <p>Everything you need to move through the VEYRA experience with confidence.</p>
        </div>
    </section>

    <!-- Main FAQ Accordion Section -->
    <main class="container section-padding">
        <div class="accordion" id="faqAccordion">
            <?php 
            $i = 0;
            foreach ($faqs as $f) { 
            ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <button class="btn btn-link text-decoration-none text-start w-100 d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#faq<?php echo $i; ?>">
                            <strong><?php echo htmlspecialchars($f['question']); ?></strong>
                            <span>＋</span>
                        </button>
                        <div id="faq<?php echo $i; ?>" class="collapse" data-bs-parent="#faqAccordion">
                            <p class="text-muted mt-3 mb-0"><?php echo htmlspecialchars($f['answer']); ?></p>
                        </div>
                    </div>
                </div>
            <?php 
                $i++;
            } 
            ?>
        </div>

        <div class="text-center mt-5">
            <p class="text-muted">Still need help?</p>
            <a href="contact.php" class="btn btn-primary">Contact VEYRA</a>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer-premium">
        <div class="container">
            <div class="footer-bottom">© 2026 VEYRA — Answers without the friction.</div>
        </div>
    </footer>

    <!-- Bootstrap & Custom Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>