<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$route['default_controller'] = 'public/public_site';
// Không dùng controller riêng: mọi lỗi 404 (URL lạ lẫn show_404()) hiện chung trang thân thiện
// application/views/errors/html/error_404.php.
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

// Website public (khách hàng, không đăng nhập) — controller/view/asset đều tách
// riêng thư mục, xem application/controllers/Public/Public_site.php.
// "/" giờ là trang chủ public thay vì dashboard nội bộ; nhân viên vào thẳng /login hoặc /me/dashboard.html.
// Chỉ còn 1 trang duy nhất (one-page landing) — Khu vui chơi/Cà phê/
// Photobooth/Khuyến mãi/Liên hệ đều là section trong trang chủ (anchor #kids,
// #cafe...), không còn route riêng.

// Trang nội bộ (cần đăng nhập) đều nằm dưới tiền tố /me/ — vd. /me/dashboard.html
// (đuôi .html do $config['url_suffix']). Trang public (/, /login,
// /api/*) giữ nguyên không tiền tố. MY_Controller tự redirect URL cũ (thiếu /me/) sang URL mới.
$route['me'] = 'dashboard/index';

// Auth
$route['login'] = 'auth/login';
$route['me/logout'] = 'auth/logout';
$route['me/change-password'] = 'profile/change_password';

// Lương — mọi role xem lương của mình; các route /payroll/admin/* chỉ ADMIN
$route['me/payroll'] = 'payroll/index';
$route['me/payroll/detail'] = 'payroll/detail';
$route['me/payroll/bank-info'] = 'payroll/bank_info';
$route['me/payroll/income'] = 'payroll/my_income';
$route['me/payroll/income/(:num)'] = 'payroll/income/$1';
$route['me/payroll/admin'] = 'payroll/admin';
$route['me/payroll/settings/(:num)'] = 'payroll/settings/$1';
$route['me/payroll/record/(:num)'] = 'payroll/record/$1';
$route['me/payroll/record/(:num)/bonus/add'] = 'payroll/add_bonus/$1';
$route['me/payroll/record/(:num)/bonus/(:num)/delete'] = 'payroll/delete_bonus/$1/$2';
$route['me/payroll/hours/(:num)'] = 'payroll/hours/$1';

// Staff / Cashier / Barista / Admin screens
$route['me/dashboard'] = 'dashboard/index';
$route['me/dashboard/activity'] = 'dashboard/activity';
$route['me/tables'] = 'tables/index';
$route['me/tables/manage'] = 'tables/manage';
$route['me/tables/manage/create'] = 'tables/manage_create';
$route['me/tables/manage/reorder'] = 'tables/manage_reorder';
$route['me/tables/manage/(:num)/edit'] = 'tables/manage_edit/$1';
$route['me/tables/manage/(:num)/delete'] = 'tables/manage_delete/$1';
$route['me/tables/manage/(:num)/reset-status'] = 'tables/manage_reset_status/$1';

$route['me/tables/(:num)'] = 'tables/detail/$1';
$route['me/tables/offers'] = 'tables/offers';
$route['me/tables/(:num)/open'] = 'tables/open/$1';
$route['me/tables/(:num)/transfer'] = 'tables/transfer/$1';
$route['me/tables/(:num)/note'] = 'tables/note/$1';
$route['me/tables/(:num)/merge'] = 'tables/merge/$1';

$route['me/orders'] = 'orders/index';
$route['me/orders/export'] = 'orders/export';
$route['me/orders/(:num)'] = 'orders/detail/$1';
$route['me/orders/(:num)/add-item'] = 'orders/add_item/$1';
$route['me/orders/(:num)/update-item/(:num)'] = 'orders/update_item/$1/$2';
$route['me/orders/(:num)/cancel-item/(:num)'] = 'orders/cancel_item/$1/$2';
$route['me/orders/(:num)/notify'] = 'orders/notify/$1';
$route['me/orders/(:num)/kitchen-history'] = 'orders/kitchen_history/$1';
$route['me/orders/(:num)/price-book'] = 'orders/price_book/$1';
$route['me/orders/(:num)/discount'] = 'orders/discount/$1';
$route['me/orders/(:num)/pay'] = 'orders/pay/$1';
$route['me/orders/(:num)/invoice'] = 'orders/invoice/$1';
$route['me/orders/(:num)/delete'] = 'orders/delete/$1';
$route['me/orders/(:num)/note'] = 'orders/note/$1';
$route['me/orders/(:num)/item-note/(:num)'] = 'orders/item_note/$1/$2';






$route['me/users'] = 'users/index';
$route['me/users/create'] = 'users/create';
$route['me/users/(:num)/edit'] = 'users/edit/$1';
$route['me/users/(:num)/delete'] = 'users/delete/$1';

$route['me/products'] = 'products/index';
$route['me/products/create'] = 'products/create';
$route['me/products/(:num)/edit'] = 'products/edit/$1';
$route['me/products/(:num)/delete'] = 'products/delete/$1';
$route['me/products/import'] = 'products/import';
$route['me/products/next-sku'] = 'products/next_sku';
$route['me/products/import-template'] = 'products/import_template';

$route['me/categories'] = 'categories/index';
$route['me/categories/create'] = 'categories/create';
$route['me/categories/reorder'] = 'categories/reorder';
$route['me/categories/(:num)/products'] = 'categories/products/$1';
$route['me/categories/(:num)/products/reorder'] = 'categories/products_reorder/$1';
$route['me/categories/(:num)/edit'] = 'categories/edit/$1';
$route['me/categories/(:num)/delete'] = 'categories/delete/$1';

// Pha chế — xem công thức không kèm cost, cho nhân viên bar/bếp (khác /recipes của ADMIN)
$route['me/pha-che'] = 'pha_che/index';
$route['me/pha-che/(:num)'] = 'pha_che/view/$1';

$route['me/price-books'] = 'price_books/index';
$route['me/price-books/create'] = 'price_books/create';
$route['me/price-books/(:num)/edit'] = 'price_books/edit/$1';
$route['me/price-books/(:num)/toggle'] = 'price_books/toggle/$1';
$route['me/price-books/(:num)/delete'] = 'price_books/delete/$1';
$route['me/discounts'] = 'discounts/index';
$route['me/discounts/create'] = 'discounts/create';
$route['me/discounts/(:num)/edit'] = 'discounts/edit/$1';
$route['me/discounts/(:num)/toggle'] = 'discounts/toggle/$1';
$route['me/discounts/(:num)/delete'] = 'discounts/delete/$1';
$route['me/recipes'] = 'recipes/index';
$route['me/recipes/create'] = 'recipes/create';
$route['me/recipes/export'] = 'recipes/export';
$route['me/recipes/(:num)/edit'] = 'recipes/edit/$1';
$route['me/recipes/(:num)/delete'] = 'recipes/delete/$1';
$route['me/recipes/(:num)/ingredients/add'] = 'recipes/add_ingredient/$1';
$route['me/recipes/(:num)/ingredients/(:num)/delete'] = 'recipes/delete_ingredient/$1/$2';

// Báo cáo — quyền từng báo cáo gán ở Quản trị → Gán quyền menu (nhóm "Báo cáo"), xem controllers/Reports.php.
$route['me/reports'] = 'reports/index';
$route['me/reports/products'] = 'reports/products';
$route['me/reports/products-export'] = 'reports/products_export';
$route['me/reports/categories'] = 'reports/categories';
$route['me/reports/categories-export'] = 'reports/categories_export';
// Báo cáo doanh thu nhập tay theo tháng (controllers/Revenue_report.php).
$route['me/reports/revenue'] = 'revenue_report/index';
$route['me/reports/revenue/entry'] = 'revenue_report/entry';
// Báo cáo lương năm — chỉ ADMIN (Payroll::year_report tự chặn)
$route['me/reports/salary'] = 'payroll/year_report';

$route['me/cashbook'] = 'cashbook/index';
$route['me/cashbook/save'] = 'cashbook/save';
$route['me/cashbook/export'] = 'cashbook/export';
$route['me/cashbook/(:num)/delete'] = 'cashbook/delete/$1';
$route['me/cashbook/categories'] = 'cashbook/categories';
$route['me/cashbook/categories/save'] = 'cashbook/category_save';
$route['me/cashbook/categories/(:num)/toggle'] = 'cashbook/category_toggle/$1';
$route['me/admin'] = 'admin/index';

// Trang nội dung website (chỉ ADMIN) + thư viện ảnh của trình soạn thảo. Khách xem ở /page/<code>.html.
$route['me/pages'] = 'pages/index';
$route['me/pages/create'] = 'pages/create';
$route['me/pages/images'] = 'pages/images';
$route['me/pages/images/list'] = 'pages/image_list';
$route['me/pages/images/upload'] = 'pages/upload_image';
$route['me/pages/images/delete'] = 'pages/image_delete';
$route['me/pages/(:num)/edit'] = 'pages/edit/$1';
$route['me/pages/(:num)/toggle'] = 'pages/toggle/$1';
$route['me/pages/(:num)/delete'] = 'pages/delete/$1';
$route['page/([a-z0-9-]+)'] = 'public/site_page/show/$1';

// Tin tức (chỉ ADMIN soạn — controllers/News.php dùng chung Pages). Khách xem ở /tin-tuc.html và /tin-tuc/<code>.html.
$route['me/news'] = 'news/index';
$route['me/news/create'] = 'news/create';
$route['me/news/(:num)/edit'] = 'news/edit/$1';
$route['me/news/(:num)/toggle'] = 'news/toggle/$1';
$route['me/news/(:num)/delete'] = 'news/delete/$1';
// Thực đơn cho khách (danh mục + món đang bán, lấy từ Quản trị → Món).
$route['thuc-don'] = 'public/public_site/menu';
$route['tin-tuc'] = 'public/site_page/news_list';
$route['tin-tuc/([a-z0-9-]+)'] = 'public/site_page/news/$1';

// Banner trang chủ (chỉ ADMIN) — băng chuyền ảnh đầu trang chủ.
$route['me/banners'] = 'banners/index';
$route['me/banners/upload'] = 'banners/upload';
$route['me/banners/settings'] = 'banners/settings';
$route['me/banners/(:num)/update'] = 'banners/update/$1';
$route['me/banners/(:num)/toggle'] = 'banners/toggle/$1';
$route['me/banners/(:num)/delete'] = 'banners/delete/$1';
$route['me/banners/(:num)/move/(up|down)'] = 'banners/move/$1/$2';
$route['me/settings'] = 'settings/index';
$route['me/audit-logs'] = 'audit_logs/index';
$route['me/audit-logs/purge'] = 'audit_logs/purge';
$route['me/customer-display'] = 'customer_display/index';
$route['me/customer-display/upload'] = 'customer_display/upload';
$route['me/customer-display/(:num)/toggle'] = 'customer_display/toggle/$1';
$route['me/customer-display/(:num)/move/(up|down)'] = 'customer_display/move/$1/$2';
$route['me/customer-display/(:num)/delete'] = 'customer_display/delete/$1';

// RBAC động — gán menu theo vai trò / cấp thêm cho riêng 1 nhân viên
$route['me/menu-permissions'] = 'menu_permissions/index';
$route['me/menu-permissions/user'] = 'menu_permissions/user';
$route['me/menu-permissions/user/(:num)'] = 'menu_permissions/user/$1';

// Kho hàng (Inventory / Stock)
$route['me/inventory/categories'] = 'inventory_categories/index';
$route['me/inventory/categories/create'] = 'inventory_categories/create';
$route['me/inventory/categories/reorder'] = 'inventory_categories/reorder';
$route['me/inventory/categories/(:num)/edit'] = 'inventory_categories/edit/$1';
$route['me/inventory/categories/(:num)/delete'] = 'inventory_categories/delete/$1';

$route['me/inventory/dispense-points'] = 'dispense_points/index';
$route['me/inventory/dispense-points/create'] = 'dispense_points/create';
$route['me/inventory/dispense-points/(:num)/edit'] = 'dispense_points/edit/$1';
$route['me/inventory/dispense-points/(:num)/delete'] = 'dispense_points/delete/$1';

$route['me/inventory/units'] = 'inventory_units/index';
$route['me/inventory/units/create'] = 'inventory_units/create';
$route['me/inventory/units/(:num)/edit'] = 'inventory_units/edit/$1';
$route['me/inventory/units/(:num)/delete'] = 'inventory_units/delete/$1';

$route['me/inventory/items'] = 'inventory_items/index';
$route['me/inventory/items/create'] = 'inventory_items/create';
$route['me/inventory/items/(:num)/edit'] = 'inventory_items/edit/$1';
$route['me/inventory/items/(:num)/delete'] = 'inventory_items/delete/$1';
$route['me/inventory/items/import'] = 'inventory_items/import';
$route['me/inventory/items/import-template'] = 'inventory_items/import_template';
$route['me/inventory/items/export'] = 'inventory_items/export';
$route['me/inventory/items/print'] = 'inventory_items/print_list';
$route['me/inventory/items/search'] = 'inventory_items/search';
$route['me/inventory/items/by-category'] = 'inventory_items/by_category';
$route['me/inventory/items/next-sku'] = 'inventory_items/next_sku';

$route['me/stock/in'] = 'stock/in';
$route['me/stock/in/import'] = 'stock/in_import';
$route['me/stock/in/import-template'] = 'stock/in_import_template';
$route['me/stock/out'] = 'stock/out';
$route['me/stock/adjust'] = 'stock/adjust';
$route['me/stock/history'] = 'stock/history';
$route['me/stock/history/purge'] = 'stock/purge_history';

// JSON API — nội bộ, cần đăng nhập (MY_Api_Controller)
$route['api/payment'] = 'api_payment/create';
$route['api/tables/status'] = 'api_tables/status';

// API ứng dụng di động/tablet (Flutter) — bearer token, xem Api_auth / Api_pos
$route['api/v1/auth/login']['POST'] = 'api_auth/login';
$route['api/v1/auth/logout']['POST'] = 'api_pos/logout';
$route['api/v1/auth/password']['POST'] = 'api_pos/change_password';
$route['api/v1/me']['GET'] = 'api_pos/me';
$route['api/v1/display/config']['GET'] = 'api_pos/display_config';
$route['api/v1/tables']['GET'] = 'api_pos/tables';
$route['api/v1/tables/(:num)/open']['POST'] = 'api_pos/open_table/$1';
$route['api/v1/tables/(:num)/transfer']['POST'] = 'api_pos/transfer/$1';
$route['api/v1/tables/(:num)/merge']['POST'] = 'api_pos/merge/$1';
$route['api/v1/menu']['GET'] = 'api_pos/menu';
$route['api/v1/price-books']['GET'] = 'api_pos/price_books';
$route['api/v1/discounts']['GET'] = 'api_pos/discounts';
$route['api/v1/offers']['GET'] = 'api_pos/offers';
$route['api/v1/offers']['POST'] = 'api_pos/set_offers';
$route['api/v1/orders/active']['GET'] = 'api_pos/active_orders';
$route['api/v1/orders/history']['GET'] = 'api_pos/order_history';
$route['api/v1/reports/shift']['GET'] = 'api_pos/shift_report';
$route['api/v1/cashbook/receipts']['GET'] = 'api_pos/cashbook_receipts';
$route['api/v1/cashbook/receipts']['POST'] = 'api_pos/create_cashbook_receipt';
$route['api/v1/orders/(:num)']['GET'] = 'api_pos/order/$1';
$route['api/v1/orders/(:num)']['PATCH'] = 'api_pos/update_order/$1';
$route['api/v1/orders/(:num)/items']['POST'] = 'api_pos/add_items/$1';
$route['api/v1/orders/(:num)/items/(:num)']['PATCH'] = 'api_pos/update_item/$1/$2';
$route['api/v1/orders/(:num)/items/(:num)']['DELETE'] = 'api_pos/delete_item/$1/$2';
$route['api/v1/orders/(:num)/notify']['POST'] = 'api_pos/notify/$1';
$route['api/v1/orders/(:num)/kitchen-history']['GET'] = 'api_pos/kitchen_history/$1';
$route['api/v1/orders/(:num)/pay']['POST'] = 'api_pos/pay/$1';

// Telegram bot webhook (public, secret-token based — see application/config/telegram.php)
$route['telegram/webhook'] = 'telegram_webhook/handle';

// Các trang nội bộ khác chưa khai báo route riêng: /me/<controller>/<method>/...
// Phải đặt CUỐI file — đứng trước thì nuốt mất các route me/... khai báo sau nó.
$route['me/(.+)'] = '$1';
