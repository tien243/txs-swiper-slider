<?php
/*
Plugin Name: Tre Xanh Swiper Slider for Flatsome
Description: Một element Slider nâng cao sử dụng thư viện SwiperJS, tích hợp hoàn hảo với UX Builder.
Version: 1.0.0
Author: Tre Xanh
Author URI: https://trexanh.vn
Text Domain: txs-swiper-slider
Prefix: txs
*/

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class TXS_Swiper_Slider
 */
class TXS_Swiper_Slider {

    public function __construct() {
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'ux_builder_setup', array( $this, 'register_ux_builder_elements' ) );
        
        // Register shortcodes
        add_shortcode( 'txs_swiper_slider', array( $this, 'render_slider' ) );
        add_shortcode( 'txs_swiper_slide', array( $this, 'render_slide' ) );
    }

    /**
     * Enqueue SwiperJS assets
     */
    public function enqueue_assets() {
        wp_enqueue_style( 'swiper-css', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css', array(), '11.0.0' );
        wp_enqueue_script( 'swiper-js', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js', array(), '11.0.0', true );
        
        // Custom JS to init Swiper
        wp_add_inline_script( 'swiper-js', "
            document.addEventListener('DOMContentLoaded', function() {
                var swipers = document.querySelectorAll('.txs-swiper');
                swipers.forEach(function(el) {
                    var config = JSON.parse(el.getAttribute('data-swiper-config') || '{}');
                    new Swiper(el, config);
                });
            });
        " );

        // Custom CSS for slider
        wp_add_inline_style( 'swiper-css', "
            .txs-swiper { width: 100%; height: auto; }
            .txs-swiper-slide { display: flex; align-items: center; justify-content: center; }
            .txs-swiper-slide img { width: 100%; height: auto; display: block; object-fit: cover; }
        " );
    }

    /**
     * Render the slider container [txs_swiper_slider]
     */
    public function render_slider( $atts, $content = null ) {
        extract( shortcode_atts( array(
            'slides_per_view' => '1',
            'space_between'   => '0',
            'loop'            => 'true',
            'autoplay'        => 'false',
            'pagination'      => 'true',
            'navigation'      => 'true',
            'peek'            => 'false', // New option
            'peek_offset'     => '25', // 25% by default (showing 75% of next slide)
            'class'           => '',
        ), $atts ) );

        $spv = floatval($slides_per_view);
        if ($peek === 'true') {
            // If peek is enabled, we add the offset to show partial next slide
            // offset 25 means 1.25 slides per view (showing 75% of the next)
            // offset 50 means 1.50 slides per view (showing 50% of the next)
            $spv = $spv + (floatval($peek_offset) / 100);
        }

        $config = array(
            'slidesPerView' => $spv,
            'spaceBetween'  => intval($space_between),
            'loop'          => ($loop === 'true'),
        );

        if ($autoplay === 'true') {
            $config['autoplay'] = array( 'delay' => 3000 );
        }

        if ($pagination === 'true') {
            $config['pagination'] = array( 'el' => '.swiper-pagination', 'clickable' => true );
        }

        if ($navigation === 'true') {
            $config['navigation'] = array( 'nextEl' => '.swiper-button-next', 'prevEl' => '.swiper-button-prev' );
        }

        $config_json = esc_attr( json_encode( $config ) );

        ob_start();
        ?>
        <div class="txs-swiper swiper <?php echo esc_attr($class); ?>" data-swiper-config='<?php echo $config_json; ?>'>
            <div class="swiper-wrapper">
                <?php echo do_shortcode( $content ); ?>
            </div>
            <?php if ($pagination === 'true'): ?><div class="swiper-pagination"></div><?php endif; ?>
            <?php if ($navigation === 'true'): ?>
                <div class="swiper-button-prev"></div>
                <div class="swiper-button-next"></div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render individual slide [txs_swiper_slide]
     */
    public function render_slide( $atts, $content = null ) {
        extract( shortcode_atts( array(
            'image' => '',
            'class' => '',
        ), $atts ) );

        $img_url = '';
        if ( is_numeric( $image ) ) {
            $img_url = wp_get_attachment_image_url( $image, 'full' );
        } else {
            $img_url = $image;
        }

        ob_start();
        ?>
        <div class="swiper-slide txs-swiper-slide <?php echo esc_attr($class); ?>">
            <?php if ($img_url): ?>
                <img src="<?php echo esc_url($img_url); ?>" alt="" />
            <?php endif; ?>
            <div class="txs-slide-content" style="position: absolute; width: 100%; height: 100%; top: 0; left: 0;">
                <?php echo do_shortcode( $content ); ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Register Elements in UX Builder
     */
    public function register_ux_builder_elements() {
        if ( ! function_exists( 'add_ux_builder_shortcode' ) ) return;

        // Container Slider
        add_ux_builder_shortcode( 'txs_swiper_slider', array(
            'name'      => 'Swiper Slider',
            'category'  => 'Tre Xanh',
            'type'      => 'container',
            'allow'     => array( 'txs_swiper_slide' ),
            'thumbnail' => 'https://cdn.jsdelivr.net/npm/simple-icons@v11/icons/swiper.svg',
            'options'   => array(
                'slides_per_view' => array(
                    'type' => 'slider',
                    'heading' => 'Slides Per View',
                    'default' => '1',
                    'min' => '1',
                    'max' => '6',
                    'step' => '1',
                ),
                'space_between' => array(
                    'type' => 'slider',
                    'heading' => 'Space Between',
                    'default' => '0',
                    'min' => '0',
                    'max' => '50',
                ),
                'loop' => array(
                    'type' => 'checkbox',
                    'heading' => 'Loop',
                    'default' => 'true',
                ),
                'autoplay' => array(
                    'type' => 'checkbox',
                    'heading' => 'Autoplay',
                    'default' => 'false',
                ),
                'pagination' => array(
                    'type' => 'checkbox',
                    'heading' => 'Pagination',
                    'default' => 'true',
                ),
                'navigation' => array(
                    'type' => 'checkbox',
                    'heading' => 'Navigation',
                    'default' => 'true',
                ),
                'peek' => array(
                    'type' => 'checkbox',
                    'heading' => 'Enable Partial View (Peek)',
                    'description' => 'Hiển thị một phần của slide tiếp theo.',
                    'default' => 'false',
                ),
                'peek_offset' => array(
                    'type' => 'radio-buttons',
                    'heading' => 'Peek Offset',
                    'conditions' => 'peek == "true"',
                    'default' => '25',
                    'options' => array(
                        '25' => array( 'title' => '75% (Peek 25%)' ),
                        '50' => array( 'title' => '50% (Peek 50%)' ),
                    ),
                ),
            ),
        ) );

        // Individual Slide
        add_ux_builder_shortcode( 'txs_swiper_slide', array(
            'name'      => 'Swiper Slide',
            'category'  => 'Tre Xanh',
            'type'      => 'container',
            'allow'     => array(), // Can allow any shortcode inside
            'thumbnail' => '',
            'options'   => array(
                'image' => array(
                    'type' => 'image',
                    'heading' => 'Slide Image',
                ),
            ),
        ) );
    }
}

new TXS_Swiper_Slider();
