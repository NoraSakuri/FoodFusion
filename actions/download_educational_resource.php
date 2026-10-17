<?php

require_once '../includes/db.php';


// ==========================================
// GET TOPIC KEY
// ==========================================

$topic_key =
    trim(
        $_GET['topic'] ?? ''
    );


// ==========================================
// ALLOWED EDUCATIONAL TOPICS
// ==========================================

$resources = [

    'cooking_with_sunshine' => [

        'topic' =>
            'Cooking with Sunshine',

        'title' =>
            'Cooking with Sunshine',

        'intro' =>
            'Solar cooking uses energy from sunlight to heat and cook food. It can reduce the need for electricity, gas or other cooking fuels when suitable sunlight is available.',

        'sections' => [

            [
                'heading' =>
                    'What Is Solar Cooking?',

                'text' =>
                    'Solar cooking is a method of preparing food by collecting and concentrating heat from the sun. Solar cookers are designed to capture sunlight and convert it into useful heat.'
            ],

            [
                'heading' =>
                    'Why Use Solar Energy?',

                'text' =>
                    'Sunlight is a renewable source of energy. Using solar energy for some cooking activities can reduce conventional energy use and may help lower fuel costs.'
            ],

            [
                'heading' =>
                    'Suitable Foods',

                'text' =>
                    'Foods that can cook slowly, such as rice, vegetables, soups and simple baked dishes, can be suitable for solar cooking when weather conditions are appropriate.'
            ],

            [
                'heading' =>
                    'Safe Solar Cooking',

                'text' =>
                    'Food still needs to reach a safe cooking temperature. Cooking time can change depending on sunlight, weather conditions and the design of the solar cooker.'
            ]

        ],

        'tips' => [

            'Choose a sunny location without shade.',

            'Position the cooker toward direct sunlight.',

            'Use dark cooking containers when recommended by the cooker design.',

            'Avoid opening the cooker unnecessarily because heat can escape.',

            'Check that food is completely cooked before serving.'
        ]
    ],


    'meet_the_solar_cookers' => [

        'topic' =>
            'Meet the Solar Cookers',

        'title' =>
            'Meet the Solar Cookers',

        'intro' =>
            'Solar cookers use sunlight in different ways. Common designs include box cookers, panel cookers and parabolic cookers.',

        'sections' => [

            [
                'heading' =>
                    'Box Solar Cooker',

                'text' =>
                    'A box cooker traps heat inside an insulated container. A transparent cover allows sunlight to enter while helping to keep heat inside.'
            ],

            [
                'heading' =>
                    'Panel Solar Cooker',

                'text' =>
                    'A panel cooker uses reflective panels to direct sunlight toward a cooking container. It is usually simple, lightweight and easy to move.'
            ],

            [
                'heading' =>
                    'Parabolic Solar Cooker',

                'text' =>
                    'A parabolic cooker uses a curved reflective surface to concentrate sunlight onto a small area. It can produce higher temperatures than many basic solar cookers.'
            ],

            [
                'heading' =>
                    'Choosing a Solar Cooker',

                'text' =>
                    'The most suitable cooker depends on available sunlight, cooking needs, cost, safety and how easily the cooker can be used and stored.'
            ]

        ],

        'tips' => [

            'Read the instructions before using any solar cooker.',

            'Keep reflective surfaces clean.',

            'Use heat-resistant cooking equipment.',

            'Avoid looking directly at strongly reflected sunlight.',

            'Use protective gloves when handling hot cookware.'
        ]
    ],


    'efficient_kitchen' => [

        'topic' =>
            'A More Efficient Kitchen',

        'title' =>
            'A More Efficient Kitchen',

        'intro' =>
            'Small changes in cooking habits can reduce wasted energy, save time and make everyday kitchen activities more efficient.',

        'sections' => [

            [
                'heading' =>
                    'Match the Pan to the Burner',

                'text' =>
                    'Using a pan that matches the size of the burner or cooking zone helps reduce energy loss and directs more heat toward the food.'
            ],

            [
                'heading' =>
                    'Use Lids When Possible',

                'text' =>
                    'Covering pots can help retain heat. Food and water may reach the required temperature more quickly, reducing unnecessary cooking time.'
            ],

            [
                'heading' =>
                    'Prepare Before Cooking',

                'text' =>
                    'Ingredients can be washed, chopped and measured before heating equipment. This reduces the amount of time a stove or oven runs while waiting for preparation.'
            ],

            [
                'heading' =>
                    'Use the Right Appliance',

                'text' =>
                    'A smaller appliance may be more suitable for a small quantity of food. The most appropriate equipment depends on the type and amount of food being prepared.'
            ]

        ],

        'tips' => [

            'Boil only the amount of water needed.',

            'Keep refrigerator and freezer doors closed when not needed.',

            'Switch equipment off when cooking is complete.',

            'Cook several items together when practical.',

            'Maintain kitchen appliances so they work efficiently.'
        ]
    ],


    'understanding_induction' => [

        'topic' =>
            'Understanding Induction',

        'title' =>
            'Understanding Induction Cooking',

        'intro' =>
            'Induction cooking uses an electromagnetic field to heat compatible cookware directly instead of heating a traditional burner first.',

        'sections' => [

            [
                'heading' =>
                    'How Induction Works',

                'text' =>
                    'An induction cooking zone creates an electromagnetic field. Compatible cookware responds to this field and produces heat in the pan itself.'
            ],

            [
                'heading' =>
                    'Compatible Cookware',

                'text' =>
                    'Not every pan works with induction. Cookware generally needs a magnetic base. A simple magnet test can help identify whether a pan may be compatible.'
            ],

            [
                'heading' =>
                    'Energy Use',

                'text' =>
                    'Because heat is produced directly in compatible cookware, less heat may be lost around the cooking area compared with some conventional cooking methods.'
            ],

            [
                'heading' =>
                    'Using Induction Safely',

                'text' =>
                    'Users should follow the manufacturer instructions, keep the cooking surface clean and use cookware that is suitable for the induction unit.'
            ]

        ],

        'tips' => [

            'Check cookware compatibility before cooking.',

            'Place cookware centrally on the cooking zone.',

            'Begin with a moderate power setting.',

            'Avoid dragging cookware across the surface.',

            'Turn the cooking zone off after use.'
        ]
    ],


    'food_waste_to_biogas' => [

        'topic' =>
            'From Food Waste to Biogas',

        'title' =>
            'From Food Waste to Biogas',

        'intro' =>
            'Some organic food waste can be processed through anaerobic digestion to produce biogas and a nutrient-rich material called digestate.',

        'sections' => [

            [
                'heading' =>
                    'What Is Anaerobic Digestion?',

                'text' =>
                    'Anaerobic digestion is a process where microorganisms break down organic material in an environment with little or no oxygen.'
            ],

            [
                'heading' =>
                    'Producing Biogas',

                'text' =>
                    'During digestion, gases are produced. Biogas normally contains methane and carbon dioxide and can be used as an energy source after suitable treatment.'
            ],

            [
                'heading' =>
                    'Food Waste as a Resource',

                'text' =>
                    'Instead of treating suitable food waste only as rubbish, anaerobic digestion can recover useful energy from some organic materials.'
            ],

            [
                'heading' =>
                    'Digestate',

                'text' =>
                    'The material remaining after digestion is known as digestate. Depending on treatment and local requirements, it may have useful agricultural applications.'
            ]

        ],

        'tips' => [

            'Reduce avoidable food waste before considering disposal.',

            'Separate organic waste correctly where collection is available.',

            'Follow local waste separation rules.',

            'Do not place unsuitable materials into organic waste collections.',

            'Learn which food materials are accepted by local waste services.'
        ]
    ],


    'use_food_before_waste' => [

        'topic' =>
            'Use Food Before It Is Waste',

        'title' =>
            'Use Food Before It Is Waste',

        'intro' =>
            'Food waste can often be reduced through better planning, storage and use of ingredients that are already available at home.',

        'sections' => [

            [
                'heading' =>
                    'Plan Before Shopping',

                'text' =>
                    'Checking available food before shopping can reduce unnecessary purchases. A simple meal plan and shopping list can help people buy what they expect to use.'
            ],

            [
                'heading' =>
                    'Store Food Correctly',

                'text' =>
                    'Correct storage can help food stay usable for longer. Different foods may require refrigeration, freezing, dry storage or sealed containers.'
            ],

            [
                'heading' =>
                    'Use Older Food First',

                'text' =>
                    'Moving older ingredients toward the front of storage areas makes them easier to see and encourages their use before newer items.'
            ],

            [
                'heading' =>
                    'Make Use of Leftovers',

                'text' =>
                    'Suitable leftovers can sometimes be stored safely and used in another meal. Safe cooling, storage and reheating practices should always be followed.'
            ]

        ],

        'tips' => [

            'Check cupboards and the refrigerator before shopping.',

            'Make a shopping list.',

            'Understand date labels on food packaging.',

            'Freeze suitable food before it spoils.',

            'Use leftover ingredients creatively in another meal.'
        ]
    ]

];


// ==========================================
// INVALID TOPIC
// ==========================================

if (
    !isset(
        $resources[$topic_key]
    )
) {

    header(
        "Location: ../educational_resources.php"
    );

    exit;
}


$resource =
    $resources[$topic_key];


// ==========================================
// CHECK THAT RESOURCE EXISTS IN DATABASE
// ==========================================

$check_sql = "
    SELECT educational_resource_id

    FROM educational_resources

    WHERE topic = ?
      AND resource_type = 'downloadable_resource'
      AND status = 'published'

    LIMIT 1
";


$check_stmt =
    mysqli_prepare(
        $conn,
        $check_sql
    );


mysqli_stmt_bind_param(
    $check_stmt,
    "s",
    $resource['topic']
);


mysqli_stmt_execute(
    $check_stmt
);


$check_result =
    mysqli_stmt_get_result(
        $check_stmt
    );


if (
    !mysqli_fetch_assoc(
        $check_result
    )
) {

    mysqli_stmt_close(
        $check_stmt
    );

    header(
        "Location: ../educational_resources.php"
    );

    exit;
}


mysqli_stmt_close(
    $check_stmt
);


// ==========================================
// PDF SAFE TEXT
// ==========================================

function educationalPdfSafeText(
    $text
) {

    $text =
        strip_tags(
            (string) $text
        );


    $text =
        str_replace(
            [
                "\r\n",
                "\r",
                "\t"
            ],
            [
                "\n",
                "\n",
                " "
            ],
            $text
        );


    $text =
        str_replace(
            [
                '–',
                '—',
                '’',
                '‘',
                '“',
                '”',
                '•'
            ],
            [
                '-',
                '-',
                "'",
                "'",
                '"',
                '"',
                '-'
            ],
            $text
        );


    if (
        function_exists('iconv')
    ) {

        $converted =
            @iconv(
                'UTF-8',
                'Windows-1252//TRANSLIT',
                $text
            );


        if (
            $converted !== false
        ) {

            $text =
                $converted;
        }
    }


    return $text;
}


// ==========================================
// ESCAPE PDF TEXT
// ==========================================

function educationalPdfEscape(
    $text
) {

    $text =
        educationalPdfSafeText(
            $text
        );


    return str_replace(
        [
            '\\',
            '(',
            ')'
        ],
        [
            '\\\\',
            '\(',
            '\)'
        ],
        $text
    );
}


// ==========================================
// WRAP PDF TEXT
// ==========================================

function educationalWrapText(
    $text,
    $characters = 82
) {

    $text =
        educationalPdfSafeText(
            $text
        );


    $wrapped =
        wordwrap(
            $text,
            $characters,
            "\n",
            true
        );


    return explode(
        "\n",
        $wrapped
    );
}


// ==========================================
// ADD PDF LINE
// ==========================================

function educationalAddLine(
    &$pages,
    &$page_index,
    &$y,
    $text,
    $font_size = 10,
    $bold = false,
    $x = 50,
    $gap = null
) {

    if (
        $gap === null
    ) {

        $gap =
            $font_size + 5;
    }


    if ($y < 60) {

        $pages[] = [];

        $page_index =
            count($pages) - 1;

        $y = 790;


        $pages[$page_index][] = [

            'FoodFusion Educational Resource - Continued',

            10,

            true,

            50,

            $y

        ];


        $y -= 28;
    }


    $pages[$page_index][] = [

        $text,

        $font_size,

        $bold,

        $x,

        $y

    ];


    $y -= $gap;
}


// ==========================================
// BUILD PDF PAGE CONTENT
// ==========================================

$pages = [
    []
];

$page_index = 0;

$y = 790;


// Brand
educationalAddLine(
    $pages,
    $page_index,
    $y,
    'FoodFusion Educational Resource',
    11,
    true,
    50,
    25
);


// Main title
foreach (
    educationalWrapText(
        $resource['title'],
        46
    )
    as $line
) {

    educationalAddLine(
        $pages,
        $page_index,
        $y,
        $line,
        21,
        true,
        50,
        27
    );
}


$y -= 5;


// Introduction
foreach (
    educationalWrapText(
        $resource['intro'],
        82
    )
    as $line
) {

    educationalAddLine(
        $pages,
        $page_index,
        $y,
        $line,
        10,
        false,
        50,
        15
    );
}


$y -= 15;


// ==========================================
// CONTENT SECTIONS
// ==========================================

foreach (
    $resource['sections']
    as $section
) {

    educationalAddLine(
        $pages,
        $page_index,
        $y,
        $section['heading'],
        14,
        true,
        50,
        22
    );


    foreach (
        educationalWrapText(
            $section['text'],
            82
        )
        as $line
    ) {

        educationalAddLine(
            $pages,
            $page_index,
            $y,
            $line,
            10,
            false,
            50,
            15
        );
    }


    $y -= 12;
}


// ==========================================
// PRACTICAL TIPS
// ==========================================

educationalAddLine(
    $pages,
    $page_index,
    $y,
    'Practical Tips',
    14,
    true,
    50,
    23
);


foreach (
    $resource['tips']
    as $tip
) {

    foreach (
        educationalWrapText(
            '- ' . $tip,
            78
        )
        as $line
    ) {

        educationalAddLine(
            $pages,
            $page_index,
            $y,
            $line,
            10,
            false,
            60,
            15
        );
    }
}


$y -= 15;


// Footer text
educationalAddLine(
    $pages,
    $page_index,
    $y,
    'FoodFusion - Learn, Cook and Share.',
    9,
    false,
    50,
    14
);


// ==========================================
// PDF OBJECTS
// ==========================================

$objects = [];


// Catalog
$objects[1] =
    '<< /Type /Catalog /Pages 2 0 R >>';


// Regular font
$objects[3] =
    '<< /Type /Font '
    . '/Subtype /Type1 '
    . '/BaseFont /Helvetica '
    . '/Encoding /WinAnsiEncoding >>';


// Bold font
$objects[4] =
    '<< /Type /Font '
    . '/Subtype /Type1 '
    . '/BaseFont /Helvetica-Bold '
    . '/Encoding /WinAnsiEncoding >>';


$kids = [];

$next_object = 5;


// ==========================================
// CREATE EACH PAGE
// ==========================================

foreach (
    $pages as $page
) {

    $page_object =
        $next_object++;

    $content_object =
        $next_object++;

    $kids[] =
        $page_object
        . ' 0 R';


    $content = '';


    foreach (
        $page as $text_line
    ) {

        $text =
            $text_line[0];

        $size =
            $text_line[1];

        $bold =
            $text_line[2];

        $x =
            $text_line[3];

        $position_y =
            $text_line[4];


        $font =
            $bold
            ? 'F2'
            : 'F1';


        $content .=
            'BT '
            . '/'
            . $font
            . ' '
            . $size
            . ' Tf '
            . '1 0 0 1 '
            . $x
            . ' '
            . $position_y
            . ' Tm '
            . '('
            . educationalPdfEscape(
                $text
            )
            . ') Tj '
            . "ET\n";
    }


    $objects[$content_object] =
        '<< /Length '
        . strlen($content)
        . " >>\n"
        . "stream\n"
        . $content
        . "endstream";


    $objects[$page_object] =
        '<< '
        . '/Type /Page '
        . '/Parent 2 0 R '
        . '/MediaBox [0 0 595 842] '
        . '/Resources << '
        . '/Font << '
        . '/F1 3 0 R '
        . '/F2 4 0 R '
        . '>> '
        . '>> '
        . '/Contents '
        . $content_object
        . ' 0 R '
        . '>>';
}


// ==========================================
// PAGES OBJECT
// ==========================================

$objects[2] =
    '<< '
    . '/Type /Pages '
    . '/Count '
    . count($kids)
    . ' '
    . '/Kids ['
    . implode(
        ' ',
        $kids
    )
    . '] '
    . '>>';


ksort($objects);


// ==========================================
// BUILD FINAL PDF
// ==========================================

$pdf =
    "%PDF-1.4\n"
    . "%\xE2\xE3\xCF\xD3\n";


$offsets = [
    0 => 0
];


$max_object =
    max(
        array_keys(
            $objects
        )
    );


for (
    $i = 1;
    $i <= $max_object;
    $i++
) {

    $offsets[$i] =
        strlen($pdf);


    $pdf .=
        $i
        . " 0 obj\n"
        . $objects[$i]
        . "\nendobj\n";
}


// ==========================================
// XREF
// ==========================================

$xref_position =
    strlen($pdf);


$pdf .=
    "xref\n"
    . "0 "
    . ($max_object + 1)
    . "\n";


$pdf .=
    "0000000000 65535 f \n";


for (
    $i = 1;
    $i <= $max_object;
    $i++
) {

    $pdf .=
        sprintf(
            "%010d 00000 n \n",
            $offsets[$i]
        );
}


// ==========================================
// TRAILER
// ==========================================

$pdf .=
    "trailer\n"
    . "<< /Size "
    . ($max_object + 1)
    . " /Root 1 0 R >>\n"
    . "startxref\n"
    . $xref_position
    . "\n%%EOF";


// ==========================================
// DOWNLOAD FILE NAME
// ==========================================

$file_name =
    preg_replace(
        '/[^A-Za-z0-9_-]+/',
        '_',
        $resource['title']
    );


$file_name =
    trim(
        $file_name,
        '_'
    );


$file_name =
    'FoodFusion_'
    . $file_name
    . '.pdf';



// ==========================================
// SEND PDF - VIEW OR DOWNLOAD
// ==========================================

// Default remains Download for existing links
$mode = $_GET['mode'] ?? 'download';

$disposition = ($mode === 'view')
    ? 'inline'
    : 'attachment';

header('Content-Type: application/pdf');

header(
    'Content-Disposition: ' .
    $disposition .
    '; filename="' . $file_name . '"'
);

header('Content-Length: ' . strlen($pdf));

header('Cache-Control: private, max-age=0, must-revalidate');

header('X-Content-Type-Options: nosniff');

echo $pdf;
exit;
