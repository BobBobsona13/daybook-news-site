<?php
namespace News\Core;

/** Ends the work with an answer: a page with a reason, or JSON for a script. */
final class Stop extends \RuntimeException
{
    public function __construct(public readonly int $status, string $why = '', public readonly array $more = []) { parent::__construct($why); }
}
