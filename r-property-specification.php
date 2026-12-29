<?php
/**
 * WPCode Universal Snippet: R Property Specifications (4 Columns)
 * Shortcode: [rprop_specification] atau [rprop_specifications]
 * Kompatibel langsung dengan WPCode: [wpcode id="..."]
 *
 * Deskripsi:
 * - Menampilkan 4 kelompok spesifikasi properti:
 *   1. GENERAL INFORMATION (meta fields + _rprop_general_custom)
 *   2. INDOOR (meta fields + _rprop_indoor_custom)
 *   3. OUTDOOR (meta fields + _rprop_outdoor_custom)
 *   4. FACILITIES (taxonomy 'property_feature' dengan ikon ceklis #008B94)
 * - Field yang kosong di CMS otomatis tidak ditampilkan.
 * - Grup yang kosong seluruhnya otomatis disembunyikan dan kolom menyesuaikan otomatis.
 * - Palet Warna R Property: Primary #008B94, Dark Navy #1E293B, Muted #64748B, Border #E2E8F0.
 */

if (!defined('ABSPATH')) exit;

/* Helper: Kumpulkan baris Label-Value non-kosong dari meta statis + custom repeater */
if (!function_exists('rprop_spec_collect_rows')) {
    function rprop_spec_collect_rows($post_id, $field_map, $custom_meta_key = '') {
        $rows = array();

        foreach ($field_map as $meta_key => $label) {
            $val = trim((string) get_post_meta($post_id, $meta_key, true));
            if ($val !== '') {
                $rows[] = array(
                    'label' => $label,
                    'value' => $val,
                );
            }
        }

        if ($custom_meta_key !== '') {
            $custom_rows = get_post_meta($post_id, $custom_meta_key, true);
            if (is_array($custom_rows) && !empty($custom_rows)) {
                foreach ($custom_rows as $c_row) {
                    $c_lbl = isset($c_row['label']) ? trim((string) $c_row['label']) : '';
                    $c_val = isset($c_row['value']) ? trim((string) $c_row['value']) : '';
                    if ($c_lbl !== '' && $c_val !== '') {
                        $rows[] = array(
                            'label' => $c_lbl,
                            'value' => $c_val,
                        );
                    }
                }
            }
        }

        return $rows;
    }
}

if (!function_exists('rprop_render_specifications')) {
    function rprop_render_specifications($atts = array()) {
        $atts = shortcode_atts(array(
            'id' => 0,
        ), $atts, 'rprop_specification');

        $post_id = !empty($atts['id']) ? intval($atts['id']) : get_the_ID();
        if (!$post_id && is_singular('property')) {
            $post_id = get_queried_object_id();
        }
        if (!$post_id && wp_get_referer()) {
            $ref_id = url_to_postid(wp_get_referer());
            if ($ref_id && get_post_type($ref_id) === 'property') {
                $post_id = $ref_id;
            }
        }
        if (!$post_id || get_post_type($post_id) !== 'property') {
            return '';
        }

        // 1. GENERAL INFORMATION
        $general_rows = rprop_spec_collect_rows($post_id, array(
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

        // 2. INDOOR
        $indoor_rows = rprop_spec_collect_rows($post_id, array(
            '_rprop_living_room' => 'Living Room',
            '_rprop_dining_room' => 'Dining Room',
            '_rprop_kitchen'     => 'Kitchen',
            '_rprop_bedrooms'    => 'Bedrooms',
            '_rprop_bathrooms'   => 'Bathrooms',
            '_rprop_storage'     => 'Storage',
        ), '_rprop_indoor_custom');

        // 3. OUTDOOR
        $outdoor_rows = rprop_spec_collect_rows($post_id, array(
            '_rprop_outdoor_pool' => 'Swimming Pool',
            '_rprop_terrace'      => 'Terrace',
            '_rprop_balcony'      => 'Balcony',
            '_rprop_garden'       => 'Garden',
        ), '_rprop_outdoor_custom');

        // 4. FACILITIES (Taxonomy 'property_feature')
        $facilities = array();
        if (taxonomy_exists('property_feature')) {
            $feat_terms = wp_get_post_terms($post_id, 'property_feature', array(
                'orderby' => 'name',
                'order'   => 'ASC',
                'fields'  => 'names',
            ));
            if (!empty($feat_terms) && !is_wp_error($feat_terms)) {
                $facilities = $feat_terms;
            }
        }

        // Susun grup yang memiliki isi saja
        $sections = array();
        if (!empty($general_rows)) {
            $sections[] = array('key' => 'general', 'title' => 'GENERAL INFORMATION', 'type' => 'kv', 'items' => $general_rows);
        }
        if (!empty($indoor_rows)) {
            $sections[] = array('key' => 'indoor', 'title' => 'INDOOR', 'type' => 'kv', 'items' => $indoor_rows);
        }
        if (!empty($outdoor_rows)) {
            $sections[] = array('key' => 'outdoor', 'title' => 'OUTDOOR', 'type' => 'kv', 'items' => $outdoor_rows);
        }
        if (!empty($facilities)) {
            $sections[] = array('key' => 'facilities', 'title' => 'FACILITIES', 'type' => 'list', 'items' => $facilities);
        }

        if (empty($sections)) {
            return '';
        }

        $col_count = count($sections);
        $uid       = 'rprop-spec-' . $post_id . '-' . wp_rand(100, 999);

        // Ikon header masing-masing grup
        $icons = array(
            'general' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
            'indoor'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-9.5z"/><path d="M9 21V12h6v9"/></svg>',
            'outdoor' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22v-9"/><path d="M12 13C12 8 16 5 20 6c-1 4-4 7-8 7z"/><path d="M12 13C12 8 8 5 4 6c1 4 4 7 8 7z"/></svg>',
            'facilities' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 4.2L18 9.1l-4.1 1.9L12 15l-1.9-4L6 9.1l4.1-1.9L12 3z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z"/></svg>',
        );

        ob_start();
        ?>
        <style>
        /* ==========================================================
           SCOPED STYLES: R PROPERTY SPECIFICATIONS
           ========================================================== */
        #<?php echo esc_attr($uid); ?>.rprop-spec-wrap {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #1E293B;
            box-sizing: border-box;
            background: #FFFFFF;
            padding: 26px 24px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
        }
        #<?php echo esc_attr($uid); ?> * {
            box-sizing: border-box;
        }

        #<?php echo esc_attr($uid); ?> .rprop-spec-grid {
            display: grid;
            grid-template-columns: repeat(<?php echo esc_attr($col_count); ?>, minmax(0, 1fr));
            gap: 28px;
            align-items: start;
        }

        /* Header Tiap Kolom */
        #<?php echo esc_attr($uid); ?> .rprop-spec-head {
            display: flex;
            align-items: center;
            gap: 8px;
            padding-bottom: 11px;
            margin-bottom: 14px;
            border-bottom: 1.5px solid #E2E8F0;
            position: relative;
        }
        #<?php echo esc_attr($uid); ?> .rprop-spec-head::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: -1.5px;
            width: 44px;
            height: 2px;
            background: #008B94;
        }
        #<?php echo esc_attr($uid); ?> .rprop-spec-head svg {
            width: 17px;
            height: 17px;
            color: #008B94;
            flex-shrink: 0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-spec-title {
            margin: 0;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #1E293B;
            line-height: 1.2;
        }

        /* Baris Key-Value (Label : Value) */
        #<?php echo esc_attr($uid); ?> .rprop-spec-rows {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }
        #<?php echo esc_attr($uid); ?> .rprop-spec-row {
            display: grid;
            grid-template-columns: minmax(105px, 47%) 10px minmax(0, 1fr);
            align-items: baseline;
            column-gap: 4px;
            font-size: 13px;
            line-height: 1.45;
        }
        #<?php echo esc_attr($uid); ?> .rprop-spec-lbl {
            font-weight: 600;
            color: #1E293B;
            word-break: break-word;
        }
        #<?php echo esc_attr($uid); ?> .rprop-spec-colon {
            color: #94A3B8;
            font-weight: 600;
            text-align: center;
        }
        #<?php echo esc_attr($uid); ?> .rprop-spec-val {
            font-weight: 400;
            color: #475569;
            word-break: break-word;
        }

        /* Daftar Checklist Facilities */
        #<?php echo esc_attr($uid); ?> .rprop-spec-checks {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 9px;
        }
        #<?php echo esc_attr($uid); ?> .rprop-spec-check-item {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 13px;
            font-weight: 500;
            color: #1E293B;
            line-height: 1.4;
        }
        #<?php echo esc_attr($uid); ?> .rprop-spec-check-badge {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #E6F6F7;
            color: #008B94;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-spec-check-badge svg {
            width: 11px;
            height: 11px;
            stroke: currentColor;
            fill: none;
        }

        /* Tablet (<= 1024px): 2 Kolom */
        @media (max-width: 1024px) {
            #<?php echo esc_attr($uid); ?> .rprop-spec-grid {
                grid-template-columns: repeat(<?php echo esc_attr(min(2, $col_count)); ?>, minmax(0, 1fr));
                gap: 24px;
            }
        }

        /* Mobile (<= 640px): 1 Kolom */
        @media (max-width: 640px) {
            #<?php echo esc_attr($uid); ?>.rprop-spec-wrap {
                padding: 20px 16px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-spec-grid {
                grid-template-columns: 1fr;
                gap: 22px;
            }
        }
        </style>

        <div class="rprop-spec-wrap" id="<?php echo esc_attr($uid); ?>">
            <div class="rprop-spec-grid">
                <?php foreach ($sections as $sec) : ?>
                    <div class="rprop-spec-col">
                        <div class="rprop-spec-head">
                            <?php echo $icons[$sec['key']]; ?>
                            <h3 class="rprop-spec-title"><?php echo esc_html($sec['title']); ?></h3>
                        </div>

                        <?php if ($sec['type'] === 'kv') : ?>
                            <div class="rprop-spec-rows">
                                <?php foreach ($sec['items'] as $row) : ?>
                                    <div class="rprop-spec-row">
                                        <span class="rprop-spec-lbl"><?php echo esc_html($row['label']); ?></span>
                                        <span class="rprop-spec-colon">:</span>
                                        <span class="rprop-spec-val"><?php echo esc_html($row['value']); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else : ?>
                            <ul class="rprop-spec-checks">
                                <?php foreach ($sec['items'] as $feat) : ?>
                                    <li class="rprop-spec-check-item">
                                        <span class="rprop-spec-check-badge" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                        </span>
                                        <span><?php echo esc_html($feat); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

add_shortcode('rprop_specification', 'rprop_render_specifications');
add_shortcode('rprop_specifications', 'rprop_render_specifications');

// Eksekusi langsung jika dipanggil via WPCode Universal Snippet
$passed_atts = array();
if (isset($attributes) && is_array($attributes)) {
    $passed_atts = array_merge($passed_atts, $attributes);
}
if (isset($atts) && is_array($atts)) {
    $passed_atts = array_merge($passed_atts, $atts);
}
foreach (array('id') as $param) {
    if (isset($$param) && !empty($$param)) {
        $passed_atts[$param] = $$param;
    }
}

echo rprop_render_specifications($passed_atts);
