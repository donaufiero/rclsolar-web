<?php
/**
 * Simple content types edited through content.php / content_edit.php.
 *
 * Each type: table, primary key, sort column, published column (+ its on/off
 * values), which column is the row label, and the fields on the edit form.
 * Field types: text, textarea, image, icon.
 */
return [

    'slides' => [
        'title' => 'Homepage slides',
        'item'  => 'slide',
        'intro' => 'The large rotating banner at the top of the homepage. Drag to change the order.',
        'table' => 'web_slides', 'pk' => 'id', 'sort' => 'sort_order',
        'pub'   => ['col' => 'published', 'on' => 1, 'off' => 0],
        'label' => 'heading', 'thumb' => 'image', 'view' => 'index.php',
        'fields' => [
            'image'       => ['label' => 'Background image', 'type' => 'image', 'required' => true, 'dir' => 'images/uploads/slides', 'opts' => ['max' => 1920],
                              'hint' => 'A wide landscape photo, at least 1600px across. The text sits over the left side.'],
            'heading'     => ['label' => 'Heading', 'type' => 'text', 'required' => true, 'max' => 128],
            'body'        => ['label' => 'Text', 'type' => 'textarea', 'rows' => 3, 'hint' => 'Hidden on phones.'],
            'tagline'     => ['label' => 'Bold line', 'type' => 'text', 'max' => 128, 'hint' => 'For example: Free Consultation'],
            'button_text' => ['label' => 'Button text', 'type' => 'text', 'max' => 64, 'default' => 'learn more'],
            'button_link' => ['label' => 'Button link', 'type' => 'link', 'max' => 255,
                              'hint' => 'A page on the site (the-solar-sales-process.php) or a full https:// address. Leave empty to hide the button.'],
        ],
    ],

    'installs' => [
        'title' => 'Recent installations',
        'item'  => 'installation',
        'intro' => 'The Recent Installations cards on the homepage. The first six showing are a full grid; more makes extra rows.',
        'table' => 'web_recent_installs', 'pk' => 'id', 'sort' => 'sort_order',
        'pub'   => ['col' => 'published', 'on' => 1, 'off' => 0],
        'label' => 'location', 'thumb' => 'image', 'view' => 'index.php',
        'fields' => [
            'image'       => ['label' => 'Photo', 'type' => 'image', 'required' => true, 'dir' => 'images/uploads/installs', 'opts' => ['crop' => [740, 500]],
                              'hint' => 'Cropped to a 370 × 250 shape (saved at double size for sharp screens).'],
            'location'    => ['label' => 'Town', 'type' => 'text', 'required' => true, 'max' => 64, 'hint' => 'For example: Mantua, NJ'],
            'power'       => ['label' => 'System size', 'type' => 'text', 'max' => 32, 'hint' => 'For example: 12.8KW'],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'rows' => 3],
        ],
    ],

    'advantages' => [
        'title' => 'Our advantages',
        'item'  => 'advantage',
        'intro' => 'The icon blurbs in the Our Advantages band on the homepage. Four fit on one row.',
        'table' => 'web_advantages', 'pk' => 'id', 'sort' => 'sort_order',
        'pub'   => ['col' => 'published', 'on' => 1, 'off' => 0],
        'label' => 'heading', 'icon' => 'icon_class', 'view' => 'index.php',
        'fields' => [
            'icon_class' => ['label' => 'Icon', 'type' => 'icon', 'required' => true],
            'heading'    => ['label' => 'Heading', 'type' => 'text', 'required' => true, 'max' => 64],
            'body'       => ['label' => 'Text', 'type' => 'textarea', 'rows' => 4, 'required' => true],
        ],
    ],

    'faqs' => [
        'title' => 'FAQs',
        'item'  => 'question',
        'intro' => 'Questions on the Solar FAQs page, in this order.',
        'table' => 'Faqs', 'pk' => 'fqsId', 'sort' => 'faqSortOrder',
        'pub'   => ['col' => 'faqPublished', 'on' => 'yes', 'off' => 'no'],
        'label' => 'faqQuestion', 'view' => 'solar-faqs.php',
        'fields' => [
            'faqQuestion' => ['label' => 'Question', 'type' => 'text', 'required' => true],
            'faqAnswer'   => ['label' => 'Answer', 'type' => 'textarea', 'rows' => 10, 'required' => true, 'hint' => 'Plain text.'],
        ],
    ],

    // Icon choices for the 'icon' field (the linecons set the site's CSS includes)
    '_icons' => ['linecons-banknote', 'linecons-big58', 'linecons-big59', 'linecons-big60', 'linecons-blockade', 'linecons-bubble1', 'linecons-camera6', 'linecons-camera7', 'linecons-cup4', 'linecons-data3', 'linecons-diamons', 'linecons-display14', 'linecons-fire', 'linecons-heart3', 'linecons-lab', 'linecons-leaf5', 'linecons-like', 'linecons-location4', 'linecons-news', 'linecons-noodle', 'linecons-note2', 'linecons-packet', 'linecons-paperclip2', 'linecons-paperplane', 'linecons-parameters', 'linecons-pen3', 'linecons-phone12', 'linecons-photo3', 'linecons-search3', 'linecons-see', 'linecons-settings3', 'linecons-shop1', 'linecons-small56', 'linecons-small57', 'linecons-small58', 'linecons-small59', 'linecons-small60', 'linecons-small61', 'linecons-sound', 'linecons-stack', 'linecons-study', 'linecons-t1', 'linecons-tag6', 'linecons-tv1', 'linecons-user12', 'linecons-vynil', 'linecons-wallet', 'linecons-world5'],
];
