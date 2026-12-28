<?php declare(strict_types=1);

/**
 * This file is part of the Nette Framework (https://nette.org)
 * Copyright (c) 2004 David Grudl (https://davidgrudl.com)
 */

namespace Nette\Mail;

use Nette;


/**
 * Sends emails via the PHP internal mail() function.
 */
class SendmailMailer implements Mailer
{
	public string $commandArgs = '';
	private ?Signer $signer = null;
	private bool $envelopeSender = true;


	public function setSigner(Signer $signer): static
	{
		$this->signer = $signer;
		return $this;
	}


	/**
	 * Sets whether to use the envelope sender (-f option) in the mail command.
	 */
	public function setEnvelopeSender(bool $state = true): static
	{
		$this->envelopeSender = $state;
		return $this;
	}


	/**
	 * Sends email.
	 * @throws SendException
	 */
	public function send(Message $mail): void
	{
		if (!function_exists('mail')) {
			throw new SendException('Unable to send email: mail() has been disabled.');
		}

		$tmp = clone $mail;
		$tmp->setHeader('Subject', null);
		$tmp->setHeader('To', null);

		$data = $this->signer
			? $this->signer->generateSignedMessage($tmp)
			: $tmp->generateMessage();
		$parts = explode(Message::EOL . Message::EOL, $data, 2);

		$cmd = $this->commandArgs;
		if (
			$this->envelopeSender
			&& ($from = $mail->getFrom())
			&& self::isShellSafe($sender = (string) key($from))
		) {
			$cmd .= ' -f' . $sender;
		}

		$args = [
			(string) $mail->getEncodedHeader('To'),
			(string) $mail->getEncodedHeader('Subject'),
			$parts[1],
			$parts[0],
			$cmd,
		];

		$res = Nette\Utils\Callback::invokeSafe('mail', $args, function (string $message) use (&$info): void {
			$info = ": $message";
		});
		if ($res === false) {
			throw new SendException("Unable to send email$info.");
		}
	}


	/**
	 * mail() escapes the extra parameters with escapeshellcmd(), which keeps spaces and paired quotes,
	 * so an otherwise valid address with a quoted local part could inject further sendmail options.
	 */
	private static function isShellSafe(string $address): bool
	{
		return (bool) preg_match('#^[a-z0-9_.+=-]+@[a-z0-9.-]+$#Di', $address);
	}
}
