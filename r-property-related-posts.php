<?php
/**
 * WPCode Snippet: R Property Related Posts
 * 
 * Shortcode: [rprop_related_posts]
 * Deskripsi: Menampilkan 5 artikel terkait (Related Posts) berdasarkan kategori
 *            untuk template single post bawaan WordPress.
 *            Layout horizontal list (Foto kotak di kiri, Tanggal & Judul 2 baris di kanan,
 *            divider garis di bawah setiap item).
 * Font: Inter
 */

if (!defined('ABSPATH')) exit;

if (!function_exists('rprop_render_related_posts')) {
    function rprop_render_related_posts($atts = array()) {
        // Ambil ID postingan saat ini
        $current_post_id = get_the_ID();
        if (!$current_post_id && is_singular()) {
            $current_post_id = get_queried_object_id();
        }

        // Ambil kategori dari postingan saat ini
        $categories = $current_post_id ? wp_get_post_categories($current_post_id) : array();

        // Parameter Query
        $args = array(
            'post_type'           => 'post',
            'posts_per_page'      => 5,
            'post_status'         => 'publish',
            'ignore_sticky_posts' => 1,
            'no_found_rows'       => true,
        );

        if (!empty($current_post_id)) {
            $args['post__not_in'] = array($current_post_id);
        }

        // Filter berdasarkan kategori yang sama jika ada
        if (!empty($categories)) {
            $args['category__in'] = $categories;
        }

        $query = new WP_Query($args);

        // Fallback: Jika artikel dengan kategori sama kurang / belum ada, ambil artikel terbaru lainnya
        if (!$query->have_posts() && !empty($categories)) {
            unset($args['category__in']);
            $query = new WP_Query($args);
        }

        if (!$query->have_posts()) {
            return '';
        }

        $uid = 'rprop_rel_' . wp_rand(1000, 9999);

        ob_start();
        ?>
        <style>
            #<?php echo esc_attr($uid); ?>.rprop-related-wrap {
                width: 100%;
                box-sizing: border-box;
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            }
            #<?php echo esc_attr($uid); ?> * {
                box-sizing: border-box;
                text-decoration: none !important;
            }

            #<?php echo esc_attr($uid); ?> .rprop-related-list {
                display: flex;
                flex-direction: column;
                gap: 18px;
                margin: 0;
                padding: 0;
                list-style: none;
            }

            /* Item Kartu Artikel */
            #<?php echo esc_attr($uid); ?> .rprop-related-item {
                display: flex;
                align-items: center;
                gap: 16px;
                padding-bottom: 18px;
                border-bottom: 2px solid #008B94; /* Garis aksen hijau toska di bawah setiap item */
                position: relative;
            }

            /* Area Thumbnail Kotak (Kiri) */
            #<?php echo esc_attr($uid); ?> .rprop-related-thumb-link {
                flex-shrink: 0;
                width: 88px;
                height: 88px;
                border-radius: 4px;
                overflow: hidden;
                background: #E2E8F0;
                display: block;
            }

            #<?php echo esc_attr($uid); ?> .rprop-related-thumb-img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
                transition: transform 0.25s ease;
            }

            #<?php echo esc_attr($uid); ?> .rprop-related-item:hover .rprop-related-thumb-img {
                transform: scale(1.05);
            }

            #<?php echo esc_attr($uid); ?> .rprop-related-thumb-fallback {
                width: 100%;
                height: 100%;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #CBD5E1;
                color: #64748B;
                font-size: 10px;
                font-weight: 700;
                text-align: center;
                padding: 4px;
                text-transform: uppercase;
                letter-spacing: 0.05em;
            }

            /* Area Konten Teks (Kanan) */
            #<?php echo esc_attr($uid); ?> .rprop-related-content {
                flex: 1;
                min-width: 0;
                display: flex;
                flex-direction: column;
                justify-content: center;
                gap: 6px;
            }

            /* Tanggal (Format DD/MM/YYYY) */
            #<?php echo esc_attr($uid); ?> .rprop-related-date {
                font-size: 11.5px;
                font-weight: 500;
                color: #64748B;
                letter-spacing: 0.03em;
                line-height: 1.2;
            }

            /* Judul Artikel (Maksimal 2 Baris Line-Clamp, Desktop 16.5px & Weight 600) */
            #<?php echo esc_attr($uid); ?> .rprop-related-title {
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

            #<?php echo esc_attr($uid); ?> .rprop-related-item:hover .rprop-related-title {
                color: #008B94;
            }

            #<?php echo esc_attr($uid); ?> .rprop-related-title a {
                color: inherit;
            }

            /* Responsif Mobile Ringan */
            @media (max-width: 480px) {
                #<?php echo esc_attr($uid); ?> .rprop-related-thumb-link {
                    width: 76px;
                    height: 76px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-related-title {
                    font-size: 13.5px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-related-date {
                    font-size: 11px;
                }
            }
        </style>

        <div class="rprop-related-wrap" id="<?php echo esc_attr($uid); ?>">
            <div class="rprop-related-list">
                <?php
                while ($query->have_posts()) : $query->the_post();
                    $p_id        = get_the_ID();
                    $p_title     = get_the_title();
                    $p_link      = get_permalink();
                    $p_date      = get_the_time('d/m/Y'); // Format DD/MM/YYYY
                    $p_thumb_url = get_the_post_thumbnail_url($p_id, 'medium');
                ?>
                    <article class="rprop-related-item">
                        <!-- Foto Artikel (Kotak Kiri) -->
                        <a href="<?php echo esc_url($p_link); ?>" class="rprop-related-thumb-link" title="<?php echo esc_attr($p_title); ?>">
                            <?php if ($p_thumb_url) : ?>
                                <img src="<?php echo esc_url($p_thumb_url); ?>" alt="<?php echo esc_attr($p_title); ?>" class="rprop-related-thumb-img" loading="lazy">
                            <?php else : ?>
                                <div class="rprop-related-thumb-fallback">FOTO ARTIKEL</div>
                            <?php endif; ?>
                        </a>

                        <!-- Tanggal & Judul (Kanan) -->
                        <div class="rprop-related-content">
                            <span class="rprop-related-date"><?php echo esc_html($p_date); ?></span>
                            <h4 class="rprop-related-title">
                                <a href="<?php echo esc_url($p_link); ?>"><?php echo esc_html($p_title); ?></a>
                            </h4>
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
   - [rprop_related_posts]
   ========================================================================== */
add_shortcode('rprop_related_posts', 'rprop_render_related_posts');

// Eksekusi langsung jika dipanggil via WPCode Universal Snippet
if (!isset($atts)) {
    echo rprop_render_related_posts();
}

