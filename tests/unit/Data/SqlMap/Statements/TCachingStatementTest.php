<?php

namespace Prado\Test\Unit\Data\SqlMap\Statements;

use Prado\Data\SqlMap\Statements\TCachingStatement;
use Prado\Data\SqlMap\Statements\TMappedStatement;

class TCachingStatementTest extends \PHPUnit\Framework\TestCase
{
	public function testExecuteInsertDelegatesToTheMappedStatement()
	{
		$mapped = $this->createMock(TMappedStatement::class);
		$mapped->expects($this->once())->method('executeInsert')->with('connection', ['id' => 1])->willReturn(7);
		$this->assertSame(7, (new TCachingStatement($mapped))->executeInsert('connection', ['id' => 1]));
	}

	public function testExecuteUpdateDelegatesToTheMappedStatement()
	{
		$mapped = $this->createMock(TMappedStatement::class);
		$mapped->expects($this->once())->method('executeUpdate')->with('connection', ['id' => 1])->willReturn(1);
		$this->assertSame(1, (new TCachingStatement($mapped))->executeUpdate('connection', ['id' => 1]));
	}
}
