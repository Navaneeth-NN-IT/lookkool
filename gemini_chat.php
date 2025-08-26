<?php
/**
 * gemini_chat.php - v4.2 | AI Shopping Assistant (Policies + Stability)
 *
 * - Adds policy tools: get_privacy_policy(), get_cancellation_policy(),
 *   get_shipping_policy(), get_refund_policy().
 * - Reads corresponding local HTML files (privacy.html, cancellation.html,
 *   shipping.html, refund.html), strips unsafe tags, and renders inside chat.
 * - Keeps all hardening/stability from v4.0.
 *
 * Author: Skyend Innovations for Look Kool (extended by ChatGPT)
 * Version: 4.2
 */

declare(strict_types=1);

// --- BOOTSTRAP, CONFIGURATION & SECURITY ---
session_start();
header('Content-Type: application/json');

require_once 'connection.php'; // Must set $pdo = new PDO(...);

// NOTE: You chose to keep the API key inline. Replace with yours if needed.
if (!defined('GEMINI_API_KEY')) {
    define('GEMINI_API_KEY', 'AIzaSyBZUne9DipBFKb7deldhc9DQ5zoro4uSCo');  // <- your Gemini API key
}

define('CONVERSATION_HISTORY_LIMIT', 8);
define('SITE_BASE_URL', 'https://lookkoolladiesworld.com');

// ----------------------------------------------------------------------
// Helper Classes
// ----------------------------------------------------------------------
final class ChatHelper {
    public static function sendJsonResponse(array $data): void {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function logError(string $message, array $context = []): void {
        $logMessage = "[Chatbot] " . $message;
        if (!empty($context)) {
            $logMessage .= " | Context: " . json_encode($context, JSON_UNESCAPED_UNICODE);
        }
        error_log($logMessage);
    }

    public static function sanitize(string $input): string {
        return htmlspecialchars(trim($input), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

final class ResponseFormatter {
    public static function text(string $content, array $replies = []): array {
        return ['type' => 'text', 'content' => $content, 'quick_replies' => $replies];
    }

    public static function html(string $textContent, string $htmlContent, array $replies = []): array {
        return ['type' => 'html', 'content' => $textContent, 'html_content' => $htmlContent, 'quick_replies' => $replies];
    }

    public static function formatProductResults(array $products, string $userQuery): array {
        if (empty($products)) {
            return self::text(
                "I couldn't find any products for '" . self::s($userQuery) . "'. Try something like 'maxi dress' or 'cotton tops'.",
                ["Show all dresses", "Show all tops", "Shipping policy"]
            );
        }
        $html = "<div class='chat-response-grid'>";
        foreach ($products as $product) {
            $html .= self::productCard($product);
        }
        $html .= "</div>";
        return self::html(
            "Based on your request for '" . self::s($userQuery) . "', I found these:",
            $html,
            ["Show something else", "Shipping policy"]
        );
    }

    public static function formatOrderResults(array $orders): array {
        if (isset($orders['error'])) return self::text('Please log in to your account to view your order history.');
        if (empty($orders)) return self::text("You don't have any recent orders. Time for some shopping? 😊", ["Show new arrivals", "Shipping policy"]);

        $html = "<div class='chat-response-grid'>";
        foreach ($orders as $order) {
            $html .= self::orderCard($order);
        }
        $html .= "</div>";

        return self::html("Here are your most recent orders:", $html, ["Ask another question", "Refund policy"]);
    }

    public static function formatSingleOrderResult(?array $order): array {
        if (isset($order['error'])) return self::text('Please log in to your account to view your order history.');
        if (empty($order)) return self::text("It seems you don't have any orders yet.", ["Show me new dresses", "Shipping policy"]);

        $html = self::orderCard($order[0]);
        return self::html("Here is your most recent order:", $html, ["View all my orders", "Track this order", "Refund policy"]);
    }

    public static function formatProductDetails(?array $product): array {
        if (!$product) return self::text("I couldn't find that product. Please check the name.", ["Show all dresses", "Shipping policy"]);

        $content = "Of course! Here are the details for **" . self::s($product['product_name']) . "**:\n\n";
        $content .= self::s($product['description']) . "\n\n";
        $content .= "The price is ₹" . number_format((float)$product['base_price'], 2) . ".";
        return self::text($content, ["Check stock for this", "Show similar items", "Shipping policy"]);
    }

    public static function formatStoreInfo(): array {
        $info = "We'd love to see you! Our store is located at:\n\n";
        $info .= "**Look Kool Women's Wear**\n";
        $info .= "39/8, Union Road, Kavundampalayam, Coimbatore-641030\n\n";
        $info .= "You can reach us at **+91 99765 59167**.";
        return self::text($info, ["Shipping policy", "Refund policy", "Cancellation policy", "Privacy policy"]);
    }

    public static function formatPolicy(string $title, string $safeHtml): array {
        $wrap = "<div class='policy-block'>{$safeHtml}</div>";
        $quick = ["Shipping policy", "Refund policy", "Cancellation policy", "Privacy policy", "Store info"];
        // Move current title to the end to avoid repeating the same quick reply
        $quick = array_values(array_unique(array_diff($quick, [$title])));
        $quick[] = $title;
        return self::html($title, $wrap, $quick);
    }

    private static function productCard(array $product): string {
        $url = SITE_BASE_URL . "/productdet.php?product_id=" . (int)$product['product_id'];
        $img = self::s($product['image_path'] ?? 'images1/default.jpg');
        $name = self::s($product['product_name']);
        return "<a href='{$url}' target='_blank' class='chat-product-card'><img src='{$img}' alt='{$name}' class='chat-product-image' loading='lazy' /><div class='chat-product-info'><span class='chat-product-name'>{$name}</span></div></a>";
    }

    private static function orderCard(array $order): string {
        $status = self::s($order['status']);
        $statusClass = strtolower(str_replace(' ', '-', $status));
        $html = "<div class='chat-order-card'><div class='chat-order-header'><span>Order #" . (int)$order['order_id'] . "</span><span class='chat-order-status status-{$statusClass}'>{$status}</span></div>";
        $html .= "<div class='chat-order-items'>";
        foreach (($order['items'] ?? []) as $item) {
            $html .= self::orderItem($item, (string)$order['order_date']);
        }
        $html .= "</div></div>";
        return $html;
    }

    private static function orderItem(array $item, string $date): string {
        $url = SITE_BASE_URL . "/productdet.php?product_id=" . (int)$item['product_id'];
        $img = self::s($item['image_path'] ?? 'images1/default.jpg');
        $name = self::s($item['product_name']);
        $q = (int)($item['quantity'] ?? 1);
        $dateStr = $date ? date('M d, Y', strtotime($date)) : '';
        return "<a href='{$url}' target='_blank' class='chat-order-product-link'><img src='{$img}' alt='{$name}' class='chat-product-image' loading='lazy' /><div class='chat-product-info'><span class='chat-product-name'>{$name} (Qty: {$q})</span><span class='chat-order-date'>Placed on: {$dateStr}</span></div></a>";
    }

    private static function s(string $string): string {
        return ChatHelper::sanitize($string);
    }
}

final class PolicyService {
    /**
     * Reads a local HTML file and returns a safe subset of HTML for in-chat rendering.
     */
    public static function readPolicyHtml(string $filename): ?string {
        try {
            if (!is_file($filename)) return null;
            $raw = (string)file_get_contents($filename);

            // Strip <script>, <style>, and event handlers; allow a safe subset of tags
            $raw = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $raw) ?? '';
            $raw = preg_replace('/ on\w+="[^"]*"/i', '', $raw) ?? '';
            $raw = preg_replace("/ on\w+='[^']*'/i", '', $raw) ?? '';

            $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><h1><h2><h3><h4><h5><h6><a>';
            $safe = strip_tags($raw, $allowed);

            // Ensure links open in new tab and are safe
            $safe = preg_replace('/<a\s+([^>]*href=)/i', '<a target="_blank" rel="noopener" $1', $safe) ?? $safe;

            // Trim very long content just in case (keeps UX snappy)
            if (mb_strlen($safe) > 30000) {
                $safe = mb_substr($safe, 0, 30000) . '<p>…</p>';
            }
            return trim($safe);
        } catch (Throwable $e) {
            ChatHelper::logError("Policy read failed", ['file' => $filename, 'err' => $e->getMessage()]);
            return null;
        }
    }
}

final class DatabaseFunctions {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function getFullProductCatalogForAI(): string {
        $out = "";
        try {
            $stmt = $this->pdo->query("SELECT product_name, description FROM products WHERE is_active = 1");
            while ($p = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $out .= "Product: " . ChatHelper::sanitize((string)$p['product_name']) . "\n";
                $out .= "Description: " . ChatHelper::sanitize((string)$p['description']) . "\n";
                $out .= "---\n";
            }
        } catch (Throwable $e) {
            ChatHelper::logError("DB: getFullProductCatalogForAI failed", ['err' => $e->getMessage()]);
        }
        return $out;
    }

    public function searchProducts(string $query, ?string $category = null): array {
        $query = trim($query);
        if ($query === '') return [];

        $keywords = preg_split('/\s+/', $query, 6) ?: [];
        $keywords = array_filter($keywords, fn($k) => $k !== '');
        if (empty($keywords)) return [];

        $conditions = [];
        $params = [];
        foreach ($keywords as $kw) {
            $param = '%' . $kw . '%';
            $conditions[] = "(p.product_name LIKE ? OR p.description LIKE ?)";
            $params[] = $param;
            $params[] = $param;
        }

        $where = implode(' OR ', $conditions);
        $sql = "SELECT 
                    p.product_id, 
                    p.product_name,
                    (
                        SELECT pi.image_path 
                        FROM productimages pi 
                        JOIN productvariants pv ON pi.variant_id = pv.variant_id 
                        WHERE pv.product_id = p.product_id 
                        ORDER BY pi.image_id ASC LIMIT 1
                    ) AS image_path
                FROM products p
                WHERE ({$where}) AND p.is_active = 1";

        if ($category) {
            $sql .= " AND p.category_id = (SELECT category_id FROM categories WHERE category_name LIKE ? LIMIT 1)";
            $params[] = '%' . $category . '%';
        }

        $sql .= " GROUP BY p.product_id ORDER BY p.product_id DESC LIMIT 5";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            ChatHelper::logError("DB: searchProducts failed", ['err' => $e->getMessage(), 'q' => $query]);
            return [];
        }
    }

    public function getProductDetails(string $productName): ?array {
        try {
            $stmt = $this->pdo->prepare("SELECT product_id, product_name, description, base_price FROM products WHERE product_name LIKE ? AND is_active = 1 ORDER BY product_id DESC LIMIT 1");
            $stmt->execute(['%' . $productName . '%']);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            ChatHelper::logError("DB: getProductDetails failed", ['err' => $e->getMessage(), 'name' => $productName]);
            return null;
        }
    }

    public function checkStock(string $productName, ?string $size, ?string $color): string {
        try {
            $q = "SELECT SUM(pv.stock_count) AS total_stock
                  FROM productvariants pv
                  JOIN products p ON pv.product_id = p.product_id
                  WHERE p.product_name LIKE :productName";
            $params = [':productName' => '%' . $productName . '%'];

            if ($size !== null && $size !== '') { $q .= " AND pv.size = :size"; $params[':size'] = $size; }
            if ($color !== null && $color !== '') { $q .= " AND pv.color = :color"; $params[':color'] = $color; }

            $stmt = $this->pdo->prepare($q);
            $stmt->execute($params);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);

            $spec = ($size ? " in size {$size}" : "") . ($color ? " in {$color}" : "");
            if ($res && (int)$res['total_stock'] > 0) {
                return "Good news! '{$productName}'{$spec} appears to be in stock. You can check the product page for final availability.";
            }
            return "Unfortunately, '{$productName}'{$spec} appears to be out of stock right now.";
        } catch (Throwable $e) {
            ChatHelper::logError("DB: checkStock failed", ['err' => $e->getMessage(), 'p' => $productName, 'size' => $size, 'color' => $color]);
            return "I couldn't check stock due to a system issue. Please try again.";
        }
    }

    public function getOrders(int $limit = 3): array {
        if (!isset($_SESSION['user_id'])) return ['error' => 'User not logged in.'];
        try {
            $stmtOrders = $this->pdo->prepare("
                SELECT DISTINCT order_id, order_date, status, total_amount 
                FROM orders 
                WHERE user_id = :uid 
                ORDER BY order_date DESC, order_id DESC 
                LIMIT :lim
            ");
            $stmtOrders->bindValue(':uid', (int)$_SESSION['user_id'], PDO::PARAM_INT);
            $stmtOrders->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
            $stmtOrders->execute();
            $orders = $stmtOrders->fetchAll(PDO::FETCH_ASSOC) ?: [];

            if (empty($orders)) return [];

            $orderIds = array_column($orders, 'order_id');
            $ph = implode(',', array_fill(0, count($orderIds), '?'));

            $stmtItems = $this->pdo->prepare("
                SELECT 
                    oi.order_id, oi.quantity, 
                    p.product_id, p.product_name, 
                    (
                        SELECT pi.image_path 
                        FROM productimages pi 
                        JOIN productvariants pv ON pi.variant_id = pv.variant_id 
                        WHERE pv.product_id = p.product_id 
                        ORDER BY pi.image_id ASC LIMIT 1
                    ) AS image_path
                FROM order_items oi
                JOIN products p ON oi.product_id = p.product_id
                WHERE oi.order_id IN ($ph)
            ");
            $stmtItems->execute($orderIds);

            $itemsByOrder = [];
            while ($it = $stmtItems->fetch(PDO::FETCH_ASSOC)) {
                $itemsByOrder[$it['order_id']][] = $it;
            }

            foreach ($orders as &$o) {
                $o['items'] = $itemsByOrder[$o['order_id']] ?? [];
            }
            return $orders;
        } catch (Throwable $e) {
            ChatHelper::logError("DB: getOrders failed", ['err' => $e->getMessage()]);
            return [];
        }
    }
}

final class GeminiService {
    private string $apiKey;
    private string $apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-pro-latest:generateContent?key=';

    public function __construct(string $apiKey) {
        $this->apiKey = $apiKey;
    }

    public function generateResponse(array $history, string $userMessage, string $systemInstruction): ?string {
        $contents = $history;
        $contents[] = ['role' => 'user', 'parts' => [['text' => $userMessage]]];

        $payload = [
            'contents' => $contents,
            'systemInstruction' => ['parts' => [['text' => $systemInstruction]]],
            'generationConfig' => [
                'temperature' => 0.6,
                'topP' => 0.9,
                'topK' => 40,
                'maxOutputTokens' => 512,
            ],
        ];

        $ch = curl_init($this->apiUrl . $this->apiKey);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 8,
        ]);
        $response = curl_exec($ch);
        $errno = curl_errno($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            ChatHelper::logError("Gemini API cURL error", ['errno' => $errno]);
            return null;
        }
        if ($httpCode !== 200) {
            ChatHelper::logError("Gemini API HTTP Error", ['code' => $httpCode, 'response' => $response]);
            return null;
        }

        $data = json_decode((string)$response, true);
        if (!is_array($data) || empty($data['candidates'][0]['content']['parts'][0]['text'])) {
            ChatHelper::logError("Gemini API: unexpected response shape", ['snippet' => mb_substr((string)$response, 0, 400)]);
            return null;
        }
        return (string)$data['candidates'][0]['content']['parts'][0]['text'];
    }
}

// ----------------------------------------------------------------------
// MAIN
// ----------------------------------------------------------------------
if (empty(GEMINI_API_KEY) || GEMINI_API_KEY === 'YOUR_GEMINI_API_KEY') {
    ChatHelper::sendJsonResponse(ResponseFormatter::text('AI service is not configured. Missing API Key on the server.'));
}

$db = new DatabaseFunctions($pdo);
$gemini = new GeminiService(GEMINI_API_KEY);

// System instruction: added policy tools.
$system_instruction = "
You are 'Look Kool AI Assistant', a friendly, stylish, and highly capable e-commerce assistant.

Core Rules:
1) NEVER invent info. Only rely on [AVAILABLE TOOLS] and [PRODUCT DATA] context.
2) When a user request maps to a tool, respond ONLY with the function call in this format:
   [FUNCTION_CALL: function_name(arg='value', ...)]
3) For broad/vague queries (e.g., 'summer wear'), infer search keywords from [PRODUCT DATA] (e.g., 'cotton', 'casual', 'maxi').
4) Distinguish singular vs plural: 'my last order' => get_last_order(); 'my orders' => get_orders(limit=3).
5) If the user asks for any policy (privacy, cancellation, shipping, refund), call the matching tool.
6) Keep responses concise and helpful.

[AVAILABLE TOOLS]
- Find products: [FUNCTION_CALL: search_products(query='<search term>')]
- Get product info: [FUNCTION_CALL: get_product_details(product_name='<name>')]
- Check stock: [FUNCTION_CALL: check_stock(product_name='<name>', size='<size>', color='<color>')]  // size & color optional
- Check recent orders: [FUNCTION_CALL: get_orders(limit=3)]
- Check last order: [FUNCTION_CALL: get_last_order()]
- Get store info: [FUNCTION_CALL: get_store_info()]
- Show privacy policy: [FUNCTION_CALL: get_privacy_policy()]
- Show cancellation policy: [FUNCTION_CALL: get_cancellation_policy()]
- Show shipping policy: [FUNCTION_CALL: get_shipping_policy()]
- Show refund policy: [FUNCTION_CALL: get_refund_policy()]

[PRODUCT DATA]
" . $db->getFullProductCatalogForAI() . "
---";

$inputRaw = file_get_contents('php://input') ?: '';
$input = json_decode($inputRaw, true);
$userMessage = isset($input['message']) ? trim((string)$input['message']) : '';

if ($userMessage === '') {
    ChatHelper::sendJsonResponse(ResponseFormatter::text('Message cannot be empty.'));
}

// Init conversation history store
if (!isset($_SESSION['chat_history']) || !is_array($_SESSION['chat_history'])) {
    $_SESSION['chat_history'] = [];
}
$history = $_SESSION['chat_history'];

// Ask Gemini
$aiReply = $gemini->generateResponse($history, $userMessage, $system_instruction);
if (!$aiReply) {
    ChatHelper::sendJsonResponse(ResponseFormatter::text("I'm having a little trouble thinking right now. Please try again."));
}

// Robust function-call extraction
function parse_function_call(string $text): ?array {
    // Match [FUNCTION_CALL: name(args)]
    if (!preg_match('/\[FUNCTION_CALL:\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\((.*?)\)\s*\]/s', $text, $m)) {
        return null;
    }
    $fn = $m[1];
    $argStr = trim($m[2]);

    // No-arg case
    if ($argStr === '' ) {
        return ['name' => $fn, 'args' => []];
    }

    // Parse key=value pairs; supports 'single' or "double" quotes, or bare tokens
    $args = [];
    $pattern = '/\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*=\s*(?:\'([^\']*)\'|"([^"]*)"|([^,\s]+))\s*(?:,|$)/';
    $offset = 0;
    while ($offset < strlen($argStr) && preg_match($pattern, $argStr, $mm, PREG_OFFSET_CAPTURE, $offset)) {
        $key = $mm[1][0];
        $val = '';
        if (!empty($mm[2][0])) $val = $mm[2][0];
        elseif (!empty($mm[3][0])) $val = $mm[3][0];
        elseif (!empty($mm[4][0])) $val = $mm[4][0];

        $args[$key] = $val;
        $offset = $mm[0][1] + strlen($mm[0][0]);
    }

    return ['name' => $fn, 'args' => $args];
}

$finalResponse = null;
$call = parse_function_call($aiReply);

// Helper to load and render a policy by filename
function load_policy_response(string $title, string $filename): array {
    $safeHtml = PolicyService::readPolicyHtml($filename);
    if ($safeHtml === null || $safeHtml === '') {
        return ResponseFormatter::text("$title not available right now. Please check the website footer or try again later.", ["Store info"]);
    }
    return ResponseFormatter::formatPolicy($title, $safeHtml);
}

if ($call !== null) {
    $name = strtolower($call['name']);
    $args = $call['args'];

    try {
        switch ($name) {
            case 'search_products':
                $query = $args['query'] ?? $userMessage; // fallback
                $products = $db->searchProducts((string)$query);
                $finalResponse = ResponseFormatter::formatProductResults($products, $userMessage);
                break;

            case 'get_product_details':
                $productName = $args['product_name'] ?? '';
                $product = $db->getProductDetails((string)$productName);
                $finalResponse = ResponseFormatter::formatProductDetails($product);
                break;

            case 'check_stock':
                $pn = $args['product_name'] ?? '';
                $size = $args['size'] ?? null;
                $color = $args['color'] ?? null;
                $stock = $db->checkStock((string)$pn, $size, $color);
                $finalResponse = ResponseFormatter::text($stock);
                break;

            case 'get_orders':
                $limit = isset($args['limit']) ? (int)$args['limit'] : 3;
                if ($limit < 1 || $limit > 10) $limit = 3;
                $orders = $db->getOrders($limit);
                $finalResponse = ResponseFormatter::formatOrderResults($orders);
                break;

            case 'get_last_order':
                $orders = $db->getOrders(1);
                $finalResponse = ResponseFormatter::formatSingleOrderResult($orders);
                break;

            case 'get_store_info':
                $finalResponse = ResponseFormatter::formatStoreInfo();
                break;

            // NEW: Policy handlers (expects files in the same directory)
            case 'get_privacy_policy':
                $finalResponse = load_policy_response('Privacy policy', 'privacy.html');
                break;

            case 'get_cancellation_policy':
                $finalResponse = load_policy_response('Cancellation policy', 'cancellation.html');
                break;

            case 'get_shipping_policy':
                $finalResponse = load_policy_response('Shipping policy', 'shipping.html');
                break;

            case 'get_refund_policy':
                $finalResponse = load_policy_response('Refund policy', 'refund.html');
                break;

            default:
                $finalResponse = ResponseFormatter::text("I recognized a command but couldn't execute it. Please rephrase.");
        }
    } catch (Throwable $e) {
        ChatHelper::logError("Handler failure", ['fn' => $name, 'err' => $e->getMessage()]);
        $finalResponse = ResponseFormatter::text("I ran into an issue executing that request. Please try again.");
    }
} else {
    // Plain text reply
    $finalResponse = ResponseFormatter::text($aiReply);
}

// Maintain stable, compact history (text-only)
$botHistoryText = $finalResponse['content'] ?? (string)$aiReply;

$_SESSION['chat_history'][] = ['role' => 'user', 'parts' => [['text' => $userMessage]]];
$_SESSION['chat_history'][] = ['role' => 'model', 'parts' => [['text' => $botHistoryText]]];
$_SESSION['chat_history'] = array_slice($_SESSION['chat_history'], -CONVERSATION_HISTORY_LIMIT);

// Validate response shape to protect the frontend
if (!isset($finalResponse['type'], $finalResponse['content']) || !is_string($finalResponse['type']) || !is_string($finalResponse['content'])) {
    $finalResponse = ResponseFormatter::text("I encountered an unexpected issue with the server response. Please try rephrasing.");
}

ChatHelper::sendJsonResponse($finalResponse);
