<?php
// Note: config.php is already included by helpers.php

// Only include helpers if not already included
if (!function_exists('getSetting')) {
    require_once __DIR__ . '/../app/helpers.php';
}
require_once __DIR__ . '/../modules/faqs.php';
require_once __DIR__ . '/../modules/testimonials.php';

function generateFAQSchema() {
    $faqs = getAllFAQs();
    
    if (empty($faqs)) {
        return '';
    }
    
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => []
    ];
    
    foreach ($faqs as $faq) {
        $schema['mainEntity'][] = [
            '@type' => 'Question',
            'name' => $faq['question'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $faq['answer']
            ]
        ];
    }
    
    return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>';
}

function generateReviewSchema() {
    $testimonials = getAllTestimonials();
    
    if (empty($testimonials)) {
        return '';
    }
    
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => getSetting('company_name'),
        'aggregateRating' => [
            '@type' => 'AggregateRating',
            'ratingValue' => '4.9',
            'reviewCount' => count($testimonials),
            'bestRating' => '5',
            'worstRating' => '1'
        ],
        'review' => []
    ];
    
    foreach ($testimonials as $testimonial) {
        $schema['review'][] = [
            '@type' => 'Review',
            'author' => [
                '@type' => 'Person',
                'name' => $testimonial['client_name']
            ],
            'reviewRating' => [
                '@type' => 'Rating',
                'ratingValue' => $testimonial['rating'],
                'bestRating' => '5'
            ],
            'reviewBody' => $testimonial['content']
        ];
    }
    
    return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>';
}

function generateOrganizationSchema() {
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => getSetting('company_name'),
        'url' => BASE_URL,
        'logo' => BASE_URL . '/assets/RECD.png',
        'description' => getSetting('site_description'),
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => getSetting('company_address'),
            'addressLocality' => 'Jaipur',
            'addressRegion' => 'Rajasthan',
            'postalCode' => '302019',
            'addressCountry' => 'IN'
        ],
        'contactPoint' => [
            '@type' => 'ContactPoint',
            'telephone' => getSetting('company_phone'),
            'contactType' => 'customer service',
            'availableLanguage' => ['English', 'Hindi']
        ],
        'sameAs' => [
            getSetting('facebook_url'),
            getSetting('twitter_url'),
            getSetting('instagram_url'),
            getSetting('linkedin_url')
        ]
    ];
    
    return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>';
}

function generateBreadcrumbSchema($breadcrumbs) {
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => []
    ];
    
    foreach ($breadcrumbs as $index => $crumb) {
        $schema['itemListElement'][] = [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => $crumb['name'],
            'item' => $crumb['url']
        ];
    }
    
    return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>';
}

// Render schema in frontend
function renderSchema() {
    $schema = '';
    
    // Always include organization schema
    $schema .= generateOrganizationSchema();
    
    // Include FAQ schema on FAQ page
    if (getCurrentPageSlug() === 'home' || getCurrentPageSlug() === 'services') {
        $schema .= generateFAQSchema();
    }
    
    // Include review schema on home page
    if (getCurrentPageSlug() === 'home') {
        $schema .= generateReviewSchema();
    }
    
    return $schema;
}

/**
 * Generate Service schema for Service detail pages
 */
function generateServicePageSchema($service) {
    if (empty($service)) {
        return '';
    }
    
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'name' => $service['title'],
        'description' => $service['description'] ?? '',
        'provider' => [
            '@type' => 'Organization',
            'name' => getSetting('company_name'),
            'url' => BASE_URL
        ],
        'areaServed' => [
            '@type' => 'Country',
            'name' => 'India'
        ],
        'url' => BASE_URL . '/services/' . $service['slug']
    ];
    
    return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE) . '</script>';
}

/**
 * Generate BlogPost schema for Blog detail pages
 */
function generateBlogPostSchema($blog) {
    if (empty($blog)) {
        return '';
    }
    
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $blog['title'],
        'description' => $blog['excerpt'] ?? $blog['description'] ?? '',
        'author' => [
            '@type' => 'Person',
            'name' => $blog['author'] ?? getSetting('company_name')
        ],
        'datePublished' => $blog['created_at'] ?? date('Y-m-d'),
        'dateModified' => $blog['updated_at'] ?? $blog['created_at'] ?? date('Y-m-d'),
        'publisher' => [
            '@type' => 'Organization',
            'name' => getSetting('company_name'),
            'logo' => [
                '@type' => 'ImageObject',
                'url' => BASE_URL . '/assets/RECD.png'
            ]
        ],
        'mainEntityOfPage' => [
            '@type' => 'WebPage',
            '@id' => BASE_URL . '/blog/' . $blog['slug']
        ],
        'articleSection' => 'Blog'
    ];
    
    // Add image if available
    if (!empty($blog['image'])) {
        $schema['image'] = [UPLOAD_URL . 'blogs/' . $blog['image']];
    }
    
    return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE) . '</script>';
}

?>
