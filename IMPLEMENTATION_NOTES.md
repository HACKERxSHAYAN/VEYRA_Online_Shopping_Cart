# VEYRA - Implementation Procedures:

This pass extends the existing VEYRA project without changing the established visual theme or color system.

## Main changes for VEYRA:

- Public guest product browsing with server-side search, category filter, and sorting.
- Customer cart stock validation, wishlist save-from-cart, and database-backed quantity checks.
- Exact 16-digit numeric order number generation using the required delivery/type + product-ID + sequence structure.
- Checkout now records payments and decrements stock transactionally after revalidation.
- Payment options aligned to the project requirement: Credit Card, Cheque, and VPP / Cash on Delivery.
- Customer order cancellation restores reserved stock when appropriate.
- Customer order timeline/tracking view and Buy Again flow.
- Product detail pages show the 7-digit product ID and related products.
- Return/replacement requests are restricted to delivered orders and exposed to admin for status control.
- Employee order status transitions are restricted to the operational workflow; dispatch/delivery records are synchronized.
- Employee password-management page added.
- Admin FAQ management page added.
- CSRF protection and stronger session-cookie settings added to state-changing workflows.
- Legacy plaintext seed passwords remain locally compatible and are upgraded to secure password hashes after successful login; the SQL seed file is also updated to hashed credentials.
- Optional audit logging added through `audit_logs` and used on important actions.
- Category seed data added so product management has usable categories in a clean database.

## Verification performed here:

- All PHP files pass `php -l` syntax validation.
- JavaScript files pass Node syntax validation.
- The package was inspected and modified from the supplied project source.

## Important runtime limitation:

I do not have a MySQL/MariaDB PHP driver in this execution environment, so I cannot honestly claim that a live XAMPP/MySQL runtime test was performed here. The SQL/PHP integration should therefore still be tested in the target XAMPP environment before academic submission.


## Strict development baseline:

- The project now uses procedural PHP + MySQLi only.
- No PDO, classes, namespaces, ORMs, Composer packages or custom OOP architecture were introduced.
- Existing dark glassmorphism visuals, Bootstrap 5 structure and VEYRA palette were preserved.
- Wishlist persistence uses MySQL instead of browser-only localStorage.
- Employee operations now use a real order queue with controlled status transitions, assignment, delivery updates and follow-up requests.
- Persistent order status history and notification tables support the operational dashboards.


## Final operational lifecycle:

Customer places an order as `Pending` -> Employee `Claim` assigns the delivery record -> Employee `Process` changes the order to `Processing` -> Employee `Dispatch` changes it to `Dispatched` (payment must be cleared for prepaid methods) -> Employee `Out for Delivery` changes it to `Out for Delivery` -> Employee `Delivered` closes the delivery. Every employee status change is checked against the logged-in employee's assignment and written to status history/audit logging.

The customer can then see the same order status in My Orders, and delivered orders can enter the return/replacement workflow.
