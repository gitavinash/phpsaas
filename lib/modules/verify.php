<?php

$ssoModuleFile = defined('MODULES') ? MODULES . 'sso.php' : __DIR__ . '/sso.php';
if (file_exists($ssoModuleFile)) {
    require_once $ssoModuleFile;
}

/**
 * Resolve verification template path with fallback to system default template
 *
 * Checks in order:
 * 1. Local theme dedicated file (USER_PATH)
 * 2. System theme file (SYSTEM_PATH)
 * 3. System visitor theme file (SYSTEM_VISITOR_PATH)
 * 4. Admin theme file (ADMIN_PATH)
 * 5. Device-specific system default template (DEFAULT_VISITOR_PATH)
 * 6. Desktop system default template fallback
 * 7. Default user template (DEFAULT_USER_PATH)
 *
 * @param string|array $fileNames Single template filename or list of fallback filenames
 * @return string|null Absolute file path if found, or null
 */
function resolveVerifyTemplate($fileNames)
{
    $names = is_array($fileNames) ? $fileNames : [$fileNames];

    foreach ($names as $fileName) {
        $candidatePaths = [];

        if (defined('USER_PATH')) {
            $candidatePaths[] = USER_PATH . $fileName;
        }

        if (defined('SYSTEM_PATH')) {
            $candidatePaths[] = SYSTEM_PATH . $fileName;
        }

        if (defined('SYSTEM_VISITOR_PATH')) {
            $candidatePaths[] = SYSTEM_VISITOR_PATH . $fileName;
        }

        if (defined('ADMIN_PATH')) {
            $candidatePaths[] = ADMIN_PATH . $fileName;
        }

        if (defined('DEFAULT_VISITOR_PATH')) {
            $candidatePaths[] = DEFAULT_VISITOR_PATH . $fileName;
        }

        if (defined('ROOT')) {
            $candidatePaths[] = ROOT . '/app/system/visitor/default/desktop/' . $fileName;
        }

        if (defined('DEFAULT_USER_PATH')) {
            $candidatePaths[] = DEFAULT_USER_PATH . $fileName;
        }

        foreach ($candidatePaths as $path) {
            if (!empty($path) && file_exists($path)) {
                return $path;
            }
        }
    }

    return null;
}

/** User email verification */

function email($connection, $data)
{

    extract($data);
    global $table_prefix;

    $rawEmail = isset($email) ? $email : '';
    $decodedEmail = base64_decode((string) $rawEmail);
    $userId = isset($user_id) ? $user_id : '';
    $escDecodedEmail = mysqli_real_escape_string($connection, (string) $decodedEmail);
    $escSaltKey = mysqli_real_escape_string($connection, (string) $userId);

    $message = 'Something went wrong';

    if (!empty($decodedEmail) && !empty($userId) && ($selectUser = mysqli_query($connection, "SELECT user_id, user_status FROM " . TABLE_PREFIX . "user WHERE user_email='{$escDecodedEmail}' AND user_salt_key='{$escSaltKey}' LIMIT 1"))) {
        if (mysqli_num_rows($selectUser) != 0) {

            extract(mysqli_fetch_assoc($selectUser));
            $uidInt = (int) $user_id;
            $resolvedAccess = function_exists('iswResolveSiteAccessForUser')
                ? iswResolveSiteAccessForUser($connection, $uidInt, (int) SITE_ID)
                : null;

            if (!$resolvedAccess || empty($resolvedAccess['has_access'])) {
                $message = (($resolvedAccess['reason'] ?? '') === 'disabled')
                    ? 'Your workspace access has been deactivated.'
                    : 'You do not have access to this workspace.';
            } elseif ($user_status == 0) {

                if (mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "user SET user_status=1, user_act_time=NOW() WHERE user_id='{$uidInt}'")) {

                    $message = 'Thank you for verifying your email';
                } else {

                    $message = 'Something went wrong while verification';
                }
            } else {

                $message = 'Email is already verified';
            }
        } else {

            $message = 'Invalid verification request';
        }
    } else {

        $message = 'Invalid verification request';
    }

    $template = resolveVerifyTemplate(['email.php', 'verify-account.php', 'verify.php']);
    if ($template) {
        require_once $template;
        exit();
    }

    echo $message;
}

/** Reset Password */

function password($connection, $data)
{

    extract($data);
    global $table_prefix;

    $rawEmail = isset($email) ? $email : '';
    $decodedEmail = base64_decode((string) $rawEmail);
    $transaction = isset($transaction) ? $transaction : '';
    $escDecodedEmail = mysqli_real_escape_string($connection, (string) $decodedEmail);
    $escTransaction = mysqli_real_escape_string($connection, (string) $transaction);

    // Ensure $_GET has transaction & raw base64 email for the template forms
    if (!isset($_GET['transaction']) && !empty($transaction)) {
        $_GET['transaction'] = $transaction;
    }
    if (!isset($_GET['email']) && !empty($rawEmail)) {
        $_GET['email'] = $rawEmail;
    }

    if (!empty($decodedEmail) && !empty($transaction) && ($checkUser = mysqli_query($connection, "SELECT user_id FROM " . TABLE_PREFIX . "user WHERE user_salt_key='{$escTransaction}' AND user_email='{$escDecodedEmail}' LIMIT 1"))) {

        if (mysqli_num_rows($checkUser) != 0) {
            $uRow = mysqli_fetch_assoc($checkUser);
            $uidInt = (int) ($uRow['user_id'] ?? 0);
            $resolvedAccess = function_exists('iswResolveSiteAccessForUser')
                ? iswResolveSiteAccessForUser($connection, $uidInt, (int) SITE_ID)
                : null;

            if (!$resolvedAccess || empty($resolvedAccess['has_access'])) {
                $message = (($resolvedAccess['reason'] ?? '') === 'disabled')
                    ? 'Your workspace access has been deactivated.'
                    : 'You do not have access to this workspace.';

                $template = resolveVerifyTemplate(['verify.php', 'email.php']);
                if ($template) {
                    require_once $template;
                    exit();
                } else {
                    echo $message;
                    exit();
                }
            }

            $template = resolveVerifyTemplate('update-password.php');
            if ($template) {
                require_once $template;
                exit();
            } else {
                echo 'Password update template not found.';
                exit();
            }
        } else {

            $message = 'Invalid or expired password reset link. Please request a new password reset.';

            $template = resolveVerifyTemplate(['verify.php', 'email.php']);
            if ($template) {
                require_once $template;
                exit();
            } else {
                echo $message;
                exit();
            }
        }
    } else {
        $message = 'Invalid password reset request.';

        $template = resolveVerifyTemplate(['verify.php', 'email.php']);
        if ($template) {
            require_once $template;
            exit();
        } else {
            echo $message;
            exit();
        }
    }
}

function newsletter($connection, $data)
{
    $verifyOk = false;
    $verifyTitle = 'Invalid Verification Link';
    $verifyMessage = 'This verification link is invalid or incomplete. Please subscribe again in our website footer.';
    $verifyEmail = '';
    $statusCode = 400;

    if (isset($_GET['data'], $_GET['sig'])) {
        $rawData = (string) $_GET['data'];
        $sig = (string) $_GET['sig'];
        $expectedSig = hash_hmac('sha256', $rawData, EMAIL_VERIFY_SECRET);

        if (!hash_equals($expectedSig, $sig)) {
            $statusCode = 403;
            $verifyMessage = 'Invalid or tampered verification signature.';
        } else {
            $payload = json_decode(base64_decode($rawData), true);
            if (!$payload || !is_array($payload)) {
                $statusCode = 400;
                $verifyMessage = 'Malformed verification payload.';
            } elseif (($payload['purpose'] ?? '') !== 'email_verify') {
                $statusCode = 403;
                $verifyMessage = 'Invalid verification link purpose.';
            } elseif (($payload['exp'] ?? 0) < time()) {
                $statusCode = 410;
                $verifyTitle = 'Verification Link Expired';
                $verifyMessage = 'This verification link has expired. Enter your email again in the footer to receive a fresh verification link.';
                $verifyEmail = strtolower(trim((string) ($payload['email'] ?? '')));
            } else {
                $email = strtolower(trim((string) ($payload['email'] ?? '')));
                $verifyEmail = $email;

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $statusCode = 400;
                    $verifyMessage = 'Invalid email address in verification token.';
                } else {
                    $escEmail = mysqli_real_escape_string($connection, $email);
                    $siteIdInt = (int) SITE_ID;
                    $checkSql = "SELECT newsletter_id, newsletter_status FROM " . TABLE_PREFIX . "newsletter WHERE newsletter_email='{$escEmail}' AND newsletter_site_id={$siteIdInt} LIMIT 1";
                    $checkEmail = mysqli_query($connection, $checkSql);

                    if ($checkEmail && mysqli_num_rows($checkEmail) > 0) {
                        $row = mysqli_fetch_assoc($checkEmail);
                        if ((int) ($row['newsletter_status'] ?? 0) === 1) {
                            $statusCode = 200;
                            $verifyOk = true;
                            $verifyTitle = 'Already Verified';
                            $verifyMessage = 'Your email address is already verified and subscribed to our newsletter.';
                        } elseif (mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "newsletter SET newsletter_status=1, newsletter_verified_at=NOW() WHERE newsletter_email='{$escEmail}' AND newsletter_site_id={$siteIdInt}")) {
                            if (defined('USER_PATH') && file_exists(USER_PATH . 'thankyou_newsletter.php')) {
                                header('Location: /thankyou_newsletter/', true, 302);
                                exit();
                            }
                            $statusCode = 200;
                            $verifyOk = true;
                            $verifyTitle = 'Email Verified!';
                            $verifyMessage = 'Thank you for confirming your email address. You are now subscribed to receive our updates.';
                        } else {
                            $statusCode = 500;
                            $verifyTitle = 'Verification Error';
                            $verifyMessage = 'Something went wrong while verifying your email. Please try again.';
                        }
                    } else {
                        $statusCode = 404;
                        $verifyTitle = 'Subscription Not Found';
                        $verifyMessage = 'No newsletter subscription record was found for this email address.';
                    }
                }
            }
        }
    }

    http_response_code($statusCode);
    $template = resolveVerifyTemplate(['newsletter-verified.php']);
    if ($template) {
        require_once $template;
        exit();
    }

    echo htmlspecialchars($verifyMessage, ENT_QUOTES, 'UTF-8');
    exit();
}