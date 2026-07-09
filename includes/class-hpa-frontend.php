<?php
defined('ABSPATH') || exit;

class HPA_Frontend {
    private static ?self $instance = null;
    public static function get_instance(): self {
        if (!self::$instance) self::$instance = new self();
        return self::$instance;
    }
    private function __construct() {
        add_action('wp_enqueue_scripts', [$this, 'enqueue']);
        add_action('wp_footer',          [$this, 'render']);
    }

    public function enqueue(): void {
        $pos = get_option('hpa_position', 'bottom-left');

        wp_enqueue_style('hpa-chat', HPA_URL . 'assets/css/chatbot.css', [], HPA_VERSION);

        $extra = '';
        if ($pos === 'bottom-right')
            $extra = '#hpa-wrapper{left:auto!important;right:24px!important;}
                      #hpa-box{left:auto!important;right:0!important;transform-origin:bottom right!important;}
                      #hpa-greet{left:auto!important;right:0!important;}';
        wp_add_inline_style('hpa-chat', $extra);

        wp_enqueue_script('hpa-chat', HPA_URL . 'assets/js/chatbot.js', [], HPA_VERSION, true);
        wp_localize_script('hpa-chat', 'hpaConfig', [
            'ajaxUrl'     => admin_url('admin-ajax.php'),
            'nonce'       => wp_create_nonce('hpa_nonce'),
            'sessionId'   => $this->session_id(),
            'userId'      => get_current_user_id(),
            'botName'     => esc_js(get_option('hpa_bot_name', 'دستیار سلامت پارس')),
            'welcomeMsg'  => esc_js(str_replace('\n', "\n", get_option('hpa_welcome_message', 'سلام!'))),
            'placeholder' => esc_js(get_option('hpa_placeholder', 'پیام خود را بنویسید...')),
            'showSources' => get_option('hpa_show_sources', '1') === '1',
            'logoUrl'     => esc_url(HPA_URL . 'assets/images/logo.png'),
            'siteUrl'     => esc_url(get_option('hpa_site_url', 'https://healthpars.ir')),
            'greetText'   => 'من دستیار هوشمند سلامت پارس هستم، سوالی دارید بفرمایید.',
        ]);
    }

    public function render(): void {
        $name    = esc_html(get_option('hpa_bot_name', 'دستیار سلامت پارس'));
        $logo    = esc_url(HPA_URL . 'assets/images/logo.png');
        $ph      = esc_attr(get_option('hpa_placeholder', 'پیام خود را بنویسید...'));
        $siteurl = esc_url(get_option('hpa_site_url', 'https://healthpars.ir'));
        ?>
<div id="hpa-wrapper" dir="rtl" role="complementary" aria-label="<?php echo $name; ?>">

    <!-- ── حباب خوشامدگویی ── -->
    <div id="hpa-greet" hidden aria-live="polite">
        <span id="hpa-greet-text">من دستیار هوشمند سلامت پارس هستم، سوالی دارید بفرمایید.</span>
        <button id="hpa-greet-x" type="button" aria-label="بستن">×</button>
    </div>

    <!-- ── دکمه شناور (FAB) ── -->
    <button id="hpa-fab" type="button"
            aria-expanded="false" aria-controls="hpa-box"
            title="<?php echo $name; ?>">
        <span id="hpa-fab-ring"></span>
        <img id="hpa-fab-img" src="<?php echo $logo; ?>" alt="<?php echo $name; ?>" width="38" height="38">
        <svg id="hpa-fab-x" viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display:none">
            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
        </svg>
        <span id="hpa-badge" hidden></span>
    </button>

    <!-- ── پنجره چت ── -->
    <div id="hpa-box" role="dialog" aria-modal="false"
         aria-label="<?php echo $name; ?>" hidden>

        <!-- هدر با لوگو -->
        <div id="hpa-hdr">
            <div id="hpa-hdr-l">
                <img id="hpa-hdr-logo" src="<?php echo $logo; ?>" alt="<?php echo $name; ?>" width="40" height="40">
                <div>
                    <div id="hpa-hdr-name"><?php echo $name; ?></div>
                    <div id="hpa-hdr-sub"><span class="hpa-dot"></span> سلامت پارس &bull; هوش مصنوعی</div>
                </div>
            </div>
            <div id="hpa-hdr-r">
                <button type="button" id="hpa-btn-clear" title="پاک کردن مکالمه">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>
                    </svg>
                </button>
                <button type="button" id="hpa-btn-close" title="بستن">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- منطقه پیام‌ها -->
        <div id="hpa-msgs" role="log" aria-live="polite" aria-relevant="additions"></div>

        <!-- انیمیشن تایپ -->
        <div id="hpa-typing" hidden aria-hidden="true">
            <img src="<?php echo $logo; ?>" width="24" height="24" alt="">
            <div id="hpa-dots"><span></span><span></span><span></span></div>
        </div>

        <!-- هشدار -->
        <div id="hpa-warn">
            <svg viewBox="0 0 20 20" fill="currentColor" width="12" height="12" style="flex-shrink:0">
                <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
            </svg>
            اطلاعات عمومی — جایگزین مشاوره پزشکی تخصصی نیست.
        </div>

        <!-- ورودی -->
        <div id="hpa-inp-wrap">
            <textarea id="hpa-inp" placeholder="<?php echo $ph; ?>"
                      rows="1" maxlength="2000" aria-label="متن پیام" dir="auto"></textarea>
            <button type="button" id="hpa-send" aria-label="ارسال پیام" disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <line x1="22" y1="2" x2="11" y2="13"/>
                    <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                </svg>
            </button>
        </div>

        <!-- فوتر -->
        <div id="hpa-foot">
            <a href="<?php echo $siteurl; ?>" target="_blank" rel="noopener">
                <img src="<?php echo $logo; ?>" width="12" height="12" alt="" style="border-radius:2px;vertical-align:middle;">
                سلامت پارس
            </a>
        </div>
    </div><!-- /hpa-box -->

</div><!-- /hpa-wrapper -->
        <?php
    }

    private function session_id(): string {
        if (!session_id()) @session_start();
        if (empty($_SESSION['hpa_sid'])) $_SESSION['hpa_sid'] = wp_generate_uuid4();
        return $_SESSION['hpa_sid'];
    }
}
