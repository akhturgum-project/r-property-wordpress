<?php
/**
 * WPCode Universal Snippet: R Property Similar Listings (3 Items)
 * Shortcode: [rprop_similar] atau [rprop_similar_listings]
 * Kompatibel langsung dengan WPCode: [wpcode id="..."]
 *
 * Deskripsi:
 * - Menampilkan tepat 3 properti serupa (Similar Listings) untuk Single Property Template.
 * - Layout Responsif:
 *   - Desktop : 3 Kolom
 *   - Tablet  : 3 Kolom
 *   - Mobile  : Horizontal Scroll (Swipe / Scroll-Snap)
 * - Prioritas Kemiripan Berjenjang (Fleksibel):
 *   1. Tipe Transaksi (transaction_type) + Lokasi (location)
 *   2. Lokasi (location) + Tipe Properti (property_type)
 *   3. Tipe Properti (property_type) + Tipe Transaksi (transaction_type)
 *   4. Fallback fleksibel: Salah satu cocok -> Properti terbaru lainnya (selalu exclude post saat ini).
 */

if (!defined('ABSPATH')) exit;

/* Helper: Query ID properti serupa tanpa duplikasi */
if (!function_exists('rprop_similar_fetch_ids')) {
    function rprop_similar_fetch_ids($exclude_ids, $needed, $tax_query = array()) {
        if ($needed <= 0) return array();

        $args = array(
            'post_type'           => 'property',
            'post_status'         => 'publish',
            'posts_per_page'      => $needed,
            'post__not_in'        => $exclude_ids,
            'orderby'             => 'date',
            'order'               => 'DESC',
            'fields'              => 'ids',
            'no_found_rows'       => true,
            'ignore_sticky_posts' => 1,
        );

        if (!empty($tax_query)) {
            $args['tax_query'] = $tax_query;
        }

        $q = new WP_Query($args);
        return !empty($q->posts) ? array_map('intval', $q->posts) : array();
    }
}

/* Helper: Cek apakah nilai harga valid (bukan kosong atau "Not Available") */
if (!function_exists('rprop_similar_is_valid_price')) {
    function rprop_similar_is_valid_price($val) {
        $v = trim((string) $val);
        if ($v === '') return false;
        $lower = strtolower($v);
        if (in_array($lower, array('not available', 'n/a', 'na', '-', 'none', '0'), true)) {
            return false;
        }
        return true;
    }
}

/* Helper: Format harga IDR */
if (!function_exists('rprop_similar_format_idr')) {
    function rprop_similar_format_idr($val) {
        $v = trim((string) $val);
        if (stripos($v, 'idr') === 0 || stripos($v, 'rp') === 0 || stripos($v, 'usd') === 0 || strpos($v, '$') === 0) {
            return $v;
        }
        return 'IDR ' . $v;
    }
}

if (!function_exists('rprop_render_similar_listings')) {
    function rprop_render_similar_listings($atts = array()) {
        $atts = shortcode_atts(array(
            'id'    => 0,
            'limit' => 3,
            'title' => '', // Opsional: isi judul jika ingin menampilkan heading di dalam snippet
        ), $atts, 'rprop_similar');

        $current_id = !empty($atts['id']) ? intval($atts['id']) : get_the_ID();
        if (!$current_id && is_singular('property')) {
            $current_id = get_queried_object_id();
        }
        if (!$current_id && wp_get_referer()) {
            $ref_id = url_to_postid(wp_get_referer());
            if ($ref_id && get_post_type($ref_id) === 'property') {
                $current_id = $ref_id;
            }
        }

        $limit = max(1, intval($atts['limit']));

        // Ambil term ID dari properti yang sedang dilihat
        $txn_ids  = $current_id ? wp_get_post_terms($current_id, 'transaction_type', array('fields' => 'ids')) : array();
        $loc_ids  = $current_id ? wp_get_post_terms($current_id, 'location', array('fields' => 'ids')) : array();
        $type_ids = $current_id ? wp_get_post_terms($current_id, 'property_type', array('fields' => 'ids')) : array();

        if (is_wp_error($txn_ids))  $txn_ids  = array();
        if (is_wp_error($loc_ids))  $loc_ids  = array();
        if (is_wp_error($type_ids)) $type_ids = array();

        $matched_ids = array();
        $exclude_ids = $current_id ? array($current_id) : array();

        // TIER 1: Similar Tipe Transaksi + Lokasi
        if (count($matched_ids) < $limit && !empty($txn_ids) && !empty($loc_ids)) {
            $found = rprop_similar_fetch_ids($exclude_ids, $limit - count($matched_ids), array(
                'relation' => 'AND',
                array('taxonomy' => 'transaction_type', 'field' => 'term_id', 'terms' => $txn_ids),
                array('taxonomy' => 'location',         'field' => 'term_id', 'terms' => $loc_ids),
            ));
            $matched_ids = array_merge($matched_ids, $found);
            $exclude_ids = array_merge($exclude_ids, $found);
        }

        // TIER 2: Similar Lokasi + Tipe Properti
        if (count($matched_ids) < $limit && !empty($loc_ids) && !empty($type_ids)) {
            $found = rprop_similar_fetch_ids($exclude_ids, $limit - count($matched_ids), array(
                'relation' => 'AND',
                array('taxonomy' => 'location',      'field' => 'term_id', 'terms' => $loc_ids),
                array('taxonomy' => 'property_type', 'field' => 'term_id', 'terms' => $type_ids),
            ));
            $matched_ids = array_merge($matched_ids, $found);
            $exclude_ids = array_merge($exclude_ids, $found);
        }

        // TIER 3: Similar Tipe Properti + Tipe Transaksi
        if (count($matched_ids) < $limit && !empty($type_ids) && !empty($txn_ids)) {
            $found = rprop_similar_fetch_ids($exclude_ids, $limit - count($matched_ids), array(
                'relation' => 'AND',
                array('taxonomy' => 'property_type',    'field' => 'term_id', 'terms' => $type_ids),
                array('taxonomy' => 'transaction_type', 'field' => 'term_id', 'terms' => $txn_ids),
            ));
            $matched_ids = array_merge($matched_ids, $found);
            $exclude_ids = array_merge($exclude_ids, $found);
        }

        // FALLBACK 1: Salah satu dari Tipe Transaksi / Lokasi / Tipe Properti cocok
        if (count($matched_ids) < $limit && (!empty($txn_ids) || !empty($loc_ids) || !empty($type_ids))) {
            $or_tax = array('relation' => 'OR');
            if (!empty($txn_ids))  $or_tax[] = array('taxonomy' => 'transaction_type', 'field' => 'term_id', 'terms' => $txn_ids);
            if (!empty($loc_ids))  $or_tax[] = array('taxonomy' => 'location',         'field' => 'term_id', 'terms' => $loc_ids);
            if (!empty($type_ids)) $or_tax[] = array('taxonomy' => 'property_type',    'field' => 'term_id', 'terms' => $type_ids);

            $found = rprop_similar_fetch_ids($exclude_ids, $limit - count($matched_ids), $or_tax);
            $matched_ids = array_merge($matched_ids, $found);
            $exclude_ids = array_merge($exclude_ids, $found);
        }

        // FALLBACK 2: Properti terbaru lainnya agar tetap tampil 3 item
        if (count($matched_ids) < $limit) {
            $found = rprop_similar_fetch_ids($exclude_ids, $limit - count($matched_ids));
            $matched_ids = array_merge($matched_ids, $found);
        }

        if (empty($matched_ids)) {
            return '';
        }

        $query = new WP_Query(array(
            'post_type'           => 'property',
            'post_status'         => 'publish',
            'post__in'            => $matched_ids,
            'orderby'             => 'post__in',
            'posts_per_page'      => count($matched_ids),
            'no_found_rows'       => true,
            'ignore_sticky_posts' => 1,
        ));

        if (!$query->have_posts()) {
            return '';
        }

        $uid = 'rprop-similar-' . ($current_id ? $current_id : 0) . '-' . wp_rand(100, 999);

        ob_start();
        ?>
        <style>
        /* ==========================================================
           SCOPED STYLES: R PROPERTY SIMILAR LISTINGS
           Desktop: 3 Kolom | Tablet: 3 Kolom | Mobile: Horizontal Scroll
           ========================================================== */
        #<?php echo esc_attr($uid); ?>.rprop-sim-wrap {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #1E293B;
            box-sizing: border-box;
        }
        #<?php echo esc_attr($uid); ?> * {
            box-sizing: border-box;
            text-decoration: none !important;
        }

        #<?php echo esc_attr($uid); ?> .rprop-sim-heading {
            margin: 0 0 20px 0;
            font-size: 22px;
            font-weight: 700;
            color: #1E293B;
            letter-spacing: -0.01em;
        }

        /* Grid 3 Kolom (Desktop & Tablet) */
        #<?php echo esc_attr($uid); ?> .rprop-sim-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 22px;
        }

        /* Card Properti */
        #<?php echo esc_attr($uid); ?> .rprop-sim-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 0;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.10);
        }

        /* Media / Thumbnail */
        #<?php echo esc_attr($uid); ?> .rprop-sim-media {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 10;
            background: #E2E8F0;
            overflow: hidden;
            display: block;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.4s ease;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-card:hover .rprop-sim-media img {
            transform: scale(1.05);
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-noimg {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94A3B8;
            font-size: 12px;
            font-weight: 700;
        }

        /* Badges di Atas Foto */
        #<?php echo esc_attr($uid); ?> .rprop-sim-badges {
            position: absolute;
            top: 10px;
            left: 10px;
            right: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            z-index: 2;
            pointer-events: none;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-badge {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 4px 9px;
            border-radius: 6px;
            color: #FFFFFF;
            line-height: 1.2;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.18);
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-badge-txn {
            background: #008B94;
        }

        /* Overlay Bawah Foto (Lokasi + Pool/Parking) */
        #<?php echo esc_attr($uid); ?> .rprop-sim-subbar {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            padding: 22px 12px 10px;
            background: linear-gradient(to top, rgba(15, 23, 42, 0.78), rgba(15, 23, 42, 0));
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            z-index: 2;
            pointer-events: none;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-loc {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            color: #FFFFFF;
            font-size: 12px;
            font-weight: 600;
            min-width: 0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-loc span {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-loc svg {
            width: 14px;
            height: 14px;
            fill: currentColor;
            flex-shrink: 0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-amenities {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            flex-shrink: 0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-amen-icon {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(4px);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-amen-icon svg {
            width: 14px;
            height: 14px;
            fill: currentColor;
        }

        /* Body Card */
        #<?php echo esc_attr($uid); ?> .rprop-sim-body {
            padding: 14px 16px 12px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-title {
            margin: 0 0 12px 0;
            font-size: 15px;
            font-weight: 600;
            line-height: 1.4;
            color: #1E293B;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 42px;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-title a {
            color: inherit;
            transition: color 0.2s ease;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-title a:hover {
            color: #008B94;
        }

        /* Spesifikasi Bar (Beds, Baths, Land Size) */
        #<?php echo esc_attr($uid); ?> .rprop-sim-specs {
            display: flex;
            align-items: center;
            justify-content: space-around;
            gap: 8px;
            padding: 10px 0;
            border-top: 1px solid #F1F5F9;
            border-bottom: 1px solid #F1F5F9;
            margin-top: auto;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-spec {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            font-weight: 500;
            color: #475569;
            min-width: 0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-spec span {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-spec svg {
            width: 15px;
            height: 15px;
            fill: #008B94;
            flex-shrink: 0;
        }

        /* Footer Harga + CTA WA */
        #<?php echo esc_attr($uid); ?> .rprop-sim-footer {
            padding: 12px 16px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-price {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-price-num {
            font-size: 15px;
            font-weight: 700;
            color: #008B94;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-price-sub {
            font-size: 11px;
            font-weight: 500;
            color: #64748B;
            line-height: 1.2;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-wa {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #008B94;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: background-color 0.2s ease, transform 0.2s ease;
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-wa:hover {
            background: #007078;
            transform: scale(1.06);
        }
        #<?php echo esc_attr($uid); ?> .rprop-sim-wa svg {
            width: 18px;
            height: 18px;
            fill: currentColor;
        }

        /* ==========================================================
           TABLET (641px - 1024px): TETAP 3 KOLOM (Kompak & Rapi)
           ========================================================== */
        @media (max-width: 1024px) and (min-width: 641px) {
            #<?php echo esc_attr($uid); ?> .rprop-sim-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 14px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-sim-body {
                padding: 12px 12px 10px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-sim-title {
                font-size: 13.5px;
                min-height: 38px;
                margin-bottom: 10px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-sim-spec {
                font-size: 11px;
                gap: 4px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-sim-spec svg {
                width: 13px;
                height: 13px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-sim-footer {
                padding: 10px 12px 12px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-sim-price-num {
                font-size: 13.5px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-sim-wa {
                width: 32px;
                height: 32px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-sim-wa svg {
                width: 16px;
                height: 16px;
            }
        }

        /* ==========================================================
           MOBILE (<= 640px): HORIZONTAL SCROLL (SWIPE, TANPA SCROLLBAR)
           ========================================================== */
        @media (max-width: 640px) {
            #<?php echo esc_attr($uid); ?> .rprop-sim-grid {
                display: flex;
                flex-wrap: nowrap;
                overflow-x: auto;
                scroll-snap-type: x mandatory;
                -webkit-overflow-scrolling: touch;
                gap: 14px;
                padding: 4px 2px 8px;
                scrollbar-width: none;
                -ms-overflow-style: none;
            }
            #<?php echo esc_attr($uid); ?> .rprop-sim-grid::-webkit-scrollbar {
                display: none;
            }
            #<?php echo esc_attr($uid); ?> .rprop-sim-card {
                flex: 0 0 82%;
                max-width: 310px;
                scroll-snap-align: start;
            }
        }
        </style>

        <div class="rprop-sim-wrap" id="<?php echo esc_attr($uid); ?>">
            <?php if (!empty($atts['title'])) : ?>
                <h2 class="rprop-sim-heading"><?php echo esc_html($atts['title']); ?></h2>
            <?php endif; ?>

            <div class="rprop-sim-grid">
                <?php
                while ($query->have_posts()) : $query->the_post();
                    $pid       = get_the_ID();
                    $title     = get_the_title($pid);
                    $permalink = get_permalink($pid);
                    $ref_code  = get_post_meta($pid, '_rprop_ref_code', true);
                    $beds      = get_post_meta($pid, '_rprop_bedrooms', true);
                    $baths     = get_post_meta($pid, '_rprop_bathrooms', true);
                    $land_size = get_post_meta($pid, '_rprop_land_size', true);
                    $pool      = get_post_meta($pid, '_rprop_pool', true);
                    $parking   = get_post_meta($pid, '_rprop_parking', true);
                    $wa        = get_post_meta($pid, '_rprop_cta_whatsapp', true);

                    // Taxonomy: Transaction Type
                    $txn_objs  = wp_get_post_terms($pid, 'transaction_type');
                    $txn_label = 'Property';
                    $txn_slugs = array();
                    if (!empty($txn_objs) && !is_wp_error($txn_objs)) {
                        $txn_label = $txn_objs[0]->name;
                        foreach ($txn_objs as $t_obj) {
                            $txn_slugs[] = strtolower($t_obj->slug);
                        }
                    }

                    $is_rent_txn = false;
                    $is_sale_txn = false;
                    foreach ($txn_slugs as $ts) {
                        if (strpos($ts, 'yearly') !== false || strpos($ts, 'monthly') !== false || strpos($ts, 'rent') !== false) {
                            $is_rent_txn = true;
                        }
                        if (strpos($ts, 'leasehold') !== false || strpos($ts, 'freehold') !== false || strpos($ts, 'sale') !== false || $ts === 'buy') {
                            $is_sale_txn = true;
                        }
                    }

                    // Taxonomy: Status
                    // - Yearly / Monthly + Active -> FOR RENT
                    // - Leasehold / Freehold + Active -> SALE
                    $st_terms       = wp_get_post_terms($pid, 'property_status');
                    $status_display = $is_rent_txn ? 'FOR RENT' : ($is_sale_txn ? 'SALE' : 'Available');
                    $status_bg      = '#1E293B';
                    if (!empty($st_terms) && !is_wp_error($st_terms)) {
                        $st_slug = strtolower($st_terms[0]->slug);
                        if ($st_slug === 'active' || $st_slug === 'available') {
                            if ($is_rent_txn) {
                                $status_display = 'FOR RENT';
                            } elseif ($is_sale_txn) {
                                $status_display = 'SALE';
                            } else {
                                $status_display = $st_terms[0]->name;
                            }
                        } elseif ($st_slug === 'sold') {
                            $status_display = $st_terms[0]->name;
                            $status_bg      = '#DC2626';
                        } elseif ($st_slug === 'booked' || $st_slug === 'in-contract') {
                            $status_display = $st_terms[0]->name;
                            $status_bg      = '#EA580C';
                        } else {
                            $status_display = $st_terms[0]->name;
                        }
                    }

                    // Taxonomy: Location
                    $loc_terms = wp_get_post_terms($pid, 'location', array('fields' => 'names'));
                    $loc_label = (!empty($loc_terms) && !is_wp_error($loc_terms)) ? implode(', ', $loc_terms) : 'Bali';

                    // Thumbnail (Featured Image -> fallback Galeri foto pertama)
                    $thumb_url = get_the_post_thumbnail_url($pid, 'large');
                    if (!$thumb_url) {
                        $gallery_ids = get_post_meta($pid, '_rprop_gallery_ids', true);
                        $g_arr       = $gallery_ids ? array_filter(array_map('intval', explode(',', $gallery_ids))) : array();
                        if (!empty($g_arr[0])) {
                            $thumb_url = wp_get_attachment_image_url($g_arr[0], 'large');
                        }
                    }

                    // Harga Utama (prioritas sesuai data yang terisi)
                    $p_sale    = get_post_meta($pid, '_rprop_price', true);
                    $p_lease   = get_post_meta($pid, '_rprop_leasehold_price', true);
                    $p_yearly  = get_post_meta($pid, '_rprop_yearly_price', true);
                    $p_monthly = get_post_meta($pid, '_rprop_monthly_price', true);

                    $price_amount = 'Price on Request';
                    $price_sub    = '';
                    if (rprop_similar_is_valid_price($p_sale)) {
                        $price_amount = rprop_similar_format_idr($p_sale);
                        $price_sub    = rprop_similar_is_valid_price($p_lease) ? 'Freehold' : 'For Sale';
                    } elseif (rprop_similar_is_valid_price($p_lease)) {
                        $price_amount = rprop_similar_format_idr($p_lease);
                        $price_sub    = 'Leasehold';
                    } elseif (rprop_similar_is_valid_price($p_yearly)) {
                        $price_amount = rprop_similar_format_idr($p_yearly);
                        $price_sub    = '/ Year';
                    } elseif (rprop_similar_is_valid_price($p_monthly)) {
                        $price_amount = rprop_similar_format_idr($p_monthly);
                        $price_sub    = '/ Month';
                    }

                    // WhatsApp CTA (fallback ke nomor resmi R Property)
                    $wa_clean = preg_replace('/[^0-9]/', '', (string) $wa);
                    if (empty($wa_clean)) {
                        $wa_clean = '6281212121482';
                    }
                    $wa_msg = rawurlencode('Hello R Property, I am interested in "' . $title . '"' . ($ref_code ? ' (Ref: ' . $ref_code . ')' : '') . '. Can I get more details?');
                    $wa_url = 'https://wa.me/' . $wa_clean . '?text=' . $wa_msg;
                ?>
                    <article class="rprop-sim-card">
                        <a href="<?php echo esc_url($permalink); ?>" class="rprop-sim-media" title="<?php echo esc_attr($title); ?>">
                            <div class="rprop-sim-badges">
                                <span class="rprop-sim-badge rprop-sim-badge-txn"><?php echo esc_html($txn_label); ?></span>
                                <span class="rprop-sim-badge" style="background: <?php echo esc_attr($status_bg); ?>;"><?php echo esc_html($status_display); ?></span>
                            </div>

                            <?php if ($thumb_url) : ?>
                                <img src="<?php echo esc_url($thumb_url); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy">
                            <?php else : ?>
                                <div class="rprop-sim-noimg">NO IMAGE</div>
                            <?php endif; ?>

                            <div class="rprop-sim-subbar">
                                <div class="rprop-sim-loc">
                                    <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                                    <span><?php echo esc_html($loc_label); ?></span>
                                </div>
                                <div class="rprop-sim-amenities">
                                    <?php if (!empty($pool)) : ?>
                                        <span class="rprop-sim-amen-icon" title="Private Pool">
                                            <svg viewBox="0 0 24 24"><path d="M2 15c1.5 0 2.5 1 4 1s2.5-1 4-1 2.5 1 4 1 2.5-1 4-1 2.5 1 4 1v2c-1.5 0-2.5-1-4-1s-2.5 1-4 1-2.5-1-4-1-2.5 1-4 1-2.5-1-4-1v-2zm0-4c1.5 0 2.5 1 4 1s2.5-1 4-1 2.5 1 4 1 2.5-1 4-1 2.5 1 4 1v2c-1.5 0-2.5-1-4-1s-2.5 1-4 1-2.5-1-4-1-2.5 1-4 1-2.5-1-4-1v-2zm16-5c0 1.66-1.34 3-3 3s-3-1.34-3-3 1.34-3 3-3 3 1.34 3 3z"/></svg>
                                        </span>
                                    <?php endif; ?>
                                    <?php if (!empty($parking)) : ?>
                                        <span class="rprop-sim-amen-icon" title="Parking Area">
                                            <svg viewBox="0 0 24 24"><path d="M18.92 6.01C18.72 5.42 18.16 5 17.5 5h-11c-.66 0-1.21.42-1.42 1.01L3 12v8c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-1h12v1c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-8l-2.08-5.99zM6.85 7h10.29l1.04 3H5.81l1.04-3zM19 17H5v-4.66l.12-.34h13.77l.11.34V17z"/><circle cx="7.5" cy="14.5" r="1.5"/><circle cx="16.5" cy="14.5" r="1.5"/></svg>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>

                        <div class="rprop-sim-body">
                            <h3 class="rprop-sim-title">
                                <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
                            </h3>

                            <div class="rprop-sim-specs">
                                <div class="rprop-sim-spec" title="Bedrooms">
                                    <svg viewBox="0 0 24 24"><path d="M19 7h-8v8H3V5H1v15h2v-3h18v3h2v-9c0-2.21-1.79-4-4-4zm1 6h-7V9h6c.55 0 1 .45 1 1v3z"/><circle cx="7" cy="11" r="2"/></svg>
                                    <span><?php echo esc_html($beds ? $beds : '-'); ?></span>
                                </div>
                                <div class="rprop-sim-spec" title="Bathrooms">
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="4" r="2"/><path d="M19 13v-2c0-1.1-.9-2-2-2H7c-1.1 0-2 .9-2 2v2c-1.1 0-2 .9-2 2v3c0 2.21 1.79 4 4 4h10c2.21 0 4-1.79 4-4v-3c0-1.1-.9-2-2-2zm0 5c0 1.1-.9 2-2 2H7c-1.1 0-2-.9-2-2v-3h14v3z"/></svg>
                                    <span><?php echo esc_html($baths ? $baths : '-'); ?></span>
                                </div>
                                <div class="rprop-sim-spec" title="Land Size">
                                    <svg viewBox="0 0 24 24"><path d="M3 3v18h18V3H3zm16 16H5V5h14v14zm-4-7h-2V7h-2v5H9l3 4 3-4z"/></svg>
                                    <span><?php echo esc_html($land_size ? $land_size : '-'); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="rprop-sim-footer">
                            <div class="rprop-sim-price">
                                <span class="rprop-sim-price-num"><?php echo esc_html($price_amount); ?></span>
                                <?php if (!empty($price_sub)) : ?>
                                    <span class="rprop-sim-price-sub"><?php echo esc_html($price_sub); ?></span>
                                <?php endif; ?>
                            </div>
                            <a href="<?php echo esc_url($wa_url); ?>" target="_blank" rel="noopener noreferrer" class="rprop-sim-wa" title="Contact via WhatsApp" aria-label="Contact via WhatsApp">
                                <svg viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                            </a>
                        </div>
                    </article>
                <?php
                endwhile;
                wp_reset_postdata();
                ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

add_shortcode('rprop_similar', 'rprop_render_similar_listings');
add_shortcode('rprop_similar_listings', 'rprop_render_similar_listings');

// Eksekusi langsung jika dipanggil via WPCode Universal Snippet
$passed_atts = array();
if (isset($attributes) && is_array($attributes)) {
    $passed_atts = array_merge($passed_atts, $attributes);
}
if (isset($atts) && is_array($atts)) {
    $passed_atts = array_merge($passed_atts, $atts);
}
foreach (array('id', 'limit', 'title') as $param) {
    if (isset($$param) && !empty($$param)) {
        $passed_atts[$param] = $$param;
    }
}

echo rprop_render_similar_listings($passed_atts);
