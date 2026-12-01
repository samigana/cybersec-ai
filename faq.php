<?php
/**
 * FAQ (§3.5): accordion grouped by category — registration, participant
 * categories, fees, cancellation, certificates, access, catering, program
 * and contact.
 *
 * Static content: edit the $faq array below. Answers never state facts the
 * organizers have not confirmed (fees, venue, dates...): those are
 * described as "to be announced" and the dynamic values (dates, venue,
 * capacity) come from the database.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$conf     = conference_info();
$capacity = capacity_status();
$maxMb    = round((int) config('uploads.max_certificate_bytes', 5 * 1024 * 1024) / 1048576, 1);

$faq = [
    'registration' => ['Registration', [
        ['q' => 'How do I register?',
         'a' => ['Fill in the online registration form: your name, e-mail, phone, organization, participant category and the sessions you would like to attend, then accept the terms of use. Students also upload an enrollment certificate.'],
         'link' => ['inscription.php', 'Go to the registration form']],
        ['q' => 'How do I know if my registration is accepted?',
         'a' => ['Every registration is first recorded with the status “Pending”. The organizers then review it and confirm or reject it. The confirmation page shows your reference number and current status right after you register, and you can follow the status at any time by logging in to your account with the e-mail and password chosen in the form.'],
         'link' => ['connexion.php', 'Log in to my account']],
        ['q' => 'Is the number of places limited?',
         'a' => ['Yes. The conference has a maximum capacity of ' . (int) $capacity['capacity'] . ' participants. Remaining places are calculated as: maximum capacity − (pending + confirmed registrations). Rejected registrations do not take a place. There are currently ' . (int) $capacity['remaining'] . ' places remaining.']],
        ['q' => 'What happens when the conference is full?',
         'a' => ['New registrations are automatically placed on a waiting list, in order of arrival. When a place becomes available (withdrawal, rejection or capacity increase), the next person on the waiting list automatically receives it and becomes “Pending”.']],
        ['q' => 'Can I register several times or with several e-mail addresses?',
         'a' => ['Only one registration is accepted per e-mail address. To register a colleague, submit a new form with their own e-mail address.']],
    ]],
    'categories' => ['Participant categories', [
        ['q' => 'Which participant categories exist?',
         'a' => ['Three categories are available: Student, Professional and Academic. Choose the one that matches your current situation.']],
        ['q' => 'Which category should I choose?',
         'a' => ['“Student”: you are enrolled in a university or school program. “Professional”: you work in a company, public administration or organization. “Academic”: you are a lecturer, researcher or PhD supervisor in a higher-education or research institution. PhD candidates may register as Student (with a certificate) or Academic.']],
        ['q' => 'What do students need to provide?',
         'a' => ['Students must upload an enrollment certificate for the current academic year. The upload field appears automatically when you select the Student category. Accepted formats: PDF, JPG, PNG or WebP, maximum ' . $maxMb . ' MB.']],
    ]],
    'fees' => ['Fees', [
        ['q' => 'How much does registration cost?',
         'a' => ['Registration fees for each participant category will be announced by the organizers. Submitting the online form does not require any payment.']],
        ['q' => 'Is there a reduced rate for students?',
         'a' => ['Any student rate will be published together with the official fees. Students should register in the Student category and provide their enrollment certificate.']],
    ]],
    'cancellation' => ['Cancellation', [
        ['q' => 'How do I cancel my registration?',
         'a' => ['Send a message through the contact page using the e-mail address you registered with and your reference number. The organizers then record your withdrawal, and your place is automatically offered to the next person on the waiting list.'],
         'link' => ['contact.php', 'Contact the organizers']],
        ['q' => 'Can I change my sessions or my details after registering?',
         'a' => ['Yes. Contact the organizers with your reference number: they can update your contact details, organization, category and selected sessions.']],
        ['q' => 'Is there a refund policy?',
         'a' => ['The refund policy will be published together with the registration fees.']],
    ]],
    'certificates' => ['Certificates', [
        ['q' => 'Who can see my enrollment certificate?',
         'a' => ['Only the organizers. The file is stored in a protected folder that is not accessible from the website, and it is used only to verify student status.']],
        ['q' => 'Why was my certificate rejected by the form?',
         'a' => ['The file must really be a PDF or an image (JPG, PNG, WebP) and must not exceed ' . $maxMb . ' MB. Files are checked by their actual content, not only by their extension. Scan or export your certificate again and retry.']],
        ['q' => 'Will I receive a certificate of attendance?',
         'a' => ['The arrangements for certificates of attendance will be announced by the organizers. Requests can be sent through the contact page.']],
    ]],
    'access' => ['Access', [
        ['q' => 'Where does the conference take place?',
         'a' => ['Venue: ' . venue_label($conf) . '. Dates: ' . conference_dates_label($conf) . (venue_is_known($conf) ? '. The full address and an interactive map are on the venue page.' : '. As soon as they are confirmed, the full address and an interactive map are available on the venue page.')],
         'link' => ['lieu.php', 'See the venue page']],
        ['q' => 'How can I get to the venue?',
         'a' => [venue_is_known($conf)
                 ? 'The venue page shows the location on an interactive map. Its “Get directions” link opens a route planner directly to the venue.'
                 : 'Public transport, parking and directions will be detailed on the venue page once the venue is announced. A “Get directions” link opens a route planner directly to the venue.']],
        ['q' => 'Is the venue accessible to people with reduced mobility?',
         'a' => ['Please tell the organizers about any accessibility needs through the contact page, so that suitable arrangements can be planned.']],
        ['q' => 'What do I need to bring on the day?',
         'a' => ['We recommend bringing your registration reference number and an identity document for check-in. Participants in hands-on workshops should bring a laptop. Final check-in instructions will be sent by the organizers.']],
    ]],
    'catering' => ['Catering', [
        ['q' => 'Are coffee breaks and lunches provided?',
         'a' => ['Coffee breaks and lunch breaks are scheduled in the program. The catering arrangements will be confirmed by the organizers.']],
        ['q' => 'Can dietary requirements be accommodated?',
         'a' => ['Send your dietary requirements (vegetarian, allergies, religious requirements...) to the organizers through the contact page, mentioning your reference number.']],
    ]],
    'program' => ['Program', [
        ['q' => 'What kinds of sessions are offered?',
         'a' => ['The program combines keynotes, technical talks, hands-on workshops and panel discussions on AI and cybersecurity. Each session shows its time, room, speaker and a short description.'],
         'link' => ['programme.php', 'See the program']],
        ['q' => 'Do I have to attend all the sessions I select?',
         'a' => ['No. Selecting sessions helps the organizers plan rooms and workshop seats. Please select at least one session in the registration form.']],
        ['q' => 'Is the program final?',
         'a' => ['The program can still change until the conference. Sessions marked “Demo” are sample content and will be replaced by the official program.']],
    ]],
    'contact' => ['Contact', [
        ['q' => 'How can I contact the organizers?',
         'a' => array_values(array_filter([
             'Use the contact form: your message is delivered directly to the organizing team, who reply by e-mail.',
             $conf['email_contact'] !== '' ? 'You can also write to ' . $conf['email_contact'] . '.' : null,
         ])),
         'link' => ['contact.php', 'Open the contact form']],
        ['q' => 'Where can I follow the conference news?',
         'a' => ['Announcements are published on the official social media accounts listed at the bottom of every page and on the contact page.']],
    ]],
];

$pageTitle = 'FAQ';
$activeNav = 'faq';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">FAQ</span>
        <h1>Frequently asked questions</h1>
        <p>Registration, categories, fees, cancellation, certificates, access, catering and program — everything you need to know about <?= e($conf['titre']) ?>.</p>
    </div>
</section>

<section class="section">
    <div class="container faq-layout">
        <nav class="faq-nav" aria-label="FAQ categories">
            <ul>
                <?php foreach ($faq as $slug => [$category]): ?>
                    <li><a href="#faq-<?= e($slug) ?>"><?= e($category) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="faq-groups">
            <?php $qid = 0; foreach ($faq as $slug => [$category, $items]): ?>
                <section class="faq-group" id="faq-<?= e($slug) ?>" aria-labelledby="faq-title-<?= e($slug) ?>">
                    <h2 id="faq-title-<?= e($slug) ?>"><?= e($category) ?></h2>
                    <div class="accordion">
                        <?php foreach ($items as $item): $qid++; ?>
                            <div class="accordion-item">
                                <h3 class="accordion-heading">
                                    <button type="button" class="accordion-trigger" id="faq-q-<?= $qid ?>"
                                            aria-expanded="false" aria-controls="faq-a-<?= $qid ?>">
                                        <span><?= e($item['q']) ?></span>
                                        <span class="accordion-icon" aria-hidden="true"></span>
                                    </button>
                                </h3>
                                <div class="accordion-panel" id="faq-a-<?= $qid ?>" role="region" aria-labelledby="faq-q-<?= $qid ?>">
                                    <div class="accordion-panel-inner">
                                        <?php foreach ($item['a'] as $paragraph): ?>
                                            <p<?= is_placeholder($paragraph) ? ' class="placeholder-note"' : '' ?>><?= e($paragraph) ?></p>
                                        <?php endforeach; ?>
                                        <?php if (!empty($item['link'])): ?>
                                            <p><a href="<?= e(url($item['link'][0])) ?>"><?= e($item['link'][1]) ?> →</a></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>

            <div class="alert alert-info faq-more">
                <p>Didn't find your answer? <a href="<?= e(url('contact.php')) ?>">Contact the organizers</a>.</p>
            </div>
        </div>
    </div>
</section>
<?php
$pageScripts = ['accordion.js'];
require __DIR__ . '/includes/footer.php';
