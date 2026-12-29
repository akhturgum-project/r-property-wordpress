<?php
/**
 * WPCode Universal Snippet: R Property Contact Section (Address, WA, Email & Inquiry Form)
 * Shortcode: [rprop_contact] atau [rprop_contact_form]
 * Kompatibel langsung dengan WPCode: [wpcode id="..."]
 *
 * Deskripsi:
 * - Bagian 1: Kartu Alamat Kantor (Full Width)
 * - Bagian 2: Kartu WhatsApp & Email (2 Kolom sejajar di Desktop/Tablet, 1 Kolom di Mobile)
 * - Bagian 3: Form Inquiry (Name, Email, Phone Number + Searchable Country Code, Subject, Message)
 *   yang otomatis mengarahkan ke WhatsApp 6281212121482 saat tombol "Send Inquiry" diklik.
 * - Palet Warna R Property: Primary #008B94, Dark Navy #1E293B, Muted #64748B, Border #E2E8F0.
 */

if (!defined('ABSPATH')) exit;

if (!function_exists('rprop_render_contact_section')) {
    function rprop_render_contact_section($atts = array()) {
        $atts = shortcode_atts(array(
            'address'  => 'Jl. Bypass Ngurah Rai No.154, Sanur Kaja, Denpasar Selatan, Kota Denpasar, Bali 80227',
            'whatsapp' => '6281212121482',
            'email'    => 'hello@property-r.com',
        ), $atts, 'rprop_contact');

        $wa_clean   = preg_replace('/[^0-9]/', '', (string) $atts['whatsapp']);
        $wa_display = '+62 812-1212-1482';
        if ($wa_clean !== '6281212121482' && $wa_clean !== '') {
            $wa_display = '+' . $wa_clean;
        }
        $email_addr = sanitize_email($atts['email']);
        $uid        = 'rprop-contact-' . wp_rand(1000, 9999);

        ob_start();
        ?>
        <style>
        /* ==========================================================
           SCOPED STYLES: R PROPERTY CONTACT & INQUIRY FORM
           ========================================================== */
        #<?php echo esc_attr($uid); ?>.rprop-cnt-wrap {
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #1E293B;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        #<?php echo esc_attr($uid); ?> * {
            box-sizing: border-box;
        }

        /* 1. KARTU ALAMAT (FULL WIDTH) */
        #<?php echo esc_attr($uid); ?> .rprop-cnt-addr-card {
            position: relative;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 24px 26px;
            display: flex;
            align-items: flex-start;
            gap: 18px;
            overflow: hidden;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-icon-circle {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #E6F6F7;
            color: #008B94;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-icon-circle svg {
            width: 22px;
            height: 22px;
            stroke: currentColor;
            fill: none;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-addr-body {
            position: relative;
            z-index: 2;
            min-width: 0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-badge {
            display: inline-block;
            background: #008B94;
            color: #FFFFFF;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 5px;
            margin-bottom: 10px;
            line-height: 1.2;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-addr-text {
            margin: 0;
            font-size: 15px;
            font-weight: 600;
            color: #1E293B;
            line-height: 1.55;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-watermark {
            position: absolute;
            right: 22px;
            top: 50%;
            transform: translateY(-50%);
            width: 68px;
            height: 68px;
            color: #E2E8F0;
            opacity: 0.45;
            pointer-events: none;
            z-index: 1;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-watermark svg {
            width: 100%;
            height: 100%;
            stroke: currentColor;
            fill: none;
        }

        /* 2. BARIS WHATSAPP & EMAIL (2 KOLOM) */
        #<?php echo esc_attr($uid); ?> .rprop-cnt-channels {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-ch-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 22px 24px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
            text-decoration: none !important;
            transition: border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-ch-card:hover {
            border-color: #008B94;
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(0, 139, 148, 0.10);
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-ch-top {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-ch-lbl {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748B;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-ch-val {
            font-size: 16px;
            font-weight: 700;
            color: #1E293B;
            word-break: break-word;
            line-height: 1.3;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-ch-card:hover .rprop-cnt-ch-val {
            color: #008B94;
        }

        /* 3. KARTU FORM INQUIRY */
        #<?php echo esc_attr($uid); ?> .rprop-cnt-form-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 28px 26px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-field {
            display: flex;
            flex-direction: column;
            margin-bottom: 18px;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-label {
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748B;
            margin-bottom: 7px;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-input,
        #<?php echo esc_attr($uid); ?> .rprop-cnt-textarea {
            width: 100%;
            padding: 0 14px;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            background: #F8FAFC;
            color: #1E293B;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-input {
            height: 44px;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-textarea {
            min-height: 120px;
            padding: 12px 14px;
            resize: vertical;
            line-height: 1.5;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-input:focus,
        #<?php echo esc_attr($uid); ?> .rprop-cnt-textarea:focus {
            border-color: #008B94;
            background: #FFFFFF;
        }

        /* Phone + Searchable Country Code Dropdown */
        #<?php echo esc_attr($uid); ?> .rprop-cnt-phone-wrap {
            position: relative;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-phone-group {
            display: flex;
            align-items: stretch;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            background: #F8FAFC;
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-phone-group:focus-within {
            border-color: #008B94;
            background: #FFFFFF;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-btn {
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            min-width: 106px;
            height: 44px;
            padding: 0 14px;
            background: transparent;
            border: none;
            border-right: 1px solid #CBD5E1;
            color: #1E293B;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            flex-shrink: 0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-btn svg {
            width: 13px;
            height: 13px;
            stroke: #64748B;
            fill: none;
            transition: transform 0.2s ease;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-phone-wrap.is-open .rprop-cnt-cc-btn svg {
            transform: rotate(180deg);
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-phone-input {
            flex: 1;
            min-width: 0;
            height: 44px;
            padding: 0 14px;
            border: none;
            background: transparent;
            color: #1E293B;
            font-family: inherit;
            font-size: 14px;
            outline: none;
        }

        #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-dropdown {
            display: none;
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            width: 320px;
            max-width: 100%;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            box-shadow: 0 16px 36px rgba(15, 23, 42, 0.16);
            z-index: 50;
            overflow: hidden;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-phone-wrap.is-open .rprop-cnt-cc-dropdown {
            display: block;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-search-box {
            padding: 10px;
            border-bottom: 1px solid #E2E8F0;
            position: relative;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-search-box svg {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            width: 15px;
            height: 15px;
            stroke: #94A3B8;
            fill: none;
            pointer-events: none;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-search {
            width: 100%;
            height: 36px;
            padding: 0 12px 0 34px;
            border: 1.5px solid #008B94;
            border-radius: 6px;
            font-family: inherit;
            font-size: 13px;
            color: #1E293B;
            outline: none;
            background: #FFFFFF;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-list {
            max-height: 210px;
            overflow-y: auto;
            list-style: none;
            margin: 0;
            padding: 6px 0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 14px;
            font-size: 13.5px;
            color: #1E293B;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-item:hover,
        #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-item.is-selected {
            background: #F1F5F9;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-code {
            background: #E2E8F0;
            color: #475569;
            font-size: 12px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 5px;
            flex-shrink: 0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-empty {
            padding: 14px;
            text-align: center;
            font-size: 13px;
            color: #64748B;
        }

        #<?php echo esc_attr($uid); ?> .rprop-cnt-error {
            display: none;
            margin: -4px 0 14px;
            font-size: 12.5px;
            font-weight: 600;
            color: #DC2626;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-error.is-visible {
            display: block;
        }

        #<?php echo esc_attr($uid); ?> .rprop-cnt-submit {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 8px;
            background: #008B94;
            color: #FFFFFF;
            font-family: inherit;
            font-size: 15px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.2s ease;
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-submit:hover {
            background: #007078;
            transform: translateY(-1px);
        }
        #<?php echo esc_attr($uid); ?> .rprop-cnt-submit svg {
            width: 18px;
            height: 18px;
            stroke: currentColor;
            fill: none;
        }

        /* Responsif Tablet (<= 1024px) */
        @media (max-width: 1024px) {
            #<?php echo esc_attr($uid); ?>.rprop-cnt-wrap {
                gap: 14px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-icon-circle {
                width: 36px;
                height: 36px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-icon-circle svg {
                width: 17px;
                height: 17px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-addr-card {
                padding: 16px 18px;
                gap: 12px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-badge {
                font-size: 9.5px;
                padding: 3px 8px;
                margin-bottom: 6px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-addr-text {
                font-size: 13.5px;
                line-height: 1.45;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-watermark {
                width: 52px;
                height: 52px;
                right: 14px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-channels {
                gap: 12px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-ch-card {
                padding: 16px 14px;
                gap: 10px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-ch-top {
                gap: 10px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-ch-lbl {
                font-size: 10px;
                white-space: nowrap;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-ch-val {
                font-size: 13px;
                word-break: normal;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-form-card {
                padding: 20px 18px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-label {
                font-size: 10.5px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-input,
            #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-btn,
            #<?php echo esc_attr($uid); ?> .rprop-cnt-phone-input {
                height: 40px;
                font-size: 13px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-textarea {
                font-size: 13px;
                min-height: 105px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-submit {
                height: 44px;
                font-size: 14px;
            }
        }

        /* Responsif Mobile (<= 640px) */
        @media (max-width: 640px) {
            #<?php echo esc_attr($uid); ?>.rprop-cnt-wrap {
                gap: 12px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-icon-circle {
                width: 34px;
                height: 34px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-icon-circle svg {
                width: 16px;
                height: 16px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-addr-card {
                padding: 15px 14px;
                gap: 12px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-addr-text {
                font-size: 13px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-watermark {
                display: none;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-channels {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-ch-card {
                padding: 15px 14px;
                gap: 8px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-ch-val {
                font-size: 13.5px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-form-card {
                padding: 18px 14px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-btn {
                min-width: 90px;
                padding: 0 10px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-cc-dropdown {
                width: 100%;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-submit {
                height: 42px;
                font-size: 13.5px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-cnt-submit svg {
                width: 16px;
                height: 16px;
            }
        }
        </style>

        <div class="rprop-cnt-wrap" id="<?php echo esc_attr($uid); ?>">

            <!-- 1. ALAMAT -->
            <div class="rprop-cnt-addr-card">
                <span class="rprop-cnt-icon-circle" aria-hidden="true">
                    <svg viewBox="0 0 24 24" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                </span>
                <div class="rprop-cnt-addr-body">
                    <span class="rprop-cnt-badge">LOCATION</span>
                    <p class="rprop-cnt-addr-text"><?php echo esc_html($atts['address']); ?></p>
                </div>
                <span class="rprop-cnt-watermark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                </span>
            </div>

            <!-- 2. WHATSAPP & EMAIL -->
            <div class="rprop-cnt-channels">
                <a href="<?php echo esc_url('https://wa.me/' . $wa_clean); ?>" target="_blank" rel="noopener noreferrer" class="rprop-cnt-ch-card">
                    <div class="rprop-cnt-ch-top">
                        <span class="rprop-cnt-icon-circle" aria-hidden="true">
                            <svg viewBox="0 0 24 24" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                            </svg>
                        </span>
                        <span class="rprop-cnt-ch-lbl">WHATSAPP</span>
                    </div>
                    <div class="rprop-cnt-ch-val"><?php echo esc_html($wa_display); ?></div>
                </a>

                <a href="<?php echo esc_url('mailto:' . $email_addr); ?>" class="rprop-cnt-ch-card">
                    <div class="rprop-cnt-ch-top">
                        <span class="rprop-cnt-icon-circle" aria-hidden="true">
                            <svg viewBox="0 0 24 24" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="20" height="16" x="2" y="4" rx="2"/>
                                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                            </svg>
                        </span>
                        <span class="rprop-cnt-ch-lbl">EMAIL</span>
                    </div>
                    <div class="rprop-cnt-ch-val"><?php echo esc_html($email_addr); ?></div>
                </a>
            </div>

            <!-- 3. FORM INQUIRY -> SEND KE WA -->
            <form class="rprop-cnt-form-card" id="<?php echo esc_attr($uid); ?>-form" novalidate>
                <input type="text" name="rprop_hp" value="" tabindex="-1" autocomplete="off" style="display:none !important;">

                <div class="rprop-cnt-field">
                    <label class="rprop-cnt-label" for="<?php echo esc_attr($uid); ?>-name">NAME *</label>
                    <input type="text" class="rprop-cnt-input" id="<?php echo esc_attr($uid); ?>-name" name="name" placeholder="Your full name" required>
                </div>

                <div class="rprop-cnt-field">
                    <label class="rprop-cnt-label" for="<?php echo esc_attr($uid); ?>-email">EMAIL *</label>
                    <input type="email" class="rprop-cnt-input" id="<?php echo esc_attr($uid); ?>-email" name="email" placeholder="you@example.com" required>
                </div>

                <div class="rprop-cnt-field">
                    <label class="rprop-cnt-label" for="<?php echo esc_attr($uid); ?>-phone">PHONE NUMBER *</label>
                    <div class="rprop-cnt-phone-wrap" id="<?php echo esc_attr($uid); ?>-cc-wrap">
                        <div class="rprop-cnt-phone-group">
                            <button type="button" class="rprop-cnt-cc-btn" id="<?php echo esc_attr($uid); ?>-cc-btn" aria-haspopup="listbox" aria-expanded="false">
                                <span class="rprop-cnt-cc-val">+62</span>
                                <svg viewBox="0 0 24 24" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                            </button>
                            <input type="tel" class="rprop-cnt-phone-input" id="<?php echo esc_attr($uid); ?>-phone" name="phone" placeholder="8123456789" required>
                        </div>

                        <div class="rprop-cnt-cc-dropdown" role="listbox">
                            <div class="rprop-cnt-cc-search-box">
                                <svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                <input type="text" class="rprop-cnt-cc-search" placeholder="Search by country name..." autocomplete="off">
                            </div>
                            <ul class="rprop-cnt-cc-list"></ul>
                        </div>
                    </div>
                </div>

                <div class="rprop-cnt-field">
                    <label class="rprop-cnt-label" for="<?php echo esc_attr($uid); ?>-subject">SUBJECT *</label>
                    <input type="text" class="rprop-cnt-input" id="<?php echo esc_attr($uid); ?>-subject" name="subject" placeholder="Property inquiry subject" required>
                </div>

                <div class="rprop-cnt-field">
                    <label class="rprop-cnt-label" for="<?php echo esc_attr($uid); ?>-message">MESSAGE *</label>
                    <textarea class="rprop-cnt-textarea" id="<?php echo esc_attr($uid); ?>-message" name="message" placeholder="Write your message here..." required></textarea>
                </div>

                <div class="rprop-cnt-error" id="<?php echo esc_attr($uid); ?>-error">Please complete all required fields with a valid email and phone number.</div>

                <button type="submit" class="rprop-cnt-submit">
                    <svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="22" y1="2" x2="11" y2="13"/>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                    </svg>
                    <span>Send Inquiry</span>
                </button>
            </form>

        </div>

        <script>
        (function() {
            var root = document.getElementById('<?php echo esc_js($uid); ?>');
            var form = document.getElementById('<?php echo esc_js($uid); ?>-form');
            if (!root || !form) return;

            var countries = [
                { n: "Indonesia", c: "+62" }, { n: "Australia", c: "+61" }, { n: "Singapore", c: "+65" },
                { n: "Malaysia", c: "+60" }, { n: "United Kingdom", c: "+44" }, { n: "United States", c: "+1" },
                { n: "France", c: "+33" }, { n: "Germany (Deutschland)", c: "+49" }, { n: "Netherlands", c: "+31" },
                { n: "Switzerland", c: "+41" }, { n: "Italy", c: "+39" }, { n: "Spain", c: "+34" },
                { n: "Russia", c: "+7" }, { n: "Ukraine", c: "+380" }, { n: "Japan", c: "+81" },
                { n: "South Korea", c: "+82" }, { n: "China", c: "+86" }, { n: "Hong Kong", c: "+852" },
                { n: "Taiwan", c: "+886" }, { n: "India", c: "+91" }, { n: "New Zealand", c: "+64" },
                { n: "Canada", c: "+1" }, { n: "United Arab Emirates", c: "+971" }, { n: "Saudi Arabia", c: "+966" },
                { n: "Qatar", c: "+974" }, { n: "Thailand", c: "+66" }, { n: "Vietnam", c: "+84" },
                { n: "Philippines", c: "+63" }, { n: "Brunei", c: "+673" }, { n: "Cambodia", c: "+855" },
                { n: "Austria", c: "+43" }, { n: "Belgium", c: "+32" }, { n: "Denmark", c: "+45" },
                { n: "Finland", c: "+358" }, { n: "Greece", c: "+30" }, { n: "Ireland", c: "+353" },
                { n: "Norway", c: "+47" }, { n: "Poland", c: "+48" }, { n: "Portugal", c: "+351" },
                { n: "Sweden", c: "+46" }, { n: "Czech Republic", c: "+420" }, { n: "Hungary", c: "+36" },
                { n: "Romania", c: "+40" }, { n: "Turkey", c: "+90" }, { n: "Israel", c: "+972" },
                { n: "South Africa", c: "+27" }, { n: "Egypt", c: "+20" }, { n: "Morocco", c: "+212" },
                { n: "Brazil", c: "+55" }, { n: "Argentina", c: "+54" }, { n: "Mexico", c: "+52" },
                { n: "Chile", c: "+56" }, { n: "Colombia", c: "+57" }, { n: "Peru", c: "+51" },
                { n: "Pakistan", c: "+92" }, { n: "Bangladesh", c: "+880" }, { n: "Sri Lanka", c: "+94" },
                { n: "Nepal", c: "+977" }, { n: "Kazakhstan", c: "+7" }, { n: "Uzbekistan", c: "+998" },
                { n: "Kuwait", c: "+965" }, { n: "Oman", c: "+968" }, { n: "Bahrain", c: "+973" },
                { n: "Jordan", c: "+962" }, { n: "Lebanon", c: "+961" }, { n: "Croatia", c: "+385" },
                { n: "Slovakia", c: "+421" }, { n: "Slovenia", c: "+386" }, { n: "Serbia", c: "+381" },
                { n: "Bulgaria", c: "+359" }, { n: "Estonia", c: "+372" }, { n: "Latvia", c: "+371" },
                { n: "Lithuania", c: "+370" }, { n: "Iceland", c: "+354" }, { n: "Luxembourg", c: "+352" },
                { n: "Malta", c: "+356" }, { n: "Cyprus", c: "+357" }, { n: "Nigeria", c: "+234" },
                { n: "Kenya", c: "+254" }
            ];

            var selectedCode = "+62";
            var ccWrap   = document.getElementById('<?php echo esc_js($uid); ?>-cc-wrap');
            var ccBtn    = document.getElementById('<?php echo esc_js($uid); ?>-cc-btn');
            var ccValEl  = ccBtn ? ccBtn.querySelector('.rprop-cnt-cc-val') : null;
            var ccSearch = ccWrap ? ccWrap.querySelector('.rprop-cnt-cc-search') : null;
            var ccList   = ccWrap ? ccWrap.querySelector('.rprop-cnt-cc-list') : null;
            var errBox   = document.getElementById('<?php echo esc_js($uid); ?>-error');

            function renderCountries(filterText) {
                if (!ccList) return;
                var q = (filterText || '').toLowerCase().trim();
                var filtered = countries.filter(function(item) {
                    return item.n.toLowerCase().indexOf(q) !== -1 || item.c.indexOf(q) !== -1;
                });
                if (filtered.length === 0) {
                    ccList.innerHTML = '<li class="rprop-cnt-cc-empty">Country not found</li>';
                    return;
                }
                ccList.innerHTML = filtered.map(function(item) {
                    var activeCls = (item.c === selectedCode) ? ' is-selected' : '';
                    return '<li class="rprop-cnt-cc-item' + activeCls + '" data-code="' + item.c + '"><span>' + item.n + '</span><span class="rprop-cnt-cc-code">' + item.c + '</span></li>';
                }).join('');

                ccList.querySelectorAll('.rprop-cnt-cc-item').forEach(function(li) {
                    li.addEventListener('click', function() {
                        selectedCode = this.getAttribute('data-code') || '+62';
                        if (ccValEl) ccValEl.textContent = selectedCode;
                        if (ccWrap) ccWrap.classList.remove('is-open');
                        if (ccBtn) ccBtn.setAttribute('aria-expanded', 'false');
                    });
                });
            }

            renderCountries('');

            if (ccBtn && ccWrap) {
                ccBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var willOpen = !ccWrap.classList.contains('is-open');
                    ccWrap.classList.toggle('is-open', willOpen);
                    ccBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                    if (willOpen && ccSearch) {
                        ccSearch.value = '';
                        renderCountries('');
                        setTimeout(function() { ccSearch.focus(); }, 50);
                    }
                });
            }

            if (ccSearch) {
                ccSearch.addEventListener('input', function() {
                    renderCountries(this.value);
                });
            }

            document.addEventListener('click', function(e) {
                if (ccWrap && !ccWrap.contains(e.target)) {
                    ccWrap.classList.remove('is-open');
                    if (ccBtn) ccBtn.setAttribute('aria-expanded', 'false');
                }
            });

            form.addEventListener('submit', function(e) {
                e.preventDefault();
                var hp = form.querySelector('input[name="rprop_hp"]');
                if (hp && hp.value) return;

                var nameVal  = (document.getElementById('<?php echo esc_js($uid); ?>-name').value || '').trim();
                var emailVal = (document.getElementById('<?php echo esc_js($uid); ?>-email').value || '').trim();
                var phoneRaw = (document.getElementById('<?php echo esc_js($uid); ?>-phone').value || '').trim();
                var subjVal  = (document.getElementById('<?php echo esc_js($uid); ?>-subject').value || '').trim();
                var msgVal   = (document.getElementById('<?php echo esc_js($uid); ?>-message').value || '').trim();
                var phoneClean = phoneRaw.replace(/[^0-9]/g, '').replace(/^0+/, '');

                var emailOk = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal);
                if (!nameVal || !emailOk || phoneClean.length < 6 || !subjVal || !msgVal) {
                    if (errBox) errBox.classList.add('is-visible');
                    return;
                }
                if (errBox) errBox.classList.remove('is-visible');

                var fullPhone = selectedCode + phoneClean;
                var waText =
                    "Hello R Property, I have an inquiry from the website:\n\n" +
                    "Name: " + nameVal + "\n" +
                    "Email: " + emailVal + "\n" +
                    "Phone: " + fullPhone + "\n" +
                    "Subject: " + subjVal + "\n\n" +
                    "Message:\n" + msgVal;

                var waUrl = "https://wa.me/<?php echo esc_js($wa_clean); ?>?text=" + encodeURIComponent(waText);
                window.open(waUrl, '_blank', 'noopener,noreferrer');
                form.reset();
            });
        })();
        </script>
        <?php
        return ob_get_clean();
    }
}

add_shortcode('rprop_contact', 'rprop_render_contact_section');
add_shortcode('rprop_contact_form', 'rprop_render_contact_section');

// Eksekusi langsung jika dipanggil via WPCode Universal Snippet
$passed_atts = array();
if (isset($attributes) && is_array($attributes)) {
    $passed_atts = array_merge($passed_atts, $attributes);
}
if (isset($atts) && is_array($atts)) {
    $passed_atts = array_merge($passed_atts, $atts);
}
foreach (array('address', 'whatsapp', 'email') as $param) {
    if (isset($$param) && !empty($$param)) {
        $passed_atts[$param] = $$param;
    }
}

echo rprop_render_contact_section($passed_atts);
