<?php

declare(strict_types=1);

use Core\Seeder;

// Privacy, Terms and Cookies in the usual format for a Nigerian non-profit website.
// They describe what this site actually does. needs_review stays on until the
// foundation approves the wording, so "php cli.php launch:check" reminds the team.
// Contact details are not written into the text: it points to the Contact page,
// whose details come from the settings.
return static function (Seeder $db): void {
    $privacy = <<<'HTML'
        <p>The Ehijie Ebhodaghe Love Support Foundation (“the Foundation”, “we”, “us” or “our”) respects your privacy. This Privacy Policy explains how we collect, use, store and protect personal information when you visit our website, contact us, volunteer, partner with us, give, subscribe to our updates or attend our events.</p>
        <p>We handle personal information in line with the Nigeria Data Protection Act 2023 and other applicable data protection laws.</p>

        <h2>1. Who we are</h2>
        <p>The Foundation is a humanitarian, charitable and community-development organisation based in Nigeria. For the purposes of data protection law, the Foundation is the data controller for the personal information described in this policy. You can reach us through our <a href="/contact">Contact page</a>.</p>

        <h2>2. Information we collect</h2>
        <h3>Information you give us</h3>
        <ul>
        <li><strong>When you contact us:</strong> your name, email address, phone number (if provided), the subject of your enquiry and your message.</li>
        <li><strong>When you volunteer:</strong> your name, contact details, location, skills and availability.</li>
        <li><strong>When you offer a partnership:</strong> your name, organisation, contact details, the type of support you offer and your message.</li>
        <li><strong>When you offer to give:</strong> your name, contact details, the cause you would like to support and the items or support you are offering.</li>
        <li><strong>When you subscribe to updates:</strong> your email address, your name (if provided) and the date you confirmed your subscription.</li>
        <li><strong>When you register for an event:</strong> your name, contact details and the number of guests.</li>
        <li><strong>When you donate online</strong>, once online giving is available: your name, email address and donation details. Card payments are processed by our payment provider; we never see or store your card details.</li>
        </ul>
        <h3>Information collected automatically</h3>
        <ul>
        <li><strong>Technical information:</strong> your IP address, browser type and the pages you visit, used to keep the website secure and working properly.</li>
        <li><strong>Cookies:</strong> see our <a href="/cookies">Cookie Policy</a>.</li>
        </ul>
        <h3>Photographs and stories</h3>
        <p>At our outreaches and events we may take photographs and videos. We publish images of beneficiaries, especially children and vulnerable people, only with appropriate consent, and we treat every person shown with dignity.</p>

        <h2>3. How we use your information</h2>
        <ul>
        <li>To respond to your enquiries and requests.</li>
        <li>To organise volunteering, partnerships, events and gifts of food, school materials and other support.</li>
        <li>To send you news, event announcements and appeals, if you have subscribed.</li>
        <li>To process donations and keep the financial records the law requires, once online giving is available.</li>
        <li>To report on our programmes, using only information that does not identify you unless you have agreed.</li>
        <li>To protect our website and the people who use it from spam, fraud and misuse.</li>
        <li>To meet our legal and regulatory obligations.</li>
        </ul>

        <h2>4. Our legal basis</h2>
        <p>We process personal information only where we have a lawful basis to do so, including:</p>
        <ul>
        <li><strong>Consent</strong>, for example when you tick the consent box on a form or subscribe to our updates. You may withdraw consent at any time.</li>
        <li><strong>Legitimate interests</strong>, such as running and securing our website and managing our relationships with volunteers and partners, where these interests are not overridden by your rights.</li>
        <li><strong>Legal obligation</strong>, where we must keep records or share information by law.</li>
        <li><strong>Contract</strong>, where processing is needed to carry out an agreement with you.</li>
        </ul>

        <h2>5. Sharing your information</h2>
        <p>We do not sell, rent or trade your personal information. We share it only:</p>
        <ul>
        <li>with trusted service providers who help us run our website, send email and process payments, and who must keep it confidential and secure;</li>
        <li>with partner organisations delivering a programme you have asked to take part in, and only with your agreement;</li>
        <li>where the law requires it, or to protect the safety of any person.</li>
        </ul>

        <h2>6. International transfers</h2>
        <p>Some of our service providers may store information outside Nigeria. Where this happens, we take steps to make sure your information receives an adequate level of protection, as the Nigeria Data Protection Act 2023 requires.</p>

        <h2>7. How long we keep information</h2>
        <ul>
        <li><strong>Enquiries:</strong> up to two years after our last contact with you.</li>
        <li><strong>Volunteer and partner records:</strong> for as long as you are involved with the Foundation, and up to two years afterwards.</li>
        <li><strong>Subscriber details:</strong> until you unsubscribe.</li>
        <li><strong>Donation and financial records:</strong> for as long as the law requires.</li>
        </ul>
        <p>When information is no longer needed, we delete it or make it anonymous.</p>

        <h2>8. Keeping your information secure</h2>
        <p>We use appropriate technical and organisational measures to protect personal information, including encrypted connections, restricted access for authorised staff only and secure storage. No system is completely secure, but we work to protect your information and will act promptly if a problem arises.</p>

        <h2>9. Your rights</h2>
        <p>Under the Nigeria Data Protection Act 2023 you have the right to:</p>
        <ul>
        <li>be informed about how your information is used;</li>
        <li>access the personal information we hold about you;</li>
        <li>ask us to correct information that is inaccurate or incomplete;</li>
        <li>ask us to delete your information;</li>
        <li>ask us to restrict or stop processing your information;</li>
        <li>receive your information in a portable format;</li>
        <li>withdraw your consent at any time;</li>
        <li>complain to the Nigeria Data Protection Commission.</li>
        </ul>
        <p>To exercise any of these rights, please contact us through our <a href="/contact">Contact page</a>. We will respond within the time the law allows.</p>

        <h2>10. Children</h2>
        <p>Our website and forms are intended for adults. We do not knowingly collect personal information from children through this website. Information about children who benefit from our programmes is collected only with the consent of a parent or guardian and handled under our safeguarding practices.</p>

        <h2>11. Links to other websites</h2>
        <p>Our website may link to other websites, such as social media platforms and video services. We are not responsible for their privacy practices, and we encourage you to read their policies.</p>

        <h2>12. Changes to this policy</h2>
        <p>We may update this Privacy Policy from time to time. The latest version will always be on this page, with the date it was last updated.</p>

        <h2>13. Contact us</h2>
        <p>If you have any questions about this policy or how we handle your information, please contact us through our <a href="/contact">Contact page</a>.</p>
        HTML;

    $terms = <<<'HTML'
        <p>Welcome to the website of the Ehijie Ebhodaghe Love Support Foundation (“the Foundation”, “we”, “us” or “our”). These Terms of Use govern your use of this website. By using the website, you agree to these terms. If you do not agree, please do not use the website.</p>

        <h2>1. About the Foundation</h2>
        <p>The Foundation is a humanitarian, charitable and community-development organisation that supports widows, orphans, vulnerable children and low-income families, and trains young Africans in digital skills.</p>

        <h2>2. Use of the website</h2>
        <p>You may use this website for lawful purposes only. You agree not to:</p>
        <ul>
        <li>use the website in any way that breaks the law or harms others;</li>
        <li>send false, misleading, abusive or offensive information through our forms;</li>
        <li>attempt to gain unauthorised access to the website, its servers or its data;</li>
        <li>introduce viruses or other harmful code, or disrupt the website’s operation;</li>
        <li>use the website to send unsolicited advertising or spam.</li>
        </ul>

        <h2>3. Intellectual property</h2>
        <p>The content of this website, including text, photographs, videos, logos, patterns and graphics, belongs to the Foundation or is used with permission. You may view, download and print pages for personal, non-commercial use, and share links to our pages. You may not reproduce, modify or distribute our content, especially photographs of the people we serve, without our written permission.</p>

        <h2>4. Information on this website</h2>
        <p>We aim to keep the information on this website accurate and up to date. Each programme shows whether it is active or planned; plans may change depending on resources, partnerships and local needs. The website is provided “as is”, and we do not guarantee that it will always be available, complete or free of errors.</p>

        <h2>5. Donations and gifts</h2>
        <p>All donations and gifts to the Foundation are voluntary. Gifts of food, school materials and other items are arranged directly with our team. When online giving becomes available, payments will be processed securely by our payment provider and may be subject to additional terms, which will be shown at the time of giving. We will use donations for our charitable work, honouring any purpose you choose where possible. Donations are generally not refundable, except where a payment was made in error, in which case please contact us promptly.</p>

        <h2>6. Volunteering and partnerships</h2>
        <p>Submitting a volunteer or partnership form does not create an employment, agency or contractual relationship. We will contact you to discuss suitable opportunities. Volunteers taking part in our activities are expected to follow our guidance, including our safeguarding practices.</p>

        <h2>7. Links to other websites</h2>
        <p>Our website may contain links to other websites, including social media and video services. These links are provided for convenience only. We have no control over those websites and are not responsible for their content or practices.</p>

        <h2>8. Limitation of liability</h2>
        <p>To the fullest extent permitted by law, the Foundation is not liable for any loss or damage arising from your use of, or inability to use, this website or any information on it. Nothing in these terms limits liability that cannot be limited by law.</p>

        <h2>9. Privacy</h2>
        <p>Your use of this website is also governed by our <a href="/privacy">Privacy Policy</a> and <a href="/cookies">Cookie Policy</a>.</p>

        <h2>10. Changes to these terms</h2>
        <p>We may update these Terms of Use from time to time. The latest version will always be on this page. Continued use of the website after changes means you accept the updated terms.</p>

        <h2>11. Governing law</h2>
        <p>These terms are governed by the laws of the Federal Republic of Nigeria, and any dispute will be subject to the jurisdiction of the Nigerian courts.</p>

        <h2>12. Contact us</h2>
        <p>If you have any questions about these terms, please contact us through our <a href="/contact">Contact page</a>.</p>
        HTML;

    $cookies = <<<'HTML'
        <p>This Cookie Policy explains how the Ehijie Ebhodaghe Love Support Foundation (“the Foundation”, “we”, “us” or “our”) uses cookies and similar technologies on this website, and the choices you have.</p>

        <h2>1. What are cookies?</h2>
        <p>Cookies are small text files that a website stores on your device when you visit. They help the website work, keep it secure and remember your choices.</p>

        <h2>2. How we use cookies</h2>
        <p>We keep cookies to a minimum. We group them as follows:</p>
        <table>
        <thead><tr><th>Type</th><th>Purpose</th><th>Default</th></tr></thead>
        <tbody>
        <tr><td><strong>Necessary</strong></td><td>Keep the website secure and make forms work. Without them the website cannot function properly.</td><td>Always on</td></tr>
        <tr><td><strong>Analytics</strong></td><td>Help us understand how visitors use the website so we can improve it.</td><td>Off until you accept</td></tr>
        <tr><td><strong>Marketing and media</strong></td><td>Measure our campaigns, and allow embedded content such as videos from other services.</td><td>Off until you accept</td></tr>
        </tbody>
        </table>

        <h2>3. Cookies we use</h2>
        <table>
        <thead><tr><th>Name</th><th>Type</th><th>Purpose</th><th>Duration</th></tr></thead>
        <tbody>
        <tr><td>efsession</td><td>Necessary</td><td>Keeps your visit secure, protects our forms from misuse and remembers your answers if a form needs correcting.</td><td>Until you close your browser</td></tr>
        <tr><td>ef_consent</td><td>Necessary</td><td>Remembers your cookie choices and when you made them, so we do not ask on every page.</td><td>12 months</td></tr>
        </tbody>
        </table>
        <p>We do not currently use analytics or marketing cookies. If we introduce them, they will only be set after you give consent, and this page will be updated.</p>

        <h2>4. Third-party content</h2>
        <p>Our videos are hosted on YouTube. A video loads only when you choose to play it, using YouTube’s privacy-enhanced mode. Once it plays, YouTube may set its own cookies, which are governed by YouTube’s privacy policy. Links to social media take you to those platforms, which have their own cookie policies.</p>

        <h2>5. Managing cookies</h2>
        <p>When you first visit, a banner asks whether you accept analytics and marketing cookies. You can accept all, reject all or choose, and change your mind at any time under “Your cookie choices” at the top of this page, or through the Cookie settings link at the foot of every page. We ask again after 12 months, or sooner if this policy changes.</p>
        <p>Most web browsers also let you view, delete and block cookies in their settings. If you block necessary cookies, parts of the website, such as our forms, will not work.</p>

        <h2>6. Changes to this policy</h2>
        <p>We may update this Cookie Policy when our use of cookies changes. The latest version will always be on this page.</p>

        <h2>7. Contact us</h2>
        <p>If you have any questions about our use of cookies, please contact us through our <a href="/contact">Contact page</a>.</p>
        HTML;

    foreach ([
        'privacy' => ['Privacy Policy', $privacy, 'How the foundation collects, uses and protects personal information, and your rights under the Nigeria Data Protection Act 2023.'],
        'terms' => ['Terms of Use', $terms, 'The terms that govern use of the Ehijie Ebhodaghe Love Support Foundation website.'],
        'cookies' => ['Cookie Policy', $cookies, 'How this website uses cookies and how you can manage them.'],
    ] as $key => [$title, $body, $description]) {
        $db->insert('pages', [
            'key' => $key,
            'title' => $title,
            'fields' => ['body' => trim((string) preg_replace('/^ {8}/m', '', $body))],
            'needs_review' => true,
            'seo_description' => $description,
        ]);
    }
};
