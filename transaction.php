<?php
session_start();

// PDO connection
try {
    $db = new PDO('sqlite:database.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Handle form submission to create an order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['service_id'])) {
    if (!isset($_SESSION['user_id'])) {
        die("❌ You must be logged in to complete a purchase.");
    }

    $clientId = $_SESSION['user_id'];
    $serviceId = intval($_POST['service_id']);

    // Fetch freelancer ID
    $stmt = $db->prepare("SELECT freelancer_id FROM services WHERE service_id = ?");
    $stmt->execute([$serviceId]);
    $result = $stmt->fetch();

    if ($result) {
        $freelancerId = $result['freelancer_id'];

        // Create orders table if not exists
        $db->exec("
            CREATE TABLE IF NOT EXISTS orders (
                order_id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER NOT NULL,
                freelancer_id INTEGER NOT NULL,
                service_id INTEGER NOT NULL,
                status TEXT DEFAULT 'pending',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (client_id) REFERENCES users(user_id),
                FOREIGN KEY (freelancer_id) REFERENCES users(user_id),
                FOREIGN KEY (service_id) REFERENCES services(service_id)
            )
        ");

        // Insert order
        $stmt = $db->prepare("
            INSERT INTO orders (client_id, freelancer_id, service_id)
            VALUES (?, ?, ?)
        ");

        if ($stmt->execute([$clientId, $freelancerId, $serviceId])) {
            header("Location: homepage.html");
            exit;
        } else {
            die("❌ Error creating order.");
        }
    } else {
        die("❌ Service not found.");
    }
}

// Continue as usual
if (isset($_POST['service_id'])) {
    $serviceId = intval($_POST['service_id']);
} elseif (isset($_GET['service_id'])) {
    $serviceId = intval($_GET['service_id']);
} else {
    die("Service ID not specified.");
}

// SQL query to fetch service details, freelancer info, and category
$stmt = $db->prepare("
    SELECT s.*, u.username, c.name AS category_name
    FROM services s
    JOIN users u ON s.freelancer_id = u.user_id
    JOIN categories c ON s.category_id = c.category_id
    WHERE s.service_id = ?
");

$stmt->execute([$serviceId]);
$service = $stmt->fetch();

if (!$service) {
    die("Service not found.");
}

$subtotal = $service['price'];
$serviceFee = round($subtotal * 0.05, 2); 
$total = $subtotal + $serviceFee;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?= htmlspecialchars($service['title']) ?></title>
    <link rel="stylesheet" href="css/transaction.css">
</head>
<body>
    <div class="checkout-container">
        <div class="checkout-form">
            <h2>Complete Your Order</h2>
            <form action="transaction.php" method="POST" id="checkoutForm">
                <input type="hidden" name="service_id" value="<?= $service['service_id'] ?>">
                <div class="form-section">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="priority">Priority Level</label>
                            <select name="priority" id="priority">
                                <option value="standard">Standard</option>
                                <option value="high">High Priority (+$10)</option>
                                <option value="urgent">Urgent (+$25)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-section">
                    <h3> Contact Information</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="contact_name">Full Name *</label>
                            <input type="text" name="contact_name" id="contact_name" required>
                        </div>
                        <div class="form-group">
                            <label for="contact_email">Email Address *</label>
                            <input type="email" name="contact_email" id="contact_email" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="contact_phone">Phone Number (Optional)</label>
                        <input type="tel" name="contact_phone" id="contact_phone">
                    </div>
                </div>
                <div class="form-section">
                    <h3> Payment Method</h3>
                    <div class="payment-methods">
                        <div class="payment-method selected" data-method="stripe">
                            <strong>Credit Card</strong><br>
                            <small>Visa, MC, Amex</small>
                        </div>
                        <div class="payment-method" data-method="atm">
                            <strong>ATM Payment</strong><br>
                            <small>Pay at any ATM</small>
                        </div>
                    </div>
                    <input type="hidden" name="payment_method" id="payment_method" value="stripe">
                    <div class="payment-details active" id="stripe-details">
                        <h4>Credit Card Information</h4>
                        <div class="form-group">
                            <label for="card_number">Card Number *</label>
                            <input type="text" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="expiry">Expiry Date *</label>
                                <input type="text" id="expiry" name="expiry" placeholder="MM/YY" maxlength="5">
                            </div>
                            <div class="form-group">
                                <label for="cvv">CVV *</label>
                                <input type="text" id="cvv" name="cvv" placeholder="123" maxlength="4">
                            </div>
                        </div>
                    </div>
                    <div class="payment-details" id="atm-details">
                        <h4>ATM Payment Instructions</h4>
                        <div style="background: #e7f3ff; padding: 15px; border-radius: 8px; border-left: 4px solid #007bff;">
                            <p><strong>📍 How to pay via ATM:</strong></p>
                            <ol style="margin: 10px 0; padding-left: 20px;">
                                <li>Complete this order to get your payment reference code</li>
                                <li>Visit any nearby ATM machine</li>
                                <li>Select "Bill Payment" or "Transfer" option</li>
                                <li>Enter our payment code: <strong>PAY2024</strong></li>
                                <li>Enter your reference number (provided after order)</li>
                                <li>Confirm payment amount: $<span id="atm-total"><?= number_format($total, 2) ?></span></li>
                            </ol>
                            <p style="margin-top: 15px;"><strong>⏰ Payment must be completed within 24 hours</strong></p>
                        </div>
                    </div>
                </div>
                <button type="submit" class="submit-btn">
                    🛒 Complete Purchase - $<?= number_format($total, 2) ?>
                </button>
            </form>
        </div>
        <div class="order-summary">
            <h3>Order Summary</h3>
            <div class="service-card">
                <div class="service-image">
                    <?php if (!empty($service['service_image'])): ?>
                        <img src="<?= htmlspecialchars($service['service_image']) ?>" alt="<?= htmlspecialchars($service['title']) ?>" style="width: 100%; height: 80px; object-fit: cover; border-radius: 8px;">
                    <?php else: ?>
                        <div style="width: 100%; height: 80px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white; font-size: 24px;">
                            📄
                        </div>
                    <?php endif; ?>
                </div>
                <div class="service-details">
                    <h4><?= htmlspecialchars($service['title']) ?></h4>
                    <p>by <?= htmlspecialchars($service['username']) ?></p>
                    <p>⏱️ <?= $service['delivery_time_days'] ?> days delivery</p>
                </div>
            </div>
            <div class="price-breakdown">
                <div class="price-row">
                    <span>Service Price:</span>
                    <span id="sidebar-subtotal">$<?= number_format($subtotal, 2) ?></span>
                </div>
                <div class="price-row" id="priority-fee-row" style="display: none;">
                    <span id="priority-fee-label">Priority Fee:</span>
                    <span id="priority-fee-amount">$0.00</span>
                </div>
                <div class="price-row">
                    <span>Service Fee (5%):</span>
                    <span id="sidebar-service-fee">$<?= number_format($serviceFee, 2) ?></span>
                </div>
                <div class="price-row total">
                    <span>Total:</span>
                    <span id="sidebar-total">$<?= number_format($total, 2) ?></span>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.querySelectorAll('.payment-method').forEach(method => {
            method.addEventListener('click', function() {
                document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('selected'));
                this.classList.add('selected');
                document.querySelectorAll('.payment-details').forEach(detail => {
                    detail.classList.remove('active');
                });
                const selectedMethod = this.dataset.method;
                document.getElementById('payment_method').value = selectedMethod;
                document.getElementById(selectedMethod + '-details').classList.add('active');
            });
        });
        function formatCardNumber(input) {
            const value = input.value.replace(/\D/g, '');
            const formattedValue = value.replace(/(\d{4})(?=\d)/g, '$1 ');
            input.value = formattedValue;
        }
        function formatExpiry(input) {
            const value = input.value.replace(/\D/g, '');
            if (value.length >= 2) {
                input.value = value.substring(0, 2) + '/' + value.substring(2, 4);
            } else {
                input.value = value;
            }
        }
        document.getElementById('card_number').addEventListener('input', function() {
            formatCardNumber(this);
        });
        document.getElementById('expiry').addEventListener('input', function() {
            formatExpiry(this);
        });
        document.getElementById('priority').addEventListener('change', function() {
            const basePrice = <?= $subtotal ?>;
            let extraCost = 0;
            let priorityLabel = '';
            if (this.value === 'high') {
                extraCost = 10;
                priorityLabel = 'High Priority Fee:';
            } else if (this.value === 'urgent') {
                extraCost = 25;
                priorityLabel = 'Urgent Priority Fee:';
            }
            const newServiceFee = Math.round((basePrice + extraCost) * 0.05 * 100) / 100;
            const newTotal = basePrice + extraCost + newServiceFee;
            document.querySelector('.submit-btn').textContent = `🛒 Complete Purchase - $${newTotal.toFixed(2)}`;
            const priorityFeeRow = document.getElementById('priority-fee-row');
            const priorityFeeLabel = document.getElementById('priority-fee-label');
            const priorityFeeAmount = document.getElementById('priority-fee-amount');
            const sidebarServiceFee = document.getElementById('sidebar-service-fee');
            const sidebarTotal = document.getElementById('sidebar-total');
            if (extraCost > 0) {
                priorityFeeRow.style.display = 'flex';
                priorityFeeLabel.textContent = priorityLabel;
                priorityFeeAmount.textContent = `$${extraCost.toFixed(2)}`;
            } else {
                priorityFeeRow.style.display = 'none';
            }
            sidebarServiceFee.textContent = `$${newServiceFee.toFixed(2)}`;
            sidebarTotal.textContent = `$${newTotal.toFixed(2)}`;
            const atmTotal = document.getElementById('atm-total');
            if (atmTotal) {
                atmTotal.textContent = newTotal.toFixed(2);
            }
        });
    </script>
</body>
</html>