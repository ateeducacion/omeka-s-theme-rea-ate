<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Says whether a resource carries the REA seal (cycle 8, item #2).
 *
 * The seal is not decided here. OERManager derives it on every save (TASK-085,
 * ADR-0027 Q2 and addendum 1): `schema:additionalType` holds the public literal
 * «Recurso educativo abierto» when every public licence is open and there is an
 * author and a rights holder. The theme only reads that value. It never infers
 * the seal from a licence label or URI, so the site and the module cannot
 * disagree.
 *
 * Only literals count: a linked resource whose title happens to match is not
 * the derived value. On the public site value() already leaves private values
 * out, as the seal requires.
 */
class ReaSeal extends AbstractHelper
{
    /** Property and literal written by OERManager (TASK-085). */
    public const TERM = 'schema:additionalType';
    public const LABEL = 'Recurso educativo abierto';

    /**
     * @param object|null $resource An Omeka resource representation.
     */
    public function __invoke($resource): bool
    {
        if ($resource === null) {
            return false;
        }
        foreach ($resource->value(self::TERM, ['all' => true]) ?: [] as $value) {
            if ($value->valueResource() === null && trim((string) $value) === self::LABEL) {
                return true;
            }
        }
        return false;
    }
}
