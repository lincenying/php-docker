<?php
require LCY_ROOT . 'inc/view.php';
require LCY_ROOT . 'inc/archive.php';

$routeVars = (isset($routeVars) && is_array($routeVars)) ? $routeVars : [];
$id        = route_int($routeVars, 'id');
$listPage  = route_int($routeVars, 'page', 1);
if ($listPage < 1) {
    $listPage = 1;
} elseif ($listPage > 100000) {
    $listPage = 100000;
}
$row = archive_row($id);
if ($row === null) {
    http_response_code(404);
    render_404('没有找到这篇文章。');
}

$title            = (string) ($row['c_title'] ?? '详情');
$row['c_content'] = archive_html($row);

render_page('detail.twig', [
    'global'   => view_global(),
    'router'   => $routeVars ?? [],
    'seo'      => [
        'title'   => $title,
        'keyword' => $title,
        'desc'    => $title,
    ],
    'row'      => $row,
    'listPage' => $listPage,
]);
release_resources();
exit;
