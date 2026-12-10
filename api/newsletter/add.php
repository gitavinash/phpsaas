<?php

require_once USER_FUNCTIONS;
require_once COMMUNICATION_FUNCTIONS;

$httpStatus = 500;
$status = 'warning';
$msg = 'Something went wrong';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $rawEmail = strtolower(trim((string) ($_POST['email'] ?? '')));
    $newsletterEmail = mysqli_real_escape_string($connection, $rawEmail);

    if (filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {

        // Check if email already exists
        $checkQuery = "SELECT newsletter_id, newsletter_status FROM " . TABLE_PREFIX . "newsletter WHERE newsletter_email='$newsletterEmail' AND newsletter_site_id='" . SITE_ID . "'";
        $checkResult = mysqli_query($connection, $checkQuery);

        if ($checkResult && mysqli_num_rows($checkResult) == 0) {
            // Insert new subscriber
            $insertQuery = "INSERT INTO " . TABLE_PREFIX . "newsletter (newsletter_email, newsletter_status, newsletter_site_id) VALUES ('$newsletterEmail', 0, '" . SITE_ID . "')";
            if (mysqli_query($connection, $insertQuery)) {
                $insertedId = (int) mysqli_insert_id($connection);
                $mailResult = sendNewsLetterVerficationLinkviaEmail($rawEmail);
                if ($mailResult === true) {
                    $httpStatus = 201;
                    $status = 'success';
                    $msg = 'You have been successfully subscribed to the newsletter. Please check your email for verification link.';
                } else {
                    if ($insertedId > 0) {
                        mysqli_query($connection, "DELETE FROM " . TABLE_PREFIX . "newsletter WHERE newsletter_id={$insertedId} AND newsletter_site_id='" . SITE_ID . "' LIMIT 1");
                    }
                    error_log('Newsletter verification email failed for ' . $rawEmail . ': ' . (is_string($mailResult) ? $mailResult : 'Unknown error'));
                    $httpStatus = 502;
                    $status = 'error';
                    $msg = 'Unable to send the verification email right now. Please try again in a moment.';
                }
            } else {
                $httpStatus = 500;
                $status = 'error';
                $msg = 'Database insertion failed';
            }
        } elseif ($checkResult) {
            extract(mysqli_fetch_assoc($checkResult));
            if ($newsletter_status == 0) {
                $mailResult = sendNewsLetterVerficationLinkviaEmail($rawEmail);
                if ($mailResult === true) {
                    $httpStatus = 200;
                    $status = 'success';
                    $msg = 'Verification link has been sent to your email address.';
                } else {
                    error_log('Newsletter verification resend failed for ' . $rawEmail . ': ' . (is_string($mailResult) ? $mailResult : 'Unknown error'));
                    $httpStatus = 502;
                    $status = 'error';
                    $msg = 'Unable to send the verification email right now. Please try again in a moment.';
                }
            } else {
                $httpStatus = 200;
                $status = 'info';
                $msg = 'Email is already subscribed to the newsletter';
            }
        } else {
            $httpStatus = 500;
            $status = 'error';
            $msg = 'Unable to check subscription status right now.';
        }
    } else {
        $httpStatus = 400;
        $status = 'warning';
        $msg = 'Invalid email format';
    }
} else {
    $httpStatus = 400;
    $status = 'warning';
    $msg = 'Bad request';
}

$result = array(
    'status' => ((isset($status)) ? $status : 'error'),
    'msg' => ((isset($msg)) ? $msg : 'Something went wrong')
);


http_response_code($httpStatus);
echo json_encode($result, TRUE);