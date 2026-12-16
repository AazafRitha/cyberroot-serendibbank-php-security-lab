<?php

declare(strict_types=1);

use CyberRoot\SerendibBank\Controllers\DashboardController;
use CyberRoot\SerendibBank\Controllers\HomeController;
use CyberRoot\SerendibBank\Controllers\PagesController;
use CyberRoot\SerendibBank\Controllers\AuthController;
use CyberRoot\SerendibBank\Controllers\TransferController;
use CyberRoot\SerendibBank\Controllers\ApplicationController;
use CyberRoot\SerendibBank\Controllers\SupportController;
use CyberRoot\SerendibBank\Controllers\StaffController;
use CyberRoot\SerendibBank\Controllers\ChatController;
use CyberRoot\SerendibBank\Controllers\BankingController;
use CyberRoot\SerendibBank\Controllers\ApiController;
use CyberRoot\SerendibBank\Controllers\DocumentController;
use CyberRoot\SerendibBank\Controllers\SavingsController;
use CyberRoot\SerendibBank\Controllers\ContactController;
use CyberRoot\SerendibBank\Controllers\SettingsController;
use CyberRoot\SerendibBank\Controllers\ManagementController;
use CyberRoot\SerendibBank\Controllers\SessionController;
use CyberRoot\SerendibBank\Core\Router;
use CyberRoot\SerendibBank\Core\View;
use CyberRoot\SerendibBank\Core\Auth;
use CyberRoot\SerendibBank\Core\ManagementView;

require dirname(__DIR__) . '/app/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self' 'unsafe-inline'; frame-src https://www.openstreetmap.org; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

$managementHost = strtolower(rtrim((string) (getenv('MANAGEMENT_HOST') ?: 'manage.localhost'), '.'));
$requestHost = strtolower(rtrim(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0], '.'));
if ($requestHost === $managementHost) {
    $management = new ManagementController();
    $managementRouter = new Router();
    $managementRouter->get('/', [$management, 'dashboard']);
    $managementRouter->get('/login', [$management, 'showLogin']);
    $managementRouter->post('/login', [$management, 'login']);
    $managementRouter->get('/verify', [$management, 'showOtp']);
    $managementRouter->post('/verify', [$management, 'verifyOtp']);
    $managementRouter->post('/verify/resend', [$management, 'resendOtp']);
    $managementRouter->post('/logout', [$management, 'logout']);
    $managementSessions = new SessionController();
    $managementRouter->get('/sessions', [$managementSessions, 'managementIndex']);
    $managementRouter->post('/sessions/revoke', [$managementSessions, 'managementRevoke']);
    $managementRouter->post('/users/update', [$management, 'updateUser']);
    $managementRouter->post('/users/create', [$management, 'createEmployee']);
    $managementRouter->post('/accounts/status', [$management, 'updateAccount']);
    $managementRouter->post('/accounts/open', [$management, 'openAccount']);
    $managementRouter->post('/transactions/review', [$management, 'reviewTransaction']);
    $managementRouter->post('/ledger/request', [$management, 'requestLedgerEntry']);
    $managementRouter->post('/ledger/decide', [$management, 'decideLedgerEntry']);
    $managementRouter->post('/applications/review', [$management, 'reviewApplication']);
    $managementRouter->post('/support/resolve', [$management, 'resolveSupport']);
    $managementRouter->post('/contact/resolve', [$management, 'resolveContact']);
    try {
        Auth::start();
        $managementRouter->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
    } catch (Throwable $exception) {
        error_log((string) $exception);
        http_response_code(500);
        ManagementView::render('error', ['title' => 'Service unavailable', 'message' => 'Please try again later.']);
    }
    return;
}

$router = new Router();
$router->get('/', [new HomeController(), 'index']);
$router->get('/dashboard', [new DashboardController(), 'index']);
$settings = new SettingsController();
$router->get('/settings', [$settings, 'show']);
$customerSessions = new SessionController();
$router->get('/sessions', [$customerSessions, 'customerIndex']);
$router->post('/sessions/revoke', [$customerSessions, 'customerRevoke']);
$router->post('/settings/profile', [$settings, 'saveProfile']);
$router->post('/settings/preferences', [$settings, 'savePreferences']);
$router->post('/settings/security', [$settings, 'changePassword']);
$pages = new PagesController();
$router->get('/personal', [$pages, 'personal']);
$router->get('/cards', [$pages, 'cards']);
$router->get('/offers', [$pages, 'offers']);
$router->get('/offers/search', [$pages, 'offerSearch']);
$router->get('/digital', [$pages, 'digital']);
$router->get('/digital/continue', [$pages, 'continueToBanking']);
$router->get('/locations', [$pages, 'locations']);
$router->get('/support', [$pages, 'support']);
$router->get('/security-research', [$pages, 'securityResearch']);
$savings = new SavingsController();
$router->get('/savings/calculator', [$savings, 'show']);
$router->post('/savings/calculator', [$savings, 'calculate']);
$contact = new ContactController();
$router->get('/support/contact', [$contact, 'show']);
$router->post('/support/contact', [$contact, 'submit']);
$router->get('/support/track', [$contact, 'track']);
$documents = new DocumentController();
$router->get('/documents', [$documents, 'index']);
$router->get('/documents/view', [$documents, 'view']);
$auth = new AuthController();
$router->get('/login', [$auth, 'showLogin']);
$router->post('/login', [$auth, 'login']);
$router->get('/register', [$auth, 'showRegister']);
$router->post('/register', [$auth, 'register']);
$router->get('/verify', [$auth, 'showOtp']);
$router->post('/verify', [$auth, 'verifyOtp']);
$router->post('/verify/resend', [$auth, 'resendOtp']);
$router->post('/logout', [$auth, 'logout']);
$transfer = new TransferController();
$router->get('/transfer', [$transfer, 'show']);
$router->post('/transfer', [$transfer, 'submit']);
$applications = new ApplicationController();
$router->get('/apply/account', [$applications, 'account']);
$router->post('/apply/account', [$applications, 'submitAccount']);
$router->get('/apply/card', [$applications, 'card']);
$router->post('/apply/card', [$applications, 'submitCard']);
$support = new SupportController();
$router->get('/support/request', [$support, 'show']);
$router->post('/support/request', [$support, 'submit']);
$staff = new StaffController();
$router->get('/staff', [$staff, 'index']);
$router->post('/staff/applications/review', [$staff, 'reviewApplication']);
$router->post('/staff/support/resolve', [$staff, 'resolveSupport']);
$router->post('/staff/contact/resolve', [$staff, 'resolveContact']);
$chat = new ChatController();
$router->get('/chat', [$chat, 'history']);
$router->post('/chat', [$chat, 'reply']);
$router->get('/chat/transcript', [$chat, 'transcript']);
$router->post('/chat/escalate', [$chat, 'escalate']);
$banking = new BankingController();
$router->get('/account', [$banking, 'account']);
$router->get('/statement', [$banking, 'statement']);
$router->get('/locations/search', [$banking, 'branchSearch']);
$router->get('/transfer/repeat', [$banking, 'repeatTransfer']);
$api = new ApiController();
$router->get('/api/v1/accounts/transactions', [$api, 'accountTransactions']);
$router->get('/api/v1/support/requests', [$api, 'supportRequest']);
$router->post('/api/v1/applications/review', [$api, 'reviewApplication']);
$router->get('/api/v1/beneficiaries/lookup', [$api, 'beneficiaryLookup']);
$router->get('/api/v1/contact/profile', [$api, 'contactProfile']);
$router->post('/api/v1/transfers/quick', [$api, 'quickTransfer']);

try {
    Auth::start();
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (PDOException $exception) {
    error_log((string) $exception);
    http_response_code(503);
    View::render('error', ['title' => 'Service unavailable', 'message' => 'Account information is temporarily unavailable.']);
} catch (Throwable $exception) {
    error_log((string) $exception);
    http_response_code(500);
    View::render('error', ['title' => 'Something went wrong', 'message' => 'Please try again.']);
}
