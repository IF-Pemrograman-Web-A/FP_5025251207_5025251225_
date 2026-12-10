<?php
declare(strict_types=1);

return [
    ['GET', '~^/api/health$~', static fn (Request $request) => ApiController::health()],

    ['GET', '~^/api/auth/me$~', static fn (Request $request) => ApiController::authMe()],
    ['POST', '~^/api/auth/register$~', static fn (Request $request) => ApiController::register($request)],
    ['POST', '~^/api/auth/login$~', static fn (Request $request) => ApiController::login($request)],
    ['POST', '~^/api/auth/logout$~', static fn (Request $request) => ApiController::logout()],

    ['GET', '~^/api/categories$~', static fn (Request $request) => ApiController::categories()],
    ['GET', '~^/api/products$~', static fn (Request $request) => ApiController::products($request)],
    ['GET', '~^/api/admin/categories$~', static fn (Request $request) => ApiController::adminCategories()],
    ['POST', '~^/api/admin/categories$~', static fn (Request $request) => ApiController::createCategory($request)],
    ['PATCH', '~^/api/admin/categories/(\d+)$~', static fn (Request $request, string $id) => ApiController::updateCategory($request, (int) $id)],
    ['DELETE', '~^/api/admin/categories/(\d+)$~', static fn (Request $request, string $id) => ApiController::archiveCategory((int) $id)],
    ['POST', '~^/api/admin/categories/(\d+)/restore$~', static fn (Request $request, string $id) => ApiController::restoreCategory((int) $id)],

    ['GET', '~^/api/admin/products$~', static fn (Request $request) => ApiController::adminProducts()],
    ['POST', '~^/api/admin/products$~', static fn (Request $request) => ApiController::createProduct($request)],
    ['PATCH', '~^/api/admin/products/(\d+)$~', static fn (Request $request, string $id) => ApiController::updateProduct($request, (int) $id)],
    ['POST', '~^/api/admin/products/(\d+)$~', static fn (Request $request, string $id) => ApiController::updateProduct($request, (int) $id)],
    ['DELETE', '~^/api/admin/products/(\d+)$~', static fn (Request $request, string $id) => ApiController::archiveProduct((int) $id)],
    ['POST', '~^/api/admin/products/(\d+)/restore$~', static fn (Request $request, string $id) => ApiController::restoreProduct((int) $id)],

    ['GET', '~^/api/cart$~', static fn (Request $request) => ApiController::cart()],
    ['POST', '~^/api/cart/items$~', static fn (Request $request) => ApiController::addCartItem($request)],
    ['PATCH', '~^/api/cart/items/(\d+)$~', static fn (Request $request, string $id) => ApiController::updateCartItem($request, (int) $id)],
    ['DELETE', '~^/api/cart/items/(\d+)$~', static fn (Request $request, string $id) => ApiController::removeCartItem((int) $id)],

    ['GET', '~^/api/orders$~', static fn (Request $request) => ApiController::orders()],
    ['POST', '~^/api/orders/checkout$~', static fn (Request $request) => ApiController::checkout($request)],
    ['POST', '~^/api/orders/(\d+)/pay$~', static fn (Request $request, string $id) => ApiController::payOrder((int) $id)],
    ['GET', '~^/api/admin/orders$~', static fn (Request $request) => ApiController::adminOrders()],
    ['PATCH', '~^/api/admin/orders/(\d+)$~', static fn (Request $request, string $id) => ApiController::updateOrder($request, (int) $id)],
];
