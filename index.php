<?php
/**
 * Smart Garbage Collection & Inventory Management System
 * Front Controller
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
date_default_timezone_set('Africa/Accra');

// Autoload core
require_once __DIR__ . '/includes/AppConfig.php';
require_once __DIR__ . '/includes/Model.php';
require_once __DIR__ . '/includes/Controller.php';
require_once __DIR__ . '/includes/Router.php';
require_once __DIR__ . '/includes/Auth.php';
require_once __DIR__ . '/includes/Csrf.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/PayrollAccess.php';
require_once __DIR__ . '/includes/PayslipService.php';
require_once __DIR__ . '/includes/PosReceiptService.php';
require_once __DIR__ . '/includes/presentation_analytics.php';
require_once __DIR__ . '/includes/stats.php';
require_once __DIR__ . '/includes/images.php';
require_once __DIR__ . '/includes/ui.php';
require_once __DIR__ . '/includes/pages.php';
require_once __DIR__ . '/includes/RouteOptimizer.php';
require_once __DIR__ . '/includes/ChatbotAiProvider.php';
require_once __DIR__ . '/includes/ChatbotAccountService.php';
require_once __DIR__ . '/includes/ChatbotEngine.php';

ensureBrandImageAssets();

if (is_file(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}
require_once __DIR__ . '/includes/Mailer.php';
require_once __DIR__ . '/includes/SmsService.php';
require_once __DIR__ . '/includes/NotificationDispatcher.php';
require_once __DIR__ . '/includes/InvoiceService.php';

// Models
foreach (glob(__DIR__ . '/models/*.php') as $model) {
    require_once $model;
}

Auth::start();

$router = new Router();

// Public routes
$router->get('home', 'HomeController@index');
$router->get('about', 'PageController@about');
$router->get('faq', 'PageController@faq');
$router->get('contact', 'PageController@contact');
$router->post('contact', 'PageController@contactPost');
$router->get('privacy', 'PageController@privacy');
$router->get('terms', 'PageController@terms');
$router->get('auth/login', 'AuthController@login');
$router->post('auth/login', 'AuthController@loginPost');
$router->get('auth/register', 'AuthController@register');
$router->post('auth/register', 'AuthController@registerPost');
$router->get('auth/confirm', 'AuthController@confirm');
$router->post('auth/confirm', 'AuthController@confirmPost');
$router->get('auth/logout', 'AuthController@logout');
$router->get('auth/recover', 'AuthController@recover');
$router->post('auth/recover', 'AuthController@recoverPost');
$router->get('auth/forgot', 'AuthController@forgot');
$router->post('auth/forgot', 'AuthController@forgotPost');
$router->get('auth/reset', 'AuthController@reset');
$router->post('auth/reset', 'AuthController@resetPost');

// Account
$router->get('account/profile', 'AccountController@profile');
$router->post('account/profile', 'AccountController@profilePost');
$router->post('account/profile/name', 'AccountController@namePost');
$router->post('account/profile/password', 'AccountController@passwordPost');

// Resident
$router->get('resident/dashboard', 'ResidentController@dashboard');
$router->get('resident/schedule', 'ResidentController@schedule');
$router->post('resident/schedule', 'ResidentController@schedulePost');
$router->get('resident/payments', 'ResidentController@payments');
$router->post('resident/payments', 'ResidentController@paymentsPost');
$router->get('resident/feedback', 'ResidentController@feedback');
$router->post('resident/feedback', 'ResidentController@feedbackPost');
$router->get('resident/notifications', 'ResidentController@notifications');
$router->post('resident/notifications/read', 'ResidentController@markNotificationsRead');

// Collector
$router->get('collector/dashboard', 'CollectorController@dashboard');
$router->get('collector/routes', 'CollectorController@routes');
$router->get('collector/scan', 'CollectorController@scan');
$router->post('collector/scan', 'CollectorController@scanPost');
$router->post('collector/pickup', 'CollectorController@updatePickup');
$router->get('collector/payments', 'CollectorController@payments');
$router->get('collector/cash-payment', 'CollectorController@cashPayment');
$router->post('collector/cash-payment', 'CollectorController@cashPaymentPost');
$router->get('collector/reports', 'CollectorController@reports');
$router->post('collector/reports', 'CollectorController@reportsPost');

// Inventory
$router->get('inventory/dashboard', 'InventoryController@dashboard');
$router->get('inventory/bins', 'InventoryController@bins');
$router->post('inventory/bins', 'InventoryController@binsPost');
$router->get('inventory/procurement', 'InventoryController@procurement');
$router->post('inventory/procurement', 'InventoryController@procurementPost');
$router->post('inventory/procurement/status', 'InventoryController@procurementStatusPost');
$router->get('inventory/reports', 'InventoryController@reports');

// Admin
$router->get('admin/dashboard', 'AdminController@dashboard');
$router->get('admin/analytics', 'AdminController@analytics');
$router->get('admin/users', 'AdminController@users');
$router->post('admin/users', 'AdminController@usersPost');
$router->get('admin/routes', 'AdminController@routes');
$router->get('admin/route-optimisation', 'AdminController@routeOptimisation');
$router->post('admin/route-optimisation', 'AdminController@routeOptimisationPost');
$router->get('admin/trucks', 'AdminController@trucks');
$router->get('admin/complaints', 'AdminController@complaints');
$router->post('admin/complaints', 'AdminController@complaintsPost');
$router->get('admin/reports', 'AdminController@reports');
$router->get('admin/logs', 'AdminController@logs');
$router->get('admin/cash-payments', 'AdminController@cashPayments');
$router->get('admin/messages', 'AdminController@messages');
$router->get('admin/messages/view', 'AdminController@messageView');
$router->post('admin/messages', 'AdminController@messagesPost');
$router->get('admin/sms', 'AdminController@sms');
$router->post('admin/sms', 'AdminController@smsPost');
$router->get('admin/chatbot', 'AdminController@chatbot');
$router->post('admin/chatbot', 'AdminController@chatbotPost');
$router->get('admin/settings', 'AdminController@settings');
$router->post('admin/settings', 'AdminController@settingsPost');
$router->get('admin/security', 'AdminController@security');
$router->post('admin/security', 'AdminController@securityPost');
$router->post('admin/routes', 'AdminController@routesPost');

// Finance
$router->get('finance/dashboard', 'FinanceController@dashboard');
$router->get('finance/payments', 'FinanceController@payments');
$router->get('finance/cash-payments', 'FinanceController@cashPayments');
$router->post('finance/verify', 'FinanceController@verifyCash');
$router->post('finance/cash-verify', 'FinanceController@cashVerify');
$router->get('finance/pricing', 'FinanceController@pricing');
$router->post('finance/pricing', 'FinanceController@pricingPost');
$router->get('finance/reports', 'FinanceController@reports');
$router->get('finance/employees', 'EmployeeController@index');
$router->get('finance/employees/create', 'EmployeeController@create');
$router->post('finance/employees/create', 'EmployeeController@createPost');
$router->get('finance/employees/edit', 'EmployeeController@edit');
$router->post('finance/employees/edit', 'EmployeeController@editPost');
$router->get('finance/employees/view', 'EmployeeController@show');
$router->post('finance/employees/status', 'EmployeeController@statusPost');
$router->get('finance/departments', 'EmployeeController@departments');
$router->post('finance/departments', 'EmployeeController@departmentsPost');
$router->get('finance/attendance', 'EmployeeController@attendance');
$router->post('finance/attendance', 'EmployeeController@attendancePost');
$router->get('finance/payroll', 'PayrollController@index');
$router->get('finance/payroll/create', 'PayrollController@create');
$router->post('finance/payroll/create', 'PayrollController@createPost');
$router->get('finance/payroll/edit', 'PayrollController@edit');
$router->post('finance/payroll/edit', 'PayrollController@editPost');
$router->get('finance/payroll/view', 'PayrollController@show');
$router->post('finance/payroll/submit', 'PayrollController@submitPost');
$router->post('finance/payroll/approve', 'PayrollController@decidePost');
$router->post('finance/payroll/pay', 'PayrollController@payPost');
$router->get('finance/payslips', 'PayrollController@payslips');
$router->get('finance/payslip', 'PayrollController@payslip');
$router->get('finance/payslip/pdf', 'PayrollController@payslipPdf');
$router->get('finance/salary-reports', 'PayrollController@reports');
$router->get('finance/salary-settings', 'PayrollController@settings');
$router->post('finance/salary-settings', 'PayrollController@settingsPost');
$router->get('admin/payroll', 'PayrollController@approvals');
$router->get('admin/access-payroll', 'PayrollController@access');
$router->post('admin/access-payroll', 'PayrollController@accessPost');

// Point of Sale
$router->get('pos/dashboard', 'PosController@dashboard');
$router->get('pos/office', 'PosController@office');
$router->post('pos/office', 'PosController@officePost');
$router->get('pos/field', 'PosController@field');
$router->post('pos/field', 'PosController@fieldPost');
$router->get('pos/transactions', 'PosController@transactions');
$router->get('pos/transaction', 'PosController@show');
$router->get('pos/receipt', 'PosController@receipt');
$router->get('pos/receipt/pdf', 'PosController@receiptPdf');
$router->post('pos/verify', 'PosController@verifyPost');
$router->post('pos/refund', 'PosController@refundPost');
$router->get('pos/reconcile', 'PosController@reconcile');
$router->post('pos/reconcile', 'PosController@reconcilePost');
$router->get('pos/reports', 'PosController@reports');
$router->get('pos/reports/csv', 'PosController@reportsCsv');
$router->get('pos/reports/pdf', 'PosController@reportsPdf');
$router->get('pos/catalog', 'PosController@catalog');
$router->post('pos/catalog', 'PosController@catalogPost');
$router->get('pos/settings', 'PosController@settings');
$router->post('pos/settings', 'PosController@settingsPost');
$router->get('pos/audit', 'PosController@audit');

// AJAX / API
$router->get('api/pricing', 'ApiController@pricing');
$router->get('api/export', 'ApiController@export');
$router->get('api/receipt', 'ApiController@receipt');
$router->get('api/invoice', 'ApiController@invoice');
$router->get('api/analytics/export', 'ApiController@analyticsExport');
$router->get('api/chatbot/init', 'ChatbotController@init');
$router->post('api/chatbot/send', 'ChatbotController@send');

$router->dispatch();
