<?php
/**
 * WPCode Snippet: R Property Video Tour (Framed Multi-Platform Embed)
 *
 * Shortcode: [rprop_video] atau [rprop_video_tour]
 * Deskripsi: Menampilkan video tour properti dalam frame rapi dan responsif.
 *            Auto-detect platform & rasio:
 *            - YouTube (16:9 Lite Embed - klik baru load)
 *            - YouTube Shorts (9:16 Lite Embed - klik baru load)
 *            - Instagram Reels / Post (9:16 Lazy Embed)
 *            - TikTok (9:16 Player v1 Lazy Embed)
 *            - Video langsung / Media Library WordPress (.mp4, .webm, .mov, .m4v, .ogv)
 *            Otomatis tersembunyi jika meta _rprop_video_url kosong.
 */

if (!defined('ABSPATH')) exit;

if (!function_exists('rprop_parse_video_source')) {
    function rprop_parse_video_source($raw_url) {
        $url = trim((string) $raw_url);
        if ($url === '') {
            return null;
        }

        // 1. YouTube Shorts (9:16)
        if (preg_match('#youtube\.com/shorts/([a-zA-Z0-9_-]{11})#i', $url, $m)) {
            return array(
                'type'     => 'youtube_short',
                'id'       => $m[1],
                'label'    => 'YouTube Shorts',
                'portrait' => true,
                'url'      => $url,
            );
        }

        // 2. YouTube Landscape (16:9)
        if (preg_match('#(?:youtube\.com/(?:watch\?.*?v=|embed/|live/|v/)|youtu\.be/)([a-zA-Z0-9_-]{11})#i', $url, $m)) {
            return array(
                'type'     => 'youtube',
                'id'       => $m[1],
                'label'    => 'YouTube',
                'portrait' => false,
                'url'      => $url,
            );
        }

        // 3. Instagram Reels / Post / TV (9:16)
        if (preg_match('#instagram\.com/(reel|reels|p|tv)/([a-zA-Z0-9_-]+)#i', $url, $m)) {
            $ig_type = strtolower($m[1]);
            if ($ig_type === 'reels') {
                $ig_type = 'reel';
            }
            return array(
                'type'     => 'instagram',
                'subtype'  => $ig_type,
                'id'       => $m[2],
                'label'    => ($ig_type === 'reel') ? 'Instagram Reels' : 'Instagram',
                'portrait' => true,
                'url'      => $url,
            );
        }

        // 4. TikTok Video (9:16)
        if (preg_match('#tiktok\.com/(?:@[^/]+/)?video/(\d+)#i', $url, $m)) {
            return array(
                'type'     => 'tiktok',
                'id'       => $m[1],
                'label'    => 'TikTok',
                'portrait' => true,
                'url'      => $url,
            );
        }

        // 5. Direct Video File / WordPress Media Library
        if (preg_match('#\.(mp4|webm|mov|m4v|ogv)(?:\?.*)?$#i', $url) || strpos($url, '/wp-content/uploads/') !== false) {
            return array(
                'type'     => 'direct',
                'id'       => '',
                'label'    => 'Video Tour',
                'portrait' => false,
                'url'      => $url,
            );
        }

        // 6. Fallback untuk URL lain yang valid
        return array(
            'type'     => 'fallback',
            'id'       => '',
            'label'    => 'Video Link',
            'portrait' => false,
            'url'      => $url,
        );
    }
}

if (!function_exists('rprop_render_property_video')) {
    function rprop_render_property_video($atts = array()) {
        $atts = shortcode_atts(array(
            'post_id' => 0,
            'title'   => 'Property Video Tour',
            'url'     => '',
        ), $atts, 'rprop_video');

        $post_id = intval($atts['post_id']);
        if ($post_id <= 0) {
            $post_id = get_the_ID();
        }

        $video_url = trim((string) $atts['url']);
        if ($video_url === '' && $post_id > 0) {
            $video_url = trim((string) get_post_meta($post_id, '_rprop_video_url', true));
        }

        if ($video_url === '') {
            return '';
        }

        $src = rprop_parse_video_source($video_url);
        if (!$src) {
            return '';
        }

        $uid      = 'rprop-vid-' . wp_rand(1000, 9999);
        $title    = trim((string) $atts['title']);
        $post_ttl = $post_id ? get_the_title($post_id) : 'Property Video Tour';

        ob_start();
        ?>
        <style>
            #<?php echo esc_attr($uid); ?>.rprop-vid-card {
                width: 100%;
                background: #FFFFFF;
                border: 1px solid #E2E8F0;
                border-radius: 0;
                overflow: hidden;
                box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
                box-sizing: border-box;
                margin-top: 24px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding: 14px 18px;
                border-bottom: 1px solid #F1F5F9;
                background: #FFFFFF;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-heading {
                display: flex;
                align-items: center;
                gap: 9px;
                font-size: 14px;
                font-weight: 700;
                color: #1E293B;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                margin: 0;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-heading svg {
                width: 18px;
                height: 18px;
                color: #008B94;
                flex-shrink: 0;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-badge {
                font-size: 11px;
                font-weight: 700;
                color: #008B94;
                background: #E6F6F7;
                padding: 4px 10px;
                border-radius: 999px;
                white-space: nowrap;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-stage {
                background: #0F172A;
                width: 100%;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-stage--portrait {
                background: #F8FAFC;
                padding: 20px 16px;
                box-sizing: border-box;
            }

            /* YouTube Landscape 16:9 */
            #<?php echo esc_attr($uid); ?> .rprop-vid-box-16x9 {
                position: relative;
                width: 100%;
                aspect-ratio: 16 / 9;
                background: #0F172A;
                overflow: hidden;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-box-16x9 iframe {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                border: 0;
            }

            /* Portrait 9:16 (YouTube Shorts, IG Reels, TikTok) */
            #<?php echo esc_attr($uid); ?> .rprop-vid-box-9x16 {
                position: relative;
                width: 100%;
                max-width: 360px;
                aspect-ratio: 9 / 16;
                border-radius: 0;
                overflow: hidden;
                background: #0F172A;
                border: 1px solid #E2E8F0;
                box-shadow: 0 10px 28px rgba(15, 23, 42, 0.08);
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-box-9x16 iframe {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                border: 0;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-box-ig {
                max-width: 380px;
                min-height: 540px;
                background: #FFFFFF;
            }

            /* Lite Embed Facade (YouTube & Shorts) */
            #<?php echo esc_attr($uid); ?> .rprop-vid-lite {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                padding: 0;
                border: 0;
                background: #0F172A;
                cursor: pointer;
                display: block;
                overflow: hidden;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-lite img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
                transition: transform 0.35s ease, opacity 0.25s ease;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-lite:hover img {
                transform: scale(1.03);
                opacity: 0.9;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-play-btn {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                width: 68px;
                height: 68px;
                border-radius: 50%;
                background: rgba(0, 139, 148, 0.94);
                color: #FFFFFF;
                display: flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 10px 28px rgba(0, 0, 0, 0.35);
                transition: transform 0.2s ease, background 0.2s ease;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-lite:hover .rprop-vid-play-btn {
                transform: translate(-50%, -50%) scale(1.08);
                background: #00737B;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-play-btn svg {
                width: 28px;
                height: 28px;
                margin-left: 3px;
                fill: currentColor;
            }

            /* Direct Video (Media Library WordPress) */
            #<?php echo esc_attr($uid); ?> .rprop-vid-native {
                width: 100%;
                max-height: 560px;
                display: block;
                background: #0F172A;
                object-fit: contain;
                outline: none;
            }

            /* Fallback External Card */
            #<?php echo esc_attr($uid); ?> .rprop-vid-fallback {
                padding: 28px 20px;
                text-align: center;
                background: #F8FAFC;
                width: 100%;
                box-sizing: border-box;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-fallback-btn {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 12px 22px;
                border-radius: 10px;
                background: #008B94;
                color: #FFFFFF;
                font-size: 13px;
                font-weight: 700;
                text-decoration: none;
                transition: background 0.2s ease;
            }
            #<?php echo esc_attr($uid); ?> .rprop-vid-fallback-btn:hover {
                background: #00737B;
                color: #FFFFFF;
            }

            @media (max-width: 767px) {
                #<?php echo esc_attr($uid); ?>.rprop-vid-card {
                    margin-top: 18px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-vid-header {
                    padding: 12px 14px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-vid-heading {
                    font-size: 12.5px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-vid-badge {
                    font-size: 10px;
                    padding: 3px 8px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-vid-stage--portrait {
                    padding: 14px 12px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-vid-box-ig {
                    min-height: 480px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-vid-play-btn {
                    width: 56px;
                    height: 56px;
                }
                #<?php echo esc_attr($uid); ?> .rprop-vid-play-btn svg {
                    width: 24px;
                    height: 24px;
                }
            }
        </style>

        <div class="rprop-vid-card" id="<?php echo esc_attr($uid); ?>">
            <div class="rprop-vid-header">
                <h3 class="rprop-vid-heading">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="5 3 19 12 5 21 5 3"></polygon>
                    </svg>
                    <span><?php echo esc_html($title !== '' ? $title : 'Property Video Tour'); ?></span>
                </h3>
                <span class="rprop-vid-badge"><?php echo esc_html($src['label']); ?></span>
            </div>

            <?php if ($src['type'] === 'youtube') : ?>
                <div class="rprop-vid-stage">
                    <div class="rprop-vid-box-16x9">
                        <button type="button"
                                class="rprop-vid-lite"
                                data-embed="https://www.youtube-nocookie.com/embed/<?php echo esc_attr($src['id']); ?>?autoplay=1&rel=0"
                                aria-label="Play video: <?php echo esc_attr($post_ttl); ?>">
                            <img src="https://i.ytimg.com/vi/<?php echo esc_attr($src['id']); ?>/hqdefault.jpg"
                                 alt="<?php echo esc_attr($post_ttl); ?>"
                                 loading="lazy">
                            <span class="rprop-vid-play-btn" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            </span>
                        </button>
                    </div>
                </div>
            <?php elseif ($src['type'] === 'youtube_short') : ?>
                <div class="rprop-vid-stage rprop-vid-stage--portrait">
                    <div class="rprop-vid-box-9x16">
                        <button type="button"
                                class="rprop-vid-lite"
                                data-embed="https://www.youtube-nocookie.com/embed/<?php echo esc_attr($src['id']); ?>?autoplay=1&rel=0"
                                aria-label="Play YouTube Shorts: <?php echo esc_attr($post_ttl); ?>">
                            <img src="https://i.ytimg.com/vi/<?php echo esc_attr($src['id']); ?>/hqdefault.jpg"
                                 alt="<?php echo esc_attr($post_ttl); ?>"
                                 loading="lazy">
                            <span class="rprop-vid-play-btn" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            </span>
                        </button>
                    </div>
                </div>
            <?php elseif ($src['type'] === 'instagram') : ?>
                <div class="rprop-vid-stage rprop-vid-stage--portrait">
                    <div class="rprop-vid-box-9x16 rprop-vid-box-ig">
                        <iframe src="https://www.instagram.com/<?php echo esc_attr($src['subtype']); ?>/<?php echo esc_attr($src['id']); ?>/embed/"
                                loading="lazy"
                                frameborder="0"
                                scrolling="no"
                                allowtransparency="true"
                                allowfullscreen
                                title="<?php echo esc_attr($post_ttl); ?>"></iframe>
                    </div>
                </div>
            <?php elseif ($src['type'] === 'tiktok') : ?>
                <div class="rprop-vid-stage rprop-vid-stage--portrait">
                    <div class="rprop-vid-box-9x16">
                        <iframe src="https://www.tiktok.com/player/v1/<?php echo esc_attr($src['id']); ?>?music_info=0&description=0&rel=0"
                                loading="lazy"
                                allow="fullscreen; autoplay; encrypted-media"
                                allowfullscreen
                                title="<?php echo esc_attr($post_ttl); ?>"></iframe>
                    </div>
                </div>
            <?php elseif ($src['type'] === 'direct') : ?>
                <div class="rprop-vid-stage">
                    <video class="rprop-vid-native"
                           src="<?php echo esc_url($src['url']); ?>"
                           controls
                           playsinline
                           preload="metadata"
                           controlsList="nodownload">
                        Browser Anda tidak mendukung pemutar video HTML5.
                    </video>
                </div>
            <?php else : ?>
                <div class="rprop-vid-fallback">
                    <a href="<?php echo esc_url($src['url']); ?>" target="_blank" rel="noopener noreferrer" class="rprop-vid-fallback-btn">
                        Tonton Video Properti
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($src['type'] === 'youtube' || $src['type'] === 'youtube_short') : ?>
            <script>
                (function() {
                    var wrap = document.getElementById('<?php echo esc_js($uid); ?>');
                    if (!wrap) return;
                    var btn = wrap.querySelector('.rprop-vid-lite');
                    if (!btn) return;
                    btn.addEventListener('click', function() {
                        var embedUrl = btn.getAttribute('data-embed');
                        if (!embedUrl) return;
                        var iframe = document.createElement('iframe');
                        iframe.src = embedUrl;
                        iframe.setAttribute('title', <?php echo wp_json_encode($post_ttl); ?>);
                        iframe.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share');
                        iframe.setAttribute('allowfullscreen', 'allowfullscreen');
                        btn.parentNode.replaceChild(iframe, btn);
                    });
                })();
            </script>
        <?php endif; ?>
        <?php
        return ob_get_clean();
    }
}

add_shortcode('rprop_video', 'rprop_render_property_video');
add_shortcode('rprop_video_tour', 'rprop_render_property_video');

// Eksekusi langsung jika dipanggil via WPCode Shortcode [wpcode id="..."]
$passed_atts = array();
if (isset($attributes) && is_array($attributes)) {
    $passed_atts = array_merge($passed_atts, $attributes);
}
if (isset($atts) && is_array($atts)) {
    $passed_atts = array_merge($passed_atts, $atts);
}
foreach (array('post_id', 'title', 'url') as $param) {
    if (isset($$param) && !empty($$param)) {
        $passed_atts[$param] = $$param;
    }
}

echo rprop_render_property_video($passed_atts);
