<?php
defined('ABSPATH') || exit;

class HPA_Settings {
    private static ?self $instance = null;
    public static function get_instance(): self {
        if (!self::$instance) self::$instance = new self();
        return self::$instance;
    }
    private function __construct() {
        add_action('admin_menu',            [$this, 'add_menu']);
        add_action('admin_init',            [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'admin_assets']);
    }

    public function add_menu(): void {
        add_options_page('Healthpars Assistant', 'Healthpars Assistant',
            'manage_options', 'healthpars-assistant', [$this, 'render_page']);
    }

    public function register_settings(): void {
        $map = [
            'hpa_webhook_url'    => 'esc_url_raw',
            'hpa_site_url'       => 'esc_url_raw',
            'hpa_webhook_method' => 'sanitize_text_field',
            'hpa_bot_name'       => 'sanitize_text_field',
            'hpa_welcome_message'=> 'sanitize_textarea_field',
            'hpa_placeholder'    => 'sanitize_text_field',
            'hpa_position'       => 'sanitize_text_field',
            'hpa_max_history'    => 'absint',
            'hpa_timeout'        => 'absint',
            'hpa_show_sources'   => 'sanitize_text_field',
        ];
        foreach ($map as $k => $fn)
            register_setting('hpa_group', $k, ['sanitize_callback' => $fn]);
    }

    public function admin_assets(string $hook): void {
        if ($hook !== 'settings_page_healthpars-assistant') return;
        wp_add_inline_style('wp-admin', $this->admin_css());
    }

    private function admin_css(): string { return '
        .hpa-wrap{direction:rtl;font-family:Tahoma,Arial,sans-serif}
        .hpa-header{display:flex;align-items:center;gap:14px;padding:18px 0 14px;border-bottom:3px solid #0A73BB;margin-bottom:22px}
        .hpa-header img{border-radius:10px}
        .hpa-header h1{margin:0;font-size:20px;background:linear-gradient(135deg,#004282,#0A73BB,#1D9649);-webkit-background-clip:text;-webkit-text-fill-color:transparent}
        .hpa-header p{margin:4px 0 0;color:#6b7280;font-size:12px}
        .hpa-layout{display:grid;grid-template-columns:1fr 290px;gap:18px;align-items:start}
        @media(max-width:900px){.hpa-layout{grid-template-columns:1fr}}
        .hpa-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;margin-bottom:18px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.06)}
        .hpa-card-hd{background:linear-gradient(135deg,#f0f7ff,#f0fff4);border-bottom:1px solid #e5e7eb;padding:11px 16px;font-weight:700;font-size:13.5px;color:#1e3a5f}
        .hpa-card-bd{padding:14px 16px}
        .hpa-card-bd .form-table th{padding-right:0;width:150px;font-weight:600;color:#374151;font-size:13px}
        .hpa-card-bd .form-table td{padding:8px 0}
        .hpa-sl{margin:0;padding:0;list-style:none}
        .hpa-sl li{display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px solid #f3f4f6;font-size:12.5px}
        .hpa-sl li:last-child{border:none}
        .hpa-ok{background:#d1fae5;color:#065f46;font-size:11px;padding:2px 8px;border-radius:20px;font-weight:600}
        .hpa-warn{background:#fef3c7;color:#92400e;font-size:11px;padding:2px 8px;border-radius:20px;font-weight:600}
        .hpa-info pre{background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:9px 11px;font-size:11px;direction:ltr;text-align:left;overflow-x:auto;margin:4px 0 10px;line-height:1.6}
        .hpa-info p{font-size:12px;margin:8px 0 2px;font-weight:600;color:#374151}
        #hpa-test-result{margin-top:9px;display:none}
    '; }

    public function render_page(): void {
        if (!current_user_can('manage_options')) return;
        $saved = isset($_GET['settings-updated']);
        $logo  = HPA_URL . 'assets/images/logo.png';
        ?>
        <div class="wrap hpa-wrap">
        <div class="hpa-header">
            <img src="<?php echo esc_url($logo); ?>" width="52" height="52" alt="logo">
            <div>
                <h1>Healthpars Assistant</h1>
                <p>دستیار هوشمند سلامت پارس — اتصال به n8n از طریق Cloudflare Tunnel</p>
            </div>
        </div>
        <?php if ($saved): ?><div class="notice notice-success is-dismissible"><p>✅ تنظیمات ذخیره شد.</p></div><?php endif; ?>

        <div class="hpa-layout">
        <div class="hpa-main">
        <form method="post" action="options.php">
        <?php settings_fields('hpa_group'); ?>

        <!-- کارت اتصال -->
        <div class="hpa-card">
            <div class="hpa-card-hd">🔗 تنظیمات اتصال n8n</div>
            <div class="hpa-card-bd">
            <table class="form-table">
                <tr>
                    <th>آدرس Webhook</th>
                    <td><input type="url" name="hpa_webhook_url" class="large-text"
                        value="<?php echo esc_attr(get_option('hpa_webhook_url')); ?>"
                        placeholder="https://n8n.healthpars.com/webhook/..."/>
                        <p class="description">همان URL که در Postman استفاده می‌کنید.</p>
                    </td>
                </tr>
                <tr>
                    <th>آدرس سایت (site_url)</th>
                    <td><input type="url" name="hpa_site_url" class="large-text"
                        value="<?php echo esc_attr(get_option('hpa_site_url','https://healthpars.ir')); ?>"
                        placeholder="https://healthpars.ir"/>
                        <p class="description">آدرس سایت که در فوتر چت‌بات و payload ارسالی استفاده می‌شود.</p>
                    </td>
                </tr>
                <tr>
                    <th>متد HTTP</th>
                    <td><select name="hpa_webhook_method">
                        <?php foreach(['POST','GET'] as $m): ?>
                        <option value="<?php echo $m ?>" <?php selected(get_option('hpa_webhook_method','POST'),$m) ?>><?php echo $m ?></option>
                        <?php endforeach; ?>
                    </select></td>
                </tr>
                <tr>
                    <th>Timeout (ثانیه)</th>
                    <td><input type="number" name="hpa_timeout" min="10" max="180" class="small-text"
                        value="<?php echo esc_attr(get_option('hpa_timeout',90)); ?>"/> ثانیه
                        <p class="description">حداقل ۹۰ ثانیه — چون RAG + LLM زمان‌بر است.</p>
                    </td>
                </tr>
            </table>
            </div>
        </div>

        <!-- کارت ظاهر -->
        <div class="hpa-card">
            <div class="hpa-card-hd">🎨 ظاهر و متن‌ها</div>
            <div class="hpa-card-bd">
            <table class="form-table">
                <tr>
                    <th>نام دستیار</th>
                    <td><input type="text" name="hpa_bot_name" class="regular-text"
                        value="<?php echo esc_attr(get_option('hpa_bot_name','دستیار سلامت پارس')); ?>"/></td>
                </tr>
                <tr>
                    <th>پیام خوشامدگویی</th>
                    <td><textarea name="hpa_welcome_message" rows="3" class="large-text"><?php
                        echo esc_textarea(get_option('hpa_welcome_message')); ?></textarea></td>
                </tr>
                <tr>
                    <th>Placeholder</th>
                    <td><input type="text" name="hpa_placeholder" class="regular-text"
                        value="<?php echo esc_attr(get_option('hpa_placeholder','پیام خود را بنویسید...')); ?>"/></td>
                </tr>
                <tr>
                    <th>موقعیت ویجت</th>
                    <td><select name="hpa_position">
                        <option value="bottom-left"  <?php selected(get_option('hpa_position'),'bottom-left')  ?>>پایین چپ</option>
                        <option value="bottom-right" <?php selected(get_option('hpa_position'),'bottom-right') ?>>پایین راست</option>
                    </select></td>
                </tr>
                <tr>
                    <th>نمایش منابع</th>
                    <td><label><input type="checkbox" name="hpa_show_sources" value="1"
                        <?php checked(get_option('hpa_show_sources','1'),'1'); ?>/> نمایش لینک منابع در پاسخ‌ها</label></td>
                </tr>
                <tr>
                    <th>حداکثر تاریخچه</th>
                    <td><input type="number" name="hpa_max_history" min="2" max="20" class="small-text"
                        value="<?php echo esc_attr(get_option('hpa_max_history',10)); ?>"/> پیام</td>
                </tr>
            </table>
            </div>
        </div>
        <?php submit_button('💾 ذخیره تنظیمات','primary large'); ?>
        </form>
        </div><!-- /main -->

        <!-- سایدبار -->
        <div class="hpa-sidebar">
        <div class="hpa-card">
            <div class="hpa-card-hd">📡 وضعیت سیستم</div>
            <div class="hpa-card-bd">
            <ul class="hpa-sl">
                <li><span>PHP</span><span class="hpa-ok">✓ <?php echo PHP_VERSION ?></span></li>
                <li><span>WordPress</span><span class="hpa-ok">✓ <?php echo get_bloginfo('version') ?></span></li>
                <li><span>Webhook</span>
                    <span class="<?php echo get_option('hpa_webhook_url') ? 'hpa-ok' : 'hpa-warn'; ?>">
                        <?php echo get_option('hpa_webhook_url') ? '✓ تنظیم شده' : '⚠ تنظیم نشده'; ?>
                    </span>
                </li>
                <li><span>Site URL</span>
                    <span class="<?php echo get_option('hpa_site_url') ? 'hpa-ok' : 'hpa-warn'; ?>">
                        <?php echo get_option('hpa_site_url') ? '✓ تنظیم شده' : '⚠ تنظیم نشده'; ?>
                    </span>
                </li>
                <?php
                global $wpdb;
                $t = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}hpa_chat_sessions'");
                ?>
                <li><span>جدول DB</span>
                    <span class="<?php echo $t ? 'hpa-ok':'hpa-warn'; ?>"><?php echo $t?'✓ موجود':'⚠ ندارد';?></span>
                </li>
            </ul>
            <button type="button" id="hpa-test-btn" class="button button-secondary" style="width:100%;margin-top:10px;">
                🧪 تست اتصال به n8n
            </button>
            <div id="hpa-test-result"></div>
            </div>
        </div>

        <div class="hpa-card">
            <div class="hpa-card-hd">📊 آمار مکالمات</div>
            <div class="hpa-card-bd">
            <?php
            $tbl   = $wpdb->prefix . 'hpa_chat_sessions';
            $total = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$tbl} WHERE role='user'");
            $today = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$tbl} WHERE role='user' AND DATE(created_at)=CURDATE()");
            $sess  = (int)$wpdb->get_var("SELECT COUNT(DISTINCT session_id) FROM {$tbl}");
            ?>
            <ul class="hpa-sl">
                <li><span>کل سوالات</span><strong><?php echo number_format($total); ?></strong></li>
                <li><span>امروز</span><strong><?php echo number_format($today); ?></strong></li>
                <li><span>جلسات</span><strong><?php echo number_format($sess); ?></strong></li>
            </ul>
            </div>
        </div>

        <div class="hpa-card hpa-info">
            <div class="hpa-card-hd">📋 فرمت JSON</div>
            <div class="hpa-card-bd">
            <p>ارسالی به n8n:</p>
            <pre>{"question":"...","sessionId":"..."}</pre>
            <p>دریافتی از n8n:</p>
            <pre>[{"success":true,"answer":"...","sessionId":"..."}]</pre>
            </div>
        </div>
        </div><!-- /sidebar -->
        </div><!-- /layout -->
        </div><!-- /wrap -->

        <script>
        document.getElementById('hpa-test-btn')?.addEventListener('click',function(){
            const btn=this,res=document.getElementById('hpa-test-result');
            btn.disabled=true;btn.textContent='⏳ در حال تست...';res.style.display='none';
            fetch(ajaxurl,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:new URLSearchParams({action:'hpa_test_connection',nonce:'<?php echo wp_create_nonce("hpa_admin_nonce"); ?>'})})
            .then(r=>r.json()).then(d=>{
                res.style.display='block';
                res.innerHTML=d.success
                    ?'<div style="color:#065f46;background:#d1fae5;padding:8px;border-radius:6px;margin-top:6px;font-size:12px;">✅ '+d.data.message+'</div>'
                    :'<div style="color:#dc2626;background:#fef2f2;padding:8px;border-radius:6px;margin-top:6px;font-size:12px;">❌ '+(d.data?.message||'خطا')+'</div>';
            }).catch(()=>{res.style.display='block';res.innerHTML='<div style="color:#dc2626;background:#fef2f2;padding:8px;border-radius:6px;margin-top:6px;font-size:12px;">❌ خطا در تست</div>';})
            .finally(()=>{btn.disabled=false;btn.textContent='🧪 تست اتصال به n8n';});
        });
        </script>
        <?php
    }
}
