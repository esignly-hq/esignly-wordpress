<?php
/**
 * Plugin Name: eSignly eSignatures & Agreement Forms
 * Plugin URI: https://www.esignly.com/integrations.html
 * Description: Embed eSignly template signing request forms via shortcode [esignly_sign_form], auto-load templates in WP Admin, and trigger automated WooCommerce post-order contracts.
 * Version: 1.1.0
 * Author: eSignly (Cyber Infrastructure LLC)
 * Author URI: https://www.esignly.com
 * License: GPLv2 or later
 * Text Domain: esignly-esignatures-agreement-forms
 */
if (!defined('ABSPATH')) { exit; }

function esignly_fetch_templates($api_key) {
    if (empty($api_key)) {
        return new WP_Error('esignly_no_key', 'Enter your eSignly API key to load reusable templates.');
    }
    $res = wp_remote_get('https://acc.esignly.com/api/v1/api/templates', [
        'timeout' => 20,
        'headers' => [
            'Authorization' => 'Bearer ' . $api_key,
            'X-Api-Key'     => $api_key,
            'Accept'        => 'application/json',
        ],
    ]);
    if (is_wp_error($res)) return $res;
    $code = wp_remote_retrieve_response_code($res);
    $body = json_decode(wp_remote_retrieve_body($res), true);
    if ($code < 200 || $code >= 300) {
        return new WP_Error('esignly_http', 'API returned HTTP ' . $code . '. Verify your API key on acc.esignly.com.');
    }
    if (isset($body['templates']) && is_array($body['templates'])) return $body['templates'];
    if (isset($body['data']) && is_array($body['data'])) return $body['data'];
    return is_array($body) ? $body : [];
}

add_action('admin_menu', function () {
    add_options_page('eSignly eSignatures', 'eSignly', 'manage_options', 'esignly-settings', function () {
        if (!current_user_can('manage_options')) return;
        if (isset($_POST['esignly_save']) && check_admin_referer('esignly_save_opts')) {
            update_option('esignly_api_key', sanitize_text_field(wp_unslash($_POST['esignly_api_key'] ?? '')));
            update_option('esignly_woo_template_key', sanitize_text_field(wp_unslash($_POST['esignly_woo_template_key'] ?? '')));
            echo '<div class="updated"><p>eSignly settings saved.</p></div>';
        }
        $key = get_option('esignly_api_key', '');
        $woo = get_option('esignly_woo_template_key', '');
        $templates = !empty($key) ? esignly_fetch_templates($key) : [];

        echo '<div class="wrap"><h1>eSignly eSignatures &amp; Agreement Forms</h1>';
        echo '<div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;padding:12px 16px;margin:12px 0;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;">';
        echo '<div><strong>eSignly Workspace &amp; Upgrades:</strong> Manage API keys, templates, AI Contract Intelligence, or upgrade your plan anytime.</div>';
        echo '<div style="display:flex;flex-wrap:wrap;gap:8px;">';
        echo '<a class="button" target="_blank" rel="noopener" href="https://acc.esignly.com/?pane=api-settings&ref=wp_plugin">Get API Key</a>';
        echo '<a class="button" target="_blank" rel="noopener" href="https://acc.esignly.com/?pane=reusable-templates&ref=wp_plugin">Manage Templates</a>';
        echo '<a class="button" target="_blank" rel="noopener" href="https://acc.esignly.com/?pane=contract-intelligence&ref=wp_plugin">AI Contract Intelligence</a>';
        echo '<a class="button button-primary" style="background:#dc2626;border-color:#dc2626" target="_blank" rel="noopener" href="https://acc.esignly.com/?pane=pricing&ref=wp_plugin_upgrade">Upgrade Plan / Credits &rarr;</a>';
        echo '<a class="button" target="_blank" rel="noopener" href="https://acc.esignly.com/?pane=transactions&ref=wp_plugin_billing">Billing &amp; Top-Up</a>';
        echo '</div></div>';

        echo '<form method="post">';
        wp_nonce_field('esignly_save_opts');
        echo '<table class="form-table">';
        echo '<tr><th>API Key</th><td><input type="password" name="esignly_api_key" value="' . esc_attr($key) . '" class="regular-text"> ';
        echo '<p class="description">Create a Test or Live API key in <a target="_blank" rel="noopener" href="https://acc.esignly.com/?pane=api-settings&ref=wp_plugin">eSignly API Settings</a>.</p></td></tr>';

        echo '<tr><th>WooCommerce Auto-Send Template (optional)</th><td>';
        if (!is_wp_error($templates) && !empty($templates)) {
            echo '<select name="esignly_woo_template_key" class="regular-text"><option value="">— Disabled —</option>';
            foreach ($templates as $tpl) {
                $tk = $tpl['template_key'] ?? ($tpl['id'] ?? '');
                $tt = $tpl['title'] ?? ($tpl['name'] ?? $tk);
                if (empty($tk)) continue;
                echo '<option value="' . esc_attr($tk) . '" ' . selected($woo, $tk, false) . '>' . esc_html($tt . ' (' . $tk . ')') . '</option>';
            }
            echo '</select>';
        } else {
            echo '<input type="text" name="esignly_woo_template_key" value="' . esc_attr($woo) . '" class="regular-text">';
        }
        echo '<p class="description">Automatically sends this agreement when a WooCommerce order is marked Completed.</p></td></tr></table>';
        echo '<p><button type="submit" name="esignly_save" class="button button-primary">Save Settings &amp; Test Connection</button></p></form>';

        if (is_wp_error($templates)) {
            echo '<div class="notice notice-error"><p><strong>Connection check:</strong> ' . esc_html($templates->get_error_message()) . '</p></div>';
        } elseif (!empty($key)) {
            echo '<h2>Available Templates &amp; Ready-to-Paste Shortcodes (' . count($templates) . ')</h2>';
            if (empty($templates)) {
                echo '<p>Connected! Create your first reusable template in <a target="_blank" rel="noopener" href="https://acc.esignly.com/?pane=reusable-templates&ref=wp_plugin">eSignly Templates</a>.</p>';
            } else {
                echo '<table class="widefat striped"><thead><tr><th>Template</th><th>Shortcode (paste into any page or post)</th></tr></thead><tbody>';
                foreach ($templates as $tpl) {
                    $tk = $tpl['template_key'] ?? ($tpl['id'] ?? '');
                    $tt = $tpl['title'] ?? ($tpl['name'] ?? 'Agreement');
                    if (empty($tk)) continue;
                    $sc = '[esignly_sign_form template="' . $tk . '" title="' . $tt . '" role="Signer 1"]';
                    echo '<tr><td><strong>' . esc_html($tt) . '</strong></td><td><code>' . esc_html($sc) . '</code></td></tr>';
                }
                echo '</tbody></table>';
            }
        } else {
            echo '<p>Shortcode usage: <code>[esignly_sign_form template="YOUR_TEMPLATE_KEY" title="Mutual NDA" role="Signer 1" button="Request eSignature"]</code></p>';
        }
        echo '</div>';
    });
});

function esignly_extract_api_error($body, $code) {
    if (is_array($body)) {
        if (isset($body['error']) && is_array($body['error'])) {
            $msg = $body['error']['message'] ?? ($body['error']['detail'] ?? '');
            $ec  = $body['error']['code'] ?? '';
            if (!empty($msg) && !empty($ec)) return $msg . ' (' . $ec . ')';
            if (!empty($msg)) return (string) $msg;
            if (!empty($ec)) return (string) $ec;
        }
        if (isset($body['error']) && is_string($body['error']) && $body['error'] !== '') return $body['error'];
        if (isset($body['message']) && is_string($body['message']) && $body['message'] !== '') return $body['message'];
    }
    return 'HTTP ' . (int) $code;
}

function esignly_send_from_template($template_key, $title, $name, $email, $role = 'Signer 1', $idempotency_key = '') {
    $api_key = get_option('esignly_api_key', '');
    if (empty($api_key) || empty($template_key) || !is_email($email)) {
        return new WP_Error('esignly_config', 'eSignly API key, template key, and valid email are required.');
    }
    $idem = !empty($idempotency_key)
        ? sanitize_text_field($idempotency_key)
        : ('wp-' . (function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : uniqid('', true)));
    $res = wp_remote_post('https://acc.esignly.com/api/v1/api/signing-requests/from-template', [
        'timeout' => 25,
        'headers' => [
            'Authorization'   => 'Bearer ' . $api_key,
            'X-Api-Key'       => $api_key,
            'Idempotency-Key' => $idem,
            'Content-Type'    => 'application/json',
            'Accept'          => 'application/json',
        ],
        'body' => wp_json_encode([
            'template_key'    => $template_key,
            'title'           => $title,
            'chain'           => false,
            'idempotency_key' => $idem,
            'recipients'      => [['role' => $role, 'name' => $name, 'email' => $email]],
        ]),
    ]);
    if (is_wp_error($res)) return $res;
    $code = wp_remote_retrieve_response_code($res);
    if ($code === 402) {
        return new WP_Error('esignly_credits', 'Signing credits exhausted. Site admin: please top up or upgrade your eSignly plan at https://acc.esignly.com/?pane=pricing&ref=wp_402');
    }
    if ($code < 200 || $code >= 300) {
        $body = json_decode(wp_remote_retrieve_body($res), true);
        return new WP_Error('esignly_api_error', esignly_extract_api_error($body, $code));
    }
    return $res;
}

add_shortcode('esignly_sign_form', function ($atts) {
    $a = shortcode_atts([
        'template' => '',
        'title'    => 'Agreement',
        'role'     => 'Signer 1',
        'button'   => 'Request eSignature',
    ], $atts);
    $msg = '';
    if (isset($_POST['esignly_front_submit'])) {
        $nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
        if (wp_verify_nonce($nonce, 'esignly_front_nonce')) {
            $name  = sanitize_text_field(wp_unslash($_POST['esignly_name'] ?? ''));
            $email = sanitize_email(wp_unslash($_POST['esignly_email'] ?? ''));
            $res   = esignly_send_from_template($a['template'], $a['title'] . ' - ' . $name, $name, $email, $a['role']);
            $msg   = is_wp_error($res)
                ? '<p style="color:#b91c1c;font-weight:600">' . esc_html($res->get_error_message()) . '</p>'
                : '<p style="color:#15803d;font-weight:600">Signing request sent! Please check your email to review and sign.</p>';
        }
    }
    ob_start();
    echo wp_kses_post($msg);
    echo '<form method="post" style="max-width:440px;padding:18px;border:1px solid #e2e8f0;border-radius:10px;background:#fff">';
    wp_nonce_field('esignly_front_nonce');
    echo '<p><label style="display:block;font-weight:600">Full Name<br><input type="text" name="esignly_name" required style="width:100%;padding:9px;border:1px solid #cbd5e1;border-radius:6px;margin-top:4px"></label></p>';
    echo '<p><label style="display:block;font-weight:600">Email Address<br><input type="email" name="esignly_email" required style="width:100%;padding:9px;border:1px solid #cbd5e1;border-radius:6px;margin-top:4px"></label></p>';
    echo '<p><button type="submit" name="esignly_front_submit" style="background:#0369a1;color:#fff;padding:10px 18px;border:0;border-radius:7px;font-weight:700;cursor:pointer">' . esc_html($a['button']) . '</button></p>';
    echo '</form>';
    return ob_get_clean();
});

add_action('woocommerce_order_status_completed', function ($order_id) {
    $tpl = get_option('esignly_woo_template_key', '');
    if (empty($tpl) || !function_exists('wc_get_order')) return;
    $order = wc_get_order($order_id);
    if (!$order) return;
    esignly_send_from_template(
        $tpl,
        'Order #' . $order_id . ' Agreement',
        trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
        $order->get_billing_email(),
        'Signer 1',
        'wp-woo-' . (int) $order_id . '-' . substr(md5($tpl), 0, 8)
    );
});
