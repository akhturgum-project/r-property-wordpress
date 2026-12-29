<?php
/**
 * WPCode / Shortcode: R Property Grid Catalog
 * Shortcode: [rprop_catalog] atau [rprop_grid]
 * 
 * Deskripsi: Menampilkan katalog grid properti 8 item terbaru di homepage / 10 item di katalog (2 kolom di Desktop & Tablet, 1 kolom di Mobile)
 *            sinkron dengan CPT, Taxonomy, dan Meta Box di r-property-listing.php.
 */

if (!defined('ABSPATH')) exit;

if (!function_exists('rprop_render_catalog')) {

    function rprop_render_catalog($atts = array()) {
        $atts = shortcode_atts(array(
            'limit'      => '',     // Otomatis: 8 di homepage (tanpa filter), 10 di halaman katalog/filter
            'txn'        => '',     // filter tipe transaksi spesifik
            'status'     => '',     // filter status spesifik
            'location'   => '',     // filter lokasi spesifik
            'type'       => '',     // filter jenis properti spesifik
            'pagination' => '',     // 'yes' / 'no'
        ), $atts, 'rprop_catalog');

        // 1. Tipe Transaksi (Diambil dari URL search bar atau atribut shortcode)
        $txn_filter = '';
        if (!empty($_GET['txn'])) {
            $txn_filter = sanitize_text_field($_GET['txn']);
        } elseif (!empty($_GET['txn_mode'])) {
            $txn_filter = sanitize_text_field($_GET['txn_mode']);
        } elseif (!empty($atts['txn'])) {
            $txn_filter = sanitize_text_field($atts['txn']);
        }

        // Tentukan batas jumlah kartu per halaman:
        // - Manual: jika atribut 'limit' diisi, gunakan angka tersebut.
        // - Halaman Homepage (tanpa filter aktif): 8 kartu terbaru.
        // - Halaman Katalog / Filter (/properties/, Longterm Rental, Villas for Sale, dll): 10 kartu per halaman.
        $has_active_filter = !empty($txn_filter) || !empty($_GET['location']) || !empty($_GET['property_type']) || !empty($_GET['feature']) || !empty($_GET['bedrooms']) || !empty($_GET['price_range']) || !empty($_GET['rprop_q']) || !empty($_GET['s']);
        $is_homepage = (is_front_page() || is_home()) && !$has_active_filter;

        if (!empty($atts['limit'])) {
            $limit = max(1, intval($atts['limit']));
        } elseif (!$is_homepage) {
            $limit = 10;
        } else {
            $limit = 8;
        }

        // Tentukan apakah pagination aktif:
        // - Homepage default tanpa pagination (hanya 8 kartu terbaru).
        // - Halaman katalog / filter default dengan pagination jika listing > limit.
        if ($atts['pagination'] === 'no' || $atts['pagination'] === 'false') {
            $show_pagination = false;
        } elseif ($atts['pagination'] === 'yes' || $atts['pagination'] === 'true') {
            $show_pagination = true;
        } elseif ($is_homepage) {
            $show_pagination = false;
        } else {
            $show_pagination = true;
        }

        // Query args standar properti (Mendukung paged dari query var maupun GET)
        $paged = 1;
        if (get_query_var('paged')) {
            $paged = intval(get_query_var('paged'));
        } elseif (get_query_var('page')) {
            $paged = intval(get_query_var('page'));
        } elseif (!empty($_GET['paged'])) {
            $paged = intval($_GET['paged']);
        }
        $paged = max(1, $paged);

        $args = array(
            'post_type'      => 'property',
            'post_status'    => 'publish',
            'posts_per_page' => $limit,
            'paged'          => $paged,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'no_found_rows'  => !$show_pagination,
        );

        // Filter tax_query (Mendukung parameter URL dari Search Bar & attribute shortcode)
        $tax_query = array('relation' => 'AND');

        if (!empty($txn_filter)) {
            $txn_lower = strtolower(trim($txn_filter));
            if (in_array($txn_lower, array('buy', 'sale', 'for-sale', 'villas-for-sale', 'villa-for-sale'))) {
                // Halaman Villas for Sale: menampilkan Leasehold dan Freehold
                $tax_query[] = array(
                    'taxonomy' => 'transaction_type',
                    'field'    => 'slug',
                    'terms'    => array('leasehold', 'freehold', 'buy', 'sale', 'for-sale'),
                    'operator' => 'IN'
                );
            } elseif (in_array($txn_lower, array('rent', 'rental', 'rentals', 'longterm', 'long-term', 'longterm-rental', 'long-term-rental', 'longterm-rentals', 'long-term-rentals'))) {
                // Halaman Longterm Rental: menampilkan Monthly & Yearly Rental
                $tax_query[] = array(
                    'taxonomy' => 'transaction_type',
                    'field'    => 'slug',
                    'terms'    => array('monthly-rental', 'yearly-rental', 'rent', 'rental', 'rentals', 'longterm-rental', 'long-term-rental', 'longterm-rentals', 'long-term-rentals'),
                    'operator' => 'IN'
                );
            } elseif (in_array($txn_lower, array('monthly', 'monthly-rental'))) {
                $tax_query[] = array(
                    'taxonomy' => 'transaction_type',
                    'field'    => 'slug',
                    'terms'    => array('monthly-rental', 'monthly'),
                    'operator' => 'IN'
                );
            } elseif (in_array($txn_lower, array('yearly', 'yearly-rental'))) {
                $tax_query[] = array(
                    'taxonomy' => 'transaction_type',
                    'field'    => 'slug',
                    'terms'    => array('yearly-rental', 'yearly'),
                    'operator' => 'IN'
                );
            } elseif (strpos($txn_filter, ',') !== false) {
                $slugs = array_map('trim', explode(',', $txn_filter));
                $tax_query[] = array(
                    'taxonomy' => 'transaction_type',
                    'field'    => 'slug',
                    'terms'    => $slugs,
                    'operator' => 'IN'
                );
            } else {
                $tax_query[] = array(
                    'taxonomy' => 'transaction_type',
                    'field'    => 'slug',
                    'terms'    => array($txn_filter)
                );
            }
        }

        // 2. Lokasi
        $loc_filter = !empty($_GET['location']) ? sanitize_text_field($_GET['location']) : $atts['location'];
        if (!empty($loc_filter)) {
            $tax_query[] = array('taxonomy' => 'location', 'field' => 'slug', 'terms' => array($loc_filter));
        }

        // 3. Jenis Properti
        $type_filter = !empty($_GET['property_type']) ? sanitize_text_field($_GET['property_type']) : $atts['type'];
        if (!empty($type_filter)) {
            $tax_query[] = array('taxonomy' => 'property_type', 'field' => 'slug', 'terms' => array($type_filter));
        }

        // 4. Status Properti
        if (!empty($atts['status'])) {
            $tax_query[] = array('taxonomy' => 'property_status', 'field' => 'slug', 'terms' => array($atts['status']));
        }

        // 5. Features & Amenities (Taxonomy: property_feature)
        $feat_filter = !empty($_GET['feature']) ? sanitize_text_field($_GET['feature']) : '';
        if (!empty($feat_filter)) {
            $tax_query[] = array('taxonomy' => 'property_feature', 'field' => 'slug', 'terms' => array($feat_filter));
        }

        // 5b. Deteksi Arsip Properti Otomatis (Elementor Theme Builder Archive: Location, Type, Transaction, Status, Feature)
        if (is_tax(array('transaction_type', 'location', 'property_type', 'property_status', 'property_feature'))) {
            $q_obj = get_queried_object();
            if ($q_obj && !empty($q_obj->taxonomy) && !empty($q_obj->slug)) {
                $already_set = (
                    ($q_obj->taxonomy === 'transaction_type' && !empty($txn_filter)) ||
                    ($q_obj->taxonomy === 'location' && !empty($loc_filter)) ||
                    ($q_obj->taxonomy === 'property_type' && !empty($type_filter)) ||
                    ($q_obj->taxonomy === 'property_status' && !empty($atts['status'])) ||
                    ($q_obj->taxonomy === 'property_feature' && !empty($feat_filter))
                );
                if (!$already_set) {
                    $tax_query[] = array(
                        'taxonomy' => $q_obj->taxonomy,
                        'field'    => 'slug',
                        'terms'    => array($q_obj->slug),
                    );
                }
            }
        }

        // 6. Keyword Search (Mendukung parameter live search rprop_q maupun parameter standar s)
        if (!empty($_GET['rprop_q'])) {
            $args['s'] = sanitize_text_field($_GET['rprop_q']);
        } elseif (!empty($_GET['s'])) {
            $args['s'] = sanitize_text_field($_GET['s']);
        } elseif (is_search() && get_search_query()) {
            $args['s'] = sanitize_text_field(get_search_query());
        }

        if (count($tax_query) > 1) {
            $args['tax_query'] = $tax_query;
        }

        // 7. Meta Query: Bedrooms & Price Range
        $meta_query = array('relation' => 'AND');
        if (!empty($_GET['bedrooms'])) {
            $bed_val = sanitize_text_field($_GET['bedrooms']);
            if ($bed_val === '4+' || $bed_val === '4plus') {
                $meta_query[] = array('key' => '_rprop_bedrooms_num', 'value' => 4, 'compare' => '>=', 'type' => 'NUMERIC');
            } elseif (intval($bed_val) > 0) {
                $meta_query[] = array('key' => '_rprop_bedrooms_num', 'value' => intval($bed_val), 'compare' => '=', 'type' => 'NUMERIC');
            }
        }
        if (!empty($_GET['price_range'])) {
            $range_key = strtolower(sanitize_text_field($_GET['price_range']));
            $bounds = array(
                'under_10m' => array('compare' => '<',       'value' => 10000000),
                '10m_100m'  => array('compare' => 'BETWEEN', 'value' => array(10000000, 100000000)),
                '101m_500m' => array('compare' => 'BETWEEN', 'value' => array(101000000, 500000000)),
                '501m_1b'   => array('compare' => 'BETWEEN', 'value' => array(501000000, 1000000000)),
                '1b_10b'    => array('compare' => 'BETWEEN', 'value' => array(1000000000, 10000000000)),
                'above_10b' => array('compare' => '>',       'value' => 10000000000),
            );
            if (isset($bounds[$range_key])) {
                $b   = $bounds[$range_key];
                $txn_low = strtolower(trim((string) $txn_filter));
                if ($txn_low === 'leasehold') {
                    $pkeys = array('_rprop_leasehold_num');
                } elseif ($txn_low === 'freehold') {
                    $pkeys = array('_rprop_price_num');
                } elseif (in_array($txn_low, array('buy', 'sale', 'for-sale', 'villas-for-sale', 'villa-for-sale'), true)) {
                    $pkeys = array('_rprop_price_num', '_rprop_leasehold_num');
                } elseif (in_array($txn_low, array('monthly', 'monthly-rental'), true)) {
                    $pkeys = array('_rprop_monthly_num');
                } elseif (in_array($txn_low, array('yearly', 'yearly-rental'), true)) {
                    $pkeys = array('_rprop_yearly_num');
                } elseif (in_array($txn_low, array('rent', 'rental', 'rentals', 'longterm', 'long-term', 'longterm-rental', 'long-term-rental', 'longterm-rentals', 'long-term-rentals'), true)) {
                    $pkeys = array('_rprop_monthly_num', '_rprop_yearly_num');
                } else {
                    $pkeys = array('_rprop_price_num', '_rprop_leasehold_num', '_rprop_monthly_num', '_rprop_yearly_num');
                }

                if (count($pkeys) === 1) {
                    $meta_query[] = array('key' => $pkeys[0], 'value' => $b['value'], 'compare' => $b['compare'], 'type' => 'NUMERIC');
                } else {
                    $or_p = array('relation' => 'OR');
                    foreach ($pkeys as $pk) {
                        $or_p[] = array('key' => $pk, 'value' => $b['value'], 'compare' => $b['compare'], 'type' => 'NUMERIC');
                    }
                    $meta_query[] = $or_p;
                }
            }
        }
        if (count($meta_query) > 1) {
            $args['meta_query'] = $meta_query;
        }

        $query = new WP_Query($args);
        $uid = 'rprop-grid-' . wp_rand(1000, 9999);

        // Helper validasi & format harga
        $is_valid_price = function($val) {
            if (empty($val)) return false;
            $v = strtolower(trim((string)$val));
            return ($v !== 'not available' && $v !== 'n/a' && $v !== '-' && $v !== '0');
        };

        $format_price = function($val) {
            if (empty($val)) return '';
            $clean = preg_replace('/^(idr|rp)\.?\s*/i', '', trim((string)$val));
            $num_only = preg_replace('/[^0-9]/', '', $clean);
            if (is_numeric($num_only) && strlen($num_only) > 4) {
                return 'Rp ' . number_format((float)$num_only, 0, ',', '.');
            }
            return 'Rp ' . $clean;
        };

        ob_start();
        ?>
        <style>
        /* ==========================================================
           SCOPED STYLES: R PROPERTY GRID CATALOG
           ========================================================== */
        #<?php echo esc_attr($uid); ?>.rprop-catalog-wrap { position: relative; min-height: 220px; width: 100%; max-width: 1200px; margin: 0 auto; box-sizing: border-box; font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; color: #1E293B; }
        #<?php echo esc_attr($uid); ?> * { box-sizing: border-box; text-decoration: none !important; }

        /* Grid Layout: Desktop 2 Kolom x 3 Baris */
        #<?php echo esc_attr($uid); ?> .rprop-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; width: 100%; }

        /* Card Container (Border-radius dihilangkan) */
        #<?php echo esc_attr($uid); ?> .rprop-card { background: #FFFFFF; border-radius: 0; border: 1px solid #E2E8F0; overflow: hidden; box-shadow: 0 4px 18px rgba(0,0,0,0.04); display: flex; flex-direction: column; position: relative; transition: border-color 0.25s ease, box-shadow 0.25s ease; }
        #<?php echo esc_attr($uid); ?> .rprop-card:hover { border-color: rgba(0, 139, 148, 0.4); box-shadow: 0 10px 28px rgba(0, 139, 148, 0.08); }

        /* --- 1. SLIDE FOTO (Maks. 5 Foto) --- */
        #<?php echo esc_attr($uid); ?> .rprop-card-media { position: relative; width: 100%; aspect-ratio: 16 / 10; background: #E2E8F0; overflow: hidden; }
        #<?php echo esc_attr($uid); ?> .rprop-card-media::after { content: ''; position: absolute; bottom: 0; left: 0; right: 0; height: 68px; background: linear-gradient(to top, rgba(15, 23, 42, 0.58) 0%, rgba(15, 23, 42, 0) 100%); pointer-events: none; z-index: 4; }
        #<?php echo esc_attr($uid); ?> .rprop-card-slide { display: none; width: 100%; height: 100%; }
        #<?php echo esc_attr($uid); ?> .rprop-card-slide.is-active { display: block; }
        #<?php echo esc_attr($uid); ?> .rprop-card-slide a { display: block; width: 100%; height: 100%; }
        #<?php echo esc_attr($uid); ?> .rprop-card-slide img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.35s ease; }
        #<?php echo esc_attr($uid); ?> .rprop-card:hover .rprop-card-slide.is-active img { transform: scale(1.02); }

        /* Tombol Navigasi Slider Foto (< dan >) */
        #<?php echo esc_attr($uid); ?> .rprop-slide-nav { position: absolute; top: 50%; transform: translateY(-50%); width: 30px; height: 30px; border-radius: 50%; background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(4px); border: none; color: #1E293B; font-size: 14px; font-weight: 800; display: flex; align-items: center; justify-content: center; cursor: pointer; z-index: 5; transition: background 0.2s ease, color 0.2s ease; padding: 0; }
        #<?php echo esc_attr($uid); ?> .rprop-slide-nav:hover { background: #008B94; color: #FFFFFF; }
        #<?php echo esc_attr($uid); ?> .rprop-slide-prev { left: 10px; }
        #<?php echo esc_attr($uid); ?> .rprop-slide-next { right: 10px; }

        /* --- 2. BADGES DI ATAS FOTO --- */
        #<?php echo esc_attr($uid); ?> .rprop-card-badges { position: absolute; top: 10px; left: 10px; right: 10px; display: flex; justify-content: space-between; align-items: center; z-index: 6; pointer-events: none; }
        #<?php echo esc_attr($uid); ?> .rprop-badges-left { display: flex; gap: 6px; flex-wrap: wrap; }
        #<?php echo esc_attr($uid); ?> .rprop-badge { font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; padding: 4px 10px; border-radius: 6px; color: #FFFFFF; display: inline-flex; align-items: center; justify-content: center; line-height: 1.2; box-shadow: 0 2px 6px rgba(0,0,0,0.15); }
        #<?php echo esc_attr($uid); ?> .rprop-badge-txn,
        #<?php echo esc_attr($uid); ?> .rprop-badge-status,
        #<?php echo esc_attr($uid); ?> .rprop-badge-cert { background: #008B94; }

        /* --- 3. OVERLAY SUB-BAR (Lokasi, Dots Slider, & Fasilitas Sejajar) --- */
        #<?php echo esc_attr($uid); ?> .rprop-card-subbar { position: absolute; bottom: 10px; left: 10px; right: 10px; display: flex; justify-content: space-between; align-items: center; z-index: 6; pointer-events: none; }
        #<?php echo esc_attr($uid); ?> .rprop-card-subbar > * { pointer-events: auto; }
        #<?php echo esc_attr($uid); ?> .rprop-card-loc { display: flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 800; color: #FFFFFF; text-transform: uppercase; letter-spacing: 0.04em; max-width: 40%; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; text-shadow: 0 1px 3px rgba(0,0,0,0.7); }
        #<?php echo esc_attr($uid); ?> .rprop-card-loc svg { width: 14px; height: 14px; fill: #2DD4BF; filter: drop-shadow(0 1px 2px rgba(0,0,0,0.5)); flex-shrink: 0; }

        /* Indicator Dots Foto (Sejajar di tengah sub-bar) */
        #<?php echo esc_attr($uid); ?> .rprop-slide-dots { position: absolute; left: 50%; transform: translateX(-50%); display: flex; gap: 5px; z-index: 6; pointer-events: auto; }
        #<?php echo esc_attr($uid); ?> .rprop-slide-dot { width: 6px; height: 6px; border-radius: 50%; background: rgba(255, 255, 255, 0.65); box-shadow: 0 1px 3px rgba(0,0,0,0.4); transition: background 0.2s ease, width 0.2s ease; cursor: pointer; }
        #<?php echo esc_attr($uid); ?> .rprop-slide-dot.is-active { background: #008B94; width: 14px; border-radius: 4px; }

        #<?php echo esc_attr($uid); ?> .rprop-card-amenities { display: flex; align-items: center; gap: 6px; flex-shrink: 0; margin-left: auto; }
        #<?php echo esc_attr($uid); ?> .rprop-amenity-box { width: 26px; height: 26px; border-radius: 6px; background: #008B94; color: #FFFFFF; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 6px rgba(0,0,0,0.25); }
        #<?php echo esc_attr($uid); ?> .rprop-amenity-box svg { width: 14px; height: 14px; fill: currentColor; }

        /* --- 4. JUDUL PROPERTI (Desktop 26px, Weight 600 Semi-Bold, Maks 2 Baris) --- */
        #<?php echo esc_attr($uid); ?> .rprop-card-title-wrap { padding: 16px 16px 10px; }
        #<?php echo esc_attr($uid); ?> .rprop-card-title { font-size: 26px; font-weight: 600; color: #1E293B; line-height: 1.3; margin: 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; line-clamp: 2; overflow: hidden; text-overflow: ellipsis; min-height: 68px; transition: color 0.2s ease; }
        #<?php echo esc_attr($uid); ?> .rprop-card-title a { color: inherit; }
        #<?php echo esc_attr($uid); ?> .rprop-card:hover .rprop-card-title { color: #008B94; }

        /* --- 5. SPESIFIKASI BAR (Beds, Baths, Land) - Desktop Space-Around & Sedikit Diperbesar --- */
        #<?php echo esc_attr($uid); ?> .rprop-card-specs { display: flex; justify-content: space-around; align-items: center; background: #F1F5F9; border-radius: 8px; padding: 11px 18px; margin: 0 16px 14px; }
        #<?php echo esc_attr($uid); ?> .rprop-spec-col { display: flex; align-items: center; gap: 7px; font-size: 13.5px; font-weight: 700; color: #1E293B; }
        #<?php echo esc_attr($uid); ?> .rprop-spec-col svg { width: 17px; height: 17px; fill: #008B94; flex-shrink: 0; }

        /* --- 6. BARIS HARGA & KONTAK AGEN (CTA) --- */
        #<?php echo esc_attr($uid); ?> .rprop-card-footer { display: flex; justify-content: space-between; align-items: center; padding: 4px 16px 16px; position: relative; margin-top: auto; }
        #<?php echo esc_attr($uid); ?> .rprop-price-container { position: relative; }
        #<?php echo esc_attr($uid); ?> .rprop-price-btn { background: transparent; border: none; cursor: pointer; padding: 0; display: flex; align-items: center; gap: 6px; font-family: inherit; font-size: 17px; font-weight: 800; color: #1E293B; text-align: left; transition: color 0.2s ease; }
        #<?php echo esc_attr($uid); ?> .rprop-price-btn:hover { color: #008B94; }
        #<?php echo esc_attr($uid); ?> .rprop-price-arrow { width: 8px; height: 5px; fill: #64748B; transition: transform 0.2s ease, fill 0.2s ease; }
        #<?php echo esc_attr($uid); ?> .rprop-price-container.is-open .rprop-price-arrow { transform: rotate(180deg); fill: #008B94; }
        #<?php echo esc_attr($uid); ?> .rprop-price-unit { font-size: 12px; font-weight: 600; color: #64748B; margin-left: 3px; }

        /* Popover Dropdown Pilihan Multi-Harga */
        #<?php echo esc_attr($uid); ?> .rprop-price-menu { position: absolute; bottom: calc(100% + 6px); left: 0; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; box-shadow: 0 10px 25px rgba(0,0,0,0.12); padding: 5px 0; z-index: 50; min-width: 200px; display: none; }
        #<?php echo esc_attr($uid); ?> .rprop-price-container.is-open .rprop-price-menu { display: block; }
        #<?php echo esc_attr($uid); ?> .rprop-price-item { padding: 8px 14px; font-size: 11.5px; font-weight: 700; color: #1E293B; cursor: pointer; transition: background 0.15s ease, color 0.15s ease; border-bottom: 1px solid #F1F5F9; }
        #<?php echo esc_attr($uid); ?> .rprop-price-item:last-child { border-bottom: none; }
        #<?php echo esc_attr($uid); ?> .rprop-price-item:hover { background: #F8FAFC; color: #008B94; }
        #<?php echo esc_attr($uid); ?> .rprop-price-item.is-selected { background: #F0FDF4; color: #008B94; font-weight: 800; }

        /* Tombol CTA WhatsApp Agen */
        #<?php echo esc_attr($uid); ?> .rprop-cta-btn { width: 38px; height: 38px; border-radius: 9px; background: #008B94; color: #FFFFFF; display: flex; align-items: center; justify-content: center; transition: background 0.2s ease, transform 0.2s ease; flex-shrink: 0; box-shadow: 0 3px 10px rgba(0, 139, 148, 0.25); }
        #<?php echo esc_attr($uid); ?> .rprop-cta-btn:hover { background: #007279; transform: translateY(-2px); }
        #<?php echo esc_attr($uid); ?> .rprop-cta-btn svg { width: 19px; height: 19px; fill: #FFFFFF; }

        /* Fallback Kosong */
        #<?php echo esc_attr($uid); ?> .rprop-empty-notice { text-align: center; padding: 40px 20px; background: #F8FAFC; border-radius: 12px; border: 1px dashed #CBD5E1; color: #64748B; font-size: 14px; grid-column: span 2; }

        /* ==========================================================
           RESPONSIVE: TABLET (Maks. 1024px) & MOBILE (Maks. 767px)
           ========================================================== */
        @media (max-width: 1024px) {
            #<?php echo esc_attr($uid); ?> .rprop-grid { gap: 18px; }
            #<?php echo esc_attr($uid); ?> .rprop-card-title-wrap { padding: 14px 14px 8px; }
            #<?php echo esc_attr($uid); ?> .rprop-card-title { font-size: 16px; min-height: 42px; }
            #<?php echo esc_attr($uid); ?> .rprop-price-btn { font-size: 15.5px; }
            #<?php echo esc_attr($uid); ?> .rprop-card-specs { justify-content: space-between; padding: 9px 14px; margin: 0 14px 12px; }
            #<?php echo esc_attr($uid); ?> .rprop-spec-col { font-size: 11.5px; gap: 6px; }
            #<?php echo esc_attr($uid); ?> .rprop-spec-col svg { width: 14px; height: 14px; }
        }

        @media (max-width: 767px) {
            #<?php echo esc_attr($uid); ?> .rprop-grid { grid-template-columns: 1fr; gap: 20px; }
            #<?php echo esc_attr($uid); ?> .rprop-empty-notice { grid-column: span 1; }
            #<?php echo esc_attr($uid); ?> .rprop-card-title-wrap { padding: 12px 14px 8px; }
            #<?php echo esc_attr($uid); ?> .rprop-card-title { font-size: 15px; min-height: auto; }
            #<?php echo esc_attr($uid); ?> .rprop-price-btn { font-size: 16px; }
            #<?php echo esc_attr($uid); ?> .rprop-card-specs { padding: 9px 12px; }
            #<?php echo esc_attr($uid); ?> .rprop-spec-col { gap: 5px; }
        }

        /* ==========================================================
           PAGINATION R PROPERTY (Maksimal 4 Angka + Navigasi >)
           ========================================================== */
        #<?php echo esc_attr($uid); ?> .rprop-pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin: 40px auto 16px auto;
            padding: 0;
            list-style: none;
            flex-wrap: wrap;
            width: 100%;
        }

        #<?php echo esc_attr($uid); ?> .rprop-page-btn,
        #<?php echo esc_attr($uid); ?> .rprop-page-nav {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 40px;
            height: 40px;
            border-radius: 8px;
            background: #FFFFFF;
            border: 1.5px solid #E2E8F0;
            color: #1E293B;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            cursor: pointer;
        }

        #<?php echo esc_attr($uid); ?> .rprop-page-btn {
            padding: 0 12px;
            font-size: 14px;
            font-weight: 600;
        }

        #<?php echo esc_attr($uid); ?> .rprop-page-nav {
            width: 40px;
        }

        #<?php echo esc_attr($uid); ?> .rprop-page-btn:hover,
        #<?php echo esc_attr($uid); ?> .rprop-page-nav:hover {
            border-color: #008B94;
            color: #008B94;
            background: #E6F4F5;
            transform: translateY(-1px);
        }

        /* Halaman Aktif */
        #<?php echo esc_attr($uid); ?> .rprop-page-btn.is-current {
            background: #008B94 !important;
            border-color: #008B94 !important;
            color: #FFFFFF !important;
            box-shadow: 0 4px 14px rgba(0, 139, 148, 0.3);
            cursor: default;
            pointer-events: none;
        }

        #<?php echo esc_attr($uid); ?> .rprop-page-nav svg {
            width: 18px;
            height: 18px;
            stroke: currentColor;
            display: block;
        }

        /* Titik-Titik Ellipsis */
        #<?php echo esc_attr($uid); ?> .rprop-page-dots {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 28px;
            height: 40px;
            color: #64748B;
            font-size: 15px;
            font-weight: 700;
            user-select: none;
            letter-spacing: 2px;
        }

        @media (max-width: 640px) {
            #<?php echo esc_attr($uid); ?> .rprop-pagination {
                gap: 6px;
                margin-top: 28px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-page-btn,
            #<?php echo esc_attr($uid); ?> .rprop-page-nav {
                min-width: 36px;
                height: 36px;
                font-size: 13px;
                padding: 0 8px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-page-nav svg {
                width: 15px;
                height: 15px;
            }
        }

        /* Loading Overlay Animation (Live In-Page Search & Pagination) */
        #<?php echo esc_attr($uid); ?> .rprop-loading-overlay { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255, 255, 255, 0.78); backdrop-filter: blur(3px); -webkit-backdrop-filter: blur(3px); display: flex; flex-direction: column; align-items: center; justify-content: flex-start; padding-top: 120px; z-index: 100; border-radius: 12px; opacity: 0; visibility: hidden; pointer-events: none; transition: opacity 0.25s ease, visibility 0.25s ease; }
        #<?php echo esc_attr($uid); ?>.is-loading .rprop-loading-overlay { opacity: 1; visibility: visible; pointer-events: auto; }
        #<?php echo esc_attr($uid); ?> .rprop-spinner { width: 44px; height: 44px; border: 4px solid #E2E8F0; border-top-color: #008B94; border-radius: 50%; animation: rpropSpin 0.75s linear infinite; }
        @keyframes rpropSpin { to { transform: rotate(360deg); } }
        </style>

        <div class="rprop-catalog-wrap" id="<?php echo esc_attr($uid); ?>">
            <!-- Loading Overlay Spinner -->
            <div class="rprop-loading-overlay" aria-hidden="true">
                <div class="rprop-spinner"></div>
            </div>
            <div class="rprop-grid">
                <?php
                if ($query->have_posts()) :
                    while ($query->have_posts()) : $query->the_post();
                        $post_id   = get_the_ID();
                        $title     = get_the_title();
                        $permalink = get_permalink();

                        // Data Meta
                        $price           = get_post_meta($post_id, '_rprop_price', true);
                        $leasehold_price = get_post_meta($post_id, '_rprop_leasehold_price', true);
                        $monthly         = get_post_meta($post_id, '_rprop_monthly_price', true);
                        $yearly          = get_post_meta($post_id, '_rprop_yearly_price', true);
                        $ref_code        = get_post_meta($post_id, '_rprop_ref_code', true);
                        $beds            = get_post_meta($post_id, '_rprop_bedrooms', true);
                        $baths           = get_post_meta($post_id, '_rprop_bathrooms', true);
                        $land_size       = get_post_meta($post_id, '_rprop_land_size', true);
                        $certificate     = get_post_meta($post_id, '_rprop_certificate', true);
                        $pool            = get_post_meta($post_id, '_rprop_pool', true);
                        $parking         = get_post_meta($post_id, '_rprop_parking', true);
                        $wa              = get_post_meta($post_id, '_rprop_cta_whatsapp', true);

                        // Taxonomies + Deteksi Primary Tipe Transaksi (Yoast SEO)
                        $txn_objs  = wp_get_post_terms($post_id, 'transaction_type');
                        $txn_terms = array();
                        $txn_slugs = array();
                        $primary_txn_term = null;

                        if (!empty($txn_objs) && !is_wp_error($txn_objs)) {
                            $primary_term_id = intval(get_post_meta($post_id, '_yoast_wpseo_primary_transaction_type', true));
                            if (!$primary_term_id && class_exists('WPSEO_Primary_Term')) {
                                $wpseo_pt = new WPSEO_Primary_Term('transaction_type', $post_id);
                                $pt_val = $wpseo_pt->get_primary_term();
                                if (!is_wp_error($pt_val) && $pt_val) {
                                    $primary_term_id = intval($pt_val);
                                }
                            }
                            foreach ($txn_objs as $tobj) {
                                $txn_terms[] = $tobj->name;
                                $txn_slugs[] = $tobj->slug;
                                if ($primary_term_id > 0 && intval($tobj->term_id) === $primary_term_id) {
                                    $primary_txn_term = $tobj;
                                }
                            }
                        }

                        $txn_label        = $primary_txn_term ? $primary_txn_term->name : (!empty($txn_terms) ? $txn_terms[0] : 'Property');
                        $primary_txn_slug = $primary_txn_term ? strtolower($primary_txn_term->slug) : (!empty($txn_slugs) ? strtolower($txn_slugs[0]) : '');

                        $loc_terms = wp_get_post_terms($post_id, 'location', array('fields' => 'names'));
                        $loc_label = !empty($loc_terms) ? implode(', ', $loc_terms) : 'Bali';

                        // Status Badge (Mengikuti Primary Tipe Transaksi jika diset)
                        $st_terms  = wp_get_post_terms($post_id, 'property_status');
                        $st_slug   = (!empty($st_terms) && !is_wp_error($st_terms)) ? $st_terms[0]->slug : 'active';
                        if ($primary_txn_term) {
                            $is_rental = in_array($primary_txn_slug, array('monthly-rental', 'yearly-rental', 'monthly', 'yearly', 'rent', 'rental', 'rentals', 'longterm-rental', 'longterm-rentals'), true);
                        } else {
                            $is_rental = in_array('monthly-rental', (array)$txn_slugs) || in_array('yearly-rental', (array)$txn_slugs);
                        }

                        if ($st_slug === 'sold') {
                            $status_display = 'Sold';
                            $status_bg = '#c62828'; // Merah
                        } elseif ($st_slug === 'in-contract') {
                            $status_display = 'In Contract';
                            $status_bg = '#ef6c00'; // Orange
                        } elseif ($st_slug === 'booked') {
                            $status_display = 'Booked';
                            $status_bg = '#ef6c00'; // Orange
                        } else {
                            $status_display = $is_rental ? 'For Rent' : 'Sale';
                            $status_bg = '#008B94'; // Teal
                        }

                        // Sertifikat (SHM / Hak Sewa / HGB / Hak Pakai jika diisi)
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

                        // Kumpulkan opsi harga yang tersedia
                        $pricing_options = array();

                        if ($is_valid_price($price)) {
                            $s_label = 'Sale';
                            if ($is_valid_price($leasehold_price)) $s_label = 'Freehold';
                            elseif (!empty($certificate) && stripos($certificate, 'leasehold') !== false) $s_label = 'Leasehold';
                            elseif (!empty($certificate) && stripos($certificate, 'freehold') !== false) $s_label = 'Freehold';

                            $pricing_options[] = array(
                                'key'    => 'sale',
                                'label'  => $s_label,
                                'amount' => $format_price($price),
                                'sub'    => '',
                            );
                        }

                        if ($is_valid_price($leasehold_price)) {
                            $pricing_options[] = array(
                                'key'    => 'leasehold',
                                'label'  => 'Leasehold',
                                'amount' => $format_price($leasehold_price),
                                'sub'    => '',
                            );
                        }

                        if ($is_valid_price($yearly)) {
                            $pricing_options[] = array(
                                'key'    => 'yearly',
                                'label'  => 'Yearly',
                                'amount' => $format_price($yearly),
                                'sub'    => '/ Year',
                            );
                        }

                        if ($is_valid_price($monthly)) {
                            $pricing_options[] = array(
                                'key'    => 'monthly',
                                'label'  => 'Monthly',
                                'amount' => $format_price($monthly),
                                'sub'    => '/ Month',
                            );
                        }

                        // Prioritaskan harga utama sesuai Primary Tipe Transaksi yang dipilih di CMS
                        if (count($pricing_options) > 1 && !empty($primary_txn_slug)) {
                            $preferred_key = '';
                            if (in_array($primary_txn_slug, array('yearly-rental', 'yearly'), true)) {
                                $preferred_key = 'yearly';
                            } elseif (in_array($primary_txn_slug, array('monthly-rental', 'monthly'), true)) {
                                $preferred_key = 'monthly';
                            } elseif ($primary_txn_slug === 'leasehold') {
                                $preferred_key = 'leasehold';
                            } elseif (in_array($primary_txn_slug, array('freehold', 'sale', 'buy', 'for-sale'), true)) {
                                $preferred_key = 'sale';
                            }

                            if ($preferred_key !== '') {
                                foreach ($pricing_options as $p_idx => $p_opt) {
                                    if ($p_opt['key'] === $preferred_key && $p_idx > 0) {
                                        array_splice($pricing_options, $p_idx, 1);
                                        array_unshift($pricing_options, $p_opt);
                                        break;
                                    }
                                }
                            }
                        }

                        $has_multiple_prices = count($pricing_options) > 1;
                        $primary_price = !empty($pricing_options) ? $pricing_options[0] : array('label' => '', 'amount' => 'Price on Request', 'sub' => '');

                        // WhatsApp CTA URL
                        $wa_clean = preg_replace('/[^0-9]/', '', (string)$wa);
                        $wa_sub = !empty($primary_price['sub']) ? ' ' . $primary_price['sub'] : '';
                        $wa_msg = rawurlencode('Hello R Property, I am interested in "' . $title . '" (Ref: ' . $ref_code . ')' . (!empty($pricing_options) ? ' for ' . $primary_price['amount'] . $wa_sub : '') . '. Can I get more details?');
                        $wa_url = $wa_clean ? 'https://wa.me/' . $wa_clean . '?text=' . $wa_msg : $permalink;

                        // Foto Galeri Slide (Maksimal 5 Foto)
                        $gallery_ids = get_post_meta($post_id, '_rprop_gallery_ids', true);
                        $photo_ids = $gallery_ids ? array_filter(array_map('intval', explode(',', $gallery_ids))) : array();
                        if (empty($photo_ids) && has_post_thumbnail($post_id)) {
                            $photo_ids = array(get_post_thumbnail_id($post_id));
                        }
                        $photo_ids = array_slice($photo_ids, 0, 5); // Maksimal 5 foto untuk grid katalog
                        $total_slides = count($photo_ids);
                ?>
                    <article class="rprop-card" data-post-id="<?php echo esc_attr($post_id); ?>">
                        
                        <!-- 1. SLIDE FOTO (Maks 5 Foto) -->
                        <div class="rprop-card-media" data-current-slide="0" data-total-slides="<?php echo esc_attr($total_slides); ?>">
                            
                            <!-- Badges di atas Foto -->
                            <div class="rprop-card-badges">
                                <div class="rprop-badges-left">
                                    <span class="rprop-badge rprop-badge-txn"><?php echo esc_html($txn_label); ?></span>
                                    <span class="rprop-badge rprop-badge-status" style="background: <?php echo esc_attr($status_bg); ?>;"><?php echo esc_html($status_display); ?></span>
                                </div>
                                <?php if (!empty($cert_display)) : ?>
                                    <span class="rprop-badge rprop-badge-cert"><?php echo esc_html($cert_display); ?></span>
                                <?php endif; ?>
                            </div>

                            <!-- List Foto Slide -->
                            <?php if ($total_slides > 0) : ?>
                                <?php foreach ($photo_ids as $s_idx => $img_id) : 
                                    $img_src = wp_get_attachment_image_url($img_id, 'large');
                                    if (!$img_src) continue;
                                    $is_eager_slide = (!$is_homepage && $query->current_post < 3 && $s_idx === 0);
                                ?>
                                    <div class="rprop-card-slide <?php echo $s_idx === 0 ? 'is-active' : ''; ?>" data-slide-index="<?php echo $s_idx; ?>">
                                        <a href="<?php echo esc_url($permalink); ?>" title="<?php echo esc_attr($title); ?>">
                                            <img src="<?php echo esc_url($img_src); ?>" alt="<?php echo esc_attr($title . ' - Foto ' . ($s_idx + 1)); ?>" loading="<?php echo $is_eager_slide ? 'eager' : 'lazy'; ?>" decoding="async">
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <div class="rprop-card-slide is-active">
                                    <a href="<?php echo esc_url($permalink); ?>">
                                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:#E2E8F0;color:#94A3B8;font-size:12px;font-weight:700;">NO IMAGE</div>
                                    </a>
                                </div>
                            <?php endif; ?>

                            <!-- Tombol Navigasi Slide Foto -->
                            <?php if ($total_slides > 1) : ?>
                                <button type="button" class="rprop-slide-nav rprop-slide-prev" aria-label="Foto Sebelumnya">&lt;</button>
                                <button type="button" class="rprop-slide-nav rprop-slide-next" aria-label="Foto Selanjutnya">&gt;</button>
                            <?php endif; ?>

                            <!-- OVERLAY SUB-BAR (Lokasi, Dots Slider, & Fasilitas Sejajar di Atas Foto) -->
                            <div class="rprop-card-subbar">
                                <div class="rprop-card-loc">
                                    <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                                    <span><?php echo esc_html($loc_label); ?></span>
                                </div>

                                <?php if ($total_slides > 1) : ?>
                                    <div class="rprop-slide-dots">
                                        <?php for ($d = 0; $d < $total_slides; $d++) : ?>
                                            <span class="rprop-slide-dot <?php echo $d === 0 ? 'is-active' : ''; ?>" data-dot-index="<?php echo $d; ?>"></span>
                                        <?php endfor; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="rprop-card-amenities">
                                    <?php if (!empty($pool)) : ?>
                                        <div class="rprop-amenity-box" title="Ada Kolam Renang">
                                            <!-- Icon Pool (Waves) -->
                                            <svg viewBox="0 0 24 24"><path d="M2 15c1.5 0 2.5 1 4 1s2.5-1 4-1 2.5 1 4 1 2.5-1 4-1 2.5 1 4 1v2c-1.5 0-2.5-1-4-1s-2.5 1-4 1-2.5-1-4-1-2.5 1-4 1-2.5-1-4-1v-2zm0-4c1.5 0 2.5 1 4 1s2.5-1 4-1 2.5 1 4 1 2.5-1 4-1 2.5 1 4 1v2c-1.5 0-2.5-1-4-1s-2.5 1-4 1-2.5-1-4-1-2.5 1-4 1-2.5-1-4-1v-2zm16-5c0 1.66-1.34 3-3 3s-3-1.34-3-3 1.34-3 3-3 3 1.34 3 3z"/></svg>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($parking)) : ?>
                                        <div class="rprop-amenity-box" title="Ada Area Parkir">
                                            <!-- Icon Parking Area (Car) -->
                                            <svg viewBox="0 0 24 24"><path d="M18.92 6.01C18.72 5.42 18.16 5 17.5 5h-11c-.66 0-1.21.42-1.42 1.01L3 12v8c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-1h12v1c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-8l-2.08-5.99zM6.85 7h10.29l1.04 3H5.81l1.04-3zM19 17H5v-4.66l.12-.34h13.77l.11.34V17z"/><circle cx="7.5" cy="14.5" r="1.5"/><circle cx="16.5" cy="14.5" r="1.5"/></svg>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                        </div>

                        <!-- 2. JUDUL PROPERTI (Maks 2 Baris Line-Clamp) -->
                        <div class="rprop-card-title-wrap">
                            <h3 class="rprop-card-title">
                                <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
                            </h3>
                        </div>

                        <!-- 4. SPESIFIKASI BAR (Beds, Baths, Land Size) -->
                        <div class="rprop-card-specs">
                            <!-- Beds -->
                            <div class="rprop-spec-col" title="Kamar Tidur">
                                <svg viewBox="0 0 24 24"><path d="M19 7h-8v8H3V5H1v15h2v-3h18v3h2v-9c0-2.21-1.79-4-4-4zm1 6h-7V9h6c.55 0 1 .45 1 1v3z"/><circle cx="7" cy="11" r="2"/></svg>
                                <span><?php echo esc_html($beds ? $beds : '-'); ?> Beds</span>
                            </div>

                            <!-- Baths -->
                            <div class="rprop-spec-col" title="Kamar Mandi">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="4" r="2"/><path d="M19 13v-2c0-1.1-.9-2-2-2H7c-1.1 0-2 .9-2 2v2c-1.1 0-2 .9-2 2v3c0 2.21 1.79 4 4 4h10c2.21 0 4-1.79 4-4v-3c0-1.1-.9-2-2-2zm0 5c0 1.1-.9 2-2 2H7c-1.1 0-2-.9-2-2v-3h14v3z"/></svg>
                                <span><?php echo esc_html($baths ? $baths : '-'); ?> Baths</span>
                            </div>

                            <!-- Land Size -->
                            <div class="rprop-spec-col" title="Luas Tanah">
                                <svg viewBox="0 0 24 24"><path d="M3 3v18h18V3H3zm16 16H5V5h14v14zm-4-7h-2V7h-2v5H9l3 4 3-4z"/></svg>
                                <span><?php echo esc_html($land_size ? $land_size : '-'); ?></span>
                            </div>
                        </div>

                        <!-- 5. BARIS HARGA & KONTAK AGEN (CTA WHATSAPP) -->
                        <div class="rprop-card-footer">
                            
                            <!-- Harga Properti (+ Interaksi Dropdown jika Multi-Harga) -->
                            <div class="rprop-price-container <?php echo $has_multiple_prices ? 'has-dropdown' : ''; ?>">
                                
                                <?php if ($has_multiple_prices) : ?>
                                    <button type="button" class="rprop-price-btn" aria-haspopup="true" aria-expanded="false" title="Pilihan harga lain tersedia">
                                        <span class="rprop-card-price-num"><?php echo esc_html($primary_price['amount']); ?></span>
                                        <small class="rprop-card-price-unit" <?php echo empty($primary_price['sub']) ? 'style="display:none;"' : ''; ?>><?php echo esc_html($primary_price['sub']); ?></small>
                                        <svg class="rprop-price-arrow" viewBox="0 0 10 6"><path d="M0 0.5L5 5.5L10 0.5H0Z"/></svg>
                                    </button>

                                    <!-- Menu Pilihan Multi-Harga -->
                                    <div class="rprop-price-menu" role="menu">
                                        <?php foreach ($pricing_options as $p_idx => $p_opt) : ?>
                                            <div class="rprop-price-item <?php echo $p_idx === 0 ? 'is-selected' : ''; ?>" 
                                                 data-amount="<?php echo esc_attr($p_opt['amount']); ?>" 
                                                 data-sub="<?php echo esc_attr($p_opt['sub']); ?>"
                                                 data-label="<?php echo esc_attr($p_opt['label']); ?>"
                                                 data-post-title="<?php echo esc_attr($title); ?>"
                                                 data-ref-code="<?php echo esc_attr($ref_code); ?>"
                                                 data-wa-base="<?php echo esc_attr($wa_clean ? 'https://wa.me/' . $wa_clean . '?text=' : ''); ?>">
                                                <strong><?php echo esc_html($p_opt['label']); ?>:</strong> <?php echo esc_html($p_opt['amount']); ?> <?php echo esc_html($p_opt['sub']); ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else : ?>
                                    <div class="rprop-price-btn" style="cursor: default;">
                                        <span class="rprop-card-price-num"><?php echo esc_html($primary_price['amount']); ?></span>
                                        <small class="rprop-card-price-unit" <?php echo empty($primary_price['sub']) ? 'style="display:none;"' : ''; ?>><?php echo esc_html($primary_price['sub']); ?></small>
                                    </div>
                                <?php endif; ?>

                            </div>

                            <!-- Tombol WhatsApp Kontak Agen -->
                            <a href="<?php echo esc_url($wa_url); ?>" target="_blank" rel="noopener" class="rprop-cta-btn" title="Hubungi Agen via WhatsApp" aria-label="Kontak Agen via WhatsApp">
                                <svg viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                            </a>

                        </div>

                    </article>
                <?php
                    endwhile;
                    wp_reset_postdata();
                else :
                ?>
                    <div class="rprop-empty-notice">
                        <p style="margin: 0; font-weight: 600;">Belum ada properti yang cocok dengan filter yang dipilih.</p>
                    </div>
                <?php endif; ?>
            </div>

            <?php
            // --- LOGIKA PAGINATION R PROPERTY (Maksimal 4 Angka + Navigasi >) ---
            $total_pages = intval($query->max_num_pages);
            if ($show_pagination && $total_pages > 1) :
                $current_page = max(1, $paged);
                $max_visible  = 4;

                if ($total_pages <= $max_visible) {
                    $start_page = 1;
                    $end_page   = $total_pages;
                } else {
                    if ($current_page <= 3) {
                        $start_page = 1;
                        $end_page   = 4;
                    } elseif ($current_page >= $total_pages - 1) {
                        $start_page = $total_pages - 3;
                        $end_page   = $total_pages;
                    } else {
                        $start_page = $current_page - 1;
                        $end_page   = $current_page + 2;
                        if ($end_page > $total_pages) {
                            $end_page = $total_pages;
                            $start_page = $end_page - 3;
                        }
                    }
                }

                $get_page_link = function($num) {
                    return esc_url(get_pagenum_link($num));
                };
            ?>
                <nav class="rprop-pagination" aria-label="Navigasi Halaman Katalog">
                    <!-- Tombol Navigasi Sebelumnya (<) -->
                    <?php if ($current_page > 1) : ?>
                        <a href="<?php echo $get_page_link($current_page - 1); ?>" class="rprop-page-nav rprop-page-prev" title="Halaman Sebelumnya" aria-label="Halaman Sebelumnya">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                        </a>
                    <?php endif; ?>

                    <!-- Tombol Halaman 1 jika bergeser jauh -->
                    <?php if ($start_page > 1) : ?>
                        <a href="<?php echo $get_page_link(1); ?>" class="rprop-page-btn <?php echo ($current_page === 1) ? 'is-current' : ''; ?>">1</a>
                        <?php if ($start_page > 2) : ?>
                            <span class="rprop-page-dots" aria-hidden="true">&hellip;</span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <!-- Nomor Halaman (Maksimal 4 nomor berturut-turut) -->
                    <?php for ($i = $start_page; $i <= $end_page; $i++) : ?>
                        <?php if ($start_page > 1 && $i === 1) continue; ?>
                        <a href="<?php echo $get_page_link($i); ?>" class="rprop-page-btn <?php echo ($i === $current_page) ? 'is-current' : ''; ?>" <?php echo ($i === $current_page) ? 'aria-current="page"' : ''; ?>>
                            <?php echo esc_html($i); ?>
                        </a>
                    <?php endfor; ?>

                    <!-- Titik-titik (...) jika masih ada halaman berikutnya -->
                    <?php if ($end_page < $total_pages) : ?>
                        <span class="rprop-page-dots" aria-hidden="true">&hellip;</span>
                    <?php endif; ?>

                    <!-- Tombol Navigasi Selanjutnya (>) -->
                    <?php if ($current_page < $total_pages) : ?>
                        <a href="<?php echo $get_page_link($current_page + 1); ?>" class="rprop-page-nav rprop-page-next" title="Halaman Selanjutnya" aria-label="Halaman Selanjutnya">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>

        <!-- JAVASCRIPT: SLIDER FOTO & INTERAKSI MULTI-HARGA -->
        <script>
        (function() {
            window.rpropInitCatalog = function(targetRoot) {
                var root = targetRoot || document.getElementById('<?php echo esc_js($uid); ?>');
                if (!root) return;

                // 1. Logika Slider Foto per Kartu
                var cards = root.querySelectorAll('.rprop-card');
                cards.forEach(function(card) {
                    var media = card.querySelector('.rprop-card-media');
                    if (!media) return;

                    var slides = media.querySelectorAll('.rprop-card-slide');
                    var dots   = media.querySelectorAll('.rprop-slide-dot');
                    var prev   = media.querySelector('.rprop-slide-prev');
                    var next   = media.querySelector('.rprop-slide-next');
                    var total  = slides.length;
                    var current = 0;

                    if (total <= 1) return;

                    function showSlide(index) {
                        if (index < 0) index = total - 1;
                        if (index >= total) index = 0;
                        current = index;

                        slides.forEach(function(s, idx) {
                            s.classList.toggle('is-active', idx === current);
                        });
                        dots.forEach(function(d, idx) {
                            d.classList.toggle('is-active', idx === current);
                        });
                    }

                    if (prev) {
                        prev.onclick = function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            showSlide(current - 1);
                        };
                    }

                    if (next) {
                        next.onclick = function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            showSlide(current + 1);
                        };
                    }

                    dots.forEach(function(dot) {
                        dot.onclick = function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            var idx = parseInt(this.getAttribute('data-dot-index'), 10);
                            showSlide(idx);
                        };
                    });

                    // Touch Swipe Mobile pada Foto
                    var startX = 0;
                    media.addEventListener('touchstart', function(e) {
                        startX = e.changedTouches[0].screenX;
                    }, { passive: true });

                    media.addEventListener('touchend', function(e) {
                        var endX = e.changedTouches[0].screenX;
                        if (startX - endX > 40) showSlide(current + 1);
                        if (endX - startX > 40) showSlide(current - 1);
                    }, { passive: true });
                });

                // 2. Logika Dropdown Pilihan Multi-Harga
                var priceContainers = root.querySelectorAll('.rprop-price-container.has-dropdown');
                priceContainers.forEach(function(pWrap) {
                    var btn   = pWrap.querySelector('.rprop-price-btn');
                    var items = pWrap.querySelectorAll('.rprop-price-item');
                    var num   = pWrap.querySelector('.rprop-card-price-num');
                    var unit  = pWrap.querySelector('.rprop-card-price-unit');
                    var ctaBtn = pWrap.closest('.rprop-card-footer') ? pWrap.closest('.rprop-card-footer').querySelector('.rprop-cta-btn') : null;

                    if (btn) {
                        btn.onclick = function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            var isOpen = pWrap.classList.contains('is-open');

                            priceContainers.forEach(function(other) {
                                if (other !== pWrap) other.classList.remove('is-open');
                            });

                            pWrap.classList.toggle('is-open', !isOpen);
                            btn.setAttribute('aria-expanded', !isOpen ? 'true' : 'false');
                        };
                    }

                    items.forEach(function(item) {
                        item.onclick = function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            var amount = item.getAttribute('data-amount');
                            var sub    = item.getAttribute('data-sub') || '';
                            var label  = item.getAttribute('data-label') || '';
                            var pTitle = item.getAttribute('data-post-title') || '';
                            var ref    = item.getAttribute('data-ref-code') || '';
                            var waBase = item.getAttribute('data-wa-base') || '';

                            if (num) num.textContent = amount;
                            if (unit) {
                                unit.textContent = sub;
                                unit.style.display = sub ? 'inline' : 'none';
                            }

                            items.forEach(function(it) { it.classList.remove('is-selected'); });
                            item.classList.add('is-selected');

                            if (ctaBtn && waBase) {
                                var subTxt = sub ? ' ' + sub : '';
                                var newMsg = encodeURIComponent('Hello R Property, I am interested in "' + pTitle + '" (Ref: ' + ref + ') for ' + label + ' (' + amount + subTxt + '). Can I get more details?');
                                ctaBtn.href = waBase + newMsg;
                            }

                            pWrap.classList.remove('is-open');
                            if (btn) btn.setAttribute('aria-expanded', 'false');
                        };
                    });
                });

                // 3. Logika Live Pagination Click (In-Page Fetch)
                var pageLinks = root.querySelectorAll('.rprop-pagination a');
                pageLinks.forEach(function(link) {
                    link.onclick = function(e) {
                        var targetUrl = link.getAttribute('href');
                        if (!targetUrl) return;
                        e.preventDefault();

                        root.classList.add('is-loading');
                        fetch(targetUrl)
                            .then(function(res) {
                                if (!res.ok) throw new Error('Network error');
                                return res.text();
                            })
                            .then(function(html) {
                                var parser = new DOMParser();
                                var doc = parser.parseFromString(html, 'text/html');
                                var newWrap = doc.querySelector('.rprop-catalog-wrap');
                                if (newWrap) {
                                    root.innerHTML = newWrap.innerHTML;
                                    window.rpropInitCatalog(root);
                                    if (window.history && window.history.pushState) {
                                        window.history.pushState({}, '', targetUrl);
                                    }
                                    var rRect = root.getBoundingClientRect();
                                    if (rRect.top < 0) {
                                        window.scrollTo({ top: window.scrollY + rRect.top - 120, behavior: 'smooth' });
                                    }
                                } else {
                                    window.location.href = targetUrl;
                                }
                            })
                            .catch(function(err) {
                                window.location.href = targetUrl;
                            })
                            .finally(function() {
                                root.classList.remove('is-loading');
                            });
                    };
                });
            };

            // Inisialisasi awal saat halaman pertama dimuat
            window.rpropInitCatalog();

            // Tutup dropdown jika klik di luar
            document.addEventListener('click', function(e) {
                var allOpen = document.querySelectorAll('.rprop-price-container.is-open');
                allOpen.forEach(function(pWrap) {
                    if (!pWrap.contains(e.target)) {
                        pWrap.classList.remove('is-open');
                        var btn = pWrap.querySelector('.rprop-price-btn');
                        if (btn) btn.setAttribute('aria-expanded', 'false');
                    }
                });
            });
        })();
        </script>
        <?php
        return ob_get_clean();
    }
}

/* ==========================================================================
   DAFTARKAN SHORTCODE UNTUK ELEMENTOR / WPCODE
   - [rprop_catalog] atau [rprop_grid]
   ========================================================================== */
add_shortcode('rprop_catalog', 'rprop_render_catalog');
add_shortcode('rprop_grid', 'rprop_render_catalog');

// Eksekusi jika dipanggil via WPCode Universal Snippet ([wpcode id="41922" ...])
// Menangkap parameter dari WPCode ($attributes, $atts, maupun variabel hasil ekstrak)
$passed_atts = array();

if (isset($attributes) && is_array($attributes)) {
    $passed_atts = array_merge($passed_atts, $attributes);
}
if (isset($atts) && is_array($atts)) {
    $passed_atts = array_merge($passed_atts, $atts);
}

foreach (array('txn', 'limit', 'location', 'type', 'status', 'pagination') as $param) {
    if (isset($$param) && !empty($$param)) {
        $passed_atts[$param] = $$param;
    }
}

echo rprop_render_catalog($passed_atts);


