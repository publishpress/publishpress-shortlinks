<?php

use WPDK\Utils;

defined('ABSPATH') || exit;

// phpcs:disable PSR1.Classes.ClassDeclaration.MissingNamespace, Squiz.Classes.ValidClassName.NotCamelCaps, PSR1.Methods.CamelCapsMethodName.NotCamelCaps
if (! class_exists('TINYPRESS_AutoLink')) {
    /**
     * TINYPRESS_AutoLink Class
     *
     * @since 1.6.0
     */
    class TINYPRESS_AutoLink
    {
        // Do not reuse rules cached before global nofollow inheritance was corrected.
        private const CACHE_KEY = 'tinypress_autolink_rules_v2';

        private const CACHE_EXPIRATION = HOUR_IN_SECONDS;

        private const CACHE_GROUP = 'tinypress_autolink';

        private $global_target = 'same_tab';

        private $global_color = '';

        /**
         * Class Constructor
         */
        public function __construct()
        {
            if (is_admin()) {
                $this->init_admin_hooks();
                return;
            }

            $this->tinypress_load_autolink_global_settings();
            $this->init_frontend_hooks();
        }

        private function tinypress_load_autolink_global_settings()
        {
            $settings = get_option('tinypress_settings', array());
            if (! is_array($settings)) {
                $settings = array();
            }

            $target = isset($settings['tinypress_autolink_target']) ? (string) $settings['tinypress_autolink_target'] : 'same_tab';
            $this->global_target = in_array($target, array('same_tab', 'new_tab'), true) ? $target : 'same_tab';

            $color = isset($settings['tinypress_autolink_color']) ? (string) $settings['tinypress_autolink_color'] : '';
            $this->global_color = (string) sanitize_hex_color($color);
        }

        private function get_all_autolink_post_types()
        {
            $post_types = get_post_types(array(), 'names');
            if (! is_array($post_types)) {
                return array('post', 'page');
            }

            $post_types = array_values(array_diff($post_types, $this->get_excluded_autolink_post_types()));
            if (empty($post_types)) {
                return array('post', 'page');
            }

            return array_map('sanitize_key', $post_types);
        }

        /**
         * Post types that should not be auto-linked.
         *
         * @return array
         */
        private function get_excluded_autolink_post_types()
        {
            $excluded_post_types = array(
                'attachment',
                'revision',
                'nav_menu_item',
                'custom_css',
                'customize_changeset',
                'oembed_cache',
                'user_request',
                'wp_block',
                'wp_template',
                'wp_template_part',
                'wp_global_styles',
                'wp_navigation',
                'tinypress_link',
            );

            return array_values(array_filter(array_map('sanitize_key', apply_filters(
                'tinypress_autolink_excluded_post_types',
                $excluded_post_types
            ))));
        }

        /**
         * Initialize admin hooks for cache invalidation
         *
         * @return void
         */
        private function init_admin_hooks()
        {
            add_action('save_post_tinypress_link', array($this, 'invalidate_cache'), 999, 1);
            add_action('delete_post', array($this, 'invalidate_cache_on_delete'), 10, 1);
            add_action('trashed_post', array($this, 'invalidate_cache_on_delete'), 10, 1);
            add_action('updated_post_meta', array($this, 'invalidate_cache_on_meta_update'), 10, 4);
            add_action('added_post_meta', array($this, 'invalidate_cache_on_meta_update'), 10, 4);
            add_action('update_option_tinypress_settings', array($this, 'invalidate_cache_on_settings_update'), 10, 2);
        }

        /**
         * Initialize frontend hooks for content filtering
         *
         * @return void
         */
        private function init_frontend_hooks()
        {
            if (! $this->is_autolink_enabled()) {
                return;
            }

            add_filter('the_content', array($this, 'filter_content'), 8);
            add_filter('the_excerpt', array($this, 'filter_content'), 8);

            if (defined('ELEMENTOR_VERSION') || class_exists('\\Elementor\\Plugin')) {
                add_filter('elementor/frontend/the_content', array($this, 'filter_content'), 8);
                add_filter('elementor/frontend/builder_content', array($this, 'filter_content'), 8);
            }
        }

        private function is_autolink_enabled()
        {
            $settings = get_option('tinypress_settings', array());
            if (! is_array($settings)) {
                $settings = array();
            }

            $enabled = isset($settings['tinypress_autolink_enabled']) ? (string) $settings['tinypress_autolink_enabled'] : '1';
            $is_enabled = ('1' === $enabled);

            return apply_filters('tinypress_autolink_is_enabled', $is_enabled);
        }

        public function invalidate_cache($post_id = 0)
        {
            if ($post_id && get_post_type($post_id) !== 'tinypress_link') {
                return;
            }

            delete_transient(self::CACHE_KEY);
            wp_cache_delete(self::CACHE_KEY, self::CACHE_GROUP);

            do_action('tinypress_autolink_cache_invalidated', $post_id);
        }

        public function invalidate_cache_on_delete($post_id)
        {
            if (get_post_type($post_id) === 'tinypress_link') {
                $this->invalidate_cache($post_id);
            }
        }

        public function invalidate_cache_on_meta_update($meta_id, $post_id, $meta_key, $meta_value)
        {
            if (get_post_type($post_id) !== 'tinypress_link') {
                return;
            }

            $autolink_keys = array(
                'autolink_keywords',
                'autolink_post_types',
                'autolink_alt_text',
                'autolink_alt_text_custom',
                'link_status',
                'redirection_no_follow',
                'redirection_no_follow_use_global',
                'target_url',
                'autolink_min_usage',
                'autolink_min_usage_use_global',
                'autolink_max_links',
                'autolink_max_links_use_global',
            );

            if (in_array($meta_key, $autolink_keys, true)) {
                $this->invalidate_cache($post_id);
            }
        }

        /**
         * Invalidate cache when global autolink settings change.
         *
         * @param array|string $old_value Previous settings value.
         * @param array|string $value New settings value.
         * @return void
         */
        public function invalidate_cache_on_settings_update($old_value, $value)
        {
            $old_settings = is_array($old_value) ? $old_value : array();
            $new_settings = is_array($value) ? $value : array();

            $old_enabled = isset($old_settings['tinypress_autolink_enabled']) ? (string) $old_settings['tinypress_autolink_enabled'] : '1';
            $new_enabled = isset($new_settings['tinypress_autolink_enabled']) ? (string) $new_settings['tinypress_autolink_enabled'] : '1';

            $old_post_types = isset($old_settings['tinypress_autolink_post_types']) && is_array($old_settings['tinypress_autolink_post_types'])
                ? array_values(array_map('sanitize_key', $old_settings['tinypress_autolink_post_types']))
                : array('post', 'page');
            $new_post_types = isset($new_settings['tinypress_autolink_post_types']) && is_array($new_settings['tinypress_autolink_post_types'])
                ? array_values(array_map('sanitize_key', $new_settings['tinypress_autolink_post_types']))
                : array('post', 'page');

            $old_enabled_post_types = isset($old_settings['tinypress_enabled_post_types']) && is_array($old_settings['tinypress_enabled_post_types'])
                ? array_values(array_map('sanitize_key', $old_settings['tinypress_enabled_post_types']))
                : array('post', 'page');
            $new_enabled_post_types = isset($new_settings['tinypress_enabled_post_types']) && is_array($new_settings['tinypress_enabled_post_types'])
                ? array_values(array_map('sanitize_key', $new_settings['tinypress_enabled_post_types']))
                : array('post', 'page');

            sort($old_post_types);
            sort($new_post_types);
            sort($old_enabled_post_types);
            sort($new_enabled_post_types);

            $old_no_follow = (bool) ($old_settings['tinypress_global_no_follow'] ?? true);
            $new_no_follow = (bool) ($new_settings['tinypress_global_no_follow'] ?? true);

            if ($old_enabled !== $new_enabled || $old_post_types !== $new_post_types || $old_enabled_post_types !== $new_enabled_post_types || $old_no_follow !== $new_no_follow) {
                $this->invalidate_cache();
            }
        }

        /**
         * Get globally configured post types for auto-linking.
         *
         * @return array
         */
        private function get_global_autolink_post_types()
        {
            $settings = get_option('tinypress_settings', array());

            if (! is_array($settings)) {
                $settings = array();
            }

            if (! array_key_exists('tinypress_autolink_post_types', $settings)) {
                return array('post', 'page');
            }

            $post_types = is_array($settings['tinypress_autolink_post_types'])
                ? array_values(array_map('sanitize_key', $settings['tinypress_autolink_post_types']))
                : array();

            if (empty($post_types)) {
                return array();
            }

            if (in_array('__all__', $post_types, true)) {
                return $this->get_all_autolink_post_types();
            }

            $allowed_post_types = $this->get_all_autolink_post_types();

            return array_values(array_intersect($post_types, $allowed_post_types));
        }

        /**
         * Filter content to add autolinks
         *
         * @param string $content Post content
         * @return string Filtered content with autolinks
         */
        public function filter_content($content)
        {
            if (! $this->should_process_content($content)) {
                return $content;
            }

            $post = get_post();
            if (! $post) {
                return $content;
            }

            $rules = $this->get_rules_for_post($post);
            if (empty($rules)) {
                return $content;
            }

            $content = apply_filters('tinypress_autolink_before_process', $content, $post, $rules);
            $processed = $this->auto_link_html($content, $rules);

            return apply_filters('tinypress_autolink_after_process', $processed, $content, $post, $rules);
        }

        /**
         * Determine if content should be processed for autolinking
         *
         * @param mixed $content Content to check
         * @return bool
         */
        private function should_process_content($content)
        {
            if (empty($content) || ! is_string($content)) {
                return false;
            }

            if (is_feed()) {
                return false;
            }

            if (strlen($content) < 10) {
                return false;
            }

            return apply_filters('tinypress_autolink_should_process', true, $content);
        }

        private function get_rules_for_post($post)
        {
            if (! $post || empty($post->post_type)) {
                return array();
            }

            $all_rules = $this->get_rules();
            if (empty($all_rules)) {
                return array();
            }

            $post_type = $post->post_type;
            $filtered = array();

            foreach ($all_rules as $rule) {
                if (empty($rule['post_types']) || ! in_array($post_type, $rule['post_types'], true)) {
                    continue;
                }

                if (empty($rule['keywords'])) {
                    continue;
                }

                $filtered[] = $rule;
            }

            return apply_filters('tinypress_autolink_rules_for_post', $filtered, $post, $all_rules);
        }

        private function get_rules()
        {
            $cached = wp_cache_get(self::CACHE_KEY, self::CACHE_GROUP);
            if (false !== $cached && is_array($cached)) {
                return $cached;
            }

            $cached = get_transient(self::CACHE_KEY);
            if (false !== $cached && is_array($cached)) {
                wp_cache_set(self::CACHE_KEY, $cached, self::CACHE_GROUP);
                return $cached;
            }

            $rules = $this->build_rules();

            set_transient(self::CACHE_KEY, $rules, self::CACHE_EXPIRATION);
            wp_cache_set(self::CACHE_KEY, $rules, self::CACHE_GROUP);

            return $rules;
        }

        private function build_rules()
        {
            $rules = array();
            $settings = get_option('tinypress_settings', array());

            $allowed_statuses = $this->get_allowed_post_statuses();
            $global_post_types = $this->get_global_autolink_post_types();

            if (empty($global_post_types)) {
                return array();
            }

            $link_ids = $this->get_autolink_link_ids($allowed_statuses);

            if (empty($link_ids)) {
                return array();
            }

            foreach ($link_ids as $link_id) {
                $link_status = Utils::get_meta('link_status', $link_id);
                if ('1' !== $link_status && true !== $link_status) {
                    continue;
                }

                if (
                    function_exists('tinypress_is_shortlink_available_for_post_types')
                    && ! tinypress_is_shortlink_available_for_post_types($link_id)
                ) {
                    continue;
                }

                $keywords_raw = Utils::get_meta('autolink_keywords', $link_id);

                if (is_array($keywords_raw)) {
                    $keywords_raw = implode("\n", $keywords_raw);
                } else {
                    $keywords_raw = (string) $keywords_raw;
                }

                $keywords = $this->parse_keywords($keywords_raw);
                if (empty($keywords)) {
                    continue;
                }

                $href = tinypress_get_tinyurl($link_id);

                if (empty($href) || ! is_string($href)) {
                    continue;
                }

                $nofollow = TINYPRESS_Meta_boxes::get_toggle_value($link_id, 'redirection_no_follow', 'redirection_no_follow_use_global', $settings['tinypress_global_no_follow'] ?? Utils::get_option('tinypress_global_no_follow', true));
                $sponsored = TINYPRESS_Meta_boxes::get_toggle_value($link_id, 'redirection_sponsored', 'redirection_sponsored_use_global', $settings['redirection_sponsored'] ?? Utils::get_option('redirection_sponsored', false));

                $rel = array();
                if ('1' === $nofollow || true === $nofollow) {
                    $rel[] = 'nofollow';
                }
                if ('1' === $sponsored || true === $sponsored) {
                    $rel[] = 'sponsored';
                }

                $alt_text_source = Utils::get_meta('autolink_alt_text', $link_id);
                $alt_text_custom = Utils::get_meta('autolink_alt_text_custom', $link_id);
                $link_post_id = Utils::get_meta('link_post_id', $link_id);

                $rule = array(
                    'link_id'           => (int) $link_id,
                    'href'              => esc_url($href),
                    'keywords'          => $keywords,
                    'post_types'        => $global_post_types,
                    'rel'               => $rel,
                    'alt_text_source'   => (string) $alt_text_source ? (string) $alt_text_source : 'post_title',
                    'alt_text_custom'   => (string) $alt_text_custom ? (string) $alt_text_custom : '',
                    'link_post_id'      => (int) $link_post_id ? (int) $link_post_id : 0,
                );

                $rules[] = apply_filters('tinypress_autolink_rule', $rule, $link_id);
            }

            return apply_filters('tinypress_autolink_rules', $rules);
        }

        /**
         * Get shortlinks with autolink keywords in bounded batches.
         *
         * @param array $allowed_statuses Allowed post statuses.
         * @return array Shortlink IDs.
         */
        private function get_autolink_link_ids($allowed_statuses)
        {
            $link_ids = array();
            $paged    = 1;
            $per_page = 500;

            do {
                $batch_ids = get_posts(array(
                    'post_type'      => 'tinypress_link',
                    'post_status'    => $allowed_statuses,
                    'fields'         => 'ids',
                    'posts_per_page' => $per_page,
                    'paged'          => $paged,
                    'orderby'        => 'date',
                    'order'          => 'DESC',
                    'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- required lookup
                        array(
                            'key'     => 'autolink_keywords',
                            'compare' => 'EXISTS',
                        ),
                        array(
                            'key'     => 'autolink_keywords',
                            'compare' => '!=',
                            'value'   => '',
                        ),
                    ),
                ));

                if (empty($batch_ids)) {
                    break;
                }

                $link_ids = array_merge($link_ids, array_map('absint', $batch_ids));
                $paged++;
            } while (count($batch_ids) === $per_page);

            return $link_ids;
        }

        private function get_allowed_post_statuses()
        {
            $settings = get_option('tinypress_settings', array());
            $allowed = (is_array($settings) && isset($settings['tinypress_allowed_post_statuses']))
                ? $settings['tinypress_allowed_post_statuses']
                : Utils::get_option('tinypress_allowed_post_statuses', array('publish'));

            if (! is_array($allowed)) {
                $allowed = array('publish');
            }

            if (empty($allowed)) {
                $allowed = array('publish');
            }

            return apply_filters('tinypress_autolink_allowed_statuses', $allowed);
        }

        /**
         * Parse keywords from raw input string
         *
         * @param string $raw Raw keyword input (comma or newline separated)
         * @return array Parsed and sanitized keywords
         */
        private function parse_keywords($raw)
        {
            $raw = trim((string) $raw);
            if ($raw === '') {
                return array();
            }

            $keywords = array();
            $lines = preg_split('/\r\n|\r|\n/', $raw);

            foreach ($lines as $line) {
                $line = trim(wp_strip_all_tags((string) $line));
                if ($line === '') {
                    continue;
                }

                $items = preg_split('/\s*,\s*/', $line, -1, PREG_SPLIT_NO_EMPTY);

                foreach ($items as $item) {
                    $item = trim($item);

                    if ($item === '' || strlen($item) < 2) {
                        continue;
                    }

                    if (strlen($item) > 200) {
                        continue;
                    }

                    // Keep exact duplicates out, but allow case variations (e.g., "WordPress" and "wordpress")
                    if (! in_array($item, $keywords, true)) {
                        $keywords[] = $item;
                    }
                }
            }

            if (empty($keywords)) {
                return array();
            }

            usort($keywords, function ($a, $b) {
                return mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8');
            });

            return apply_filters('tinypress_autolink_parsed_keywords', $keywords, $raw);
        }

        private function auto_link_html($html, $rules)
        {
            if (empty($html) || empty($rules)) {
                return $html;
            }

            $libxml_previous = libxml_use_internal_errors(true);

            try {
                $dom = new DOMDocument();
                $dom->encoding = 'UTF-8';

                $wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="tinypress-autolink-root">' . $html . '</div></body></html>';

                $loaded = @$dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
                if (! $loaded) {
                    throw new Exception('Failed to load HTML');
                }

                $root = $dom->getElementById('tinypress-autolink-root');
                if (! $root) {
                    throw new Exception('Root element not found');
                }

                $xpath = new DOMXPath($dom);
                $text_nodes = $xpath->query('.//text()[normalize-space(.) != ""]', $root);

                if (! $text_nodes || $text_nodes->length === 0) {
                    throw new Exception('No text nodes found');
                }

                $nodes_to_process = iterator_to_array($text_nodes);

                foreach ($nodes_to_process as $text_node) {
                    if (! $text_node instanceof DOMText) {
                        continue;
                    }

                    if ($this->is_excluded_text_node($text_node)) {
                        continue;
                    }

                    $new_node = $this->replace_in_text_node($dom, $text_node, $rules);
                    if ($new_node && $text_node->parentNode) {
                        $text_node->parentNode->replaceChild($new_node, $text_node);
                    }
                }

                $output = '';
                foreach ($root->childNodes as $child) {
                    $output .= $dom->saveHTML($child);
                }

                return $output;
            } catch (Exception $e) {
                do_action('tinypress_autolink_error', $e->getMessage(), $html);
                return $html;
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($libxml_previous);
            }
        }

        private function is_excluded_text_node(DOMText $text_node)
        {
            $excluded = apply_filters('tinypress_autolink_excluded_elements', array(
                'a', 'script', 'style', 'code', 'pre', 'textarea', 'button', 'select', 'option'
            ));

            $parent = $text_node->parentNode;
            while ($parent && $parent instanceof DOMElement) {
                $node_name = strtolower($parent->nodeName);

                if (in_array($node_name, $excluded, true)) {
                    return true;
                }

                if ($parent->hasAttribute('data-no-autolink')) {
                    return true;
                }

                $parent = $parent->parentNode;
            }

            return false;
        }

        /**
         * Replace keywords with links in a text node
         *
         * @param DOMDocument $dom       DOM document
         * @param DOMText     $text_node Text node to process
         * @param array       $rules     Autolink rules
         * @return DOMDocumentFragment|null Fragment with links or null
         */
        private function replace_in_text_node(DOMDocument $dom, DOMText $text_node, $rules)
        {
            $text = $text_node->wholeText;
            if ($text === '' || trim($text) === '') {
                return null;
            }

            $keyword_map = $this->build_keyword_map($rules);

            if (empty($keyword_map)) {
                return null;
            }

            $parts = $this->process_text_with_keywords($text, $keyword_map);

            if (! $this->has_links($parts)) {
                return null;
            }

            return $this->build_dom_fragment($dom, $parts);
        }

        /**
         * Build keyword map from rules with priority
         *
         * @param array $rules Autolink rules
         * @return array Keyword map
         */
        private function build_keyword_map($rules)
        {
            $keyword_map = array();

            foreach ($rules as $rule) {
                $href = $rule['href'];
                $rel = $rule['rel'];
                $link_id = isset($rule['link_id']) ? $rule['link_id'] : 0;
                $alt_text_source = isset($rule['alt_text_source']) ? $rule['alt_text_source'] : 'post_title';
                $alt_text_custom = isset($rule['alt_text_custom']) ? $rule['alt_text_custom'] : '';
                $link_post_id = isset($rule['link_post_id']) ? $rule['link_post_id'] : 0;
                $case_sensitive = isset($rule['case_sensitive']) ? (bool) $rule['case_sensitive'] : false;

                $whole_word = isset($rule['whole_word']) ? (bool) $rule['whole_word'] : true;
                $match_plurals = isset($rule['match_plurals']) ? (bool) $rule['match_plurals'] : false;

                foreach ($rule['keywords'] as $keyword) {
                    // Use exact keyword as key when case sensitive, otherwise lowercase
                    $map_key = $case_sensitive ? $keyword : mb_strtolower($keyword, 'UTF-8');
                    $keyword_len = mb_strlen($keyword, 'UTF-8');

                    if (! isset($keyword_map[$map_key]) || $keyword_len > $keyword_map[$map_key]['priority']) {
                        $keyword_map[$map_key] = array(
                            'text'              => $keyword,
                            'href'              => $href,
                            'rel'               => $rel,
                            'priority'          => $keyword_len,
                            'link_id'           => $link_id,
                            'alt_text_source'   => $alt_text_source,
                            'alt_text_custom'   => $alt_text_custom,
                            'link_post_id'      => $link_post_id,
                            'case_sensitive'    => $case_sensitive,
                            'whole_word'        => $whole_word,
                            'match_plurals'     => $match_plurals,
                        );
                    }
                }
            }

            uasort($keyword_map, function ($a, $b) {
                return $b['priority'] <=> $a['priority'];
            });

            return $keyword_map;
        }

        /**
         * Process text with keywords to create parts array
         *
         * @param string $text        Text to process
         * @param array  $keyword_map Keyword map
         * @return array Parts array
         */
        private function process_text_with_keywords($text, $keyword_map)
        {
            $parts = array(array('type' => 'text', 'value' => $text));

            foreach ($keyword_map as $keyword_data) {
                $keyword = $keyword_data['text'];
                $href = $keyword_data['href'];
                $rel = $keyword_data['rel'];
                $link_id = isset($keyword_data['link_id']) ? $keyword_data['link_id'] : 0;
                $alt_text_source = isset($keyword_data['alt_text_source']) ? $keyword_data['alt_text_source'] : 'post_title';
                $alt_text_custom = isset($keyword_data['alt_text_custom']) ? $keyword_data['alt_text_custom'] : '';
                $link_post_id = isset($keyword_data['link_post_id']) ? $keyword_data['link_post_id'] : 0;
                $case_sensitive = isset($keyword_data['case_sensitive']) ? (bool) $keyword_data['case_sensitive'] : false;
                $whole_word = isset($keyword_data['whole_word']) ? (bool) $keyword_data['whole_word'] : true;
                $match_plurals = isset($keyword_data['match_plurals']) ? (bool) $keyword_data['match_plurals'] : false;
                $pattern = $this->build_keyword_pattern($keyword, $case_sensitive, $whole_word, $match_plurals);

                $new_parts = array();

                foreach ($parts as $part) {
                    if ($part['type'] !== 'text') {
                        $new_parts[] = $part;
                        continue;
                    }

                    $subject = $part['value'];

                    // Quick check if keyword exists in subject
                    $keyword_exists = $case_sensitive 
                        ? (false !== mb_strpos($subject, $keyword, 0, 'UTF-8'))
                        : (false !== mb_stripos($subject, $keyword, 0, 'UTF-8'));
                    
                    if ($subject === '' || !$keyword_exists) {
                        $new_parts[] = $part;
                        continue;
                    }

                    $split = preg_split($pattern, $subject, -1, PREG_SPLIT_DELIM_CAPTURE);
                    if (! is_array($split) || count($split) <= 1) {
                        $new_parts[] = $part;
                        continue;
                    }

                    for ($i = 0; $i < count($split); $i++) {
                        $piece = $split[$i];
                        if ($piece === '') {
                            continue;
                        }

                        if ($i % 2 === 1) {
                            $new_parts[] = array(
                                'type'              => 'link',
                                'value'             => $piece,
                                'href'              => $href,
                                'rel'               => $rel,
                                'link_id'           => $link_id,
                                'alt_text_source'   => $alt_text_source,
                                'alt_text_custom'   => $alt_text_custom,
                                'link_post_id'      => $link_post_id,
                            );
                        } else {
                            $new_parts[] = array('type' => 'text', 'value' => $piece);
                        }
                    }
                }

                $parts = $new_parts;
            }

            return $parts;
        }

        private function has_links($parts)
        {
            foreach ($parts as $part) {
                if ($part['type'] === 'link') {
                    return true;
                }
            }
            return false;
        }

        private function build_dom_fragment(DOMDocument $dom, $parts)
        {
            $fragment = $dom->createDocumentFragment();

            foreach ($parts as $part) {
                if ($part['type'] === 'text') {
                    $fragment->appendChild($dom->createTextNode($part['value']));
                    continue;
                }

                $a = $dom->createElement('a');
                $a->setAttribute('href', esc_url($part['href']));

                if (! empty($part['rel'])) {
                    $a->setAttribute('rel', implode(' ', array_unique($part['rel'])));
                }

                if ('new_tab' === $this->global_target) {
                    $a->setAttribute('target', '_blank');

                    $rel = $a->getAttribute('rel');
                    $rel_parts = preg_split('/\s+/', (string) $rel, -1, PREG_SPLIT_NO_EMPTY);
                    if (! is_array($rel_parts)) {
                        $rel_parts = array();
                    }
                    $rel_parts[] = 'noopener';
                    $rel_parts[] = 'noreferrer';
                    $a->setAttribute('rel', implode(' ', array_unique($rel_parts)));
                }

                if ($this->global_color !== '') {
                    $a->setAttribute('style', 'color: ' . $this->global_color . ';');
                }

                $a->setAttribute('class', 'tinypress-autolink');

                $alt_text = $this->get_alt_text($part);
                if (! empty($alt_text)) {
                    $a->setAttribute('title', esc_attr($alt_text));
                }

                $a->appendChild($dom->createTextNode($part['value']));

                // Skip while WordPress builds an auto-excerpt or a REST response: those strip tags,
                // which would leave the hint as visible text.
                $plain_text_context = doing_filter('get_the_excerpt') || (function_exists('wp_is_json_request') && wp_is_json_request());

                if ('new_tab' === $this->global_target && ! $plain_text_context) {
                    // Visually hidden new-tab hint. Inline clip styles so it stays
                    // hidden even if the theme has no .screen-reader-text rule.
                    $sr = $dom->createElement('span');
                    $sr->setAttribute('class', 'screen-reader-text tinypress-sr-only');
                    $sr->setAttribute('style', 'position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);clip-path:inset(50%);white-space:nowrap;border:0;');
                    $sr->appendChild($dom->createTextNode(' ' . __('(opens in a new tab)', 'tinypress')));
                    $a->appendChild($sr);
                }

                $fragment->appendChild($a);
            }

            return $fragment;
        }

        /**
         * Determine the alt text to use for a link
         *
         * @param array $part The part containing link data
         * @return string The alt text to display
         */
        private function get_alt_text($part)
        {
            $alt_text_source = isset($part['alt_text_source']) ? $part['alt_text_source'] : 'post_title';
            $alt_text_custom = isset($part['alt_text_custom']) ? $part['alt_text_custom'] : '';
            $link_post_id = isset($part['link_post_id']) ? $part['link_post_id'] : 0;
            $link_id = isset($part['link_id']) ? $part['link_id'] : 0;

            if ('custom' === $alt_text_source && ! empty($alt_text_custom)) {
                return $alt_text_custom;
            }

            if ('post_title' === $alt_text_source && $link_post_id > 0) {
                $post = get_post($link_post_id);
                if ($post && ! empty($post->post_title)) {
                    return $post->post_title;
                }
            }

            if ($link_id > 0) {
                $shortlink = get_post($link_id);
                if ($shortlink && ! empty($shortlink->post_title)) {
                    return $shortlink->post_title;
                }
            }

            return '';
        }

        private function build_keyword_pattern($keyword, $case_sensitive = false, $whole_word = true, $match_plurals = false)
        {
            $keyword = (string) $keyword;
            if ($keyword === '') {
                return '';
            }

            $quoted = preg_quote($keyword, '/');
            $flags = $case_sensitive ? 'u' : 'iu';

            if ($match_plurals) {
                $plural_pattern = $this->build_plural_pattern($keyword);
                if ($plural_pattern !== $quoted) {
                    $quoted = '(?:' . $quoted . '|' . $plural_pattern . ')';
                }
            }

            // Apply word boundary based on whole_word setting
            if ($whole_word) {
                return '/(\b' . $quoted . '\b)/' . $flags;
            } else {
                return '/(' . $quoted . ')/' . $flags;
            }
        }

        /**
         * Build a pattern that matches common plural forms
         *
         * @param string $keyword The keyword to pluralize
         * @return string The plural pattern
         */
        private function build_plural_pattern($keyword)
        {
            $keyword = (string) $keyword;
            $quoted = preg_quote($keyword, '/');
            
            // Common English plural rules
            $last_char = mb_substr($keyword, -1, 1, 'UTF-8');
            $last_two = mb_substr($keyword, -2, 2, 'UTF-8');
            
            // Words ending in s, x, z, ch, sh - add 'es'
            if (
                in_array($last_char, array('s', 'x', 'z'), true) 
                || in_array($last_two, array('ch', 'sh'), true)
            ) {
                return preg_quote($keyword . 'es', '/');
            }
            
            // Words ending in consonant + y - change y to ies
            if ($last_char === 'y' && mb_strlen($keyword, 'UTF-8') > 1) {
                $second_last = mb_substr($keyword, -2, 1, 'UTF-8');
                if (!in_array(mb_strtolower($second_last, 'UTF-8'), array('a', 'e', 'i', 'o', 'u'), true)) {
                    $base = mb_substr($keyword, 0, -1, 'UTF-8');
                    return preg_quote($base . 'ies', '/');
                }
            }
            
            // Default - just add 's'
            return preg_quote($keyword . 's', '/');
        }
    }
}
