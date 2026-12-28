<?php declare(strict_types=1);

/**
 * Test: Nette\Mail\SendmailMailer passes the sender to the command line of mail() only when it stays one argument.
 * @phpIni disable_functions=mail
 */

use Nette\Mail\Message;
use Nette\Mail\SendmailMailer;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


if (function_exists('mail')) {
	Tester\Environment::skip('Function mail() is not disabled, run the test by the runner');
} else {
	function mail(string $to, string $subject, string $message, string $headers, string $params): bool
	{
		$GLOBALS['cmd'] = $params;
		return true;
	}
}


function commandFor(string $from, bool $envelopeSender = true): string
{
	$mail = new Message;
	$mail->setFrom($from);
	$mail->addTo('jane@example.com');
	(new SendmailMailer)->setEnvelopeSender($envelopeSender)->send($mail);
	return $GLOBALS['cmd'];
}


// an ordinary address becomes the envelope sender
Assert::same(' -fdoe@example.com', commandFor('doe@example.com'));
Assert::same(' -fjohn.doe+tag@mail.example.com', commandFor('John Doe <john.doe+tag@mail.example.com>'));

// a VERP/BATV return path with '=' is shell-safe and still passed
Assert::same(' -fbounce+jane=example.org@example.com', commandFor('bounce+jane=example.org@example.com'));

// a valid address with a quoted local part would add arguments of its own
Assert::same('', commandFor('"x\" -oQ/tmp/ -X/tmp/mail.log y"@example.com'));
Assert::same('', commandFor('"a b"@example.com'));

// characters with a meaning for the shell are not passed either
Assert::same('', commandFor('a`b@example.com'));
Assert::same('', commandFor('a$b@example.com'));

// the sender is not passed when disabled
Assert::same('', commandFor('doe@example.com', envelopeSender: false));
