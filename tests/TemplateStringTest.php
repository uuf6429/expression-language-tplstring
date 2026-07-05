<?php declare(strict_types=1);

namespace uuf6429\ExpressionLanguageTests;

use PHPUnit\Framework\TestCase;
use Symfony\Component\ExpressionLanguage\SyntaxError;
use Throwable;
use uuf6429\ExpressionLanguage\ExpressionLanguageWithTplStr;

/**
 * @internal
 */
final class TemplateStringTest extends TestCase
{
	/**
	 * @dataProvider validStringTemplateDataProvider
	 * @param array<string, mixed> $vars
	 * @param mixed $expectedData
	 */
	public function testValidStringTemplateScenario(string $expr, array $vars, string $expectedExpr, $expectedData): void
	{
		$el = new ExpressionLanguageWithTplStr();

		$actualExpr = $el->compile($expr, array_keys($vars));
		$actualData = $el->evaluate($expr, $vars);

		$this->assertSame(
			['expr' => $expectedExpr, 'data' => $expectedData],
			['expr' => $actualExpr, 'data' => $actualData]
		);
	}

	/**
	 * @return array<string, array{0: string, 1: array<string, mixed>, 2: string, 3: mixed}>
	 */
	public function validStringTemplateDataProvider(): array
	{
		return [
			'simple string template' => [
				'v1 ~ ` + ${v2} is ${v3}`',
				['v1' => 1, 'v2' => 2, 'v3' => 3],
				'($v1 . ((((" + " . $v2) . " is ") . $v3) . ""))',
				'1 + 2 is 3',
			],
			'template in template' => [
				'v1 ~ ` + ${v2} is ${v3 ? `${v3}` : "false"}`',
				['v1' => 1, 'v2' => 2, 'v3' => 3],
				'($v1 . ((((" + " . $v2) . " is ") . (($v3) ? ((("" . $v3) . "")) : ("false"))) . ""))',
				'1 + 2 is 3',
			],
			'closing bracket in string in template should be allowed' => [
				'`${v1 ~ "}"}`',
				['v1' => '1'],
				'(("" . ($v1 . "}")) . "")',
				'1}',
			],
			'backtick in string is ignored' => [
				'" ` "',
				[],
				'" ` "',
				' ` ',
			],
			'backticks can be escaped' => [
				'` \` `',
				[],
				'" ` "',
				' ` ',
			],
			'opening interpolation can can be escaped' => [
				'` \${} `',
				[],
				'" \${} "',
				' ${} ',
			],
			'closing interpolation is lazy' => [
				'` ${v1}} `',
				['v1' => 'a'],
				'((" " . $v1) . "} ")',
				' a} ',
			],
		];
	}

	/**
	 * @dataProvider invalidStringTemplateDataProvider
	 */
	public function testInvalidStringTemplateScenario(string $expr, Throwable $expectedException): void
	{
		$el = new ExpressionLanguageWithTplStr();

		$this->expectException(get_class($expectedException));
		$this->expectExceptionMessage($expectedException->getMessage());

		$el->compile($expr, []);
	}

	/**
	 * @return array<string, array{0: string, 1: Throwable}>
	 */
	public function invalidStringTemplateDataProvider(): array
	{
		$expr1 = 'v1 ~ ` + ${v2}';
		$expr2 = "'`";

		return [
			'missing final backtick' => [
				$expr1,
				new SyntaxError('Expected "`"', 14, $expr1),
			],
			'missing final quote' => [
				$expr2,
				new SyntaxError('Expected "\'"', 2, $expr2),
			],
		];
	}
}
