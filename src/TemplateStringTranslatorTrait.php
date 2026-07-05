<?php declare(strict_types=1);

namespace uuf6429\ExpressionLanguage;

use LogicException;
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
		 * @var string $IN_ESC_STR
		 */
		static $IN_NUL = '-', $IN_DQS = '"', $IN_SQS = "'", $IN_TPL = '`', $IN_EXP = '$', $IN_ESC = '\\', $IN_ESC_STR = '\\_STR';

		if ($expression instanceof Expression) {
			return $expression;
		}

		$tokens = preg_split('/(`|\\$\\{|}|"|\'|\\\\)/', $expression, -1, PREG_SPLIT_DELIM_CAPTURE);
		if ($tokens === false) {
			throw new LogicException(sprintf('Failed to split expression into tokens: %s', $expression)); // @codeCoverageIgnore
		}
		$stateStack = [$IN_NUL];
		$stateStackDepth = 1;
		$result = '';

		foreach ($tokens as $token) {
			$currState = $stateStack[$stateStackDepth - 1];

			switch (true) {
				// @codeCoverageIgnoreStart
				case $stateStackDepth === 0:
					throw new LogicException(sprintf('Unexpected end of state stack for expression: %s', $expression));
				// @codeCoverageIgnoreEnd

				//<editor-fold desc="Handle Template Escaping">

				case $currState === $IN_TPL && $token === '\\':
					$stateStack[$stateStackDepth++] = $IN_ESC;
					break;

				case $currState === $IN_ESC:
					if ($token !== '') {
						unset($stateStack[$stateStackDepth--]);
						$result .= $token;
					}
					break;

				//</editor-fold>

				//<editor-fold desc="Handle String Escaping">

				case ($currState === $IN_DQS || $currState === $IN_SQS) && $token === '\\':
					$stateStack[$stateStackDepth++] = $IN_ESC_STR;
					$result .= $token;
					break;

				case $currState === $IN_ESC_STR:
					if ($token !== '') {
						unset($stateStack[$stateStackDepth--]);
						$result .= $token;
					}
					break;

				//</editor-fold>

				//<editor-fold desc="Handle Literal Strings">

				case ($currState !== $IN_TPL && $currState !== $IN_DQS && $currState !== $IN_SQS && ($token === '"' || $token === "'")):
					$stateStack[$stateStackDepth++] = $token === '"' ? $IN_DQS : $IN_SQS;
					$result .= $token;
					break;

				case (($token === '"' && $currState === $IN_DQS) || ($token === "'" && $currState === $IN_SQS)) :
					unset($stateStack[$stateStackDepth--]);
					$result .= $token;
					break;

				//</editor-fold>

				//<editor-fold desc="Handle Template Strings">

				case ($token === '`' && $currState !== $IN_TPL && $currState !== $IN_DQS && $currState !== $IN_SQS) :
					$stateStack[$stateStackDepth++] = $IN_TPL;
					$result .= '("';
					break;

				case ($token === '`' && $currState === $IN_TPL) :
					unset($stateStack[$stateStackDepth--]);
					$result .= '")';
					break;

				//</editor-fold>

				//<editor-fold desc="Handle Template Expr">

				case ($token === '${' && $currState === $IN_TPL) :
					$stateStack[$stateStackDepth++] = $IN_EXP;
					$result .= '" ~ (';
					break;

				case ($token === '}' && $currState === $IN_EXP) :
					unset($stateStack[$stateStackDepth--]);
					$result .= ') ~ "';
					break;

				//</editor-fold>

				default:
					$result .= $token;
			}
		}

		if ($stateStackDepth > 1) {
			$reverse = [$IN_DQS => '"', $IN_SQS => "'", $IN_TPL => '`', $IN_EXP => '}'];
			$top = $stateStack[$stateStackDepth - 1];
			if ($top === $IN_ESC || $top === $IN_ESC_STR) {
				$top = $stateStack[$stateStackDepth - 2] ?? $top;
			}
			$expected = $reverse[$top] ?? $top;
			throw new SyntaxError(sprintf('Expected "%s".', $expected), strlen($expression), $expression);
		}

		return $result;
	}
}
