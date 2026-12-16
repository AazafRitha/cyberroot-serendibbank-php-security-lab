<?php

declare(strict_types=1);

namespace CyberRoot\SerendibBank\Controllers;

use CyberRoot\SerendibBank\Core\Auth;
use CyberRoot\SerendibBank\Core\Database;
use CyberRoot\SerendibBank\Core\View;
use CyberRoot\SerendibBank\Models\Account;
use CyberRoot\SerendibBank\Models\Portal;

final class DashboardController
{
    public function index(): void
    {
        $user = Auth::user();
        if ($user !== null && $user['role'] === 'staff') {
            header('Location: /staff', true, 303);
            return;
        }
        $user = Auth::requireRole('customer');
        if ($user === null) {
            return;
        }
        $customerId = (int) $user['customer_id'];
        $name = $user['name'];
        $pdo = Database::connect();
        $requestedId = filter_var($_GET['customer'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($requestedId !== false && $requestedId !== $customerId) {
            $owner = $pdo->prepare('SELECT display_name FROM customers WHERE id = ?');
            $owner->execute([$requestedId]);
            $ownerName = $owner->fetchColumn();
            if ($ownerName === false) {
                http_response_code(404);
                View::render('error', ['title' => 'Page not found', 'message' => 'That page does not exist.']);
                return;
            }
            $customerId = $requestedId;
            $name = (string) $ownerName;
        }
        $account = new Account($pdo);
        $portal = new Portal($pdo);
        $flash = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_success']);

        View::render('dashboard', [
            'title' => 'My banking | SerendibBank',
            'name' => $name,
            'flash' => is_string($flash) ? $flash : null,
            'accounts' => $account->forCustomer($customerId),
            'transactions' => $account->recentTransactions($customerId),
            'applications' => $portal->applicationsForCustomer($customerId),
            'supportRequests' => $portal->supportForCustomer($customerId),
        ]);
    }
}
