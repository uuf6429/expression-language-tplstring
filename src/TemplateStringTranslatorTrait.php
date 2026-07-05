<?php declare(strict_types=1);

namespace uuf6429\ExpressionLanguage;

use LogicException;
use SplStack;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\ExpressionLanguage\SyntaxError;

trait TemplateStringTranslatorTrait
{
	/**
	 * @deprecated To be removed, use {@see processTemplateStrings()} instead.
	 * @codeCoverageIgnore
	 */
	private function translateTplToEl(string $expression): string
	{
		trigger_deprecation('uuf6429/expression-language-tplstring', '2.1.0', '"%s" is deprecated, use "processTemplateStrings" instead.', __METHOD__);

		return $this->processTemplateStrings($expression);
	}

	/**
	 * @param Expression|string $expression
	 * @return ($expression is string ? string : Expression)
	 * @deprecated To be removed, use {@see processTemplateStrings()} instead.
	 * @codeCoverageIgnore
	 */
	private function convertExpression($expression)
	{
		trigger_deprecation('uuf6429/expression-language-tplstring', '2.1.0', '"%s" is deprecated, use "processTemplateStrings" instead.', __METHOD__);

		return $this->processTemplateStrings($expression);
	}

	/**
	 * @param Expression|string $expression
	 * @return ($expression is string ? string : Expression)
	 * @api
	 */
	private function processTemplateStrings($expression)
	{
		/**
		 * @var string $IN_NUL
		 * @var string $IN_DQS
		 * @var string $IN_SQS
		 * @var string $IN_TPL
		 * @var string $IN_EXP
		 * @var string $IN_ESC
		 */
		static $IN_NUL = '-', $IN_DQS = '"', $IN_SQS = "'", $IN_TPL = '`', $IN_EXP = '$', $IN_ESC = '\\';

		if ($expression instanceof Expression) {
			return $expression;
		}

		$tokens = preg_split('/(`|\\$\\{|}|"|\'|\\\\)/', $expression, -1, PREG_SPLIT_DELIM_CAPTURE);
		if ($tokens === false) {
			throw new LogicException(sprintf('Failed to split expression into tokens: %s', $expression)); // @codeCoverageIgnore
		}
		/** @var SplStack<string> $stateStack */
		$stateStack = new SplStack();
		$stateStack->push($IN_NUL);
		$result = '';

		foreach ($tokens as $token) {
			$currState = $stateStack->top();

			switch (true) {
				// @codeCoverageIgnoreStart
				case $stateStack->count() === 0:
					throw new LogicException(sprintf('Unexpected end of state stack for expression: %s', $expression));
				// @codeCoverageIgnoreEnd

				//<editor-fold desc="Handle Template Escaping">

				case $currState === $IN_TPL && $token === '\\':
					$stateStack->push($IN_ESC);
					break;

				case $currState === $IN_ESC && $token !== '':
					$stateStack->pop();
					$result .= $token;
					break;

				//</editor-fold>

				//<editor-fold desc="Handle Literal Strings">

				case ($currState !== $IN_TPL && $currState !== $IN_DQS && $currState !== $IN_SQS && ($token === '"' || $token === "'")):
					$stateStack->push($token === '"' ? $IN_DQS : $IN_SQS);
					$result .= $token;
					break;

				case (($token === '"' && $currState === $IN_DQS) || ($token === "'" && $currState === $IN_SQS)) :
					$stateStack->pop();
					$result .= $token;
					break;

				//</editor-fold>

				//<editor-fold desc="Handle Template Strings">

				case ($token === '`' && $currState !== $IN_TPL && $currState !== $IN_DQS && $currState !== $IN_SQS) :
					$stateStack->push($IN_TPL);
					$result .= '("';
					break;

				case ($token === '`' && $currState === $IN_TPL) :
					$stateStack->pop();
					$result .= '")';
					break;

				//</editor-fold>

				//<editor-fold desc="Handle Template Expr">

				case ($token === '${' && $currState === $IN_TPL) :
					$stateStack->push($IN_EXP);
					$result .= '" ~ (';
					break;

				case ($token === '}' && $currState === $IN_EXP) :
					$stateStack->pop();
					$result .= ') ~ "';
					break;

				//</editor-fold>

				default:
					$result .= $token;
			}
		}

		if ($stateStack->count() !== 1) {
			$reverse = [$IN_DQS => '"', $IN_SQS => "'", $IN_TPL => '`', $IN_EXP => '}'];
			$top = $stateStack->top();
			$expected = $reverse[$top] ?? $top;
			throw new SyntaxError(sprintf('Expected "%s".', $expected), strlen($expression), $expression);
		}

		return $result;
	}
}
