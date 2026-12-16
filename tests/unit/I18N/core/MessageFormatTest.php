<?php

namespace Prado\Test\Unit\I18N\core;

use PHPUnit\Framework\TestCase;
use Prado\I18N\core\IMessageSource;
use Prado\I18N\core\MessageFormat;

/**
 * An IMessageSource that serves fixed catalogues from memory and records its calls.
 */
class MessageFormatMemorySource implements IMessageSource
{
	/** @var array catalogue => (variant => messages) */
	public array $catalogues = [];

	/** @var string[] the catalogues load() received. */
	public array $loaded = [];

	/** @var string[] the messages append() received. */
	public array $appended = [];

	public bool $loadResult = true;

	private array $_current = [];

	public function load($catalogue = 'messages')
	{
		$this->loaded[] = $catalogue;
		$this->_current = $this->catalogues[$catalogue] ?? [];
		return $this->loadResult;
	}

	public function read()
	{
		return $this->_current;
	}

	public function save($catalogue = 'messages')
	{
		return false;
	}

	public function append($message)
	{
		$this->appended[] = $message;
	}

	public function delete($message, $catalogue = 'messages')
	{
		return false;
	}

	public function update($text, $target, $comments, $catalogue = 'messages')
	{
		return false;
	}

	public function catalogues()
	{
		return array_keys($this->catalogues);
	}

	public function setCulture($culture)
	{
	}

	public function getCulture()
	{
		return 'en';
	}
}

class MessageFormatTest extends TestCase
{
	private MessageFormatMemorySource $_source;

	protected function setUp(): void
	{
		$this->_source = new MessageFormatMemorySource();
		$this->_source->catalogues = [
			'messages' => [
				'messages.xml' => [
					'Bye' => ['Goodbye', '1', ''],
				],
			],
		];
	}

	public function testFormatComparesTheSourceStrictly()
	{
		$this->_source->catalogues['messages'] = ['m' => ['10' => ['ten', '1', '']]];
		$format = new MessageFormat($this->_source);
		$this->assertSame('1e1', $format->format('1e1'));
		$this->assertSame('10.0', $format->format('10.0'));
		$this->assertSame('ten', $format->format('10'));
	}

	public function testFormatTranslatesToZero()
	{
		$this->_source->catalogues['messages'] = ['m' => ['none' => ['0', '1', ''], 'nil' => '0']];
		$format = new MessageFormat($this->_source);
		$this->assertSame('0', $format->format('none'));
		$this->assertSame('0', $format->format('nil'));
	}

	public function testFormatWithAFailedCatalogue()
	{
		$this->_source->loadResult = false;
		$format = new MessageFormat($this->_source);
		$format->setUntranslatedPS(['[', ']']);
		$this->assertSame('[Bye]', $format->format('Bye'));
		$this->assertSame(['Bye'], $this->_source->appended);
	}

	public function testFormatWithNullArguments()
	{
		$this->assertSame('Goodbye', (new MessageFormat($this->_source))->format('Bye', null));
	}
}
