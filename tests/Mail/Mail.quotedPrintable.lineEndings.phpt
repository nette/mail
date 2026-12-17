<?php

/**
 * Test: Nette\Mail\Message - a quoted-printable text body keeps CRLF hard line breaks.
 * @see https://datatracker.ietf.org/doc/html/rfc2045#section-6.7 (rule #4)
 */

declare(strict_types=1);

use Nette\Mail\Message;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';

require __DIR__ . '/Mail.php';


// A line longer than 989 chars forces the quoted-printable encoding.
test('text body line breaks become CRLF, not =0A', function () {
	$mail = new Message;
	$mail->setFrom('doe@example.com');
	$mail->addTo('jane@example.com');
	$mail->setBody("First line\n" . str_repeat('x', 990) . "\nThird line");

	$mailer = new TestMailer;
	$mailer->send($mail);

	$body = preg_split('#\r\n\r\n#', TestMailer::$output, 2)[1];

	Assert::same(Message::EncodingQuotedPrintable, $mail->build()->getEncoding());
	// RFC 2045 §6.7: a line break in a text body must be a CRLF, not an encoded =0A
	Assert::notContains('=0A', $body);
	Assert::contains("First line\r\n", $body);
	Assert::contains("\r\nThird line", $body);
	// soft line breaks keep every transport line within the limit
	foreach (explode("\r\n", $body) as $line) {
		Assert::true(strlen($line) <= Message::LineLength);
	}
});


// Binary attachments stay byte-exact: a 0x0A inside them must still encode as =0A.
test('binary quoted-printable part keeps =0A for raw LF bytes', function () {
	$mail = new Message;
	$mail->setFrom('doe@example.com');
	$mail->addTo('jane@example.com');
	$mail->addAttachment('data.bin', "A\nB", 'application/octet-stream')
		->setEncoding(Message::EncodingQuotedPrintable);

	$mailer = new TestMailer;
	$mailer->send($mail);

	Assert::contains("A=0AB", TestMailer::$output);
});
