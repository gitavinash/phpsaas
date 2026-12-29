<?php

http_response_code(403);
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Robots-Tag: noindex, nofollow');
}

$errorLinkStatus = isset($link_status) ? (string)$link_status : '';
$errorLinkType = isset($link_type) ? (string)$link_type : '';
$isDraftAccess = ($errorLinkStatus === '206');
$isDraftProduct = ($isDraftAccess && $errorLinkType === 'product');

$errorPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
if ($errorPath === '' || $errorPath[0] !== '/') {
    $errorPath = '/';
}
$staffLoginUrl = '/login/?redirect_url=' . rawurlencode($errorPath);

$errorBadge = $isDraftAccess ? 'Not Yet Published' : 'Access Restricted';
$errorHeading = $isDraftProduct
    ? 'This Creation Isn&rsquo;t Live Yet'
    : ($isDraftAccess ? 'This Page Isn&rsquo;t Live Yet' : 'Access Restricted');
$errorDescription = $isDraftProduct
    ? 'This product is currently saved as a draft and is not available to shoppers yet. Explore our latest fresh floral arrivals below.'
    : ($isDraftAccess
        ? 'This page is currently saved as a draft and is visible only to our team until published. Explore our live arrivals below.'
        : 'You do not have permission to view this page. You can return home or browse our popular categories below.');

$meta_title = ($isDraftAccess ? 'Draft Preview Restricted' : 'Access Restricted') . ' | ' . (defined('SITE_NAME') ? SITE_NAME : 'Store');
$meta_description = $isDraftAccess ? 'This item is currently saved as a draft and restricted to store staff.' : 'Access to this resource is restricted.';
$meta_robots = 'noindex, nofollow';
$link_type = 'error_403';

include_once 'header.php';
?>

<section class="min-h-[65vh] flex items-center justify-center py-20 px-4 bg-[#FAF7F5]">
    <div class="max-w-lg w-full mx-auto text-center bg-white border border-[#E8DDD5] rounded-2xl p-8 sm:p-12 shadow-sm">
        <div class="w-16 h-16 mx-auto mb-5 rounded-full bg-[#FAF7F5] border border-[#E8DDD5] flex items-center justify-center text-[#C47C68]">
            <i class="<?php echo $isDraftAccess ? 'ri-draft-line' : 'ri-lock-2-line'; ?> text-2xl" aria-hidden="true"></i>
        </div>
        <span class="vl-eyebrow">403 &bull; <?php echo htmlspecialchars($errorBadge, ENT_QUOTES, 'UTF-8'); ?></span>
        <h1 class="font-serif text-3xl sm:text-4xl text-[#242220] mt-1 mb-3"><?php echo $errorHeading; ?></h1>
        <p class="text-sm text-[#6E675F] leading-relaxed mb-7">
            <?php echo htmlspecialchars($errorDescription, ENT_QUOTES, 'UTF-8'); ?>
        </p>

        <div class="flex flex-col sm:flex-row justify-center items-center gap-2.5 mb-7">
            <a href="/" class="vl-btn-primary px-6 text-xs justify-center w-full sm:w-auto">
                <i class="ri-home-4-line" aria-hidden="true"></i>
                <span>Return Home</span>
            </a>
            <?php if ($isDraftAccess) { ?>
                <a href="<?php echo htmlspecialchars($staffLoginUrl, ENT_QUOTES, 'UTF-8'); ?>" class="vl-filter-tab inline-flex items-center justify-center gap-1.5 w-full sm:w-auto">
                    <i class="ri-login-box-line" aria-hidden="true"></i>
                    <span>Staff Sign In to Preview</span>
                </a>
            <?php } ?>
        </div>

        <form action="/search/" method="GET" class="mb-8">
            <div class="flex gap-2">
                <label for="error403Search" class="sr-only">Search creations</label>
                <input type="text" id="error403Search" name="q" placeholder="Search creations, flowers, hampers..." required class="vl-input py-2.5 text-sm">
                <button type="submit" class="vl-btn-primary px-5 text-xs">
                    <i class="ri-search-line" aria-hidden="true"></i>
                    <span>Search</span>
                </button>
            </div>
        </form>

        <div class="pt-6 border-t border-[#E8DDD5]">
            <span class="block text-xs uppercase tracking-wider text-[#6E675F] font-semibold mb-3">Popular Categories</span>
            <div class="flex flex-wrap justify-center gap-2">
                <a href="/shop/" class="vl-filter-tab">All Creations</a>
                <a href="/category/flower/" class="vl-filter-tab">Fresh Flowers</a>
                <a href="/events/" class="vl-filter-tab">Workshops</a>
                <a href="/contact-us/" class="vl-filter-tab">Customer Support</a>
            </div>
        </div>
    </div>
</section>

<?php
include_once 'footer.php';
?>
