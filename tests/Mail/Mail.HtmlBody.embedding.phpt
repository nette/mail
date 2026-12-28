<?php

/**
 * Test: Nette\Mail\Message::setHtmlBody() embeds only images and fonts.
 */

declare(strict_types=1);

use Nette\Mail\Message;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


test('[[...]] of a missing file, a non-image or a file outside the base path is left as text', function () {
	$html = '<p>[[spoiler]] [[private.key]] [[../Mail.php]] [[../fixtures/background.png]]</p>';
	$mail = new Message;
	$mail->setHtmlBody($html, __DIR__ . '/fixtures');

	Assert::same($html, $mail->getHtmlBody());
	Assert::notContains('Content-ID', $mail->generateMessage());
});


test('a reference to a file that is neither an image nor a font is refused', function () {
	foreach ([
		'<img src="private.key">',
		'<img src="../fixtures/%70rivate.key">',
		'<body background="private.key">',
		'<p style="background: url(private.key)">',
		'<style>p { background: url(private.key) }</style>',
	] as $html) {
		$mail = new Message;
		Assert::exception(function () use ($mail, $html) {
			$mail->setHtmlBody($html, __DIR__ . '/fixtures');
		}, Nette\InvalidArgumentException::class, "File '%a%private.key' is neither an image nor a font (detected as text/%a%), so it cannot be embedded.");

		$mail->setHtmlBody('<p>'); // embedded files are sent only with an HTML body
		Assert::notContains('Content-ID', $mail->generateMessage());
	}
});


test('images and fonts are embedded, by a reference also from outside the base path', function () {
	foreach (['background.png', 'image.svg', 'commented.svg', 'image.avif', 'font.woff2', 'font.otf'] as $file) {
		$mail = new Message;
		$mail->setHtmlBody("<img src=\"../fixtures/$file\">", __DIR__ . '/fixtures');
		Assert::match('<img src="cid:%S%@%S%">', $mail->getHtmlBody());
	}
});


test('[[...]] embeds an image inside the base path', function () {
	$mail = new Message;
	$mail->setHtmlBody('[[background.png]] [[commented.svg]]', __DIR__ . '/fixtures');
	Assert::match('cid:%S%@%S% cid:%S%@%S%', $mail->getHtmlBody());
	Assert::contains('Content-Type: image/svg+xml', $mail->generateMessage());
});


test('a missing file is reported as such', function () {
	Assert::exception(function () {
		(new Message)->setHtmlBody('<img src="missing.png">', __DIR__ . '/fixtures');
	}, Nette\IOException::class, "Unable to read file '%a%missing.png'.%a%");
});
