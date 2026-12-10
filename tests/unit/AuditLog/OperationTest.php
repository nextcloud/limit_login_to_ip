<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\LimitLoginToIp\Tests\Unit\AuditLog;

use OCA\LimitLoginToIp\AuditLog\Operation;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use PHPUnit\Framework\TestCase;

class OperationTest extends TestCase {

	public function testOperationIdsMatchServerFormat(): void {
		foreach (Operation::cases() as $operation) {
			$this->assertMatchesRegularExpression('/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/', $operation->value);
		}
	}

	public function testEventCarriesMessageParametersAndOperation(): void {
		$event = Operation::IpRangesUpdated->event('Message %s', ['allowedRanges' => '10.0.0.0/8']);

		$this->assertSame('Message %s', $event->getLogMessage());
		$this->assertSame(['allowedRanges' => '10.0.0.0/8'], $event->getParameters());
		$this->assertFalse($event->getObfuscateParameters());
		$this->assertOperation(Operation::IpRangesUpdated, $event);
	}

	public function testNullParameterBecomesEmptyString(): void {
		$event = Operation::IpRangesUpdated->event('Message %s', ['allowedRanges' => null]);

		$this->assertSame(['allowedRanges' => ''], $event->getParameters());
	}

	private function assertOperation(Operation $operation, CriticalActionPerformedEvent $event): void {
		if (method_exists($event, 'getOperation')) {
			$this->assertSame($operation->value, $event->getOperation());
		}
	}

}
