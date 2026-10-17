<?php

session_start();

require_once '../includes/db.php';
require_once '../includes/admin_auth.php';
require_once '../includes/csrf.php';


$section =
    trim($_GET['section'] ?? '');

$resource_id =
    isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;


if (
    !in_array(
        $section,
        ['culinary', 'educational'],
        true
    ) ||
    $resource_id <= 0
) {

    header(
        "Location: resources.php"
    );

    exit;
}


// ==========================================
// LOAD RESOURCE
// ==========================================

if ($section === 'culinary') {

    $sql = "
        SELECT
            resource_id AS id,
            resource_type,
            title,
            description,
            file_path,
            video_url,
            image_path,
            status
        FROM culinary_resources
        WHERE resource_id = ?
        LIMIT 1
    ";

} else {

    $sql = "
        SELECT
            educational_resource_id AS id,
            resource_type,
            topic,
            title,
            description,
            file_path,
            video_url,
            image_path,
            status
        FROM educational_resources
        WHERE educational_resource_id = ?
        LIMIT 1
    ";
}


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


mysqli_stmt_bind_param(
    $stmt,
    "i",
    $resource_id
);


mysqli_stmt_execute($stmt);

$result =
    mysqli_stmt_get_result($stmt);

$resource =
    mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


if (!$resource) {

    header(
        "Location: resources.php"
        . "?section="
        . urlencode($section)
    );

    exit;
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Edit Resource | FoodFusion Admin
    </title>

    <link
        rel="stylesheet"
        href="../assets/css/admin.css">

</head>


<body class="admin-body">

<div class="admin-layout">


    <?php
    include
        __DIR__
        . '/includes/admin_sidebar.php';
    ?>


    <main class="admin-main">


        <header class="admin-header">

            <div>

                <span class="admin-page-label">
                    Administration
                </span>

                <h1>
                    Edit Resource
                </h1>

                <p>
                    Update FoodFusion resource information.
                </p>

            </div>

        </header>


        <?php if (
            isset($_GET['update']) &&
            $_GET['update'] === 'error'
        ): ?>

            <div class="admin-alert error">

                Unable to update resource.

            </div>

        <?php endif; ?>


        <?php if (
            isset($_GET['update']) &&
            $_GET['update'] === 'image_error'
        ): ?>

            <div class="admin-alert error">

                Please choose a valid image.

            </div>

        <?php endif; ?>


        <?php if (
            isset($_GET['update']) &&
            $_GET['update'] === 'file_error'
        ): ?>

            <div class="admin-alert error">

                Please choose a valid PDF file.

            </div>

        <?php endif; ?>


        <section class="admin-panel">


            <div class="admin-panel-heading">

                <div>

                    <span>
                        <?php
                        echo $section === 'culinary'
                            ? 'Culinary Resource'
                            : 'Educational Resource';
                        ?>
                    </span>

                    <h2>

                        <?php
                        echo htmlspecialchars(
                            $resource['title']
                        );
                        ?>

                    </h2>

                </div>


                <a
                    href="resources.php?section=<?php
                        echo urlencode($section);
                    ?>"
                    class="admin-reset-btn">

                    Back

                </a>

            </div>


            <form
                action="actions/update_resource.php"
                method="POST"
                enctype="multipart/form-data"
                class="admin-resource-form">


                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php
                        echo htmlspecialchars(
                            generate_csrf_token()
                        );
                    ?>">


                <input
                    type="hidden"
                    name="section"
                    value="<?php
                        echo htmlspecialchars(
                            $section
                        );
                    ?>">


                <input
                    type="hidden"
                    name="resource_id"
                    value="<?php
                        echo (int)
                            $resource['id'];
                    ?>">


                <!-- RESOURCE TYPE -->

                <div class="admin-form-group">

                    <label for="resource_type">
                        Resource Type *
                    </label>


                    <select
                        id="resource_type"
                        name="resource_type"
                        required>


                        <?php if (
                            $section === 'culinary'
                        ): ?>


                            <option
                                value="recipe_card"
                                <?php
                                echo $resource['resource_type']
                                    === 'recipe_card'
                                    ? 'selected'
                                    : '';
                                ?>>

                                Recipe Card

                            </option>


                            <option
                                value="cooking_tutorial"
                                <?php
                                echo $resource['resource_type']
                                    === 'cooking_tutorial'
                                    ? 'selected'
                                    : '';
                                ?>>

                                Cooking Tutorial

                            </option>


                            <option
                                value="instructional_video"
                                <?php
                                echo $resource['resource_type']
                                    === 'instructional_video'
                                    ? 'selected'
                                    : '';
                                ?>>

                                Instructional Video

                            </option>


                            <option
                                value="cooking_technique"
                                <?php
                                echo $resource['resource_type']
                                    === 'cooking_technique'
                                    ? 'selected'
                                    : '';
                                ?>>

                                Cooking Technique

                            </option>


                            <option
                                value="kitchen_hack"
                                <?php
                                echo $resource['resource_type']
                                    === 'kitchen_hack'
                                    ? 'selected'
                                    : '';
                                ?>>

                                Kitchen Hack

                            </option>


                        <?php else: ?>


                            <option
                                value="downloadable_resource"
                                <?php
                                echo $resource['resource_type']
                                    === 'downloadable_resource'
                                    ? 'selected'
                                    : '';
                                ?>>

                                Downloadable Resource

                            </option>


                            <option
                                value="infographic"
                                <?php
                                echo $resource['resource_type']
                                    === 'infographic'
                                    ? 'selected'
                                    : '';
                                ?>>

                                Infographic

                            </option>


                            <option
                                value="video"
                                <?php
                                echo $resource['resource_type']
                                    === 'video'
                                    ? 'selected'
                                    : '';
                                ?>>

                                Video

                            </option>


                        <?php endif; ?>


                    </select>

                </div>


                <!-- EDUCATIONAL TOPIC -->

                <?php if (
                    $section === 'educational'
                ): ?>

                    <div class="admin-form-group">

                        <label for="topic">
                            Topic *
                        </label>

                        <input
                            type="text"
                            id="topic"
                            name="topic"
                            maxlength="180"
                            value="<?php
                                echo htmlspecialchars(
                                    $resource['topic']
                                    ?? ''
                                );
                            ?>"
                            required>

                    </div>

                <?php endif; ?>


                <!-- TITLE -->

                <div class="admin-form-group">

                    <label for="title">
                        Title *
                    </label>

                    <input
                        type="text"
                        id="title"
                        name="title"
                        maxlength="180"
                        value="<?php
                            echo htmlspecialchars(
                                $resource['title']
                            );
                        ?>"
                        required>

                </div>


                <!-- DESCRIPTION -->

                <div class="admin-form-group">

                    <label for="description">
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        rows="5"><?php
                            echo htmlspecialchars(
                                $resource['description']
                                ?? ''
                            );
                        ?></textarea>

                </div>


                <!-- CURRENT FILE -->

                <?php if (
                    !empty(
                        $resource['file_path']
                    )
                ): ?>

                    <div class="admin-current-resource">

                        <strong>
                            Current PDF
                        </strong>

                        <a
                            href="../<?php
                                echo htmlspecialchars(
                                    ltrim(
                                        $resource['file_path'],
                                        '/'
                                    )
                                );
                            ?>"
                            target="_blank"
                            class="admin-view-btn">

                            View Current File

                        </a>

                    </div>

                <?php endif; ?>


                <div class="admin-form-group">

                    <label for="resource_file">
                        Replace PDF
                    </label>

                    <input
                        type="file"
                        id="resource_file"
                        name="resource_file"
                        accept=".pdf">

                </div>


                <!-- CURRENT IMAGE -->

                <?php if (
                    !empty(
                        $resource['image_path']
                    )
                ): ?>

                    <div class="admin-current-resource">

                        <strong>
                            Current Image
                        </strong>

                        <img
                            src="../<?php
                                echo htmlspecialchars(
                                    ltrim(
                                        $resource['image_path'],
                                        '/'
                                    )
                                );
                            ?>"
                            alt="Current Resource">

                    </div>

                <?php endif; ?>


                <div class="admin-form-group">

                    <label for="resource_image">
                        Replace Image
                    </label>

                    <input
                        type="file"
                        id="resource_image"
                        name="resource_image"
                        accept=".jpg,.jpeg,.png,.webp">

                </div>


                <!-- VIDEO -->

                <div class="admin-form-group">

                    <label for="video_url">
                        Video URL
                    </label>

                    <input
                        type="url"
                        id="video_url"
                        name="video_url"
                        value="<?php
                            echo htmlspecialchars(
                                $resource['video_url']
                                ?? ''
                            );
                        ?>"
                        placeholder="https://www.youtube.com/...">

                </div>


                <div class="admin-edit-buttons">


                    <button
                        type="submit"
                        class="admin-save-reply-btn">

                        Save Changes

                    </button>


                    <a
                        href="resources.php?section=<?php
                            echo urlencode($section);
                        ?>"
                        class="admin-cancel-edit-btn">

                        Cancel

                    </a>


                </div>


            </form>

        </section>


    </main>

</div>

</body>

</html>