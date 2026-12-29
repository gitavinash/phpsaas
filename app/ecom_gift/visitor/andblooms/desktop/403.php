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
    ? 'This product is currently saved as a draft and is not available to shoppers yet. Browse our live collections while it gets ready to bloom!'
    : ($isDraftAccess
        ? 'This page is currently saved as a draft and is not publicly available yet. Feel free to explore our live collections below.'
        : 'You do not have permission to view this page. You can return home or explore our popular floral collections below.');

$meta_title = ($isDraftAccess ? 'Draft Preview Restricted' : 'Access Restricted') . ' | ' . (defined('SITE_NAME') ? SITE_NAME : 'Store');
$meta_description = $isDraftAccess ? 'This item is currently saved as a draft and restricted to store staff.' : 'Access to this resource is restricted.';
$meta_robots = 'noindex, nofollow';
$link_type = 'error_403';

include_once 'header.php';

?>

<section class="error-bg relative min-h-screen flex items-center justify-center mt-32 mb-16">
    <div class="absolute inset-0 bg-white bg-opacity-80"></div>
    <div class="container mx-auto px-4 relative z-10">
        <div class="max-w-2xl mx-auto text-center fade-in">
            <div class="floating-animation mb-8">
                <div class="w-28 h-28 mx-auto mb-6 rounded-full bg-primary bg-opacity-10 flex items-center justify-center text-primary">
                    <i class="<?php echo $isDraftAccess ? 'ri-draft-line' : 'ri-lock-2-line'; ?> text-6xl" aria-hidden="true"></i>
                </div>
            </div>
            <span class="inline-block px-4 py-1.5 rounded-full bg-primary bg-opacity-10 text-primary text-xs font-semibold uppercase tracking-widest mb-4">
                403 &middot; <?php echo htmlspecialchars($errorBadge, ENT_QUOTES, 'UTF-8'); ?>
            </span>
            <h1 class="text-4xl md:text-5xl font-bold text-gray-800 mb-4"><?php echo $errorHeading; ?></h1>
            <p class="text-lg text-gray-600 mb-8 max-w-lg mx-auto">
                <?php echo htmlspecialchars($errorDescription, ENT_QUOTES, 'UTF-8'); ?>
            </p>

            <div class="flex flex-wrap justify-center gap-4 mb-8">
                <a href="/"
                    class="bg-primary text-white px-8 py-3 !rounded-button font-medium hover:bg-opacity-90 transition-all duration-300 inline-flex items-center justify-center gap-2 whitespace-nowrap">
                    <i class="ri-home-4-line" aria-hidden="true"></i>
                    <span>Return Home</span>
                </a>
                <?php if ($isDraftAccess) { ?>
                    <a href="<?php echo htmlspecialchars($staffLoginUrl, ENT_QUOTES, 'UTF-8'); ?>"
                        class="bg-white text-primary border-2 border-primary px-8 py-3 !rounded-button font-medium hover:bg-primary hover:text-white transition-all duration-300 inline-flex items-center justify-center gap-2 whitespace-nowrap">
                        <i class="ri-login-box-line" aria-hidden="true"></i>
                        <span>Staff Sign In to Preview</span>
                    </a>
                <?php } ?>
            </div>

            <form action="/search/" method="GET"
                class="flex flex-col sm:flex-row gap-3 justify-center items-center max-w-xl mx-auto">
                <label for="error403Search" class="sr-only">Search products</label>
                <div class="relative w-full">
                    <input type="search" id="error403Search" name="q" placeholder="What are you looking for?"
                        class="w-full bg-white text-gray-800 border-2 border-primary px-6 py-3 !rounded-button text-base font-medium transition-all duration-300 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-opacity-50"
                        required>
                    <div
                        class="absolute right-4 top-1/2 transform -translate-y-1/2 w-5 h-5 flex items-center justify-center text-gray-400 pointer-events-none">
                        <i class="ri-search-line ri-lg" aria-hidden="true"></i>
                    </div>
                </div>
                <button type="submit"
                    class="bg-primary text-white px-8 py-3 !rounded-button font-medium hover:bg-opacity-90 transition-all duration-300 text-center whitespace-nowrap flex items-center justify-center gap-2">
                    <i class="ri-search-line" aria-hidden="true"></i>
                    <span>Search</span>
                </button>
            </form>

            <div class="mt-12 pt-8 border-t border-gray-200">
                <p class="text-gray-500 mb-4">Looking for something available now? Try these popular options:</p>
                <div class="flex flex-wrap justify-center gap-4">
                    <a href="/category/flower/" class="text-primary hover:underline transition-colors">Fresh Flowers</a>
                    <a href="/tag/luxury/" class="text-primary hover:underline transition-colors">Luxury Collections</a>
                    <a href="/category/planters/" class="text-primary hover:underline transition-colors">Planters</a>
                    <a href="/category/cake/" class="text-primary hover:underline transition-colors">Cake &amp; Hampers</a>
                    <a href="/tag/blooms-of-<?php echo strtolower(date('F')); ?>/"
                        class="text-primary hover:underline transition-colors">Blooms of <?php echo date('F'); ?></a>
                </div>
            </div>
            <div class="mt-8">
                <p class="text-gray-500 text-sm">
                    Need help? Contact our customer service at
                    <a href="tel:+919910744119" class="text-primary hover:underline">+91-9910744119</a>
                </p>
            </div>
        </div>
    </div>
</section>

<?php

include_once 'footer.php';

?>
