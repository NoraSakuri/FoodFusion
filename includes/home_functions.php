<?php


// ==========================================
// HOME MISSION
// ==========================================

function getHomeMission($conn)
{
    $sql = "
        SELECT
            title,
            content
        FROM site_content
        WHERE content_type = 'mission'
          AND is_published = 1
        LIMIT 1
    ";

    $result =
        mysqli_query(
            $conn,
            $sql
        );

    if (
        $result &&
        mysqli_num_rows($result) > 0
    ) {
        return mysqli_fetch_assoc($result);
    }

    return null;
}


// ==========================================
// FEATURED RECIPES
// Top recipes by number of likes
// ==========================================

function getFeaturedRecipes(
    $conn,
    $limit = 3
) {

    $limit = max(
        1,
        (int) $limit
    );

    $sql = "
        SELECT
            r.recipe_id,
            r.title,
            r.description,
            r.cuisine_type,
            r.cooking_difficulty,
            r.image_path,
            r.prep_time_minutes,
            r.cook_time_minutes,
            COUNT(rl.user_id) AS like_count

        FROM recipes r

        LEFT JOIN recipe_likes rl
            ON r.recipe_id = rl.recipe_id

        WHERE r.status = 'published'

        GROUP BY
            r.recipe_id,
            r.title,
            r.description,
            r.cuisine_type,
            r.cooking_difficulty,
            r.image_path,
            r.prep_time_minutes,
            r.cook_time_minutes

        ORDER BY
            like_count DESC,
            r.created_at DESC

        LIMIT $limit
    ";

    return mysqli_query(
        $conn,
        $sql
    );
}


// ==========================================
// CULINARY TRENDS
// Latest published recipes
// ==========================================

function getCulinaryTrends(
    $conn,
    $limit = 3
) {

    $limit = max(
        1,
        (int) $limit
    );

    $sql = "
        SELECT
            recipe_id,
            title,
            description,
            cuisine_type,
            cooking_difficulty,
            image_path,
            prep_time_minutes,
            cook_time_minutes,
            created_at

        FROM recipes

        WHERE status = 'published'

        ORDER BY created_at DESC

        LIMIT $limit
    ";

    return mysqli_query(
        $conn,
        $sql
    );
}


// ==========================================
// UPCOMING EVENTS
// ==========================================

function getUpcomingEvents(
    $conn,
    $limit = 6
) {

    $limit = max(
        1,
        (int) $limit
    );

    $sql = "
        SELECT
            event_id,
            title,
            description,
            event_date,
            start_time,
            end_time,
            location,
            image_path,
            registration_url

        FROM cooking_events

        WHERE status = 'published'
          AND event_date >= CURDATE()

        ORDER BY
            event_date ASC,
            start_time ASC

        LIMIT $limit
    ";

    return mysqli_query(
        $conn,
        $sql
    );
}


// ==========================================
// SOCIAL LINKS
// ==========================================

function getSocialLinks($conn)
{
    $sql = "
        SELECT
            social_link_id,
            platform_name,
            profile_url,
            icon_class

        FROM social_links

        WHERE is_active = 1

        ORDER BY
            display_order ASC,
            social_link_id ASC
    ";

    return mysqli_query(
        $conn,
        $sql
    );
}