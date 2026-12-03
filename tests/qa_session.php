<?php
declare(strict_types=1);

// A redirect calls exit(0); an unfinished regression must still fail the runner.
$qaFinished = false;
register_shutdown_function(static function () use (&$qaFinished): void {
    if (!$qaFinished) {
        fwrite(STDERR, "FAIL database regression exited before its final assertion.\n");
        exit(1);
    }
});

function qa_sign_in(string $username): void
{
    $account = rows('SELECT u.*, e.employment_status FROM users u
                    LEFT JOIN employees e ON e.id = u.employee_id WHERE u.username = ?', [$username])[0] ?? null;
    if (!$account || !account_can_login($account)) {
        throw new RuntimeException('The required QA account is unavailable.');
    }
    $_SESSION = ['user_id' => $account['id'], 'auth_version' => account_auth_version($account)];
    if ((current_user()['id'] ?? null) !== $account['id']) {
        throw new RuntimeException('QA session does not match the current authentication contract.');
    }
}
