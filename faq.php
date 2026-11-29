<?php
/**
 * FAQ (§3.5): accordion — fees, cancellation, access, catering.
 * Static content. Answers marked [Placeholder] must be completed by the
 * organizers with the real conference details.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$conf = conference_info();

$faq = [
    'Fees' => [
        [
            'q' => 'How much does registration cost?',
            'a' => ['[Placeholder] Registration fees for each participant category (Student, Professional, Academic) are to be confirmed by the organizers.'],
        ],
        [
            'q' => 'Is there a reduced rate for students?',
            'a' => [
                'Students register in the "Student" category and must upload an enrollment certificate (PDF or image) with the registration form.',
                '[Placeholder] Details of any student rate are to be confirmed by the organizers.',
            ],
        ],
    ],
    'Registration & cancellation' => [
        [
            'q' => 'How do I know if my registration is accepted?',
            'a' => ['Every registration is first recorded as pending. The organizers then review it and confirm or reject it.'],
        ],
        [
            'q' => 'What happens when the conference is full?',
            'a' => ['The number of remaining places is shown on the registration page. When no places are left, new registrations are automatically placed on a waiting list, in order of registration. When a place becomes available, the next person on the waiting list is automatically given that place.'],
        ],
        [
            'q' => 'How do I cancel my registration?',
            'a' => [
                'Send a message to the organizers through the contact page, using the e-mail address you registered with. Your place is then released and offered to the next person on the waiting list.',
                '[Placeholder] Refund conditions, if any, are to be confirmed by the organizers.',
            ],
        ],
    ],
    'Access' => [
        [
            'q' => 'Where does the conference take place?',
            'a' => ['The venue name, full address and a map are available on the venue page.'],
            'link' => ['lieu.php', 'See the venue page'],
        ],
        [
            'q' => 'How can I get to the venue?',
            'a' => ['[Placeholder] Public transport, parking and accessibility information for people with reduced mobility are to be provided by the organizers.'],
        ],
        [
            'q' => 'What do I need to bring on the day?',
            'a' => ['[Placeholder] Check-in requirements (e.g. ID document, confirmation e-mail) are to be confirmed by the organizers.'],
        ],
    ],
    'Catering' => [
        [
            'q' => 'Are meals and coffee breaks provided?',
            'a' => ['[Placeholder] Catering arrangements (coffee breaks, lunches) are to be confirmed by the organizers.'],
        ],
        [
            'q' => 'Can dietary requirements be accommodated?',
            'a' => ['Please send your dietary requirements to the organizers through the contact page.', '[Placeholder] Available options are to be confirmed by the organizers.'],
        ],
    ],
];

$pageTitle = 'FAQ';
$activeNav = 'faq';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">FAQ</span>
        <h1>Frequently asked questions</h1>
        <p>Fees, cancellation, access and catering for <?= e($conf['titre']) ?>.</p>
    </div>
</section>

<section class="section">
    <div class="container faq-layout">
        <nav class="faq-nav" aria-label="FAQ categories">
            <ul>
                <?php foreach (array_keys($faq) as $i => $category): ?>
                    <li><a href="#faq-cat-<?= $i ?>"><?= e($category) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="faq-groups">
            <?php $qid = 0; $ci = 0; foreach ($faq as $category => $items): ?>
                <section class="faq-group" id="faq-cat-<?= $ci ?>" aria-labelledby="faq-cat-title-<?= $ci ?>">
                    <h2 id="faq-cat-title-<?= $ci ?>"><?= e($category) ?></h2>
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
                                            <p><a href="<?= e(url($item['link'][0])) ?>"><?= e($item['link'][1]) ?></a></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php $ci++; endforeach; ?>

            <div class="alert alert-info faq-more">
                <p>Didn't find your answer? <a href="<?= e(url('contact.php')) ?>">Contact the organizers</a>.</p>
            </div>
        </div>
    </div>
</section>
<?php
$pageScripts = ['accordion.js'];
require __DIR__ . '/includes/footer.php';
