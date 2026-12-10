<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2017 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\LimitLoginToIp;

use OCA\LimitLoginToIp\AuditLog\Operation;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\EventDispatcher\IEventListener;
use OCP\User\Events\BeforeUserLoggedInEvent;
use Override;
use Psr\Log\LoggerInterface;

/**
 * @template-implements IEventListener<Event>
 */
final readonly class LoginHookListener implements IEventListener {
	public function __construct(
		private IsRequestAllowed $isRequestAllowed,
		private LoggerInterface $logger,
		private IEventDispatcher $eventDispatcher,
	) {
	}

	#[Override]
	public function handle(Event $event): void {
		if (!$event instanceof BeforeUserLoggedInEvent || ($this->isRequestAllowed)()) {
			return;
		}

		$this->logger->info('Login from {username} was blocked', [
			'username' => $event->getUsername(),
			'backend' => $event->getBackend(),
		]);
		$backend = $event->getBackend();
		$this->eventDispatcher->dispatchTyped(Operation::LoginBlocked->event('Login of %s was blocked by the IP range restriction (Apache backend: %s)', [
			'loginName' => $event->getUsername(),
			'backend' => $backend === null ? null : $backend::class,
		]));
		http_response_code(403);
		exit;
	}
}
