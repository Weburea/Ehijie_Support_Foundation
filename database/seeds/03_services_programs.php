<?php

declare(strict_types=1);

use Core\Seeder;

// The two pillars and six programs, from docs/private/foundation-profile.txt.
// Status follows the plan: proposed programs are never presented as completed.
return static function (Seeder $db): void {
    $list = static fn (array $items): string => '<ul>' . implode('', array_map(
        static fn (string $item): string => '<li>' . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . '</li>',
        $items,
    )) . '</ul>';

    $humanitarian = $db->insert('services', [
        'title' => 'Humanitarian Love and Social Support',
        'slug' => 'humanitarian-love-and-social-support',
        'summary' => 'Alleviating immediate hardship, restoring dignity and improving the welfare of widows, orphans, vulnerable children, disadvantaged women and poor households.',
        'who_we_help' => 'Widows, orphans, vulnerable children, disadvantaged women and poor households.',
        'body' => $list([
            'Food security and humanitarian relief.',
            'The Widows’ Heart outreach.',
            'Support for orphans and vulnerable children.',
            'Educational assistance and school materials.',
            'Women’s empowerment and livelihood development.',
            'Rural and community development.',
        ]),
        'icon' => 'heart',
        'sort_order' => 1,
    ]);

    $digital = $db->insert('services', [
        'title' => 'Digital Innovation and Youth Empowerment',
        'slug' => 'digital-innovation-and-youth-empowerment',
        'summary' => 'Equipping young people with technological knowledge, digital skills, entrepreneurial capabilities and opportunities to participate in the digital economy.',
        'who_we_help' => 'Young Nigerians and Africans who face barriers to education, economic participation and digital opportunity.',
        'body' => $list([
            'Digital literacy and computer education.',
            'Coding, programming and software development.',
            'Artificial intelligence awareness and responsible use of emerging technologies.',
            'Digital creativity, content development and marketing.',
            'Entrepreneurship, innovation and startup development.',
            'Mentorship, career readiness and technology-industry connections.',
        ]),
        'icon' => 'device',
        'sort_order' => 2,
    ]);

    $programs = [
        [
            'service_id' => $humanitarian,
            'title' => 'The Widows’ Heart',
            'slug' => 'widows-heart',
            'tagline' => 'Bringing smiles, restoring dignity and renewing hope.',
            'summary' => 'A signature humanitarian programme reaching widows and economically disadvantaged families with practical assistance, encouragement and opportunities for longer-term support.',
            'body' => '<p>The Widows’ Heart recognises that widows may face financial hardship, food insecurity, social isolation and difficulties providing for their children. Job 29:13 is one of its guiding inspirations.</p>'
                . $list([
                    'Food packages and essential household supplies.',
                    'Clothing and seasonal relief distribution.',
                    'Identification and referral of households requiring continuing support.',
                    'Health-awareness and medical-outreach partnerships, where available.',
                    'Vocational training, financial literacy and livelihood development.',
                    'Small-business support and educational assistance for children of vulnerable widows.',
                ])
                . '<p>Long-term direction: develop the programme beyond occasional relief into structured support and economic empowerment, subject to resources and partnerships.</p>',
            'status' => 'active',
            'is_featured' => true,
            'sort_order' => 1,
        ],
        [
            'service_id' => $humanitarian,
            'title' => 'Christmas Love and Hope Community Outreach',
            'slug' => 'christmas-love-and-hope-outreach',
            'tagline' => null,
            'summary' => 'An annual outreach sharing the joy and generosity of Christmas with widows, orphans, vulnerable children and disadvantaged families.',
            'body' => $list([
                'Christmas food and household relief packages.',
                'Gifts, clothing and school supplies for children.',
                'Community gatherings, encouragement and outreach.',
                'Identification of households that may benefit from ongoing support.',
            ])
                . '<p>The Foundation’s aim is to develop this outreach into a sustainable annual community-support programme, reaching additional communities as resources allow.</p>',
            'status' => 'yearly',
            'is_featured' => true,
            'sort_order' => 2,
        ],
        [
            'service_id' => $humanitarian,
            'title' => 'Orphans and Vulnerable Children’s Development',
            'slug' => 'orphans-and-vulnerable-children',
            'tagline' => null,
            'summary' => 'Intended to support children facing economic and social disadvantages through educational assistance, learning resources, mentorship and appropriate child-welfare partnerships.',
            'body' => $list([
                'School materials, uniforms and learning resources.',
                'Scholarship or educational sponsorship assistance where funding permits.',
                'Digital learning and mentorship opportunities.',
                'Referral and collaboration with responsible child-welfare organisations.',
            ]),
            'status' => 'planned',
            'is_featured' => false,
            'sort_order' => 3,
        ],
        [
            'service_id' => $humanitarian,
            'title' => 'Women and Widows’ Economic Empowerment',
            'slug' => 'women-and-widows-economic-empowerment',
            'tagline' => null,
            'summary' => 'Aims to help vulnerable women build more independent and sustainable livelihoods through relevant skills, enterprise knowledge and appropriate support.',
            'body' => $list([
                'Tailoring, fashion design, catering and food processing.',
                'Agricultural and agro-processing skills.',
                'Production of household products and other locally viable trades.',
                'Digital business skills, marketing and financial literacy.',
                'Business mentorship, cooperative opportunities and starter support where funding allows.',
            ]),
            'status' => 'planned',
            'is_featured' => false,
            'sort_order' => 4,
        ],
        [
            'service_id' => $humanitarian,
            'title' => 'Rural Community Development',
            'slug' => 'rural-community-development',
            'tagline' => null,
            'summary' => 'Will seek to identify underserved communities and design interventions around local priorities.',
            'body' => '<p>Local priorities include food security, education, women’s and youth development, digital inclusion, livelihood opportunities and community capacity building.</p>',
            'status' => 'planned',
            'is_featured' => false,
            'sort_order' => 5,
        ],
        [
            'service_id' => $digital,
            'title' => 'Jeffwise African Youth Digital Initiative (JAYDI)',
            'slug' => 'jeffwise-african-youth-digital-initiative',
            'tagline' => null,
            'summary' => 'The Foundation’s flagship youth technology and empowerment programme, which seeks to bridge the digital divide through practical technology education, skills, mentorship and entrepreneurial development.',
            'body' => '<p>The initiative is driven by the belief that Africa’s young people should be equipped not only to use technology, but also to create solutions, build enterprises and contribute to the global digital economy.</p>'
                . $list([
                    'Basic computer literacy and digital citizenship.',
                    'Productivity applications and office software.',
                    'Graphic design and visual communication.',
                    'Web design, website development and coding.',
                    'Software and mobile application development.',
                    'Artificial intelligence awareness and practical applications.',
                    'Data analysis, research and information literacy.',
                    'Cybersecurity awareness and responsible internet use.',
                    'Digital marketing, e-commerce and content creation.',
                    'Entrepreneurship, innovation, career readiness and remote-work skills.',
                ])
                . '<p>Long-term ambition: develop a network of digital learning and innovation hubs that can provide computers, connectivity, trainers, mentors and collaborative learning opportunities, subject to funding and partnerships.</p>',
            // The plan says to confirm with the foundation what has run so far.
            'status' => 'to_confirm',
            'is_featured' => true,
            'sort_order' => 6,
        ],
    ];

    foreach ($programs as $program) {
        $db->insert('programs', $program);
    }
};
