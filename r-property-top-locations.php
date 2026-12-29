<?php
/**
 * WPCode Snippet: R Property Top Locations (3 Grid Cards with Flip & Counter)
 * 
 */

if (!defined('ABSPATH')) exit;

if (!function_exists('rprop_render_top_locations')) {
    function rprop_render_top_locations($atts = array()) {
        
        // Data 3 Top Locations
        $locations_data = array(
            array(
                'slug'        => 'sanur',
                'name'        => 'SANUR',
                'img'         => 'https://property-r.com/wp-content/uploads/2025/04/Pantai_Sanur_di_timur_kota_Denpasar.jpeg.jpeg',
                'desc'        => 'A tranquil seaside haven in southeast Bali known for calm sunrise beaches, cycling paths, international schools, and a laid-back lifestyle blending timeless coastal charm with premium villas.',
            ),
            array(
                'slug'        => 'ubud',
                'name'        => 'UBUD',
                'img'         => 'https://property-r.com/wp-content/uploads/2024/05/ubud-villa-157.jpg',
                'desc'        => "Bali's cultural and spiritual heartland, surrounded by lush rainforests and cascading rice terraces. Famous for world-class wellness retreats, artistic heritage, and serene luxury jungle estates.",
            ),
            array(
                'slug'        => 'seminyak',
                'name'        => 'SEMINYAK',
                'img'         => 'https://property-r.com/wp-content/uploads/2024/03/seminyak-28.jpg',
                'desc'        => 'The vibrant epicenter of luxury living, dining, and sunset beach clubs. Seminyak offers prime investment opportunities with high rental yields and chic, contemporary architectural villas.',
            ),
        );

        // Hitung listing dinamis dari taxonomy 'location'
        foreach ($locations_data as $key => $loc) {
            $count = 0;
            if (taxonomy_exists('location')) {
                $term = get_term_by('slug', $loc['slug'], 'location');
                if (!$term) {
                    $term = get_term_by('name', $loc['name'], 'location');
                }
                if ($term && !is_wp_error($term)) {
                    $count = (int)$term->count;
                }
            }

            // Fallback WP_Query akurat jika term count belum sinkron
            if ($count === 0) {
                $query_args = array(
                    'post_type'              => 'property',
                    'post_status'            => 'publish',
                    'posts_per_page'         => 1,
                    'no_found_rows'          => false,
                    'fields'                 => 'ids',
                    'update_post_meta_cache' => false,
                    'update_post_term_cache' => false,
                    'tax_query'              => array(
                        array(
                            'taxonomy' => 'location',
                            'field'    => 'slug',
                            'terms'    => array($loc['slug']),
                        )
                    )
                );
                $q = new WP_Query($query_args);
                $count = $q->found_posts;
            }

            $locations_data[$key]['count'] = $count;

            // Link ke arsip filter lokasi
            $locations_data[$key]['link'] = home_url('/?post_type=property&rprop_search=1&location=' . urlencode($loc['slug']));
        }

        $uid = 'rprop_loc_' . wp_rand(1000, 9999);

        ob_start();
        ?>
        <style>
            /* ==========================================================
               SCOPED STYLES: R PROPERTY TOP LOCATIONS
               Palet Brand:
               - Toska Aksen: #008B94
               - Navy Teks:   #1E293B
               - Kartu Sisi:  #FFFFFF & #1E293B
               ========================================================== */
            #<?php echo esc_attr($uid); ?>.rprop-locations-wrap {
                width: 100%;
                max-width: 1200px;
                margin: 0 auto;
                box-sizing: border-box;
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
                perspective: 1200px;
            }
            #<?php echo esc_attr($uid); ?> * {
                box-sizing: border-box;
                text-decoration: none !important;
            }

            /* Grid 3 Kolom */
            #<?php echo esc_attr($uid); ?> .rprop-loc-grid {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 32px; /* Gap diperbanyak untuk estetika lebih lapang */
                width: 100%;
            }

            /* Container Kartu 3D Flip */
            #<?php echo esc_attr($uid); ?> .rprop-loc-card {
                position: relative;
                width: 100%;
                min-width: 0;
                aspect-ratio: 1 / 1.08; /* Sedikit lebih tinggi dari kotak untuk proporsi pas */
                min-height: 340px;
                background: transparent;
                perspective: 1200px;
                cursor: pointer;
            }

            /* Inner Wrapper dengan Animasi Flip Lembaran Buku */
            #<?php echo esc_attr($uid); ?> .rprop-loc-card-inner {
                position: relative;
                width: 100%;
                height: 100%;
                text-align: left;
                transition: transform 0.75s cubic-bezier(0.4, 0, 0.2, 1);
                transform-style: preserve-3d;
                border-radius: 12px;
                box-shadow: 0 10px 28px rgba(0, 0, 0, 0.1);
            }

            /* Trigger Flip Saat Hover di Desktop atau Klik di Mobile */
            #<?php echo esc_attr($uid); ?> .rprop-loc-card:hover .rprop-loc-card-inner,
            #<?php echo esc_attr($uid); ?> .rprop-loc-card.is-flipped .rprop-loc-card-inner {
                transform: rotateY(-180deg);
                box-shadow: 0 16px 36px rgba(0, 139, 148, 0.22);
            }

            /* Sisi Muka (Front & Back) */
            #<?php echo esc_attr($uid); ?> .rprop-loc-face {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                -webkit-backface-visibility: hidden;
                backface-visibility: hidden;
                border-radius: 12px;
                overflow: hidden;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                padding: 24px 26px;
            }

            /* ==========================================================
               1. SISI DEPAN (NORMAL DISPLAY)
               ========================================================== */
            #<?php echo esc_attr($uid); ?> .rprop-loc-front {
                background-color: #1E293B;
                color: #FFFFFF;
                transform: rotateY(0deg);
            }

            /* Background Foto Asli */
            #<?php echo esc_attr($uid); ?> .rprop-loc-bg-img {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                object-fit: cover;
                z-index: 1;
                transition: transform 0.6s ease;
            }
            #<?php echo esc_attr($uid); ?> .rprop-loc-card:hover .rprop-loc-bg-img {
                transform: scale(1.05);
            }

            /* Overlay Transparan (Sangat Tipis / Minimal agar foto terlihat jernih) */
            #<?php echo esc_attr($uid); ?> .rprop-loc-overlay {
                position: absolute;
                inset: 0;
                background: linear-gradient(
                    180deg,
                    rgba(0, 0, 0, 0.28) 0%,
                    rgba(0, 138, 148, 0.20) 40%,
                    rgba(15, 23, 42, 0.20) 100%
                );
                z-index: 2;
                transition: opacity 0.3s ease;
            }

            /* Header Depan: Counter Angka Listing di Kanan Atas */
            #<?php echo esc_attr($uid); ?> .rprop-loc-top {
                position: relative;
                z-index: 3;
                display: flex;
                justify-content: flex-end;
                align-items: flex-start;
                width: 100%;
            }

            #<?php echo esc_attr($uid); ?> .rprop-loc-counter {
                font-size: 32px;
                font-weight: 600; /* Semi-bold */
                color: #FFFFFF;
                line-height: 1;
                letter-spacing: -0.02em;
                text-shadow: 0 2px 8px rgba(0, 0, 0, 0.55);
                display: inline-flex;
                align-items: baseline;
            }
            #<?php echo esc_attr($uid); ?> .rprop-loc-plus {
                font-size: 26px;
                font-weight: 600; /* Semi-bold */
                color: #2DD4BF; /* Toska cerah */
                margin-left: 2px;
                text-shadow: 0 2px 8px rgba(0, 0, 0, 0.55);
            }

            /* Footer Depan: Nama Lokasi di Kiri Bawah */
            #<?php echo esc_attr($uid); ?> .rprop-loc-bottom {
                position: relative;
                z-index: 3;
            }

            #<?php echo esc_attr($uid); ?> .rprop-loc-name {
                margin: 0;
                font-size: 32px;
                font-weight: 600; /* Semi-bold */
                text-transform: uppercase;
                letter-spacing: 0.05em;
                color: #FFFFFF;
                line-height: 1.1;
                text-shadow: 0 2px 10px rgba(0, 0, 0, 0.6);
            }

            /* ==========================================================
               2. SISI BELAKANG (HOVER DISPLAY - LEMBARAN KERTAS)
               ========================================================== */
            #<?php echo esc_attr($uid); ?> .rprop-loc-back {
                background: linear-gradient(135deg, #1E293B 0%, #173847 60%, #008B94 100%);
                color: #FFFFFF;
                transform: rotateY(180deg);
                border: 1px solid rgba(0, 139, 148, 0.4);
                box-shadow: inset 0 0 60px rgba(0, 0, 0, 0.2);
            }

            #<?php echo esc_attr($uid); ?> .rprop-loc-back-top {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 8px;
                width: 100%;
                border-bottom: 1px solid rgba(255, 255, 255, 0.15);
                padding-bottom: 10px;
                white-space: nowrap;
            }

            /* Tag "LOCATION OVERVIEW" */
            #<?php echo esc_attr($uid); ?> .rprop-loc-back-tag {
                font-size: 10.5px;
                font-weight: 600;
                letter-spacing: 0.08em;
                text-transform: uppercase;
                color: #2DD4BF;
                white-space: nowrap;
                flex-shrink: 0;
            }

            /* Counter "6+ Listings" */
            #<?php echo esc_attr($uid); ?> .rprop-loc-back-counter {
                font-size: 18px;
                font-weight: 600;
                color: #FFFFFF;
                line-height: 1;
                letter-spacing: -0.01em;
                display: inline-flex;
                align-items: baseline;
                gap: 2px;
                white-space: nowrap;
                flex-shrink: 0;
            }

            #<?php echo esc_attr($uid); ?> .rprop-loc-back-num {
                font-weight: 600;
            }

            #<?php echo esc_attr($uid); ?> .rprop-loc-back-plus {
                font-size: 14.5px;
                font-weight: 600;
                color: #2DD4BF;
            }

            /* Deskripsi Singkat ~200 Karakter */
            #<?php echo esc_attr($uid); ?> .rprop-loc-desc-wrap {
                margin: auto 0;
                padding: 8px 0;
            }

            #<?php echo esc_attr($uid); ?> .rprop-loc-desc {
                margin: 0;
                font-size: 16px; /* Desktop: 16px */
                font-weight: 500;
                line-height: 1.45;
                color: #F8FAFC;
                letter-spacing: -0.01em;
                display: -webkit-box;
                -webkit-line-clamp: 5;
                -webkit-box-orient: vertical;
                line-clamp: 5;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            /* Footer Belakang: Link CTA "EXPLORE SANUR ->" */
            #<?php echo esc_attr($uid); ?> .rprop-loc-back-footer {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding-top: 10px;
                border-top: 1px solid rgba(255, 255, 255, 0.15);
            }

            #<?php echo esc_attr($uid); ?> .rprop-loc-cta-link {
                color: #FFFFFF;
                font-size: 12.5px; /* Desktop: 12.5px */
                font-weight: 600;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                display: inline-flex;
                align-items: center;
                gap: 6px;
                transition: color 0.2s ease, transform 0.2s ease;
            }
            #<?php echo esc_attr($uid); ?> .rprop-loc-card:hover .rprop-loc-cta-link {
                color: #2DD4BF;
                transform: translateX(3px);
            }
            #<?php echo esc_attr($uid); ?> .rprop-loc-cta-arrow {
                width: 13px;
                height: 13px;
                fill: currentColor;
            }

            /* ==========================================================
               RESPONSIF: TABLET (TETAP 3 KOLOM) & MOBILE (1 KOLOM)
               - Penyesuaian Font Size Berjenjang: Desktop > Tablet > Mobile
               ========================================================== */
            @media (min-width: 768px) and (max-width: 1024px) {
                #<?php echo esc_attr($uid); ?> .rprop-loc-grid {
                    grid-template-columns: repeat(3, minmax(0, 1fr));
                    gap: 16px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-card {
                    aspect-ratio: 1 / 1.18;
                    min-height: 290px;
                    min-width: 0;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-face {
                    padding: 16px 14px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-name {
                    font-size: 20px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-counter {
                    font-size: 22px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-plus {
                    font-size: 18px;
                }

                /* Font Belakang Tablet (Diturunkan dari Desktop) */
                #<?php echo esc_attr($uid); ?> .rprop-loc-back-top {
                    padding-bottom: 8px;
                    gap: 4px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-back-tag {
                    font-size: 9.5px;
                    letter-spacing: 0.05em;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-back-counter {
                    font-size: 13.5px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-back-plus {
                    font-size: 11.5px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-desc-wrap {
                    padding: 4px 0;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-desc {
                    font-size: 11.5px; /* Diturunkan agar teks deskripsi 200 karakter tampil utuh tanpa terpotong */
                    line-height: 1.4;
                    -webkit-line-clamp: 8;
                    line-clamp: 8;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-back-footer {
                    padding-top: 8px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-cta-link {
                    font-size: 11px;
                    letter-spacing: 0.03em;
                    gap: 5px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-cta-arrow {
                    width: 11px;
                    height: 11px;
                }
            }

            @media (max-width: 767px) {
                #<?php echo esc_attr($uid); ?>.rprop-locations-wrap {
                    width: 100%;
                    max-width: 100%;
                    box-sizing: border-box;
                }

                #<?php echo esc_attr($uid); ?> .rprop-loc-grid {
                    display: grid;
                    grid-template-columns: minmax(0, 1fr);
                    gap: 20px;
                    width: 100%;
                    max-width: 100%;
                    box-sizing: border-box;
                }

                #<?php echo esc_attr($uid); ?> .rprop-loc-card {
                    width: 100% !important;
                    max-width: 100% !important;
                    min-width: 0 !important;
                    height: 290px;
                    min-height: 290px;
                    aspect-ratio: auto !important;
                    margin: 0 !important;
                    box-sizing: border-box !important;
                }

                #<?php echo esc_attr($uid); ?> .rprop-loc-card-inner {
                    width: 100% !important;
                    height: 100% !important;
                    max-width: 100% !important;
                    box-sizing: border-box !important;
                }

                #<?php echo esc_attr($uid); ?> .rprop-loc-face {
                    width: 100% !important;
                    height: 100% !important;
                    max-width: 100% !important;
                    box-sizing: border-box !important;
                    padding: 20px 20px;
                }

                #<?php echo esc_attr($uid); ?> .rprop-loc-counter {
                    font-size: 24px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-plus {
                    font-size: 20px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-name {
                    font-size: 22px;
                }

                /* Font Belakang Mobile (Diturunkan Lagi dari Tablet) */
                #<?php echo esc_attr($uid); ?> .rprop-loc-back-top {
                    padding-bottom: 7px;
                    gap: 4px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-back-tag {
                    font-size: 8.5px;
                    letter-spacing: 0.04em;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-back-counter {
                    font-size: 12.5px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-back-plus {
                    font-size: 11px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-desc {
                    font-size: 12.5px;
                    line-height: 1.45;
                    -webkit-line-clamp: 5;
                    line-clamp: 5;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-back-footer {
                    padding-top: 8px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-cta-link {
                    font-size: 10px;
                    letter-spacing: 0.02em;
                    gap: 4px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-loc-cta-arrow {
                    width: 10px;
                    height: 10px;
                }
            }
        </style>

        <div class="rprop-locations-wrap" id="<?php echo esc_attr($uid); ?>">
            <div class="rprop-loc-grid">
                <?php foreach ($locations_data as $loc) : ?>
                    <div class="rprop-loc-card" data-url="<?php echo esc_url($loc['link']); ?>" tabindex="0" role="link" aria-label="<?php echo esc_attr($loc['name']); ?>">
                        <div class="rprop-loc-card-inner">
                            
                            <!-- 1. SISI DEPAN (NORMAL DISPLAY) -->
                            <div class="rprop-loc-face rprop-loc-front">
                                <img src="<?php echo esc_url($loc['img']); ?>" alt="<?php echo esc_attr($loc['name']); ?>" class="rprop-loc-bg-img" loading="lazy" decoding="async">
                                <div class="rprop-loc-overlay"></div>

                                <!-- Counter Angka Listing di Kanan Atas -->
                                <div class="rprop-loc-top">
                                    <div class="rprop-loc-counter">
                                        <span class="rprop-count-number" data-target="<?php echo esc_attr($loc['count']); ?>">0</span>
                                        <span class="rprop-loc-plus">+</span>
                                    </div>
                                </div>

                                <!-- Nama Lokasi di Kiri Bawah -->
                                <div class="rprop-loc-bottom">
                                    <h3 class="rprop-loc-name"><?php echo esc_html($loc['name']); ?></h3>
                                </div>
                            </div>

                            <!-- 2. SISI BELAKANG (HOVER DISPLAY - GANTI LEMBARAN) -->
                            <div class="rprop-loc-face rprop-loc-back">
                                <div class="rprop-loc-back-top">
                                    <span class="rprop-loc-back-tag">LOCATION OVERVIEW</span>
                                    <div class="rprop-loc-back-counter">
                                        <span class="rprop-loc-back-num"><?php echo esc_html($loc['count']); ?></span>
                                        <span class="rprop-loc-back-plus">+ Listings</span>
                                    </div>
                                </div>

                                <!-- Deskripsi Singkat ~200 Karakter -->
                                <div class="rprop-loc-desc-wrap">
                                    <p class="rprop-loc-desc">
                                        <?php echo esc_html($loc['desc']); ?>
                                    </p>
                                </div>

                                <!-- Footer Belakang: Link CTA -->
                                <div class="rprop-loc-back-footer">
                                    <span class="rprop-loc-cta-link">
                                        Explore <?php echo esc_html(ucfirst(strtolower($loc['name']))); ?>
                                        <svg class="rprop-loc-cta-arrow" viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </span>
                                </div>
                            </div>

                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <script>
        (function() {
            var root = document.getElementById('<?php echo esc_js($uid); ?>');
            if (!root) return;

            // 1. Animasi Counting Angka Menggunakan IntersectionObserver
            var counters = root.querySelectorAll('.rprop-count-number');
            var animated = false;

            function runCounters() {
                if (animated) return;
                animated = true;

                counters.forEach(function(el) {
                    var target = parseInt(el.getAttribute('data-target'), 10) || 0;
                    if (target <= 0) {
                        el.textContent = '0';
                        return;
                    }
                    var duration = 1500; // 1.5 detik
                    var startTime = null;

                    function step(timestamp) {
                        if (!startTime) startTime = timestamp;
                        var progress = Math.min((timestamp - startTime) / duration, 1);
                        // Easing outQuad
                        var current = Math.floor(progress * (2 - progress) * target);
                        el.textContent = current;
                        if (progress < 1) {
                            window.requestAnimationFrame(step);
                        } else {
                            el.textContent = target;
                        }
                    }
                    window.requestAnimationFrame(step);
                });
            }

            if ('IntersectionObserver' in window) {
                var observer = new IntersectionObserver(function(entries) {
                    entries.forEach(function(entry) {
                        if (entry.isIntersecting) {
                            runCounters();
                            observer.disconnect();
                        }
                    });
                }, { threshold: 0.25 });
                observer.observe(root);
            } else {
                runCounters();
            }

            // 2. Interaksi Klik / Touch di Mobile
            var cards = root.querySelectorAll('.rprop-loc-card');
            cards.forEach(function(card) {
                card.addEventListener('click', function(e) {
                    var url = this.getAttribute('data-url');
                    // Jika layar sentuh mobile, tap pertama flip, tap kedua atau tap link buka URL
                    if (window.innerWidth <= 992) {
                        if (!this.classList.contains('is-flipped')) {
                            cards.forEach(function(c) { if (c !== card) c.classList.remove('is-flipped'); });
                            this.classList.add('is-flipped');
                            return;
                        }
                    }
                    if (url) {
                        window.location.href = url;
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
   - [rprop_top_locations]
   ========================================================================== */
add_shortcode('rprop_top_locations', 'rprop_render_top_locations');

// Eksekusi langsung jika dipanggil via WPCode Universal Snippet
if (!isset($atts)) {
    echo rprop_render_top_locations();
}

