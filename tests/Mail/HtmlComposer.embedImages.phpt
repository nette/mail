<?php declare(strict_types=1);

/**
 * Test: Nette\Mail\HtmlComposer::embedImages()
 */

use Nette\Mail\{HtmlComposer, Message};
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


test('embedImages() embeds local images and rewrites src to cid:', function () {
	$mail = new Message;
	(new HtmlComposer('<html><body><p>Hi</p><img src="background.png"></body></html>'))
		->embedImages(__DIR__ . '/fixtures')
		->applyTo($mail);

	Assert::match(
		'<html><body><p>Hi</p><img src="cid:%S%@%S%"></body></html>',
		$mail->getHtmlBody(),
	);
});


test('embedImages() leaves [[...]] of a missing file, a non-image or a file outside the base path untouched', function () {
	$html = '<p>[[spoiler]] [[private.key]] [[../HtmlComposer.phpt]] [[../fixtures/background.png]]</p>';
	$mail = new Message;
	(new HtmlComposer($html))
		->embedImages(__DIR__ . '/fixtures')
		->applyTo($mail);

	Assert::same($html, $mail->getHtmlBody());
	Assert::notContains('Content-ID', $mail->generateMessage());
});


test('embedImages() refuses a reference to a file that is neither an image nor a font', function () {
	foreach ([
		'<img src="private.key">',
		'<img src="../fixtures/%70rivate.key">',
		'<body background="private.key">',
		'<p style="background: url(private.key)">',
		'<style>p { background: url(private.key) }</style>',
	] as $html) {
		$mail = new Message;
		Assert::exception(
			fn() => (new HtmlComposer($html))->embedImages(__DIR__ . '/fixtures')->applyTo($mail),
			Nette\InvalidArgumentException::class,
			"File '%a%private.key' is neither an image nor a font (detected as text/%a%), so it cannot be embedded.",
		);
		$mail->setHtmlBody('<p>'); // embedded files are sent only with an HTML body
		Assert::notContains('Content-ID', $mail->generateMessage());
	}
});


test('embedImages() embeds images and fonts, also from outside the base path', function () {
	foreach (['background.png', 'image.svg', 'image.avif', 'font.woff2', 'font.otf'] as $file) {
		$mail = new Message;
		(new HtmlComposer("<style>p { src: url(../fixtures/$file) }</style>"))
			->embedImages(__DIR__ . '/fixtures')
			->applyTo($mail);

		Assert::match('<style>p { src: url(cid:%S%@%S%) }</style>', $mail->getHtmlBody());
	}
});


test('embedImages() recognizes an SVG that starts with a comment', function () {
	$mail = new Message;
	(new HtmlComposer('<img src="commented.svg"> [[commented.svg]]'))
		->embedImages(__DIR__ . '/fixtures')
		->applyTo($mail);

	Assert::match('<img src="cid:%S%@%S%"> cid:%S%@%S%', $mail->getHtmlBody());
	Assert::contains('Content-Type: image/svg+xml', $mail->generateMessage());
});


test('embedImages() reports a missing file as such', function () {
	Assert::exception(
		fn() => (new HtmlComposer('<img src="missing.png">'))->embedImages(__DIR__ . '/fixtures')->applyTo(new Message),
		Nette\IOException::class,
		"Unable to read file '%a%missing.png'.%a%",
	);
});
