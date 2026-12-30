<?php
/**
 * Plugin Name: R Property Listing System
 * Description: CPT, Taxonomy, Meta Box, Galeri, dan Property Sheet untuk R Property (Elementor Ready).
 * Version: 6.0 - Elementor & Property Sheet Edition
 * Author: Akhtur
 * Text Domain: rproperty
 */

if (!defined('ABSPATH')) exit;

class RProperty_Listing {

    public function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_action('init', array($this, 'register_taxonomies'));
        add_action('init', array($this, 'register_shortcodes'));
        add_action('init', array($this, 'maybe_index_numeric_meta'), 20);
        add_action('admin_menu', array($this, 'add_custom_admin_menus'), 999);
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post_property', array($this, 'save_meta_boxes'));
        add_action('set_object_terms', array($this, 'sync_feature_flags_from_terms'), 10, 4);
        add_filter('manage_property_posts_columns', array($this, 'set_custom_columns'));
        add_action('manage_property_posts_custom_column', array($this, 'render_custom_columns'), 10, 2);
        add_action('admin_enqueue_scripts', array($this, 'enqueue_gallery_script'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_fonts'));
        add_filter('wp_resource_hints', array($this, 'add_font_preconnect'), 10, 2);
        add_filter('posts_join', array($this, 'admin_search_join'), 10, 2);
        add_filter('posts_search', array($this, 'admin_search_clause'), 10, 2);
        add_filter('posts_distinct', array($this, 'admin_search_distinct'), 10, 2);
    }

    /* =====================================================
       0. GLOBAL GOOGLE FONT INTER (Dimuat 1x di <head>)
       ===================================================== */
    public function enqueue_frontend_fonts() {
        wp_enqueue_style(
            'rprop-google-font-inter',
            'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap',
            array(),
            null
        );
    }

    public function add_font_preconnect($urls, $relation_type) {
        if ('preconnect' === $relation_type && !is_admin()) {
            $urls[] = 'https://fonts.googleapis.com';
            $urls[] = array(
                'href'        => 'https://fonts.gstatic.com',
                'crossorigin' => 'anonymous',
            );
        }
        return $urls;
    }

    /* =====================================================
       1. CUSTOM POST TYPE (show_in_rest = TRUE untuk Elementor)
       ===================================================== */
    public function register_post_type() {
        $labels = array(
            'name' => 'Properties', 'singular_name' => 'Property',
            'add_new' => 'Tambah Property', 'add_new_item' => 'Tambah Property Baru',
            'edit_item' => 'Edit Property', 'all_items' => 'Semua Properties',
        );
        $args = array(
            'labels' => $labels, 'public' => true, 'has_archive' => true,
            'menu_icon' => 'dashicons-building',
            'supports' => array('title', 'editor', 'thumbnail', 'excerpt'),
            'show_in_rest' => true, // WAJIB TRUE UNTUK ELEMENTOR
        );
        register_post_type('property', $args);
    }

    /* =====================================================
       2. TAXONOMIES (show_in_rest = TRUE untuk Elementor)
       ===================================================== */
    public function register_taxonomies() {
        register_taxonomy('transaction_type', 'property', array('label' => 'Tipe Transaksi', 'hierarchical' => true, 'show_in_rest' => true));
        register_taxonomy('property_status', 'property', array('label' => 'Status Properti', 'hierarchical' => true, 'show_in_rest' => true));
        register_taxonomy('property_type', 'property', array('label' => 'Jenis Properti', 'hierarchical' => true, 'show_in_rest' => true));
        register_taxonomy('location', 'property', array('label' => 'Lokasi', 'hierarchical' => true, 'show_in_rest' => true));
        register_taxonomy('property_feature', 'property', array(
            'label'             => 'Features & Amenities',
            'labels'            => array(
                'name'          => 'Features & Amenities',
                'singular_name' => 'Feature',
                'add_new_item'  => 'Add New Feature',
                'new_item_name' => 'New Feature Name',
                'search_items'  => 'Search Features',
                'all_items'     => 'All Features',
            ),
            'hierarchical'      => true, // Checkbox + "+ Add New Feature" persis seperti kategori
            'show_ui'           => true,
            'show_admin_column' => false,
            'show_in_rest'      => true,
        ));

        // Seed pilihan awal Features & Amenities sekali saja agar admin tinggal centang
        if (!get_option('rprop_seeded_features_v2') && taxonomy_exists('property_feature')) {
            $default_features = array(
                'Swimming Pool',
                'Parking Area',
                'WiFi',
                'AC',
                'Shower',
                'Motor Parking',
                'Car Parking',
                'Stove',
                'Refrigerator',
            );
            foreach ($default_features as $feat_name) {
                if (!term_exists($feat_name, 'property_feature')) {
                    wp_insert_term($feat_name, 'property_feature');
                }
            }
            update_option('rprop_seeded_features_v2', 1);
        }
    }

    /* =====================================================
       3. CUSTOM ADMIN MENUS (Sidebar WP)
       ===================================================== */
	public function add_custom_admin_menus() {
		global $submenu;
		$cpt_slug = 'edit.php?post_type=property';

		if (isset($submenu[$cpt_slug])) {
			// Filter Leasehold DAN Freehold untuk Villas for Sale
			$submenu[$cpt_slug][] = array('Villas for Sale', 'edit_posts', 'edit.php?post_type=property&transaction_type=leasehold,freehold');

			// Filter Monthly DAN Yearly untuk Longterm Rentals
			$submenu[$cpt_slug][] = array('Longterm Rentals', 'edit_posts', 'edit.php?post_type=property&transaction_type=monthly-rental,yearly-rental');

			// Filter Sold, In Contract, Booked
			$submenu[$cpt_slug][] = array('Sold & Booked', 'edit_posts', 'edit.php?post_type=property&property_status=sold,in-contract,booked');
		}
	}

    /* =====================================================
       4. ADMIN SCRIPT GALERI (Robust untuk Classic Editor)
       ===================================================== */
    public function enqueue_gallery_script($hook) {
        if (!in_array($hook, array('post.php', 'post-new.php'), true)) return;
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== 'property') return;

        wp_enqueue_media();
        wp_register_script('rprop-admin-gallery', false, array('jquery', 'jquery-ui-sortable', 'media-views'), '6.1', true);
        wp_enqueue_script('rprop-admin-gallery');

        $js = <<<'JS'
jQuery(document).ready(function($) {
    var galleryFrame;
    var $preview = $('#rprop_gallery_preview');
    var $input   = $('#rprop_gallery_ids');

    function buildGalleryItem(id, thumbUrl) {
        return '<div class="rprop-gal-item" data-id="' + id + '" style="position:relative;cursor:grab;width:100px;height:100px;border-radius:4px;overflow:hidden;border:1px solid #cbd5e1;background:#f1f5f9;">' +
            '<img src="' + thumbUrl + '" style="width:100%;height:100%;object-fit:cover;display:block;pointer-events:none;">' +
            '<button type="button" class="rprop-gal-remove" title="Hapus foto ini" style="position:absolute;top:3px;right:3px;width:20px;height:20px;border:none;border-radius:50%;background:rgba(15,23,42,0.75);color:#fff;font-size:13px;line-height:1;padding:0;cursor:pointer;display:flex;align-items:center;justify-content:center;">&times;</button>' +
            '</div>';
    }

    function syncGalleryOrder() {
        var ids = [];
        $preview.find('.rprop-gal-badge').remove();
        var $items = $preview.find('.rprop-gal-item');
        $items.each(function(idx) {
            var id = parseInt($(this).attr('data-id'), 10);
            if (id > 0) {
                ids.push(id);
                if (idx === 0) {
                    $(this).append('<span class="rprop-gal-badge" style="position:absolute;top:3px;left:3px;background:#008B94;color:#fff;font-size:10px;font-weight:700;padding:2px 6px;border-radius:3px;pointer-events:none;">Utama</span>');
                }
            }
        });
        $input.val(ids.join(','));
        if ($items.length === 0) {
            $preview.html('<p class="rprop-gal-empty" style="color:#666;font-style:italic;margin:0;">Belum ada foto galeri. Klik tombol "Pilih / Tambah Foto Galeri" untuk mulai.</p>');
        }
    }

    if ($preview.length && $.fn.sortable) {
        $preview.sortable({
            items: '.rprop-gal-item',
            cursor: 'grabbing',
            opacity: 0.75,
            tolerance: 'pointer',
            update: syncGalleryOrder
        });
    }

    $('#rprop_gallery_btn').on('click', function(e) {
        e.preventDefault();
        if (galleryFrame) { galleryFrame.open(); return; }
        galleryFrame = wp.media({
            title: 'Pilih / Tambah Foto Galeri Properti',
            button: { text: 'Tambahkan ke Galeri' },
            multiple: true,
            library: { type: 'image' }
        });
        galleryFrame.on('select', function() {
            var selection = galleryFrame.state().get('selection');
            var existingIds = {};
            $preview.find('.rprop-gal-item').each(function() {
                existingIds[String($(this).attr('data-id'))] = true;
            });
            $preview.find('.rprop-gal-empty').remove();

            selection.each(function(attachment) {
                var data = (attachment && typeof attachment.toJSON === 'function') ? attachment.toJSON() : attachment;
                if (!data || !data.id || existingIds[String(data.id)]) return;
                var thumbUrl = (data.sizes && data.sizes.thumbnail && data.sizes.thumbnail.url)
                    ? data.sizes.thumbnail.url
                    : ((data.sizes && data.sizes.medium && data.sizes.medium.url) ? data.sizes.medium.url : (data.url || ''));
                if (!thumbUrl) return;
                $preview.append(buildGalleryItem(data.id, thumbUrl));
                existingIds[String(data.id)] = true;
            });
            syncGalleryOrder();
            if ($.fn.sortable) {
                $preview.sortable('refresh');
            }
        });
        galleryFrame.open();
    });

    $preview.on('click', '.rprop-gal-remove', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).closest('.rprop-gal-item').remove();
        syncGalleryOrder();
    });

    $('#rprop_gallery_clear').on('click', function(e) {
        e.preventDefault();
        $preview.empty();
        syncGalleryOrder();
    });

    // Dynamic "+ Add Field" Repeater untuk General Information, Indoor, dan Outdoor
    $(document).on('click', '.rprop-add-custom-field', function(e) {
        e.preventDefault();
        var group = $(this).data('group');
        var container = $('.rprop-custom-rows[data-group="' + group + '"]');
        var rowHtml = '<div class="rprop-custom-row" style="display:flex;gap:8px;align-items:center;margin-bottom:8px;">' +
            '<input type="text" name="rprop_' + group + '_custom_label[]" placeholder="Nama Field (contoh: Pemandangan)" style="width:200px;">' +
            '<input type="text" name="rprop_' + group + '_custom_value[]" placeholder="Nilai (angka atau teks)" style="flex:1;max-width:340px;">' +
            '<button type="button" class="button rprop-remove-custom-row" title="Hapus baris" style="color:#b32d2e;">&times;</button>' +
            '</div>';
        container.append(rowHtml);
    });

    $(document).on('click', '.rprop-remove-custom-row', function(e) {
        e.preventDefault();
        $(this).closest('.rprop-custom-row').remove();
    });

    // Media Library Picker untuk Video Tour Properti
    var rpropVideoFrame;
    $('#rprop_video_pick_btn').on('click', function(e) {
        e.preventDefault();
        if (rpropVideoFrame) {
            rpropVideoFrame.open();
            return;
        }
        rpropVideoFrame = wp.media({
            title: 'Pilih Video Properti',
            button: { text: 'Gunakan Video Ini' },
            library: { type: 'video' },
            multiple: false
        });
        rpropVideoFrame.on('select', function() {
            var att = rpropVideoFrame.state().get('selection').first().toJSON();
            if (att && att.url) {
                $('#rprop_video_url').val(att.url);
            }
        });
        rpropVideoFrame.open();
    });

    $('#rprop_video_clear_btn').on('click', function(e) {
        e.preventDefault();
        $('#rprop_video_url').val('');
    });
});
JS;
        wp_add_inline_script('rprop-admin-gallery', $js);
    }

    /* =====================================================
       5. META BOXES
       ===================================================== */
    public function add_meta_boxes() {
        add_meta_box('rprop_pricing', 'Harga Properti', array($this, 'render_pricing_box'), 'property', 'normal', 'high');
        add_meta_box('rprop_general_info', 'General Information', array($this, 'render_general_info_box'), 'property', 'normal', 'high');
        add_meta_box('rprop_details', 'Indoor Specification', array($this, 'render_details_box'), 'property', 'normal', 'high');
        add_meta_box('rprop_outdoor', 'Outdoor Specification', array($this, 'render_outdoor_box'), 'property', 'normal', 'high');
        add_meta_box('rprop_location_map', '📍 Alamat & Peta Lokasi', array($this, 'render_location_map_box'), 'property', 'normal', 'high');
        add_meta_box('rprop_legal', 'Legalitas, Trust & Reference Code', array($this, 'render_legal_box'), 'property', 'side', 'default');
        add_meta_box('rprop_contact', 'Kontak & Call-to-Action (CTA)', array($this, 'render_contact_box'), 'property', 'side', 'high');
        add_meta_box('rprop_gallery', '📸 Galeri Foto Properti', array($this, 'render_gallery_box'), 'property', 'normal', 'high');
        add_meta_box('rprop_video', '🎬 Video Tour Properti', array($this, 'render_video_box'), 'property', 'normal', 'high');
        add_meta_box('rprop_internal_note', 'Note', array($this, 'render_admin_note_box'), 'property', 'normal', 'high');
    }

    private function render_custom_repeater($group_key, $saved_rows) {
        echo '<hr style="margin:16px 0 12px;">';
        echo '<p style="margin:0 0 8px;"><strong>Custom Fields Tambahan (Opsional):</strong></p>';
        echo '<div class="rprop-custom-rows" data-group="' . esc_attr($group_key) . '">';
        if (is_array($saved_rows) && !empty($saved_rows)) {
            foreach ($saved_rows as $row) {
                $lbl = isset($row['label']) ? $row['label'] : '';
                $val = isset($row['value']) ? $row['value'] : '';
                if ($lbl === '' && $val === '') continue;
                echo '<div class="rprop-custom-row" style="display:flex;gap:8px;align-items:center;margin-bottom:8px;">';
                echo '<input type="text" name="rprop_' . esc_attr($group_key) . '_custom_label[]" value="' . esc_attr($lbl) . '" placeholder="Nama Field" style="width:200px;">';
                echo '<input type="text" name="rprop_' . esc_attr($group_key) . '_custom_value[]" value="' . esc_attr($val) . '" placeholder="Nilai (angka atau teks)" style="flex:1;max-width:340px;">';
                echo '<button type="button" class="button rprop-remove-custom-row" title="Hapus baris" style="color:#b32d2e;">&times;</button>';
                echo '</div>';
            }
        }
        echo '</div>';
        echo '<p style="margin:8px 0 0;"><button type="button" class="button rprop-add-custom-field" data-group="' . esc_attr($group_key) . '">+ Add Field</button></p>';
    }

    public function render_location_map_box($post) {
        $address  = get_post_meta($post->ID, '_rprop_address', true);
        $maps_url = get_post_meta($post->ID, '_rprop_maps_url', true);

        echo '<table class="form-table">';
        echo '<tr><th style="width:180px;">Alamat / Area</th><td>';
        echo '<textarea name="rprop_address" rows="2" placeholder="Contoh: Sanur Beachside, Denpasar Selatan, Bali" style="width:100%;">' . esc_textarea($address) . '</textarea>';
        echo '<small style="color:#666;">Nama area yang tampil di halaman properti.</small>';
        echo '</td></tr>';
        echo '<tr><th>Koordinat Peta (Lat, Lng)</th><td>';
        echo '<textarea name="rprop_maps_url" rows="2" placeholder="Contoh: -8.694855, 115.260984" style="width:100%;">' . esc_textarea($maps_url) . '</textarea>';
        echo '<small style="color:#666;">Isi koordinat Lat, Lng dari Google Maps (opsional).</small>';
        echo '</td></tr>';
        echo '</table>';
    }

    public function render_pricing_box($post) {
        wp_nonce_field('rprop_save_meta', 'rprop_nonce');
        $price           = get_post_meta($post->ID, '_rprop_price', true);
        $leasehold_price = get_post_meta($post->ID, '_rprop_leasehold_price', true);
        $monthly         = get_post_meta($post->ID, '_rprop_monthly_price', true);
        $yearly          = get_post_meta($post->ID, '_rprop_yearly_price', true);

        echo '<table class="form-table">';
        echo '<tr><th style="width:180px;">Harga Jual (Sale / Freehold)</th><td><input type="text" name="rprop_price" value="' . esc_attr($price) . '" placeholder="Contoh: 5.000.000.000 atau Not Available" style="width:100%; max-width:400px;"><br><small style="color:#666;">Format: angka (mata uang otomatis IDR). Digunakan untuk Freehold atau Harga Jual Utama.</small></td></tr>';
        echo '<tr><th>Harga Jual Leasehold</th><td><input type="text" name="rprop_leasehold_price" value="' . esc_attr($leasehold_price) . '" placeholder="Contoh: 3.500.000.000 atau Not Available" style="width:100%; max-width:400px;"><br><small style="color:#666;">Opsional: Isi jika properti memiliki 2 opsi jual (Freehold & Leasehold sekaligus).</small></td></tr>';
        echo '<tr><th>Harga Sewa Bulanan</th><td><input type="text" name="rprop_monthly_price" value="' . esc_attr($monthly) . '" placeholder="Contoh: 25.000.000 atau Not Available" style="width:100%; max-width:400px;"></td></tr>';
        echo '<tr><th>Harga Sewa Tahunan</th><td><input type="text" name="rprop_yearly_price" value="' . esc_attr($yearly) . '" placeholder="Contoh: 280.000.000 atau Not Available" style="width:100%; max-width:400px;"></td></tr>';
        echo '</table>';
    }

    public function render_general_info_box($post) {
        $land_size     = get_post_meta($post->ID, '_rprop_land_size', true);
        $building_size = get_post_meta($post->ID, '_rprop_building_size', true);
        $year_built    = get_post_meta($post->ID, '_rprop_year_built', true);
        $floors        = get_post_meta($post->ID, '_rprop_floors', true);
        $style         = get_post_meta($post->ID, '_rprop_style', true);
        $environment   = get_post_meta($post->ID, '_rprop_environment', true);
        $imb           = get_post_meta($post->ID, '_rprop_imb', true);
        $zone          = get_post_meta($post->ID, '_rprop_zone', true);
        $lease_period  = get_post_meta($post->ID, '_rprop_lease_period', true);
        $custom_rows   = get_post_meta($post->ID, '_rprop_general_custom', true);

        echo '<table class="form-table">';
        echo '<tr><th style="width:180px;">Luas Tanah</th><td><input type="text" name="rprop_land_size" value="' . esc_attr($land_size) . '" placeholder="Contoh: 250 m² / 2.5 Are" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Luas Bangunan</th><td><input type="text" name="rprop_building_size" value="' . esc_attr($building_size) . '" placeholder="Contoh: 180 m²" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Tahun Bangunan</th><td><input type="text" name="rprop_year_built" value="' . esc_attr($year_built) . '" placeholder="Contoh: 2024" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Jumlah Floor / Lantai</th><td><input type="text" name="rprop_floors" value="' . esc_attr($floors) . '" placeholder="Contoh: 1, 2" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Style / Design</th><td><input type="text" name="rprop_style" value="' . esc_attr($style) . '" placeholder="Contoh: Modern, Tropical, Balinese" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Lingkungan</th><td><input type="text" name="rprop_environment" value="' . esc_attr($environment) . '" placeholder="Contoh: Perumahan, Villa Complex" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>IMB / SLF</th><td><input type="text" name="rprop_imb" value="' . esc_attr($imb) . '" placeholder="Contoh: SLF Fungsi Usaha / Pondok Wisata" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Zona</th><td><input type="text" name="rprop_zone" value="' . esc_attr($zone) . '" placeholder="Contoh: Kuning (Perumahan), Pink (Tourism)" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Masa Sewa</th><td><input type="text" name="rprop_lease_period" value="' . esc_attr($lease_period) . '" placeholder="Contoh: 23 tahun" style="width:100%; max-width:340px;"></td></tr>';
        echo '</table>';

        $this->render_custom_repeater('general', $custom_rows);
    }

    public function render_details_box($post) {
        $beds        = get_post_meta($post->ID, '_rprop_bedrooms', true);
        $baths       = get_post_meta($post->ID, '_rprop_bathrooms', true);
        $living      = get_post_meta($post->ID, '_rprop_living_room', true);
        $dining      = get_post_meta($post->ID, '_rprop_dining_room', true);
        $kitchen     = get_post_meta($post->ID, '_rprop_kitchen', true);
        $storage     = get_post_meta($post->ID, '_rprop_storage', true);
        $custom_rows = get_post_meta($post->ID, '_rprop_indoor_custom', true);

        echo '<table class="form-table">';
        echo '<tr><th style="width:180px;">Kamar Tidur</th><td><input type="text" name="rprop_bedrooms" value="' . esc_attr($beds) . '" placeholder="Contoh: 2, 3 Ensuite, 2+1" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Kamar Mandi</th><td><input type="text" name="rprop_bathrooms" value="' . esc_attr($baths) . '" placeholder="Contoh: 2, 3" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Ruang Tamu</th><td><input type="text" name="rprop_living_room" value="' . esc_attr($living) . '" placeholder="Contoh: Enclosed / Open" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Ruang Makan</th><td><input type="text" name="rprop_dining_room" value="' . esc_attr($dining) . '" placeholder="Contoh: Enclosed / Open" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Dapur</th><td><input type="text" name="rprop_kitchen" value="' . esc_attr($kitchen) . '" placeholder="Contoh: Enclosed, Fully Equipped" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Gudang</th><td><input type="text" name="rprop_storage" value="' . esc_attr($storage) . '" placeholder="Contoh: Ya / Tidak" style="width:100%; max-width:340px;"></td></tr>';
        echo '</table>';

        $this->render_custom_repeater('indoor', $custom_rows);
    }

    public function render_outdoor_box($post) {
        $outdoor_pool = get_post_meta($post->ID, '_rprop_outdoor_pool', true);
        $terrace      = get_post_meta($post->ID, '_rprop_terrace', true);
        $balcony      = get_post_meta($post->ID, '_rprop_balcony', true);
        $garden       = get_post_meta($post->ID, '_rprop_garden', true);
        $custom_rows  = get_post_meta($post->ID, '_rprop_outdoor_custom', true);

        echo '<table class="form-table">';
        echo '<tr><th style="width:180px;">Kolam Berenang</th><td><input type="text" name="rprop_outdoor_pool" value="' . esc_attr($outdoor_pool) . '" placeholder="Contoh: Ya (3x7m) / Private Pool" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Teras</th><td><input type="text" name="rprop_terrace" value="' . esc_attr($terrace) . '" placeholder="Contoh: Ya" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Balkon</th><td><input type="text" name="rprop_balcony" value="' . esc_attr($balcony) . '" placeholder="Contoh: Ya" style="width:100%; max-width:340px;"></td></tr>';
        echo '<tr><th>Taman</th><td><input type="text" name="rprop_garden" value="' . esc_attr($garden) . '" placeholder="Contoh: Ya / Tropical Garden" style="width:100%; max-width:340px;"></td></tr>';
        echo '</table>';

        $this->render_custom_repeater('outdoor', $custom_rows);
    }

    public function render_legal_box($post) {
        $cert = get_post_meta($post->ID, '_rprop_certificate', true);
        $ref = get_post_meta($post->ID, '_rprop_ref_code', true);

        echo '<p><label>Reference Code:</label><br>';
        echo '<input type="text" name="rprop_ref_code" value="' . esc_attr($ref) . '" placeholder="Kosongkan = auto (RP-0001)" style="width:100%;margin-top:5px;">';
        echo '<small style="color:#666;">Muncul di Property Sheet & single post.</small></p>';

        echo '<p><label>Jenis Sertifikat:</label><br>';
        echo '<select name="rprop_certificate" style="width:100%;margin-top:5px;"><option value="">- Pilih -</option>';
        echo '<option value="Freehold (SHM)" ' . selected($cert, 'Freehold (SHM)', false) . '>Freehold (SHM)</option>';
        echo '<option value="Leasehold (Hak Sewa)" ' . selected($cert, 'Leasehold (Hak Sewa)', false) . '>Leasehold (Hak Sewa)</option>';
        echo '<option value="HGB (Hak Guna Bangunan)" ' . selected($cert, 'HGB (Hak Guna Bangunan)', false) . '>HGB (Hak Guna Bangunan)</option>';
        echo '<option value="Hak Pakai" ' . selected($cert, 'Hak Pakai', false) . '>Hak Pakai</option></select></p>';
    }

    public function render_admin_note_box($post) {
        $note = get_post_meta($post->ID, '_rprop_admin_note', true);
        echo '<p><label for="rprop_admin_note"><strong>Note (Internal Admin Only):</strong></label><br>';
        echo '<textarea id="rprop_admin_note" name="rprop_admin_note" rows="4" placeholder="Contoh: Nama villa asli, pemilik, atau catatan cek duplikat..." style="width:100%;margin-top:5px;">' . esc_textarea($note) . '</textarea>';
        echo '<small style="color:#666;">Hanya untuk catatan internal admin di CMS Dashboard. Tidak akan muncul di halaman Single Property.</small></p>';
    }

    public function render_contact_box($post) {
        $wa = get_post_meta($post->ID, '_rprop_cta_whatsapp', true);
        $email = get_post_meta($post->ID, '_rprop_cta_email', true);
        echo '<p><label>Nomor WhatsApp (CTA):</label><br><input type="text" name="rprop_cta_whatsapp" value="' . esc_attr($wa) . '" placeholder="6281212121482" style="width:100%;margin-top:5px;"><small style="color:#666;">Format: 628xxx (tanpa + atau 0). Kosongkan = otomatis 6281212121482.</small></p>';
        echo '<p><label>Alamat Email (CTA):</label><br><input type="email" name="rprop_cta_email" value="' . esc_attr($email) . '" placeholder="hello@property-r.com" style="width:100%;margin-top:5px;"><small style="color:#666;">Kosongkan = otomatis hello@property-r.com.</small></p>';
    }

    public function render_gallery_box($post) {
        $gallery_ids = get_post_meta($post->ID, '_rprop_gallery_ids', true);
        echo '<p style="margin-bottom:15px;"><strong>Cara Pakai:</strong> Pilih foto dari Media Library, lalu <strong>seret (drag &amp; drop)</strong> untuk mengatur urutan. Foto paling pertama otomatis menjadi <strong>"Utama"</strong> dan tampil pertama di Card Catalog.</p>';
        echo '<p style="margin-bottom:15px;">';
        echo '<button type="button" id="rprop_gallery_btn" class="button button-primary" style="margin-right:10px;">📸 Pilih / Tambah Foto Galeri</button>';
        echo '<button type="button" id="rprop_gallery_clear" class="button" style="color:#a00;">🗑️ Hapus Semua</button>';
        echo '</p>';
        echo '<input type="hidden" name="rprop_gallery_ids" id="rprop_gallery_ids" value="' . esc_attr($gallery_ids) . '">';
        echo '<div id="rprop_gallery_preview" style="margin-top:15px;display:flex;flex-wrap:wrap;gap:8px;padding:15px;background:#f9f9f9;border:1px solid #ddd;border-radius:4px;min-height:60px;">';
        if ($gallery_ids) {
            $ids_array = array_map('intval', explode(',', $gallery_ids));
            $count = 0;
            foreach ($ids_array as $id) {
                if ($id > 0) {
                    $url = wp_get_attachment_image_url($id, 'thumbnail');
                    if ($url) {
                        echo '<div class="rprop-gal-item" data-id="' . esc_attr($id) . '" style="position:relative;cursor:grab;width:100px;height:100px;border-radius:4px;overflow:hidden;border:1px solid #cbd5e1;background:#f1f5f9;">';
                        echo '<img src="' . esc_url($url) . '" style="width:100%;height:100%;object-fit:cover;display:block;pointer-events:none;">';
                        if ($count === 0) echo '<span class="rprop-gal-badge" style="position:absolute;top:3px;left:3px;background:#008B94;color:#fff;font-size:10px;font-weight:700;padding:2px 6px;border-radius:3px;pointer-events:none;">Utama</span>';
                        echo '<button type="button" class="rprop-gal-remove" title="Hapus foto ini" style="position:absolute;top:3px;right:3px;width:20px;height:20px;border:none;border-radius:50%;background:rgba(15,23,42,0.75);color:#fff;font-size:13px;line-height:1;padding:0;cursor:pointer;display:flex;align-items:center;justify-content:center;">&times;</button>';
                        echo '</div>';
                        $count++;
                    }
                }
            }
            if ($count === 0) echo '<p class="rprop-gal-empty" style="color:#666;font-style:italic;margin:0;">Belum ada foto galeri.</p>';
        } else {
            echo '<p class="rprop-gal-empty" style="color:#666;font-style:italic;margin:0;">Belum ada foto galeri. Klik tombol "Pilih / Tambah Foto Galeri" untuk mulai.</p>';
        }
        echo '</div>';
        echo '<p style="margin-top:10px;color:#666;font-size:12px;"><strong>Catatan:</strong> Urutan foto di sini menentukan slide pertama di Card Catalog, galeri Single Property, dan lembar Print Property Sheet. Tampilkan di Elementor dengan shortcode <code>[rprop_gallery]</code>.</p>';
    }

    public function render_video_box($post) {
        $video_url = get_post_meta($post->ID, '_rprop_video_url', true);
        echo '<p style="margin:0 0 10px;"><label for="rprop_video_url"><strong>Link Video Tour (Opsional):</strong></label></p>';
        echo '<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">';
        echo '<input type="url" name="rprop_video_url" id="rprop_video_url" value="' . esc_attr($video_url) . '" placeholder="https://youtu.be/... atau link YouTube Shorts, IG Reels, TikTok, atau Media WP (.mp4)" style="flex:1;min-width:260px;">';
        echo '<button type="button" id="rprop_video_pick_btn" class="button">🎥 Pilih dari Media Library</button>';
        echo '<button type="button" id="rprop_video_clear_btn" class="button" style="color:#a00;">Hapus</button>';
        echo '</div>';
        echo '<p style="margin:8px 0 0;color:#666;font-size:12px;">Mendukung: <strong>YouTube</strong>, <strong>YouTube Shorts</strong>, <strong>Instagram Reels</strong>, <strong>TikTok</strong>, dan <strong>video Media Library WordPress</strong> (<code>.mp4</code>, <code>.webm</code>, <code>.mov</code>). Kosongkan jika properti belum punya video. Tampilkan di Elementor dengan shortcode <code>[rprop_video]</code>.</p>';
    }

    /* =====================================================
       6. SAVE META BOXES (+ Auto Reference Code)
       ===================================================== */
    public function save_meta_boxes($post_id) {
        if (!isset($_POST['rprop_nonce']) || !wp_verify_nonce($_POST['rprop_nonce'], 'rprop_save_meta')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;

        $text_fields = array(
            'rprop_price', 'rprop_leasehold_price', 'rprop_monthly_price', 'rprop_yearly_price',
            'rprop_land_size', 'rprop_building_size',
            'rprop_year_built', 'rprop_floors', 'rprop_style', 'rprop_environment',
            'rprop_imb', 'rprop_zone', 'rprop_lease_period',
            'rprop_bedrooms', 'rprop_bathrooms',
            'rprop_living_room', 'rprop_dining_room', 'rprop_kitchen', 'rprop_storage',
            'rprop_outdoor_pool', 'rprop_terrace', 'rprop_balcony', 'rprop_garden',
            'rprop_address', 'rprop_maps_url',
            'rprop_certificate', 'rprop_cta_whatsapp', 'rprop_cta_email',
            'rprop_gallery_ids', 'rprop_ref_code'
        );
        foreach ($text_fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
            }
        }
        if (isset($_POST['rprop_admin_note'])) {
            update_post_meta($post_id, '_rprop_admin_note', sanitize_textarea_field($_POST['rprop_admin_note']));
        }
        if (isset($_POST['rprop_video_url'])) {
            $vid_url = esc_url_raw(trim($_POST['rprop_video_url']));
            if ($vid_url !== '') {
                update_post_meta($post_id, '_rprop_video_url', $vid_url);
            } else {
                delete_post_meta($post_id, '_rprop_video_url');
            }
        }

        // Simpan Dynamic Custom Fields (General, Indoor, Outdoor)
        foreach (array('general', 'indoor', 'outdoor') as $group) {
            $labels = isset($_POST['rprop_' . $group . '_custom_label']) && is_array($_POST['rprop_' . $group . '_custom_label'])
                ? $_POST['rprop_' . $group . '_custom_label'] : array();
            $values = isset($_POST['rprop_' . $group . '_custom_value']) && is_array($_POST['rprop_' . $group . '_custom_value'])
                ? $_POST['rprop_' . $group . '_custom_value'] : array();

            $rows = array();
            $max  = max(count($labels), count($values));
            for ($i = 0; $i < $max; $i++) {
                $lbl = isset($labels[$i]) ? sanitize_text_field($labels[$i]) : '';
                $val = isset($values[$i]) ? sanitize_text_field($values[$i]) : '';
                if ($lbl !== '' || $val !== '') {
                    $rows[] = array('label' => $lbl, 'value' => $val);
                }
            }
            update_post_meta($post_id, '_rprop_' . $group . '_custom', $rows);
        }

        // Auto-generate Reference Code jika kosong
        $ref = isset($_POST['rprop_ref_code']) ? sanitize_text_field($_POST['rprop_ref_code']) : '';
        if ($ref === '') {
            $ref = 'RP-' . str_pad($post_id, 4, '0', STR_PAD_LEFT);
            update_post_meta($post_id, '_rprop_ref_code', $ref);
        }

        // Default Kontak CTA jika dikosongkan
        $wa_cta = isset($_POST['rprop_cta_whatsapp']) ? trim(sanitize_text_field($_POST['rprop_cta_whatsapp'])) : '';
        if ($wa_cta === '') {
            update_post_meta($post_id, '_rprop_cta_whatsapp', '6281212121482');
        }
        $email_cta = isset($_POST['rprop_cta_email']) ? trim(sanitize_text_field($_POST['rprop_cta_email'])) : '';
        if ($email_cta === '') {
            update_post_meta($post_id, '_rprop_cta_email', 'hello@property-r.com');
        }

        // Sinkronkan _rprop_pool & _rprop_parking dari Features & Amenities (agar ikon di Catalog & Similar tetap akurat)
        $this->sync_pool_parking_meta($post_id);

        // Simpan versi numerik untuk filter Price Range & Bedrooms
        $this->save_numeric_meta($post_id);
    }

    private function parse_numeric_price($val) {
        $raw = trim((string) $val);
        if ($raw === '') return '';
        $lower = strtolower($raw);
        if (in_array($lower, array('not available', 'n/a', 'na', '-', 'none', '0'), true)) {
            return '';
        }
        $digits = preg_replace('/[^0-9]/', '', $raw);
        return ($digits !== '' && intval($digits) > 0) ? intval($digits) : '';
    }

    private function parse_numeric_bedrooms($val) {
        $raw = trim((string) $val);
        if ($raw === '') return '';
        if (preg_match('/(\d+)/', $raw, $m)) {
            return intval($m[1]);
        }
        return '';
    }

    private function save_numeric_meta($post_id) {
        $price_map = array(
            '_rprop_price'           => '_rprop_price_num',
            '_rprop_leasehold_price' => '_rprop_leasehold_num',
            '_rprop_monthly_price'   => '_rprop_monthly_num',
            '_rprop_yearly_price'    => '_rprop_yearly_num',
        );
        foreach ($price_map as $src => $dst) {
            $num = $this->parse_numeric_price(get_post_meta($post_id, $src, true));
            if ($num !== '') {
                update_post_meta($post_id, $dst, $num);
            } else {
                delete_post_meta($post_id, $dst);
            }
        }

        $beds_num = $this->parse_numeric_bedrooms(get_post_meta($post_id, '_rprop_bedrooms', true));
        if ($beds_num !== '') {
            update_post_meta($post_id, '_rprop_bedrooms_num', $beds_num);
        } else {
            delete_post_meta($post_id, '_rprop_bedrooms_num');
        }
    }

    public function maybe_index_numeric_meta() {
        if (get_option('rprop_numeric_indexed_v1')) return;
        $ids = get_posts(array(
            'post_type'      => 'property',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ));
        if (!empty($ids)) {
            foreach ($ids as $pid) {
                $this->save_numeric_meta($pid);
            }
        }
        update_option('rprop_numeric_indexed_v1', 1);
    }

    public function sync_feature_flags_from_terms($object_id, $terms, $tt_ids, $taxonomy) {
        if ($taxonomy === 'property_feature' && get_post_type($object_id) === 'property') {
            $this->sync_pool_parking_meta($object_id);
        }
    }

    private function sync_pool_parking_meta($post_id) {
        $feat_names = wp_get_post_terms($post_id, 'property_feature', array('fields' => 'names'));
        $outdoor_pool = strtolower(trim((string) get_post_meta($post_id, '_rprop_outdoor_pool', true)));
        $has_pool    = ($outdoor_pool !== '' && !in_array($outdoor_pool, array('no', 'tidak', 'none', '-', '0'), true)) ? 1 : 0;
        $has_parking = 0;

        if (!empty($feat_names) && !is_wp_error($feat_names)) {
            foreach ($feat_names as $fn) {
                $fl = strtolower($fn);
                if (strpos($fl, 'pool') !== false || strpos($fl, 'kolam') !== false) {
                    $has_pool = 1;
                }
                if (strpos($fl, 'park') !== false) {
                    $has_parking = 1;
                }
            }
        }
        update_post_meta($post_id, '_rprop_pool', $has_pool);
        update_post_meta($post_id, '_rprop_parking', $has_parking);
    }

    /* =====================================================
       7. ADMIN COLUMNS
       ===================================================== */
	public function set_custom_columns($columns) {
		$new_columns = array();
		foreach ($columns as $key => $value) {
			if ($key === 'title') {
				$new_columns[$key] = $value;
				$new_columns['rprop_txn'] = 'Tipe Transaksi'; // BARU
				$new_columns['rprop_status'] = 'Status';      // BARU
				$new_columns['rprop_ref'] = 'Ref Code';
				$new_columns['rprop_note'] = 'Note';
				$new_columns['rprop_price'] = 'Harga';
				$new_columns['rprop_specs'] = 'Spesifikasi';
			} else {
				$new_columns[$key] = $value;
			}
		}
		return $new_columns;
	}

	public function render_custom_columns($column, $post_id) {
		// KOLOM TIPE TRANSAKSI
		if ($column == 'rprop_txn') {
			$terms = get_the_terms($post_id, 'transaction_type');
			if ($terms && !is_wp_error($terms)) {
				foreach ($terms as $term) {
					echo '<span style="background:#e0f2f1;color:#00695c;padding:3px 8px;border-radius:4px;font-size:11px;font-weight:700;margin-right:4px;">' . esc_html($term->name) . '</span>';
				}
			} else {
				echo '<em style="color:#999;">-</em>';
			}
		}

		// KOLOM STATUS
		if ($column == 'rprop_status') {
			$terms = get_the_terms($post_id, 'property_status');
			if ($terms && !is_wp_error($terms)) {
				foreach ($terms as $term) {
					$bg = '#e0f2f1'; $color = '#00695c'; // Default (Active)
					$slug = $term->slug;
					if ($slug === 'sold') { $bg = '#ffebee'; $color = '#c62828'; }
					elseif ($slug === 'in-contract' || $slug === 'booked') { $bg = '#fff3e0'; $color = '#ef6c00'; }

					echo '<span style="background:' . $bg . ';color:' . $color . ';padding:3px 8px;border-radius:4px;font-size:11px;font-weight:700;">' . esc_html($term->name) . '</span>';
				}
			} else {
				echo '<em style="color:#999;">-</em>';
			}
		}

		// KOLOM REF CODE
		if ($column == 'rprop_ref') {
			$ref = get_post_meta($post_id, '_rprop_ref_code', true);
			echo $ref ? '<code>' . esc_html($ref) . '</code>' : '<em style="color:#999;">-</em>';
		}

		// KOLOM NOTE (INTERNAL ADMIN ONLY)
		if ($column == 'rprop_note') {
			$note = trim((string) get_post_meta($post_id, '_rprop_admin_note', true));
			echo $note !== '' ? '<span style="color:#334155;font-size:12px;line-height:1.4;display:block;max-width:220px;">' . nl2br(esc_html($note)) . '</span>' : '<em style="color:#999;">-</em>';
		}

		// KOLOM HARGA
		if ($column == 'rprop_price') {
			$price = get_post_meta($post_id, '_rprop_price', true);
			$leasehold_price = get_post_meta($post_id, '_rprop_leasehold_price', true);
			$monthly = get_post_meta($post_id, '_rprop_monthly_price', true);
			$yearly = get_post_meta($post_id, '_rprop_yearly_price', true);
			if ($price) echo '<strong>' . esc_html($price) . '</strong>';
			if ($leasehold_price) echo '<br><small style="color:#008B94;">Lease: ' . esc_html($leasehold_price) . '</small>';
			if ($monthly) echo '<br><small style="color:#008B94;">Bln: ' . esc_html($monthly) . '</small>';
			if ($yearly) echo '<br><small style="color:#008B94;">Thn: ' . esc_html($yearly) . '</small>';
			if (!$price && !$leasehold_price && !$monthly && !$yearly) echo '<em style="color:#999;">-</em>';
		}

		// KOLOM SPESIFIKASI
		if ($column == 'rprop_specs') {
			$beds = get_post_meta($post_id, '_rprop_bedrooms', true);
			$baths = get_post_meta($post_id, '_rprop_bathrooms', true);
			$land = get_post_meta($post_id, '_rprop_land_size', true);
			$building = get_post_meta($post_id, '_rprop_building_size', true);
			$specs = array();
			if ($beds) $specs[] = '🛏️ ' . esc_html($beds);
			if ($baths) $specs[] = '🚿 ' . esc_html($baths);
			if ($land) $specs[] = '📐 ' . esc_html($land);
			if ($building) $specs[] = '🏠 ' . esc_html($building);
			echo !empty($specs) ? implode('<br>', $specs) : '<em style="color:#999;">-</em>';
		}
	}

    /* =====================================================
       7b. ADMIN SEARCH: DUKUNG PENCARIAN REF CODE & NOTE
       ===================================================== */
    private function is_property_admin_search($query) {
        global $pagenow;
        return is_admin()
            && $pagenow === 'edit.php'
            && ($query instanceof WP_Query)
            && $query->is_main_query()
            && $query->is_search()
            && $query->get('post_type') === 'property'
            && trim((string) $query->get('s')) !== '';
    }

    public function admin_search_join($join, $query) {
        if (!$this->is_property_admin_search($query)) {
            return $join;
        }
        global $wpdb;
        if (strpos($join, 'rprop_search_meta') === false) {
            $join .= " LEFT JOIN {$wpdb->postmeta} AS rprop_search_meta ON ({$wpdb->posts}.ID = rprop_search_meta.post_id AND rprop_search_meta.meta_key IN ('_rprop_ref_code', '_rprop_admin_note'))";
        }
        return $join;
    }

    public function admin_search_clause($search, $query) {
        if (!$this->is_property_admin_search($query) || empty($search)) {
            return $search;
        }
        $term = trim((string) $query->get('s'));
        if ($term === '') {
            return $search;
        }
        global $wpdb;
        $like = '%' . $wpdb->esc_like($term) . '%';
        $meta_or = $wpdb->prepare('(rprop_search_meta.meta_value LIKE %s)', $like);
        if (preg_match('/^\s*AND\s*\(/i', $search)) {
            $search = preg_replace('/^\s*AND\s*\(/i', ' AND (' . $meta_or . ' OR (', $search, 1) . ')';
        }
        return $search;
    }

    public function admin_search_distinct($distinct, $query) {
        if (!$this->is_property_admin_search($query)) {
            return $distinct;
        }
        return 'DISTINCT';
    }

    /* =====================================================
       8. SHORTCODE: [rprop_gallery]
       ===================================================== */
    public function register_shortcodes() {
        add_shortcode('rprop_gallery', array($this, 'shortcode_gallery'));
    }

    // Helper: cari ID property yang valid (dukung Elementor Popup via referer)
    private function resolve_property_id($attr_id) {
        if (!empty($attr_id)) return intval($attr_id);
        $post_id = get_the_ID();
        if ($post_id && get_post_type($post_id) === 'property') return $post_id;
        $referer = wp_get_referer();
        if ($referer) {
            $ref_id = url_to_postid($referer);
            if ($ref_id && get_post_type($ref_id) === 'property') return $ref_id;
        }
        return ($post_id && get_post_type($post_id) === 'property') ? $post_id : 0;
    }

    // --- SHORTCODE GALERI (Slider Utama + Thumbnail Navigasi s/d 20 Foto) ---
    public function shortcode_gallery($atts) {
        $atts = shortcode_atts(array(
            'id'    => 0,
            'limit' => 20, // Maksimal 20 foto
        ), $atts, 'rprop_gallery');

        $post_id = $this->resolve_property_id($atts['id']);
        if (!$post_id) return '';

        $gallery_ids = get_post_meta($post_id, '_rprop_gallery_ids', true);
        $ids = $gallery_ids ? array_filter(array_map('intval', explode(',', $gallery_ids))) : array();

        // Fallback jika belum ada galeri: gunakan Featured Image
        if (empty($ids) && has_post_thumbnail($post_id)) {
            $ids = array(get_post_thumbnail_id($post_id));
        }

        if (empty($ids)) return '';

        // Ambil maksimal sesuai limit (default 20 foto)
        $limit = max(1, min(30, intval($atts['limit'])));
        $ids = array_slice($ids, 0, $limit);
        $total_photos = count($ids);

        $uid = 'rprop-slider-' . $post_id . '-' . wp_rand(100, 999);
        $title = get_the_title($post_id);

        ob_start(); ?>
        <style>
        .rprop-gallery-wrapper {
            max-width: 100%;
            margin: 20px 0;
            user-select: none;
            font-family: inherit;
        }
        /* Panggung Foto Utama */
        .rprop-stage {
            position: relative;
            width: 100%;
            height: 480px;
            background: #1a1a1a;
            border-radius: 12px;
            overflow: hidden;
        }
        .rprop-main-slide {
            display: none;
            width: 100%;
            height: 100%;
        }
        .rprop-main-slide.is-active {
            display: block;
        }
        .rprop-main-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        /* Tombol Navigasi < dan > */
        .rprop-nav-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 44px;
            height: 44px;
            background: rgba(0, 0, 0, 0.45);
            color: #fff;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            font-size: 20px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.25s ease;
            z-index: 5;
            backdrop-filter: blur(4px);
        }
        .rprop-nav-arrow:hover {
            background: rgba(0, 139, 148, 0.9);
            transform: translateY(-50%) scale(1.08);
        }
        .rprop-nav-prev { left: 16px; }
        .rprop-nav-next { right: 16px; }

        /* Badge Counter Foto */
        .rprop-badge-count {
            position: absolute;
            bottom: 16px;
            right: 16px;
            background: rgba(0, 0, 0, 0.65);
            color: #fff;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
            z-index: 5;
        }

        /* Thumbnail Strip Bawah */
        .rprop-thumbs-strip {
            display: flex;
            gap: 10px;
            margin-top: 12px;
            overflow-x: auto;
            scroll-behavior: smooth;
            padding-bottom: 6px;
            -webkit-overflow-scrolling: touch;
        }
        .rprop-thumbs-strip::-webkit-scrollbar {
            height: 5px;
        }
        .rprop-thumbs-strip::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        .rprop-thumb-item {
            flex: 0 0 115px;
            height: 75px;
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
            opacity: 0.55;
            transition: all 0.2s ease;
            border: 2px solid transparent;
        }
        .rprop-thumb-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .rprop-thumb-item:hover {
            opacity: 0.85;
        }
        .rprop-thumb-item.is-active {
            opacity: 1;
            border-color: #008B94;
            transform: scale(0.97);
        }

        /* Responsif HP */
        @media (max-width: 768px) {
            .rprop-stage { height: 280px; }
            .rprop-nav-arrow { width: 36px; height: 36px; font-size: 16px; }
            .rprop-nav-prev { left: 10px; }
            .rprop-nav-next { right: 10px; }
            .rprop-thumb-item { flex: 0 0 85px; height: 58px; }
        }
        </style>

        <div class="rprop-gallery-wrapper" id="<?php echo esc_attr($uid); ?>">
            <!-- 1. Panggung Foto Utama -->
            <div class="rprop-stage">
                <?php foreach ($ids as $index => $img_id) : 
                    $large_url = wp_get_attachment_image_url($img_id, 'large');
                    $full_url  = wp_get_attachment_image_url($img_id, 'full');
                    if (!$large_url) continue;
                ?>
                    <div class="rprop-main-slide <?php echo $index === 0 ? 'is-active' : ''; ?>" data-index="<?php echo $index; ?>">
                        <a href="<?php echo esc_url($full_url); ?>" data-elementor-open-lightbox="yes" data-elementor-lightbox-slideshow="<?php echo esc_attr($uid); ?>" title="<?php echo esc_attr($title); ?>">
                            <img src="<?php echo esc_url($large_url); ?>" alt="<?php echo esc_attr($title . ' - Foto ' . ($index + 1)); ?>" loading="<?php echo $index === 0 ? 'eager' : 'lazy'; ?>">
                        </a>
                    </div>
                <?php endforeach; ?>

                <?php if ($total_photos > 1) : ?>
                    <button type="button" class="rprop-nav-arrow rprop-nav-prev" aria-label="Foto Sebelumnya">&lt;</button>
                    <button type="button" class="rprop-nav-arrow rprop-nav-next" aria-label="Foto Selanjutnya">&gt;</button>
                    <div class="rprop-badge-count">
                        <span class="rprop-current-idx">1</span> / <?php echo $total_photos; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 2. Strip Thumbnail Bawah -->
            <?php if ($total_photos > 1) : ?>
                <div class="rprop-thumbs-strip">
                    <?php foreach ($ids as $index => $img_id) : 
                        $thumb_url = wp_get_attachment_image_url($img_id, 'thumbnail');
                        if (!$thumb_url) continue;
                    ?>
                        <div class="rprop-thumb-item <?php echo $index === 0 ? 'is-active' : ''; ?>" data-index="<?php echo $index; ?>">
                            <img src="<?php echo esc_url($thumb_url); ?>" alt="Thumb <?php echo $index + 1; ?>" loading="lazy">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <script>
        (function() {
            var root = document.getElementById('<?php echo esc_js($uid); ?>');
            if (!root) return;

            var slides = root.querySelectorAll('.rprop-main-slide');
            var thumbs = root.querySelectorAll('.rprop-thumb-item');
            var counter = root.querySelector('.rprop-current-idx');
            var btnPrev = root.querySelector('.rprop-nav-prev');
            var btnNext = root.querySelector('.rprop-nav-next');
            var currentIndex = 0;
            var total = slides.length;

            if (total <= 1) return;

            function goTo(index) {
                if (index < 0) index = total - 1;
                if (index >= total) index = 0;
                currentIndex = index;

                slides.forEach(function(s) { s.classList.remove('is-active'); });
                thumbs.forEach(function(t) { t.classList.remove('is-active'); });

                slides[currentIndex].classList.add('is-active');
                if (thumbs[currentIndex]) {
                    thumbs[currentIndex].classList.add('is-active');
                    thumbs[currentIndex].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                }

                if (counter) counter.textContent = (currentIndex + 1);
            }

            if (btnPrev) btnPrev.addEventListener('click', function(e) { e.preventDefault(); goTo(currentIndex - 1); });
            if (btnNext) btnNext.addEventListener('click', function(e) { e.preventDefault(); goTo(currentIndex + 1); });

            thumbs.forEach(function(thumb) {
                thumb.addEventListener('click', function() {
                    var idx = parseInt(this.getAttribute('data-index'), 10);
                    goTo(idx);
                });
            });

            // Touch Swipe HP
            var startX = 0;
            var stage = root.querySelector('.rprop-stage');
            stage.addEventListener('touchstart', function(e) {
                startX = e.changedTouches[0].screenX;
            }, { passive: true });

            stage.addEventListener('touchend', function(e) {
                var endX = e.changedTouches[0].screenX;
                if (startX - endX > 45) goTo(currentIndex + 1);
                if (endX - startX > 45) goTo(currentIndex - 1);
            }, { passive: true });
        })();
        </script>
        <?php
        return ob_get_clean();
    }
}

new RProperty_Listing();