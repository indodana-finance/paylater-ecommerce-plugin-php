<?php
/**
 * Sets a new random password for the local shop's admin user and saves it to
 * magentov2/upload/var/dev-admin-password.txt (git-ignored). The shop is reachable through
 * a public tunnel, so it must not keep a guessable password.
 *
 * Usage (inside the php container): php admin-password.php [username]
 */

use Magento\Framework\App\Bootstrap;
use Magento\Framework\App\State;
use Magento\User\Model\UserFactory;

$username = $argv[1] ?? 'admin';

require '/var/www/html/app/bootstrap.php';

$objectManager = Bootstrap::create(BP, $_SERVER)->getObjectManager();
$objectManager->get(State::class)->setAreaCode('adminhtml');

$user = $objectManager->get(UserFactory::class)->create()->loadByUsername($username);
if (!$user->getId()) {
  fwrite(STDERR, "Admin user '{$username}' not found\n");
  exit(1);
}

// Magento requires letters and digits
$password = 'Dev' . bin2hex(random_bytes(8)) . '7';

$user->setPassword($password)->setIsActive(1)->save();

file_put_contents(
  '/var/www/html/var/dev-admin-password.txt',
  "username: {$username}\npassword: {$password}\n"
);

echo "Admin password for '{$username}' reset; saved to magentov2/upload/var/dev-admin-password.txt\n";
