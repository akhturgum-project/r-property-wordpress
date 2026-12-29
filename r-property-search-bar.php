<?php
/**
 * WPCode Snippet: R Property Search Bar
 * 
 * Shortcode: [rprop_search_bar] atau [rprop_search]
 * Deskripsi: UI Search Bar modern sesuai desain referensi dengan interaksi dropdown dinamis.
 *            - Buy Property: filter leasehold & freehold
 *            - Rent Property: filter monthly & yearly rental
 *            - Lokasi & Jenis Properti: diambil otomatis dari Taxonomy Dashboard
 *            - Warna Brand: Primary #008B94, Text/Accent #1E293B, Background Pill #F0F2F5, Card #FFFFFF
 *            - Font: Inter
 */

if (!defined('ABSPATH')) exit;

/* Helper: Bangun meta_query untuk filter Bedrooms */
if (!function_exists('rprop_build_bedrooms_meta_query')) {
    function rprop_build_bedrooms_meta_query($bed_val) {
        $bed = trim((string) $bed_val);
        if ($bed === '') return array();
        if ($bed === '4+' || $bed === '4plus') {
            return array(
                'key'     => '_rprop_bedrooms_num',
                'value'   => 4,
                'compare' => '>=',
                'type'    => 'NUMERIC',
            );
        }
        $n = intval($bed);
        if ($n <= 0) return array();
        return array(
            'key'     => '_rprop_bedrooms_num',
            'value'   => $n,
            'compare' => '=',
            'type'    => 'NUMERIC',
        );
    }
}

/* Helper: Bangun meta_query untuk filter Price Range sesuai txn_mode */
if (!function_exists('rprop_build_price_meta_query')) {
    function rprop_build_price_meta_query($range_key, $txn_mode = '') {
        $range_key = strtolower(trim((string) $range_key));
        if ($range_key === '') return array();

        $bounds = array(
            'under_10m' => array('compare' => '<',       'value' => 10000000),
            '10m_100m'  => array('compare' => 'BETWEEN', 'value' => array(10000000, 100000000)),
            '101m_500m' => array('compare' => 'BETWEEN', 'value' => array(101000000, 500000000)),
            '501m_1b'   => array('compare' => 'BETWEEN', 'value' => array(501000000, 1000000000)),
            '1b_10b'    => array('compare' => 'BETWEEN', 'value' => array(1000000000, 10000000000)),
            'above_10b' => array('compare' => '>',       'value' => 10000000000),
        );
        if (!isset($bounds[$range_key])) return array();

        $b   = $bounds[$range_key];
        $txn = strtolower(trim((string) $txn_mode));

        if ($txn === 'leasehold') {
            $keys = array('_rprop_leasehold_num');
        } elseif ($txn === 'freehold') {
            $keys = array('_rprop_price_num');
        } elseif (in_array($txn, array('buy', 'sale', 'for-sale', 'villas-for-sale', 'villa-for-sale'), true)) {
            $keys = array('_rprop_price_num', '_rprop_leasehold_num');
        } elseif (in_array($txn, array('monthly', 'monthly-rental'), true)) {
            $keys = array('_rprop_monthly_num');
        } elseif (in_array($txn, array('yearly', 'yearly-rental'), true)) {
            $keys = array('_rprop_yearly_num');
        } elseif (in_array($txn, array('rent', 'rental', 'rentals', 'longterm', 'long-term', 'longterm-rental', 'long-term-rental', 'longterm-rentals', 'long-term-rentals'), true)) {
            $keys = array('_rprop_monthly_num', '_rprop_yearly_num');
        } else {
            $keys = array('_rprop_price_num', '_rprop_leasehold_num', '_rprop_monthly_num', '_rprop_yearly_num');
        }

        if (count($keys) === 1) {
            return array(
                'key'     => $keys[0],
                'value'   => $b['value'],
                'compare' => $b['compare'],
                'type'    => 'NUMERIC',
            );
        }

        $or_group = array('relation' => 'OR');
        foreach ($keys as $k) {
            $or_group[] = array(
                'key'     => $k,
                'value'   => $b['value'],
                'compare' => $b['compare'],
                'type'    => 'NUMERIC',
            );
        }
        return $or_group;
    }
}

/* ==========================================================================
   1. QUERY FILTER HOOK (WordPress pre_get_posts)
   Memastikan saat form di-submit, listing terfilter akurat di halaman arsip/search
   ========================================================================== */
if (!function_exists('rprop_search_filter_query')) {
    function rprop_search_filter_query($query) {
        if (!is_admin() && $query->is_main_query() && (isset($_GET['post_type']) && $_GET['post_type'] === 'property' || isset($_GET['rprop_search']))) {
            
            $tax_query = array('relation' => 'AND');

            // 1. Tipe Transaksi: Buy (sale/freehold/leasehold), Rent (rent/monthly/yearly), atau spesifik child
            if (!empty($_GET['txn_mode'])) {
                $txn_mode = strtolower(sanitize_text_field($_GET['txn_mode']));
                if ($txn_mode === 'buy' || $txn_mode === 'sale') {
                    $tax_query[] = array(
                        'taxonomy' => 'transaction_type',
                        'field'    => 'slug',
                        'terms'    => array('leasehold', 'freehold', 'buy', 'sale', 'for-sale'),
                        'operator' => 'IN',
                    );
                } elseif ($txn_mode === 'rent') {
                    $tax_query[] = array(
                        'taxonomy' => 'transaction_type',
                        'field'    => 'slug',
                        'terms'    => array('monthly-rental', 'yearly-rental', 'rent', 'rental', 'rentals', 'longterm-rental', 'long-term-rental', 'longterm-rentals', 'long-term-rentals'),
                        'operator' => 'IN',
                    );
                } elseif ($txn_mode === 'leasehold') {
                    $tax_query[] = array(
                        'taxonomy' => 'transaction_type',
                        'field'    => 'slug',
                        'terms'    => array('leasehold'),
                    );
                } elseif ($txn_mode === 'freehold') {
                    $tax_query[] = array(
                        'taxonomy' => 'transaction_type',
                        'field'    => 'slug',
                        'terms'    => array('freehold'),
                    );
                } elseif (in_array($txn_mode, array('monthly', 'monthly-rental'))) {
                    $tax_query[] = array(
                        'taxonomy' => 'transaction_type',
                        'field'    => 'slug',
                        'terms'    => array('monthly-rental', 'monthly'),
                        'operator' => 'IN',
                    );
                } elseif (in_array($txn_mode, array('yearly', 'yearly-rental'))) {
                    $tax_query[] = array(
                        'taxonomy' => 'transaction_type',
                        'field'    => 'slug',
                        'terms'    => array('yearly-rental', 'yearly'),
                        'operator' => 'IN',
                    );
                }
            }

            // 2. Lokasi (Taxonomy: location)
            if (!empty($_GET['location'])) {
                $loc = sanitize_text_field($_GET['location']);
                $tax_query[] = array(
                    'taxonomy' => 'location',
                    'field'    => 'slug',
                    'terms'    => array($loc),
                );
            }

            // 3. Jenis Properti (Taxonomy: property_type)
            if (!empty($_GET['property_type'])) {
                $type = sanitize_text_field($_GET['property_type']);
                $tax_query[] = array(
                    'taxonomy' => 'property_type',
                    'field'    => 'slug',
                    'terms'    => array($type),
                );
            }

            // 4. Features & Amenities (Taxonomy: property_feature)
            if (!empty($_GET['feature'])) {
                $feat = sanitize_text_field($_GET['feature']);
                $tax_query[] = array(
                    'taxonomy' => 'property_feature',
                    'field'    => 'slug',
                    'terms'    => array($feat),
                );
            }

            if (count($tax_query) > 1) {
                $query->set('tax_query', $tax_query);
            }

            // 5. Meta Query: Bedrooms & Price Range
            $meta_query = array('relation' => 'AND');
            if (!empty($_GET['bedrooms'])) {
                $bq = rprop_build_bedrooms_meta_query(sanitize_text_field($_GET['bedrooms']));
                if (!empty($bq)) $meta_query[] = $bq;
            }
            if (!empty($_GET['price_range'])) {
                $txn_q = !empty($_GET['txn_mode']) ? sanitize_text_field($_GET['txn_mode']) : '';
                $pq = rprop_build_price_meta_query(sanitize_text_field($_GET['price_range']), $txn_q);
                if (!empty($pq)) $meta_query[] = $pq;
            }
            if (count($meta_query) > 1) {
                $query->set('meta_query', $meta_query);
            }

            $query->set('post_type', 'property');
        }
    }
    add_action('pre_get_posts', 'rprop_search_filter_query');
}

/* ==========================================================================
   1b. FRONTEND SEARCH: DUKUNG PENCARIAN REF CODE (_rprop_ref_code)
   ========================================================================== */
if (!function_exists('rprop_is_frontend_property_search')) {
    function rprop_is_frontend_property_search($query) {
        if (is_admin() || !($query instanceof WP_Query) || !$query->is_search()) {
            return false;
        }
        if (trim((string) $query->get('s')) === '') {
            return false;
        }
        $post_type = $query->get('post_type');
        if (is_array($post_type)) {
            return in_array('property', $post_type, true);
        }
        return $post_type === 'property';
    }
}

if (!function_exists('rprop_frontend_search_join')) {
    function rprop_frontend_search_join($join, $query) {
        if (!rprop_is_frontend_property_search($query)) {
            return $join;
        }
        global $wpdb;
        if (strpos($join, 'rprop_front_ref_meta') === false) {
            $join .= " LEFT JOIN {$wpdb->postmeta} AS rprop_front_ref_meta ON ({$wpdb->posts}.ID = rprop_front_ref_meta.post_id AND rprop_front_ref_meta.meta_key = '_rprop_ref_code')";
        }
        return $join;
    }
    add_filter('posts_join', 'rprop_frontend_search_join', 10, 2);
}

if (!function_exists('rprop_frontend_search_clause')) {
    function rprop_frontend_search_clause($search, $query) {
        if (!rprop_is_frontend_property_search($query) || empty($search)) {
            return $search;
        }
        $term = trim((string) $query->get('s'));
        if ($term === '') {
            return $search;
        }
        global $wpdb;
        $like    = '%' . $wpdb->esc_like($term) . '%';
        $meta_or = $wpdb->prepare('(rprop_front_ref_meta.meta_value LIKE %s)', $like);

        $pw_clause = '';
        if (preg_match('/(\s+AND\s+\([^)]*post_password[^)]*\))\s*$/i', $search, $m)) {
            $pw_clause = $m[1];
            $search    = substr($search, 0, -strlen($m[0]));
        }

        if (preg_match('/^\s*AND\s*\(/i', $search)) {
            $search = preg_replace('/^\s*AND\s*\(/i', ' AND (' . $meta_or . ' OR (', $search, 1) . ')' . $pw_clause;
        } else {
            $search .= $pw_clause;
        }

        return $search;
    }
    add_filter('posts_search', 'rprop_frontend_search_clause', 10, 2);
}

if (!function_exists('rprop_frontend_search_distinct')) {
    function rprop_frontend_search_distinct($distinct, $query) {
        if (!rprop_is_frontend_property_search($query)) {
            return $distinct;
        }
        return 'DISTINCT';
    }
    add_filter('posts_distinct', 'rprop_frontend_search_distinct', 10, 2);
}

/* ==========================================================================
   2. SHORTCODE RENDERER
   ========================================================================== */
if (!function_exists('rprop_render_search_bar')) {
    function rprop_render_search_bar($atts = array()) {
        $atts = shortcode_atts(array(
            'action_url' => '', // Default submit ke homepage dengan query parameter
            'txn'        => '', // 'rent' atau 'buy'/'sale' (Mode In-Page Search)
        ), $atts, 'rprop_search_bar');

        $txn_param  = !empty($atts['txn']) ? strtolower(trim($atts['txn'])) : '';
        $is_inpage  = !empty($txn_param);
        $locked_txn = '';
        $txn_ui_mode = 'buy'; // Mode visual button (buy vs rent)

        if ($is_inpage) {
            if ($txn_param === 'leasehold') {
                $locked_txn  = 'leasehold';
                $txn_ui_mode = 'buy';
            } elseif ($txn_param === 'freehold') {
                $locked_txn  = 'freehold';
                $txn_ui_mode = 'buy';
            } elseif (in_array($txn_param, array('monthly', 'monthly-rental'))) {
                $locked_txn  = 'monthly-rental';
                $txn_ui_mode = 'rent';
            } elseif (in_array($txn_param, array('yearly', 'yearly-rental'))) {
                $locked_txn  = 'yearly-rental';
                $txn_ui_mode = 'rent';
            } elseif (in_array($txn_param, array('rent', 'rental', 'rentals', 'longterm', 'long-term', 'longterm-rental', 'long-term-rental', 'longterm-rentals', 'long-term-rentals'))) {
                $locked_txn  = 'rent';
                $txn_ui_mode = 'rent';
            } else {
                $locked_txn  = 'buy';
                $txn_ui_mode = 'buy';
            }
        }

        // Action URL: jika homepage gunakan home_url('/'), jika in-page biarkan kosong agar submit ke URL saat ini
        $action = '';
        if (!empty($atts['action_url'])) {
            $action = esc_url($atts['action_url']);
        } elseif (!$is_inpage) {
            $action = esc_url(home_url('/'));
        }

        // Nilai aktif dari URL jika user sedang melihat hasil filter
        $current_s = '';
        if (!empty($_GET['rprop_q'])) {
            $current_s = sanitize_text_field($_GET['rprop_q']);
        } elseif (!empty($_GET['s'])) {
            $current_s = sanitize_text_field($_GET['s']);
        }

        $current_txn   = $is_inpage ? $locked_txn : (isset($_GET['txn_mode']) && in_array($_GET['txn_mode'], array('buy', 'rent')) ? sanitize_text_field($_GET['txn_mode']) : 'buy');
        $current_loc   = isset($_GET['location']) ? sanitize_text_field($_GET['location']) : '';
        $current_type  = isset($_GET['property_type']) ? sanitize_text_field($_GET['property_type']) : '';
        $current_price = isset($_GET['price_range']) ? sanitize_text_field($_GET['price_range']) : '';
        $current_beds  = isset($_GET['bedrooms']) ? sanitize_text_field($_GET['bedrooms']) : '';
        $current_feat  = isset($_GET['feature']) ? sanitize_text_field($_GET['feature']) : '';

        // Placeholder keyword & visual label sesuai konteks halaman
        $placeholder = 'SEARCH BY LOCATION, TYPES, REF CODE, AND ANYTHING RELATED';
        $txn_label   = 'BUY PROPERTY';

        if ($is_inpage) {
            if ($locked_txn === 'leasehold') {
                $placeholder = 'SEARCH LEASEHOLD VILLAS BY LOCATION, TYPES, REF CODE, OR KEYWORD';
                $txn_label   = 'BUY LEASEHOLD';
            } elseif ($locked_txn === 'freehold') {
                $placeholder = 'SEARCH FREEHOLD VILLAS BY LOCATION, TYPES, REF CODE, OR KEYWORD';
                $txn_label   = 'BUY FREEHOLD';
            } elseif ($locked_txn === 'monthly-rental') {
                $placeholder = 'SEARCH MONTHLY RENTALS BY LOCATION, TYPES, REF CODE, OR KEYWORD';
                $txn_label   = 'MONTHLY RENT';
            } elseif ($locked_txn === 'yearly-rental') {
                $placeholder = 'SEARCH YEARLY RENTALS BY LOCATION, TYPES, REF CODE, OR KEYWORD';
                $txn_label   = 'YEARLY RENT';
            } elseif ($txn_ui_mode === 'rent') {
                $placeholder = 'SEARCH LONGTERM RENTALS BY LOCATION, TYPES, REF CODE, OR KEYWORD';
                $txn_label   = 'RENT PROPERTY';
            } else {
                $placeholder = 'SEARCH VILLAS FOR SALE BY LOCATION, TYPES, REF CODE, OR KEYWORD';
                $txn_label   = 'BUY PROPERTY';
            }
        } else {
            $txn_label = ($current_txn === 'rent') ? 'RENT PROPERTY' : 'BUY PROPERTY';
        }
        $loc_label  = 'LOCATIONS';
        $type_label = 'PROPERTY TYPES';

        // 1. Ambil Data Lokasi dari Taxonomy 'location' di WP Dashboard
        $locations = array();
        if (taxonomy_exists('location')) {
            $terms = get_terms(array(
                'taxonomy'   => 'location',
                'hide_empty' => false,
                'orderby'    => 'name',
                'order'      => 'ASC',
            ));
            if (!empty($terms) && !is_wp_error($terms)) {
                $locations = $terms;
            }
        }

        // Fallback lokasi jika data belum sempat diinput di dashboard
        if (empty($locations)) {
            $fallback_locs = array('Sanur', 'Seminyak', 'Canggu', 'Ubud', 'Pererenan', 'Uluwatu', 'Denpasar');
            foreach ($fallback_locs as $floc) {
                $locations[] = (object) array(
                    'slug' => sanitize_title($floc),
                    'name' => $floc,
                );
            }
        }

        // Tentukan label lokasi aktif
        if (!empty($current_loc)) {
            foreach ($locations as $l) {
                if ($l->slug === $current_loc) {
                    $loc_label = strtoupper($l->name);
                    break;
                }
            }
        }

        // 2. Ambil Data Jenis Properti dari Taxonomy 'property_type' di WP Dashboard
        $types = array();
        if (taxonomy_exists('property_type')) {
            $terms_type = get_terms(array(
                'taxonomy'   => 'property_type',
                'hide_empty' => false,
                'orderby'    => 'name',
                'order'      => 'ASC',
            ));
            if (!empty($terms_type) && !is_wp_error($terms_type)) {
                $types = $terms_type;
            }
        }

        // Fallback jenis properti jika data belum sempat diinput di dashboard
        if (empty($types)) {
            $fallback_types = array('Villa', 'House', 'Apartment', 'Office Space', 'Land');
            foreach ($fallback_types as $ftype) {
                $types[] = (object) array(
                    'slug' => sanitize_title($ftype),
                    'name' => $ftype,
                );
            }
        }

        // Tentukan label jenis properti aktif
        if (!empty($current_type)) {
            foreach ($types as $t) {
                if ($t->slug === $current_type) {
                    $type_label = strtoupper($t->name);
                    break;
                }
            }
        }

        // 3. Price Range Options
        $price_options = array(
            'under_10m' => 'UNDER IDR 10M',
            '10m_100m'  => 'IDR 10M – 100M',
            '101m_500m' => 'IDR 101M – 500M',
            '501m_1b'   => 'IDR 501M – 1B',
            '1b_10b'    => 'IDR 1B – 10B',
            'above_10b' => 'ABOVE IDR 10B',
        );
        $price_label = isset($price_options[$current_price]) ? $price_options[$current_price] : 'PRICE RANGE';

        // 4. Bedrooms Options
        $bed_options = array(
            '1'  => '1 BEDROOM',
            '2'  => '2 BEDROOMS',
            '3'  => '3 BEDROOMS',
            '4+' => '4+ BEDROOMS',
        );
        $beds_label = isset($bed_options[$current_beds]) ? $bed_options[$current_beds] : 'BEDROOMS';

        // 5. Features & Amenities dari Taxonomy 'property_feature'
        $features_list = array();
        if (taxonomy_exists('property_feature')) {
            $feat_terms = get_terms(array(
                'taxonomy'   => 'property_feature',
                'hide_empty' => false,
                'orderby'    => 'name',
                'order'      => 'ASC',
            ));
            if (!empty($feat_terms) && !is_wp_error($feat_terms)) {
                $features_list = $feat_terms;
            }
        }
        $feat_label = 'FEATURES';
        if (!empty($current_feat)) {
            foreach ($features_list as $f_item) {
                if ($f_item->slug === $current_feat) {
                    $feat_label = strtoupper($f_item->name);
                    break;
                }
            }
        }

        $adv_active_count = (!empty($current_price) ? 1 : 0) + (!empty($current_beds) ? 1 : 0) + (!empty($current_feat) ? 1 : 0);
        $adv_is_open      = $adv_active_count > 0;

        $uid = 'rprop-search-' . wp_rand(1000, 9999);

        ob_start();
        ?>
        <style>
            /* ==========================================================
               SCOPED STYLES: R PROPERTY SEARCH BAR
               Palet Warna:
               - Primary:    #008B94 (Teal)
               - Accent/Text: #1E293B (Dark Navy)
               - Pill/Bg:    #F0F2F5 (Soft Grey)
               - Surface:    #FFFFFF (White Card)
               - Border:     #E2E8F0 (Subtle Border)
               ========================================================== */
            
            /* Reset Underline Tema WP */
            #<?php echo esc_attr($uid); ?> *, #<?php echo esc_attr($uid); ?> *:hover, #<?php echo esc_attr($uid); ?> *:focus { text-decoration: none !important; }

            #<?php echo esc_attr($uid); ?>.rprop-search-wrapper { position: relative; z-index: 95; width: 100%; max-width: 1020px; margin: 0 auto; box-sizing: border-box; font-family: 'Inter', sans-serif; }
            #<?php echo esc_attr($uid); ?> .rprop-search-card { position: relative; z-index: 95; background: #FFF; border-radius: 20px; padding: 18px 20px; box-shadow: 0 12px 35px rgba(0,0,0,0.08); border: 1px solid #E2E8F0; display: flex; flex-direction: column; gap: 14px; box-sizing: border-box; }

            /* Baris 1: Search & Tipe Transaksi */
            #<?php echo esc_attr($uid); ?> .rprop-top-row { display: flex; align-items: center; background: #FFF; border: 1.5px solid #E2E8F0; border-radius: 12px; height: 54px; box-sizing: border-box; position: relative; }
            #<?php echo esc_attr($uid); ?> .rprop-top-row:focus-within { border-color: #008B94; }
            #<?php echo esc_attr($uid); ?> .rprop-txn-dropdown { position: relative; height: 100%; flex-shrink: 0; }
            #<?php echo esc_attr($uid); ?> .rprop-txn-btn { height: 100%; display: flex; align-items: center; gap: 8px; padding: 0 18px; background: transparent; border: none; cursor: pointer; text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; }
            #<?php echo esc_attr($uid); ?> .rprop-txn-btn .rprop-btn-text { font-size: 13px; font-weight: 700; color: #1E293B; transition: font-size 0.2s ease, color 0.2s ease; }
            #<?php echo esc_attr($uid); ?> .rprop-txn-btn:hover .rprop-btn-text { color: #008B94; font-size: 13.4px; }
            #<?php echo esc_attr($uid); ?> .rprop-arrow-icon { width: 9px; height: 6px; fill: #64748B; transition: transform 0.2s ease, fill 0.2s ease; }
            #<?php echo esc_attr($uid); ?> .rprop-txn-btn:hover .rprop-arrow-icon, #<?php echo esc_attr($uid); ?> .rprop-filter-btn:hover .rprop-arrow-icon { fill: #008B94; }
            #<?php echo esc_attr($uid); ?> .rprop-dropdown.is-open .rprop-arrow-icon { transform: rotate(180deg); fill: #008B94; }
            #<?php echo esc_attr($uid); ?> .rprop-v-divider { width: 1px; height: 30px; background: #E2E8F0; flex-shrink: 0; }
            #<?php echo esc_attr($uid); ?> .rprop-input-wrap { display: flex; align-items: center; flex: 1; height: 100%; padding: 0 16px; gap: 12px; min-width: 0; }
            #<?php echo esc_attr($uid); ?> .rprop-search-lens-icon { width: 20px; height: 20px; stroke: #94A3B8; flex-shrink: 0; }
            #<?php echo esc_attr($uid); ?> .rprop-top-row:focus-within .rprop-search-lens-icon { stroke: #008B94; }
            #<?php echo esc_attr($uid); ?> .rprop-keyword-input { width: 100%; height: 100%; border: none; background: transparent; font-family: inherit; font-size: 13px; font-weight: 600; color: #1E293B; outline: none; }
            #<?php echo esc_attr($uid); ?> .rprop-keyword-input::placeholder { color: #94A3B8; font-size: 12px; font-weight: 600; letter-spacing: 0.04em; text-transform: uppercase; }

            /* Baris 2: Filter Pills, More Filters & Search CTA */
            #<?php echo esc_attr($uid); ?> .rprop-bottom-row { display: grid; grid-template-columns: 1fr 1fr auto 160px; gap: 12px; align-items: center; }
            #<?php echo esc_attr($uid); ?> .rprop-filter-dropdown { position: relative; width: 100%; }
            #<?php echo esc_attr($uid); ?> .rprop-filter-btn { width: 100%; height: 48px; display: flex; align-items: center; justify-content: space-between; padding: 0 18px; background: #F0F2F5; border: 1px solid transparent; border-radius: 12px; cursor: pointer; text-transform: uppercase; letter-spacing: 0.04em; box-sizing: border-box; transition: background 0.2s ease; }
            #<?php echo esc_attr($uid); ?> .rprop-filter-btn:hover { background: #E8ECEF; }
            #<?php echo esc_attr($uid); ?> .rprop-filter-btn .rprop-btn-text { font-size: 13px; font-weight: 700; color: #1E293B; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; transition: font-size 0.2s ease, color 0.2s ease; }
            #<?php echo esc_attr($uid); ?> .rprop-filter-btn:hover .rprop-btn-text { color: #008B94; font-size: 13.4px; }
            #<?php echo esc_attr($uid); ?> .rprop-filter-dropdown.is-open .rprop-filter-btn { background: #FFF; border-color: #008B94; }

            /* Tombol Toggle Advance Filters */
            #<?php echo esc_attr($uid); ?> .rprop-adv-toggle { height: 48px; padding: 0 16px; background: #F0F2F5; border: 1px solid transparent; border-radius: 12px; color: #1E293B; font-family: inherit; font-size: 12.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; display: inline-flex; align-items: center; justify-content: center; gap: 7px; cursor: pointer; white-space: nowrap; transition: all 0.2s ease; }
            #<?php echo esc_attr($uid); ?> .rprop-adv-toggle:hover { background: #E8ECEF; color: #008B94; }
            #<?php echo esc_attr($uid); ?> .rprop-adv-toggle.is-active { background: #E6F6F7; border-color: #008B94; color: #008B94; }
            #<?php echo esc_attr($uid); ?> .rprop-adv-toggle svg { width: 15px; height: 15px; stroke: currentColor; fill: none; flex-shrink: 0; }
            #<?php echo esc_attr($uid); ?> .rprop-adv-badge { background: #008B94; color: #FFF; font-size: 10.5px; font-weight: 800; padding: 1px 6px; border-radius: 999px; line-height: 1.3; }

            /* Baris 3: Panel Advance Filters (Price Range, Bedrooms, Features) dengan Transisi Smooth */
            #<?php echo esc_attr($uid); ?> .rprop-adv-row {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 12px;
                max-height: 0;
                opacity: 0;
                overflow: hidden;
                margin-top: -14px;
                padding-top: 0;
                transform: translateY(-6px);
                pointer-events: none;
                transition: max-height 0.32s cubic-bezier(0.16, 1, 0.3, 1),
                            opacity 0.25s ease,
                            transform 0.28s cubic-bezier(0.16, 1, 0.3, 1),
                            margin-top 0.32s cubic-bezier(0.16, 1, 0.3, 1),
                            padding-top 0.32s ease;
            }
            #<?php echo esc_attr($uid); ?> .rprop-adv-row.is-open {
                max-height: 220px;
                opacity: 1;
                margin-top: 0;
                padding-top: 2px;
                transform: translateY(0);
                pointer-events: auto;
                overflow: visible;
            }
            #<?php echo esc_attr($uid); ?> .rprop-submit-btn { width: 100%; height: 48px; background: #008B94; color: #FFF; border: none; border-radius: 12px; font-family: inherit; text-transform: uppercase; letter-spacing: 0.08em; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0,139,148,0.2); transition: background 0.2s ease; }
            #<?php echo esc_attr($uid); ?> .rprop-submit-btn span { font-size: 14px; font-weight: 800; transition: font-size 0.2s ease; }
            #<?php echo esc_attr($uid); ?> .rprop-submit-btn:hover { background: #007981; }
            #<?php echo esc_attr($uid); ?> .rprop-submit-btn:hover span { font-size: 14.4px; }

            /* Dropdown Menus */
            #<?php echo esc_attr($uid); ?> .rprop-menu { position: absolute; top: calc(100% + 8px); left: 0; width: 100%; min-width: 220px; background: #FFF; border-radius: 14px; box-shadow: 0 15px 35px rgba(0,0,0,0.12); border: 1px solid #E2E8F0; padding: 6px 0; z-index: 1000; max-height: 280px; overflow-y: auto; display: none; }
            #<?php echo esc_attr($uid); ?> .rprop-dropdown.is-open .rprop-menu { display: block; }
            #<?php echo esc_attr($uid); ?> .rprop-menu::-webkit-scrollbar { width: 5px; }
            #<?php echo esc_attr($uid); ?> .rprop-menu::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 4px; }
            #<?php echo esc_attr($uid); ?> .rprop-item { padding: 12px 20px; font-size: 13px; font-weight: 700; color: #1E293B; text-transform: uppercase; letter-spacing: 0.03em; cursor: pointer; border-bottom: 1px solid #F1F5F9; display: flex; align-items: center; justify-content: space-between; transition: font-size 0.15s ease, background 0.15s ease, color 0.15s ease; }
            #<?php echo esc_attr($uid); ?> .rprop-item:last-child { border-bottom: none; }
            #<?php echo esc_attr($uid); ?> .rprop-item:hover { background: #F8FAFC; color: #008B94; font-size: 13.4px; }
            #<?php echo esc_attr($uid); ?> .rprop-item.is-selected { color: #008B94; background: #F0FDF4; }
            #<?php echo esc_attr($uid); ?> .rprop-item.is-selected::after { content: "✓"; font-weight: 900; font-size: 12px; color: #008B94; }

            /* Responsive */
            @media (max-width: 1024px) {
                #<?php echo esc_attr($uid); ?> .rprop-bottom-row { grid-template-columns: 1fr 1fr auto 140px; gap: 10px; }
            }
            @media (max-width: 767px) {
                #<?php echo esc_attr($uid); ?> .rprop-search-card { padding: 14px; border-radius: 16px; gap: 10px; }
                #<?php echo esc_attr($uid); ?> .rprop-top-row { height: 48px; }
                #<?php echo esc_attr($uid); ?> .rprop-txn-btn { padding: 0 10px; gap: 6px; }
                #<?php echo esc_attr($uid); ?> .rprop-txn-btn .rprop-btn-text { font-size: 10.5px; font-weight: 600; }
                #<?php echo esc_attr($uid); ?> .rprop-txn-btn:hover .rprop-btn-text { font-size: 10.9px; }
                #<?php echo esc_attr($uid); ?> .rprop-arrow-icon { width: 8px; height: 5px; }
                #<?php echo esc_attr($uid); ?> .rprop-input-wrap { padding: 0 10px; gap: 7px; }
                #<?php echo esc_attr($uid); ?> .rprop-search-lens-icon { width: 15px; height: 15px; }
                #<?php echo esc_attr($uid); ?> .rprop-keyword-input { font-size: 11px; font-weight: 500; }
                #<?php echo esc_attr($uid); ?> .rprop-keyword-input::placeholder { font-size: 10px; font-weight: 500; letter-spacing: 0.02em; }
                #<?php echo esc_attr($uid); ?> .rprop-bottom-row { grid-template-columns: repeat(10, minmax(0, 1fr)); gap: 8px; }
                #<?php echo esc_attr($uid); ?> .rprop-bottom-row .rprop-filter-dropdown { grid-column: span 5; }
                #<?php echo esc_attr($uid); ?> .rprop-filter-btn { height: 42px; padding: 0 10px; border-radius: 10px; }
                #<?php echo esc_attr($uid); ?> .rprop-filter-btn .rprop-btn-text { font-size: 10.5px; font-weight: 600; }
                #<?php echo esc_attr($uid); ?> .rprop-filter-btn:hover .rprop-btn-text { font-size: 10.9px; }
                #<?php echo esc_attr($uid); ?> .rprop-adv-toggle { grid-column: span 2; height: 44px; padding: 0; border-radius: 10px; gap: 4px; }
                #<?php echo esc_attr($uid); ?> .rprop-adv-toggle > span:not(.rprop-adv-badge) { display: none; }
                #<?php echo esc_attr($uid); ?> .rprop-adv-toggle svg { width: 17px; height: 17px; }
                #<?php echo esc_attr($uid); ?> .rprop-adv-row { grid-template-columns: 1fr; gap: 8px; margin-top: -10px; }
                #<?php echo esc_attr($uid); ?> .rprop-adv-row.is-open { max-height: 240px; margin-top: 0; }
                #<?php echo esc_attr($uid); ?> .rprop-submit-btn { grid-column: span 8; height: 44px; border-radius: 10px; margin-top: 0; }
                #<?php echo esc_attr($uid); ?> .rprop-submit-btn span { font-size: 12.5px; font-weight: 700; }
                #<?php echo esc_attr($uid); ?> .rprop-submit-btn:hover span { font-size: 12.9px; }
                #<?php echo esc_attr($uid); ?> .rprop-item { padding: 9px 12px; font-size: 10.5px; font-weight: 600; }
                #<?php echo esc_attr($uid); ?> .rprop-item:hover { font-size: 10.9px; }
            }
        </style>

        <div class="rprop-search-wrapper" id="<?php echo esc_attr($uid); ?>">
            <form method="get" action="<?php echo esc_url($action); ?>" class="rprop-search-card" <?php echo $is_inpage ? 'data-inpage="1" data-locked-txn="' . esc_attr($locked_txn) . '"' : ''; ?>>
                
                <?php if (!$is_inpage) : ?>
                    <!-- Hidden Query Fields untuk Homepage -> WordPress / Elementor Search Results Template -->
                    <input type="hidden" name="post_type" value="property">
                    <input type="hidden" name="rprop_search" value="1">
                <?php endif; ?>

                <input type="hidden" name="txn_mode" id="<?php echo esc_attr($uid); ?>-txn" value="<?php echo esc_attr($current_txn); ?>">
                <input type="hidden" name="location" id="<?php echo esc_attr($uid); ?>-loc" value="<?php echo esc_attr($current_loc); ?>">
                <input type="hidden" name="property_type" id="<?php echo esc_attr($uid); ?>-type" value="<?php echo esc_attr($current_type); ?>">
                <input type="hidden" name="price_range" id="<?php echo esc_attr($uid); ?>-price" value="<?php echo esc_attr($current_price); ?>">
                <input type="hidden" name="bedrooms" id="<?php echo esc_attr($uid); ?>-beds" value="<?php echo esc_attr($current_beds); ?>">
                <input type="hidden" name="feature" id="<?php echo esc_attr($uid); ?>-feat" value="<?php echo esc_attr($current_feat); ?>">

                <!-- ================= BARIS 1: TOP ROW ================= -->
                <div class="rprop-top-row">
                    
                    <?php if (!$is_inpage) : ?>
                        <!-- Dropdown Toggle Transaksi (BUY PROPERTY / RENT PROPERTY) HANYA DI HOMEPAGE -->
                        <div class="rprop-dropdown rprop-txn-dropdown" id="<?php echo esc_attr($uid); ?>-txn-wrap">
                            <button type="button" class="rprop-txn-btn" aria-haspopup="true" aria-expanded="false">
                                <span class="rprop-btn-text" id="<?php echo esc_attr($uid); ?>-txn-label"><?php echo esc_html($txn_label); ?></span>
                                <svg class="rprop-arrow-icon" viewBox="0 0 10 6">
                                    <path d="M0 0.5L5 5.5L10 0.5H0Z"/>
                                </svg>
                            </button>
                            
                            <div class="rprop-menu">
                                <div class="rprop-item <?php echo ($current_txn === 'buy') ? 'is-selected' : ''; ?>" data-value="buy" data-label="BUY PROPERTY">
                                    BUY PROPERTY
                                </div>
                                <div class="rprop-item <?php echo ($current_txn === 'rent') ? 'is-selected' : ''; ?>" data-value="rent" data-label="RENT PROPERTY">
                                    RENT PROPERTY
                                </div>
                            </div>
                        </div>

                        <!-- Divider Garis Vertikal -->
                        <div class="rprop-v-divider"></div>
                    <?php endif; ?>

                    <!-- Input Keyword Pencarian (Menggunakan rprop_q untuk in-page live search agar tidak bentrok dengan main query) -->
                    <div class="rprop-input-wrap">
                        <svg class="rprop-search-lens-icon" viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" name="<?php echo $is_inpage ? 'rprop_q' : 's'; ?>" class="rprop-keyword-input" placeholder="<?php echo esc_attr($placeholder); ?>" value="<?php echo esc_attr($current_s); ?>" autocomplete="off">
                    </div>

                </div>

                <!-- ================= BARIS 2: BOTTOM ROW ================= -->
                <div class="rprop-bottom-row">
                    
                    <!-- 1. Dropdown Lokasi (Dinamis dari Taxonomy 'location') -->
                    <div class="rprop-dropdown rprop-filter-dropdown" id="<?php echo esc_attr($uid); ?>-loc-wrap">
                        <button type="button" class="rprop-filter-btn" aria-haspopup="true" aria-expanded="false">
                            <span class="rprop-btn-text" id="<?php echo esc_attr($uid); ?>-loc-label"><?php echo esc_html($loc_label); ?></span>
                            <svg class="rprop-arrow-icon" viewBox="0 0 10 6">
                                <path d="M0 0.5L5 5.5L10 0.5H0Z"/>
                            </svg>
                        </button>
                        
                        <div class="rprop-menu">
                            <div class="rprop-item <?php echo empty($current_loc) ? 'is-selected' : ''; ?>" data-value="" data-label="LOCATIONS">
                                ALL LOCATIONS
                            </div>
                            <?php foreach ($locations as $loc_item) : ?>
                                <div class="rprop-item <?php echo ($current_loc === $loc_item->slug) ? 'is-selected' : ''; ?>" data-value="<?php echo esc_attr($loc_item->slug); ?>" data-label="<?php echo esc_attr(strtoupper($loc_item->name)); ?>">
                                    <?php echo esc_html(strtoupper($loc_item->name)); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- 2. Dropdown Jenis Properti (Dinamis dari Taxonomy 'property_type') -->
                    <div class="rprop-dropdown rprop-filter-dropdown" id="<?php echo esc_attr($uid); ?>-type-wrap">
                        <button type="button" class="rprop-filter-btn" aria-haspopup="true" aria-expanded="false">
                            <span class="rprop-btn-text" id="<?php echo esc_attr($uid); ?>-type-label"><?php echo esc_html($type_label); ?></span>
                            <svg class="rprop-arrow-icon" viewBox="0 0 10 6">
                                <path d="M0 0.5L5 5.5L10 0.5H0Z"/>
                            </svg>
                        </button>
                        
                        <div class="rprop-menu">
                            <div class="rprop-item <?php echo empty($current_type) ? 'is-selected' : ''; ?>" data-value="" data-label="PROPERTY TYPES">
                                ALL PROPERTY TYPES
                            </div>
                            <?php foreach ($types as $type_item) : ?>
                                <div class="rprop-item <?php echo ($current_type === $type_item->slug) ? 'is-selected' : ''; ?>" data-value="<?php echo esc_attr($type_item->slug); ?>" data-label="<?php echo esc_attr(strtoupper($type_item->name)); ?>">
                                    <?php echo esc_html(strtoupper($type_item->name)); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- 3. Tombol Toggle More Filters (Price, Bedrooms, Features) -->
                    <button type="button" class="rprop-adv-toggle <?php echo $adv_is_open ? 'is-active' : ''; ?>" id="<?php echo esc_attr($uid); ?>-adv-btn" aria-expanded="<?php echo $adv_is_open ? 'true' : 'false'; ?>">
                        <svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>
                        <span>FILTERS</span>
                        <?php if ($adv_active_count > 0) : ?>
                            <span class="rprop-adv-badge"><?php echo esc_html($adv_active_count); ?></span>
                        <?php endif; ?>
                    </button>

                    <!-- 4. Tombol Submit Pencarian -->
                    <button type="submit" class="rprop-submit-btn">
                        <span>SEARCH</span>
                    </button>

                </div>

                <!-- ================= BARIS 3: ADVANCE FILTERS (Price, Bedrooms, Features) ================= -->
                <div class="rprop-adv-row <?php echo $adv_is_open ? 'is-open' : ''; ?>" id="<?php echo esc_attr($uid); ?>-adv-row">

                    <!-- A. Price Range -->
                    <div class="rprop-dropdown rprop-filter-dropdown" id="<?php echo esc_attr($uid); ?>-price-wrap">
                        <button type="button" class="rprop-filter-btn" aria-haspopup="true" aria-expanded="false">
                            <span class="rprop-btn-text"><?php echo esc_html($price_label); ?></span>
                            <svg class="rprop-arrow-icon" viewBox="0 0 10 6"><path d="M0 0.5L5 5.5L10 0.5H0Z"/></svg>
                        </button>
                        <div class="rprop-menu">
                            <div class="rprop-item <?php echo empty($current_price) ? 'is-selected' : ''; ?>" data-value="" data-label="PRICE RANGE">ANY PRICE</div>
                            <?php foreach ($price_options as $p_key => $p_lbl) : ?>
                                <div class="rprop-item <?php echo ($current_price === $p_key) ? 'is-selected' : ''; ?>" data-value="<?php echo esc_attr($p_key); ?>" data-label="<?php echo esc_attr($p_lbl); ?>">
                                    <?php echo esc_html($p_lbl); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- B. Bedrooms -->
                    <div class="rprop-dropdown rprop-filter-dropdown" id="<?php echo esc_attr($uid); ?>-beds-wrap">
                        <button type="button" class="rprop-filter-btn" aria-haspopup="true" aria-expanded="false">
                            <span class="rprop-btn-text"><?php echo esc_html($beds_label); ?></span>
                            <svg class="rprop-arrow-icon" viewBox="0 0 10 6"><path d="M0 0.5L5 5.5L10 0.5H0Z"/></svg>
                        </button>
                        <div class="rprop-menu">
                            <div class="rprop-item <?php echo empty($current_beds) ? 'is-selected' : ''; ?>" data-value="" data-label="BEDROOMS">ANY BEDROOMS</div>
                            <?php foreach ($bed_options as $b_key => $b_lbl) : ?>
                                <div class="rprop-item <?php echo ($current_beds === (string) $b_key) ? 'is-selected' : ''; ?>" data-value="<?php echo esc_attr($b_key); ?>" data-label="<?php echo esc_attr($b_lbl); ?>">
                                    <?php echo esc_html($b_lbl); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- C. Features & Amenities -->
                    <div class="rprop-dropdown rprop-filter-dropdown" id="<?php echo esc_attr($uid); ?>-feat-wrap">
                        <button type="button" class="rprop-filter-btn" aria-haspopup="true" aria-expanded="false">
                            <span class="rprop-btn-text"><?php echo esc_html($feat_label); ?></span>
                            <svg class="rprop-arrow-icon" viewBox="0 0 10 6"><path d="M0 0.5L5 5.5L10 0.5H0Z"/></svg>
                        </button>
                        <div class="rprop-menu">
                            <div class="rprop-item <?php echo empty($current_feat) ? 'is-selected' : ''; ?>" data-value="" data-label="FEATURES">ANY FEATURES</div>
                            <?php foreach ($features_list as $f_item) : ?>
                                <div class="rprop-item <?php echo ($current_feat === $f_item->slug) ? 'is-selected' : ''; ?>" data-value="<?php echo esc_attr($f_item->slug); ?>" data-label="<?php echo esc_attr(strtoupper($f_item->name)); ?>">
                                    <?php echo esc_html(strtoupper($f_item->name)); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </div>

            </form>
        </div>

        <!-- JAVASCRIPT LOGIC INTERAKSI DROPDOWN -->
        <script>
        (function() {
            var root = document.getElementById('<?php echo esc_js($uid); ?>');
            if (!root) return;

            var dropdowns = root.querySelectorAll('.rprop-dropdown');
            var advBtn    = document.getElementById('<?php echo esc_js($uid); ?>-adv-btn');
            var advRow    = document.getElementById('<?php echo esc_js($uid); ?>-adv-row');

            function syncContainerZIndex() {
                var hasOpen = !!root.querySelector('.rprop-dropdown.is-open');
                var el = root.parentElement;
                while (el && el !== document.body) {
                    if (el.classList && (el.classList.contains('elementor-element') || el.classList.contains('e-con') || el.classList.contains('elementor-section') || el.classList.contains('elementor-column'))) {
                        if (hasOpen) {
                            if (!el.hasAttribute('data-rprop-prev-z')) {
                                el.setAttribute('data-rprop-prev-z', el.style.zIndex || '');
                            }
                            el.style.zIndex = '999';
                        } else if (el.hasAttribute('data-rprop-prev-z')) {
                            el.style.zIndex = el.getAttribute('data-rprop-prev-z');
                            el.removeAttribute('data-rprop-prev-z');
                        }
                    }
                    el = el.parentElement;
                }
            }

            if (advBtn && advRow) {
                advBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var isOpen = advRow.classList.toggle('is-open');
                    advBtn.classList.toggle('is-active', isOpen);
                    advBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                });
            }

            // Setup tiap dropdown
            dropdowns.forEach(function(dd) {
                var btn = dd.querySelector('button');
                var menu = dd.querySelector('.rprop-menu');
                var items = dd.querySelectorAll('.rprop-item');
                var label = dd.querySelector('.rprop-btn-text');

                // Toggle buka / tutup dropdown saat tombol diklik
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    var isOpen = dd.classList.contains('is-open');

                    // Tutup semua dropdown lain terlebih dahulu
                    dropdowns.forEach(function(other) {
                        if (other !== dd) {
                            other.classList.remove('is-open');
                            var otherBtn = other.querySelector('button');
                            if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
                        }
                    });

                    if (isOpen) {
                        dd.classList.remove('is-open');
                        btn.setAttribute('aria-expanded', 'false');
                    } else {
                        dd.classList.add('is-open');
                        btn.setAttribute('aria-expanded', 'true');
                    }
                    syncContainerZIndex();
                });

                // Pilih item dropdown
                items.forEach(function(item) {
                    item.addEventListener('click', function(e) {
                        e.stopPropagation();
                        var val = item.getAttribute('data-value');
                        var txt = item.getAttribute('data-label') || item.textContent.trim();

                        // Update tampilan label tombol
                        if (label) label.textContent = txt;

                        // Update status active
                        items.forEach(function(it) { it.classList.remove('is-selected'); });
                        item.classList.add('is-selected');

                        // Update hidden input terkait
                        if (dd.classList.contains('rprop-txn-dropdown')) {
                            var inpTxn = document.getElementById('<?php echo esc_js($uid); ?>-txn');
                            if (inpTxn) inpTxn.value = val;
                        } else if (dd.id === '<?php echo esc_js($uid); ?>-loc-wrap') {
                            var inpLoc = document.getElementById('<?php echo esc_js($uid); ?>-loc');
                            if (inpLoc) inpLoc.value = val;
                        } else if (dd.id === '<?php echo esc_js($uid); ?>-type-wrap') {
                            var inpType = document.getElementById('<?php echo esc_js($uid); ?>-type');
                            if (inpType) inpType.value = val;
                        } else if (dd.id === '<?php echo esc_js($uid); ?>-price-wrap') {
                            var inpPrice = document.getElementById('<?php echo esc_js($uid); ?>-price');
                            if (inpPrice) inpPrice.value = val;
                        } else if (dd.id === '<?php echo esc_js($uid); ?>-beds-wrap') {
                            var inpBeds = document.getElementById('<?php echo esc_js($uid); ?>-beds');
                            if (inpBeds) inpBeds.value = val;
                        } else if (dd.id === '<?php echo esc_js($uid); ?>-feat-wrap') {
                            var inpFeat = document.getElementById('<?php echo esc_js($uid); ?>-feat');
                            if (inpFeat) inpFeat.value = val;
                        }

                        // Tutup menu setelah klik
                        dd.classList.remove('is-open');
                        btn.setAttribute('aria-expanded', 'false');
                        syncContainerZIndex();
                    });
                });
            });

            // Tutup dropdown otomatis jika user mengklik di luar area
            document.addEventListener('click', function(e) {
                if (!root.contains(e.target)) {
                    dropdowns.forEach(function(dd) {
                        dd.classList.remove('is-open');
                        var btn = dd.querySelector('button');
                        if (btn) btn.setAttribute('aria-expanded', 'false');
                    });
                    syncContainerZIndex();
                }
            });

            // Logika Live In-Page Search (Hanya aktif jika data-inpage="1" di halaman Longterm / Villas for Sale)
            var form = root.querySelector('form');
            if (form && form.getAttribute('data-inpage') === '1') {
                form.addEventListener('submit', function(e) {
                    var catalogWrap = document.querySelector('.rprop-catalog-wrap');
                    if (!catalogWrap) return; // Jika tidak ada katalog di halaman, biarkan submit normal

                    e.preventDefault();

                    var lockedTxn = form.getAttribute('data-locked-txn') || '';
                    var locEl   = document.getElementById('<?php echo esc_js($uid); ?>-loc');
                    var typeEl  = document.getElementById('<?php echo esc_js($uid); ?>-type');
                    var priceEl = document.getElementById('<?php echo esc_js($uid); ?>-price');
                    var bedsEl  = document.getElementById('<?php echo esc_js($uid); ?>-beds');
                    var featEl  = document.getElementById('<?php echo esc_js($uid); ?>-feat');
                    var qEl     = form.querySelector('input[name="rprop_q"]') || form.querySelector('input[name="s"]');

                    var locVal   = locEl ? locEl.value : '';
                    var typeVal  = typeEl ? typeEl.value : '';
                    var priceVal = priceEl ? priceEl.value : '';
                    var bedsVal  = bedsEl ? bedsEl.value : '';
                    var featVal  = featEl ? featEl.value : '';
                    var qVal     = qEl ? qEl.value.trim() : '';

                    var params = new URLSearchParams();
                    if (lockedTxn) params.set('txn_mode', lockedTxn);
                    if (locVal) params.set('location', locVal);
                    if (typeVal) params.set('property_type', typeVal);
                    if (priceVal) params.set('price_range', priceVal);
                    if (bedsVal) params.set('bedrooms', bedsVal);
                    if (featVal) params.set('feature', featVal);
                    if (qVal) params.set('rprop_q', qVal);

                    var queryString = params.toString();
                    var targetUrl = window.location.pathname + (queryString ? '?' + queryString : '');

                    catalogWrap.classList.add('is-loading');

                    fetch(targetUrl)
                        .then(function(res) {
                            if (!res.ok) throw new Error('Fetch failed');
                            return res.text();
                        })
                        .then(function(html) {
                            var parser = new DOMParser();
                            var doc = parser.parseFromString(html, 'text/html');
                            var newWrap = doc.querySelector('.rprop-catalog-wrap');
                            if (newWrap) {
                                catalogWrap.innerHTML = newWrap.innerHTML;
                                if (typeof window.rpropInitCatalog === 'function') {
                                    window.rpropInitCatalog(catalogWrap);
                                }
                                if (window.history && window.history.pushState) {
                                    window.history.pushState({}, '', targetUrl);
                                }
                                var cRect = catalogWrap.getBoundingClientRect();
                                if (cRect.top < 0) {
                                    window.scrollTo({ top: window.scrollY + cRect.top - 120, behavior: 'smooth' });
                                }
                            } else {
                                window.location.href = targetUrl;
                            }
                        })
                        .catch(function(err) {
                            window.location.href = targetUrl;
                        })
                        .finally(function() {
                            catalogWrap.classList.remove('is-loading');
                        });
                });
            }
        })();
        </script>
        <?php
        return ob_get_clean();
    }
}

/* ==========================================================================
   3. DAFTARKAN SHORTCODE UNTUK ELEMENTOR / WPCODE
   - [rprop_search_bar] atau [rprop_search]
   - Kompatibel langsung dengan shortcode bawaan WPCode [wpcode id="41878" ...]
   ========================================================================== */
add_shortcode('rprop_search_bar', 'rprop_render_search_bar');
add_shortcode('rprop_search', 'rprop_render_search_bar');

// Eksekusi jika dipanggil via WPCode Universal Snippet ([wpcode id="41878" ...])
// Menangkap semua kemungkinan variabel attribute dari WPCode maupun WordPress
$passed_atts = array();

if (isset($attributes) && is_array($attributes)) {
    $passed_atts = array_merge($passed_atts, $attributes);
}
if (isset($atts) && is_array($atts)) {
    $passed_atts = array_merge($passed_atts, $atts);
}

foreach (array('txn', 'action_url') as $param) {
    if (isset($$param) && !empty($$param)) {
        $passed_atts[$param] = $$param;
    }
}

echo rprop_render_search_bar($passed_atts);

