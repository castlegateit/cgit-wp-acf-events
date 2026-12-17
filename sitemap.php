<?php

/**
 * Return the date before which past events are left out of sitemaps
 *
 * Events with an end date before this date are excluded from the WordPress and
 * Yoast SEO sitemaps. Returns null by default, which includes all events.
 *
 * @return DateTimeInterface|null
 */
function cgit_wp_events_get_sitemap_cutoff(): ?DateTimeInterface
{
    $cutoff = apply_filters('cgit_wp_events_sitemap_cutoff', null);

    return $cutoff instanceof DateTimeInterface ? $cutoff : null;
}

/**
 * Exclude past events from the WordPress sitemap
 */
add_filter('wp_sitemaps_posts_query_args', function ($args, $post_type) {
    $cutoff = cgit_wp_events_get_sitemap_cutoff();

    if ($post_type !== CGIT_EVENTS_POST_TYPE || !$cutoff) {
        return $args;
    }

    $args['meta_query'][] = [
        'key' => 'end_date',
        'value' => $cutoff->format('Ymd'),
        'type' => 'NUMERIC',
        'compare' => '>=',
    ];

    return $args;
}, 10, 2);

/**
 * Exclude past events from the Yoast SEO sitemap
 */
add_filter('wpseo_exclude_from_sitemap_by_post_ids', function ($post_ids) {
    $cutoff = cgit_wp_events_get_sitemap_cutoff();

    if (!$cutoff) {
        return $post_ids;
    }

    $past_event_ids = get_posts([
        'post_type' => CGIT_EVENTS_POST_TYPE,
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'meta_query' => [
            [
                'key' => 'end_date',
                'value' => $cutoff->format('Ymd'),
                'type' => 'NUMERIC',
                'compare' => '<',
            ],
        ],
    ]);

    return array_merge((array) $post_ids, $past_event_ids);
});
