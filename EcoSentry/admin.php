<?php
include 'db.php';
requireAdmin();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
        $bookingId = (int)$_POST['booking_id'];
        $status = $conn->real_escape_string($_POST['status']);
        $stmt = $conn->prepare('UPDATE bookings SET status = ? WHERE id = ?');
        $stmt->bind_param('si', $status, $bookingId);
        $stmt->execute();
        $message = 'Booking status updated successfully.';
    }
    if (isset($_POST['action']) && $_POST['action'] === 'add_category') {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        if ($name !== '') {
            $stmt = $conn->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
            $stmt->bind_param('ss', $name, $description);
            $stmt->execute();
            $message = 'New waste category added.';
            // Renumber categories to ensure sequential IDs
            $result = $conn->query('SELECT id FROM categories ORDER BY id');
            $ids = [];
            while ($row = $result->fetch_assoc()) {
                $ids[] = $row['id'];
            }
            for ($i = 0; $i < count($ids); $i++) {
                $new_id = $i + 1;
                $old_id = $ids[$i];
                $conn->query("UPDATE categories SET id = $new_id WHERE id = $old_id");
                $conn->query("UPDATE bookings SET category_id = $new_id WHERE category_id = $old_id");
            }
            $next_auto = count($ids) + 1;
            $conn->query("ALTER TABLE categories AUTO_INCREMENT = $next_auto");
        }
    }
    if (isset($_POST['action']) && $_POST['action'] === 'delete_booking') {
        $bookingId = (int)$_POST['booking_id'];
        $stmt = $conn->prepare('DELETE FROM bookings WHERE id = ?');
        $stmt->bind_param('i', $bookingId);
        $stmt->execute();
        $message = 'Booking deleted successfully.';
    }
    if (isset($_POST['action']) && $_POST['action'] === 'add_booking') {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $location = trim($_POST['location']);
        $category_id = (int)$_POST['category_id'];
        $pickup_date = $_POST['pickup_date'];
        $message_text = trim($_POST['message']);
        if ($full_name && $email && $phone && $location && $category_id && $pickup_date) {
            $stmt = $conn->prepare('INSERT INTO bookings (full_name, email, phone, location, category_id, pickup_date, message, status) VALUES (?, ?, ?, ?, ?, ?, ?, "Pending")');
            $stmt->bind_param('ssssiss', $full_name, $email, $phone, $location, $category_id, $pickup_date, $message_text);
            $stmt->execute();
            $message = 'New booking request added successfully.';
        } else {
            $message = 'Please fill in all required fields.';
        }
    }
    if (isset($_POST['action']) && $_POST['action'] === 'edit_category') {
        $categoryId = (int)$_POST['category_id'];
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        if ($name !== '') {
            $stmt = $conn->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
            $stmt->bind_param('ssi', $name, $description, $categoryId);
            $stmt->execute();
            $message = 'Category updated successfully.';
        }
    }
    if (isset($_POST['action']) && $_POST['action'] === 'delete_category') {
        $categoryId = (int)$_POST['category_id'];
        // Check if category is in use
        $checkStmt = $conn->prepare('SELECT COUNT(*) FROM bookings WHERE category_id = ?');
        $checkStmt->bind_param('i', $categoryId);
        $checkStmt->execute();
        $checkStmt->bind_result($count);
        $checkStmt->fetch();
        $checkStmt->close();
        if ($count > 0) {
            $message = 'Cannot delete category: it is being used by existing bookings.';
        } else {
            $stmt = $conn->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->bind_param('i', $categoryId);
            $stmt->execute();
            $message = 'Category deleted successfully.';
            // Renumber categories to remove gaps
            $result = $conn->query('SELECT id FROM categories ORDER BY id');
            $ids = [];
            while ($row = $result->fetch_assoc()) {
                $ids[] = $row['id'];
            }
            for ($i = 0; $i < count($ids); $i++) {
                $new_id = $i + 1;
                $old_id = $ids[$i];
                $conn->query("UPDATE categories SET id = $new_id WHERE id = $old_id");
                $conn->query("UPDATE bookings SET category_id = $new_id WHERE category_id = $old_id");
            }
            $next_auto = count($ids) + 1;
            $conn->query("ALTER TABLE categories AUTO_INCREMENT = $next_auto");
        }
    }

    // If AJAX request, return JSON
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => $message]);
        exit;
    }
}

if (isset($_GET['fetch']) && $_GET['fetch'] === 'admin_data') {
    header('Content-Type: application/json');

    $categoryResult = $conn->query('SELECT id, name, description FROM categories ORDER BY id ASC');
    $categories = [];
    while ($row = $categoryResult->fetch_assoc()) {
        $categories[] = $row;
    }

    $bookingResult = $conn->query('SELECT b.*, c.name AS category_name FROM bookings b JOIN categories c ON b.category_id = c.id ORDER BY b.created_at DESC');
    $bookings = [];
    $stats = [
        'total' => 0,
        'pending' => 0,
        'in_progress' => 0,
        'completed' => 0,
        'cancelled' => 0,
    ];
    while ($row = $bookingResult->fetch_assoc()) {
        $bookings[] = $row;
        $stats['total']++;
        switch ($row['status']) {
            case 'In Progress':
                $stats['in_progress']++;
                break;
            case 'Completed':
                $stats['completed']++;
                break;
            case 'Cancelled':
                $stats['cancelled']++;
                break;
            default:
                $stats['pending']++;
                break;
        }
    }

    echo json_encode(['success' => true, 'categories' => $categories, 'bookings' => $bookings, 'stats' => $stats]);
    exit;
}

$categoryResult = $conn->query('SELECT id, name FROM categories ORDER BY id ASC');
$categories = [];
while ($row = $categoryResult->fetch_assoc()) {
    $categories[] = $row;
}

$bookingResult = $conn->query('SELECT b.*, c.name AS category_name FROM bookings b JOIN categories c ON b.category_id = c.id ORDER BY b.created_at DESC');
$bookings = [];
while ($row = $bookingResult->fetch_assoc()) {
    $bookings[] = $row;
}

$stats = [
    'total' => 0,
    'pending' => 0,
    'in_progress' => 0,
    'completed' => 0,
    'cancelled' => 0,
];
foreach ($bookings as $booking) {
    $stats['total']++;
    switch ($booking['status']) {
        case 'In Progress':
            $stats['in_progress']++;
            break;
        case 'Completed':
            $stats['completed']++;
            break;
        case 'Cancelled':
            $stats['cancelled']++;
            break;
        default:
            $stats['pending']++;
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Panel - EcoSentry</title>
    <link rel="stylesheet" href="style.css" />
</head>

<body>
    <header>
        <div class="logo">EcoSentry Admin</div>
        <nav>
            <a href="index.php">Home</a>
            <a href="about.html">About</a>
            <a href="services.html">Services</a>
            <a href="contact.html">Contact</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <section class="page-banner">
        <h1>Admin Panel</h1>
        <p>Manage pickup requests and waste categories without touching the database directly.</p>
    </section>

    <section class="content admin-panel">
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="admin-summary">
            <div class="admin-card">
                <h3>Total Requests</h3>
                <p><?php echo $stats['total']; ?></p>
            </div>
            <div class="admin-card">
                <h3>Pending</h3>
                <p><?php echo $stats['pending']; ?></p>
            </div>
            <div class="admin-card">
                <h3>In Progress</h3>
                <p><?php echo $stats['in_progress']; ?></p>
            </div>
            <div class="admin-card">
                <h3>Completed</h3>
                <p><?php echo $stats['completed']; ?></p>
            </div>
        </div>

        <div class="admin-section">
            <div class="admin-box">
                <h2>Manage Waste Categories</h2>
                <form method="post" action="admin.php" class="form-grid">
                    <input type="hidden" name="action" value="add_category" />
                    <div class="form-group">
                        <label for="category_name">Category Name</label>
                        <input type="text" id="category_name" name="name" placeholder="e.g., Plastic Waste" required />
                    </div>
                    <div class="form-group">
                        <label for="category_description">Description</label>
                        <textarea id="category_description" name="description" placeholder="Describe the waste category"></textarea>
                    </div>
                    <button type="submit" class="btn">Add Category</button>
                </form>
                <form method="post" action="admin.php" id="editCategoryForm" style="display: none;" class="form-grid">
                    <input type="hidden" name="action" value="edit_category" />
                    <input type="hidden" name="category_id" id="editCategoryId" />
                    <div class="form-group">
                        <label for="edit_category_name">Category Name</label>
                        <input type="text" id="edit_category_name" name="name" placeholder="Category Name" required />
                    </div>
                    <div class="form-group">
                        <label for="edit_category_description">Description</label>
                        <textarea id="edit_category_description" name="description" placeholder="Category Description"></textarea>
                    </div>
                    <button type="submit" class="btn">Update Category</button>
                    <button type="button" class="btn" onclick="cancelEdit()">Cancel</button>
                </form>
                <div class="category-list">
                    <h3>Existing Categories</h3>
                    <table id="categoryTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $category): ?>
                                <tr>
                                    <td><?php echo $category['id']; ?></td>
                                    <td><?php echo htmlspecialchars($category['name']); ?></td>
                                    <td><?php echo htmlspecialchars($category['description'] ?? ''); ?></td>
                                    <td>
                                        <button type="button" class="btn small-btn edit-btn" data-category-id="<?php echo $category['id']; ?>" data-category-name="<?php echo htmlspecialchars($category['name'], ENT_QUOTES); ?>" data-category-description="<?php echo htmlspecialchars($category['description'] ?? '', ENT_QUOTES); ?>">Edit</button>
                                        <form method="post" action="admin.php" class="inline-form" data-confirm="Are you sure you want to delete this category?">
                                            <input type="hidden" name="action" value="delete_category" />
                                            <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>" />
                                            <button type="submit" class="btn small-btn delete-btn">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="admin-box">
                <h2>Booking Requests</h2>
                <form method="post" action="admin.php" class="form-grid">
                    <input type="hidden" name="action" value="add_booking" />
                    <div class="form-group">
                        <label for="booking_full_name">Full Name</label>
                        <input type="text" id="booking_full_name" name="full_name" placeholder="Customer's full name" required />
                    </div>
                    <div class="form-group">
                        <label for="booking_email">Email</label>
                        <input type="email" id="booking_email" name="email" placeholder="customer@example.com" required />
                    </div>
                    <div class="form-group">
                        <label for="booking_phone">Phone</label>
                        <input type="text" id="booking_phone" name="phone" placeholder="Phone number" required />
                    </div>
                    <div class="form-group">
                        <label for="booking_location">Location</label>
                        <input type="text" id="booking_location" name="location" placeholder="Pickup location" required />
                    </div>
                    <div class="form-group">
                        <label for="booking_category">Category</label>
                        <select id="booking_category" name="category_id" required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="booking_pickup_date">Pickup Date</label>
                        <input type="date" id="booking_pickup_date" name="pickup_date" required />
                    </div>
                    <div class="form-group">
                        <label for="booking_message">Message</label>
                        <textarea id="booking_message" name="message" placeholder="Additional message"></textarea>
                    </div>
                    <button type="submit" class="btn">Add Booking</button>
                </form>
                <table id="bookingTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Location</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($bookings)): ?>
                            <tr>
                                <td colspan="9">No booking requests yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($bookings as $booking): ?>
                                <tr>
                                    <td><?php echo $booking['id']; ?></td>
                                    <td><?php echo htmlspecialchars($booking['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['email']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['location']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['category_name']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['pickup_date']); ?></td>
                                    <td><span class="status-pill status-<?php echo strtolower(str_replace(' ', '-', $booking['status'])); ?>"><?php echo htmlspecialchars($booking['status']); ?></span></td>
                                    <td>
                                        <form method="post" action="admin.php" class="inline-form">
                                            <input type="hidden" name="action" value="update_status" />
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>" />
                                            <select name="status" class="status-select">
                                                <?php foreach (['Pending', 'In Progress', 'Completed', 'Cancelled'] as $statusOption): ?>
                                                    <option value="<?php echo $statusOption; ?>" <?php echo $booking['status'] === $statusOption ? 'selected' : ''; ?>><?php echo $statusOption; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn small-btn">Save</button>
                                        </form>
                                        <form method="post" action="admin.php" class="inline-form" data-confirm="Are you sure you want to delete this booking?">
                                            <input type="hidden" name="action" value="delete_booking" />
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>" />
                                            <button type="submit" class="btn small-btn delete-btn">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="footer-container">
            <div class="footer-box">
                <h2>EcoSentry</h2>
                <p>Smart waste solutions for cleaner communities and a better environment.</p>
            </div>
            <div class="footer-box">
                <h3>Quick Links</h3>
                <a href="index.php">Home</a>
                <a href="about.html">About</a>
                <a href="services.html">Services</a>
                <a href="contact.html">Contact</a>
            </div>
            <div class="footer-box">
                <h3>Contact</h3>
                <p>Email: support@ecosentry.com</p>
                <p>Phone: +256 705997176</p>
                <p>Kampala, Uganda.</p>
            </div>
            <div class="socials">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-whatsapp"></i></a>
            </div>
            <p class="footer-bottom">&copy; 2026 EcoSentry. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function editCategory(id, name, description) {
            document.getElementById('editCategoryId').value = id;
            document.getElementById('edit_category_name').value = name;
            document.getElementById('edit_category_description').value = description;
            document.getElementById('editCategoryForm').style.display = 'block';
            document.getElementById('editCategoryForm').scrollIntoView();
        }

        function cancelEdit() {
            document.getElementById('editCategoryForm').style.display = 'none';
        }

        function renderCategoryRow(category) {
            return `
                <tr>
                    <td>${category.id}</td>
                    <td>${escapeHtml(category.name)}</td>
                    <td>${escapeHtml(category.description || '')}</td>
                    <td>
                        <button type="button" class="btn small-btn edit-btn" data-category-id="${category.id}" data-category-name="${escapeHtml(category.name)}" data-category-description="${escapeHtml(category.description || '')}">Edit</button>
                        <form method="post" action="admin.php" class="inline-form" data-confirm="Are you sure you want to delete this category?">
                            <input type="hidden" name="action" value="delete_category" />
                            <input type="hidden" name="category_id" value="${category.id}" />
                            <button type="submit" class="btn small-btn delete-btn">Delete</button>
                        </form>
                    </td>
                </tr>`;
        }

        function attachCategoryEditButtons() {
            document.querySelectorAll('.edit-btn').forEach(button => {
                if (button.dataset.editInit === 'true') return;
                button.dataset.editInit = 'true';
                button.addEventListener('click', () => {
                    const id = button.dataset.categoryId;
                    const name = button.dataset.categoryName;
                    const description = button.dataset.categoryDescription;
                    editCategory(id, name, description);
                });
            });
        }

        function renderBookingRow(booking) {
            return `
                <tr>
                    <td>${booking.id}</td>
                    <td>${escapeHtml(booking.full_name)}</td>
                    <td>${escapeHtml(booking.email)}</td>
                    <td>${escapeHtml(booking.phone)}</td>
                    <td>${escapeHtml(booking.location)}</td>
                    <td>${escapeHtml(booking.category_name)}</td>
                    <td>${escapeHtml(booking.pickup_date)}</td>
                    <td><span class="status-pill status-${booking.status.toLowerCase().replace(/\s+/g, '-')}">${escapeHtml(booking.status)}</span></td>
                    <td>
                        <form method="post" action="admin.php" class="inline-form">
                            <input type="hidden" name="action" value="update_status" />
                            <input type="hidden" name="booking_id" value="${booking.id}" />
                            <select name="status" class="status-select">
                                ${['Pending', 'In Progress', 'Completed', 'Cancelled'].map(statusOption => `
                                    <option value="${statusOption}" ${booking.status === statusOption ? 'selected' : ''}>${statusOption}</option>
                                `).join('')}
                            </select>
                            <button type="submit" class="btn small-btn">Save</button>
                        </form>
                        <form method="post" action="admin.php" class="inline-form" data-confirm="Are you sure you want to delete this booking?">
                            <input type="hidden" name="action" value="delete_booking" />
                            <input type="hidden" name="booking_id" value="${booking.id}" />
                            <button type="submit" class="btn small-btn delete-btn">Delete</button>
                        </form>
                    </td>
                </tr>`;
        }

        function escapeHtml(value) {
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        async function attachAjaxHandlers() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                if (form.dataset.ajaxBound === 'true') return;
                form.dataset.ajaxBound = 'true';
                form.addEventListener('submit', async (e) => {
                    const confirmMessage = form.dataset.confirm;
                    if (confirmMessage && !window.confirm(confirmMessage)) {
                        return;
                    }
                    e.preventDefault();
                    const formData = new FormData(form);
                    try {
                        const response = await fetch('admin.php', {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: formData
                        });
                        const result = await response.json();
                        if (result.success) {
                            showToast(result.message, 'success');
                            await refreshAdminData();
                        } else {
                            showToast('Error: ' + (result.message || 'Could not save changes.'), 'error');
                        }
                    } catch (error) {
                        showToast('Network error. Please try again.', 'error');
                    }
                });
            });
        }

        async function refreshAdminData() {
            try {
                const response = await fetch('admin.php?fetch=admin_data', {
                    method: 'GET'
                });
                const data = await response.json();
                if (!data.success) {
                    return;
                }

                document.querySelector('.admin-card:nth-child(1) p').textContent = data.stats.total;
                document.querySelector('.admin-card:nth-child(2) p').textContent = data.stats.pending;
                document.querySelector('.admin-card:nth-child(3) p').textContent = data.stats.in_progress;
                document.querySelector('.admin-card:nth-child(4) p').textContent = data.stats.completed;

                const categoryBody = document.querySelector('.category-list tbody');
                if (categoryBody) {
                    categoryBody.innerHTML = data.categories.map(renderCategoryRow).join('');
                }

                const bookingBody = document.querySelector('#bookingTable tbody');
                if (bookingBody) {
                    bookingBody.innerHTML = data.bookings.length ?
                        data.bookings.map(renderBookingRow).join('') :
                        '<tr><td colspan="9">No booking requests yet.</td></tr>';
                }

                attachCategoryEditButtons();
                await attachAjaxHandlers();
            } catch (error) {
                console.error('Could not refresh admin data', error);
            }
        }

        document.addEventListener('DOMContentLoaded', async () => {
            await attachAjaxHandlers();
            attachCategoryEditButtons();
            await refreshAdminData();
            setInterval(refreshAdminData, 5000);
        });

        function showToast(message, type = 'success') {
            const existing = document.querySelector('.toast-message');
            if (existing) existing.remove();

            const toast = document.createElement('div');
            toast.className = `toast-message toast-${type}`;
            toast.textContent = message;
            document.body.appendChild(toast);

            setTimeout(() => {
                toast.classList.add('visible');
            }, 50);
            setTimeout(() => {
                toast.classList.remove('visible');
                setTimeout(() => toast.remove(), 300);
            }, 3500);
        }
    </script>
</body>

</html>