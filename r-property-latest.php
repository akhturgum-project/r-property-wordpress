<?php
/**
 * WPCode Snippet: R Property 4 Latest Properties (Sidebar Widget)
 * 
 * Shortcode: [rprop_latest_properties] atau [rprop_latest]
 * Deskripsi: Menampilkan 4 listing properti terbaru secara dinamis untuk diletakkan di sidebar
 *            (misal: di bawah Related Posts pada template Single Post artikel blog).
 *            Layout horizontal list (Foto kotak di kiri, Tipe Transaksi & Status + Judul 2 baris di kanan,
 *            Icon Lokasi, Beds, dan Land Size di baris bawah, serta divider aksen hijau toska).
 * Font: Inter
 */

if (!defined('ABSPATH')) exit;

if (!function_exists('rprop_render_latest_properties')) {
    function rprop_render_latest_properties($atts = array()) {
        $atts = shortcode_atts(array(
            'count' => 4, // Default 4 listing
        ), $atts, 'rprop_latest_properties');

        // Query 4 listing properti terbaru
        $args = array(
            'post_type'           => 'property',
            'posts_per_page'      => intval($atts['count']),
            'post_status'         => 'publish',
            'orderby'             => 'date',
            'order'               => 'DESC',
            'ignore_sticky_posts' => 1,
            'no_found_rows'       => true,
        );

        $query = new WP_Query($args);

        if (!$query->have_posts()) {
            return '';
        }

        $uid = 'rprop_lat_' . wp_rand(1000, 9999);

        ob_start();
        ?>
        <style>
            #<?php echo esc_attr($uid); ?>.rprop-latest-wrap {
                width: 100%;
                box-sizing: border-box;
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            }
            #<?php echo esc_attr($uid); ?> * {
                box-sizing: border-box;
                text-decoration: none !important;
            }

            #<?php echo esc_attr($uid); ?> .rprop-latest-list {
                display: flex;
                flex-direction: column;
                gap: 18px;
                margin: 0;
                padding: 0;
                list-style: none;
            }

            /* Item Kartu Listing */
            #<?php echo esc_attr($uid); ?> .rprop-latest-item {
                display: flex;
                flex-direction: column;
                gap: 10px;
                padding-bottom: 16px;
                border-bottom: 2px solid #008B94; /* Garis aksen toska di bawah setiap item */
                position: relative;
            }

            /* Area Atas: Foto (Kiri) & Info (Kanan) */
            #<?php echo esc_attr($uid); ?> .rprop-latest-top {
                display: flex;
                align-items: flex-start;
                gap: 14px;
            }

            /* Area Thumbnail Kotak (Kiri) */
            #<?php echo esc_attr($uid); ?> .rprop-latest-thumb-link {
                flex-shrink: 0;
                width: 84px;
                height: 84px;
                border-radius: 4px;
                overflow: hidden;
                background: #E2E8F0;
                display: block;
            }

            #<?php echo esc_attr($uid); ?> .rprop-latest-thumb-img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
                transition: transform 0.25s ease;
            }

            #<?php echo esc_attr($uid); ?> .rprop-latest-item:hover .rprop-latest-thumb-img {
                transform: scale(1.05);
            }

            #<?php echo esc_attr($uid); ?> .rprop-latest-thumb-fallback {
                width: 100%;
                height: 100%;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #CBD5E1;
                color: #64748B;
                font-size: 9.5px;
                font-weight: 700;
                text-align: center;
                padding: 4px;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                line-height: 1.2;
            }

            /* Area Konten Teks (Kanan) */
            #<?php echo esc_attr($uid); ?> .rprop-latest-content {
                flex: 1;
                min-width: 0;
                display: flex;
                flex-direction: column;
                gap: 5px;
            }

            /* Badges Atas: Tipe Transaksi & Status */
            #<?php echo esc_attr($uid); ?> .rprop-latest-badges {
                display: flex;
                align-items: center;
                gap: 6px;
                flex-wrap: wrap;
            }

            #<?php echo esc_attr($uid); ?> .rprop-badge-txn {
                font-size: 10px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                padding: 2px 7px;
                border-radius: 4px;
                background: #E6F4F5;
                color: #008B94;
                line-height: 1.3;
            }

            #<?php echo esc_attr($uid); ?> .rprop-badge-status {
                font-size: 10px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                padding: 2px 7px;
                border-radius: 4px;
                line-height: 1.3;
            }

            /* Judul Listing (Maksimal 2 Baris Line-Clamp, Samakan dengan Related Posts 16.5px & Weight 600) */
            #<?php echo esc_attr($uid); ?> .rprop-latest-title {
                margin: 0;
                font-size: 16.5px;
                font-weight: 600;
                line-height: 1.35;
                color: #0F172A;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                line-clamp: 2;
                overflow: hidden;
                text-overflow: ellipsis;
                transition: color 0.2s ease;
            }

            #<?php echo esc_attr($uid); ?> .rprop-latest-item:hover .rprop-latest-title {
                color: #008B94;
            }

            #<?php echo esc_attr($uid); ?> .rprop-latest-title a {
                color: inherit;
            }

            /* Area Bawah: Icon Lokasi, Beds, dan Land Size (Flex-Start & Gap 15px) */
            #<?php echo esc_attr($uid); ?> .rprop-latest-bottom {
                display: flex;
                align-items: center;
                justify-content: flex-start;
                gap: 15px;
                padding-top: 2px;
                flex-wrap: wrap;
            }

            #<?php echo esc_attr($uid); ?> .rprop-meta-col {
                display: flex;
                align-items: center;
                gap: 4px;
                font-size: 11px;
                font-weight: 600;
                color: #64748B;
                white-space: nowrap;
            }

            #<?php echo esc_attr($uid); ?> .rprop-meta-col svg {
                width: 13.5px;
                height: 13.5px;
                fill: #008B94;
                flex-shrink: 0;
            }

            #<?php echo esc_attr($uid); ?> .rprop-col-loc {
                text-transform: uppercase;
                letter-spacing: 0.03em;
            }

            /* Responsif Mobile Ringan */
            @media (max-width: 480px) {
                #<?php echo esc_attr($uid); ?> .rprop-latest-thumb-link {
                    width: 74px;
                    height: 74px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-latest-title {
                    font-size: 13.5px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-meta-col {
                    font-size: 10.5px;
                }
            }
        </style>

        <div class="rprop-latest-wrap" id="<?php echo esc_attr($uid); ?>">
            <div class="rprop-latest-list">
                <?php
                while ($query->have_posts()) : $query->the_post();
                    $p_id      = get_the_ID();
                    $p_title   = get_the_title();
                    $p_link    = get_permalink();

                    // Ambil Meta Data dari r-property-listing.php
                    $beds      = get_post_meta($p_id, '_rprop_bedrooms', true);
                    $land_size = get_post_meta($p_id, '_rprop_land_size', true);

                    // Thumbnail Foto (Featured Image atau Foto Galeri Pertama)
                    $p_thumb_url = get_the_post_thumbnail_url($p_id, 'medium');
                    if (!$p_thumb_url) {
                        $gallery_ids = get_post_meta($p_id, '_rprop_gallery_ids', true);
                        if (!empty($gallery_ids)) {
                            $first_id = intval(explode(',', $gallery_ids)[0]);
                            if ($first_id > 0) {
                                $p_thumb_url = wp_get_attachment_image_url($first_id, 'medium');
                            }
                        }
                    }

                    // Taxonomy: Tipe Transaksi
                    $txn_terms = wp_get_post_terms($p_id, 'transaction_type', array('fields' => 'names'));
                    $txn_slugs = wp_get_post_terms($p_id, 'transaction_type', array('fields' => 'slugs'));
                    $txn_label = !empty($txn_terms) ? $txn_terms[0] : 'Property';
                    $txn_slug  = !empty($txn_slugs) ? $txn_slugs[0] : '';

                    // Taxonomy: Status Properti
                    $st_terms     = wp_get_post_terms($p_id, 'property_status');
                    $st_slug      = (!empty($st_terms) && !is_wp_error($st_terms)) ? $st_terms[0]->slug : 'active';
                    $st_name      = (!empty($st_terms) && !is_wp_error($st_terms)) ? $st_terms[0]->name : 'Active';

                    // Logika Label & Warna Status:
                    // Jika sold / in-contract / booked -> ikuti statusnya
                    // Jika active / default:
                    // - freehold, leasehold = SALE
                    // - monthly, yearly rental = FOR RENT
                    $status_bg    = '#E0F2F1';
                    $status_color = '#00695C';

                    if ($st_slug === 'sold') {
                        $status_label = 'Sold';
                        $status_bg    = '#FEE2E2';
                        $status_color = '#DC2626';
                    } elseif ($st_slug === 'in-contract') {
                        $status_label = 'In Contract';
                        $status_bg    = '#FEF3C7';
                        $status_color = '#D97706';
                    } elseif ($st_slug === 'booked') {
                        $status_label = 'Booked';
                        $status_bg    = '#FEF3C7';
                        $status_color = '#D97706';
                    } else {
                        // Kondisi Status Active
                        if (in_array($txn_slug, array('monthly-rental', 'yearly-rental', 'rent', 'rental')) || stripos($txn_label, 'rent') !== false) {
                            $status_label = 'FOR RENT';
                        } else {
                            $status_label = 'SALE';
                        }
                    }

                    // Taxonomy: Lokasi
                    $loc_terms = wp_get_post_terms($p_id, 'location', array('fields' => 'names'));
                    $loc_label = !empty($loc_terms) ? $loc_terms[0] : 'Bali';
                ?>
                    <article class="rprop-latest-item">
                        <!-- Area Atas: Foto (Kiri) & Info (Kanan) -->
                        <div class="rprop-latest-top">
                            <!-- Foto Properti -->
                            <a href="<?php echo esc_url($p_link); ?>" class="rprop-latest-thumb-link" title="<?php echo esc_attr($p_title); ?>">
                                <?php if ($p_thumb_url) : ?>
                                    <img src="<?php echo esc_url($p_thumb_url); ?>" alt="<?php echo esc_attr($p_title); ?>" class="rprop-latest-thumb-img" loading="lazy">
                                <?php else : ?>
                                    <div class="rprop-latest-thumb-fallback">FOTO PROPERTY</div>
                                <?php endif; ?>
                            </a>

                            <!-- Meta Badges & Judul Properti -->
                            <div class="rprop-latest-content">
                                <div class="rprop-latest-badges">
                                    <span class="rprop-badge-txn"><?php echo esc_html($txn_label); ?></span>
                                    <span class="rprop-badge-status" style="background: <?php echo esc_attr($status_bg); ?>; color: <?php echo esc_attr($status_color); ?>;">
                                        <?php echo esc_html($status_label); ?>
                                    </span>
                                </div>
                                <h4 class="rprop-latest-title">
                                    <a href="<?php echo esc_url($p_link); ?>"><?php echo esc_html($p_title); ?></a>
                                </h4>
                            </div>
                        </div>

                        <!-- Area Bawah: Icon Lokasi, Beds, dan Land Size -->
                        <div class="rprop-latest-bottom">
                            <!-- Icon + Lokasi -->
                            <div class="rprop-meta-col rprop-col-loc" title="Lokasi: <?php echo esc_attr($loc_label); ?>">
                                <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                                <span><?php echo esc_html($loc_label); ?></span>
                            </div>

                            <!-- Icon + Beds -->
                            <div class="rprop-meta-col rprop-col-beds" title="Kamar Tidur">
                                <svg viewBox="0 0 24 24"><path d="M19 7h-8v8H3V5H1v15h2v-3h18v3h2v-9c0-2.21-1.79-4-4-4zm1 6h-7V9h6c.55 0 1 .45 1 1v3z"/><circle cx="7" cy="11" r="2"/></svg>
                                <span><?php echo esc_html($beds ? $beds . ' Beds' : '- Beds'); ?></span>
                            </div>

                            <!-- Icon + Land Size -->
                            <div class="rprop-meta-col rprop-col-land" title="Luas Tanah">
                                <svg viewBox="0 0 24 24"><path d="M3 3v18h18V3H3zm16 16H5V5h14v14zm-4-7h-2V7h-2v5H9l3 4 3-4z"/></svg>
                                <span><?php echo esc_html($land_size ? $land_size : '-'); ?></span>
                            </div>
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

/* ==========================================================================
   DAFTARKAN SHORTCODE UNTUK WPCODE / SINGLE TEMPLATE
   - [rprop_latest_properties] atau [rprop_latest]
   ========================================================================== */
add_shortcode('rprop_latest_properties', 'rprop_render_latest_properties');
add_shortcode('rprop_latest', 'rprop_render_latest_properties');

// Eksekusi langsung jika dipanggil via WPCode Universal Snippet
if (!isset($atts)) {
    echo rprop_render_latest_properties();
}

