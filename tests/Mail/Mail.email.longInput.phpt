<?php declare(strict_types=1);

/**
 * Test: Nette\Mail\Message - parsing of an email address in time linear to its length, even without JIT.
 * @phpIni pcre.jit=0
 */

use Nette\Mail\Message;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


$mail = new Message;
$spaces = str_repeat(' ', 250_000);

$start = hrtime(true);
Assert::exception(
	fn() => $mail->addReplyTo("John$spaces>"),
	Nette\Utils\AssertionException::class,
);
$mail->addReplyTo("John$spaces<john@example.com>");
Assert::true((hrtime(true) - $start) / 1e9 < 2);
Assert::same(['john@example.com' => 'John' . substr($spaces, 1)], $mail->getHeader('Reply-To'));
