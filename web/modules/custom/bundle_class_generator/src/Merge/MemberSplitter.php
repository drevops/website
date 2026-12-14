<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Merge;

use PhpParser\Comment\Doc;
use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Const_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use PhpParser\ParserFactory;

/**
 * Splits a PHP file holding 1 class, interface or trait into members.
 *
 * A member is an import, the docblock, the attributes, the declaration, 1
 * implemented interface, or 1 statement of the body: a trait use, a constant,
 * a property or a method. Member keys stay the same while the text changes,
 * so 2 versions of a file can be compared member by member.
 */
final class MemberSplitter {

  /**
   * Splits code into members.
   *
   * @return \Drupal\bundle_class_generator\Merge\Members|null
   *   The members, or NULL when the code does not parse, does not hold
   *   exactly 1 class, interface or trait in 1 namespace, or groups imports.
   */
  public function split(string $code): ?Members {
    try {
      $statements = new ParserFactory()->createForHostVersion()->parse($code) ?? [];
    }
    catch (Error) {
      return NULL;
    }

    $namespaces = array_values(array_filter($statements, static fn(Node $node): bool => $node instanceof Namespace_));

    if (count($namespaces) !== 1 || !$namespaces[0]->name instanceof Name) {
      return NULL;
    }

    $namespace = $namespaces[0];
    $classes = array_values(array_filter($namespace->stmts, static fn(Node $node): bool => $node instanceof ClassLike));

    if (count($classes) !== 1 || !$classes[0]->name instanceof Identifier) {
      return NULL;
    }

    // A grouped import has no member key, so the file merges as a whole.
    if (array_filter($namespace->stmts, static fn(Node $node): bool => $node instanceof GroupUse) !== []) {
      return NULL;
    }

    $class = $classes[0];
    $ranges = [];
    $imports_at = $namespace->name->getEndFilePos() + 2;

    foreach ($namespace->stmts as $statement) {
      if ($statement instanceof Use_) {
        $names = array_map(static fn(UseItem $item): string => $item->name->toString() . ($item->alias instanceof Identifier ? ' as ' . $item->alias->toString() : ''), $statement->uses);
        $start = $this->memberStart($code, $statement->getStartFilePos());
        $ranges['import ' . implode(', ', $names)] = [$start, $statement->getEndFilePos() + 1];
        $imports_at = $statement->getEndFilePos() + 1;
      }
    }

    $doc = $class->getDocComment();

    if ($doc instanceof Doc) {
      $ranges['doc'] = [$this->memberStart($code, $doc->getStartFilePos()), $doc->getEndFilePos() + 1];
    }

    $declaration_start = $class->getStartFilePos();

    if ($class->attrGroups !== []) {
      $last = $class->attrGroups[array_key_last($class->attrGroups)];
      $start = $this->memberStart($code, $class->attrGroups[0]->getStartFilePos());
      $ranges['attributes'] = [$start, $last->getEndFilePos() + 1];
      $declaration_start = max($declaration_start, $last->getEndFilePos() + 1);
      $declaration_start += strspn($code, " \t\r\n", $declaration_start);
    }

    $parents = match (TRUE) {
      $class instanceof Class_ => $class->extends instanceof Name ? [$class->extends] : [],
      $class instanceof Interface_ => $class->extends,
      default => [],
    };
    $declaration_end = ($parents === [] ? $class->name->getEndFilePos() : $parents[array_key_last($parents)]->getEndFilePos()) + 1;
    $ranges['declaration'] = [$declaration_start, $declaration_end];
    $implements_at = $declaration_end;
    $interfaces = $class instanceof Class_ ? $class->implements : [];
    $separator = ', ';

    foreach ($interfaces as $index => $interface) {
      $ranges['implements ' . $interface->toString()] = [$interface->getStartFilePos(), $interface->getEndFilePos() + 1];
      $implements_at = $interface->getEndFilePos() + 1;

      if ($index === 1) {
        $previous = $interfaces[0]->getEndFilePos() + 1;
        $separator = substr($code, $previous, $interface->getStartFilePos() - $previous);
      }
    }

    foreach ($class->stmts as $index => $statement) {
      $key = match (TRUE) {
        $statement instanceof TraitUse => 'trait ' . implode(', ', array_map(static fn(Name $name): string => $name->toString(), $statement->traits)),
        $statement instanceof ClassConst => 'const ' . implode(', ', array_map(static fn(Const_ $const): string => $const->name->toString(), $statement->consts)),
        $statement instanceof Property => 'property ' . implode(', ', array_map(static fn(PropertyItem $item): string => $item->name->toString(), $statement->props)),
        $statement instanceof ClassMethod => 'method ' . $statement->name->toString(),
        default => 'statement ' . $index,
      };
      $start = $statement->getStartFilePos();

      foreach ($statement->getComments() as $comment) {
        $start = min($start, $comment->getStartFilePos());
      }

      $ranges[$key] = [$this->memberStart($code, $start), $statement->getEndFilePos() + 1];
    }

    return new Members($code, $ranges, $imports_at, $implements_at, $interfaces !== [], $separator, $this->memberStart($code, $class->getEndFilePos()));
  }

  /**
   * Finds where a member starting at a position begins.
   *
   * A member includes its indentation, but not code that shares its line.
   */
  protected function memberStart(string $code, int $position): int {
    $line_start = $this->lineStart($code, $position);

    return trim(substr($code, $line_start, $position - $line_start)) === '' ? $line_start : $position;
  }

  /**
   * Finds the start of the line holding a position.
   */
  protected function lineStart(string $code, int $position): int {
    $newline = strrpos(substr($code, 0, $position), "\n");

    return $newline === FALSE ? 0 : $newline + 1;
  }

}
