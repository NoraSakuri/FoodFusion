<?php

// ==========================================
// EDUCATIONAL INFOGRAPHIC GENERATOR
// ==========================================

$save_directory =
    __DIR__
    . '/../assets/images/education/infographics';


// Create folders if they do not exist
if (!is_dir($save_directory)) {

    if (
        !mkdir(
            $save_directory,
            0775,
            true
        )
    ) {
        die(
            'Unable to create infographic folder.'
        );
    }
}


// ==========================================
// INFOGRAPHIC CONTENT
// ==========================================

$infographics = [

    'cooking_with_sunshine.svg' => [

        'title' =>
            'Cooking with Sunshine',

        'subtitle' =>
            'Using Solar Energy for Cooking',

        'items' => [

            [
                'Collect Sunlight',
                'Place the solar cooker in a sunny area.'
            ],

            [
                'Direct the Heat',
                'Reflect sunlight toward the cooking container.'
            ],

            [
                'Keep Heat Inside',
                'Use a suitable covered container to retain heat.'
            ],

            [
                'Cook Safely',
                'Make sure food is fully cooked before serving.'
            ]

        ]

    ],


    'meet_the_solar_cookers.svg' => [

        'title' =>
            'Meet the Solar Cookers',

        'subtitle' =>
            'Three Common Solar Cooker Designs',

        'items' => [

            [
                'Box Cooker',
                'Uses an insulated box to trap solar heat.'
            ],

            [
                'Panel Cooker',
                'Reflective panels direct sunlight to cookware.'
            ],

            [
                'Parabolic Cooker',
                'Curved reflectors concentrate sunlight strongly.'
            ],

            [
                'Choose Carefully',
                'Consider safety, sunlight and cooking needs.'
            ]

        ]

    ],


    'efficient_kitchen.svg' => [

        'title' =>
            'A More Efficient Kitchen',

        'subtitle' =>
            'Simple Ways to Reduce Energy Waste',

        'items' => [

            [
                'Use the Right Pan',
                'Match the pan size to the cooking zone.'
            ],

            [
                'Use a Lid',
                'Cover pots when possible to keep heat inside.'
            ],

            [
                'Prepare First',
                'Chop and measure ingredients before heating.'
            ],

            [
                'Switch Off',
                'Turn appliances off when cooking is finished.'
            ]

        ]

    ],


    'understanding_induction.svg' => [

        'title' =>
            'Understanding Induction',

        'subtitle' =>
            'How Induction Cooking Works',

        'items' => [

            [
                'Magnetic Energy',
                'Induction creates an electromagnetic field.'
            ],

            [
                'Compatible Pan',
                'The cookware needs a magnetic base.'
            ],

            [
                'Direct Heating',
                'Heat is produced directly in the cookware.'
            ],

            [
                'Use Safely',
                'Follow appliance and cookware instructions.'
            ]

        ]

    ],


    'food_waste_to_biogas.svg' => [

        'title' =>
            'From Food Waste to Biogas',

        'subtitle' =>
            'Turning Organic Waste into Useful Energy',

        'items' => [

            [
                'Collect Food Waste',
                'Suitable organic waste is separated.'
            ],

            [
                'Anaerobic Digestion',
                'Microorganisms break down organic material.'
            ],

            [
                'Produce Biogas',
                'The process produces methane-rich biogas.'
            ],

            [
                'Recover Resources',
                'Biogas can provide energy and reduce waste.'
            ]

        ]

    ],


    'use_food_before_waste.svg' => [

        'title' =>
            'Use Food Before It Is Waste',

        'subtitle' =>
            'Simple Ways to Reduce Food Waste',

        'items' => [

            [
                'Plan Meals',
                'Check food at home before shopping.'
            ],

            [
                'Store Correctly',
                'Keep food in suitable storage conditions.'
            ],

            [
                'Older Food First',
                'Use older ingredients before newer items.'
            ],

            [
                'Use Leftovers',
                'Turn suitable leftovers into another meal.'
            ]

        ]

    ]

];


// ==========================================
// ESCAPE SVG TEXT
// ==========================================

function svgText($text)
{
    return htmlspecialchars(
        $text,
        ENT_QUOTES | ENT_XML1,
        'UTF-8'
    );
}


// ==========================================
// CREATE EACH INFOGRAPHIC
// ==========================================

$created_files = [];

foreach (
    $infographics
    as $file_name => $data
) {

    $title =
        svgText(
            $data['title']
        );

    $subtitle =
        svgText(
            $data['subtitle']
        );


    $svg = '
<svg
    xmlns="http://www.w3.org/2000/svg"
    width="900"
    height="1200"
    viewBox="0 0 900 1200"
>

    <rect
        width="900"
        height="1200"
        fill="#f7fbfa"
    />

    <rect
        x="0"
        y="0"
        width="900"
        height="250"
        fill="#214f49"
    />

    <text
        x="450"
        y="85"
        text-anchor="middle"
        font-family="Arial, sans-serif"
        font-size="24"
        font-weight="bold"
        fill="#bfe2dc"
        letter-spacing="2"
    >
        FOODFUSION
    </text>

    <text
        x="450"
        y="150"
        text-anchor="middle"
        font-family="Arial, sans-serif"
        font-size="44"
        font-weight="bold"
        fill="#ffffff"
    >
        ' . $title . '
    </text>

    <text
        x="450"
        y="200"
        text-anchor="middle"
        font-family="Arial, sans-serif"
        font-size="21"
        fill="#d9ece8"
    >
        ' . $subtitle . '
    </text>
';


    $start_y = 320;

    foreach (
        $data['items']
        as $index => $item
    ) {

        $number =
            $index + 1;

        $item_title =
            svgText(
                $item[0]
            );

        $item_text =
            svgText(
                $item[1]
            );

        $y =
            $start_y
            + ($index * 190);


        $svg .= '

    <rect
        x="80"
        y="' . $y . '"
        width="740"
        height="145"
        rx="22"
        fill="#ffffff"
        stroke="#d9e9e6"
        stroke-width="2"
    />

    <circle
        cx="155"
        cy="' . ($y + 72) . '"
        r="42"
        fill="#2f887c"
    />

    <text
        x="155"
        y="' . ($y + 84) . '"
        text-anchor="middle"
        font-family="Arial, sans-serif"
        font-size="32"
        font-weight="bold"
        fill="#ffffff"
    >
        ' . $number . '
    </text>

    <text
        x="225"
        y="' . ($y + 58) . '"
        font-family="Arial, sans-serif"
        font-size="25"
        font-weight="bold"
        fill="#214944"
    >
        ' . $item_title . '
    </text>

    <text
        x="225"
        y="' . ($y + 98) . '"
        font-family="Arial, sans-serif"
        font-size="18"
        fill="#687b77"
    >
        ' . $item_text . '
    </text>
';
    }


    $svg .= '

    <line
        x1="120"
        y1="1100"
        x2="780"
        y2="1100"
        stroke="#d4e5e2"
        stroke-width="2"
    />

    <text
        x="450"
        y="1145"
        text-anchor="middle"
        font-family="Arial, sans-serif"
        font-size="18"
        fill="#5e746f"
    >
        Learn • Cook • Share
    </text>

    <text
        x="450"
        y="1178"
        text-anchor="middle"
        font-family="Arial, sans-serif"
        font-size="15"
        fill="#82918e"
    >
        FoodFusion Educational Resources
    </text>

</svg>';


    $full_path =
        $save_directory
        . '/'
        . $file_name;


    if (
        file_put_contents(
            $full_path,
            $svg
        ) !== false
    ) {

        $created_files[] =
            $file_name;
    }

}


// ==========================================
// RESULT
// ==========================================

?>
<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>
        FoodFusion Infographic Generator
    </title>

</head>

<body style="
    font-family: Arial, sans-serif;
    padding: 40px;
    background: #f7fbfa;
">

    <h1 style="color:#214f49;">
        Educational Infographics Created
    </h1>

    <p>
        <?php
        echo count(
            $created_files
        );
        ?>
        infographic files were created successfully.
    </p>

    <ul>

        <?php foreach (
            $created_files
            as $file
        ): ?>

            <li style="margin-bottom:8px;">

                <?php
                echo htmlspecialchars(
                    $file
                );
                ?>

            </li>

        <?php endforeach; ?>

    </ul>

    <p>
        <strong>
            Location:
        </strong>

        assets/images/education/infographics/
    </p>

</body>

</html>