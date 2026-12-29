<?php
/**
 * WPCode Universal Snippet: R Property Location Map & Facilities Popup
 * Shortcode: [rprop_location_facilities] atau [rprop_map_facilities]
 * Kompatibel langsung dengan WPCode: [wpcode id="..."]
 *
 * Deskripsi:
 * - Baris Atas Kiri: Icon Pin Lokasi + Nama Alamat (_rprop_address, fallback ke taxonomy location).
 * - Baris Atas Kanan: Tombol CTA Pop-up "FACILITIES & AMENITIES" untuk melihat fasilitas properti
 *   (diambil dari taxonomy 'property_feature' + fallback _rprop_pool / _rprop_parking).
 * - Area Utama Bawah: Peta interaktif Leaflet.js (CartoDB Voyager / Positron) dengan
 *   Lingkaran Area & Pin Marker Toska #008B94, mendukung input koordinat, URL Google Maps,
 *   URL Embed iframe, maupun fallback otomatis ke nama area Bali & taxonomy location.
 * - Desain System: Font Inter, Primary #008B94, Dark Navy #1E293B, Muted #64748B.
 */

if (!defined('ABSPATH')) exit;

/* Helper: Ekstrak koordinat & URL eksternal untuk Leaflet.js dari input CMS */
if (!function_exists('rprop_resolve_map_data')) {
    function rprop_resolve_map_data($maps_input, $address = '', $loc_label = '') {
        $raw_input = trim((string) $maps_input);

        // Jika admin tidak sengaja paste tag <iframe src="..."> utuh, ambil isi src-nya
        if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $raw_input, $im)) {
            $raw_input = trim($im[1]);
        }

        $fallback_query = !empty($address) ? $address : (!empty($loc_label) ? $loc_label . ', Bali' : 'Bali, Indonesia');
        $external_url   = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($fallback_query);

        if ($raw_input !== '' && preg_match('#^https?://#i', $raw_input) && strpos($raw_input, '/maps/embed') === false) {
            $external_url = $raw_input;
        }

        $lat = null;
        $lng = null;

        if ($raw_input !== '') {
            // 1. Format koordinat langsung: "-8.6948, 115.2609"
            if (preg_match('/^\s*(-?\d{1,3}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)\s*$/', $raw_input, $m)) {
                $lat = floatval($m[1]);
                $lng = floatval($m[2]);
            }
            // 2. Format Google Maps Embed pb=... (!2dLNG!3dLAT)
            elseif (preg_match('/!2d(-?\d+\.\d+)!3d(-?\d+\.\d+)/', $raw_input, $m)) {
                $lng = floatval($m[1]);
                $lat = floatval($m[2]);
            }
            // 3. Format Google Maps place (!3dLAT!4dLNG)
            elseif (preg_match('/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/', $raw_input, $m)) {
                $lat = floatval($m[1]);
                $lng = floatval($m[2]);
            }
            // 4. Format URL Google Maps standar (@LAT,LNG)
            elseif (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $raw_input, $m)) {
                $lat = floatval($m[1]);
                $lng = floatval($m[2]);
            }
            // 5. Format query ?q=LAT,LNG atau ?query=LAT,LNG
            elseif (preg_match('/[?&](?:q|query)=(-?\d+\.\d+)(?:%2C|,)\s*(-?\d+\.\d+)/i', $raw_input, $m)) {
                $lat = floatval($m[1]);
                $lng = floatval($m[2]);
            }
        }

        $geocode_query = $fallback_query;
        if ($raw_input !== '' && preg_match('#/maps/place/([^/@?]+)#i', $raw_input, $pm)) {
            $geocode_query = str_replace('+', ' ', urldecode($pm[1]));
        } elseif ($raw_input !== '' && !preg_match('#^https?://#i', $raw_input) && ($lat === null || $lng === null)) {
            $geocode_query = $raw_input;
        }

        // Jika input CMS bukan koordinat langsung, cari koordinatnya otomatis via Nominatim di client
        $needs_geocode = ($lat === null || $lng === null);
        if ($needs_geocode) {
            $lat = -8.6705;
            $lng = 115.2126;
        }

        return array(
            'lat'           => $lat,
            'lng'           => $lng,
            'needs_geocode' => $needs_geocode,
            'geocode_query' => $geocode_query,
            'external'      => $external_url,
        );
    }
}

if (!function_exists('rprop_render_location_facilities')) {
    function rprop_render_location_facilities($atts = array()) {
        $atts = shortcode_atts(array(
            'id'         => 0,
            'map_height' => '380',
            'map_style'  => 'voyager', // 'voyager' (soft modern) atau 'positron' (abu-abu minimalis)
        ), $atts, 'rprop_location_facilities');

        $post_id = !empty($atts['id']) ? intval($atts['id']) : get_the_ID();
        if (!$post_id && wp_get_referer()) {
            $ref_id = url_to_postid(wp_get_referer());
            if ($ref_id) $post_id = $ref_id;
        }
        if (!$post_id || get_post_type($post_id) !== 'property') {
            return '';
        }

        $address     = trim((string) get_post_meta($post_id, '_rprop_address', true));
        $maps_input  = trim((string) get_post_meta($post_id, '_rprop_maps_url', true));
        $loc_terms   = wp_get_post_terms($post_id, 'location', array('fields' => 'names'));
        $loc_label   = (!empty($loc_terms) && !is_wp_error($loc_terms)) ? implode(', ', $loc_terms) : 'Bali, Indonesia';
        $display_loc = !empty($address) ? $address : $loc_label;

        $map_data    = rprop_resolve_map_data($maps_input, $address, $loc_label);
        $map_height  = max(220, intval($atts['map_height']));
        $map_style   = (strtolower(trim($atts['map_style'])) === 'positron') ? 'positron' : 'voyager';

        $uid        = 'rprop-locfac-' . $post_id . '-' . wp_rand(100, 999);
        $map_id     = $uid . '-leaflet';

        ob_start();
        ?>
        <!-- Leaflet.js CSS -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">

        <style>
        /* ==========================================================
           SCOPED STYLES: R PROPERTY LOCATION MAP & FACILITIES POPUP
           ========================================================== */
        #<?php echo esc_attr($uid); ?>.rprop-locfac-wrap {
            width: 100%;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #1E293B;
            box-sizing: border-box;
            background: #FFFFFF;
            border: none;
            border-radius: 0;
            padding: 24px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
        }
        #<?php echo esc_attr($uid); ?> * {
            box-sizing: border-box;
        }

        /* Header Bar (Kiri: Alamat | Kanan: CTA Pop-up) */
        #<?php echo esc_attr($uid); ?> .rprop-locfac-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        #<?php echo esc_attr($uid); ?> .rprop-locfac-addr {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            flex: 1 1 260px;
        }

        #<?php echo esc_attr($uid); ?> .rprop-locfac-pin {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #E6F6F7;
            color: #008B94;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-locfac-pin svg {
            width: 20px;
            height: 20px;
            stroke: currentColor;
            fill: none;
        }

        #<?php echo esc_attr($uid); ?> .rprop-locfac-addr-text {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-locfac-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748B;
            line-height: 1.2;
            margin-bottom: 2px;
        }
        #<?php echo esc_attr($uid); ?> .rprop-locfac-val {
            font-size: 15px;
            font-weight: 600;
            color: #1E293B;
            line-height: 1.35;
            word-break: break-word;
        }

        /* Map Frame Container */
        #<?php echo esc_attr($uid); ?> .rprop-locfac-map-box {
            position: relative;
            width: 100%;
            height: <?php echo esc_attr($map_height); ?>px;
            border-radius: 12px;
            overflow: hidden;
            background: #F1F5F9;
            border: 1px solid #E2E8F0;
        }
        #<?php echo esc_attr($uid); ?> .rprop-locfac-leaflet {
            width: 100%;
            height: 100%;
            z-index: 1;
        }
        #<?php echo esc_attr($uid); ?> .rprop-locfac-leaflet .leaflet-tile-pane {
            filter: <?php echo ($map_style === 'positron') ? 'grayscale(90%) contrast(0.95) brightness(1.03)' : 'saturate(0.82) contrast(0.96)'; ?>;
        }
        #<?php echo esc_attr($uid); ?> .rprop-locfac-leaflet .leaflet-control-attribution {
            font-size: 10px;
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(4px);
            padding: 2px 6px;
        }
        #<?php echo esc_attr($uid); ?> .rprop-leaflet-pin-wrap {
            background: transparent;
            border: none;
        }
        #<?php echo esc_attr($uid); ?> .rprop-leaflet-pin {
            width: 38px;
            height: 38px;
            border-radius: 50% 50% 50% 0;
            background: #008B94;
            border: 3px solid #FFFFFF;
            box-shadow: 0 6px 16px rgba(0, 139, 148, 0.45);
            transform: rotate(-45deg);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        #<?php echo esc_attr($uid); ?> .rprop-leaflet-pin::after {
            content: '';
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #FFFFFF;
            transform: rotate(45deg);
        }
        #<?php echo esc_attr($uid); ?> .rprop-locfac-openmap {
            position: absolute;
            right: 12px;
            bottom: 26px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(6px);
            color: #1E293B;
            font-size: 12px;
            font-weight: 600;
            border-radius: 8px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12);
            text-decoration: none !important;
            transition: all 0.2s ease;
            z-index: 450;
        }
        #<?php echo esc_attr($uid); ?> .rprop-locfac-openmap:hover {
            color: #008B94;
            border-color: #008B94;
            background: #FFFFFF;
        }
        #<?php echo esc_attr($uid); ?> .rprop-locfac-openmap svg {
            width: 14px;
            height: 14px;
            stroke: currentColor;
            fill: none;
        }

        /* Responsif Mobile */
        @media (max-width: 640px) {
            #<?php echo esc_attr($uid); ?>.rprop-locfac-wrap {
                padding: 16px;
                border-radius: 0;
            }
            #<?php echo esc_attr($uid); ?> .rprop-locfac-head {
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
            }
            #<?php echo esc_attr($uid); ?> .rprop-locfac-addr {
                flex: none;
            }
            #<?php echo esc_attr($uid); ?> .rprop-locfac-map-box {
                height: 270px;
            }
        }
        </style>

        <div class="rprop-locfac-wrap" id="<?php echo esc_attr($uid); ?>">
            <!-- BARIS ATAS: LOKASI / ADDRESS -->
            <div class="rprop-locfac-head">
                <div class="rprop-locfac-addr">
                    <span class="rprop-locfac-pin" aria-hidden="true">
                        <svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                    </span>
                    <div class="rprop-locfac-addr-text">
                        <span class="rprop-locfac-label">ADDRESS</span>
                        <span class="rprop-locfac-val"><?php echo esc_html($display_loc); ?></span>
                    </div>
                </div>
            </div>

            <!-- AREA BAWAH: PETA INTERAKTIF LEAFLET.JS -->
            <div class="rprop-locfac-map-box">
                <div
                    id="<?php echo esc_attr($map_id); ?>"
                    class="rprop-locfac-leaflet"
                    role="region"
                    aria-label="<?php echo esc_attr('Map of ' . $display_loc); ?>">
                </div>

                <a href="<?php echo esc_url($map_data['external']); ?>" target="_blank" rel="noopener noreferrer" class="rprop-locfac-openmap">
                    <svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                        <polyline points="15 3 21 3 21 9"/>
                        <line x1="10" y1="14" x2="21" y2="3"/>
                    </svg>
                    <span>Open in Google Maps</span>
                </a>
            </div>
        </div>

        <script>
        (function() {
            // 1. Inisialisasi Leaflet.js Map (Lingkaran Area + Pin Marker #008B94)
            function initLeafletMap() {
                var mapEl = document.getElementById('<?php echo esc_js($map_id); ?>');
                if (!mapEl || !window.L || mapEl.dataset.rpropMapInit === '1') return;
                mapEl.dataset.rpropMapInit = '1';

                var lat = <?php echo json_encode((float) $map_data['lat']); ?>;
                var lng = <?php echo json_encode((float) $map_data['lng']); ?>;
                var needsGeocode = <?php echo $map_data['needs_geocode'] ? 'true' : 'false'; ?>;
                var geocodeQuery = <?php echo json_encode((string) $map_data['geocode_query']); ?>;
                var displayLabel = <?php echo json_encode((string) $display_loc); ?>;
                var tileUrl = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';

                var map = L.map(mapEl, {
                    center: [lat, lng],
                    zoom: 14,
                    scrollWheelZoom: false
                });

                L.tileLayer(tileUrl, {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);

                var areaCircle = L.circle([lat, lng], {
                    radius: 850,
                    color: '#008B94',
                    weight: 2,
                    opacity: 0.75,
                    fillColor: '#008B94',
                    fillOpacity: 0.16
                }).addTo(map);

                var pinIcon = L.divIcon({
                    className: 'rprop-leaflet-pin-wrap',
                    html: '<div class="rprop-leaflet-pin"></div>',
                    iconSize: [38, 38],
                    iconAnchor: [19, 38],
                    popupAnchor: [0, -38]
                });

                var marker = L.marker([lat, lng], { icon: pinIcon }).addTo(map);
                marker.bindPopup('<strong>' + displayLabel.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</strong>');

                // Fallback geocoding gratis jika area tidak ada di kamus lokal Bali
                if (needsGeocode && geocodeQuery) {
                    fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(geocodeQuery))
                        .then(function(res) { return res.json(); })
                        .then(function(items) {
                            if (items && items.length > 0) {
                                var nLat = parseFloat(items[0].lat);
                                var nLng = parseFloat(items[0].lon);
                                if (!isNaN(nLat) && !isNaN(nLng)) {
                                    map.setView([nLat, nLng], 14);
                                    areaCircle.setLatLng([nLat, nLng]);
                                    marker.setLatLng([nLat, nLng]);
                                }
                            }
                        })
                        .catch(function() {});
                }

                // Pastikan ukuran peta akurat jika berada di dalam tab/container dinamis
                setTimeout(function() { map.invalidateSize(); }, 250);
            }

            if (window.L) {
                initLeafletMap();
            } else {
                var existingScript = document.querySelector('script[data-rprop-leaflet="1"]');
                if (existingScript) {
                    existingScript.addEventListener('load', initLeafletMap);
                } else {
                    var s = document.createElement('script');
                    s.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                    s.crossOrigin = '';
                    s.setAttribute('data-rprop-leaflet', '1');
                    s.onload = initLeafletMap;
                    document.head.appendChild(s);
                }
            }
        })();
        </script>
        <?php
        return ob_get_clean();
    }
}

add_shortcode('rprop_location_facilities', 'rprop_render_location_facilities');
add_shortcode('rprop_map_facilities', 'rprop_render_location_facilities');

// Eksekusi langsung jika dipanggil via WPCode Universal Snippet
$passed_atts = array();
if (isset($attributes) && is_array($attributes)) {
    $passed_atts = array_merge($passed_atts, $attributes);
}
if (isset($atts) && is_array($atts)) {
    $passed_atts = array_merge($passed_atts, $atts);
}
foreach (array('id', 'map_height', 'map_style') as $param) {
    if (isset($$param) && !empty($$param)) {
        $passed_atts[$param] = $$param;
    }
}

echo rprop_render_location_facilities($passed_atts);
