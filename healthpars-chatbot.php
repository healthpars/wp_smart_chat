<?php
/*
Plugin Name: HealthPars Smart Chatbot
Description: Smart FAQ Chatbot
Version: 7.0
*/

if (!defined('ABSPATH')) exit;



function hp_chatbot_assets() {

    wp_enqueue_style(
        'hp-chatbot-style',
        plugin_dir_url(__FILE__) . 'style.css',
        [],
        time()
    );

    wp_enqueue_script(
        'hp-chatbot-js',
        plugin_dir_url(__FILE__) . 'chatbot.js',
        [],
        time(),
        true
    );

}

add_action('wp_enqueue_scripts', 'hp_chatbot_assets');



function hp_chatbot_html() {

?>

<!-- POPUP -->

<div id="hp-popup">

    <div id="hp-popup-close">×</div>

    <div id="hp-popup-text">

        سلام، من دستیار هوشمند سلامت پارس هستم.
        <br>
        اگر سوالی دارید بفرمایید.

    </div>

</div>



<!-- CHAT BUTTON -->

<div id="hp-chat-button">

    <span></span>
    <span></span>
    <span></span>

</div>



<!-- CHATBOT -->

<div id="hp-chatbot">

    <div id="hp-header">

        <div>
            دستیار هوشمند سلامت پارس
        </div>

        <div id="hp-close">×</div>

    </div>



    <!-- TABS -->

    <div id="hp-top-message">

لطفا دسته بندی سوال خود را انتخاب نمایید

</div>

<div id="hp-tabs"></div>



    <!-- BODY -->

    <div id="hp-body"></div>



    <!-- KEYWORDS -->

    <div id="hp-keywords"></div>



    <!-- CUSTOM QUESTION -->

    <div id="hp-custom-question">

        <input
        type="text"
        id="hp-input"
        placeholder="سوال خود را بنویسید...">

        <button id="hp-send">

            ارسال

        </button>

    </div>

</div>

<?php

}

add_action('wp_footer', 'hp_chatbot_html');