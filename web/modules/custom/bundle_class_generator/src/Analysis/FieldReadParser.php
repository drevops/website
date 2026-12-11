<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Analysis;

use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;

/**
 * Finds the fields a piece of code reads or writes.
 *
 * It recognises a method call whose first argument is a string literal, such
 * as get('field_x'), set('field_x', ...), hasField('field_x') or the typed
 * readers, and a property fetch of a field_ name, such as $node->field_x.
 * Nullsafe calls and fetches count the same way. Callers keep only the names
 * that are fields of the bundle in question.
 */
final class FieldReadParser {

  /**
   * Methods whose first string argument names a field.
   */
  private const string METHODS = '/^(get|set|hasField|getField[A-Za-z]*)$/';

  /**
   * Lists the field names a method body refers to.
   *
   * @param string $code
   *   The source of 1 or more methods, as they appear in a class body.
   *
   * @return list<string>
   *   The names, in order of first appearance.
   */
  public function parse(string $code): array {
    return $this->find($code, self::METHODS, TRUE);
  }

  /**
   * Lists the field names a method body reads or writes on $this.
   *
   * @param string $code
   *   The source of 1 or more methods, as they appear in a class body.
   *
   * @return list<string>
   *   The names, in order of first appearance.
   */
  public function directReads(string $code): array {
    return $this->find($code, self::METHODS, TRUE, TRUE);
  }

  /**
   * Lists the field names a method body writes through set().
   *
   * @param string $code
   *   The source of 1 or more methods, as they appear in a class body.
   *
   * @return list<string>
   *   The names, in order of first appearance.
   */
  public function writes(string $code): array {
    return $this->find($code, '/^set$/', FALSE);
  }

  /**
   * Lists the field names that matching method calls or fetches name.
   *
   * @param string $code
   *   The source of 1 or more methods.
   * @param string $methods
   *   A pattern for the method names whose first argument names a field.
   * @param bool $fetches
   *   Whether a property fetch of a field_ name counts.
   * @param bool $direct
   *   Whether only calls and fetches on $this count.
   *
   * @return list<string>
   *   The names, in order of first appearance.
   */
  protected function find(string $code, string $methods, bool $fetches, bool $direct = FALSE): array {
    try {
      $statements = new ParserFactory()->createForHostVersion()->parse("<?php\nclass BcgParsed {\n" . $code . "\n}\n") ?? [];
    }
    catch (Error) {
      return [];
    }

    $names = [];

    foreach (new NodeFinder()->find($statements, static fn(Node $node): bool => $node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof PropertyFetch || $node instanceof NullsafePropertyFetch) as $node) {
      $receiver = $node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof PropertyFetch || $node instanceof NullsafePropertyFetch ? $node->var : NULL;

      if ($direct && (!$receiver instanceof Variable || $receiver->name !== 'this')) {
        continue;
      }

      $name = match (TRUE) {
        ($node instanceof MethodCall || $node instanceof NullsafeMethodCall) && !$node->isPartialFunctionApplication() && $node->name instanceof Identifier && preg_match($methods, $node->name->toString()) === 1 && ($node->getArgs()[0]->value ?? NULL) instanceof String_ => $node->getArgs()[0]->value->value,
        $fetches && ($node instanceof PropertyFetch || $node instanceof NullsafePropertyFetch) && $node->name instanceof Identifier && str_starts_with($node->name->toString(), 'field_') => $node->name->toString(),
        default => NULL,
      };

      if (is_string($name) && preg_match('/^[a-z][a-z0-9_]*$/', $name) === 1) {
        $names[$name] = TRUE;
      }
    }

    return array_keys($names);
  }

}
