<?php

require_once '../includes/db.php';


// ==========================================
// GET RECIPE ID
// ==========================================

$recipe_id =
    isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($recipe_id <= 0) {
    header("Location: ../culinary_resources.php");
    exit;
}


// ==========================================
// GET RECIPE
// ==========================================

$recipe_sql = "
    SELECT
        recipe_id,
        title,
        description,
        cooking_difficulty,
        cooking_instructions,
        prep_time_minutes,
        cook_time_minutes,
        servings
    FROM recipes
    WHERE recipe_id = ?
      AND status = 'published'
    LIMIT 1
";

$recipe_stmt =
    mysqli_prepare(
        $conn,
        $recipe_sql
    );

mysqli_stmt_bind_param(
    $recipe_stmt,
    "i",
    $recipe_id
);

mysqli_stmt_execute($recipe_stmt);

$recipe_result =
    mysqli_stmt_get_result(
        $recipe_stmt
    );

$recipe =
    mysqli_fetch_assoc(
        $recipe_result
    );

mysqli_stmt_close(
    $recipe_stmt
);


if (!$recipe) {

    header(
        "Location: ../culinary_resources.php"
    );

    exit;
}


// ==========================================
// GET INGREDIENTS
// ==========================================

$ingredient_sql = "
    SELECT
        i.ingredient_name,
        ri.quantity,
        ri.preparation_note
    FROM recipe_ingredients ri
    INNER JOIN ingredients i
        ON ri.ingredient_id = i.ingredient_id
    WHERE ri.recipe_id = ?
    ORDER BY
        ri.display_order ASC,
        i.ingredient_name ASC
";

$ingredient_stmt =
    mysqli_prepare(
        $conn,
        $ingredient_sql
    );

mysqli_stmt_bind_param(
    $ingredient_stmt,
    "i",
    $recipe_id
);

mysqli_stmt_execute(
    $ingredient_stmt
);

$ingredient_result =
    mysqli_stmt_get_result(
        $ingredient_stmt
    );

$ingredients = [];

while (
    $ingredient =
        mysqli_fetch_assoc(
            $ingredient_result
        )
) {
    $ingredients[] =
        $ingredient;
}

mysqli_stmt_close(
    $ingredient_stmt
);


// ==========================================
// PDF TEXT CONVERSION
// ==========================================

function pdfSafeText($text)
{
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


    // Replace some Unicode punctuation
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
            $text = $converted;
        }
    }


    return $text;
}


// ==========================================
// ESCAPE PDF SPECIAL CHARACTERS
// ==========================================

function pdfEscape($text)
{
    $text =
        pdfSafeText(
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
// WRAP LONG TEXT
// ==========================================

function wrapPdfText(
    $text,
    $max_characters = 80
) {

    $text =
        pdfSafeText(
            $text
        );

    $paragraphs =
        preg_split(
            '/\n+/',
            trim($text)
        );

    $lines = [];

    foreach (
        $paragraphs as $paragraph
    ) {

        $paragraph =
            trim($paragraph);

        if ($paragraph === '') {

            $lines[] = '';

            continue;
        }


        $wrapped =
            wordwrap(
                $paragraph,
                $max_characters,
                "\n",
                true
            );


        foreach (
            explode(
                "\n",
                $wrapped
            ) as $line
        ) {

            $lines[] =
                $line;
        }
    }


    return $lines;
}


// ==========================================
// ADD LINE TO PDF PAGE
// ==========================================

function addPdfLine(
    &$pages,
    &$page_index,
    &$y,
    $text,
    $font_size = 11,
    $bold = false,
    $x = 50,
    $gap = null
) {

    if ($gap === null) {
        $gap =
            $font_size + 5;
    }


    // New page
    if ($y < 55) {

        $pages[] = [];

        $page_index =
            count($pages) - 1;

        $y = 790;


        $pages[$page_index][] = [
            'FoodFusion Recipe Card - Continued',
            11,
            true,
            50,
            $y
        ];

        $y -= 25;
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
// BUILD PDF CONTENT
// ==========================================

$pages = [
    []
];

$page_index = 0;

$y = 790;


// FoodFusion heading
addPdfLine(
    $pages,
    $page_index,
    $y,
    'FoodFusion Recipe Card',
    12,
    true,
    50,
    25
);


// Recipe title
$title_lines =
    wrapPdfText(
        $recipe['title'],
        45
    );

foreach (
    $title_lines as $line
) {

    addPdfLine(
        $pages,
        $page_index,
        $y,
        $line,
        20,
        true,
        50,
        27
    );
}


// ==========================================
// DESCRIPTION
// ==========================================

if (
    !empty(
        $recipe['description']
    )
) {

    $description_lines =
        wrapPdfText(
            $recipe['description'],
            82
        );

    foreach (
        $description_lines as $line
    ) {

        addPdfLine(
            $pages,
            $page_index,
            $y,
            $line,
            10,
            false,
            50,
            14
        );
    }

    $y -= 8;
}


// ==========================================
// RECIPE INFORMATION
// ==========================================

$recipe_info = [];


if (
    !empty(
        $recipe[
            'cooking_difficulty'
        ]
    )
) {

    $recipe_info[] =
        'Difficulty: '
        . $recipe[
            'cooking_difficulty'
        ];
}


if (
    !empty(
        $recipe[
            'prep_time_minutes'
        ]
    )
) {

    $recipe_info[] =
        'Prep: '
        . (int)
        $recipe[
            'prep_time_minutes'
        ]
        . ' min';
}


if (
    !empty(
        $recipe[
            'cook_time_minutes'
        ]
    )
) {

    $recipe_info[] =
        'Cook: '
        . (int)
        $recipe[
            'cook_time_minutes'
        ]
        . ' min';
}


if (
    !empty(
        $recipe['servings']
    )
) {

    $recipe_info[] =
        'Servings: '
        . (int)
        $recipe['servings'];
}


if (
    !empty($recipe_info)
) {

    addPdfLine(
        $pages,
        $page_index,
        $y,
        implode(
            '   |   ',
            $recipe_info
        ),
        10,
        false,
        50,
        24
    );
}


// ==========================================
// INGREDIENTS
// ==========================================

addPdfLine(
    $pages,
    $page_index,
    $y,
    'Ingredients',
    14,
    true,
    50,
    23
);


if (
    !empty($ingredients)
) {

    foreach (
        $ingredients
        as $ingredient
    ) {

        $ingredient_line =
            '- ';


        if (
            !empty(
                $ingredient[
                    'quantity'
                ]
            )
        ) {

            $ingredient_line .=
                $ingredient[
                    'quantity'
                ]
                . ' ';
        }


        $ingredient_line .=
            $ingredient[
                'ingredient_name'
            ];


        if (
            !empty(
                $ingredient[
                    'preparation_note'
                ]
            )
        ) {

            $ingredient_line .=
                ' ('
                . $ingredient[
                    'preparation_note'
                ]
                . ')';
        }


        $ingredient_lines =
            wrapPdfText(
                $ingredient_line,
                78
            );


        foreach (
            $ingredient_lines
            as $line
        ) {

            addPdfLine(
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

} else {

    addPdfLine(
        $pages,
        $page_index,
        $y,
        'No ingredients available.',
        10,
        false,
        60,
        15
    );
}


$y -= 8;


// ==========================================
// COOKING INSTRUCTIONS
// ==========================================

addPdfLine(
    $pages,
    $page_index,
    $y,
    'Cooking Instructions',
    14,
    true,
    50,
    23
);


$instructions =
    preg_split(
        '/\R+/',
        trim(
            $recipe[
                'cooking_instructions'
            ]
        )
    );


foreach (
    $instructions
    as $instruction
) {

    $instruction =
        trim($instruction);

    if (
        $instruction === ''
    ) {
        continue;
    }


    $instruction_lines =
        wrapPdfText(
            $instruction,
            82
        );


    foreach (
        $instruction_lines
        as $line
    ) {

        addPdfLine(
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


    $y -= 3;
}


// ==========================================
// CREATE PDF OBJECTS
// ==========================================

$objects = [];


// Catalog
$objects[1] =
    '<< /Type /Catalog /Pages 2 0 R >>';


// Normal font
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
// BUILD EACH PAGE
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
            . pdfEscape($text)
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


// Pages object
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
// CREATE FINAL PDF FILE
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
// PDF XREF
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
// PDF TRAILER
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
        $recipe['title']
    );


$file_name =
    trim(
        $file_name,
        '_'
    );


if (
    $file_name === ''
) {

    $file_name =
        'FoodFusion_Recipe';
}


$file_name .=
    '_Recipe_Card.pdf';


// ==========================================
// SEND PDF DOWNLOAD
// ==========================================

header(
    'Content-Type: application/pdf'
);

header(
    'Content-Disposition: attachment; filename="'
    . $file_name
    . '"'
);

header(
    'Content-Length: '
    . strlen($pdf)
);

header(
    'Cache-Control: private, max-age=0, must-revalidate'
);

echo $pdf;

exit;