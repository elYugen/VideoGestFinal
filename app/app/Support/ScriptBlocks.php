<?php

namespace App\Support;

/**
 * Découpe un script en blocs pour le prompteur.
 *
 * Conventions d'écriture (toutes facultatives) :
 *  - une ligne « # Titre » marque une section (intro, partie 2…) ;
 *  - une ligne entièrement entre crochets « [plan serré] » est une indication de tournage,
 *    affichée en retrait et jamais lue ;
 *  - une ligne vide sépare deux paragraphes.
 */
final class ScriptBlocks
{
    public const TEXT = 'text';

    public const SECTION = 'section';

    public const DIRECTION = 'direction';

    /**
     * @return list<array{type: string, text: string}>
     */
    public static function parse(?string $script): array
    {
        $blocks = [];
        $paragraph = [];

        $flush = function () use (&$blocks, &$paragraph): void {
            if ($paragraph !== []) {
                $blocks[] = ['type' => self::TEXT, 'text' => implode("\n", $paragraph)];
                $paragraph = [];
            }
        };

        foreach (preg_split('/\R/u', (string) $script) as $line) {
            $line = trim($line);

            if ($line === '') {
                $flush();
            } elseif (preg_match('/^#+\s*(.+)$/u', $line, $matches) === 1) {
                $flush();
                $blocks[] = ['type' => self::SECTION, 'text' => $matches[1]];
            } elseif (preg_match('/^\[(.+)\]$/u', $line, $matches) === 1) {
                $flush();
                $blocks[] = ['type' => self::DIRECTION, 'text' => trim($matches[1])];
            } else {
                $paragraph[] = $line;
            }
        }

        $flush();

        return $blocks;
    }

    /** Nombre de mots réellement lus (sections et indications exclues). */
    public static function spokenWordCount(?string $script): int
    {
        return collect(self::parse($script))
            ->where('type', self::TEXT)
            ->sum(fn (array $block): int => preg_match_all('/\S+/u', $block['text']));
    }
}
