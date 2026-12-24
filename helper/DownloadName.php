<?php

namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Builds the name the browser saves a downloaded file under: the resource
 * title plus the file extension, instead of the hash Omeka stores the file as
 * (cycle 8, item #6). Only the save name changes; the stored file and its URL
 * stay as they are.
 *
 * The name goes into the download attribute, which browsers honour only for
 * same-origin files. Production serves /files/original/ from the site's own
 * domain (owner, 2026-12-07); behind another origin the browser would keep the
 * stored name, which is the current behaviour.
 *
 * Usage:
 *   $name = $this->plugin('DownloadName')($item->displayTitle(), $mediaTitle, $media->extension());
 *   <a href="…" download<?= $name ? '="' . $escAttr($name) . '"' : '' ?>>
 */
class DownloadName extends AbstractHelper
{
    /** Characters of the name before the extension; file systems allow 255 bytes. */
    public const MAX_BASE_LENGTH = 150;

    /**
     * @param string      $itemTitle  Title of the resource (displayTitle()).
     * @param string|null $mediaTitle Title of the file, only when the resource
     *                                has several; null otherwise.
     * @param string|null $extension  File extension (MediaRepresentation::extension()).
     * @return string|null Null when no usable name remains: keep a bare download attribute.
     */
    public function __invoke(string $itemTitle, ?string $mediaTitle, ?string $extension): ?string
    {
        $extension = strtolower(trim((string) $extension));
        if (!preg_match('/^[a-z0-9]{1,10}$/', $extension)) {
            $extension = '';
        }

        $base = $this->clean($itemTitle);
        if ($base === '') {
            return null;
        }

        $media = $this->clean((string) $mediaTitle);
        if ($media !== ''
            && mb_strtolower($media) !== mb_strtolower($base)
            && !$this->isFileName($media, $extension)
        ) {
            $base .= ' - ' . $media;
        }

        if (mb_strlen($base) > self::MAX_BASE_LENGTH) {
            $base = $this->trimEdges(mb_substr($base, 0, self::MAX_BASE_LENGTH));
        }

        return $extension === '' ? $base : $base . '.' . $extension;
    }

    /** Removes what file systems or the attribute reject and tidies spacing. */
    private function clean(string $text): string
    {
        // Bidirectional controls reorder what the user reads: a right-to-left
        // override in a title can disguise the real extension («…fdp.exe»).
        $text = preg_replace('/[\x{061C}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $text) ?? '';
        // Control characters, line breaks and tabs become spaces.
        $text = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text) ?? '';
        // A colon reads as a separator: «Agua: ciclo» → «Agua - ciclo».
        $text = str_replace(':', ' - ', $text);
        $text = str_replace(['/', '\\'], '-', $text);
        $text = str_replace(['"', '<', '>', '|', '?', '*'], '', $text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return $this->trimEdges($text);
    }

    /** Windows drops trailing dots and spaces; leading or trailing dashes look broken. */
    private function trimEdges(string $text): string
    {
        // Not trim(): it works on bytes, and the no-break space's first byte
        // (0xC2) is also the first byte of «¿», «¡», «º»…
        return preg_replace('/^[\s.\-\x{00A0}]+|[\s.\-\x{00A0}]+$/u', '', $text) ?? '';
    }

    /** Omeka titles a media without a title after its source file name. */
    private function isFileName(string $title, string $extension): bool
    {
        return $extension !== '' && str_ends_with(mb_strtolower($title), '.' . $extension);
    }
}
