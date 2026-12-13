<?php declare(strict_types=1);

/**
 * Test: Nette\Mail\Message - line breaks in quoted-printable parts.
 * @see https://datatracker.ietf.org/doc/html/rfc2045#section-6.7 (rule #4)
 */

use Nette\Mail\Message;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';

require __DIR__ . '/Mail.php';


test('line breaks of a text body are CRLF, not =0A', function () {
	$mail = new Message;
	$mail->setBody("First line\n" . str_repeat('x', 990) . "\r\nThird line");

	$mailer = new TestMailer;
	$mailer->send($mail);

	Assert::same(Message::EncodingQuotedPrintable, $mail->build()->getEncoding());
	Assert::notContains('=0A', TestMailer::$output);
	Assert::contains("\r\nFirst line\r\nxxx", TestMailer::$output);
	Assert::contains("xxx\r\nThird line", TestMailer::$output);
	foreach (explode("\r\n", TestMailer::$output) as $line) {
		Assert::true(strlen($line) <= Message::LineLength);
	}
});


test('line breaks of an HTML body are CRLF, not =0A', function () {
	$mail = new Message;
	$mail->setHtmlBody("<p>First line\n" . str_repeat('x', 990) . "\r\nThird line</p>");

	$mailer = new TestMailer;
	$mailer->send($mail);

	Assert::notContains('=0A', TestMailer::$output);
	Assert::contains("<p>First line\r\nxxx", TestMailer::$output);
	Assert::contains("xxx\r\nThird line</p>", TestMailer::$output);
});


test('attachments stay byte-exact', function () {
	foreach (['application/octet-stream', 'text/csv'] as $type) {
		$mail = new Message;
		$mail->addAttachment('data', "A\nB\rC\x00", $type)
			->setEncoding(Message::EncodingQuotedPrintable);

		$mailer = new TestMailer;
		$mailer->send($mail);

		Assert::contains("\r\n\r\nA=0AB=0DC=00\r\n", TestMailer::$output);
	}
});
