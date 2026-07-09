<?php
defined('ABSPATH') || exit;

class HPA_Ajax {
    private static ?self $instance = null;
    public static function get_instance(): self {
        if (!self::$instance) self::$instance = new self();
        return self::$instance;
    }
    private function __construct() {
        add_action('wp_ajax_hpa_send_message',        [$this, 'send_message']);
        add_action('wp_ajax_nopriv_hpa_send_message', [$this, 'send_message']);
        add_action('wp_ajax_hpa_clear_history',        [$this, 'clear_history']);
        add_action('wp_ajax_nopriv_hpa_clear_history', [$this, 'clear_history']);
        add_action('wp_ajax_hpa_test_connection',      [$this, 'test_connection']);
        // اعمال مستقیم timeout روی cURL handle — رفع محدودیت ۲۰ ثانیه هاست
        add_action('http_api_curl', [$this, 'force_curl_timeout'], 10, 3);
    }

    public function force_curl_timeout($handle, $r, $url): void {
        if (strpos((string)$url, 'n8n.healthpars.com') !== false) {
            $t = absint(get_option('hpa_timeout', 90));
            curl_setopt($handle, CURLOPT_TIMEOUT,        $t);
            curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 15);
            // اجبار IPv4 — رفع مشکل رایج مسیریابی IPv6 در برخی هاست‌ها
            curl_setopt($handle, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        }
    }

    public function send_message(): void {
        if (!check_ajax_referer('hpa_nonce', 'nonce', false))
            wp_send_json_error(['message' => 'درخواست نامعتبر.'], 403);

        $message    = sanitize_textarea_field(wp_unslash($_POST['message']    ?? ''));
        $session_id = sanitize_text_field(    wp_unslash($_POST['session_id'] ?? ''));
        $user_id    = absint($_POST['user_id'] ?? 0);

        if (empty($message))
            wp_send_json_error(['message' => 'پیام خالی است.'], 400);
        if (mb_strlen($message) > 2000)
            wp_send_json_error(['message' => 'پیام خیلی طولانی است (حداکثر ۲۰۰۰ کاراکتر).'], 400);
        if (empty($session_id))
            wp_send_json_error(['message' => 'session_id نامعتبر.'], 400);

        $this->db_save($session_id, $user_id, 'user', $message);

        $result = $this->call_n8n($message, $session_id);

        if (is_wp_error($result))
            wp_send_json_error(['message' => $result->get_error_message()], 503);

        $this->db_save($session_id, $user_id, 'assistant', $result['answer']);

        wp_send_json_success([
            'answer'  => $result['answer'],
            'sources' => array_slice($result['sources'] ?? [], 0, 3),
        ]);
    }

    private function call_n8n(string $message, string $session_id): array|\WP_Error {
        $url     = get_option('hpa_webhook_url');
        $method  = strtoupper(get_option('hpa_webhook_method', 'POST'));
        $timeout = absint(get_option('hpa_timeout', 90));
        $site_url= get_option('hpa_site_url', get_site_url());

        if (empty($url))
            return new \WP_Error('no_webhook', 'آدرس Webhook تنظیم نشده است.');

        /* payload دقیقاً مطابق فیلدهای n8n:
           AI Agent می‌خواند: $json.body.question و $json.body.sessionId */
        $payload = wp_json_encode([
            'question'  => $message,
            'sessionId' => $session_id,
            'site_url'  => $site_url,
        ]);

        $response = wp_remote_request($url, [
            'method'      => $method,
            'timeout'     => $timeout,
            'headers'     => [
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
                'User-Agent'   => 'HealthparsAssistant/' . HPA_VERSION,
            ],
            'body'        => $payload,
            'data_format' => 'body',
            'sslverify'   => true,
        ]);

        if (is_wp_error($response)) {
            $code = $response->get_error_code();
            $msg  = $response->get_error_message();
            if (str_contains($msg, 'timed out') || str_contains($code, 'timeout'))
                return new \WP_Error($code, "پاسخ n8n در {$timeout} ثانیه نرسید. اگر تکرار شد، مقدار Timeout را افزایش دهید.");
            return new \WP_Error($code, "خطا در اتصال: {$msg}");
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($code < 200 || $code >= 300)
            return new \WP_Error('http_error', "n8n کد {$code} برگرداند.");
        if (empty($body))
            return new \WP_Error('empty', 'پاسخ خالی از n8n.');

        $data = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE)
            return ['answer' => sanitize_textarea_field($body), 'sources' => []];

        // n8n با respondWith=allIncomingItems همیشه آرایه برمی‌گرداند: [{...}]
        if (is_array($data) && isset($data[0]) && is_array($data[0]))
            $data = $data[0];

        $answer = $data['answer'] ?? $data['output'] ?? $data['text'] ?? $data['response'] ?? null;

        if (empty($answer))
            return new \WP_Error('no_answer', 'پاسخی از n8n دریافت نشد. فیلد «answer» در نود Edit Fields را بررسی کنید.');

        return [
            'answer'  => sanitize_textarea_field((string)$answer),
            'sources' => is_array($data['sources'] ?? null) ? $data['sources'] : [],
        ];
    }

    public function clear_history(): void {
        if (!check_ajax_referer('hpa_nonce', 'nonce', false))
            wp_send_json_error([], 403);
        $sid = sanitize_text_field($_POST['session_id'] ?? '');
        if ($sid) {
            global $wpdb;
            $wpdb->delete("{$wpdb->prefix}hpa_chat_sessions", ['session_id' => $sid], ['%s']);
        }
        wp_send_json_success();
    }

    public function test_connection(): void {
        if (!current_user_can('manage_options'))
            wp_send_json_error(['message' => 'دسترسی ندارید.'], 403);
        if (!check_ajax_referer('hpa_admin_nonce', 'nonce', false))
            wp_send_json_error(['message' => 'نامعتبر.'], 403);

        $result = $this->call_n8n('آیا ضربان قلب اندازه‌گیری می‌شود؟', 'admin-test-' . time());

        if (is_wp_error($result))
            wp_send_json_error(['message' => $result->get_error_message()]);

        wp_send_json_success(['message' => 'موفق! پاسخ: ' . mb_substr($result['answer'], 0, 120) . '…']);
    }

    private function db_save(string $sid, int $uid, string $role, string $msg): void {
        global $wpdb;
        $wpdb->insert("{$wpdb->prefix}hpa_chat_sessions", [
            'session_id' => $sid, 'user_id' => $uid,
            'role' => $role, 'message' => $msg,
            'ip_hash'    => isset($_SERVER['REMOTE_ADDR']) ? hash('sha256', $_SERVER['REMOTE_ADDR']) : null,
            'created_at' => current_time('mysql'),
        ], ['%s','%d','%s','%s','%s','%s']);
    }
}
