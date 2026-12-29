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

    // Drafts that describe what the site actually does. Text in [square brackets] is for
    // the foundation to decide. needs_review keeps a "Draft" notice on the page and
    // makes "php cli.php launch:check" fail until someone approves the text.
    $legal = [
        'privacy' => ['Privacy notice', <<<'HTML'
            <p>This notice explains what personal information the Ehijie Ebhodaghe Love Support Foundation (“the foundation”, “we”) collects through this website, why, and the choices you have. We handle personal information in line with the Nigeria Data Protection Act 2023.</p>
            <h2>What we collect</h2>
            <ul>
            <li><strong>Contact form:</strong> your name, email address, phone number if you give it, the subject and your message.</li>
            <li><strong>Newsletter:</strong> your email address, your name if you give it, and when you confirmed your subscription.</li>
            <li><strong>Get involved form:</strong> your name and contact details, and depending on your choice, your skills, location and availability (volunteers), your organisation and the support you offer (partners), or the cause and items you would like to give.</li>
            <li><strong>Event registration</strong>, when it is open: your name, contact details and the number of guests.</li>
            <li><strong>Security information:</strong> your IP address is used for a short time to stop spam and repeated attempts, and may appear in error logs.</li>
            </ul>
            <p>We only collect what each form asks for, and every form asks for your consent before you send it.</p>
            <h2>Why we use it</h2>
            <ul>
            <li>To reply to your message or request.</li>
            <li>To organise volunteering, partnerships, gifts of food and school materials, and events.</li>
            <li>To send you news and event dates, if you subscribed. Every email lets you unsubscribe.</li>
            <li>To keep this website secure.</li>
            </ul>
            <h2>Who we share it with</h2>
            <p>We do not sell or rent your information. We share it only with the services that run this website and deliver its email, such as our hosting and email providers, and only so they can provide that service. [List of providers to be confirmed.]</p>
            <h2>How long we keep it</h2>
            <p>We keep your information only as long as we need it for the purpose you gave it for. [Retention periods to be confirmed by the foundation.] You can ask us to delete it at any time.</p>
            <h2>Photographs</h2>
            <p>We publish photographs from our outreaches only with the consent of the people shown. If you appear in a photograph and would like it removed, please contact us and we will remove it.</p>
            <h2>Your rights</h2>
            <p>You can ask to see the information we hold about you, to correct it, to delete it, or to withdraw your consent. You can also complain to the Nigeria Data Protection Commission. To make a request, use our contact page.</p>
            <h2>Changes to this notice</h2>
            <p>We will update this page if the way we handle personal information changes.</p>
            HTML],
        'terms' => ['Terms of use', <<<'HTML'
            <p>By using this website you agree to these terms. If you do not agree, please do not use the website.</p>
            <h2>About the information on this site</h2>
            <p>We work to keep the information on this website accurate and up to date. Each program shows whether it is active or planned, and plans may change with resources and partnerships. The website is provided as it is, without promises that it will always be available or free of errors.</p>
            <h2>Photographs and content</h2>
            <p>The text, photographs, logo and patterns on this website belong to the foundation or are used with permission. Please do not copy or reuse photographs of people from this website. You may share links to any page.</p>
            <h2>Forms</h2>
            <p>When you use a form, please give accurate information and do not send anything unlawful, abusive or misleading. We may remove or ignore messages that break these terms.</p>
            <h2>Links to other websites</h2>
            <p>This website links to other websites, such as YouTube and social media. We are not responsible for their content or their privacy practices.</p>
            <h2>Liability</h2>
            <p>As far as the law allows, the foundation is not liable for any loss that comes from using this website. [Wording to be reviewed.]</p>
            <h2>Governing law</h2>
            <p>These terms are governed by the laws of the Federal Republic of Nigeria.</p>
            <h2>Changes</h2>
            <p>We may update these terms. The version on this page is the one that applies.</p>
            HTML],
        'cookies' => ['Cookie policy', <<<'HTML'
            <p>Cookies are small files a website stores in your browser. This page explains the cookies this website uses.</p>
            <h2>Necessary cookies</h2>
            <p>This website uses one necessary cookie, called <strong>efsession</strong>. It keeps your visit secure: it holds the security token that protects our forms, and it remembers your answers if a form needs correcting. It is deleted when you close your browser and is never used to track you.</p>
            <h2>Analytics and marketing cookies</h2>
            <p>This website does not currently use analytics or marketing cookies. If we add them in future, they will only be set after you accept them, and you will be able to change your choice at any time.</p>
            <h2>Videos</h2>
            <p>Videos are hosted on YouTube. A video loads only when you press play, using YouTube’s privacy-enhanced mode. Once it plays, YouTube may set its own cookies under its own policy.</p>
            <h2>Managing cookies</h2>
            <p>You can delete or block cookies in your browser settings. If you block the necessary cookie, our forms will not work.</p>
            HTML],
    ];

    foreach ($legal as $key => [$title, $body]) {
        $db->insert('pages', [
            'key' => $key,
            'title' => $title,
            'fields' => ['body' => trim((string) preg_replace('/^ +/m', '', $body))],
            'needs_review' => true,
        ]);
    }
};
