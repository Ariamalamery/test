<?php
require __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');

// Optional: add your Google Gemini API key here to enable full generative AI replies.
// When empty, the built-in smart store assistant answers from your live database.
const GEMINI_API_KEY = '';

function call_gemini_if_configured(string $userMessage, array $products): ?string {
    if (GEMINI_API_KEY === '' || !function_exists('curl_init')) {
        return null;
    }

    $catalogLines = array_map(
        static fn($p) => "- {$p['name']} ({$p['category']}): \${$p['price']} (stock: {$p['stock']})",
        $products
    );
    $systemPrompt =
        "You are NUIT LUNE Concierge, a polite luxury jewelry store assistant. " .
        "Reply concisely in the same language as the customer (Arabic or English). " .
        "Store details: Categories are Jewelry (PRO.php), Gifts (GIFT.php), and 10 Maison edits on Home (index.html). " .
        "Payment methods in cart.php: Cash on Delivery, Bank Transfer, and Credit/Debit Card. " .
        "Orders can be tracked in My Orders (orders.php), and a printable receipt appears after checkout.\n" .
        "Live catalog:\n" . implode("\n", $catalogLines);

    $payload = json_encode([
        'contents' => [
            ['role' => 'user', 'parts' => [['text' => $systemPrompt . "\n\nCustomer: " . $userMessage]]]
        ]
    ]);

    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . urlencode(GEMINI_API_KEY));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_TIMEOUT => 10,
    ]);
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status !== 200 || !$response) {
        return null;
    }
    $decoded = json_decode($response, true);
    $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;
    return is_string($text) && trim($text) !== '' ? trim($text) : null;
}

function is_arabic(string $text): bool {
    return (bool)preg_match('/\p{Arabic}/u', $text);
}

function contains_any(string $haystack, array $needles): bool {
    foreach ($needles as $needle) {
        if (mb_strpos($haystack, $needle) !== false) {
            return true;
        }
    }
    return false;
}

function build_local_reply(string $message, array $products): string {
    $q = mb_strtolower(trim($message));
    $ar = is_arabic($message);

    // 1. Greetings
    if (contains_any($q, ['السلام', 'مرحبا', 'اهلا', 'أهلا', 'هلا', 'صباح', 'مساء', 'hello', 'hi ', 'hey', 'good morning', 'good evening']) && mb_strlen($q) < 28) {
        return $ar
            ? "أهلاً بكِ في NUIT LUNE! كيف أقدر أساعدك اليوم؟ يمكنكِ سؤالي عن المنتجات، الهدايا، الأسعار، طرق الدفع، أو متابعة طلبك."
            : "Welcome to NUIT LUNE! How may I assist you today? Ask me about our jewelry, gift sets, prices, payment methods, or order tracking.";
    }

    // 2. Payment methods
    if (contains_any($q, ['دفع', 'ادفع', 'فلوس', 'تحويل', 'بنك', 'بطاقة', 'فيزا', 'كاش', 'استلام', 'pay', 'payment', 'card', 'bank', 'cod'])) {
        return $ar
            ? "نوفر في صفحة السلة (Cart) 3 طرق للدفع:\n1. الدفع عند الاستلام (Cash on Delivery)\n2. التحويل البنكي (Bank Transfer) مع إدخال رقم الحوالة\n3. البطاقة البنكية (Credit / Debit Card)\nوبعد تأكيد الطلب تظهر لكِ الفاتورة فوراً مع زر الطباعة."
            : "In your Shopping Bag (Cart), we offer 3 payment options:\n1. Cash on Delivery\n2. Bank Transfer (with transfer reference)\n3. Credit / Debit Card\nAn official printable receipt appears right after you confirm your order.";
    }

    // 3. Order tracking / receipt
    if (contains_any($q, ['طلب', 'طلبي', 'طلبات', 'تتبع', 'فاتورة', 'حالة', 'شحن', 'order', 'track', 'receipt', 'shipping', 'status'])) {
        return $ar
            ? "يمكنكِ متابعة جميع طلباتك وحالتها من صفحة (My Orders) في القائمة العلوية بعد تسجيل الدخول، كما يمكنكِ طباعة الفاتورة مباشرة بعد إتمام الطلب في صفحة السلة."
            : "You can track all your orders and their live status in 'My Orders' from the top navigation bar once signed in. A printable receipt is also shown right after checkout.";
    }

    // 4. Gifts
    if (contains_any($q, ['هدية', 'هدايا', 'تغليف', 'gift', 'gifts', 'coffret'])) {
        $gifts = array_values(array_filter($products, static fn($p) => $p['slug'] === 'gifts'));
        $lines = array_map(static fn($p) => "• {$p['name']} — \${$p['price']}", array_slice($gifts, 0, 6));
        $listText = implode("\n", $lines);
        return $ar
            ? "لدينا مجموعة هدايا فاخرة في قسم Gifts:\n{$listText}\nتأتي كل هدية مغلفة وجاهزة للتقديم!"
            : "Here are our curated gift sets in the Gifts section:\n{$listText}";
    }

    // 5. Category / Product search
    $keywordMap = [
        'ring' => ['خاتم', 'خواتم', 'ring', 'rings'],
        'necklace' => ['عقد', 'عقود', 'قلادة', 'سلسلة', 'necklace', 'pendant'],
        'bracelet' => ['سوار', 'اسوار', 'اساور', 'أساور', 'bracelet'],
        'watch' => ['ساعة', 'ساعات', 'watch'],
    ];

    foreach ($keywordMap as $enKey => $terms) {
        if (contains_any($q, $terms)) {
            $matched = array_values(array_filter($products, static fn($p) => stripos($p['name'], $enKey) !== false || stripos((string)$p['description'], $enKey) !== false));
            if ($matched) {
                $lines = array_map(static fn($p) => "• {$p['name']} — \${$p['price']} (" . ($p['stock'] > 0 ? "متوفر: {$p['stock']}" : "نفد") . ")", $matched);
                $linesEn = array_map(static fn($p) => "• {$p['name']} — \${$p['price']} (Stock: {$p['stock']})", $matched);
                return $ar
                    ? "هذه القطع المتوفرة لدينا:\n" . implode("\n", $lines)
                    : "Here are the matching pieces in our collection:\n" . implode("\n", $linesEn);
            }
        }
    }

    // 6. General products / prices / brands
    if (contains_any($q, ['منتج', 'منتجات', 'مجوهرات', 'سعر', 'اسعار', 'بكم', 'كم', 'product', 'jewelry', 'price', 'catalog', 'collection'])) {
        $jewelry = array_values(array_filter($products, static fn($p) => $p['slug'] === 'jewelry'));
        $lines = array_map(static fn($p) => "• {$p['name']} — \${$p['price']}", array_slice($jewelry, 0, 6));
        return $ar
            ? "من أبرز قطع المجوهرات المتوفرة لدينا (تبدأ من \$89):\n" . implode("\n", $lines) . "\nتصفحيها كلها من قسم Products!"
            : "Here are some highlights from our Jewelry collection (starting at \$89):\n" . implode("\n", $lines) . "\nBrowse all pieces in Products!";
    }

    if (contains_any($q, ['ماركة', 'ماركات', 'ديور', 'شانيل', 'قوتشي', 'كارتير', 'dior', 'chanel', 'gucci', 'cartier', 'hermes', 'prada', 'versace', 'fendi', 'maison'])) {
        return $ar
            ? "في الصفحة الرئيسية (Home) تجدين 10 دور أزياء عالمية (DIOR, CHANEL, GUCCI, CARTIER, HERMES وغيرها)، ويمكنكِ إضافة أي قطعة منها للسلة أو المفضلة مباشرة."
            : "On our Home page you can explore 10 luxury Maisons (DIOR, CHANEL, GUCCI, CARTIER, HERMES, and more) and add any piece directly to your Cart or Wishlist.";
    }

    if (contains_any($q, ['مفضلة', 'قلب', 'حساب', 'تسجيل', 'تواصل', 'wishlist', 'account', 'register', 'contact'])) {
        return $ar
            ? "يمكنكِ حفظ أي قطعة بالضغط على رمز القلب (♡) لعرضها في صفحة Wishlist، كما يمكنكِ مراسلة الإدارة في أي وقت من صفحة Contact Us."
            : "Tap the heart icon (♡) on any piece to save it to your Wishlist, or reach our team anytime via the Contact Us page.";
    }

    return $ar
        ? "يسعدني مساعدتك! يمكنكِ سؤالي عن:\n• الخواتم، الساعات، القلائد، الأساور، أو الهدايا\n• الأسعار وطرق الدفع\n• متابعة الطلبات أو المفضلة"
        : "I'd love to help! You can ask me about:\n• Rings, watches, necklaces, bracelets, or gift sets\n• Prices & payment methods\n• Order tracking or Wishlist";
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed.']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $message = trim((string)($data['message'] ?? ''));
    if ($message === '') {
        http_response_code(422);
        echo json_encode(['error' => 'Please enter a message.']);
        exit;
    }

    $products = $pdo->query("
        SELECT p.name, p.description, p.price, p.stock, c.name AS category, c.slug
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE p.is_active = 1
        ORDER BY p.id
    ")->fetchAll();

    $reply = call_gemini_if_configured($message, $products);
    $mode = 'gemini';
    if ($reply === null) {
        $reply = build_local_reply($message, $products);
        $mode = 'store_assistant';
    }

    echo json_encode([
        'success' => true,
        'reply' => $reply,
        'mode' => $mode,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Assistant is temporarily unavailable.']);
}
?>
