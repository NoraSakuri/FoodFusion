<?php

session_start();

require_once '../includes/db.php';
require_once '../includes/csrf.php';
require_once '../includes/admin_auth.php';


// ==========================================
// FILTER
// ==========================================

$section =
    trim($_GET['section'] ?? 'culinary');

$search =
    trim($_GET['search'] ?? '');

$status =
    trim($_GET['status'] ?? '');


if (
    !in_array(
        $section,
        ['culinary', 'educational'],
        true
    )
) {
    $section = 'culinary';
}


if (
    $status !== '' &&
    !in_array(
        $status,
        ['published', 'hidden'],
        true
    )
) {
    $status = '';
}


// ==========================================
// CULINARY RESOURCES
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
            status,
            created_at

        FROM culinary_resources

        WHERE 1 = 1
    ";

    $params = [];
    $types = '';


    if ($search !== '') {

        $sql .= "
            AND (
                title LIKE ?
                OR description LIKE ?
                OR resource_type LIKE ?
            )
        ";

        $search_value =
            '%' . $search . '%';

        $params[] = $search_value;
        $params[] = $search_value;
        $params[] = $search_value;

        $types .= 'sss';
    }


    if ($status !== '') {

        $sql .= "
            AND status = ?
        ";

        $params[] = $status;
        $types .= 's';
    }


    $sql .= "
        ORDER BY created_at DESC
    ";
}


// ==========================================
// EDUCATIONAL RESOURCES
// ==========================================

else {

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
            status,
            created_at

        FROM educational_resources

        WHERE 1 = 1
    ";

    $params = [];
    $types = '';


    if ($search !== '') {

        $sql .= "
            AND (
                title LIKE ?
                OR topic LIKE ?
                OR description LIKE ?
                OR resource_type LIKE ?
            )
        ";

        $search_value =
            '%' . $search . '%';

        $params[] = $search_value;
        $params[] = $search_value;
        $params[] = $search_value;
        $params[] = $search_value;

        $types .= 'ssss';
    }


    if ($status !== '') {

        $sql .= "
            AND status = ?
        ";

        $params[] = $status;
        $types .= 's';
    }


    $sql .= "
        ORDER BY created_at DESC
    ";
}


// ==========================================
// EXECUTE
// ==========================================

$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


if (!empty($params)) {

    mysqli_stmt_bind_param(
        $stmt,
        $types,
        ...$params
    );
}


mysqli_stmt_execute($stmt);

$result =
    mysqli_stmt_get_result($stmt);

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Resources | FoodFusion Admin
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


            <!-- HEADER -->

            <header class="admin-header">

                <div>

                    <span class="admin-page-label">
                        Administration
                    </span>

                    <h1>
                        Resources
                    </h1>

                    <p>
                        Manage culinary and
                        educational resources.
                    </p>

                </div>

            </header>
            <?php if (
                isset($_GET['resource']) &&
                $_GET['resource'] === 'created'
            ): ?>

                <div class="admin-alert success">
                    Culinary resource created successfully.
                </div>

            <?php endif; ?>


            <?php if (
                isset($_GET['resource']) &&
                $_GET['resource'] === 'updated'
            ): ?>

                <div class="admin-alert success">
                    Resource status updated successfully.
                </div>

            <?php endif; ?>


            <?php if (
                isset($_GET['resource']) &&
                $_GET['resource'] === 'deleted'
            ): ?>

                <div class="admin-alert success">
                    Resource deleted successfully.
                </div>

            <?php endif; ?>
            <?php if (
                isset($_GET['resource']) &&
                $_GET['resource'] === 'edited'
            ): ?>

                <div class="admin-alert success">

                    Resource updated successfully.

                </div>

            <?php endif; ?>


            <?php if (
                isset($_GET['resource']) &&
                $_GET['resource'] === 'error'
            ): ?>

                <div class="admin-alert error">
                    Unable to process the resource.
                </div>

            <?php endif; ?>


            <!-- RESOURCE TABS -->

            <div class="admin-resource-tabs">

                <a
                    href="resources.php?section=culinary"
                    class="<?php
                            echo $section === 'culinary'
                                ? 'active'
                                : '';
                            ?>">

                    Culinary Resources

                </a>


                <a
                    href="resources.php?section=educational"
                    class="<?php
                            echo $section === 'educational'
                                ? 'active'
                                : '';
                            ?>">

                    Educational Resources

                </a>

            </div>
            <?php if ($section === 'culinary'): ?>

                <section class="admin-panel admin-add-resource-panel">

                    <div class="admin-panel-heading">

                        <div>

                            <span>
                                New Resource
                            </span>

                            <h2>
                                Add Culinary Resource
                            </h2>

                        </div>

                    </div>


                    <form
                        action="actions/add_culinary_resource.php"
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


                        <div class="admin-resource-form-row">

                            <div class="admin-form-group">

                                <label for="resource_type">
                                    Resource Type *
                                </label>

                                <select
                                    id="resource_type"
                                    name="resource_type"
                                    required>

                                    <option value="">
                                        Select Type
                                    </option>

                                    <option value="recipe_card">
                                        Recipe Card
                                    </option>

                                    <option value="cooking_tutorial">
                                        Cooking Tutorial
                                    </option>

                                    <option value="instructional_video">
                                        Instructional Video
                                    </option>

                                    <option value="cooking_technique">
                                        Cooking Technique
                                    </option>

                                    <option value="kitchen_hack">
                                        Kitchen Hack
                                    </option>

                                </select>

                            </div>


                            <div class="admin-form-group">

                                <label for="resource_title">
                                    Title *
                                </label>

                                <input
                                    type="text"
                                    id="resource_title"
                                    name="title"
                                    maxlength="180"
                                    required>

                            </div>

                        </div>


                        <div class="admin-form-group">

                            <label for="resource_description">
                                Description
                            </label>

                            <textarea
                                id="resource_description"
                                name="description"
                                rows="4"></textarea>

                        </div>


                        <div class="admin-resource-form-row">

                            <div class="admin-form-group">

                                <label for="resource_file">
                                    Downloadable PDF
                                </label>

                                <input
                                    type="file"
                                    id="resource_file"
                                    name="resource_file"
                                    accept=".pdf">

                            </div>


                            <div class="admin-form-group">

                                <label for="resource_image">
                                    Thumbnail Image
                                </label>

                                <input
                                    type="file"
                                    id="resource_image"
                                    name="resource_image"
                                    accept=".jpg,.jpeg,.png,.webp">

                            </div>

                        </div>


                        <div class="admin-form-group">

                            <label for="video_url">
                                Video URL
                            </label>

                            <input
                                type="url"
                                id="video_url"
                                name="video_url"
                                placeholder="https://www.youtube.com/...">

                        </div>


                        <button
                            type="submit"
                            class="admin-save-reply-btn">

                            Add Culinary Resource

                        </button>

                    </form>

                </section>

            <?php endif; ?>

            <?php if ($section === 'educational'): ?>

                <section class="admin-panel admin-add-resource-panel">

                    <div class="admin-panel-heading">

                        <div>
                            <span>New Resource</span>

                            <h2>
                                Add Educational Resource
                            </h2>
                        </div>

                    </div>


                    <form
                        action="actions/add_educational_resource.php"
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


                        <div class="admin-resource-form-row">


                            <div class="admin-form-group">

                                <label for="educational_type">
                                    Resource Type *
                                </label>

                                <select
                                    id="educational_type"
                                    name="resource_type"
                                    required>

                                    <option value="">
                                        Select Type
                                    </option>

                                    <option value="downloadable_resource">
                                        Downloadable Resource
                                    </option>

                                    <option value="infographic">
                                        Infographic
                                    </option>

                                    <option value="video">
                                        Video
                                    </option>

                                </select>

                            </div>


                            <div class="admin-form-group">

                                <label for="educational_topic">
                                    Topic *
                                </label>

                                <input
                                    type="text"
                                    id="educational_topic"
                                    name="topic"
                                    maxlength="180"
                                    required>

                            </div>

                        </div>


                        <div class="admin-form-group">

                            <label for="educational_title">
                                Title *
                            </label>

                            <input
                                type="text"
                                id="educational_title"
                                name="title"
                                maxlength="180"
                                required>

                        </div>


                        <div class="admin-form-group">

                            <label for="educational_description">
                                Description
                            </label>

                            <textarea
                                id="educational_description"
                                name="description"
                                rows="4"></textarea>

                        </div>


                        <div class="admin-resource-form-row">


                            <div class="admin-form-group">

                                <label for="educational_file">
                                    Downloadable PDF
                                </label>

                                <input
                                    type="file"
                                    id="educational_file"
                                    name="resource_file"
                                    accept=".pdf">

                            </div>


                            <div class="admin-form-group">

                                <label for="educational_image">
                                    Infographic / Thumbnail Image
                                </label>

                                <input
                                    type="file"
                                    id="educational_image"
                                    name="resource_image"
                                    accept=".jpg,.jpeg,.png,.webp">

                            </div>

                        </div>


                        <div class="admin-form-group">

                            <label for="educational_video_url">
                                Video URL
                            </label>

                            <input
                                type="url"
                                id="educational_video_url"
                                name="video_url"
                                placeholder="https://www.youtube.com/...">

                        </div>


                        <button
                            type="submit"
                            class="admin-save-reply-btn">

                            Add Educational Resource

                        </button>

                    </form>

                </section>

            <?php endif; ?>


            <!-- FILTER -->

            <section class="admin-panel">

                <form
                    method="GET"
                    action="resources.php"
                    class="admin-resource-filter">


                    <input
                        type="hidden"
                        name="section"
                        value="<?php
                                echo htmlspecialchars(
                                    $section
                                );
                                ?>">


                    <input
                        type="text"
                        name="search"
                        value="<?php
                                echo htmlspecialchars(
                                    $search
                                );
                                ?>"
                        placeholder="Search resources...">


                    <select name="status">

                        <option value="">
                            All Statuses
                        </option>

                        <option
                            value="published"
                            <?php
                            echo $status === 'published'
                                ? 'selected'
                                : '';
                            ?>>

                            Published

                        </option>

                        <option
                            value="hidden"
                            <?php
                            echo $status === 'hidden'
                                ? 'selected'
                                : '';
                            ?>>

                            Hidden

                        </option>

                    </select>


                    <button type="submit">
                        Search
                    </button>


                    <?php if (
                        $search !== '' ||
                        $status !== ''
                    ): ?>

                        <a
                            href="resources.php?section=<?php
                                                        echo htmlspecialchars(
                                                            $section
                                                        );
                                                        ?>"
                            class="admin-reset-btn">

                            Clear

                        </a>

                    <?php endif; ?>


                </form>

            </section>


            <!-- RESOURCE LIST -->

            <section
                class="admin-panel"
                style="margin-top:20px;">


                <div class="admin-panel-heading">

                    <div>

                        <span>

                            <?php
                            echo $section === 'culinary'
                                ? 'Culinary'
                                : 'Educational';
                            ?>

                        </span>

                        <h2>

                            <?php
                            echo $section === 'culinary'
                                ? 'Culinary Resources'
                                : 'Educational Resources';
                            ?>

                        </h2>

                    </div>


                    <strong class="admin-result-count">

                        <?php
                        echo mysqli_num_rows(
                            $result
                        );
                        ?>

                        resource(s)

                    </strong>

                </div>


                <div class="admin-table-wrap">

                    <table class="admin-table">

                        <thead>

                            <tr>

                                <th>Resource</th>

                                <?php if (
                                    $section === 'educational'
                                ): ?>

                                    <th>Topic</th>

                                <?php endif; ?>

                                <th>Type</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Link/File</th>
                                <th>Actions</th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php if (
                                $result &&
                                mysqli_num_rows(
                                    $result
                                ) > 0
                            ): ?>


                                <?php while (
                                    $resource =
                                    mysqli_fetch_assoc(
                                        $result
                                    )
                                ): ?>


                                    <tr>


                                        <!-- RESOURCE -->

                                        <td>

                                            <div
                                                class="admin-resource-cell">


                                                <?php if (
                                                    !empty($resource['image_path'])
                                                ): ?>

                                                    <img
                                                        src="../<?php
                                                                echo htmlspecialchars(
                                                                    ltrim(
                                                                        $resource['image_path'],
                                                                        '/'
                                                                    )
                                                                );
                                                                ?>"
                                                        alt="Resource">

                                                <?php else: ?>

                                                    <div
                                                        class="admin-resource-placeholder">

                                                        📚

                                                    </div>

                                                <?php endif; ?>


                                                <div>

                                                    <strong>

                                                        <?php
                                                        echo htmlspecialchars(
                                                            $resource['title']
                                                        );
                                                        ?>

                                                    </strong>


                                                    <small>

                                                        ID:
                                                        <?php
                                                        echo (int)
                                                        $resource['id'];
                                                        ?>

                                                    </small>

                                                </div>

                                            </div>

                                        </td>


                                        <!-- TOPIC -->

                                        <?php if (
                                            $section === 'educational'
                                        ): ?>

                                            <td>

                                                <?php
                                                echo htmlspecialchars(
                                                    $resource['topic']
                                                        ?? '-'
                                                );
                                                ?>

                                            </td>

                                        <?php endif; ?>


                                        <!-- TYPE -->

                                        <td>

                                            <span
                                                class="admin-resource-type">

                                                <?php
                                                echo htmlspecialchars(
                                                    ucwords(
                                                        str_replace(
                                                            '_',
                                                            ' ',
                                                            $resource['resource_type']
                                                        )
                                                    )
                                                );
                                                ?>

                                            </span>

                                        </td>


                                        <!-- STATUS -->

                                        <td>

                                            <span
                                                class="admin-status <?php
                                                                    echo htmlspecialchars(
                                                                        $resource['status']
                                                                    );
                                                                    ?>">

                                                <?php
                                                echo ucfirst(
                                                    htmlspecialchars(
                                                        $resource['status']
                                                    )
                                                );
                                                ?>

                                            </span>

                                        </td>


                                        <!-- DATE -->

                                        <td>

                                            <?php
                                            echo date(
                                                'd M Y',
                                                strtotime(
                                                    $resource['created_at']
                                                )
                                            );
                                            ?>

                                        </td>



                                        <!-- FILE / URL / IMAGE -->

                                        <td>

                                            <?php if (
                                                !empty($resource['video_url'])
                                            ): ?>

                                                <a
                                                    href="<?php
                                                            echo htmlspecialchars(
                                                                $resource['video_url']
                                                            );
                                                            ?>"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="admin-view-btn">

                                                    Video

                                                </a>


                                            <?php elseif (
                                                !empty($resource['file_path'])
                                            ): ?>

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

                                                    File

                                                </a>


                                            <?php elseif (
                                                !empty($resource['image_path'])
                                            ): ?>

                                                <a
                                                    href="../<?php
                                                                echo htmlspecialchars(
                                                                    ltrim(
                                                                        $resource['image_path'],
                                                                        '/'
                                                                    )
                                                                );
                                                                ?>"
                                                    target="_blank"
                                                    class="admin-view-btn">

                                                    View Image

                                                </a>


                                            <?php else: ?>

                                                <span class="admin-no-resource">
                                                    -
                                                </span>

                                            <?php endif; ?>

                                        </td>
                                        <td>

                                            <?php if ($section === 'culinary'): ?>

                                                <div class="admin-resource-actions">
                                                    <a
                                                        href="edit_resource.php?section=<?php
                                                                                        echo urlencode($section);
                                                                                        ?>&id=<?php
                                                                                                echo (int) $resource['id'];
                                                                                                ?>"
                                                        class="admin-resource-edit-btn">

                                                        Edit

                                                    </a>


                                                    <?php if (
                                                        $resource['status']
                                                        === 'published'
                                                    ): ?>

                                                        <form
                                                            action="actions/update_culinary_resource_status.php"
                                                            method="POST">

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
                                                                name="resource_id"
                                                                value="<?php
                                                                        echo (int)
                                                                        $resource['id'];
                                                                        ?>">

                                                            <input
                                                                type="hidden"
                                                                name="status"
                                                                value="hidden">

                                                            <button
                                                                type="submit"
                                                                class="admin-hide-btn">

                                                                Hide

                                                            </button>

                                                        </form>


                                                    <?php else: ?>


                                                        <form
                                                            action="actions/update_culinary_resource_status.php"
                                                            method="POST">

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
                                                                name="resource_id"
                                                                value="<?php
                                                                        echo (int)
                                                                        $resource['id'];
                                                                        ?>">

                                                            <input
                                                                type="hidden"
                                                                name="status"
                                                                value="published">

                                                            <button
                                                                type="submit"
                                                                class="admin-restore-btn">

                                                                Show

                                                            </button>

                                                        </form>

                                                    <?php endif; ?>


                                                    <form
                                                        action="actions/delete_culinary_resource.php"
                                                        method="POST"
                                                        onsubmit="
                    return confirm(
                        'Delete this resource permanently?'
                    );
                ">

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
                                                            name="resource_id"
                                                            value="<?php
                                                                    echo (int)
                                                                    $resource['id'];
                                                                    ?>">

                                                        <button
                                                            type="submit"
                                                            class="admin-delete-btn">

                                                            Delete

                                                        </button>

                                                    </form>

                                                </div>

                                            <?php else: ?>

                                                <div class="admin-resource-actions">


                                                    <?php if (
                                                        $resource['status']
                                                        === 'published'
                                                    ): ?>

                                                        <form
                                                            action="actions/update_educational_resource_status.php"
                                                            method="POST">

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
                                                                name="resource_id"
                                                                value="<?php
                                                                        echo (int)
                                                                        $resource['id'];
                                                                        ?>">

                                                            <input
                                                                type="hidden"
                                                                name="status"
                                                                value="hidden">

                                                            <button
                                                                type="submit"
                                                                class="admin-hide-btn">

                                                                Hide

                                                            </button>

                                                        </form>


                                                    <?php else: ?>


                                                        <form
                                                            action="actions/update_educational_resource_status.php"
                                                            method="POST">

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
                                                                name="resource_id"
                                                                value="<?php
                                                                        echo (int)
                                                                        $resource['id'];
                                                                        ?>">

                                                            <input
                                                                type="hidden"
                                                                name="status"
                                                                value="published">

                                                            <button
                                                                type="submit"
                                                                class="admin-restore-btn">

                                                                Show

                                                            </button>

                                                        </form>

                                                    <?php endif; ?>


                                                    <form
                                                        action="actions/delete_educational_resource.php"
                                                        method="POST"
                                                        onsubmit="
                return confirm(
                    'Delete this educational resource permanently?'
                );
            ">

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
                                                            name="resource_id"
                                                            value="<?php
                                                                    echo (int)
                                                                    $resource['id'];
                                                                    ?>">

                                                        <button
                                                            type="submit"
                                                            class="admin-delete-btn">

                                                            Delete

                                                        </button>

                                                    </form>

                                                </div>

                                            <?php endif; ?>


                                    </tr>


                                <?php endwhile; ?>


                            <?php else: ?>


                                <tr>

                                    <td
                                        colspan="<?php
                                                    echo $section ===
                                                        'educational'
                                                        ? '7'
                                                        : '6';
                                                    ?>"
                                        class="admin-empty">

                                        No resources found.

                                    </td>

                                </tr>


                            <?php endif; ?>


                        </tbody>

                    </table>

                </div>

            </section>


        </main>

    </div>

</body>

</html>

<?php

mysqli_stmt_close($stmt);

?>