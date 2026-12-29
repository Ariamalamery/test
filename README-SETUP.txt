NUIT LUNE - XAMPP setup

1. Copy the ACCESSORIES folder into C:\xampp\htdocs\ so the project path is C:\xampp\htdocs\ACCESSORIES.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Open http://localhost/phpmyadmin, choose Import, select database.sql from this folder, then click Import. The SQL creates the nuit_lune database, tables, relationships, and sample products.
4. If your MySQL root account has a password, update $password in db.php. XAMPP commonly uses root with an empty password.
5. Open http://localhost/ACCESSORIES/PRO.php or the home page. Do not open PHP files by double-clicking; use localhost so PHP runs.

Database relationships
- categories 1-to-many products (products.category_id).
- customers 1-to-many orders (orders.customer_id).
- orders 1-to-many order_items (order_items.order_id).
- products 1-to-many order_items (order_items.product_id).
- orders and products are many-to-many through order_items. unit_price stores the price at the time of purchase.

The cart is held in browser localStorage. Checkout sends product IDs and quantities to PHP. The server reads prices from MySQL, checks stock, then saves customers, orders, and order_items in one database transaction and reduces stock.
