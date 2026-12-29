<?php
/**
 * WPCode Snippet: R Property Homepage Posts Grid & Topics
 * 
 */

if (!defined('ABSPATH')) exit;

/* Helper: Dapatkan Primary Category dari sebuah Post */
if (!function_exists('rprop_get_primary_category')) {
    function rprop_get_primary_category($post_id) {
        // 1. Cek Yoast SEO Primary Category
        $yoast_id = get_post_meta($post_id, '_yoast_wpseo_primary_category', true);
        if (!empty($yoast_id)) {
            $term = get_term($yoast_id, 'category');
            if ($term && !is_wp_error($term)) {
                return $term;
            }
        }

        // 2. Cek Rank Math Primary Category
        $rank_id = get_post_meta($post_id, 'rank_math_primary_category', true);
        if (!empty($rank_id)) {
            $term = get_term($rank_id, 'category');
            if ($term && !is_wp_error($term)) {
                return $term;
            }
        }

        // 3. Fallback: Ambil kategori pertama
        $categories = get_the_category($post_id);
        if (!empty($categories) && !is_wp_error($categories)) {
            return $categories[0];
        }

        return false;
    }
}

/* Helper: Render Single Article Item Card */
if (!function_exists('rprop_render_article_card')) {
    function rprop_render_article_card($post_id) {
        $title     = get_the_title($post_id);
        $permalink = get_permalink($post_id);
        $date      = get_the_time('d/m/Y', $post_id);
        $thumb_url = get_the_post_thumbnail_url($post_id, 'medium');

        // Ambil Primary Category
        $primary_cat = rprop_get_primary_category($post_id);
        $cat_name    = $primary_cat ? $primary_cat->name : 'Article';
        $cat_link    = $primary_cat ? get_category_link($primary_cat->term_id) : '#';
        ?>
        <article class="rprop-art-item">
            <!-- Thumbnail Foto Kotak -->
            <a href="<?php echo esc_url($permalink); ?>" class="rprop-art-thumb" title="<?php echo esc_attr($title); ?>">
                <?php if ($thumb_url) : ?>
                    <img src="<?php echo esc_url($thumb_url); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy">
                <?php else : ?>
                    <div class="rprop-art-noimg">FOTO ARTIKEL</div>
                <?php endif; ?>
            </a>

            <!-- Info Artikel (Kanan) -->
            <div class="rprop-art-body">
                <div class="rprop-art-meta">
                    <?php if ($primary_cat) : ?>
                        <a href="<?php echo esc_url($cat_link); ?>" class="rprop-art-cat"><?php echo esc_html($cat_name); ?></a>
                    <?php else : ?>
                        <span class="rprop-art-cat"><?php echo esc_html($cat_name); ?></span>
                    <?php endif; ?>
                    <span class="rprop-art-date"><?php echo esc_html($date); ?></span>
                </div>
                <h4 class="rprop-art-title">
                    <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
                </h4>
            </div>
        </article>
        <?php
    }
}

/* Main Shortcode Renderer */
if (!function_exists('rprop_render_home_posts')) {
    function rprop_render_home_posts($atts = array()) {
        $atts = shortcode_atts(array(
            'posts_count' => 8,  // 8 Artikel Grid Terbaru (2 Kolom x 4 Baris)
            'tags_count'  => 10, // 10 Top Tags
            'more_link'   => '', // URL tujuan tombol "MORE ARTICLES"
        ), $atts, 'rprop_home_posts');

        // Tentukan link tujuan untuk "MORE ARTICLES"
        $more_url = !empty($atts['more_link']) ? esc_url($atts['more_link']) : '';
        if (empty($more_url)) {
            // Prioritas: Halaman khusus /articles/
            $articles_page = get_page_by_path('articles');
            if ($articles_page) {
                $more_url = get_permalink($articles_page->ID);
            } else {
                $blog_page_id = get_option('page_for_posts');
                if ($blog_page_id) {
                    $more_url = get_permalink($blog_page_id);
                } else {
                    $more_url = home_url('/articles/');
                }
            }
        }

        // 1. Query Artikel Terbaru (Total 7: 1 Featured + 6 Grid)
        $posts_query = new WP_Query(array(
            'post_type'           => 'post',
            'posts_per_page'      => intval($atts['posts_count']),
            'post_status'         => 'publish',
            'orderby'             => 'date',
            'order'               => 'DESC',
            'ignore_sticky_posts' => 1,
            'no_found_rows'       => true,
        ));

        // 2. Query 10 Tags Paling Sering Dipakai (Dynamic Order by Count DESC)
        $top_tags = get_terms(array(
            'taxonomy'   => 'post_tag',
            'orderby'    => 'count',
            'order'      => 'DESC',
            'number'     => intval($atts['tags_count']),
            'hide_empty' => true,
        ));

        $uid = 'rprop_hp_' . wp_rand(1000, 9999);

        ob_start();
        ?>
        <style>
            /* ==========================================================
               SCOPED STYLES: R PROPERTY HOMEPAGE POSTS & TOPICS
               Palet Brand:
               - Toska Aksen: #008B94
               - Teks Utama:  #1E293B
               - Teks Redup:  #64748B
               - Sidebar Box: #D5DEE7
               - Card Pill:   #E2E8F0
               ========================================================== */
            #<?php echo esc_attr($uid); ?>.rprop-hp-wrap {
                width: 100%;
                max-width: 1200px;
                margin: 0 auto;
                box-sizing: border-box;
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
                color: #1E293B;
            }
            #<?php echo esc_attr($uid); ?> * {
                box-sizing: border-box;
                text-decoration: none !important;
            }

            /* Container 2 Kolom: Kiri (Artikel) & Kanan (#TOPICS) */
            #<?php echo esc_attr($uid); ?> .rprop-hp-container {
                display: grid;
                grid-template-columns: minmax(0, 1fr) 320px;
                gap: 36px;
                align-items: start;
            }

            /* ----------------------------------------------------------
               BAGIAN KIRI: DAFTAR ARTIKEL
               ---------------------------------------------------------- */
            #<?php echo esc_attr($uid); ?> .rprop-hp-articles {
                display: flex;
                flex-direction: column;
                min-width: 0;
            }

            /* Garis Aksen Toska Horizontal (Atas & Bawah) */
            #<?php echo esc_attr($uid); ?> .rprop-hp-divider {
                width: 100%;
                height: 2px;
                background-color: #008B94;
                border: none;
            }
            #<?php echo esc_attr($uid); ?> .rprop-hp-divider-top {
                margin: 0 0 24px 0;
            }
            #<?php echo esc_attr($uid); ?> .rprop-hp-divider-bottom {
                margin: 24px 0 0 0;
            }

            /* Grid 8 Artikel (2 Kolom x 4 Baris) */
            #<?php echo esc_attr($uid); ?> .rprop-art-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                column-gap: 28px;
                row-gap: 24px;
            }

            /* Card Item Artikel */
            #<?php echo esc_attr($uid); ?> .rprop-art-item {
                display: flex;
                align-items: flex-start;
                gap: 14px;
                min-width: 0;
            }

            /* Thumbnail Foto Landscape (Lebar 122px x Tinggi 78px, Tidak Meninggalkan Ruang Kosong di Bawah Judul) */
            #<?php echo esc_attr($uid); ?> .rprop-art-thumb {
                flex-shrink: 0;
                width: 122px;
                height: 78px;
                border-radius: 6px;
                overflow: hidden;
                background: #CBD5E1;
                display: block;
            }
            #<?php echo esc_attr($uid); ?> .rprop-art-thumb img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
                transition: transform 0.25s ease;
            }
            #<?php echo esc_attr($uid); ?> .rprop-art-item:hover .rprop-art-thumb img {
                transform: scale(1.04);
            }
            #<?php echo esc_attr($uid); ?> .rprop-art-noimg {
                width: 100%;
                height: 100%;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #CBD5E1;
                color: #64748B;
                font-size: 9.5px;
                font-weight: 600;
                text-align: center;
                padding: 4px;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                line-height: 1.2;
            }

            /* Konten Teks Artikel */
            #<?php echo esc_attr($uid); ?> .rprop-art-body {
                flex: 1;
                min-width: 0;
                display: flex;
                flex-direction: column;
                justify-content: flex-start;
                gap: 5px;
            }

            /* Baris Meta (Kategori & Tanggal) */
            #<?php echo esc_attr($uid); ?> .rprop-art-meta {
                display: flex;
                align-items: center;
                gap: 7px;
                flex-wrap: nowrap;
                white-space: nowrap;
                margin-bottom: 2px;
            }

            /* Badge Kategori (Primary Saja) */
            #<?php echo esc_attr($uid); ?> .rprop-art-cat {
                font-size: 10.5px;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.03em;
                background: #DCE5ED;
                color: #1E293B;
                padding: 2.5px 8px;
                border-radius: 4px;
                line-height: 1.25;
                transition: background 0.2s ease, color 0.2s ease;
            }
            #<?php echo esc_attr($uid); ?> .rprop-art-cat:hover {
                background: #008B94;
                color: #FFFFFF;
            }

            /* Tanggal Rilis (DD/MM/YYYY) */
            #<?php echo esc_attr($uid); ?> .rprop-art-date {
                font-size: 11px;
                font-weight: 500;
                color: #64748B;
                letter-spacing: 0.02em;
                line-height: 1.2;
            }

            /* Judul Artikel (Maksimal 2 Baris, Pas Sejajar dengan Tinggi Foto) */
            #<?php echo esc_attr($uid); ?> .rprop-art-title {
                margin: 0;
                font-size: 15px;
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
            #<?php echo esc_attr($uid); ?> .rprop-art-title a {
                color: inherit;
            }
            #<?php echo esc_attr($uid); ?> .rprop-art-item:hover .rprop-art-title {
                color: #008B94;
            }

            /* Tombol "MORE ARTICLES" (Pill di Tengah) */
            #<?php echo esc_attr($uid); ?> .rprop-art-btn-wrap {
                display: flex;
                justify-content: center;
                margin-top: 32px;
                margin-bottom: 4px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-art-more-btn {
                background: #CBD5E1;
                color: #1E293B;
                font-size: 12.5px;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.06em;
                padding: 11px 36px;
                border-radius: 50px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                transition: background 0.2s ease, color 0.2s ease, transform 0.2s ease;
            }
            #<?php echo esc_attr($uid); ?> .rprop-art-more-btn:hover {
                background: #008B94;
                color: #FFFFFF;
                transform: translateY(-1px);
            }

            /* ----------------------------------------------------------
               BAGIAN KANAN: WIDGET #TOPICS (TOP 10 TAGS DINAMIS)
               ---------------------------------------------------------- */
            #<?php echo esc_attr($uid); ?> .rprop-topics-box {
                background: #CBD5E1;
                border-radius: 6px;
                padding: 24px 22px;
                box-sizing: border-box;
            }

            /* Header #TOPICS dengan Ikon Tag */
            #<?php echo esc_attr($uid); ?> .rprop-topics-header {
                display: flex;
                align-items: center;
                gap: 10px;
                margin-bottom: 20px;
                color: #0F172A;
            }
            #<?php echo esc_attr($uid); ?> .rprop-topics-icon {
                width: 24px;
                height: 24px;
                fill: #0F172A;
                flex-shrink: 0;
            }
            #<?php echo esc_attr($uid); ?> .rprop-topics-title {
                margin: 0;
                font-size: 21px;
                font-weight: 700;
                font-style: italic;
                letter-spacing: -0.02em;
                color: #0F172A;
            }

            /* Daftar 10 Tags */
            #<?php echo esc_attr($uid); ?> .rprop-topics-list {
                list-style: none;
                margin: 0;
                padding: 0;
                display: flex;
                flex-direction: column;
            }
            #<?php echo esc_attr($uid); ?> .rprop-topics-item {
                border-bottom: 1.5px solid rgba(255, 255, 255, 0.75);
                padding: 10px 0;
            }
            #<?php echo esc_attr($uid); ?> .rprop-topics-item:first-child {
                padding-top: 2px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-topics-item:last-child {
                border-bottom: none;
                padding-bottom: 2px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-topics-link {
                display: flex;
                align-items: baseline;
                gap: 8px;
                color: #0F172A;
                font-size: 14.5px;
                font-weight: 600; /* Tidak terlalu tebal */
                font-style: italic;
                line-height: 1.35;
                transition: color 0.2s ease, transform 0.2s ease;
            }
            #<?php echo esc_attr($uid); ?> .rprop-topics-link:hover {
                color: #008B94;
                transform: translateX(3px);
            }
            #<?php echo esc_attr($uid); ?> .rprop-topics-num {
                font-weight: 600;
                font-style: normal;
                flex-shrink: 0;
                color: #334155;
            }
            #<?php echo esc_attr($uid); ?> .rprop-topics-name {
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            /* Fallback Kosong */
            #<?php echo esc_attr($uid); ?> .rprop-empty-text {
                font-size: 13px;
                color: #64748B;
                margin: 0;
                font-style: italic;
            }

            /* ==========================================================
               RESPONSIF: TABLET (Maks. 1024px) & MOBILE (Maks. 767px)
               - Widget #TOPICS Disembunyikan Khusus di Tablet & Mobile
               ========================================================== */
            @media (max-width: 1024px) {
                #<?php echo esc_attr($uid); ?> .rprop-hp-container {
                    grid-template-columns: 1fr;
                    gap: 0;
                }
                #<?php echo esc_attr($uid); ?> .rprop-topics-box {
                    display: none !important;
                }
                #<?php echo esc_attr($uid); ?> .rprop-art-grid {
                    column-gap: 24px;
                    row-gap: 22px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-art-thumb {
                    width: 114px;
                    height: 72px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-art-meta {
                    gap: 6px;
                    flex-wrap: nowrap;
                    white-space: nowrap;
                }
                #<?php echo esc_attr($uid); ?> .rprop-art-cat {
                    font-size: 9.5px;
                    padding: 2px 6px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-art-date {
                    font-size: 10px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-art-title {
                    font-size: 14.5px;
                    line-height: 1.35;
                }
            }

            @media (max-width: 767px) {
                #<?php echo esc_attr($uid); ?> .rprop-art-grid {
                    grid-template-columns: 1fr;
                    row-gap: 16px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-art-item {
                    gap: 12px;
                    align-items: flex-start;
                }
                #<?php echo esc_attr($uid); ?> .rprop-art-thumb {
                    width: 105px;
                    height: 68px;
                    flex-shrink: 0;
                }
                #<?php echo esc_attr($uid); ?> .rprop-art-body {
                    gap: 3px;
                }
                /* Baris Meta Mobile: Font presisi & selalu 1 baris agar foto dan judul sejajar */
                #<?php echo esc_attr($uid); ?> .rprop-art-meta {
                    display: flex;
                    align-items: center;
                    gap: 6px;
                    flex-wrap: nowrap; /* Mencegah tanggal melompat ke baris ke-2 */
                    white-space: nowrap;
                    margin-bottom: 2px;
                }
                /* Badge Label Kategori di Mobile */
                #<?php echo esc_attr($uid); ?> .rprop-art-cat {
                    font-size: 9px;
                    padding: 1.5px 6px;
                    letter-spacing: 0.02em;
                    line-height: 1.2;
                    flex-shrink: 0;
                }
                /* Tanggal di Mobile */
                #<?php echo esc_attr($uid); ?> .rprop-art-date {
                    font-size: 9.5px;
                    letter-spacing: 0.01em;
                    line-height: 1.2;
                    flex-shrink: 0;
                }
                /* Judul Artikel di Mobile */
                #<?php echo esc_attr($uid); ?> .rprop-art-title {
                    font-size: 13.5px;
                    line-height: 1.32;
                }
                #<?php echo esc_attr($uid); ?> .rprop-hp-divider-top {
                    margin: 0 0 18px 0;
                }
                #<?php echo esc_attr($uid); ?> .rprop-hp-divider-bottom {
                    margin: 18px 0 0 0;
                }
            }
        </style>

        <div class="rprop-hp-wrap" id="<?php echo esc_attr($uid); ?>">
            <div class="rprop-hp-container">
                
                <!-- KOLOM KIRI: 8 ARTIKEL GRID -->
                <div class="rprop-hp-articles">
                    <?php if ($posts_query->have_posts()) : ?>
                        <!-- GARIS AKSEN TOSKA (ATAS GRID) -->
                        <div class="rprop-hp-divider rprop-hp-divider-top"></div>

                        <!-- 1. GRID 8 ARTIKEL (2 KOLOM x 4 BARIS) -->
                        <div class="rprop-art-grid">
                            <?php while ($posts_query->have_posts()) : $posts_query->the_post(); ?>
                                <?php rprop_render_article_card(get_the_ID()); ?>
                            <?php endwhile; ?>
                        </div>

                        <!-- 2. TOMBOL "MORE ARTICLES" -->
                        <div class="rprop-art-btn-wrap">
                            <a href="<?php echo esc_url($more_url); ?>" class="rprop-art-more-btn">
                                MORE ARTICLES
                            </a>
                        </div>

                        <!-- GARIS AKSEN TOSKA (BAWAH TOMBOL) -->
                        <div class="rprop-hp-divider rprop-hp-divider-bottom"></div>

                    <?php else : ?>
                        <p class="rprop-empty-text">Belum ada artikel yang dipublikasikan.</p>
                    <?php endif; 
                    wp_reset_postdata();
                    ?>
                </div>

                <!-- KOLOM KANAN: WIDGET #TOPICS (TOP 10 TAGS) -->
                <aside class="rprop-topics-box">
                    <div class="rprop-topics-header">
                        <!-- Icon Tag SVG -->
                        <svg class="rprop-topics-icon" viewBox="0 0 24 24">
                            <path d="M21.41 11.58l-9-9C12.05 2.22 11.55 2 11 2H4c-1.1 0-2 .9-2 2v7c0 .55.22 1.05.59 1.42l9 9c.36.36.86.58 1.41.58.55 0 1.05-.22 1.41-.59l7-7c.37-.36.59-.86.59-1.41 0-.55-.23-1.06-.59-1.42zM5.5 7C4.67 7 4 6.33 4 5.5S4.67 4 5.5 4 7 4.67 7 5.5 6.33 7 5.5 7z"/>
                        </svg>
                        <h3 class="rprop-topics-title">#TOPICS</h3>
                    </div>

                    <?php if (!empty($top_tags) && !is_wp_error($top_tags)) : ?>
                        <ol class="rprop-topics-list">
                            <?php 
                            $idx = 1;
                            foreach ($top_tags as $tag_item) : 
                                $tag_link = get_tag_link($tag_item->term_id);
                            ?>
                                <li class="rprop-topics-item">
                                    <a href="<?php echo esc_url($tag_link); ?>" class="rprop-topics-link" title="<?php echo esc_attr($tag_item->name . ' (' . $tag_item->count . ' artikel)'); ?>">
                                        <span class="rprop-topics-num"><?php echo $idx; ?>.</span>
                                        <span class="rprop-topics-name"><?php echo esc_html($tag_item->name); ?></span>
                                    </a>
                                </li>
                            <?php 
                                $idx++;
                            endforeach; 
                            ?>
                        </ol>
                    <?php else : ?>
                        <p class="rprop-empty-text">Belum ada tags artikel.</p>
                    <?php endif; ?>
                </aside>

            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/* ==========================================================================
   DAFTARKAN SHORTCODE UNTUK ELEMENTOR / WPCODE
   - [rprop_home_posts] atau [rprop_blog_grid]
   ========================================================================== */
add_shortcode('rprop_home_posts', 'rprop_render_home_posts');
add_shortcode('rprop_blog_grid', 'rprop_render_home_posts');

// Eksekusi langsung jika dipanggil via WPCode Universal Snippet
if (!isset($atts)) {
    echo rprop_render_home_posts();
}

