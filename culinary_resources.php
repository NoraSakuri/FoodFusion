<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';
require_once 'includes/auth.php';


// ==========================================
// CULINARY RESOURCE HELPERS
// ==========================================

function culinaryEscape($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function culinaryPath($path)
{
    $path = trim((string) $path);

    if ($path === '') {
        return '';
    }


    // External URL
    if (
        preg_match(
            '#^https?://#i',
            $path
        )
    ) {
        return $path;
    }


    // Remove ../ or ./
    $path = preg_replace(
        '#^(\.\./|\./)+#',
        '',
        $path
    );


    return '/'
        . ltrim(
            $path,
            '/'
        );
}


// ==========================================
// SAFE EXTERNAL URL
// ==========================================

function culinaryExternalUrl($url)
{
    $url = trim((string) $url);


    if ($url === '') {
        return '';
    }


    if (
        !filter_var(
            $url,
            FILTER_VALIDATE_URL
        )
    ) {
        return '';
    }


    $scheme =
        strtolower(
            (string) parse_url(
                $url,
                PHP_URL_SCHEME
            )
        );


    if (
        !in_array(
            $scheme,
            [
                'http',
                'https'
            ],
            true
        )
    ) {
        return '';
    }


    return $url;
}
// ==========================================
// YOUTUBE VIDEO ID
// ==========================================

function culinaryYoutubeId($url)
{
    $url = trim((string) $url);

    if ($url === '') {
        return '';
    }

    $parts = parse_url($url);

    if (!$parts) {
        return '';
    }

    $host =
        strtolower(
            $parts['host'] ?? ''
        );

    $path =
        $parts['path'] ?? '';

    $video_id = '';


    // youtube.com/watch?v=
    if (
        strpos(
            $host,
            'youtube.com'
        ) !== false
    ) {

        if (
            isset($parts['query'])
        ) {

            parse_str(
                $parts['query'],
                $query
            );

            $video_id =
                $query['v'] ?? '';
        }


        // youtube.com/embed/VIDEO_ID
        if (
            strpos(
                $path,
                '/embed/'
            ) === 0
        ) {

            $video_id =
                basename($path);
        }


        // youtube.com/shorts/VIDEO_ID
        if (
            strpos(
                $path,
                '/shorts/'
            ) === 0
        ) {

            $video_id =
                basename($path);
        }
    }


    // youtu.be/VIDEO_ID
    if (
        strpos(
            $host,
            'youtu.be'
        ) !== false
    ) {

        $video_id =
            trim(
                $path,
                '/'
            );
    }


    if (
        !preg_match(
            '/^[A-Za-z0-9_-]{6,20}$/',
            $video_id
        )
    ) {

        return '';
    }


    return $video_id;
}

// ==========================================
// RESOURCE TYPE LABEL
// ==========================================

function culinaryTypeLabel($type)
{
    $labels = [

        'recipe_card'
        => 'Curated Recipe Card',

        'cooking_tutorial'
        => 'Cooking Tutorial',

        'instructional_video'
        => 'Instructional Video',

        'cooking_technique'
        => 'Cooking Technique',

        'kitchen_hack'
        => 'Kitchen Hack'

    ];


    return
        $labels[$type]
        ??
        ucwords(
            str_replace(
                '_',
                ' ',
                (string) $type
            )
        );
}


// ==========================================
// LOAD ALL PUBLISHED CULINARY RESOURCES
// ==========================================

$culinary_resources = [];

$culinary_error = '';


$culinary_sql = "

    SELECT

        cr.resource_id,

        cr.related_recipe_id,

        cr.resource_type,

        cr.title,

        cr.description,

        cr.file_path,

        cr.video_url,

        cr.image_path,

        cr.chef_name,

        cr.chef_title,

        cr.source_name,

        cr.source_url,

        cr.cuisine,

        cr.skill_level,

        cr.duration_minutes,

        cr.is_verified,

        cr.is_featured,

        cr.created_at,

        r.image_path AS recipe_image


    FROM culinary_resources cr


    LEFT JOIN recipes r

        ON r.recipe_id =
           cr.related_recipe_id


    WHERE cr.status = 'published'


    ORDER BY

        cr.is_featured DESC,

        cr.created_at DESC,

        cr.resource_id DESC

";


try {

    $culinary_result =
        mysqli_query(
            $conn,
            $culinary_sql
        );


    if (!$culinary_result) {

        throw new RuntimeException(
            'Unable to load culinary resources.'
        );
    }


    while (
        $row =
        mysqli_fetch_assoc(
            $culinary_result
        )
    ) {

        $culinary_resources[] =
            $row;
    }
} catch (Throwable $e) {

    error_log(
        'Culinary resource library: '
            . $e->getMessage()
    );


    $culinary_error =
        'Culinary resources are temporarily unavailable. '
        . 'Please try again later.';
}


// ==========================================
// TOTAL RESOURCES
// ==========================================

$total_resources =
    count(
        $culinary_resources
    );


// ==========================================
// FEATURED RESOURCE
// ==========================================

$featured_resource = null;


foreach (
    $culinary_resources
    as $item
) {

    if (
        (int) (
            $item['is_featured']
            ?? 0
        ) === 1
    ) {

        $featured_resource =
            $item;

        break;
    }
}


// No manually featured item yet.
// Use latest resource temporarily.

if (
    !$featured_resource &&
    !empty($culinary_resources)
) {

    $featured_resource =
        $culinary_resources[0];
}

// ==========================================
// FEATURED PROFESSIONAL RESOURCES
// ==========================================

$featured_professional_resources = [];

foreach (
    $culinary_resources
    as $item
) {

    $item_featured =
        (int) (
            $item['is_featured']
            ?? 0
        );

    $item_verified =
        (int) (
            $item['is_verified']
            ?? 0
        );


    if (
        $item_featured === 1 &&
        $item_verified === 1
    ) {

        $featured_professional_resources[] =
            $item;
    }


    // Only show maximum 3
    if (
        count(
            $featured_professional_resources
        ) >= 3
    ) {

        break;
    }
}

// ==========================================
// GROUP RESOURCES FOR CURRENT SECTIONS
// ==========================================

$recipe_cards = [];

$cooking_tutorials = [];

$instructional_videos = [];

$cooking_techniques = [];

$kitchen_hacks = [];


foreach (
    $culinary_resources
    as $resource
) {

    switch ($resource['resource_type']) {

        case 'recipe_card':

            $recipe_cards[] =
                $resource;

            break;


        case 'cooking_tutorial':

            $cooking_tutorials[] =
                $resource;

            break;


        case 'instructional_video':

            $instructional_videos[] =
                $resource;

            break;


        case 'cooking_technique':

            $cooking_techniques[] =
                $resource;

            break;


        case 'kitchen_hack':

            $kitchen_hacks[] =
                $resource;

            break;
    }
}

// ==========================================
// AVAILABLE CUISINES FOR FILTER
// ==========================================

$culinary_cuisines = [];


foreach (
    $culinary_resources
    as $item
) {

    $cuisine =
        trim(
            (string) (
                $item['cuisine']
                ?? ''
            )
        );


    if ($cuisine !== '') {

        $culinary_cuisines[$cuisine] = $cuisine;
    }
}


ksort(
    $culinary_cuisines,
    SORT_NATURAL
        |
        SORT_FLAG_CASE
);


// ==========================================
// PAGE TITLE
// ==========================================

$pageTitle =
    'Culinary Resources | FoodFusion';
// ==========================================
// HEADER
// ==========================================

include 'includes/header.php';
include 'includes/navbar.php';

?>


<main class="culinary-page">


    <!-- =====================================
         HERO
    ====================================== -->


    <!-- =====================================
     MODERN CULINARY HERO
====================================== -->

    <section class="culinary-hero">

        <div class="culinary-container">

            <div class="culinary-hero-content">

                <span class="culinary-hero-eyebrow">
                    FOODFUSION CULINARY HUB
                </span>

                <h1>
                    Learn to Cook.
                    <span>Create Something Amazing.</span>
                </h1>

                <p>
                    Discover downloadable recipe cards,
                    professional cooking tutorials,
                    instructional videos and practical
                    kitchen skills to improve your
                    everyday cooking.
                </p>

                <div class="culinary-hero-stats">

                    <div>
                        <strong>
                            <?php echo count($recipe_cards); ?>
                        </strong>
                        <span>Recipe Cards</span>
                    </div>

                    <div>
                        <strong>
                            <?php echo count($cooking_tutorials); ?>
                        </strong>
                        <span>Cooking Tutorials</span>
                    </div>

                    <div>
                        <strong>
                            <?php echo count($instructional_videos); ?>
                        </strong>
                        <span>Instructional Videos</span>
                    </div>

                </div>

                <a href="#culinaryLibraryGrid"
                    class="culinary-hero-explore">
                    Explore Learning Resources
                    <span aria-hidden="true">↗</span>
                </a>

            </div>

        </div>

    </section>



    <!-- =====================================
     MODERN CULINARY RESOURCE EXPLORER
====================================== -->

    <section class="culinary-library-tools" id="culinaryExplorer">

        <div class="culinary-container">

            <div class="culinary-explorer-heading">

                <div>
                    <span class="culinary-explorer-label">
                        EXPLORE & LEARN
                    </span>

                    <h2>Explore Culinary Resources</h2>

                    <p>
                        Find recipe cards, cooking tutorials
                        and practical kitchen knowledge.
                    </p>
                </div>

                <div class="culinary-explorer-count">
                    <strong id="culinaryResultCount">
                        <?php echo (int) $total_resources; ?>
                    </strong>
                    <span>Resources Found</span>
                </div>

            </div>

            <div class="culinary-modern-filters">

                <!-- LIVE SEARCH -->

                <div class="culinary-modern-search">

                    <label for="culinarySearch">
                        Search Resources
                    </label>

                    <input
                        type="search"
                        id="culinarySearch"
                        placeholder="Search recipes, tutorials, chefs..."
                        autocomplete="off">

                </div>

                <!-- RESOURCE TYPE -->

                <div class="culinary-modern-types">

                    <span class="culinary-modern-filter-label">
                        Resource Type
                    </span>

                    <div class="culinary-type-filters"
                        id="culinaryTypeFilters">

                        <button type="button"
                            class="culinary-filter-chip active"
                            data-type="all">
                            All Resources
                        </button>

                        <button type="button"
                            class="culinary-filter-chip"
                            data-type="recipe_card">
                            Recipe Cards
                        </button>

                        <button type="button"
                            class="culinary-filter-chip"
                            data-type="cooking_tutorial">
                            Cooking Tutorials
                        </button>

                        <button type="button"
                            class="culinary-filter-chip"
                            data-type="instructional_video">
                            Instructional Videos
                        </button>

                        <button type="button"
                            class="culinary-filter-chip"
                            data-type="cooking_technique">
                            Techniques
                        </button>

                        <button type="button"
                            class="culinary-filter-chip"
                            data-type="kitchen_hack">
                            Kitchen Hacks
                        </button>

                    </div>

                </div>

                <!-- DROPDOWN FILTERS -->

                <div class="culinary-select-grid">

                    <div class="culinary-select-field">
                        <label for="culinarySkill">Skill Level</label>

                        <select id="culinarySkill">
                            <option value="all">All Levels</option>
                            <option value="Beginner">Beginner</option>
                            <option value="Intermediate">Intermediate</option>
                            <option value="Advanced">Advanced</option>
                            <option value="Professional">Professional</option>
                        </select>
                    </div>

                    <div class="culinary-select-field">
                        <label for="culinaryCuisine">Cuisine</label>

                        <select id="culinaryCuisine">
                            <option value="all">All Cuisines</option>

                            <?php foreach ($culinary_cuisines as $cuisine): ?>
                                <option value="<?php echo culinaryEscape($cuisine); ?>">
                                    <?php echo culinaryEscape($cuisine); ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="culinary-select-field">
                        <label for="culinarySource">Resource Quality</label>

                        <select id="culinarySource">
                            <option value="all">All Resources</option>
                            <option value="verified">Professional Sources</option>
                            <option value="featured">Featured Resources</option>
                        </select>
                    </div>

                    <div class="culinary-select-field">
                        <label for="culinarySort">Sort By</label>

                        <select id="culinarySort">
                            <option value="featured">Recommended First</option>
                            <option value="newest">Newest First</option>
                            <option value="az">Title A–Z</option>
                        </select>
                    </div>

                </div>

                <div class="culinary-modern-filter-footer">

                    <span>
                        Showing
                        <strong id="culinaryShowingCount">
                            <?php echo (int) $total_resources; ?>
                        </strong>
                        of <?php echo (int) $total_resources; ?>
                        resources
                    </span>

                    <button type="button"
                        id="culinaryResetFilters"
                        class="culinary-modern-reset">
                        Reset Filters
                    </button>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================
         CURATED CULINARY LIBRARY
    ====================================== -->

    <section class="culinary-library-section">

        <div class="culinary-container">

            <div class="culinary-library-heading">

                <div>

                    <span>
                        CURATED COOKING KNOWLEDGE
                    </span>

                    <h2>
                        Culinary Resource Library
                    </h2>

                    <p>
                        Explore curated recipe cards, professional
                        cooking demonstrations, trusted techniques
                        and practical kitchen guidance.
                    </p>

                </div>

                <div class="culinary-library-note">

                    <span>✓</span>

                    <div>

                        <strong>
                            Trusted Resources
                        </strong>

                        <small>
                            Professional Source badges appear only
                            on source-checked resources.
                        </small>

                    </div>

                </div>

            </div>


            <?php if ($culinary_error !== ''): ?>

                <div class="culinary-library-error">

                    <span>⚠️</span>

                    <p>
                        <?php
                        echo culinaryEscape(
                            $culinary_error
                        );
                        ?>
                    </p>

                </div>

            <?php endif; ?>


            <?php if (!empty($culinary_resources)): ?>

                <div
                    class="culinary-library-grid"
                    id="culinaryLibraryGrid">

                    <?php foreach (
                        $culinary_resources
                        as $resource
                    ): ?>


                        <?php

                        // -----------------------------
                        // IMAGE
                        // -----------------------------

                        $card_image =
                            trim(
                                (string) (
                                    $resource['image_path']
                                    ?? ''
                                )
                            );


                        if (
                            $card_image === '' &&
                            !empty($resource['recipe_image'])
                        ) {

                            $card_image =
                                $resource['recipe_image'];
                        }


                        $card_image =
                            culinaryPath(
                                $card_image
                            );


                        // -----------------------------
                        // DISPLAY DATA
                        // -----------------------------

                        $resource_type =
                            $resource['resource_type']
                            ?? '';


                        $type_label =
                            culinaryTypeLabel(
                                $resource_type
                            );


                        $skill_level =
                            trim(
                                (string) (
                                    $resource['skill_level']
                                    ?? ''
                                )
                            );


                        $cuisine =
                            trim(
                                (string) (
                                    $resource['cuisine']
                                    ?? ''
                                )
                            );


                        $chef_name =
                            trim(
                                (string) (
                                    $resource['chef_name']
                                    ?? ''
                                )
                            );


                        $chef_title =
                            trim(
                                (string) (
                                    $resource['chef_title']
                                    ?? ''
                                )
                            );


                        $source_name =
                            trim(
                                (string) (
                                    $resource['source_name']
                                    ?? ''
                                )
                            );


                        if ($source_name === '') {

                            $source_name =
                                'FoodFusion Culinary Library';
                        }


                        $duration =
                            (int) (
                                $resource['duration_minutes']
                                ?? 0
                            );


                        $is_verified =
                            (int) (
                                $resource['is_verified']
                                ?? 0
                            );


                        $is_featured =
                            (int) (
                                $resource['is_featured']
                                ?? 0
                            );


                        // -----------------------------
                        // ICON
                        // -----------------------------

                        $resource_icon = '📚';


                        switch ($resource_type) {

                            case 'recipe_card':

                                $resource_icon = '🍽️';

                                break;


                            case 'cooking_tutorial':

                                $resource_icon = '🎬';

                                break;


                            case 'instructional_video':

                                $resource_icon = '🎥';

                                break;


                            case 'cooking_technique':

                                $resource_icon = '🔪';

                                break;


                            case 'kitchen_hack':

                                $resource_icon = '💡';

                                break;
                        }


                        // -----------------------------
                        // SAFE LINKS
                        // -----------------------------

                        $video_url =
                            culinaryExternalUrl(
                                $resource['video_url']
                                    ?? ''
                            );
                        $youtube_id =
                            culinaryYoutubeId(
                                $video_url
                            );


                        $youtube_thumbnail = '';

                        $youtube_embed = '';


                        if ($youtube_id !== '') {

                            $youtube_thumbnail =
                                'https://img.youtube.com/vi/'
                                . $youtube_id
                                . '/hqdefault.jpg';


                            $youtube_embed =
                                'https://www.youtube.com/embed/'
                                . $youtube_id;
                        }

                        $source_url =
                            culinaryExternalUrl(
                                $resource['source_url']
                                    ?? ''
                            );


                        $file_url =
                            culinaryPath(
                                $resource['file_path']
                                    ?? ''
                            );

                        ?>


                        <article
                            class="culinary-library-card <?php
                                                            echo $youtube_thumbnail !== ''
                                                                ? 'culinary-video-resource-card'
                                                                : '';
                                                            ?>"
                            data-resource-type="<?php
                                                echo culinaryEscape(
                                                    $resource_type
                                                );
                                                ?>"
                            data-skill="<?php
                                        echo culinaryEscape(
                                            $skill_level
                                        );
                                        ?>"
                            data-cuisine="<?php
                                            echo culinaryEscape(
                                                $cuisine
                                            );
                                            ?>"
                            data-verified="<?php
                                            echo $is_verified;
                                            ?>"
                            data-featured="<?php
                                            echo $is_featured;
                                            ?>"
                            data-created="<?php
                                            echo culinaryEscape(
                                                $resource['created_at']
                                                    ?? ''
                                            );
                                            ?>"
                            data-title="<?php
                                        echo culinaryEscape(
                                            strtolower(
                                                $resource['title']
                                            )
                                        );
                                        ?>">

                            <!-- IMAGE -->

                            <div class="culinary-library-image">

                                <?php if ($youtube_thumbnail !== ''): ?>

                                    <img
                                        src="<?php echo culinaryEscape($youtube_thumbnail); ?>"
                                        alt="<?php echo culinaryEscape($resource['title']); ?>">


                                    <button
                                        type="button"
                                        class="culinary-video-play"
                                        data-video="<?php echo culinaryEscape($youtube_embed); ?>"
                                        data-title="<?php echo culinaryEscape($resource['title']); ?>"
                                        aria-label="Play <?php echo culinaryEscape($resource['title']); ?>">

                                        ▶

                                    </button>





                                <?php elseif ($card_image !== ''): ?>

                                    <img
                                        src="<?php echo culinaryEscape($card_image); ?>"
                                        alt="<?php echo culinaryEscape($resource['title']); ?>">


                                <?php else: ?>

                                    <div class="culinary-library-placeholder">

                                        <span>
                                            <?php echo $resource_icon; ?>
                                        </span>

                                    </div>

                                <?php endif; ?>


                                <!-- TYPE / FEATURED BADGES -->

                                <div class="culinary-card-badges">

                                    <span class="culinary-card-type">
                                        <?php echo culinaryEscape($type_label); ?>
                                    </span>


                                    <?php if ($is_featured === 1): ?>

                                        <span class="culinary-featured-badge">
                                            ★ Featured
                                        </span>

                                    <?php endif; ?>

                                </div>


                                <?php if ($is_verified === 1): ?>

                                    <span class="culinary-verified-badge">
                                        ✓ Professional Source
                                    </span>

                                <?php endif; ?>

                            </div>

                            <!-- BODY -->

                            <div class="culinary-library-body">



                                <!-- COMPACT BADGES -->

                                <div class="culinary-inline-badges">

                                    <?php if ($cuisine !== ''): ?>
                                        <span class="culinary-inline-cuisine">
                                            🍴 <?php echo culinaryEscape($cuisine); ?>
                                        </span>
                                    <?php endif; ?>

                                    <span class="culinary-inline-type">
                                        <?php echo culinaryEscape($type_label); ?>
                                    </span>

                                </div>




                                <!-- TITLE / DESCRIPTION -->

                                <div class="culinary-card-main-info">

                                    

                                    <h3>
                                        <?php echo culinaryEscape($resource['title']); ?>
                                    </h3>

                                    <p class="culinary-library-description">
                                        <?php
                                        echo culinaryEscape(
                                            mb_strimwidth(
                                                (string)($resource['description'] ?? ''),
                                                0,
                                                125,
                                                '...'
                                            )
                                        );
                                        ?>
                                    </p>

                                </div>



                                <!-- CHEF / AUTHOR -->

                                <?php if (
                                    $chef_name !== ''
                                ): ?>

                                    <div class="culinary-chef-info">

                                        <div
                                            class="culinary-chef-avatar">

                                            <?php
                                            echo culinaryEscape(
                                                strtoupper(
                                                    substr(
                                                        $chef_name,
                                                        0,
                                                        1
                                                    )
                                                )
                                            );
                                            ?>

                                        </div>


                                        <div>

                                            <strong>
                                                <?php
                                                echo culinaryEscape(
                                                    $chef_name
                                                );
                                                ?>
                                            </strong>


                                            <?php if (
                                                $chef_title !== ''
                                            ): ?>

                                                <span>
                                                    <?php
                                                    echo culinaryEscape(
                                                        $chef_title
                                                    );
                                                    ?>
                                                </span>

                                            <?php endif; ?>

                                        </div>

                                    </div>

                                <?php endif; ?>


                                <!-- SOURCE -->

                                <div class="culinary-resource-source">

                                    <div class="culinary-source-icon">
                                        ✓
                                    </div>

                                    <div>

                                        <span>
                                            RESOURCE SOURCE
                                        </span>

                                        <strong>
                                            <?php
                                            echo culinaryEscape(
                                                $source_name
                                            );
                                            ?>
                                        </strong>

                                    </div>

                                </div>


                                <!-- ACTIONS -->

                                <div class="culinary-library-actions">


                                    <?php if (
                                        $file_url !== ''
                                    ): ?>

                                        <a
                                            href="<?php
                                                    echo culinaryEscape(
                                                        $file_url
                                                    );
                                                    ?>"
                                            class="culinary-library-primary"
                                            download>

                                            Download Guide
                                            <span>↓</span>

                                        </a>

                                    <?php endif; ?>


                                    <?php if (
                                        $youtube_embed !== ''
                                    ): ?>

                                        <button
                                            type="button"
                                            class="culinary-library-primary culinary-watch-modal"
                                            data-video="<?php
                                                        echo culinaryEscape(
                                                            $youtube_embed
                                                        );
                                                        ?>"
                                            data-title="<?php
                                                        echo culinaryEscape(
                                                            $resource['title']
                                                        );
                                                        ?>">

                                            Watch Video
                                            <span>▶</span>

                                        </button>


                                    <?php elseif (
                                        $video_url !== ''
                                    ): ?>

                                        <a
                                            href="<?php
                                                    echo culinaryEscape(
                                                        $video_url
                                                    );
                                                    ?>"
                                            class="culinary-library-primary"
                                            target="_blank"
                                            rel="noopener noreferrer">

                                            Watch Resource
                                            <span>↗</span>

                                        </a>

                                    <?php endif; ?>


                                    <?php if (
                                        !empty($resource['related_recipe_id'])
                                    ): ?>

                                        <a
                                            href="recipe_details.php?id=<?php
                                                                        echo (int)
                                                                        $resource['related_recipe_id'];
                                                                        ?>"
                                            class="culinary-library-secondary">

                                            Reference Recipe

                                        </a>

                                    <?php endif; ?>


                                    <?php if (
                                        $source_url !== ''
                                    ): ?>

                                        <a
                                            href="<?php
                                                    echo culinaryEscape(
                                                        $source_url
                                                    );
                                                    ?>"
                                            class="culinary-source-link"
                                            target="_blank"
                                            rel="noopener noreferrer">

                                            View Source ↗

                                        </a>

                                    <?php endif; ?>


                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>


                <!-- NO FILTER RESULTS -->

                <div
                    class="culinary-no-results"
                    id="culinaryNoResults"
                    hidden>

                    <span>
                        🔎
                    </span>

                    <h3>
                        No resources found
                    </h3>

                    <p>
                        Try another search term or
                        choose different filters.
                    </p>



                </div>


            <?php else: ?>

                <div class="culinary-no-results">

                    <span>
                        📚
                    </span>

                    <h3>
                        Culinary resources are coming soon.
                    </h3>

                    <p>
                        Curated cooking guides and professional
                        learning materials will appear here.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </section>
    <!-- =====================================
     CULINARY VIDEO MODAL
====================================== -->

    <div
        class="culinary-video-modal"
        id="culinaryVideoModal"
        aria-hidden="true">

        <div class="culinary-video-modal-backdrop"></div>


        <div class="culinary-video-modal-box">

            <div class="culinary-video-modal-head">

                <div>

                    <span>
                        FOODFUSION VIDEO
                    </span>

                    <h3 id="culinaryVideoTitle">
                        Cooking Resource
                    </h3>

                </div>


                <button
                    type="button"
                    id="culinaryVideoClose"
                    aria-label="Close video">

                    ×

                </button>

            </div>


            <div class="culinary-video-modal-player">

                <iframe
                    id="culinaryVideoFrame"
                    src=""
                    title="Culinary resource video"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen>
                </iframe>

            </div>

        </div>

    </div>

</main>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const grid =
            document.getElementById('culinaryLibraryGrid');

        if (!grid) {
            return;
        }


        const cards =
            Array.from(
                grid.querySelectorAll(
                    '.culinary-library-card'
                )
            );


        const searchInput =
            document.getElementById(
                'culinarySearch'
            );


        const typeButtons =
            document.querySelectorAll(
                '.culinary-filter-chip'
            );


        const skillSelect =
            document.getElementById(
                'culinarySkill'
            );


        const cuisineSelect =
            document.getElementById(
                'culinaryCuisine'
            );


        const qualitySelect =
            document.getElementById(
                'culinarySource'
            );


        const sortSelect =
            document.getElementById(
                'culinarySort'
            );


        const showingCount =
            document.getElementById(
                'culinaryShowingCount'
            );


        const resultCount =
            document.getElementById(
                'culinaryResultCount'
            );


        const noResults =
            document.getElementById(
                'culinaryNoResults'
            );


        let currentType = 'all';



        /* ===============================
           FILTER
        =============================== */
        function scrollToResults() {

            const resultsSection =
                document.getElementById(
                    'culinaryLibraryGrid'
                );

            if (!resultsSection) {
                return;
            }

            const top =
                resultsSection
                .getBoundingClientRect()
                .top +
                window.pageYOffset -
                120;

            window.scrollTo({
                top: top,
                behavior: 'smooth'
            });
        }

        function applyFilters() {

            const search =
                searchInput ?
                searchInput.value
                .trim()
                .toLowerCase() :
                '';


            const skill =
                skillSelect ?
                skillSelect.value :
                'all';


            const cuisine =
                cuisineSelect ?
                cuisineSelect.value :
                'all';


            const quality =
                qualitySelect ?
                qualitySelect.value :
                'all';


            let visible = 0;


            cards.forEach(function(card) {

                const cardText =
                    card.textContent
                    .toLowerCase();


                const type =
                    card.dataset.resourceType ||
                    '';


                const cardSkill =
                    card.dataset.skill ||
                    '';


                const cardCuisine =
                    card.dataset.cuisine ||
                    '';


                const verified =
                    card.dataset.verified ===
                    '1';


                const featured =
                    card.dataset.featured ===
                    '1';



                const searchMatch =
                    search === '' ||
                    cardText.includes(search);


                const typeMatch =
                    currentType === 'all' ||
                    type === currentType;


                const skillMatch =
                    skill === 'all' ||
                    cardSkill === skill;


                const cuisineMatch =
                    cuisine === 'all' ||
                    cardCuisine === cuisine;


                let qualityMatch = true;


                if (quality === 'verified') {

                    qualityMatch =
                        verified;

                }


                if (quality === 'featured') {

                    qualityMatch =
                        featured;

                }


                const show =
                    searchMatch &&
                    typeMatch &&
                    skillMatch &&
                    cuisineMatch &&
                    qualityMatch;




                if (show) {

                    card.style.display =
                        'flex';

                    visible++;

                } else {

                    card.style.display =
                        'none';

                }

            });


            if (showingCount) {

                showingCount.textContent =
                    visible;

            }


            if (resultCount) {

                resultCount.textContent =
                    visible;

            }


            if (noResults) {

                noResults.hidden =
                    visible !== 0;

            }

        }



        /* ===============================
           TYPE BUTTONS
        =============================== */

        typeButtons.forEach(
            function(button) {

                button.addEventListener(
                    'click',
                    function() {

                        currentType =
                            button.dataset.type ||
                            'all';


                        typeButtons.forEach(
                            function(item) {

                                item.classList
                                    .remove('active');

                            }
                        );


                        button.classList
                            .add('active');



                        applyFilters();

                    }
                );

            }
        );



        /* ===============================
           SEARCH
        =============================== */

        if (searchInput) {

            searchInput.addEventListener(
                'input',
                applyFilters
            );

        }



        /* ===============================
           SELECT FILTERS
        =============================== */

        if (skillSelect) {

            skillSelect.addEventListener(
                'change',
                function() {

                    applyFilters();

                    scrollToResults();

                }
            );

        }


        if (cuisineSelect) {

            cuisineSelect.addEventListener(
                'change',
                function() {

                    applyFilters();

                    scrollToResults();

                }
            );

        }


        if (qualitySelect) {

            qualitySelect.addEventListener(
                'change',
                function() {

                    applyFilters();

                    scrollToResults();

                }
            );

        }



        /* ===============================
           SORT
        =============================== */

        if (sortSelect) {

            sortSelect.addEventListener(
                'change',
                function() {

                    const value =
                        sortSelect.value;


                    const sorted = [...cards];


                    sorted.sort(
                        function(a, b) {

                            /* A - Z */

                            if (value === 'az') {

                                return (
                                    a.dataset.title ||
                                    ''
                                ).localeCompare(
                                    b.dataset.title ||
                                    ''
                                );

                            }


                            /* Newest */

                            if (
                                value === 'newest'
                            ) {

                                return (
                                    new Date(
                                        b.dataset.created ||
                                        0
                                    ) -
                                    new Date(
                                        a.dataset.created ||
                                        0
                                    )
                                );

                            }


                            /* Featured */

                            const aFeatured =
                                Number(
                                    a.dataset.featured ||
                                    0
                                );


                            const bFeatured =
                                Number(
                                    b.dataset.featured ||
                                    0
                                );


                            return (
                                bFeatured -
                                aFeatured
                            );

                        }
                    );


                    sorted.forEach(
                        function(card) {

                            grid.appendChild(
                                card
                            );

                        }
                    );


                    applyFilters();
                    scrollToResults();
                }
            );

        }


        // ======================================
        // RESET ALL FILTERS
        // ======================================

        const resetButton =
            document.getElementById('culinaryResetFilters');

        if (resetButton) {
            resetButton.addEventListener('click', function() {

                if (searchInput) searchInput.value = '';
                if (skillSelect) skillSelect.value = 'all';
                if (cuisineSelect) cuisineSelect.value = 'all';
                if (qualitySelect) qualitySelect.value = 'all';
                if (sortSelect) sortSelect.value = 'featured';

                currentType = 'all';

                typeButtons.forEach(function(button) {
                    button.classList.toggle(
                        'active',
                        button.dataset.type === 'all'
                    );
                });

                // Restore original recommended ordering
                const originalCards = [...cards];

                originalCards.forEach(function(card) {
                    grid.appendChild(card);
                });

                applyFilters();
            });
        }


        /* ===============================
           FIRST LOAD
        =============================== */

        applyFilters();

    });
</script>
<script>
    document.addEventListener(
        'DOMContentLoaded',
        function() {

            const modal =
                document.getElementById(
                    'culinaryVideoModal'
                );

            const frame =
                document.getElementById(
                    'culinaryVideoFrame'
                );

            const title =
                document.getElementById(
                    'culinaryVideoTitle'
                );

            const closeButton =
                document.getElementById(
                    'culinaryVideoClose'
                );

            const backdrop =
                modal ?
                modal.querySelector(
                    '.culinary-video-modal-backdrop'
                ) :
                null;

            const playButtons =
                document.querySelectorAll(
                    '.culinary-video-play, .culinary-watch-modal'
                );


            if (
                !modal ||
                !frame ||
                !closeButton
            ) {
                return;
            }


            function closeVideo() {

                modal.classList.remove(
                    'show'
                );

                modal.setAttribute(
                    'aria-hidden',
                    'true'
                );

                frame.src = '';

                document.body.style
                    .overflow = '';

            }


            playButtons.forEach(
                function(button) {

                    button.addEventListener(
                        'click',
                        function() {

                            const video =
                                button.dataset.video;

                            if (!video) {
                                return;
                            }


                            if (title) {

                                title.textContent =
                                    button.dataset.title ||
                                    'Cooking Resource';
                            }


                            frame.src =
                                video +
                                '?autoplay=1';


                            modal.classList.add(
                                'show'
                            );


                            modal.setAttribute(
                                'aria-hidden',
                                'false'
                            );


                            document.body.style
                                .overflow =
                                'hidden';

                        }
                    );

                }
            );


            closeButton.addEventListener(
                'click',
                closeVideo
            );


            if (backdrop) {

                backdrop.addEventListener(
                    'click',
                    closeVideo
                );

            }


            document.addEventListener(
                'keydown',
                function(event) {

                    if (
                        event.key === 'Escape'
                    ) {

                        closeVideo();

                    }

                }
            );

        }
    );
</script>
<?php
include 'includes/footer.php';
?>