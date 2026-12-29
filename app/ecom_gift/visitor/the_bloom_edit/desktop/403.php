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
    ? 'This Arrangement Isn&rsquo;t Live Yet'
    : ($isDraftAccess ? 'This Page Isn&rsquo;t Live Yet' : 'Access Restricted');
$errorDescription = $isDraftProduct
    ? 'This product is currently saved as a draft and is not available to shoppers yet. Explore our live seasonal creations below.'
    : ($isDraftAccess
        ? 'This page is currently saved as a draft and is restricted to our team until published. Explore our live creations below.'
        : 'You do not have permission to view this page. You can return to the homepage or browse our curated collections below.');

$meta_title = ($isDraftAccess ? 'Draft Preview Restricted' : 'Access Restricted') . ' | ' . (defined('SITE_NAME') ? SITE_NAME : 'Store');
$meta_description = $isDraftAccess ? 'This item is currently saved as a draft and restricted to store staff.' : 'Access to this resource is restricted.';
$meta_robots = 'noindex, nofollow';
$link_type = 'error_403';

include_once 'header.php';

?>

<section class="bg-[#FAF7F2] py-10 sm:py-16 md:py-24 px-4">
    <div class="max-w-2xl mx-auto bg-white border border-[#E6DDD3] rounded-2xl shadow-sm p-6 sm:p-12 text-center">
        <div class="w-16 h-16 mx-auto mb-6 rounded-full bg-[#EFE8DC] text-[#9B5637] flex items-center justify-center">
            <i class="<?php echo $isDraftAccess ? 'ri-draft-line' : 'ri-lock-2-line'; ?> text-3xl" aria-hidden="true"></i>
        </div>

        <span class="tbe-eyebrow">403 &middot; <?php echo htmlspecialchars($errorBadge, ENT_QUOTES, 'UTF-8'); ?></span>
        <h1 class="font-serif text-3xl sm:text-4xl md:text-5xl text-[#1C1A18] mt-1 mb-4"><?php echo $errorHeading; ?></h1>
        <p class="text-[#5E5650] text-sm sm:text-base leading-relaxed max-w-lg mx-auto mb-8">
            <?php echo htmlspecialchars($errorDescription, ENT_QUOTES, 'UTF-8'); ?>
        </p>

        <div class="flex flex-col sm:flex-row justify-center items-center gap-3 mb-8">
            <a href="/" class="tbe-btn-forest justify-center whitespace-nowrap px-6 w-full sm:w-auto">
                <i class="ri-home-4-line" aria-hidden="true"></i>
                <span>Return to Homepage</span>
            </a>
            <?php if ($isDraftAccess) { ?>
                <a href="<?php echo htmlspecialchars($staffLoginUrl, ENT_QUOTES, 'UTF-8'); ?>" class="tbe-btn-outline justify-center whitespace-nowrap px-6 w-full sm:w-auto">
                    <i class="ri-login-box-line" aria-hidden="true"></i>
                    <span>Staff Sign In to Preview</span>
                </a>
            <?php } ?>
        </div>

        <search>
            <form action="/search/" method="GET" class="flex flex-col sm:flex-row gap-3 max-w-lg mx-auto">
                <label for="error403Search" class="sr-only">Search floral collections</label>
                <input type="search" id="error403Search" name="q" placeholder="Search roses, hampers, cakes..."
                    autocorrect="off" autocapitalize="none" spellcheck="false"
                    class="tbe-input flex-1" required>
                <button type="submit" class="tbe-btn-forest justify-center whitespace-nowrap px-6">
                    <i class="ri-search-line" aria-hidden="true"></i>
                    <span>Search</span>
                </button>
            </form>
        </search>

        <div class="mt-10 pt-8 border-t border-[#E6DDD3]">
            <p class="text-xs uppercase tracking-[0.15em] text-[#5E5650] font-semibold mb-4">Curated Collections</p>
            <div class="flex flex-wrap justify-center gap-2.5 sm:gap-3 text-sm">
                <a href="/category/flower/" class="inline-flex items-center min-h-[40px] px-3.5 py-2 rounded-full bg-[#FAF7F2] border border-[#E6DDD3] text-[#183028] hover:border-[#183028] transition-colors">Fresh Flowers</a>
                <a href="/tag/luxury/" class="inline-flex items-center min-h-[40px] px-3.5 py-2 rounded-full bg-[#FAF7F2] border border-[#E6DDD3] text-[#183028] hover:border-[#183028] transition-colors">Luxury Collections</a>
                <a href="/category/planters/" class="inline-flex items-center min-h-[40px] px-3.5 py-2 rounded-full bg-[#FAF7F2] border border-[#E6DDD3] text-[#183028] hover:border-[#183028] transition-colors">Planters</a>
                <a href="/category/cake/" class="inline-flex items-center min-h-[40px] px-3.5 py-2 rounded-full bg-[#FAF7F2] border border-[#E6DDD3] text-[#183028] hover:border-[#183028] transition-colors">Cake &amp; Hampers</a>
                <a href="/tag/blooms-of-<?php echo strtolower(date('F')); ?>/" class="inline-flex items-center min-h-[40px] px-3.5 py-2 rounded-full bg-[#FAF7F2] border border-[#E6DDD3] text-[#183028] hover:border-[#183028] transition-colors">
                    Blooms of <?php echo date('F'); ?>
                </a>
            </div>
        </div>

        <p class="mt-8 text-xs text-[#5E5650]">
            Concierge Desk: <a href="tel:+919910744119" class="text-[#9B5637] font-medium hover:underline">+91-9910744119</a>
        </p>
    </div>
</section>

<?php

include_once 'footer.php';

?>
