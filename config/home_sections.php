<?php

// Default text for the editable home page sections. Anything the admin saves
// in the site_sections table replaces the matching field; empty fields fall back here.
return [
    'heritage' => ['label' => 'Heritage (intro)', 'title' => 'Honoring Heritage, Refining Wellness.',
        'description' => "For centuries, botanical rituals have sustained vitality across cultures. AUSHVERA honors this wisdom—not by replicating the past, but by refining it for the present.\nEach formulation is a study in restraint: only what serves, nothing more. Clean ingredients. Timeless presentation. Quiet confidence.\nImprove respiratory health and digestion.",
        'link_text' => 'Our story', 'link_url' => '/about', 'image' => false],
    'philosophy' => ['label' => 'Philosophy', 'title' => 'The Aushvera Philosophy', 'description' => null, 'link_text' => null, 'link_url' => null, 'image' => false],
    'purity' => ['label' => 'Purity & Sourcing', 'title' => 'Purity & Sourcing',
        'description' => 'Every ingredient is traced, tested, and transparently sourced from ethical partners who share our commitment to botanical integrity.',
        'link_text' => null, 'link_url' => null, 'image' => false],
    'collection' => ['label' => 'Wellness Collection', 'title' => 'Our Wellness Collection', 'description' => null,
        'link_text' => 'View all products', 'link_url' => '/products', 'image' => false],
    'showcase' => ['label' => 'Ashvattha Classic', 'title' => 'Ashvattha Classic', 'description' => 'A Sacred Leaf. A Modern Ritual.',
        'link_text' => 'Discover more', 'link_url' => '/products', 'image' => true],
    'ritual' => ['label' => 'Your Daily Ritual', 'title' => 'Your Daily Ritual', 'description' => null,
        'link_text' => 'Discover Ashvattha™', 'link_url' => '/ritual', 'image' => false],
];
