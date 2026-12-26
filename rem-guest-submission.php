<?php
/**
 * Plugin Name: REM - Guest Submission
 * Plugin URI: https://wp-rem.com/addons/rem-guest-submission/
 * Description: Enables visitors/non-logged-in users to submit listings.
 * Version: 1.3
 * Author: WebCodingPlace
 * Author URI: https://webcodingplace.com/
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: real-estate-manager
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define('REM_GU_PATH', untrailingslashit(plugin_dir_path( __FILE__ )) );
define('REM_GU_URL', untrailingslashit(plugin_dir_url( __FILE__ )) );

/**
*   Guest User Addon
*/
class RemGuestUserAddon {

    const NONCE_ACTION = 'rem_guest_submission';
    const HONEYPOT     = 'rem_gu_website';

    // True only while the guest form is being printed, because the agent form uses the same hooks.
    private $rendering = false;
    
    function __construct(){
        add_shortcode( 'rem_create_property_guest', array($this, 'create_property') );
        add_action( 'wp_ajax_nopriv_rem_guest_create_pro_ajax', array($this, 'save_property_frontend' ) );
        add_action( 'wp_ajax_rem_guest_create_pro_ajax', array($this, 'save_property_frontend' ) );
        add_action( 'rem_create_property_before_submit', array($this, 'render_form_extras' ), 5 );
        add_filter( 'rem_admin_settings_fields', array($this, 'add_captcha_setting' ) );
    }
    function create_property($attrs){

        extract( shortcode_atts( array(
            'style' => '',
        ), $attrs ) );

        global $rem_ob;
        wp_enqueue_media();
        rem_load_bs_and_fa();
        rem_load_basic_styles();
        $images_limit = rem_get_option('gallery_images_limit', 0);
        wp_enqueue_style( 'rem-admin-css', REM_URL . '/assets/admin/css/admin.css' );
        
        wp_enqueue_script( 'wp-ajax-response' );
        wp_enqueue_script('image-edit');
        wp_enqueue_style('imgareaselect');
        
        wp_enqueue_style( 'rem-easydropdown-css', REM_URL . '/assets/front/lib/easydropdown.css' );
        wp_enqueue_style( 'rem-labelauty-css', REM_URL . '/assets/front/lib/labelauty.css' );
        wp_enqueue_script( 'rem-labelauty', REM_URL . '/assets/front/lib/labelauty.min.js', array('jquery'));
        wp_enqueue_script( 'rem-easy-drop', REM_URL . '/assets/front/lib/jquery.easydropdown.min.js', array('jquery'));
        wp_enqueue_script( 'rem-match-height', REM_URL . '/assets/front/lib/jquery.matchheight-min.js', array('jquery'));
        wp_enqueue_script( 'rem-tooltip', REM_URL . '/assets/front/lib/tooltip.js', array('jquery'));
        wp_enqueue_style( 'rem-select2-css', REM_URL . '/assets/admin/css/select2.min.css' );
        wp_enqueue_script( 'rem-select2-js', REM_URL . '/assets/admin/js/select2.min.js' , array('jquery'));
            
        // If Map is enabled
        if (rem_get_option('single_property_map', 'enable') == 'enable') {

            $def_lat = rem_get_option('default_map_lat', '-33.890542'); 
            $def_long = rem_get_option('default_map_long', '151.274856');
            $zoom_level = rem_get_option('maps_zoom_level', '18');
            $map_type = rem_get_option( 'maps_type', 'roadmap');
            $maps_api = apply_filters( 'rem_maps_api', '');
            $drag_icon = apply_filters( 'rem_maps_drag_icon', REM_URL.'/assets/images/pin-drag.png' );
            if (rem_get_option('use_map_from', 'leaflet') == 'leaflet') {
                wp_enqueue_style( 'rem-leaflet-css', REM_URL . '/assets/front/leaflet/leaflet.css');
                wp_enqueue_script( 'rem-leaflet-js', REM_URL . '/assets/front/leaflet/leaflet.js', array('jquery'));
                wp_enqueue_style( 'rem-leaflet-geo-css', 'https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css');
                wp_enqueue_script( 'rem-leaflet-geo-js', 'https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js');
            } else {
                if (is_ssl()) {
                    wp_enqueue_script( 'rem-edit-property-map', 'https://maps.googleapis.com/maps/api/js?key='.$maps_api.'&libraries=places');
                } else {
                    wp_enqueue_script( 'rem-edit-property-map', 'http://maps.googleapis.com/maps/api/js?key='.$maps_api.'&libraries=places');
                }
            }
            $localize_vars = array(
                'use_map_from' => rem_get_option('use_map_from', 'leaflet'),
                'def_lat' => $def_lat,
                'def_long' => $def_long,
                'zoom_level' => $zoom_level,
                'map_type' => $map_type,
                'leaflet_styles' => rem_get_leaflet_provider(rem_get_option('leaflet_style')),
                'maps_api' => $maps_api,
                'drag_icon' => $drag_icon,
                'maps_styles' => stripcslashes(rem_get_option('maps_styles')),
                'images_limit' => $images_limit,
                'success_message' => __( 'Successful', 'real-estate-manager' ),
            );
        }

        wp_enqueue_script( 'rem-create-pro', REM_URL . '/assets/front/js/create-property.js', array('jquery', 'jquery-ui-sortable'));
        wp_enqueue_script( 'guest-user-crate-pro', REM_GU_URL . '/js/scripts.js', array('jquery'), filemtime( REM_GU_PATH . '/js/scripts.js' ) );
        wp_localize_script( 'guest-user-crate-pro', 'rem_guest_vars', array(
            'nonce'         => wp_create_nonce( self::NONCE_ACTION ),
            'wait_message'  => __( 'Please wait...', 'real-estate-manager' ),
            'error_message' => __( 'Something went wrong. Please try again.', 'real-estate-manager' ),
        ) );

        if (isset($localize_vars)) {
            wp_localize_script( 'rem-create-pro', 'rem_property_vars', $localize_vars );
        } else {
            $localize_vars = array(
                'def_lat' => 'disable',
                'images_limit' => $images_limit,
                'success_message' => __( 'Successful', 'real-estate-manager' ),
            );                
            wp_localize_script( 'rem-create-pro', 'rem_property_vars', $localize_vars );
        }
        $this->rendering = true;
        ob_start();
            $property_individual_cbs = $rem_ob->get_all_property_features();
            $in_theme = get_stylesheet_directory().'/rem/shortcodes/create-property.php';
            if (file_exists($in_theme)) {
                include $in_theme;
            } else {
                include REM_GU_PATH. '/shortcodes/create-property.php';
            }
        $this->rendering = false;
        return ob_get_clean();
    }

    /**
     * Fields printed just before the submit button of the guest form.
     */
    function render_form_extras(){
        if ( ! $this->rendering ) {
            return;
        }

        // The map script writes the pin position into these inputs. Guests do not get the
        // Latitude and Longitude fields by default, so without them the pin was never saved.
        global $rem_ob;
        foreach ( $rem_ob->single_property_fields() as $field ) {
            if ( isset( $field['key'] ) && $this->is_map_field( $field['key'] ) && ! rem_is_field_accessible( $field ) ) {
                echo '<input type="hidden" id="' . esc_attr( $field['key'] ) . '" name="' . esc_attr( $field['key'] ) . '" value="">';
            }
        }

        if ( is_user_logged_in() ) {
            return;
        }

        // Honeypot: people do not see this field, bots fill it in.
        ?>
        <div style="position:absolute;left:-9999px;" aria-hidden="true">
            <label>Website <input type="text" name="<?php echo esc_attr( self::HONEYPOT ); ?>" value="" tabindex="-1" autocomplete="off"></label>
        </div>
        <?php if ( $this->is_captcha_enabled() ) { ?>
            <script src="https://www.google.com/recaptcha/api.js"></script>
            <div class="g-recaptcha" data-sitekey="<?php echo esc_attr( rem_get_option( 'captcha_site_key', '6LcDhUQUAAAAAFAsfyTUPCwDIyXIUqvJiVjim2E9' ) ); ?>"></div>
            <br>
        <?php }
    }

    /**
     * Add a checkbox to Settings > reCAPTCHA V2.
     */
    function add_captcha_setting( $panels ){
        if ( ! is_array( $panels ) || ! function_exists( 'rem_verify_recaptcha' ) ) {
            return $panels;
        }
        foreach ( $panels as $index => $panel ) {
            if ( isset( $panel['panel_name'], $panel['fields'] ) && $panel['panel_name'] == 'recaptcha' ) {
                $panels[ $index ]['fields'][] = array(
                    'type'  => 'checkbox',
                    'name'  => 'captcha_on_guest_submission',
                    'title' => __( 'Guest Submission', 'real-estate-manager' ),
                    'help'  => __( 'Check to enable captcha on the guest submission form.', 'real-estate-manager' ),
                );
            }
        }
        return $panels;
    }

    private function is_captcha_enabled(){
        return function_exists( 'rem_verify_recaptcha' ) && rem_get_option( 'captcha_on_guest_submission' ) === 'on';
    }

    private function is_map_field( $key ){
        return in_array( $key, array( 'property_latitude', 'property_longitude' ), true );
    }

    function save_property_frontend(){

        // Send a fresh nonce with the error, so a cached page, or a visitor who logged in
        // from another tab, can send the form again. Other sites cannot read this response.
        if ( ! check_ajax_referer( self::NONCE_ACTION, 'rem_guest_nonce', false ) ) {
            wp_send_json( array(
                'status'  => 'expired',
                'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
                'message' => esc_html__( 'Something went wrong. Please try again.', 'real-estate-manager' ),
            ) );
        }

        $thanks = esc_html__( 'Thank you. Your property was sent and will appear on the site once it is approved.', 'real-estate-manager' );

        // Bots get a normal looking answer, but nothing is saved.
        if ( ! is_user_logged_in() && ! empty( $_POST[ self::HONEYPOT ] ) ) {
            wp_send_json( array( 'status' => 'success', 'redirect' => '', 'message' => $thanks ) );
        }

        $title = isset( $_POST['title'] ) && is_string( $_POST['title'] ) ? trim( wp_strip_all_tags( wp_unslash( $_POST['title'] ) ) ) : '';
        if ( $title === '' ) {
            $this->send_error( esc_html__( 'Please provide a property title.', 'real-estate-manager' ) );
        }

        if ( is_user_logged_in() ) {
            $user_id = get_current_user_id();
        } else {
            $user_id = $this->get_guest_user_id();
        }

        $status = ( rem_get_option('property_submission_mode') == 'approve' ) ? 'pending' : 'publish';

        // The core plugin emails the administrator when the property becomes pending.
        $property_id = $this->insert_property_in_db( $user_id, $_POST, $status );
        if ( ! $property_id ) {
            $this->send_error( esc_html__( 'Your property could not be saved. Please try again.', 'real-estate-manager' ) );
        }

        // Visitors cannot open a pending property, so only send them there once it is live
        // or when a redirect page is set in the settings.
        $permalink = get_permalink( $property_id );
        $redirect  = apply_filters( 'rem_redirect_after_property_submit', $permalink, $_REQUEST );
        $is_live   = get_post_status( $property_id ) === 'publish';
        if ( $redirect === $permalink && ! $is_live ) {
            $redirect = '';
        }

        wp_send_json( array(
            'status'   => 'success',
            'redirect' => $redirect ? esc_url_raw( $redirect ) : '',
            'message'  => $is_live ? esc_html__( 'Successful', 'real-estate-manager' ) : $thanks,
        ) );
    }

    private function send_error( $message ){
        wp_send_json( array( 'status' => 'error', 'message' => $message ) );
    }

    /**
     * Run the guest checks and create an account for the email address.
     *
     * An address that already has an account must log in first. Otherwise anyone could
     * add properties to somebody else's account just by typing their email address.
     */
    private function get_guest_user_id(){
        $email = isset( $_POST['rem_user_email'] ) && is_string( $_POST['rem_user_email'] ) ? sanitize_email( wp_unslash( $_POST['rem_user_email'] ) ) : '';
        if ( ! is_email( $email ) ) {
            $this->send_error( esc_html__( 'Please provide a valid email address.', 'real-estate-manager' ) );
        }

        if ( $this->is_captcha_enabled() && ! rem_verify_recaptcha( true ) ) {
            $this->send_error( esc_html__( 'Please check the captcha form.', 'real-estate-manager' ) );
        }

        if ( $this->is_rate_limited() ) {
            $this->send_error( esc_html__( 'Too many attempts. Please try again later.', 'real-estate-manager' ) );
        }

        if ( email_exists( $email ) || username_exists( $email ) ) {
            $this->send_error( sprintf(
                /* translators: 1: opening link tag, 2: closing link tag */
                esc_html__( 'This email address already has an account. Please %1$slog in%2$s in the new tab, then come back and send the form again. Your details stay on this page.', 'real-estate-manager' ),
                '<a href="' . esc_url( apply_filters( 'rem_guest_submission_login_url', wp_login_url() ) ) . '" target="_blank" rel="noopener">',
                '</a>'
            ) );
        }

        $user_id = wp_create_user( $email, wp_generate_password( 24 ), $email );
        if ( is_wp_error( $user_id ) ) {
            $this->send_error( esc_html__( 'Your account could not be created. Please try again.', 'real-estate-manager' ) );
        }

        $this->send_welcome_email( $user_id, $email );

        return $user_id;
    }

    /**
     * Limit how many times one visitor can send the form in an hour.
     */
    private function is_rate_limited(){
        $limit = (int) apply_filters( 'rem_guest_submission_rate_limit', 10 );
        if ( $limit < 1 ) {
            return false;
        }
        $ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        $key   = 'rem_gu_rate_' . md5( $ip );
        $count = (int) get_transient( $key );
        if ( $count >= $limit ) {
            return true;
        }
        set_transient( $key, $count + 1, HOUR_IN_SECONDS );
        return false;
    }

    /**
     * Email a link to set a password. The password itself is never sent.
     */
    private function send_welcome_email( $user_id, $email ){
        global $rem_emails_manager;

        $user = get_userdata( $user_id );
        $key  = get_password_reset_key( $user );
        $url  = is_wp_error( $key )
            ? wp_lostpassword_url()
            : network_site_url( 'wp-login.php?action=rp&key=' . $key . '&login=' . rawurlencode( $user->user_login ), 'login' );
        $link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Set your password', 'real-estate-manager' ) . '</a>';

        $subject = __( 'Register on ', 'real-estate-manager' ) . get_bloginfo( 'name' );
        $message = rem_get_option( 'gu_register_email_msg' );
        if ( $message == '' ) {
            $message = __( 'Username: %user_name% Set your password: %set_password_link%', 'real-estate-manager' );
        }

        // %password% is kept for messages saved before %set_password_link% existed.
        $message = str_replace( '%user_name%', $email, $message );
        $message = str_replace( array( '%set_password_link%', '%password%' ), $link, $message );

        $rem_emails_manager->send_email( $email, $subject, $message );
    }

    function insert_property_in_db( $user_id, $data, $status = 'draft' ){
        $property_id = wp_insert_post( array(
            'post_title'   => wp_strip_all_tags( $data['title'] ),
            'post_content' => isset( $data['content'] ) && is_string( $data['content'] ) ? $data['content'] : '',
            'post_type'    => 'rem_property',
            'post_author'  => $user_id,
            'post_status'  => apply_filters( 'rem_property_publish_status', $status, $user_id, '' ),
        ) );

        if ( ! $property_id ) {
            return 0;
        }

        $skip = $this->get_protected_keys();
        foreach ( $data as $key => $meta ) {
            if ( in_array( $key, $skip, true ) ) {
                continue;
            }
            if ( $this->is_map_field( $key ) && ! is_numeric( $meta ) ) {
                $meta = '';
            }
            update_post_meta( $property_id, 'rem_' . $key, $this->clean_value( $meta ) );
        }

        if ( isset( $data['tags'] ) && is_string( $data['tags'] ) ) {
            wp_set_post_terms( $property_id, sanitize_text_field( wp_unslash( $data['tags'] ) ), 'rem_property_tag' );
        }

        if ( ! isset( $data['property_detail_cbs'] ) ) {
            update_post_meta( $property_id, 'rem_property_detail_cbs', '' );
        }

        $this->save_uploads( $property_id );

        return $property_id;
    }

    /**
     * Request keys that must not be saved as property fields: form internals, and fields
     * this visitor cannot see in the form, such as Featured Property.
     */
    private function get_protected_keys(){
        global $rem_ob;
        $keys = array(
            'action', 'title', 'content', 'tags', 'category', 'property_id', 'rem_property_data',
            'rem_user_email', 'rem_guest_nonce', self::HONEYPOT, 'g-recaptcha-response',
            'property_images', 'file_attachments', 'attachemnts',
        );
        foreach ( $rem_ob->single_property_fields() as $field ) {
            if ( ! isset( $field['key'] ) ) {
                continue;
            }
            $is_upload = isset( $field['type'] ) && $field['type'] == 'upload';
            if ( $is_upload || ( ! $this->is_map_field( $field['key'] ) && ! rem_is_field_accessible( $field ) ) ) {
                $keys[] = $field['key'];
            }
        }
        return $keys;
    }

    /**
     * Remove unsafe HTML. Values without tags are left as they are, so select options
     * such as "Bed & Breakfast" still match in the search.
     */
    private function clean_value( $value ){
        if ( is_array( $value ) ) {
            return array_map( array( $this, 'clean_value' ), $value );
        }
        return strpos( (string) $value, '<' ) === false ? $value : wp_slash( wp_kses_post( wp_unslash( $value ) ) );
    }

    /**
     * Save the uploaded gallery images and attachments.
     */
    private function save_uploads( $property_id ){
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        global $rem_ob;
        $limits = array(
            'property_images' => (int) rem_get_option( 'gallery_images_limit', 5 ),
            'attachemnts'     => 1,
        );
        foreach ( $rem_ob->single_property_fields() as $field ) {
            if ( isset( $field['key'], $field['type'] ) && $field['type'] == 'upload' && rem_is_field_accessible( $field ) ) {
                $limits[ $field['key'] ] = ! empty( $field['max_files'] ) ? (int) $field['max_files'] : 4;
            }
        }

        $uploads = $_FILES;
        foreach ( $limits as $file_key => $limit ) {
            if ( ! isset( $uploads[ $file_key ]['name'] ) || ! is_array( $uploads[ $file_key ]['name'] ) ) {
                continue;
            }
            $media = array();
            foreach ( $uploads[ $file_key ]['name'] as $index => $name ) {
                if ( count( $media ) >= $limit ) {
                    break;
                }
                if ( ! $name || $uploads[ $file_key ]['error'][ $index ] !== UPLOAD_ERR_OK ) {
                    continue;
                }
                if ( $file_key == 'property_images' && ! wp_getimagesize( $uploads[ $file_key ]['tmp_name'][ $index ] ) ) {
                    continue;
                }
                $_FILES = array( $file_key => array(
                    'name'     => $name,
                    'type'     => $uploads[ $file_key ]['type'][ $index ],
                    'tmp_name' => $uploads[ $file_key ]['tmp_name'][ $index ],
                    'error'    => $uploads[ $file_key ]['error'][ $index ],
                    'size'     => $uploads[ $file_key ]['size'][ $index ],
                ) );
                $attachment_id = media_handle_upload( $file_key, $property_id );
                if ( ! is_wp_error( $attachment_id ) ) {
                    $media[] = $attachment_id;
                }
            }
            update_post_meta( $property_id, 'rem_' . $file_key, ! empty( $media ) ? $media : '' );
        }
        $_FILES = $uploads;
    }

    function render_property_field($field, $value = ''){
        $default_val = ($value != '') ? $value : $field['default'];
        $default_val = str_replace("\"", "'", $default_val);
        $columns = apply_filters( 'rem_property_fields_cols', 'col-sm-4 col-xs-12', $field );
        
        $show_condition = isset($field['show_condition']) ? $field['show_condition'] : 'true' ; 
        $conditions = isset($field['condition']) ? $field['condition'] : array() ;
        $required = (isset($field['required']) && $field['required'] == 'true' ) ? 'required' : '' ;
        $required_badge = (isset($field['required']) && $field['required'] == 'true' ) ? '<span title="'.__( 'Required', 'real-estate-manager' ).'" class="glyphicon glyphicon-asterisk"></span>' : '' ;
        $help_text = (rem_get_option('property_fields_help_text') == 'enable' && $field['help'] != '') ? '<span title="'.wp_strip_all_tags($field['help']).'" class="glyphicon glyphicon-question-sign"></span>' : '' ;
        $help_text = apply_filters( 'property_fields_help_text', $help_text, $field, $value );
        $dropdown_class = rem_get_option('dropdown_style', 'rem-easydropdown');
        ?>
        <div class="<?php echo $columns; ?> space-form wrap-<?php echo $field['key']; ?>" data-condition_status="<?php echo $show_condition; ?>" data-condition_bound="<?php echo isset($field['condition_bound']) ? $field['condition_bound'] : 'all' ?>" data-condition='<?php echo json_encode($conditions); ?>'>
            <?php 
            switch ($field['type']) {
                case has_action( "rem_render_property_field_frontend_{$field['key']}" ) :
                    do_action( "rem_render_property_field_frontend_{$field['key']}", $field, $value );
                    break;
                case 'text':
                case 'number':
                case 'shortcode':
                case 'video':
                case 'date': 
                    $max = isset($field['max_value']) ? 'max="'.$field['max_value'].'"' : '';
                    $min = isset($field['min_value']) ? 'min="'.$field['min_value'].'"' : '';
                    ?>
                    <label for="<?php echo $field['key']; ?>" class="rem-field-label">
                        <?php echo $field['title']; ?>
                        <?php echo $help_text; ?>
                        <?php echo $required_badge; ?>
                    </label>
                    <input id="<?php echo $field['key']; ?>" <?php echo $max; ?> <?php echo $min; ?>  <?php echo $required; ?> class="form-control" value="<?php echo stripcslashes($default_val); ?>" type="<?php echo $field['type']; ?>" title="<?php echo $field['help']; ?>" name="<?php echo $field['key']; ?>">
                    <?php break;
                case 'checkbox': ?>
                    <?php $chkd = (isset($default_val[$field['key']])) ? 'checked' : '' ; ?>
                    <input <?php echo $chkd; ?> class="labelauty" type="checkbox" name="property_detail_cbs[<?php echo $field['key']; ?>]" data-labelauty="<?php echo $field['title']; ?>">
                    <?php break;
                case 'upload': 
                    if (is_user_logged_in()) {  ?>
                        <div class="upload-attachments-wrap">
                            <p class="text-center">
                                <button type="button"
                                    class="upload-attachment btn btn-info"
                                    data-title="<?php _e( 'Select attachments for property', 'real-estate-manager' ); ?>"
                                    data-field_key="<?php echo $field['key']; ?>"
                                    data-max_files="<?php echo (isset($field['max_files'])) ? esc_attr( $field['max_files'] ) : '' ; ?>"
                                    data-file_type="<?php echo (isset($field['file_type'])) ? esc_attr( $field['file_type'] ) : '' ; ?>"
                                    data-max_files_msg="<?php echo (isset($field['max_files_msg'])) ? esc_attr( $field['max_files_msg'] ) : '' ; ?>"
                                    data-btntext="<?php _e( 'Add', 'real-estate-manager' ); ?>">
                                    <span class="dashicons dashicons-paperclip"></span>
                                    <?php echo $field['title']; ?>
                                </button>
                            </p>
                            <p>
                                <?php echo esc_attr($field['help'] ); ?>
                            </p>
                            <div class="row attachments-prev">
                                <?php
                                    if ($value != '') {
                                        if (!is_array($value)) {
                                            $value = explode("\n", $value);
                                        }
                                        if (is_array($value)) {
                                            foreach ($value as $id) {
                                                $attachment_url = wp_get_attachment_image_src( $id, 'thumbnail', true ); ?>
                                                <div class="col-sm-3">
                                                    <div class="rem-preview-image">
                                                        <input type="hidden" name="<?php echo $field['key']; ?>[<?php echo trim($id); ?>]" value="<?php echo $id; ?>">
                                                        <div class="rem-image-wrap">
                                                            <img class="attachment-icon" src ="<?php echo $attachment_url[0]; ?>">
                                                            <span class="attachment-name"><a target="_blank" href="<?php echo wp_get_attachment_url( $id ); ?>"><?php echo get_the_title( $id ); ?></a></span>
                                                        </div>
                                                        <div class="rem-actions-wrap">
                                                            <a href="javascript:void(0)" class="btn remove-image btn-sm">
                                                                <i class="fa fa-times"></i>
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php }
                                        }
                                    }
                                ?>
                            </div>
                        </div>
                    <?php } else {  ?>
                    <div class="upload-attachments-wrap">
                        <p style="text-align: center" id="attachments-upload-btn-area">
                        <?php $media_limit =  (isset($field['max_files']) && !empty($field['max_files'])) ? $field['max_files'] : '4' ; ?>
                        <?php for ($i=0; $i < $media_limit; $i++) { ?>
                            <label for="<?php echo  $field['key'].'_'.$i; ?>" class="btn btn-default"
                                data-title="<?php _e( 'Select attachments for property', 'real-estate-manager' ); ?>"
                                data-field_key="<?php echo $field['key']; ?>"
                                data-max_files="<?php echo (isset($field['max_files'])) ? esc_attr( $field['max_files'] ) : '' ; ?>"
                                data-file_type="<?php echo (isset($field['file_type'])) ? esc_attr( $field['file_type'] ) : '' ; ?>"
                            >
                                <span class="dashicons dashicons-images-alt2"></span>
                                <?php echo $field['title']; ?>
                                <input class="attachmentsupload" id="<?php echo  $field['key'].'_'.$i; ?>" type="file" name="<?php echo $field['key']; ?>[]" />
                            </label>
                            <?php } ?>
                        </p>
                        <div class="attachments-prev"></div>
                    </div>
                    <?php } ?>    
                    <?php break;
                case 'textarea': ?>
                    <label class="rem-field-label">
                        <?php echo $field['title']; ?>
                        <?php echo $help_text; ?>
                        <?php echo $required_badge; ?>
                    </label>
                    <textarea <?php echo $required; ?> id="<?php echo $field['key']; ?>" name="<?php echo $field['key']; ?>" class="form-control" rows="2"><?php echo stripcslashes($value); ?></textarea>
                    <?php break;

                case 'select': ?>
                    <label class="rem-field-label">
                        <?php echo $field['title']; ?>
                        <?php echo $help_text; ?>
                        <?php echo $required_badge; ?>
                    </label>
                    <select <?php echo $required; ?> class="<?php echo esc_attr($dropdown_class); ?>" data-settings='{"cutOff": 5}' name="<?php echo $field['key']; ?>">
                        <?php if($field['key'] != 'property_featured'){ ?>
                            <option value="">-- <?php echo __( 'Any', 'real-estate-manager' ).' '.$field['title']; ?> --</option>
                        <?php } ?>
                        <?php
                            if (is_array($field['options'])) {
                                $options = $field['options'];
                            } else {
                                $options = explode("\n",$field['options']);
                            }
                            foreach ($options as $title) {
                                $title = stripcslashes($title);
                                $selected = ($default_val == $title) ? 'selected' : '' ;
                                echo '<option value="'.$title.'" '.$selected.'>'.$title.'</option>';
                            }
                        ?>
                    </select>
                    <?php break;
                case 'select2': ?>
                    <label class="rem-field-label">
                        <?php echo $field['title']; ?>
                        <?php echo $help_text; ?>
                        <?php echo $required_badge; ?>
                    </label>
                    <select <?php echo $required; ?> class="rem-select2-field" data-settings='{"cutOff": 5}' name="<?php echo $field['key']; ?>[]" multiple>
                        <?php if($field['key'] != 'property_featured'){ ?>
                            <option value="">-- <?php echo __( 'Any', 'real-estate-manager' ).' '.$field['title']; ?> --</option>
                        <?php } ?>
                        <?php
                            if (is_array($field['options'])) {
                                $options = $field['options'];
                            } else {
                                $options = explode("\n",$field['options']);
                            }
                            foreach ($options as $title) {
                                $title = stripcslashes($title);
                                $selected = (is_array($value) && in_array($title, $value)) ? 'selected' : '' ;
                                echo '<option value="'.$title.'" '.$selected.'>'.$title.'</option>';
                            }
                        ?>
                    </select>
                    <?php break;
            
                default:
                    
                    break;
            } ?>
        </div>
        <?php
    }
}
if( class_exists('RemGuestUserAddon')){

    $rem_guest_user_obj = new RemGuestUserAddon;

    if (defined('REM_PATH')) {
        require_once REM_PATH.'/inc/update/wp-package-updater/class-wp-package-updater.php';
        $guest_submission_updater = new WP_Package_Updater(
            'https://kb.webcodingplace.com/',
            wp_normalize_path( __FILE__ ),
            wp_normalize_path( plugin_dir_path( __FILE__ ) )
        );
    }
}
?>