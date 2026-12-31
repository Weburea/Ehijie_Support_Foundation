<?php

declare(strict_types=1);

use Core\Seeder;

// Fixed fields for pages, from docs/private/foundation-profile.txt.
// Legal pages are drafted in step 7 and must be reviewed by the foundation.
return static function (Seeder $db): void {
    $db->insert('pages', [
        'key' => 'home',
        'title' => 'Home',
        'fields' => [
            'hero_heading' => 'Love in action. Hope for humanity.',
            'hero_subheading' => 'Empowering lives. Transforming communities. Building Africa’s future.',
            'hero_text' => 'From supporting widows and vulnerable families to empowering the next generation through digital innovation, we are building a future where compassion creates opportunities and everyone has a chance to thrive.',
            'intro' => 'The Ehijie Ebhodaghe Love Support Foundation is a humanitarian, charitable and community-development organisation dedicated to bringing love, hope, dignity and sustainable opportunities to vulnerable people and underserved communities. Our work is built around two pillars: Humanitarian Love and Social Support, and Digital Innovation and Youth Empowerment.',
            'widows_heart_heading' => 'The Widows’ Heart',
            'widows_heart_tagline' => 'Bringing smiles, restoring dignity and renewing hope.',
            'widows_heart_text' => 'The Widows’ Heart reaches widows and economically disadvantaged families with practical assistance, encouragement and opportunities for longer-term support. It recognises that widows may face financial hardship, food insecurity, social isolation and difficulties providing for their children.',
            'widows_heart_scripture' => 'Job 29:13',
            'get_involved_heading' => 'Become part of the change',
            'get_involved_text' => 'Volunteer your time and skills, partner with the foundation, or give food, school materials and other essential supplies.',
        ],
    ]);

    $db->insert('pages', [
        'key' => 'about',
        'title' => 'About us',
        'fields' => [
            'intro' => 'A humanitarian, charitable and community-development organisation established to bring love, hope, dignity and sustainable opportunities to vulnerable people and underserved communities.',
            'story' => [
                'Founded under the leadership of Ehijie Jeffrey Ebhodaghe, the Foundation seeks to demonstrate that love is more than a feeling: it is an action, a responsibility and a practical instrument for transforming lives. Its work is rooted in compassion, Christian values of service and a commitment to the wellbeing of humanity.',
                'The Foundation’s priority groups include widows, orphans, vulnerable children, disadvantaged families, low-income households, underserved rural communities and young people who face barriers to education, economic participation and digital opportunity.',
                'Our approach recognises that immediate relief and long-term development are connected. Food, clothing and essential supplies can ease hardship today; education, skills, entrepreneurship, technology and strong community partnerships can help create better opportunities for tomorrow.',
            ],
            // From the foundation's "Divine Vision and Mission" (shared 31 December 2026), word for word.
            'divine_vision' => [
                'Ehijie Ebhodaghe Love Support Foundation is an organisation established by God to bring hope and the love of Christ to the poor, the hungry, the battered, the tattered and the hurt.',
                'To bring the love of God and hope for the future to those who have lost hope, restoring their hope and bringing unity into the body of Christ while advancing God’s Kingdom.',
            ],
            'divine_mission' => [
                'To demonstrate the love of Christ to the poor, the hungry and the hurting.',
                'To restore hope to those who have lost hope.',
                'To bring unity into the body of Christ.',
                'To advance God’s Kingdom through various endeavours.',
                'To eradicate poverty in Africa.',
                'To become an instrument that God uses in promoting His love and His hope from generation to generation.',
            ],
            'divine_closing' => ['Thank You, Jesus. Thank You, Lord.', 'To God be all the glory.'],
            'vision' => 'A world where love restores dignity, opportunity transforms lives and every generation has the power to thrive.',
            'vision_detail' => 'We envision compassionate and inclusive communities in which widows, orphans, vulnerable children and disadvantaged families can access care, education and opportunities; and in which young Africans are equipped to become creators, innovators, entrepreneurs and leaders in the global economy.',
            'mission' => 'To demonstrate the power of love through humanitarian service, community development, education, digital innovation, youth empowerment and sustainable economic opportunities.',
            'mission_detail' => 'We work to identify and respond to humanitarian, educational, social and economic needs through community-based programmes, responsible partnerships and practical interventions that promote dignity, inclusion and self-reliance.',
            'purpose' => 'To serve humanity by supporting people facing hardship, expanding access to education and technology, strengthening livelihoods, and helping communities build a more resilient and hopeful future.',
            'values' => [
                ['Love and compassion', 'Practical care for people experiencing hardship.'],
                ['Dignity', 'Treating every person with respect, fairness and humanity.'],
                ['Hope', 'Helping individuals and families recognise possibilities for a better future.'],
                ['Empowerment', 'Supporting people to develop skills, confidence and self-reliance.'],
                ['Education', 'Promoting learning, digital literacy and lifelong development.'],
                ['Innovation', 'Encouraging creative thinking, technology and solutions to real challenges.'],
                ['Inclusion', 'Working to reduce barriers affecting vulnerable and underserved populations.'],
                ['Integrity', 'Managing resources responsibly and communicating honestly.'],
                ['Accountability', 'Documenting activities, learning from results and reporting responsibly.'],
                ['Partnership', 'Collaborating with communities, institutions and people who share our purpose.'],
            ],
            'philosophy' => 'Love must be seen in action.',
            'faith' => [
                'The Foundation is inspired by the teachings and values of Jesus Christ, particularly love, kindness, compassion, generosity, humility and service to others. Our faith encourages practical care for people who are vulnerable and experiencing hardship.',
                'Job 29:13 is one of the Foundation’s guiding scriptural inspirations, reflecting the joy that can come when those who are vulnerable receive help and encouragement. This inspiration is expressed through our humanitarian campaign, The Widows’ Heart.',
                'Our Christian inspiration does not limit our commitment to serving people of a particular faith. Humanitarian assistance and development opportunities are intended to be provided on the basis of genuine need and without discrimination on the grounds of religion, ethnicity, gender, tribe, political affiliation or social status.',
            ],
            'alignment' => 'Our programmes are designed to contribute to selected United Nations Sustainable Development Goals and the aspirations of the African Union’s Agenda 2063, and the Jeffwise African Youth Digital Initiative is relevant to Nigeria’s National Digital Economy Policy and Strategy 2020–2030.',
            'alignment_note' => 'Alignment does not mean endorsement, accreditation or formal partnership with the United Nations, the African Union or any government agency.',
            'roadmap' => [
                ['Institutional strengthening and community foundations', 'Strengthen governance, beneficiary identification, humanitarian outreach and programme systems.'],
                ['Women’s empowerment and sustainable livelihoods', 'Move beyond material assistance towards skills and economic independence.'],
                ['Digital education and youth innovation', 'Develop a structured youth digital skills programme.'],
                ['Community digital innovation hubs', 'Expand access to technology infrastructure and practical innovation.'],
                ['National, Pan-African and international collaboration', 'Scale programmes that have demonstrated relevance and results.'],
            ],
            'roadmap_note' => 'This is an indicative planning framework, subject to organisational capacity, funding, partnerships, local needs and programme evaluation.',
        ],
    ]);

    // Privacy, Terms and Cookies are seeded in 06_legal_pages.php.
};
