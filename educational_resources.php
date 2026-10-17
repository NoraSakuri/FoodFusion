<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// ==========================================
// HELPER FUNCTIONS
// ==========================================

function eduEscape($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function eduPath($path)
{
    $path = trim((string) ($path ?? ''));

    if ($path === '') {
        return '';
    }

    // Only allow local resource paths.
    if (
        str_contains($path, '..') ||
        str_contains($path, '\\') ||
        str_starts_with($path, '//')
    ) {
        return '';
    }

    if (preg_match('#^https?://#i', $path)) {
        return '';
    }

    return '/' . ltrim($path, '/');
}

function eduYoutubeEmbed($url)
{
    $parts = parse_url(trim((string) $url));

    if (!$parts || !isset($parts['host'])) {
        return '';
    }

    $host = strtolower($parts['host']);
    $path = $parts['path'] ?? '';
    $id = '';

    if (
        $host === 'youtu.be' ||
        $host === 'www.youtu.be'
    ) {
        $id = trim($path, '/');
    } elseif (
        in_array(
            $host,
            ['youtube.com', 'www.youtube.com', 'm.youtube.com'],
            true
        )
    ) {
        if (str_starts_with($path, '/embed/')) {
            $id = substr($path, 7);
        } elseif (str_starts_with($path, '/shorts/')) {
            $id = substr($path, 8);
        } else {
            parse_str($parts['query'] ?? '', $query);
            $id = $query['v'] ?? '';
        }
    }

    if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
        return '';
    }

    return 'https://www.youtube.com/embed/' . $id;
}

// ==========================================
// FILTER INPUTS
// ==========================================

$allowedTypes = [
    'all',
    'downloadable_resource',
    'infographic',
    'video'
];

$allowedSorts = [
    'newest',
    'oldest',
    'az',
    'za'
];

$search = trim((string) ($_GET['search'] ?? ''));
$type = (string) ($_GET['type'] ?? 'all');
$topic = trim((string) ($_GET['topic'] ?? 'all'));
$sort = (string) ($_GET['sort'] ?? 'newest');

$search = mb_substr($search, 0, 100);

if (!in_array($type, $allowedTypes, true)) {
    $type = 'all';
}

if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'newest';
}

// ==========================================
// LOAD PUBLISHED TOPICS
// ==========================================

$topics = [];

$topicSql = "
    SELECT DISTINCT topic
    FROM educational_resources
    WHERE status = 'published'
      AND topic IS NOT NULL
      AND topic <> ''
    ORDER BY topic ASC
";

$topicResult = mysqli_query($conn, $topicSql);

if ($topicResult) {
    while ($row = mysqli_fetch_assoc($topicResult)) {
        $topics[] = $row['topic'];
    }

    mysqli_free_result($topicResult);
}

if ($topic !== 'all' && !in_array($topic, $topics, true)) {
    $topic = 'all';
}


// ==========================================
// LOAD ALL PUBLISHED RESOURCES
// JavaScript handles live filtering
// ==========================================

$sql = "
    SELECT
        educational_resource_id,
        resource_type,
        topic,
        title,
        description,
        file_path,
        video_url,
        image_path,
        created_at
    FROM educational_resources
    WHERE status = 'published'
    ORDER BY created_at DESC,
             educational_resource_id DESC
";

$result = mysqli_query($conn, $sql);

$resources = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $resources[] = $row;
    }

    mysqli_free_result($result);
}


// ==========================================
// TOTAL COUNTS
// ==========================================

$stats = [
    'downloadable_resource' => 0,
    'infographic' => 0,
    'video' => 0
];

$statsSql = "
    SELECT resource_type, COUNT(*) AS total
    FROM educational_resources
    WHERE status = 'published'
    GROUP BY resource_type
";

$statsResult = mysqli_query($conn, $statsSql);

if ($statsResult) {
    while ($row = mysqli_fetch_assoc($statsResult)) {
        if (array_key_exists($row['resource_type'], $stats)) {
            $stats[$row['resource_type']] = (int) $row['total'];
        }
    }

    mysqli_free_result($statsResult);
}

$totalResources = array_sum($stats);
$showingCount = count($resources);

// ==========================================
// HEADER
// ==========================================

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';

?>

<link rel="stylesheet"
    href="/assets/css/style.css">

<main class="edu-hub">

    <!-- ======================================
         HERO
    ======================================= -->

    <section class="edu-hero">

        <div class="edu-container">

            <div class="edu-hero-content">

                <span class="edu-eyebrow">
                    FOODFUSION LEARNING HUB
                </span>

                <h1>
                    Discover a Smarter,
                    <span>Greener Kitchen.</span>
                </h1>

                <p>
                    Explore renewable energy, sustainable
                    cooking and food waste reduction through
                    practical learning materials.
                </p>

                <div class="edu-hero-stats">

                    <div>
                        <strong>
                            <?php echo $stats['downloadable_resource']; ?>
                        </strong>
                        <span>PDF Guides</span>
                    </div>

                    <div>
                        <strong>
                            <?php echo $stats['infographic']; ?>
                        </strong>
                        <span>Infographics</span>
                    </div>

                    <div>
                        <strong>
                            <?php echo $stats['video']; ?>
                        </strong>
                        <span>Videos</span>
                    </div>

                </div>

            </div>

        </div>

    </section>

    <!-- ======================================
         RESOURCE EXPLORER
    ======================================= -->

    <section class="edu-explorer" id="eduExplorer">

        <div class="edu-container">

            <div class="edu-section-intro">

                <div>
                    <span class="edu-section-label">
                        EXPLORE & LEARN
                    </span>

                    <h2>Learning Resources</h2>

                    <p>
                        Search, discover and explore useful
                        learning content at your own pace.
                    </p>
                </div>

                <span class="edu-results-badge"
                    id="eduResultCount">
                    <?php echo $showingCount; ?>
                    Resources Found
                </span>

            </div>

            <!-- SEARCH AND FILTERS -->

            <form
                id="eduFilterForm"
                class="edu-filter-panel"
                action="/educational_resources.php"
                method="GET">

                <div class="edu-search-box">

                    <label for="eduSearch">
                        Search Resources
                    </label>

                    <input
                        type="search"
                        id="eduSearch"
                        name="search"
                        value="<?php echo eduEscape($search); ?>"
                        placeholder="Search topics, guides, videos...">

                </div>

                <div class="edu-filter-row">

                    <div class="edu-filter-field">

                        <label for="eduType">
                            Resource Type
                        </label>

                        <select id="eduType" name="type">

                            <option value="all"
                                <?php echo $type === 'all' ? 'selected' : ''; ?>>
                                All Resources
                            </option>

                            <option value="downloadable_resource"
                                <?php echo $type === 'downloadable_resource' ? 'selected' : ''; ?>>
                                PDF Guides
                            </option>

                            <option value="infographic"
                                <?php echo $type === 'infographic' ? 'selected' : ''; ?>>
                                Infographics
                            </option>

                            <option value="video"
                                <?php echo $type === 'video' ? 'selected' : ''; ?>>
                                Videos
                            </option>

                        </select>

                    </div>

                    <div class="edu-filter-field">

                        <label for="eduTopic">
                            Topic
                        </label>

                        <select id="eduTopic" name="topic">

                            <option value="all">
                                All Topics
                            </option>

                            <?php foreach ($topics as $topicOption): ?>

                                <option
                                    value="<?php echo eduEscape($topicOption); ?>"
                                    <?php echo $topic === $topicOption ? 'selected' : ''; ?>>

                                    <?php echo eduEscape($topicOption); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="edu-filter-field">

                        <label for="eduSort">
                            Sort By
                        </label>

                        <select id="eduSort" name="sort">

                            <option value="newest"
                                <?php echo $sort === 'newest' ? 'selected' : ''; ?>>
                                Newest First
                            </option>

                            <option value="oldest"
                                <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>
                                Oldest First
                            </option>

                            <option value="az"
                                <?php echo $sort === 'az' ? 'selected' : ''; ?>>
                                Title A–Z
                            </option>

                            <option value="za"
                                <?php echo $sort === 'za' ? 'selected' : ''; ?>>
                                Title Z–A
                            </option>

                        </select>

                    </div>

                </div>


                <div class="edu-filter-actions">
                    <span class="edu-filter-hint">
                        Results update automatically
                    </span>

                    <a href="/educational_resources.php"
                        class="edu-reset-btn">
                        Reset Filters
                    </a>
                </div>


            </form>

            <!-- ==================================
                 RESOURCE CARDS
            =================================== -->

            <div class="edu-resource-grid" id="eduResourceGrid">

                <?php foreach ($resources as $resource): ?>

                    <?php

                    $resourceType = $resource['resource_type'];

                    $image = eduPath($resource['image_path']);

                    $file = eduPath($resource['file_path']);

                    $videoUrl = trim(
                        (string) ($resource['video_url'] ?? '')
                    );

                    $embed = eduYoutubeEmbed($videoUrl);

                    $videoThumbnail = '';

                    if ($resourceType === 'video' && $embed !== '') {
                        $videoId = basename(
                            parse_url($embed, PHP_URL_PATH)
                        );

                        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId)) {
                            $videoThumbnail =
                                'https://img.youtube.com/vi/' .
                                $videoId .
                                '/hqdefault.jpg';
                        }
                    }


                    $typeLabel = match ($resourceType) {
                        'downloadable_resource' => 'PDF Guide',
                        'infographic' => 'Infographic',
                        'video' => 'Video Lesson',
                        default => 'Learning Resource'
                    };

                    $typeIcon = match ($resourceType) {
                        'downloadable_resource' => '📄',
                        'infographic' => '📊',
                        'video' => '▶',
                        default => '📘'
                    };

                    ?>

                    <article
                        class="edu-resource-card"
                        data-title="<?php echo eduEscape($resource['title']); ?>"
                        data-description="<?php echo eduEscape($resource['description']); ?>"
                        data-topic="<?php echo eduEscape($resource['topic']); ?>"
                        data-type="<?php echo eduEscape($resourceType); ?>"
                        data-created="<?php echo eduEscape($resource['created_at']); ?>">


                        <div class="edu-card-media
    <?php echo $resourceType === 'video'
                        ? 'edu-video-media'
                        : ''; ?>">

                            <?php if ($image !== ''): ?>

                                <img
                                    src="<?php echo eduEscape($image); ?>"
                                    alt="<?php echo eduEscape($resource['title']); ?>"
                                    loading="lazy">

                            <?php elseif ($videoThumbnail !== ''): ?>

                                <img
                                    src="<?php echo eduEscape($videoThumbnail); ?>"
                                    alt="<?php echo eduEscape($resource['title']); ?>"
                                    loading="lazy">

                            <?php elseif ($resourceType === 'downloadable_resource'): ?>

                                <div class="edu-pdf-cover">
                                    <span class="edu-cover-label">
                                        FOODFUSION • LEARNING SERIES
                                    </span>

                                    <div class="edu-cover-icon">📖</div>

                                    <strong>
                                        <?php echo eduEscape($resource['title']); ?>
                                    </strong>

                                    <span class="edu-cover-bottom">
                                        SUSTAINABLE COOKING GUIDE
                                    </span>
                                </div>

                            <?php else: ?>

                                <div class="edu-card-placeholder">
                                    📊
                                </div>

                            <?php endif; ?>

                            <?php if ($resourceType === 'video' && $embed !== ''): ?>
                                <span class="edu-media-play" aria-hidden="true">
                                    ▶
                                </span>
                            <?php endif; ?>

                            <span class="edu-card-type">
                                <?php echo $typeIcon; ?>
                                <?php echo eduEscape($typeLabel); ?>
                            </span>

                        </div>


                        <div class="edu-card-content">

                            <span class="edu-card-topic">
                                <?php echo eduEscape($resource['topic']); ?>
                            </span>

                            <h3>
                                <?php echo eduEscape($resource['title']); ?>
                            </h3>

                            <p>
                                <?php echo eduEscape(
                                    $resource['description']
                                ); ?>
                            </p>

                            <div class="edu-card-footer">

                                <?php if (
                                    $resourceType === 'downloadable_resource' &&
                                    $file !== ''
                                ): ?>


                                    <a
                                        href="<?php
                                                echo eduEscape(
                                                    $file .
                                                        (str_contains($file, '?') ? '&' : '?') .
                                                        'mode=view'
                                                );
                                                ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="edu-card-primary">
                                        View PDF
                                    </a>


                                    <a
                                        href="<?php echo eduEscape($file); ?>"
                                        download
                                        class="edu-card-secondary">
                                        Download
                                    </a>

                                <?php elseif (
                                    $resourceType === 'infographic' &&
                                    $image !== ''
                                ): ?>

                                    <button
                                        type="button"
                                        class="edu-card-primary edu-preview-btn"
                                        data-preview-type="image"
                                        data-preview-src="<?php echo eduEscape($image); ?>"
                                        data-preview-title="<?php echo eduEscape($resource['title']); ?>">
                                        View Infographic
                                    </button>

                                    <?php if ($image !== ''): ?>
                                        <a
                                            href="<?php echo eduEscape($image); ?>"
                                            download
                                            class="edu-card-secondary">
                                            Download
                                        </a>
                                    <?php endif; ?>

                                <?php elseif (
                                    $resourceType === 'video' &&
                                    $embed !== ''
                                ): ?>

                                    <button
                                        type="button"
                                        class="edu-card-primary edu-preview-btn"
                                        data-preview-type="video"
                                        data-preview-src="<?php echo eduEscape($embed); ?>"
                                        data-preview-title="<?php echo eduEscape($resource['title']); ?>">
                                        Watch Video
                                    </button>

                                    <?php if (
                                        filter_var($videoUrl, FILTER_VALIDATE_URL)
                                    ): ?>

                                        <a
                                            href="<?php echo eduEscape($videoUrl); ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="edu-card-secondary">
                                            YouTube
                                        </a>

                                    <?php endif; ?>

                                <?php else: ?>

                                    <span class="edu-unavailable">
                                        Resource unavailable
                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <!-- ==================================
                 EMPTY STATE
            =================================== -->

            <div
                class="edu-empty-state"
                id="eduEmptyState"
                <?php echo $showingCount > 0 ? 'hidden' : ''; ?>>

                <span>🔎</span>

                <h3>No Resources Found</h3>

                <p>
                    Try another search term or
                    choose a different filter.
                </p>

                <a href="/educational_resources.php">
                    View All Resources
                </a>

            </div>

        </div>

    </section>

    <!-- ======================================
         LEARNING INFORMATION
    ======================================= -->

    <section class="edu-learning-banner">

        <div class="edu-container">

            <div class="edu-learning-content">

                <span class="edu-section-label">
                    LEARN FOR A GREENER FUTURE
                </span>

                <h2>
                    Small Changes Make a Big Difference.
                </h2>

                <p>
                    Discover practical ways to save energy,
                    reduce kitchen waste and make more
                    sustainable cooking choices.
                </p>

                <a href="#eduExplorer" class="edu-apply-btn">
                    Explore Resources
                </a>

            </div>

        </div>

    </section>

</main>

<!-- ======================================
     RESOURCE PREVIEW MODAL
======================================= -->

<div
    id="eduPreviewModal"
    class="edu-preview-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="eduPreviewTitle"
    hidden>

    <div class="edu-preview-content">

        <div class="edu-preview-header">

            <h2 id="eduPreviewTitle">
                Resource Preview
            </h2>

            <button
                type="button"
                id="eduPreviewClose"
                aria-label="Close preview">
                &times;
            </button>

        </div>

        <div id="eduPreviewBody"></div>

    </div>

</div>

<script src="/assets/js/educational_hub.js" defer></script>

<?php include __DIR__ . '/includes/footer.php'; ?>