<?php

namespace Prado\Test\Unit\Data\SqlMap\Configuration;

use Prado\Data\SqlMap\Configuration\TInlineParameterMapParser;
use Prado\Data\SqlMap\DataMapper\TSqlMapConfigurationException;
use Prado\Data\SqlMap\DataMapper\TSqlMapUndefinedException;

class TInlineParameterMapParserTest extends \PHPUnit\Framework\TestCase
{
	private const SCOPE = ['file' => 'map.xml', 'node' => 'insertAccount'];

	public function testParseReadsTheAttributes()
	{
		$result = (new TInlineParameterMapParser())->parse('INSERT INTO t VALUES (#id,dbType=Int#, #name,nullValue=a=b#)', self::SCOPE);
		$this->assertSame('INSERT INTO t VALUES (?, ?)', $result['sql']);
		$this->assertSame('id', $result['parameters'][0]->getProperty());
		$this->assertSame('Int', $result['parameters'][0]->getDbType());
		$this->assertSame('a=b', $result['parameters'][1]->getNullValue());
	}

	public function testAttributeWithoutValueThrows()
	{
		try {
			(new TInlineParameterMapParser())->parse('SELECT * FROM t WHERE id = #id,dbType#', self::SCOPE);
			$this->fail('An attribute without a value was accepted.');
		} catch (TSqlMapConfigurationException $e) {
			$this->assertSame('sqlmap_inline_property_value_required', $e->getErrorCode());
			$this->assertStringContainsString("'dbType'", $e->getMessage());
		}
	}

	public function testUnknownAttributeThrows()
	{
		$this->expectException(TSqlMapUndefinedException::class);
		(new TInlineParameterMapParser())->parse('SELECT * FROM t WHERE id = #id,colour=red#', self::SCOPE);
	}
}
