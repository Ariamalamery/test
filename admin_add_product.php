<?php
require __DIR__ . '/auth.php';
ensure_users_schema($pdo);

if (empty($_SESSION['is_admin'])) {
    header('Location: admin.php');
    exit;
}

if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['admin_csrf'];

$flash = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $categoryId = (int)($_POST['category_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $stock = max(0, (int)($_POST['stock'] ?? 20));
    $description = trim($_POST['description'] ?? '');
    $imagePath = '';

    if (!empty($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['product_image']['tmp_name'];
        $imgInfo = @getimagesize($tmpName);
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        if (!$imgInfo || !isset($allowedMimes[$imgInfo['mime']])) {
            $error = 'Please upload a valid image file (JPG, PNG, WEBP, or GIF).';
        } else {
            $uploadDir = __DIR__ . '/imgs/uploads';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $ext = $allowedMimes[$imgInfo['mime']];
            $fileName = 'prod_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $targetFile = $uploadDir . '/' . $fileName;
            if (move_uploaded_file($tmpName, $targetFile)) {
                $imagePath = 'imgs/uploads/' . $fileName;
            } else {
                $error = 'Could not save the uploaded image. Check folder permissions.';
            }
        }
    } else {
        $error = 'Please choose a product image from your device.';
    }

    if ($error === '') {
        if ($categoryId > 0 && $name !== '' && $price > 0 && $imagePath !== '') {
            $stmt = $pdo->prepare('INSERT INTO products (category_id, name, description, price, image, stock) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$categoryId, $name, $description, $price, $imagePath, $stock]);
            $flash = "Product \"{$name}\" was added to the store.";
        } else {
            $error = 'Please fill in category, name, and a positive price.';
        }
    }
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Add Product | NUIT LUNE Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>
<body class="admin-page">
  <header>
    <h1><a href="index.html" title="Return to Home">NUIT LUNE</a></h1>
    <nav>
      <ul>
        <li><a href="admin.php">Dashboard</a></li>
        <li><a class="active" href="admin_add_product.php">Add Product</a></li>
        <li><a href="admin.php?action=logout">Logout Admin</a></li>
      </ul>
    </nav>
  </header>

  <main>
    <section class="admin-shell admin-add-shell">
      <div class="admin-head">
        <div>
          <p class="auth-eyebrow">NUIT LUNE INVENTORY</p>
          <h2>Add New Product</h2>
        </div>
        <a class="shop-now-btn" href="admin.php">&larr; Back to Dashboard</a>
      </div>

      <?php if ($flash !== ''): ?>
        <p class="admin-flash" role="status"><?= e($flash) ?></p>
      <?php endif; ?>
      <?php if ($error !== ''): ?>
        <p class="auth-error" role="alert"><?= e($error) ?></p>
      <?php endif; ?>

      <section class="admin-panel">
        <form method="post" enctype="multipart/form-data" class="admin-add-product-form">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>" />

          <label>
            Category
            <select name="category_id" required>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>

          <label>
            Product Name
            <input name="name" required maxlength="150" placeholder="e.g. Moonlight Pearl Ring" />
          </label>

          <label>
            Price ($)
            <input name="price" type="number" step="0.01" min="1" required placeholder="120.00" />
          </label>

          <label>
            Stock
            <input name="stock" type="number" min="0" value="20" required />
          </label>

          <div class="admin-upload-field">
            <span>Product Image</span>
            <label for="product-image-file" class="admin-upload-btn">Choose Image From Device</label>
            <input id="product-image-file" name="product_image" type="file" accept="image/*" required hidden />
            <small id="upload-file-name">No image selected</small>
            <img id="upload-preview" class="admin-image-preview" src="" alt="Preview" hidden />
          </div>

          <label class="admin-full-col">
            Description
            <input name="description" maxlength="300" placeholder="Short editorial description" />
          </label>

          <button type="submit">Add Product to Store</button>
        </form>
      </section>
    </section>
  </main>

  <footer>
    <div>
      <p>© 2025 NUIT LUNE - All rights reserved.</p>
    </div>
  </footer>
  <script>
    (function () {
      const fileInput = document.getElementById('product-image-file');
      const fileName = document.getElementById('upload-file-name');
      const preview = document.getElementById('upload-preview');
      if (!fileInput) return;
      fileInput.addEventListener('change', function () {
        const file = fileInput.files && fileInput.files[0];
        if (!file) {
          fileName.textContent = 'No image selected';
          preview.hidden = true;
          return;
        }
        fileName.textContent = file.name;
        const reader = new FileReader();
        reader.onload = function (e) {
          preview.src = e.target.result;
          preview.hidden = false;
        };
        reader.readAsDataURL(file);
      });
    })();
  </script>
  <script src="js/cart.js"></script>
</body>
</html>
