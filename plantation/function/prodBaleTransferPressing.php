<?php
// this function is only used if the bale record is already completed but its still on the record list

include('../../function/db.php');
require_once __DIR__ . '/../include/plantation-helpers.php';
plantation_require_post_auth();

$recording_id = (int) ($_POST['recording_id'] ?? 0);

if ($recording_id <= 0) {
    echo 'invalid';
    exit();
}

// Re-check on the server that no bale of this record is reserved in a container,
// so the transfer stays safe even if the client-side check is skipped.
$containerResult = mysqli_query($con, "SELECT 1 FROM bales_container_selection bcs
    JOIN planta_bales_production pbp ON bcs.bales_id = pbp.bales_prod_id
    WHERE pbp.recording_id = '$recording_id' LIMIT 1");

if ($containerResult && mysqli_num_rows($containerResult) > 0) {
    echo 'in_container';
    exit();
}

// Re-pressing rewrites remaining_bales back to the produced count, so a record
// whose bales were already sold/deducted must not be returned to pressing.
$soldResult = mysqli_query($con, "SELECT 1 FROM planta_bales_production
    WHERE recording_id = '$recording_id' AND remaining_bales <> number_bales LIMIT 1");

if ($soldResult && mysqli_num_rows($soldResult) > 0) {
    echo 'has_sold';
    exit();
}

mysqli_begin_transaction($con);

$ok = mysqli_query($con, "UPDATE planta_recording SET status = 'Pressing' WHERE recording_id = '$recording_id'")
    && mysqli_query($con, "UPDATE planta_bales_production SET status = 'Pressing' WHERE recording_id = '$recording_id'");

if ($ok) {
    mysqli_commit($con);
    echo 'success';
} else {
    mysqli_rollback($con);
    http_response_code(500);
    echo 'error';
}
