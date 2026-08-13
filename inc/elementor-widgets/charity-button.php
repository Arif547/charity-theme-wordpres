<?php
if (!defined('ABSPATH'))
    exit;

class Charity_Button extends \Elementor\Widget_Base
{

    public function get_name()
    {
        return 'charity_button';
    }
    public function get_title()
    {
        return __('Charity Button', 'charity');
    }
    public function get_icon()
    {
        return 'eicon-button';
    }
    public function get_categories()
    {
        return ['charity-content'];
    }
    public function get_keywords()
    {
        return ['button', 'link', 'cta', 'charity'];
    }

    protected function register_controls()
    {

        /* =========================================================
         * CONTENT TAB
         * ========================================================= */
        $this->start_controls_section('content_section', [
            'label' => __('Content', 'charity'),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);

        $this->add_control('button_text', [
            'label' => __('Button Text', 'charity'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => __('Learn More', 'charity'),
            'dynamic' => ['active' => true],
        ]);

        $this->add_control('button_link', [
            'label' => __('Link', 'charity'),
            'type' => \Elementor\Controls_Manager::URL,
            'placeholder' => __('https://your-link.com', 'charity'),
            'default' => ['url' => '#'],
            'dynamic' => ['active' => true],
        ]);

        $this->add_control('selected_icon', [
            'label' => __('Icon', 'charity'),
            'type' => \Elementor\Controls_Manager::ICONS,
            'default' => ['value' => 'fas fa-arrow-right', 'library' => 'fa-solid'],
        ]);

        $this->add_control('icon_position', [
            'label' => __('Icon Position', 'charity'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => 'right',
            'options' => [
                'left' => __('Before Text', 'charity'),
                'right' => __('After Text', 'charity'),
            ],
        ]);

        $this->add_responsive_control('align', [
            'label' => __('Alignment', 'charity'),
            'type' => \Elementor\Controls_Manager::CHOOSE,
            'options' => [
                'flex-start' => ['title' => __('Left', 'charity'), 'icon' => 'eicon-text-align-left'],
                'center' => ['title' => __('Center', 'charity'), 'icon' => 'eicon-text-align-center'],
                'flex-end' => ['title' => __('Right', 'charity'), 'icon' => 'eicon-text-align-right'],
            ],
            'default' => 'flex-start',
            'selectors' => ['{{WRAPPER}} .etb-wrap' => 'display: flex; justify-content: {{VALUE}};'],
        ]);

        $this->end_controls_section();

        /* =========================================================
         * STYLE TAB — BUTTON
         * ========================================================= */
        $this->start_controls_section('style_button_section', [
            'label' => __('Button', 'charity'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        $this->start_controls_tabs('button_style_tabs');

        $this->start_controls_tab('button_normal', ['label' => __('Normal', 'charity')]);

        $this->add_control('bg_color', [
            'label' => __('Background Color', 'charity'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#1a1a1a',
            'selectors' => ['{{WRAPPER}} .etb-button' => 'background-color: {{VALUE}};'],
        ]);

        $this->add_control('text_color', [
            'label' => __('Text Color', 'charity'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#ffffff',
            'selectors' => ['{{WRAPPER}} .etb-button' => 'color: {{VALUE}};'],
        ]);

        $this->end_controls_tab();

        $this->start_controls_tab('button_hover', ['label' => __('Hover', 'charity')]);

        $this->add_control('bg_color_hover', [
            'label' => __('Background Color', 'charity'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .etb-button:hover' => 'background-color: {{VALUE}};'],
        ]);

        $this->add_control('text_color_hover', [
            'label' => __('Text Color', 'charity'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .etb-button:hover' => 'color: {{VALUE}};'],
        ]);

        $this->add_control( 'button_border_color_hover', [
            'label'     => __( 'Border Color', 'charity' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'selectors' => [ '{{WRAPPER}} .etb-button:hover' => 'border-color: {{VALUE}};' ],
        ] );

        $this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), [
            'name'     => 'button_shadow_hover',
            'label'    => __( 'Box Shadow', 'charity' ),
            'selector' => '{{WRAPPER}} .etb-button:hover',
        ] );

        $this->end_controls_tab();
        $this->end_controls_tabs();

        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'typography',
            'selector' => '{{WRAPPER}} .etb-button',
            'fields_options' => [
                'font_size' => ['default' => ['unit' => 'px', 'size' => 14]],
                'font_weight' => ['default' => '500'],
            ],
        ]);

        $this->add_responsive_control('button_padding', [
            'label' => __('Padding', 'charity'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', 'em', '%'],
            'default' => ['top' => 8, 'right' => 8, 'bottom' => 8, 'left' => 22, 'unit' => 'px', 'isLinked' => false],
            'selectors' => ['{{WRAPPER}} .etb-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
        ]);

        $this->add_responsive_control('button_radius', [
            'label' => __('Border Radius', 'charity'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', '%', 'custom'],
            'range' => ['px' => ['min' => 0, 'max' => 100], '%' => ['min' => 0, 'max' => 50]],
            'default' => ['unit' => 'px', 'size' => 4],
            'selectors' => ['{{WRAPPER}} .etb-button' => 'border-radius: {{SIZE}}{{UNIT}};'],
        ]);

        $this->add_responsive_control('button_gap', [
            'label' => __('Gap Between Text & Icon', 'charity'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'custom'],
            'range' => ['px' => ['min' => 0, 'max' => 60]],
            'default' => ['unit' => 'px', 'size' => 14],
            'selectors' => ['{{WRAPPER}} .etb-button' => 'gap: {{SIZE}}{{UNIT}};'],
        ]);

        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), [
            'name' => 'button_border',
            'selector' => '{{WRAPPER}} .etb-button',
        ]);

        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), [
            'name' => 'button_shadow',
            'selector' => '{{WRAPPER}} .etb-button',
        ]);

        $this->end_controls_section();

        /* =========================================================
         * STYLE TAB — ICON
         * ========================================================= */
        $this->start_controls_section('style_icon_section', [
            'label' => __('Icon', 'charity'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        // ── Shared: Size, Box, Radius (responsive) ────────────────
        $this->add_responsive_control('icon_size', [
            'label' => __('Icon Size', 'charity'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'custom'],
            'range' => ['px' => ['min' => 6, 'max' => 60]],
            'default' => ['unit' => 'px', 'size' => 14],
            'selectors' => [
                '{{WRAPPER}} .etb-arrow-circle svg, {{WRAPPER}} .etb-arrow-circle i'
                => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; font-size: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('icon_box_size', [
            'label' => __('Icon Box Size', 'charity'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'custom'],
            'range' => ['px' => ['min' => 16, 'max' => 120]],
            'default' => ['unit' => 'px', 'size' => 32],
            'selectors' => [
                '{{WRAPPER}} .etb-arrow-circle' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
                '{{WRAPPER}} .etb-button'       => 'min-height: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('icon_radius', [
            'label' => __('Border Radius', 'charity'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', '%', 'custom'],
            'range' => ['px' => ['min' => 0, 'max' => 60], '%' => ['min' => 0, 'max' => 50]],
            'default' => ['unit' => '%', 'size' => 50],
            'selectors' => ['{{WRAPPER}} .etb-arrow-circle' => 'border-radius: {{SIZE}}{{UNIT}};'],
        ]);

        // ── Transition speed ──────────────────────────────────────
        $this->add_control('icon_transition', [
            'label' => __('Transition Duration (s)', 'charity'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'range' => ['px' => ['min' => 0, 'max' => 2, 'step' => 0.05]],
            'default' => ['unit' => 'px', 'size' => 0.3],
            'selectors' => ['{{WRAPPER}} .etb-arrow-circle' => 'transition: all {{SIZE}}s ease;'],
        ]);

        $this->add_control('icon_style_divider', [
            'type' => \Elementor\Controls_Manager::DIVIDER,
        ]);

        // ── Normal / Hover tabs ───────────────────────────────────
        $this->start_controls_tabs('icon_style_tabs');

        /* — NORMAL — */
        $this->start_controls_tab('icon_tab_normal', ['label' => __('Normal', 'charity')]);

        $this->add_control('icon_color', [
            'label' => __('Icon Color', 'charity'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'description' => __( 'Leave unset to inherit the button\'s text color.', 'charity' ),
            'selectors' => [
                // Set color on parent so fill="currentColor" / stroke="currentColor" in SVGs inherit it
                '{{WRAPPER}} .etb-arrow-circle' => 'color: {{VALUE}};',
                // Direct fill+stroke in one rule — no duplicate keys
                '{{WRAPPER}} .etb-arrow-circle svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
                '{{WRAPPER}} .etb-arrow-circle i' => 'color: {{VALUE}};',
            ],
        ]);

        $this->add_control('icon_bg_color', [
            'label' => __('Background', 'charity'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'description' => __( 'Leave unset for no filled circle behind the icon.', 'charity' ),
            'selectors' => ['{{WRAPPER}} .etb-arrow-circle' => 'background-color: {{VALUE}};'],
        ]);

        $this->add_group_control( \Elementor\Group_Control_Border::get_type(), [
            'name'     => 'icon_border',
            'selector' => '{{WRAPPER}} .etb-arrow-circle',
        ] );

        $this->add_control('icon_rotate', [
            'label' => __('Rotate (deg)', 'charity'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'range' => ['px' => ['min' => -360, 'max' => 360]],
            'default' => ['unit' => 'px', 'size' => 0],
            'selectors' => ['{{WRAPPER}} .etb-arrow-circle' => 'transform: rotate({{SIZE}}deg);'],
        ]);

        $this->end_controls_tab();

        /* — HOVER — */
        $this->start_controls_tab('icon_tab_hover', ['label' => __('Hover', 'charity')]);

        $this->add_control('icon_color_hover', [
            'label' => __('Icon Color', 'charity'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .etb-button:hover .etb-arrow-circle' => 'color: {{VALUE}};',
                '{{WRAPPER}} .etb-button:hover .etb-arrow-circle svg' => 'fill: {{VALUE}}; stroke: {{VALUE}};',
                '{{WRAPPER}} .etb-button:hover .etb-arrow-circle i' => 'color: {{VALUE}};',
            ],
        ]);

        $this->add_control('icon_bg_color_hover', [
            'label' => __('Background', 'charity'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .etb-button:hover .etb-arrow-circle' => 'background-color: {{VALUE}};'],
        ]);

        $this->add_control( 'icon_border_color_hover', [
            'label'     => __( 'Border Color', 'charity' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'selectors' => [ '{{WRAPPER}} .etb-button:hover .etb-arrow-circle' => 'border-color: {{VALUE}};' ],
        ] );

        $this->add_control('icon_rotate_hover', [
            'label' => __('Rotate (deg)', 'charity'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'range' => ['px' => ['min' => -360, 'max' => 360]],
            'default' => ['unit' => 'px', 'size' => 45],
            'selectors' => ['{{WRAPPER}} .etb-button:hover .etb-arrow-circle' => 'transform: rotate({{SIZE}}deg);'],
        ]);

        $this->end_controls_tab();
        $this->end_controls_tabs();

        $this->end_controls_section();
    }

    protected function render()
    {
        $settings = $this->get_settings_for_display();

        $this->add_render_attribute('wrapper', 'class', 'etb-button');
        if (!empty($settings['button_link']['url'])) {
            $this->add_link_attributes('wrapper', $settings['button_link']);
        }

        $has_icon = !empty($settings['selected_icon']['value']);
        ?>
        <div class="etb-wrap">
            <a <?php echo $this->get_render_attribute_string('wrapper'); ?>>
                <?php if ($has_icon && 'left' === $settings['icon_position']): ?>
                    <span class="etb-arrow-circle">
                        <?php \Elementor\Icons_Manager::render_icon($settings['selected_icon'], ['aria-hidden' => 'true']); ?>
                    </span>
                <?php endif; ?>

                <?php echo esc_html($settings['button_text']); ?>

                <?php if ($has_icon && 'right' === $settings['icon_position']): ?>
                    <span class="etb-arrow-circle">
                        <?php \Elementor\Icons_Manager::render_icon($settings['selected_icon'], ['aria-hidden' => 'true']); ?>
                    </span>
                <?php endif; ?>
            </a>
        </div>
        <style>
            .etb-button {
                display: inline-flex;
                align-items: center;
                font-family: inherit;
                text-decoration: none;
                transition: all 0.25s ease;
            }

            .etb-arrow-circle {
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                /* Default transition — overridden by Elementor icon_transition control */
                transition: all 0.3s ease;
            }

            .etb-arrow-circle svg {
                /* currentColor ensures fill="currentColor" and stroke="currentColor"
                           in uploaded SVGs inherit the color set by the Elementor picker. */
                fill: currentColor;
                stroke: currentColor;
            }
        </style>
        <?php
    }
}
