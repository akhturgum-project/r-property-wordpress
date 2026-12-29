<?php
/**
 * WPCode Universal Snippet: R Property Summary Card
 * Cocok untuk Mode "Universal Snippet" di WPCode.
 * Bisa dipanggil dengan: [rprop_summary] atau [wpcode id="41677"]
 */

if (!defined('ABSPATH')) exit;

if (!function_exists('rprop_summary_render')) {

    function rprop_summary_render($atts = array()) {
        $post_id = !empty($atts['id']) ? intval($atts['id']) : get_the_ID();
        if (!$post_id && wp_get_referer()) {
            $ref_id = url_to_postid(wp_get_referer());
            if ($ref_id) $post_id = $ref_id;
        }
        if (!$post_id || get_post_type($post_id) !== 'property') return '';

        $title         = get_the_title($post_id);
        $permalink     = get_permalink($post_id);
        $price           = get_post_meta($post_id, '_rprop_price', true);
        $leasehold_price = get_post_meta($post_id, '_rprop_leasehold_price', true);
        $monthly         = get_post_meta($post_id, '_rprop_monthly_price', true);
        $yearly          = get_post_meta($post_id, '_rprop_yearly_price', true);
        $ref_code        = get_post_meta($post_id, '_rprop_ref_code', true);
        $beds            = get_post_meta($post_id, '_rprop_bedrooms', true);
        $baths           = get_post_meta($post_id, '_rprop_bathrooms', true);
        $land_size       = get_post_meta($post_id, '_rprop_land_size', true);
        $building_size   = get_post_meta($post_id, '_rprop_building_size', true);
        $certificate     = get_post_meta($post_id, '_rprop_certificate', true);
        $wa              = trim((string) get_post_meta($post_id, '_rprop_cta_whatsapp', true));
        $email           = trim((string) get_post_meta($post_id, '_rprop_cta_email', true));
        if ($wa === '')    $wa    = '6281212121482';
        if ($email === '') $email = 'hello@property-r.com';

        // Taxonomies
        $txn_terms = wp_get_post_terms($post_id, 'transaction_type', array('fields' => 'names'));
        $txn_slugs = wp_get_post_terms($post_id, 'transaction_type', array('fields' => 'slugs'));
        $txn_label = !empty($txn_terms) ? implode(' / ', $txn_terms) : 'PROPERTY';

        $loc_terms = wp_get_post_terms($post_id, 'location', array('fields' => 'names'));
        $loc_label = !empty($loc_terms) ? implode(', ', $loc_terms) : '-';

        // 1. Jenis Properti (Taxonomy: property_type)
        $type_terms = wp_get_post_terms($post_id, 'property_type', array('fields' => 'names'));
        $prop_type  = (!empty($type_terms) && !is_wp_error($type_terms)) ? $type_terms[0] : 'Villa';

        // 2. Status Properti (Taxonomy: property_status + Logika Tampilan)
        $st_terms = wp_get_post_terms($post_id, 'property_status');
        $st_slug  = (!empty($st_terms) && !is_wp_error($st_terms)) ? $st_terms[0]->slug : 'active';

        $is_rental = in_array('monthly-rental', (array)$txn_slugs) || in_array('yearly-rental', (array)$txn_slugs);

        if ($st_slug === 'sold') {
            $status_display = 'Sold';
            $status_color   = '#c62828'; // Merah
        } elseif ($st_slug === 'in-contract') {
            $status_display = 'In Contract';
            $status_color   = '#ef6c00'; // Orange
        } elseif ($st_slug === 'booked') {
            $status_display = 'Booked';
            $status_color   = '#ef6c00'; // Orange
        } else {
            // Default active
            $status_display = $is_rental ? 'For Rent' : 'Sale';
            $status_color   = '#008B94'; // Teal R Property
        }

        // 3. Logika Tampilan Jenis Sertifikat: Freehold = SHM, Leasehold = Hak Sewa, HGB = HGB, Hak Pakai = Hak Pakai
        $cert_display = '';
        if (!empty($certificate)) {
            if (stripos($certificate, 'hak sewa') !== false) {
                $cert_display = 'Hak Sewa';
            } elseif (stripos($certificate, 'hgb') !== false || stripos($certificate, 'hak guna bangunan') !== false) {
                $cert_display = 'HGB';
            } elseif (stripos($certificate, 'leasehold') !== false) {
                $cert_display = 'Hak Sewa';
            } elseif (stripos($certificate, 'freehold') !== false || stripos($certificate, 'shm') !== false) {
                $cert_display = 'SHM';
            } elseif (stripos($certificate, 'hak pakai') !== false) {
                $cert_display = 'Hak Pakai';
            } else {
                $cert_display = $certificate;
            }
        }

        // Helper fungsi validasi & format angka
        $is_valid_price = function($val) {
            if (empty($val)) return false;
            $v = strtolower(trim((string)$val));
            return ($v !== 'not available' && $v !== 'n/a' && $v !== '-' && $v !== '0');
        };

        $clean_num = function($val) {
            return preg_replace('/^(idr|rp)\.?\s*/i', '', trim((string)$val));
        };

        // Kumpulkan Opsi Harga yang Tersedia (Multi-Price Tab Switcher)
        $pricing_options = array();

        // A. Harga Jual Utama (Freehold / Leasehold / Sale)
        if ($is_valid_price($price)) {
            $sale_label = 'Sale';
            $sale_txn   = !empty($txn_label) ? $txn_label : 'Sale';

            // Jika ada harga leasehold kedua, maka harga utama ini adalah Freehold
            if ($is_valid_price($leasehold_price)) {
                $sale_label = 'Freehold';
                $sale_txn   = 'Freehold';
            } elseif (!empty($certificate)) {
                if (stripos($certificate, 'leasehold') !== false || stripos($certificate, 'hgb') !== false) {
                    $sale_label = 'Leasehold';
                    $sale_txn   = 'Leasehold';
                } elseif (stripos($certificate, 'freehold') !== false || stripos($certificate, 'shm') !== false) {
                    $sale_label = 'Freehold';
                    $sale_txn   = 'Freehold';
                }
            } elseif (in_array('leasehold', (array)$txn_slugs)) {
                $sale_label = 'Leasehold';
                $sale_txn   = 'Leasehold';
            } elseif (in_array('freehold', (array)$txn_slugs)) {
                $sale_label = 'Freehold';
                $sale_txn   = 'Freehold';
            }

            // Sertifikat HANYA muncul jika admin memilihnya di CMS (tidak boleh auto/hardcoded)
            $sale_cert = $cert_display;

            $pricing_options[] = array(
                'key'    => 'sale',
                'label'  => $sale_label,
                'amount' => 'Rp ' . $clean_num($price),
                'sub'    => '',
                'txn'    => $sale_txn,
                'cert'   => $sale_cert,
            );
        }

        // B. Harga Jual Leasehold (Jika ada 2 opsi jual: Freehold & Leasehold)
        if ($is_valid_price($leasehold_price)) {
            // Sertifikat HANYA muncul jika admin memilihnya di CMS
            $pricing_options[] = array(
                'key'    => 'leasehold',
                'label'  => 'Leasehold',
                'amount' => 'Rp ' . $clean_num($leasehold_price),
                'sub'    => '',
                'txn'    => 'Leasehold',
                'cert'   => $cert_display,
            );
        }

        // C. Harga Sewa Tahunan (Yearly Rental)
        if ($is_valid_price($yearly)) {
            $pricing_options[] = array(
                'key'    => 'yearly',
                'label'  => 'Yearly Rental',
                'amount' => 'Rp ' . $clean_num($yearly),
                'sub'    => '/ Year',
                'txn'    => 'Yearly Rental',
                'cert'   => $cert_display,
            );
        }

        // D. Harga Sewa Bulanan (Monthly Rental)
        if ($is_valid_price($monthly)) {
            $pricing_options[] = array(
                'key'    => 'monthly',
                'label'  => 'Monthly Rental',
                'amount' => 'Rp ' . $clean_num($monthly),
                'sub'    => '/ Month',
                'txn'    => 'Monthly Rental',
                'cert'   => $cert_display,
            );
        }

        // Tentukan Opsi Default (Aktif pertama kali)
        if (!empty($pricing_options)) {
            $active_price = $pricing_options[0];
        } else {
            // Fallback jika belum ada harga
            $active_price = array(
                'key'    => 'none',
                'label'  => 'Price on Request',
                'amount' => 'Price on Request',
                'sub'    => '',
                'txn'    => $txn_label,
                'cert'   => $cert_display,
            );
        }

        $wa_clean = preg_replace('/[^0-9]/', '', (string)$wa);
        $wa_base_url = $wa_clean ? 'https://wa.me/' . $wa_clean . '?text=' : '';
        $wa_default_sub = !empty($active_price['sub']) ? ' ' . $active_price['sub'] : '';
        $wa_default_msg = rawurlencode('Hello R Property, I am interested in "' . $title . '" (Ref: ' . $ref_code . ')' . (count($pricing_options) > 0 ? ' for ' . $active_price['label'] . ' (' . $active_price['amount'] . $wa_default_sub . ')' : '') . ". Can I get more details?\nLink: " . $permalink);
        $wa_url = $wa_clean ? $wa_base_url . $wa_default_msg : '#';

        $email_subject = rawurlencode('Inquiry: ' . $title . ' (' . $ref_code . ')' . (count($pricing_options) > 0 ? ' - ' . $active_price['label'] : ''));
        $email_url = $email ? 'mailto:' . esc_attr($email) . '?subject=' . $email_subject : '#';

        $uid = 'rsum-' . $post_id . '-' . wp_rand(100, 999);

        // Kumpulkan data untuk Print Property Sheet (5 foto + 4 grup spesifikasi)
        $print_ref = !empty($ref_code) ? $ref_code : ('RP-' . $post_id);
        $print_gallery_raw = get_post_meta($post_id, '_rprop_gallery_ids', true);
        $print_photo_ids = $print_gallery_raw ? array_values(array_filter(array_map('intval', explode(',', $print_gallery_raw)))) : array();
        if (has_post_thumbnail($post_id)) {
            $thumb_id = intval(get_post_thumbnail_id($post_id));
            if ($thumb_id && !in_array($thumb_id, $print_photo_ids, true)) {
                array_unshift($print_photo_ids, $thumb_id);
            }
        }
        $print_photo_ids = array_slice($print_photo_ids, 0, 5);
        $print_photos = array();
        foreach ($print_photo_ids as $p_img_id) {
            $p_url = wp_get_attachment_image_url($p_img_id, 'large');
            if ($p_url) $print_photos[] = $p_url;
        }

        $collect_print_rows = function($field_map, $custom_key = '') use ($post_id) {
            $rows = array();
            foreach ($field_map as $mk => $lbl) {
                $v = trim((string) get_post_meta($post_id, $mk, true));
                if ($v !== '') $rows[] = array('label' => $lbl, 'value' => $v);
            }
            if ($custom_key !== '') {
                $c_rows = get_post_meta($post_id, $custom_key, true);
                if (is_array($c_rows)) {
                    foreach ($c_rows as $cr) {
                        $cl = isset($cr['label']) ? trim((string)$cr['label']) : '';
                        $cv = isset($cr['value']) ? trim((string)$cr['value']) : '';
                        if ($cl !== '' && $cv !== '') $rows[] = array('label' => $cl, 'value' => $cv);
                    }
                }
            }
            return $rows;
        };

        $print_general = $collect_print_rows(array(
            '_rprop_land_size'     => 'Land Size',
            '_rprop_building_size' => 'Building Size',
            '_rprop_year_built'    => 'Year Built',
            '_rprop_floors'        => 'Floors',
            '_rprop_style'         => 'Style / Design',
            '_rprop_environment'   => 'Environment',
            '_rprop_imb'           => 'IMB / SLF',
            '_rprop_zone'          => 'Zoning',
            '_rprop_lease_period'  => 'Lease Period',
        ), '_rprop_general_custom');

        $print_indoor = $collect_print_rows(array(
            '_rprop_living_room' => 'Living Room',
            '_rprop_dining_room' => 'Dining Room',
            '_rprop_kitchen'     => 'Kitchen',
            '_rprop_bedrooms'    => 'Bedrooms',
            '_rprop_bathrooms'   => 'Bathrooms',
            '_rprop_storage'     => 'Storage',
        ), '_rprop_indoor_custom');

        $print_outdoor = $collect_print_rows(array(
            '_rprop_outdoor_pool' => 'Swimming Pool',
            '_rprop_terrace'      => 'Terrace',
            '_rprop_balcony'      => 'Balcony',
            '_rprop_garden'       => 'Garden',
        ), '_rprop_outdoor_custom');

        $print_facilities = array();
        if (taxonomy_exists('property_feature')) {
            $ft = wp_get_post_terms($post_id, 'property_feature', array('orderby' => 'name', 'order' => 'ASC', 'fields' => 'names'));
            if (!empty($ft) && !is_wp_error($ft)) $print_facilities = $ft;
        }

        $print_sections = array();
        if (!empty($print_general))    $print_sections[] = array('title' => 'GENERAL INFORMATION', 'type' => 'kv',   'items' => $print_general);
        if (!empty($print_indoor))     $print_sections[] = array('title' => 'INDOOR',              'type' => 'kv',   'items' => $print_indoor);
        if (!empty($print_outdoor))    $print_sections[] = array('title' => 'OUTDOOR',             'type' => 'kv',   'items' => $print_outdoor);
        if (!empty($print_facilities)) $print_sections[] = array('title' => 'FACILITIES',          'type' => 'list', 'items' => $print_facilities);

        $print_payload = array(
            'logo'       => 'https://property-r.com/wp-content/uploads/2026/10/cropped-rproperty-logo.webp',
            'ref_code'   => $print_ref,
            'prop_type'  => $prop_type,
            'title'      => $title,
            'location'   => $loc_label,
            'photos'     => $print_photos,
            'sections'   => $print_sections,
            'wa_display' => '+62 812-1212-1482',
            'email'      => $email ? $email : 'hello@property-r.com',
            'site'       => 'property-r.com',
        );

        ob_start();
        ?>
        <!-- CSS STYLING -->
        <style>
        .rsum-card { background: #fff; border: 1px solid #e7edf0; border-radius: 16px; padding: 24px 22px; box-shadow: 0 8px 30px rgba(18,38,46,0.05); font-family: 'Inter', sans-serif; color: #12262e; position: relative; max-width: 100%; box-sizing: border-box; display: flex; flex-direction: column; min-height: 573px; }
        .rsum-card * { box-sizing: border-box; }
        .rsum-price-box { text-align: center; padding-bottom: 16px; border-bottom: 1px solid #f0f4f6; }
        .rsum-price-tabs { display: flex; align-items: stretch; background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 8px; padding: 4px; margin-top: 14px; width: 100%; gap: 4px; }
        .rsum-price-tab { flex: 1; background: transparent; border: none; border-radius: 6px; padding: 9px 8px; font-size: 11.5px; font-weight: 700; color: #64748b; cursor: pointer; transition: all 0.2s ease; text-align: center; text-transform: uppercase; letter-spacing: 0.6px; outline: none; line-height: 1.2; font-family: inherit; display: flex; align-items: center; justify-content: center; text-decoration: none !important; }
        .rsum-price-tab:hover:not(.is-active) { color: #12262e; }
        .rsum-price-tab.is-active { background: #fff; color: #12262e; font-weight: 800; box-shadow: 0 1px 4px rgba(18,38,46,0.12); }
        .rsum-price-val { font-size: 26px; font-weight: 800; color: #12262e; letter-spacing: -0.5px; line-height: 1.2; min-height: 32px; display: flex; align-items: baseline; justify-content: center; gap: 6px; }
        .rsum-price-num { display: inline-block; transition: opacity 0.15s ease, transform 0.15s ease; }
        .rsum-price-unit { font-size: 14px; font-weight: 600; color: #64748b; }
        .rsum-badges-row { display: flex; align-items: stretch; gap: 0; margin-top: 12px; }
        .rsum-badge-txn { flex: 7; padding: 8px 12px; background: #e6f6f7; color: #008B94; font-size: 11.5px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; border-radius: 6px 0 0 6px; border: 1px solid rgba(0,139,148,0.2); text-align: center; display: flex; align-items: center; justify-content: center; }
        .rsum-badge-cert { flex: 3; padding: 8px; background: #f8fafb; color: #12262e; font-size: 11.5px; font-weight: 700; letter-spacing: 0.8px; text-transform: uppercase; border-radius: 0 6px 6px 0; border: 1px solid #d5dfe4; border-left: none; text-align: center; display: flex; align-items: center; justify-content: center; }
        .rsum-badges-row.no-cert .rsum-badge-txn, .rsum-badges-row .rsum-badge-txn:only-child { flex: 1; border-radius: 6px; }
        .rsum-loc-box { display: flex; align-items: center; gap: 12px; background: #f8fafb; border: 1px solid #edf2f5; border-radius: 12px; padding: 12px 16px; margin: 18px 0; }
        .rsum-loc-icon { color: #008B94; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .rsum-loc-icon svg { width: 22px; height: 22px; }
        .rsum-loc-text span { display: block; font-size: 10px; font-weight: 700; letter-spacing: 1px; color: #8a9ba3; text-transform: uppercase; }
        .rsum-loc-text strong { font-size: 14.5px; font-weight: 700; color: #12262e; }
        .rsum-specs-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 18px; }
        .rsum-spec-item { background: #f8fafb; border: 1px solid #edf2f5; border-radius: 10px; padding: 12px 6px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; gap: 6px; transition: transform 0.2s, border-color 0.2s; }
        .rsum-spec-item:hover { border-color: #008B94; background: #fff; transform: translateY(-2px); }
        .rsum-spec-item svg { width: 22px; height: 22px; color: #008B94; flex-shrink: 0; }
        .rsum-spec-info { display: flex; flex-direction: column; align-items: center; width: 100%; overflow: hidden; }
        .rsum-spec-val { font-size: 13px; font-weight: 700; color: #12262e; line-height: 1.25; white-space: nowrap; text-overflow: ellipsis; overflow: hidden; width: 100%; }
        .rsum-spec-lbl { font-size: 9px; font-weight: 600; color: #7a8d95; text-transform: uppercase; letter-spacing: 0.3px; margin-top: 2px; white-space: nowrap; text-overflow: ellipsis; overflow: hidden; width: 100%; }
        .rsum-contact-wrap { border-top: 1px solid #f0f4f6; padding-top: 16px; margin-bottom: 14px; }
        .rsum-contact-title { font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: #8a9ba3; text-align: center; margin-bottom: 12px; }
        .rsum-contact-btns { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .rsum-btn-cta { display: flex; align-items: center; justify-content: center; gap: 8px; padding: 11px 14px; border-radius: 8px; font-size: 13px; font-weight: 700; text-decoration: none !important; transition: all 0.25s ease; }
        .rsum-btn-email { background: #f1f5f7; color: #12262e; border: 1px solid #dfe5e8; }
        .rsum-btn-email:hover { background: #e2e8ec; color: #000; }
        .rsum-btn-wa { background: #008B94; color: #fff; border: 1px solid #007780; }
        .rsum-btn-wa:hover { background: #007078; box-shadow: 0 4px 12px rgba(0,139,148,0.35); }
        .rsum-btn-cta svg { width: 17px; height: 17px; flex-shrink: 0; }
        .rsum-actions-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding-top: 14px; border-top: 1px dashed #e2e8ec; position: relative; margin-top: auto; }
        .rsum-btn-roi { flex: 1; height: 40px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; gap: 8px; background: #e6f6f7; color: #008B94; border: 1.5px solid #008B94; font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer; transition: all 0.2s ease; padding: 0 14px; text-decoration: none !important; white-space: nowrap; }
        .rsum-btn-roi:hover { background: #008B94; border-color: #008B94; color: #FFFFFF; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0, 139, 148, 0.25); }
        .rsum-btn-roi svg { width: 16px; height: 16px; flex-shrink: 0; }
        .rsum-actions-right { display: inline-flex; align-items: center; gap: 8px; flex-shrink: 0; position: relative; }
        .rsum-action-btn { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: #fff; border: 1px solid #d5dfe4; color: #4b616b; cursor: pointer; transition: all 0.2s ease; padding: 0; flex-shrink: 0; }
        .rsum-action-btn:hover, .rsum-action-btn.is-active { border-color: #008B94; color: #008B94; background: #e6f6f7; transform: translateY(-2px); }
        .rsum-action-btn svg { width: 17px; height: 17px; }
        .rsum-share-pop { display: none; position: absolute; top: calc(100% + 8px); right: 0; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14); padding: 8px; width: 195px; z-index: 999; }
        .rsum-share-pop.is-open { display: block; animation: rroiFade 0.16s ease; }
        .rsum-share-links { display: flex; flex-direction: column; gap: 4px; }
        .rsum-share-link { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 8px; font-family: inherit; font-size: 12.5px; font-weight: 600; color: #1E293B; text-decoration: none !important; background: transparent; border: none; width: 100%; cursor: pointer; text-align: left; transition: background-color 0.18s ease, color 0.18s ease; }
        .rsum-share-link:hover { background: #E6F6F7; color: #008B94; }
        .rsum-share-link svg { width: 16px; height: 16px; flex-shrink: 0; }

        /* ==========================================================
           POPUP MODAL: ROI ESTIMATION
           ========================================================== */
        .rroi-overlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); display: none; align-items: center; justify-content: center; padding: 20px; z-index: 999999; font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; box-sizing: border-box; }
        .rroi-overlay.is-open { display: flex; animation: rroiFade 0.2s ease; }
        .rroi-overlay * { box-sizing: border-box; }
        @keyframes rroiFade { from { opacity: 0; } to { opacity: 1; } }
        @keyframes rroiPop { from { opacity: 0; transform: translateY(14px) scale(0.98); } to { opacity: 1; transform: translateY(0) scale(1); } }

        .rroi-modal { width: 100%; max-width: 580px; background: #FFFFFF; border-radius: 12px; box-shadow: 0 24px 60px rgba(15, 23, 42, 0.35); overflow: visible; animation: rroiPop 0.24s cubic-bezier(0.16, 1, 0.3, 1); }
        .rroi-header { background: #008B94; color: #FFFFFF; padding: 20px 26px; display: flex; align-items: center; justify-content: space-between; gap: 14px; border-radius: 12px 12px 0 0; }
        .rroi-header-left { display: flex; align-items: center; gap: 12px; }
        .rroi-header-title { margin: 0; font-size: 18px; font-weight: 800; letter-spacing: 0.04em; text-transform: uppercase; color: #FFFFFF; line-height: 1.2; }
        .rroi-close { background: transparent; border: none; color: #CBD5E1; font-size: 26px; line-height: 1; cursor: pointer; padding: 2px 6px; transition: color 0.2s ease; }
        .rroi-close:hover { color: #FFFFFF; }

        .rroi-body { padding: 28px 26px 26px; }
        .rroi-row-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 18px; }
        .rroi-field { display: flex; flex-direction: column; margin-bottom: 18px; }
        .rroi-row-2 .rroi-field { margin-bottom: 0; }
        .rroi-label { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748B; margin-bottom: 7px; }
        .rroi-input { width: 100%; height: 44px; padding: 0 14px; border: 1px solid #CBD5E1; border-radius: 6px; background: #F8FAFC; color: #1E293B; font-family: inherit; font-size: 14px; outline: none; transition: border-color 0.2s ease, background-color 0.2s ease; }
        .rroi-input:focus { border-color: #008B94; background: #FFFFFF; }

        /* Phone Number + Searchable Country Code Dropdown */
        .rroi-phone-wrap { position: relative; }
        .rroi-phone-group { display: flex; align-items: stretch; border: 1px solid #CBD5E1; border-radius: 6px; background: #F8FAFC; transition: border-color 0.2s ease, background-color 0.2s ease; }
        .rroi-phone-group:focus-within { border-color: #008B94; background: #FFFFFF; }
        .rroi-cc-btn { display: inline-flex; align-items: center; justify-content: space-between; gap: 10px; min-width: 106px; height: 44px; padding: 0 14px; background: transparent; border: none; border-right: 1px solid #CBD5E1; color: #1E293B; font-family: inherit; font-size: 14px; font-weight: 600; cursor: pointer; flex-shrink: 0; }
        .rroi-cc-btn svg { width: 13px; height: 13px; stroke: #64748B; fill: none; transition: transform 0.2s ease; }
        .rroi-phone-wrap.is-open .rroi-cc-btn svg { transform: rotate(180deg); }
        .rroi-phone-input { flex: 1; min-width: 0; height: 44px; padding: 0 14px; border: none; background: transparent; color: #1E293B; font-family: inherit; font-size: 14px; outline: none; }

        .rroi-cc-dropdown { display: none; position: absolute; top: calc(100% + 6px); left: 0; width: 320px; max-width: 100%; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 8px; box-shadow: 0 16px 36px rgba(15, 23, 42, 0.18); z-index: 50; overflow: hidden; }
        .rroi-phone-wrap.is-open .rroi-cc-dropdown { display: block; }
        .rroi-cc-search-box { padding: 10px; border-bottom: 1px solid #E2E8F0; position: relative; }
        .rroi-cc-search-box svg { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; stroke: #94A3B8; fill: none; pointer-events: none; }
        .rroi-cc-search { width: 100%; height: 36px; padding: 0 12px 0 34px; border: 1.5px solid #008B94; border-radius: 6px; font-family: inherit; font-size: 13px; color: #1E293B; outline: none; background: #FFFFFF; }
        .rroi-cc-list { max-height: 210px; overflow-y: auto; list-style: none; margin: 0; padding: 6px 0; }
        .rroi-cc-item { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 14px; font-size: 13.5px; color: #1E293B; cursor: pointer; transition: background-color 0.15s ease; }
        .rroi-cc-item:hover, .rroi-cc-item.is-selected { background: #F1F5F9; }
        .rroi-cc-code { background: #E2E8F0; color: #475569; font-size: 12px; font-weight: 600; padding: 3px 8px; border-radius: 5px; flex-shrink: 0; }
        .rroi-cc-empty { padding: 14px; text-align: center; font-size: 13px; color: #64748B; }

        .rroi-error { display: none; margin: -6px 0 14px; font-size: 12.5px; font-weight: 600; color: #DC2626; }
        .rroi-error.is-visible { display: block; }

        .rroi-submit { width: 100%; height: 48px; border: none; border-radius: 6px; background: #008B94; color: #FFFFFF; font-family: inherit; font-size: 15px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; gap: 10px; cursor: pointer; transition: background-color 0.2s ease, transform 0.2s ease; margin-top: 6px; }
        .rroi-submit:hover { background: #007078; transform: translateY(-1px); }

        @media (max-width: 1024px) {
            .rsum-card { padding: 16px 14px; border-radius: 12px; height: auto !important; min-height: auto !important; }
            .rsum-price-tabs { margin-top: 10px; padding: 3px; }
            .rsum-price-tab { padding: 6px; font-size: 10.5px; }
            .rsum-price-val { font-size: 21px; min-height: 28px; }
            .rsum-price-unit { font-size: 12px; }
            .rsum-price-box { padding-bottom: 10px; }
            .rsum-badges-row { margin-top: 6px; gap: 6px; }
            .rsum-badge-txn, .rsum-badge-cert { padding: 4px 10px; font-size: 10px; }
            .rsum-loc-box { padding: 8px 10px; margin: 10px 0; gap: 8px; }
            .rsum-loc-icon svg { width: 18px; height: 18px; }
            .rsum-loc-text strong { font-size: 13px; }
            .rsum-specs-grid { gap: 6px; margin-bottom: 10px; }
            .rsum-spec-item { padding: 8px 4px; gap: 4px; }
            .rsum-spec-item svg { width: 18px; height: 18px; }
            .rsum-spec-val { font-size: 11px; }
            .rsum-spec-lbl { font-size: 8px; }
            .rsum-contact-wrap { padding-top: 10px; margin-bottom: 8px; }
            .rsum-contact-title { font-size: 9.5px; margin-bottom: 6px; }
            .rsum-contact-btns { gap: 6px; }
            .rsum-btn-cta { padding: 8px 6px; font-size: 11.5px; gap: 4px; }
            .rsum-btn-cta svg { width: 14px; height: 14px; }
            .rsum-actions-row { padding-top: 8px; margin-top: 0; gap: 6px; }
            .rsum-btn-roi { height: 34px; font-size: 11.5px; padding: 0 10px; gap: 5px; }
            .rsum-btn-roi svg { width: 14px; height: 14px; }
            .rsum-action-btn { width: 34px; height: 34px; }
            .rsum-action-btn svg { width: 14px; height: 14px; }
        }
        @media (max-width: 640px) {
            .rsum-card { margin-top: 16px; padding: 16px; }
            .rsum-price-val { font-size: 22px; }
            .rroi-row-2 { grid-template-columns: 1fr; gap: 14px; }
            .rroi-body { padding: 20px 18px; }
            .rroi-header { padding: 16px 18px; }
            .rroi-cc-dropdown { width: 100%; }
        }
        </style>

        <!-- HTML CONTENT -->
        <div class="rsum-card" id="<?php echo esc_attr($uid); ?>">
            
            <!-- 1. Price Box & Tab Switcher (Sesuai Mockup: Harga di atas, Tab di bawahnya) -->
            <div class="rsum-price-box">
                <!-- A. Nilai Harga Utama -->
                <div class="rsum-price-val">
                    <span class="rsum-price-num"><?php echo esc_html($active_price['amount']); ?></span>
                    <small class="rsum-price-unit" <?php if (empty($active_price['sub'])) echo 'style="display:none;"'; ?>><?php echo esc_html($active_price['sub']); ?></small>
                </div>

                <!-- B. Jika Multi Harga: Tab Switcher Persis di Bawah Harga -->
                <?php if (count($pricing_options) > 1) : ?>
                    <div class="rsum-price-tabs" role="tablist" aria-label="Pilihan Harga Properti">
                        <?php foreach ($pricing_options as $idx => $opt) : ?>
                            <button type="button" 
                                    class="rsum-price-tab <?php echo $idx === 0 ? 'is-active' : ''; ?>"
                                    data-amount="<?php echo esc_attr($opt['amount']); ?>"
                                    data-sub="<?php echo esc_attr($opt['sub']); ?>"
                                    data-label="<?php echo esc_attr($opt['label']); ?>"
                                    role="tab"
                                    aria-selected="<?php echo $idx === 0 ? 'true' : 'false'; ?>">
                                <?php echo esc_html($opt['label']); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <!-- C. Jika Hanya 1 Harga: Tampilkan Badges Row Standar -->
                    <div class="rsum-badges-row <?php echo empty($active_price['cert']) ? 'no-cert' : ''; ?>">
                        <div class="rsum-badge-txn"><?php echo esc_html($active_price['txn']); ?></div>
                        <?php if (!empty($active_price['cert'])) : ?>
                            <div class="rsum-badge-cert"><?php echo esc_html($active_price['cert']); ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 2. Location Box -->
            <div class="rsum-loc-box">
                <div class="rsum-loc-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                </div>
                <div class="rsum-loc-text">
                    <span>Location</span>
                    <strong><?php echo esc_html($loc_label); ?></strong>
                </div>
            </div>

            <!-- 3. 6 Kotak Spesifikasi (3 Kolom x 2 Baris) -->
            <div class="rsum-specs-grid">
                <!-- 1. Bedroom -->
                <div class="rsum-spec-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 4v16M2 8h18a2 2 0 0 1 2 2v10M2 17h20M6 8v9"></path></svg>
                    <div class="rsum-spec-info">
                        <div class="rsum-spec-val"><?php echo esc_html($beds ? $beds : '-'); ?></div>
                        <div class="rsum-spec-lbl">Bedroom</div>
                    </div>
                </div>

                <!-- 2. Bathroom -->
                <div class="rsum-spec-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 12h16a1 1 0 0 1 1 1v3a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4v-3a1 1 0 0 1 1-1Z"></path><path d="M6 12V5a2 2 0 0 1 2-2h3v9"></path></svg>
                    <div class="rsum-spec-info">
                        <div class="rsum-spec-val"><?php echo esc_html($baths ? $baths : '-'); ?></div>
                        <div class="rsum-spec-lbl">Bathroom</div>
                    </div>
                </div>

                <!-- 3. Land Size -->
                <div class="rsum-spec-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"></path><path d="M19 9l-5 5-4-4-3 3"></path></svg>
                    <div class="rsum-spec-info">
                        <div class="rsum-spec-val"><?php echo esc_html($land_size ? $land_size : '-'); ?></div>
                        <div class="rsum-spec-lbl">Land Size</div>
                    </div>
                </div>

                <!-- 4. Building Size -->
                <div class="rsum-spec-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                    <div class="rsum-spec-info">
                        <div class="rsum-spec-val"><?php echo esc_html($building_size ? $building_size : '-'); ?></div>
                        <div class="rsum-spec-lbl">Building</div>
                    </div>
                </div>

                <!-- 5. Jenis Properti -->
                <div class="rsum-spec-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V7l8-4v18M13 21V11l6 3v7"></path></svg>
                    <div class="rsum-spec-info">
                        <div class="rsum-spec-val"><?php echo esc_html($prop_type); ?></div>
                        <div class="rsum-spec-lbl">Property Type</div>
                    </div>
                </div>

                <!-- 6. Status Properti -->
                <div class="rsum-spec-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="<?php echo esc_attr($status_color); ?>" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                    <div class="rsum-spec-info">
                        <div class="rsum-spec-val" style="color: <?php echo esc_attr($status_color); ?>;"><?php echo esc_html($status_display); ?></div>
                        <div class="rsum-spec-lbl">Status</div>
                    </div>
                </div>
            </div>

            <!-- 4. Contact Us -->
            <div class="rsum-contact-wrap">
                <div class="rsum-contact-title">Contact Us</div>
                <div class="rsum-contact-btns">
                    <a href="<?php echo esc_url($email_url); ?>" class="rsum-btn-cta rsum-btn-email">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>
                        <span>Email</span>
                    </a>
                    <a href="<?php echo esc_url($wa_url); ?>" target="_blank" rel="noopener" class="rsum-btn-cta rsum-btn-wa">
                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        <span>WhatsApp</span>
                    </a>
                </div>
            </div>

            <!-- 5. Actions: ROI Estimation + Share & Print -->
            <div class="rsum-actions-row">
                <button type="button" class="rsum-btn-roi" id="<?php echo esc_attr($uid); ?>-roi-open" aria-haspopup="dialog" aria-controls="<?php echo esc_attr($uid); ?>-roi-modal">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                    <span>ROI Estimation</span>
                </button>

                <div class="rsum-actions-right">
                    <button type="button" class="rsum-action-btn rsum-btn-share" title="Bagikan properti ini" aria-label="Share">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg>
                    </button>

                    <div class="rsum-share-pop" role="menu">
                        <div class="rsum-share-links">
                            <button type="button" class="rsum-share-link rsum-copy-link" role="menuitem">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                <span class="rsum-copy-label">Copy Link</span>
                            </button>
                            <a href="https://wa.me/?text=<?php echo urlencode($title . ' - ' . $permalink); ?>" target="_blank" rel="noopener noreferrer" class="rsum-share-link" role="menuitem">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91C2.13 13.66 2.59 15.36 3.45 16.86L2.05 22L7.3 20.62C8.75 21.41 10.38 21.83 12.04 21.83C17.5 21.83 21.95 17.38 21.95 11.92C21.95 9.27 20.92 6.78 19.05 4.91C17.18 3.03 14.69 2 12.04 2M12.05 3.67C14.25 3.67 16.31 4.53 17.87 6.09C19.42 7.65 20.28 9.72 20.28 11.92C20.28 16.46 16.58 20.15 12.04 20.15C10.56 20.15 9.11 19.76 7.85 19L7.55 18.83L4.43 19.65L5.26 16.61L5.06 16.29C4.24 15 3.8 13.47 3.8 11.91C3.81 7.37 7.5 3.67 12.05 3.67M9.53 7.34C9.33 7.34 9.09 7.42 8.89 7.64C8.68 7.86 8.1 8.41 8.1 9.53C8.1 10.65 8.92 11.73 9.03 11.89C9.15 12.05 10.63 14.34 12.91 15.32C13.48 15.56 13.91 15.71 14.26 15.82C14.84 16 15.36 15.97 15.78 15.91C16.24 15.84 17.21 15.32 17.41 14.75C17.62 14.19 17.62 13.71 17.55 13.61C17.49 13.51 17.33 13.45 17.08 13.33C16.84 13.2 15.64 12.61 15.42 12.53C15.2 12.45 15.03 12.41 14.87 12.65C14.71 12.89 14.24 13.45 14.1 13.61C13.95 13.78 13.81 13.8 13.57 13.67C13.32 13.55 12.53 13.29 11.59 12.45C10.86 11.8 10.36 11 10.22 10.76C10.08 10.51 10.2 10.38 10.33 10.26C10.44 10.15 10.58 9.97 10.7 9.83C10.82 9.68 10.86 9.58 10.94 9.42C11.02 9.25 10.98 9.11 10.92 8.99C10.86 8.87 10.38 7.69 10.18 7.21C9.99 6.74 9.79 6.8 9.64 6.8C9.5 6.8 9.33 6.8 9.17 6.8L9.53 7.34Z"/></svg>
                                <span>WhatsApp</span>
                            </a>
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($permalink); ?>" target="_blank" rel="noopener noreferrer" class="rsum-share-link" role="menuitem">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                <span>Facebook</span>
                            </a>
                            <a href="https://www.threads.net/intent/post?text=<?php echo urlencode($title . ' ' . $permalink); ?>" target="_blank" rel="noopener noreferrer" class="rsum-share-link" role="menuitem">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.35 18.44 1.5 15.586 1.472 12.01v-.017c.03-3.579.879-6.43 2.525-8.482C5.845 1.205 8.6.024 12.18 0h.014c2.746.02 5.043.725 6.826 2.098 1.677 1.29 2.858 3.13 3.509 5.467l-2.04.569c-1.104-3.96-3.898-5.984-8.304-6.015-2.91.022-5.11.936-6.54 2.717C4.307 6.504 3.616 8.914 3.589 12c.027 3.086.718 5.496 2.057 7.164 1.43 1.783 3.631 2.698 6.54 2.717 2.623-.02 4.358-.631 5.8-2.045 1.647-1.613 1.618-3.593 1.09-4.798-.31-.71-.873-1.3-1.634-1.75-.192 1.352-.622 2.446-1.284 3.272-.886 1.102-2.14 1.704-3.73 1.79-1.202.065-2.361-.218-3.259-.801-1.063-.689-1.685-1.74-1.752-2.964-.065-1.19.408-2.285 1.33-3.082.88-.76 2.119-1.207 3.583-1.291a13.853 13.853 0 0 1 3.02.142c-.126-.742-.375-1.332-.75-1.757-.513-.586-1.308-.883-2.359-.89h-.029c-.844 0-1.992.232-2.721 1.32l-1.757-1.182C8.082 6.89 9.756 6.134 11.794 6.134h.04c2.81.018 4.462 1.72 4.78 4.922.104.043.207.088.31.136 1.38.645 2.416 1.619 2.996 2.815.792 1.635.862 4.415-1.454 6.682-1.841 1.803-4.085 2.586-7.28 2.611zm-.713-7.821c-.875.05-1.984.337-1.918 1.564.054.996.956 1.483 1.988 1.428 1.297-.07 2.438-.737 2.662-2.785a11.716 11.716 0 0 0-2.732-.207z"/></svg>
                                <span>Threads</span>
                            </a>
                            <a href="https://t.me/share/url?url=<?php echo urlencode($permalink); ?>&text=<?php echo urlencode($title); ?>" target="_blank" rel="noopener noreferrer" class="rsum-share-link" role="menuitem">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
                                <span>Telegram</span>
                            </a>
                            <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode($title); ?>&url=<?php echo urlencode($permalink); ?>" target="_blank" rel="noopener noreferrer" class="rsum-share-link" role="menuitem">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                                <span>X</span>
                            </a>
                        </div>
                    </div>

                    <button type="button" class="rsum-action-btn rsum-btn-print" title="Cetak / Simpan Lembar Properti" aria-label="Print">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect width="12" height="8" x="6" y="14"></rect></svg>
                    </button>
                </div>
            </div>

        </div>

        <!-- POPUP MODAL: ROI ESTIMATION -->
        <div class="rroi-overlay" id="<?php echo esc_attr($uid); ?>-roi-modal" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr($uid); ?>-roi-title">
            <div class="rroi-modal">
                <div class="rroi-header">
                    <div class="rroi-header-left">
                        <h3 class="rroi-header-title" id="<?php echo esc_attr($uid); ?>-roi-title">ROI ESTIMATION</h3>
                    </div>
                    <button type="button" class="rroi-close" aria-label="Close">&times;</button>
                </div>

                <form class="rroi-body" id="<?php echo esc_attr($uid); ?>-roi-form" novalidate>
                    <!-- Honeypot anti-spam ringan -->
                    <input type="text" name="rroi_hp" value="" tabindex="-1" autocomplete="off" style="display:none !important;">

                    <div class="rroi-row-2">
                        <div class="rroi-field">
                            <label class="rroi-label" for="<?php echo esc_attr($uid); ?>-roi-name">NAME <span>*</span></label>
                            <input type="text" class="rroi-input" id="<?php echo esc_attr($uid); ?>-roi-name" name="name" placeholder="Your full name" required>
                        </div>
                        <div class="rroi-field">
                            <label class="rroi-label" for="<?php echo esc_attr($uid); ?>-roi-email">EMAIL <span>*</span></label>
                            <input type="email" class="rroi-input" id="<?php echo esc_attr($uid); ?>-roi-email" name="email" placeholder="you@example.com" required>
                        </div>
                    </div>

                    <div class="rroi-field">
                        <label class="rroi-label" for="<?php echo esc_attr($uid); ?>-roi-phone">PHONE NUMBER <span>*</span></label>
                        <div class="rroi-phone-wrap" id="<?php echo esc_attr($uid); ?>-roi-cc-wrap">
                            <div class="rroi-phone-group">
                                <button type="button" class="rroi-cc-btn" id="<?php echo esc_attr($uid); ?>-roi-cc-btn" aria-haspopup="listbox" aria-expanded="false">
                                    <span class="rroi-cc-val">+62</span>
                                    <svg viewBox="0 0 24 24" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                                </button>
                                <input type="tel" class="rroi-phone-input" id="<?php echo esc_attr($uid); ?>-roi-phone" name="phone" placeholder="8123456789" required>
                            </div>

                            <div class="rroi-cc-dropdown" role="listbox">
                                <div class="rroi-cc-search-box">
                                    <svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                    <input type="text" class="rroi-cc-search" placeholder="Search by country name..." autocomplete="off">
                                </div>
                                <ul class="rroi-cc-list"></ul>
                            </div>
                        </div>
                    </div>

                    <div class="rroi-error" id="<?php echo esc_attr($uid); ?>-roi-error">Please fill in your name, valid email, and phone number.</div>

                    <button type="submit" class="rroi-submit">
                        <span>Send</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- JAVASCRIPT LOGIC -->
        <script>
        (function() {
            var card = document.getElementById("<?php echo esc_js($uid); ?>");
            if (!card) return;

            // Tab Switch Filter
            var tabs      = card.querySelectorAll(".rsum-price-tab");
            var priceNum  = card.querySelector(".rsum-price-num");
            var priceUnit = card.querySelector(".rsum-price-unit");
            var badgeTxn  = card.querySelector(".rsum-badge-txn");
            var btnWa     = card.querySelector(".rsum-btn-wa");
            var btnEmail  = card.querySelector(".rsum-btn-email");

            var waBaseUrl = "<?php echo esc_js($wa_base_url); ?>";
            var emailAddr = "<?php echo esc_js($email); ?>";
            var postTitle = "<?php echo esc_js($title); ?>";
            var refCode   = "<?php echo esc_js($ref_code); ?>";

            if (tabs.length > 0) {
                tabs.forEach(function(tab) {
                    tab.addEventListener("click", function(e) {
                        e.preventDefault();
                        if (this.classList.contains("is-active")) return;

                        tabs.forEach(function(t) {
                            t.classList.remove("is-active");
                            t.setAttribute("aria-selected", "false");
                        });
                        this.classList.add("is-active");
                        this.setAttribute("aria-selected", "true");

                        var amount = this.getAttribute("data-amount");
                        var sub    = this.getAttribute("data-sub") || "";
                        var label  = this.getAttribute("data-label") || "";

                        // Animasi Transisi Angka Harga
                        if (priceNum) {
                            priceNum.style.opacity = "0";
                            priceNum.style.transform = "translateY(-4px)";
                            setTimeout(function() {
                                priceNum.textContent = amount;
                                if (priceUnit) {
                                    if (sub) {
                                        priceUnit.textContent = sub;
                                        priceUnit.style.display = "inline";
                                    } else {
                                        priceUnit.textContent = "";
                                        priceUnit.style.display = "none";
                                    }
                                }
                                priceNum.style.opacity = "1";
                                priceNum.style.transform = "translateY(0)";
                            }, 120);
                        }

                        // Update Link WhatsApp dengan teks spesifik
                        if (btnWa && waBaseUrl) {
                            var optSub = sub ? " " + sub : "";
                            var newMsg = encodeURIComponent("Hello R Property, I am interested in \"" + postTitle + "\" (Ref: " + refCode + ") for " + label + " (" + amount + optSub + "). Can I get more details?\nLink: <?php echo esc_js($permalink); ?>");
                            btnWa.href = waBaseUrl + newMsg;
                        }

                        // Update Link Email
                        if (btnEmail && emailAddr) {
                            var newSubj = encodeURIComponent("Inquiry: " + postTitle + " (" + refCode + ") - " + label);
                            btnEmail.href = "mailto:" + emailAddr + "?subject=" + newSubj;
                        }
                    });
                });
            }

            var btnShare  = card.querySelector(".rsum-btn-share");
            var popShare  = card.querySelector(".rsum-share-pop");
            var btnCopy   = card.querySelector(".rsum-copy-link");
            var copyLabel = card.querySelector(".rsum-copy-label");

            if (btnShare && popShare) {
                btnShare.addEventListener("click", function(e) {
                    e.stopPropagation();
                    var isOpen = popShare.classList.toggle("is-open");
                    btnShare.classList.toggle("is-active", isOpen);
                });

                document.addEventListener("click", function(e) {
                    if (!popShare.contains(e.target) && !btnShare.contains(e.target)) {
                        popShare.classList.remove("is-open");
                        btnShare.classList.remove("is-active");
                    }
                });
            }

            // PRINT PROPERTY SHEET GENERATOR (A4 Clean Layout)
            var printData = <?php echo wp_json_encode($print_payload); ?>;
            var btnPrint  = card.querySelector(".rsum-btn-print");
            if (btnPrint && printData) {
                btnPrint.addEventListener("click", function() {
                    var activeAmount = priceNum ? priceNum.textContent.trim() : "";
                    var activeSub    = (priceUnit && priceUnit.style.display !== "none") ? priceUnit.textContent.trim() : "";
                    var activeTab    = card.querySelector(".rsum-price-tab.is-active");
                    var activeTxn    = activeTab ? (activeTab.getAttribute("data-label") || activeTab.textContent.trim()) : (badgeTxn ? badgeTxn.textContent.trim() : "");
                    var priceText    = activeAmount + (activeSub ? " " + activeSub : "");

                    var esc = function(str) {
                        return String(str || "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
                    };

                    // Grid 5 foto sesuai layout referensi
                    var photos = printData.photos || [];
                    var photosHtml = "";
                    if (photos.length >= 5) {
                        photosHtml = '<div class="ps-photos-top">' +
                            '<div class="ps-ph-main"><img src="' + esc(photos[0]) + '" alt=""></div>' +
                            '<div class="ps-ph-stack">' +
                                '<div class="ps-ph-box"><img src="' + esc(photos[1]) + '" alt=""></div>' +
                                '<div class="ps-ph-box"><img src="' + esc(photos[2]) + '" alt=""></div>' +
                            '</div>' +
                        '</div>' +
                        '<div class="ps-photos-bottom">' +
                            '<div class="ps-ph-box"><img src="' + esc(photos[3]) + '" alt=""></div>' +
                            '<div class="ps-ph-box"><img src="' + esc(photos[4]) + '" alt=""></div>' +
                        '</div>';
                    } else if (photos.length === 4) {
                        photosHtml = '<div class="ps-photos-top">' +
                            '<div class="ps-ph-main"><img src="' + esc(photos[0]) + '" alt=""></div>' +
                            '<div class="ps-ph-stack">' +
                                '<div class="ps-ph-box"><img src="' + esc(photos[1]) + '" alt=""></div>' +
                                '<div class="ps-ph-box"><img src="' + esc(photos[2]) + '" alt=""></div>' +
                            '</div>' +
                        '</div>' +
                        '<div class="ps-photos-bottom ps-photos-1">' +
                            '<div class="ps-ph-box"><img src="' + esc(photos[3]) + '" alt=""></div>' +
                        '</div>';
                    } else if (photos.length === 3) {
                        photosHtml = '<div class="ps-photos-top">' +
                            '<div class="ps-ph-main"><img src="' + esc(photos[0]) + '" alt=""></div>' +
                            '<div class="ps-ph-stack">' +
                                '<div class="ps-ph-box"><img src="' + esc(photos[1]) + '" alt=""></div>' +
                                '<div class="ps-ph-box"><img src="' + esc(photos[2]) + '" alt=""></div>' +
                            '</div>' +
                        '</div>';
                    } else if (photos.length === 2) {
                        photosHtml = '<div class="ps-photos-bottom" style="margin-top:0;height:210px;">' +
                            '<div class="ps-ph-box"><img src="' + esc(photos[0]) + '" alt=""></div>' +
                            '<div class="ps-ph-box"><img src="' + esc(photos[1]) + '" alt=""></div>' +
                        '</div>';
                    } else if (photos.length === 1) {
                        photosHtml = '<div class="ps-photos-bottom ps-photos-1" style="margin-top:0;height:220px;">' +
                            '<div class="ps-ph-box"><img src="' + esc(photos[0]) + '" alt=""></div>' +
                        '</div>';
                    }

                    // 4 Blok Spesifikasi (General Info, Indoor, Outdoor, Facilities)
                    var specsHtml = "";
                    (printData.sections || []).forEach(function(sec) {
                        var rowsHtml = "";
                        if (sec.type === "list") {
                            rowsHtml = '<div class="ps-fac-grid">' + sec.items.map(function(f) {
                                return '<div class="ps-fac-item"><span class="ps-check">&#10003;</span><span>' + esc(f) + '</span></div>';
                            }).join("") + '</div>';
                        } else {
                            rowsHtml = '<table class="ps-kv">' + sec.items.map(function(it) {
                                return '<tr><td class="ps-k">' + esc(it.label) + '</td><td class="ps-c">:</td><td class="ps-v">' + esc(it.value) + '</td></tr>';
                            }).join("") + '</table>';
                        }
                        specsHtml += '<div class="ps-sec"><div class="ps-sec-title">' + esc(sec.title) + '</div>' + rowsHtml + '</div>';
                    });

                    var docHtml = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' + esc(printData.title) + ' - ' + esc(printData.ref_code) + '</title><style>' +
                        '@page{size:A4 portrait;margin:0;}' +
                        '*{box-sizing:border-box;-webkit-print-color-adjust:exact;print-color-adjust:exact;}' +
                        'body{margin:0;padding:0;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;color:#1E293B;background:#fff;font-size:11px;}' +
                        '.ps-sheet{width:100%;min-height:297mm;margin:0;display:flex;flex-direction:column;}' +
                        '.ps-header{background:#0f2e36;color:#fff;padding:18px 32px;display:flex;align-items:center;justify-content:space-between;border-bottom:4px solid #008B94;}' +
                        '.ps-logo img{height:36px;width:auto;display:block;object-fit:contain;}' +
                        '.ps-ref-box{text-align:right;}' +
                        '.ps-ref-lbl{font-size:9px;letter-spacing:1.4px;text-transform:uppercase;color:#94E2E7;font-weight:700;margin-bottom:2px;}' +
                        '.ps-ref-val{font-size:15px;font-weight:800;letter-spacing:0.6px;color:#fff;}' +
                        '.ps-body{padding:22px 32px 24px;flex:1;display:flex;flex-direction:column;}' +
                        '.ps-cat{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.9px;color:#008B94;margin-bottom:4px;}' +
                        '.ps-title{font-size:18px;font-weight:800;color:#0F172A;line-height:1.25;margin:0 0 8px;text-transform:uppercase;}' +
                        '.ps-meta{display:flex;align-items:center;gap:18px;font-size:11.5px;color:#334155;font-weight:600;margin-bottom:14px;flex-wrap:wrap;}' +
                        '.ps-meta-item{display:inline-flex;align-items:center;gap:5px;}' +
                        '.ps-meta-item svg{width:13px;height:13px;stroke:#008B94;fill:none;flex-shrink:0;}' +
                        '.ps-price{font-weight:800;color:#0F172A;}' +
                        '.ps-photos{margin-bottom:18px;overflow:hidden;}' +
                        '.ps-photos-top{display:grid;grid-template-columns:1.38fr 1fr;gap:8px;}' +
                        '.ps-ph-main{height:216px;overflow:hidden;border-radius:4px;background:#E2E8F0;}' +
                        '.ps-ph-stack{display:flex;flex-direction:column;gap:8px;height:216px;}' +
                        '.ps-ph-stack .ps-ph-box{height:104px;flex:0 0 104px;}' +
                        '.ps-photos-bottom{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px;}' +
                        '.ps-photos-bottom.ps-photos-1{grid-template-columns:1fr;}' +
                        '.ps-photos-bottom .ps-ph-box{height:136px;}' +
                        '.ps-ph-box{overflow:hidden;border-radius:4px;background:#E2E8F0;min-height:0;}' +
                        '.ps-ph-main img,.ps-ph-box img{width:100%;height:100%;max-height:100%;object-fit:cover;display:block;}' +
                        '.ps-specs-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px 26px;margin-bottom:14px;}' +
                        '.ps-sec{break-inside:avoid;}' +
                        '.ps-sec-title{font-size:10.5px;font-weight:800;letter-spacing:0.8px;color:#0F172A;text-transform:uppercase;padding-bottom:4px;margin-bottom:7px;border-bottom:1.5px solid #CBD5E1;}' +
                        '.ps-kv{width:100%;border-collapse:collapse;}' +
                        '.ps-kv td{padding:2.5px 0;vertical-align:top;font-size:10.5px;line-height:1.35;}' +
                        '.ps-k{color:#475569;width:44%;font-weight:500;}' +
                        '.ps-c{color:#64748B;width:10px;text-align:center;}' +
                        '.ps-v{color:#0F172A;font-weight:700;}' +
                        '.ps-fac-grid{display:grid;grid-template-columns:1fr 1fr;gap:4px 10px;}' +
                        '.ps-fac-item{display:flex;align-items:center;gap:5px;font-size:10.5px;color:#1E293B;font-weight:600;}' +
                        '.ps-check{color:#008B94;font-weight:800;}' +
                        '.ps-footer{margin-top:auto;padding-top:12px;border-top:1px solid #E2E8F0;display:flex;align-items:center;justify-content:space-between;gap:12px;font-size:9.5px;color:#64748B;}' +
                        '.ps-foot-brand{font-weight:800;color:#0F172A;font-size:10.5px;letter-spacing:0.5px;}' +
                        '.ps-foot-contact{color:#008B94;font-weight:600;margin-top:2px;}' +
                    '</style></head><body>' +
                        '<div class="ps-sheet">' +
                            '<div class="ps-header">' +
                                '<div class="ps-logo"><img src="' + esc(printData.logo) + '" alt="R Property"></div>' +
                                '<div class="ps-ref-box"><div class="ps-ref-lbl">PROPERTY SHEET</div><div class="ps-ref-val">' + esc(printData.ref_code) + '</div></div>' +
                            '</div>' +
                            '<div class="ps-body">' +
                                '<div class="ps-cat">' + esc(printData.prop_type) + (activeTxn ? ' / ' + esc(activeTxn) : '') + '</div>' +
                                '<h1 class="ps-title">' + esc(printData.title) + '</h1>' +
                                '<div class="ps-meta">' +
                                    '<span class="ps-meta-item"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>' + esc(printData.location) + '</span>' +
                                    (priceText ? '<span class="ps-meta-item ps-price"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>' + esc(priceText) + '</span>' : '') +
                                '</div>' +
                                (photosHtml ? '<div class="ps-photos">' + photosHtml + '</div>' : '') +
                                (specsHtml ? '<div class="ps-specs-grid">' + specsHtml + '</div>' : '') +
                                '<div class="ps-footer">' +
                                    '<div><div class="ps-foot-brand">R PROPERTY</div><div class="ps-foot-contact">' + esc(printData.site) + ' &bull; ' + esc(printData.wa_display) + ' &bull; ' + esc(printData.email) + '</div></div>' +
                                    '<div style="text-align:right;">All prices and details are subject to confirmation by R Property.</div>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                    '</body></html>';

                    var oldFrame = document.getElementById("rprop-print-iframe");
                    if (oldFrame) oldFrame.remove();

                    var iframe = document.createElement("iframe");
                    iframe.id = "rprop-print-iframe";
                    iframe.style.cssText = "position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden;";
                    document.body.appendChild(iframe);

                    var iDoc = iframe.contentWindow.document;
                    iDoc.open();
                    iDoc.write(docHtml);
                    iDoc.close();

                    var printed = false;
                    var doPrint = function() {
                        if (printed) return;
                        printed = true;
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();
                    };

                    var imgs = iDoc.querySelectorAll("img");
                    var loadedCount = 0;
                    if (!imgs.length) {
                        setTimeout(doPrint, 150);
                    } else {
                        imgs.forEach(function(img) {
                            if (img.complete) {
                                loadedCount++;
                                if (loadedCount >= imgs.length) setTimeout(doPrint, 150);
                            } else {
                                img.addEventListener("load", function() {
                                    loadedCount++;
                                    if (loadedCount >= imgs.length) setTimeout(doPrint, 150);
                                });
                                img.addEventListener("error", function() {
                                    loadedCount++;
                                    if (loadedCount >= imgs.length) setTimeout(doPrint, 150);
                                });
                            }
                        });
                        setTimeout(doPrint, 2500);
                    }
                });
            }

            if (btnCopy) {
                btnCopy.addEventListener("click", function(e) {
                    e.preventDefault();
                    navigator.clipboard.writeText("<?php echo esc_js($permalink); ?>").then(function() {
                        if (copyLabel) copyLabel.textContent = "Link Copied!";
                        setTimeout(function() {
                            if (copyLabel) copyLabel.textContent = "Copy Link";
                        }, 2000);
                    });
                });
            }

            // ==========================================================
            // ROI ESTIMATION POPUP + SEARCHABLE COUNTRY CODE + WA SUBMIT
            // ==========================================================
            var roiOpenBtn = document.getElementById("<?php echo esc_js($uid); ?>-roi-open");
            var roiModal   = document.getElementById("<?php echo esc_js($uid); ?>-roi-modal");
            var roiForm    = document.getElementById("<?php echo esc_js($uid); ?>-roi-form");

            if (roiOpenBtn && roiModal && roiForm) {
                if (roiModal.parentNode !== document.body) {
                    document.body.appendChild(roiModal);
                }

                var countries = "Indonesia:+62|Australia:+61|Singapore:+65|Malaysia:+60|United Kingdom:+44|United States:+1|France:+33|Germany (Deutschland):+49|Netherlands:+31|Switzerland:+41|Italy:+39|Spain:+34|Russia:+7|Ukraine:+380|Japan:+81|South Korea:+82|China:+86|Hong Kong:+852|Taiwan:+886|India:+91|New Zealand:+64|Canada:+1|United Arab Emirates:+971|Saudi Arabia:+966|Qatar:+974|Thailand:+66|Vietnam:+84|Philippines:+63|Brunei:+673|Cambodia:+855|Austria:+43|Belgium:+32|Denmark:+45|Finland:+358|Greece:+30|Ireland:+353|Norway:+47|Poland:+48|Portugal:+351|Sweden:+46|Czech Republic:+420|Hungary:+36|Romania:+40|Turkey:+90|Israel:+972|South Africa:+27|Egypt:+20|Morocco:+212|Brazil:+55|Argentina:+54|Mexico:+52|Chile:+56|Colombia:+57|Peru:+51|Pakistan:+92|Bangladesh:+880|Sri Lanka:+94|Nepal:+977|Kazakhstan:+7|Uzbekistan:+998|Kuwait:+965|Oman:+968|Bahrain:+973|Jordan:+962|Lebanon:+961|Croatia:+385|Slovakia:+421|Slovenia:+386|Serbia:+381|Bulgaria:+359|Estonia:+372|Latvia:+371|Lithuania:+370|Iceland:+354|Luxembourg:+352|Malta:+356|Cyprus:+357|Nigeria:+234|Kenya:+254"
                    .split("|").map(function(row) { var p = row.split(":"); return { n: p[0], c: p[1] }; });

                var selectedCode = "+62";
                var roiCloseBtn  = roiModal.querySelector(".rroi-close");
                var ccWrap       = document.getElementById("<?php echo esc_js($uid); ?>-roi-cc-wrap");
                var ccBtn        = document.getElementById("<?php echo esc_js($uid); ?>-roi-cc-btn");
                var ccValEl      = ccBtn ? ccBtn.querySelector(".rroi-cc-val") : null;
                var ccSearch     = ccWrap ? ccWrap.querySelector(".rroi-cc-search") : null;
                var ccList       = ccWrap ? ccWrap.querySelector(".rroi-cc-list") : null;
                var errBox       = document.getElementById("<?php echo esc_js($uid); ?>-roi-error");

                function renderCountries(filterText) {
                    if (!ccList) return;
                    var q = (filterText || "").toLowerCase().trim();
                    var filtered = countries.filter(function(item) {
                        return item.n.toLowerCase().indexOf(q) !== -1 || item.c.indexOf(q) !== -1;
                    });
                    if (filtered.length === 0) {
                        ccList.innerHTML = '<li class="rroi-cc-empty">Country not found</li>';
                        return;
                    }
                    ccList.innerHTML = filtered.map(function(item) {
                        var activeCls = (item.c === selectedCode) ? " is-selected" : "";
                        return '<li class="rroi-cc-item' + activeCls + '" data-code="' + item.c + '"><span>' + item.n + '</span><span class="rroi-cc-code">' + item.c + '</span></li>';
                    }).join("");

                    ccList.querySelectorAll(".rroi-cc-item").forEach(function(li) {
                        li.addEventListener("click", function() {
                            selectedCode = this.getAttribute("data-code") || "+62";
                            if (ccValEl) ccValEl.textContent = selectedCode;
                            if (ccWrap) ccWrap.classList.remove("is-open");
                            if (ccBtn) ccBtn.setAttribute("aria-expanded", "false");
                        });
                    });
                }

                renderCountries("");

                function openRoiModal() {
                    roiModal.classList.add("is-open");
                    document.body.style.overflow = "hidden";
                    if (errBox) errBox.classList.remove("is-visible");
                }

                function closeRoiModal() {
                    roiModal.classList.remove("is-open");
                    document.body.style.overflow = "";
                    if (ccWrap) ccWrap.classList.remove("is-open");
                }

                roiOpenBtn.addEventListener("click", function(e) {
                    e.preventDefault();
                    openRoiModal();
                });

                if (roiCloseBtn) roiCloseBtn.addEventListener("click", closeRoiModal);

                roiModal.addEventListener("click", function(e) {
                    if (e.target === roiModal) closeRoiModal();
                    if (ccWrap && !ccWrap.contains(e.target)) {
                        ccWrap.classList.remove("is-open");
                        if (ccBtn) ccBtn.setAttribute("aria-expanded", "false");
                    }
                });

                document.addEventListener("keydown", function(e) {
                    if (e.key === "Escape" && roiModal.classList.contains("is-open")) {
                        closeRoiModal();
                    }
                });

                if (ccBtn && ccWrap) {
                    ccBtn.addEventListener("click", function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        var willOpen = !ccWrap.classList.contains("is-open");
                        ccWrap.classList.toggle("is-open", willOpen);
                        ccBtn.setAttribute("aria-expanded", willOpen ? "true" : "false");
                        if (willOpen && ccSearch) {
                            ccSearch.value = "";
                            renderCountries("");
                            setTimeout(function() { ccSearch.focus(); }, 50);
                        }
                    });
                }

                if (ccSearch) {
                    ccSearch.addEventListener("input", function() {
                        renderCountries(this.value);
                    });
                }

                roiForm.addEventListener("submit", function(e) {
                    e.preventDefault();
                    var hp = roiForm.querySelector('input[name="rroi_hp"]');
                    if (hp && hp.value) return;

                    var nameVal  = (document.getElementById("<?php echo esc_js($uid); ?>-roi-name").value || "").trim();
                    var emailVal = (document.getElementById("<?php echo esc_js($uid); ?>-roi-email").value || "").trim();
                    var phoneRaw = (document.getElementById("<?php echo esc_js($uid); ?>-roi-phone").value || "").trim();
                    var phoneClean = phoneRaw.replace(/[^0-9]/g, "").replace(/^0+/, "");

                    var emailOk = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal);
                    if (!nameVal || !emailOk || phoneClean.length < 6) {
                        if (errBox) errBox.classList.add("is-visible");
                        return;
                    }
                    if (errBox) errBox.classList.remove("is-visible");

                    var fullPhone = selectedCode + phoneClean;
                    var waMessage =
                        "Hello R Property, I would like to request an ROI Estimation for this property:\n\n" +
                        "Property: " + postTitle + "\n" +
                        (refCode ? "Ref Code: " + refCode + "\n" : "") +
                        "Link: <?php echo esc_js($permalink); ?>\n\n" +
                        "Name: " + nameVal + "\n" +
                        "Email: " + emailVal + "\n" +
                        "Phone: " + fullPhone;

                    var waTarget = "https://wa.me/6281212121482?text=" + encodeURIComponent(waMessage);
                    window.open(waTarget, "_blank", "noopener,noreferrer");
                    roiForm.reset();
                    closeRoiModal();
                });
            }
        })();
        </script>
        <?php
        return ob_get_clean();
    }

    add_shortcode('rprop_summary', 'rprop_summary_render');
}

// Eksekusi langsung jika dipanggil via WPCode Universal Snippet
if (!isset($atts)) {
    echo rprop_summary_render();
}
