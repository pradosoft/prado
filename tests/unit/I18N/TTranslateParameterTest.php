<?php

namespace Prado\Test\Unit\I18N;

use PHPUnit\Framework\TestCase;
use Prado\Exceptions\TConfigurationException;
use Prado\I18N\TTranslateParameter;
use Prado\Test\Unit\Harness\Traits\TOutputBufferRestorationTrait;

class TTranslateParameterTest extends TestCase
{
	use TOutputBufferRestorationTrait;

	protected function setUp(): void
	{
		$this->saveOutputBufferLevel();
	}

	protected function tearDown(): void
	{
		$this->restoreOutputBufferLevel();
	}

	public function testKeyIsRequired(): void
	{
		$parameter = new TTranslateParameter();
		try {
			$parameter->getKey();
			$this->fail('Expected TConfigurationException.');
		} catch (TConfigurationException $e) {
			$this->assertSame('translateparameter_key_required', $e->getErrorCode());
		}
		$parameter->setKey('name');
		$this->assertSame('name', $parameter->getKey());
	}
}
