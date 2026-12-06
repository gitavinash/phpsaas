<?php

if (defined('TOTAL_PAGE') && TOTAL_PAGE > 1) :
    $pageNo = defined('PAGE_NO') ? max(1, (int) PAGE_NO) : 1;
    $totalPage = (int) TOTAL_PAGE;

    $extraParams = [];
    if (!empty($_GET['sort'])) $extraParams['sort'] = (string) $_GET['sort'];
    if (!empty($_GET['tab'])) $extraParams['tab'] = (string) $_GET['tab'];
    if (!empty($_GET['q'])) $extraParams['q'] = (string) $_GET['q'];

    $buildPageUrl = function (int $p) use ($extraParams): string {
        $params = array_merge($extraParams, ['page' => $p]);
        return BASE_URL . '?' . http_build_query($params);
    };
?>
<nav class="eb-pagination" aria-label="Pagination">
    <?php if ($pageNo > 1) : ?>
        <a href="<?php echo htmlspecialchars($buildPageUrl($pageNo - 1), ENT_QUOTES, 'UTF-8'); ?>"
           class="eb-page-link" rel="prev" aria-label="Previous page">
            <?php echo eb_icon('chevron-left', 'eb-icon-sm'); ?>
        </a>
    <?php endif; ?>

    <?php
    $startPage = max(1, $pageNo - 2);
    $endPage = min($totalPage, $pageNo + 2);
    for ($i = $startPage; $i <= $endPage; $i++) :
        $isActive = ($i === $pageNo);
    ?>
        <a href="<?php echo htmlspecialchars($buildPageUrl($i), ENT_QUOTES, 'UTF-8'); ?>"
           class="eb-page-link<?php echo $isActive ? ' is-active' : ''; ?>"
           <?php echo $isActive ? 'aria-current="page"' : ''; ?>>
            <?php echo $i; ?>
        </a>
    <?php endfor; ?>

    <?php if ($pageNo < $totalPage) : ?>
        <a href="<?php echo htmlspecialchars($buildPageUrl($pageNo + 1), ENT_QUOTES, 'UTF-8'); ?>"
           class="eb-page-link" rel="next" aria-label="Next page">
            <?php echo eb_icon('chevron-right', 'eb-icon-sm'); ?>
        </a>
    <?php endif; ?>
</nav>
<?php endif; ?>
