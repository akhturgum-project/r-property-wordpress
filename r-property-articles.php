<?php
/**
 * WPCode / Shortcode: R Property Articles Grid Catalog
 * Shortcode: [rprop_articles] atau [rprop_posts_grid]
 *
 * Deskripsi: Menampilkan katalog grid artikel (post) khusus halaman Articles.
 * - Desktop: 3 kolom | Tablet: 2 kolom | Mobile: 1 kolom.
 * - Maksimal 12 artikel per halaman dengan pagination (1, 2, 3, 4 ... >).
 * - Menampilkan Featured Image, Judul (Semi-Bold 600, maks. 2 baris ellipsis),
 *   Primary Category (Yoast / Rank Math / fallback), dan Tanggal Post.
 */

if (!defined('ABSPATH')) exit;

/* Helper: Dapatkan Primary Category dari sebuah Post (Yoast / Rank Math / Fallback) */
if (!function_exists('rprop_get_primary_category')) {
    function rprop_get_primary_category($post_id) {
        $yoast_id = get_post_meta($post_id, '_yoast_wpseo_primary_category', true);
        if (!empty($yoast_id)) {
            $term = get_term($yoast_id, 'category');
            if ($term && !is_wp_error($term)) {
                return $term;
            }
        }

        $rank_id = get_post_meta($post_id, 'rank_math_primary_category', true);
        if (!empty($rank_id)) {
            $term = get_term($rank_id, 'category');
            if ($term && !is_wp_error($term)) {
                return $term;
            }
        }

        $categories = get_the_category($post_id);
        if (!empty($categories) && !is_wp_error($categories)) {
            return $categories[0];
        }

        return false;
    }
}

if (!function_exists('rprop_render_articles_catalog')) {
    function rprop_render_articles_catalog($atts = array()) {
        $atts = shortcode_atts(array(
            'limit'      => 12,    // Maksimal 12 card post per halaman
            'category'   => '',    // Opsional: filter slug kategori spesifik
            'pagination' => 'yes', // 'yes' / 'no'
        ), $atts, 'rprop_articles');

        $limit = max(1, intval($atts['limit']));
        $show_pagination = !in_array(strtolower(trim((string)$atts['pagination'])), array('no', 'false', '0'), true);

        // Deteksi halaman pagination saat ini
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
            'post_type'           => 'post',
            'post_status'         => 'publish',
            'posts_per_page'      => $limit,
            'paged'               => $paged,
            'orderby'             => 'date',
            'order'               => 'DESC',
            'ignore_sticky_posts' => 1,
        );

        // =========================================================================
        // DETEKSI ARSIP OTOMATIS (Elementor Theme Builder / WordPress Archive)
        // Mendukung: Kategori, Tag, Taksonomi Kustom, Penulis (Author), Tanggal, Pencarian
        // =========================================================================
        $queried_obj = get_queried_object();

        if (is_category()) {
            if ($queried_obj && !empty($queried_obj->term_id)) {
                $args['cat'] = $queried_obj->term_id;
            } elseif (get_query_var('cat')) {
                $args['cat'] = get_query_var('cat');
            }
        } elseif (is_tag()) {
            if ($queried_obj && !empty($queried_obj->slug)) {
                $args['tag'] = $queried_obj->slug;
            } elseif (get_query_var('tag')) {
                $args['tag'] = get_query_var('tag');
            }
        } elseif (is_tax()) {
            if ($queried_obj && !empty($queried_obj->taxonomy) && !empty($queried_obj->slug)) {
                $args['tax_query'] = array(
                    array(
                        'taxonomy' => $queried_obj->taxonomy,
                        'field'    => 'slug',
                        'terms'    => $queried_obj->slug,
                    ),
                );
            }
        } elseif (is_author()) {
            if ($queried_obj && !empty($queried_obj->ID)) {
                $args['author'] = $queried_obj->ID;
            } elseif (get_query_var('author')) {
                $args['author'] = get_query_var('author');
            }
        } elseif (is_date()) {
            if (get_query_var('year'))  $args['year']     = get_query_var('year');
            if (get_query_var('monthnum')) $args['monthnum'] = get_query_var('monthnum');
            if (get_query_var('day'))   $args['day']      = get_query_var('day');
        } elseif (is_search()) {
            $search_q = get_search_query();
            if (!empty($search_q)) {
                $args['s'] = $search_q;
            }
        }

        // Filter kategori opsional dari shortcode manual atau parameter GET URL (?cat_slug=...)
        $cat_slug = !empty($_GET['cat_slug']) ? sanitize_text_field($_GET['cat_slug']) : sanitize_text_field($atts['category']);
        if (!empty($cat_slug)) {
            $args['category_name'] = $cat_slug;
        }

        $query = new WP_Query($args);
        $uid   = 'rprop-articles-' . wp_rand(1000, 9999);

        ob_start();
        ?>
        <style>
        /* ==========================================================
           SCOPED STYLES: R PROPERTY ARTICLES GRID CATALOG
           Palet Warna:
           - Primary:     #008B94 (Teal)
           - Text Main:   #1E293B (Dark Navy)
           - Text Muted:  #64748B (Slate)
           - Border:      #E2E8F0
           ========================================================== */
        #<?php echo esc_attr($uid); ?>.rprop-artcat-wrap {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #1E293B;
            position: relative;
            min-height: 200px;
        }
        #<?php echo esc_attr($uid); ?> * {
            box-sizing: border-box;
            text-decoration: none !important;
        }

        /* Grid Layout: Desktop 3 Kolom */
        #<?php echo esc_attr($uid); ?> .rprop-artcat-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 24px;
            width: 100%;
        }

        /* Card Artikel */
        #<?php echo esc_attr($uid); ?> .rprop-artcat-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.04);
            display: flex;
            flex-direction: column;
            transition: border-color 0.25s ease, box-shadow 0.25s ease, transform 0.25s ease;
        }
        #<?php echo esc_attr($uid); ?> .rprop-artcat-card:hover {
            border-color: rgba(0, 139, 148, 0.4);
            box-shadow: 0 10px 28px rgba(0, 139, 148, 0.08);
            transform: translateY(-2px);
        }

        /* Foto Featured Image (Atas) */
        #<?php echo esc_attr($uid); ?> .rprop-artcat-media {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 10;
            background: #CBD5E1;
            overflow: hidden;
            display: block;
        }
        #<?php echo esc_attr($uid); ?> .rprop-artcat-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.35s ease;
        }
        #<?php echo esc_attr($uid); ?> .rprop-artcat-card:hover .rprop-artcat-media img {
            transform: scale(1.03);
        }
        #<?php echo esc_attr($uid); ?> .rprop-artcat-noimg {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #CBD5E1;
            color: #64748B;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        /* Body Card (Judul + Baris Kategori & Tanggal) */
        #<?php echo esc_attr($uid); ?> .rprop-artcat-body {
            padding: 18px 18px 16px;
            display: flex;
            flex-direction: column;
            flex: 1;
            gap: 14px;
        }

        /* Judul: Semi-Bold 600, Maksimal 2 Baris dengan Ellipsis (...) */
        #<?php echo esc_attr($uid); ?> .rprop-artcat-title {
            margin: 0;
            font-size: 17px;
            font-weight: 600;
            line-height: 1.45;
            color: #1E293B;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            line-clamp: 2;
            overflow: hidden;
            text-overflow: ellipsis;
            min-height: 49px;
            transition: color 0.2s ease;
        }
        #<?php echo esc_attr($uid); ?> .rprop-artcat-title a {
            color: inherit;
        }
        #<?php echo esc_attr($uid); ?> .rprop-artcat-card:hover .rprop-artcat-title {
            color: #008B94;
        }

        /* Baris Bawah: Primary Category (Kiri) & Tanggal Post (Kanan) */
        #<?php echo esc_attr($uid); ?> .rprop-artcat-footer {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid #F1F5F9;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        #<?php echo esc_attr($uid); ?> .rprop-artcat-cat {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 6px;
            background: #E6F4F5;
            color: #008B94;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            max-width: 65%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: background 0.2s ease, color 0.2s ease;
        }
        #<?php echo esc_attr($uid); ?> a.rprop-artcat-cat:hover {
            background: #008B94;
            color: #FFFFFF;
        }
        #<?php echo esc_attr($uid); ?> .rprop-artcat-date {
            font-size: 12px;
            font-weight: 500;
            color: #64748B;
            white-space: nowrap;
            flex-shrink: 0;
        }

        /* Empty Notice */
        #<?php echo esc_attr($uid); ?> .rprop-artcat-empty {
            grid-column: 1 / -1;
            text-align: center;
            padding: 40px 20px;
            background: #F8FAFC;
            border-radius: 10px;
            border: 1px dashed #CBD5E1;
            color: #64748B;
            font-size: 14px;
            font-weight: 600;
        }

        /* Loading Overlay Spinner */
        #<?php echo esc_attr($uid); ?> .rprop-loading-overlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(3px);
            -webkit-backdrop-filter: blur(3px);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding-top: 120px;
            z-index: 50;
            border-radius: 10px;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.25s ease, visibility 0.25s ease;
        }
        #<?php echo esc_attr($uid); ?>.is-loading .rprop-loading-overlay {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }
        #<?php echo esc_attr($uid); ?> .rprop-spinner {
            width: 44px;
            height: 44px;
            border: 4px solid #E2E8F0;
            border-top-color: #008B94;
            border-radius: 50%;
            animation: rpropArtSpin 0.75s linear infinite;
        }
        @keyframes rpropArtSpin { to { transform: rotate(360deg); } }

        /* Pagination (Maksimal 4 Angka + Navigasi >) */
        #<?php echo esc_attr($uid); ?> .rprop-pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin: 40px auto 16px auto;
            padding: 0;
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
            font-size: 14px;
            font-weight: 600;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            cursor: pointer;
        }
        #<?php echo esc_attr($uid); ?> .rprop-page-btn { padding: 0 12px; }
        #<?php echo esc_attr($uid); ?> .rprop-page-nav { width: 40px; }
        #<?php echo esc_attr($uid); ?> .rprop-page-btn:hover,
        #<?php echo esc_attr($uid); ?> .rprop-page-nav:hover {
            border-color: #008B94;
            color: #008B94;
            background: #E6F4F5;
            transform: translateY(-1px);
        }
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

        /* ==========================================================
           RESPONSIVE: TABLET (2 Kolom) & MOBILE (1 Kolom)
           ========================================================== */
        @media (max-width: 1024px) {
            #<?php echo esc_attr($uid); ?> .rprop-artcat-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 20px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-artcat-title {
                font-size: 16px;
                min-height: 46px;
            }
        }

        @media (max-width: 767px) {
            #<?php echo esc_attr($uid); ?> .rprop-artcat-grid {
                grid-template-columns: 1fr;
                gap: 18px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-artcat-body {
                padding: 15px;
                gap: 12px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-artcat-title {
                font-size: 15.5px;
                min-height: auto;
            }
            #<?php echo esc_attr($uid); ?> .rprop-pagination {
                gap: 6px;
                margin-top: 28px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-page-btn,
            #<?php echo esc_attr($uid); ?> .rprop-page-nav {
                min-width: 36px;
                height: 36px;
                font-size: 13px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-page-nav { width: 36px; }
        }
        </style>

        <div class="rprop-artcat-wrap" id="<?php echo esc_attr($uid); ?>">
            <div class="rprop-loading-overlay" aria-hidden="true">
                <div class="rprop-spinner"></div>
            </div>

            <div class="rprop-artcat-grid">
                <?php
                if ($query->have_posts()) :
                    while ($query->have_posts()) : $query->the_post();
                        $post_id     = get_the_ID();
                        $title       = get_the_title();
                        $permalink   = get_permalink();
                        $date        = get_the_time('d/m/Y', $post_id);
                        $thumb_url   = get_the_post_thumbnail_url($post_id, 'medium_large');
                        $primary_cat = rprop_get_primary_category($post_id);
                        $cat_name    = $primary_cat ? $primary_cat->name : 'Article';
                        $cat_link    = $primary_cat ? get_category_link($primary_cat->term_id) : '';
                ?>
                    <article class="rprop-artcat-card">
                        <a href="<?php echo esc_url($permalink); ?>" class="rprop-artcat-media" title="<?php echo esc_attr($title); ?>">
                            <?php if ($thumb_url) : ?>
                                <img src="<?php echo esc_url($thumb_url); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy">
                            <?php else : ?>
                                <div class="rprop-artcat-noimg">NO IMAGE</div>
                            <?php endif; ?>
                        </a>

                        <div class="rprop-artcat-body">
                            <h3 class="rprop-artcat-title">
                                <a href="<?php echo esc_url($permalink); ?>" title="<?php echo esc_attr($title); ?>">
                                    <?php echo esc_html($title); ?>
                                </a>
                            </h3>

                            <div class="rprop-artcat-footer">
                                <?php if (!empty($cat_link)) : ?>
                                    <a href="<?php echo esc_url($cat_link); ?>" class="rprop-artcat-cat"><?php echo esc_html($cat_name); ?></a>
                                <?php else : ?>
                                    <span class="rprop-artcat-cat"><?php echo esc_html($cat_name); ?></span>
                                <?php endif; ?>
                                <span class="rprop-artcat-date"><?php echo esc_html($date); ?></span>
                            </div>
                        </div>
                    </article>
                <?php
                    endwhile;
                    wp_reset_postdata();
                else :
                ?>
                    <div class="rprop-artcat-empty">
                        Belum ada artikel yang tersedia saat ini.
                    </div>
                <?php endif; ?>
            </div>

            <?php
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
                            $end_page   = $total_pages;
                            $start_page = $end_page - 3;
                        }
                    }
                }

                $get_page_link = function($num) {
                    return esc_url(get_pagenum_link($num));
                };
            ?>
                <nav class="rprop-pagination" aria-label="Navigasi Halaman Artikel">
                    <?php if ($current_page > 1) : ?>
                        <a href="<?php echo $get_page_link($current_page - 1); ?>" class="rprop-page-nav" title="Halaman Sebelumnya" aria-label="Halaman Sebelumnya">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                        </a>
                    <?php endif; ?>

                    <?php if ($start_page > 1) : ?>
                        <a href="<?php echo $get_page_link(1); ?>" class="rprop-page-btn <?php echo ($current_page === 1) ? 'is-current' : ''; ?>">1</a>
                        <?php if ($start_page > 2) : ?>
                            <span class="rprop-page-dots" aria-hidden="true">&hellip;</span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for ($i = $start_page; $i <= $end_page; $i++) : ?>
                        <?php if ($start_page > 1 && $i === 1) continue; ?>
                        <a href="<?php echo $get_page_link($i); ?>" class="rprop-page-btn <?php echo ($i === $current_page) ? 'is-current' : ''; ?>" <?php echo ($i === $current_page) ? 'aria-current="page"' : ''; ?>>
                            <?php echo esc_html($i); ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($end_page < $total_pages) : ?>
                        <span class="rprop-page-dots" aria-hidden="true">&hellip;</span>
                    <?php endif; ?>

                    <?php if ($current_page < $total_pages) : ?>
                        <a href="<?php echo $get_page_link($current_page + 1); ?>" class="rprop-page-nav" title="Halaman Selanjutnya" aria-label="Halaman Selanjutnya">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>

        <!-- JAVASCRIPT: LIVE PAGINATION IN-PAGE -->
        <script>
        (function() {
            window.rpropInitArticles = function(targetRoot) {
                var root = targetRoot || document.getElementById('<?php echo esc_js($uid); ?>');
                if (!root) return;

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
                                var newWrap = doc.querySelector('.rprop-artcat-wrap');
                                if (newWrap) {
                                    root.innerHTML = newWrap.innerHTML;
                                    window.rpropInitArticles(root);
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
                            .catch(function() {
                                window.location.href = targetUrl;
                            })
                            .finally(function() {
                                root.classList.remove('is-loading');
                            });
                    };
                });
            };
            window.rpropInitArticles();
        })();
        </script>
        <?php
        return ob_get_clean();
    }
}

/* ==========================================================================
   DAFTARKAN SHORTCODE UNTUK ELEMENTOR / WPCODE
   - [rprop_articles] atau [rprop_posts_grid]
   - Kompatibel langsung dengan WPCode [wpcode id="..."]
   ========================================================================== */
add_shortcode('rprop_articles', 'rprop_render_articles_catalog');
add_shortcode('rprop_posts_grid', 'rprop_render_articles_catalog');

$passed_atts = array();
if (isset($attributes) && is_array($attributes)) {
    $passed_atts = array_merge($passed_atts, $attributes);
}
if (isset($atts) && is_array($atts)) {
    $passed_atts = array_merge($passed_atts, $atts);
}
foreach (array('limit', 'category', 'pagination') as $param) {
    if (isset($$param) && !empty($$param)) {
        $passed_atts[$param] = $$param;
    }
}

echo rprop_render_articles_catalog($passed_atts);

