<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * How the theme names the curriculum properties: their labels and the words that
 * count them. One place for the item page and the result cards.
 */
class CurriculumTerms extends AbstractHelper
{
    /** Labels, to translate. */
    private const LABELS = [
        'schema:educationalLevel' => 'Nivel educativo',         // @translate
        'schema:about'            => 'Materia',                 // @translate
        'schema:assesses'         => 'Criterios de evaluación', // @translate
        'schema:teaches'          => 'Saberes básicos',         // @translate
        'lrmi:educationalLevel'   => 'Nivel educativo',         // @translate
        'lrmi:assesses'           => 'Criterios de evaluación', // @translate
        'lrmi:teaches'            => 'Saberes básicos',         // @translate
        'lrmi:educationalUse'     => 'Uso educativo',           // @translate
        'lrmi:educationalRole'    => 'Destinatarios',           // @translate
        'lrmi:timeRequired'       => 'Tiempo estimado',         // @translate
    ];

    /** Terms aligned with a subject (saberes, criterios), with their count words. */
    private const COUNTS = [
        'lrmi:teaches'    => ['%d saber', '%d saberes'],      // @translate
        'schema:teaches'  => ['%d saber', '%d saberes'],
        'lrmi:assesses'   => ['%d criterio', '%d criterios'], // @translate
        'schema:assesses' => ['%d criterio', '%d criterios'],
    ];

    private const SUBJECTS = ['%d materia', '%d materias']; // @translate

    public function __invoke(): self
    {
        return $this;
    }

    /** Untranslated label of a term, or null when the theme has none for it. */
    public function label(string $term): ?string
    {
        return self::LABELS[$term] ?? null;
    }

    /** Whether the term lists saberes or criterios. */
    public function isAligned(string $term): bool
    {
        return isset(self::COUNTS[$term]);
    }

    /**
     * «2 saberes», «1 criterio»; for a term without words of its own, «Label (2)».
     *
     * @param string|null $label Untranslated label for such a term; the term by default.
     */
    public function count(string $term, int $n, ?string $label = null): string
    {
        $words = self::COUNTS[$term] ?? null;

        return $words
            ? $this->sentence($words, $n)
            : $this->getView()->translate($label ?? $term) . ' (' . $n . ')';
    }

    /**
     * What a card holds, for its summary: «1 materia, 2 saberes, 3 criterios».
     *
     * @param array $rows Rows of CurriculumAnchor::alignment().
     */
    public function summary(array $rows): string
    {
        $subjects = 0;
        $totals = [];
        foreach ($rows as $row) {
            $subjects += $row['orphan'] ? 0 : 1;
            foreach ($row['aligned'] ?? [] as $term => $entries) {
                $totals[$term] = ($totals[$term] ?? 0) + count($entries);
            }
        }

        $counts = $subjects ? [$this->sentence(self::SUBJECTS, $subjects)] : [];
        foreach ($totals as $term => $n) {
            $counts[] = $this->count($term, $n);
        }

        return implode(', ', $counts);
    }

    /** @param string[] $words Singular and plural. */
    private function sentence(array $words, int $n): string
    {
        return sprintf($this->getView()->translate($words[$n === 1 ? 0 : 1]), $n);
    }
}
