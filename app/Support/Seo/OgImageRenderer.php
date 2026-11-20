<?php

namespace App\Support\Seo;

use App\Models\MediaAsset;
use App\Support\Media\MediaKind;
use App\Support\Settings\Settings;
use GdImage;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * SEO-ONP-007: the branded 1200 × 630 share image of an entity that has no cover — a teal brand
 * gradient, the light logo (or the site name when the logo is an SVG, which GD cannot draw), a coral
 * accent and the title in Manrope 700, at most two lines. English text only (Manrope has no Bengali).
 */
final class OgImageRenderer
{
    public const int WIDTH = 1200;

    public const int HEIGHT = 630;

    private const int MARGIN = 80;

    private const int TITLE_SIZE = 64;

    private const int TITLE_LEADING = 82;

    /** @var array{0: int, 1: int, 2: int} teal-900 */
    private const array TOP = [1, 52, 60];

    /** @var array{0: int, 1: int, 2: int} teal-700 */
    private const array BOTTOM = [5, 90, 102];

    /**
     * @return string JPEG bytes
     */
    public function render(string $title, ?string $overline = null): string
    {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);

        if ($image === false) {
            throw new RuntimeException('GD could not create the share image.');
        }

        $this->gradient($image);
        $this->brand($image);

        $white = (int) imagecolorallocate($image, 255, 255, 255);
        $coral = (int) imagecolorallocate($image, 236, 107, 81);
        $soft = (int) imagecolorallocate($image, 189, 227, 234);
        $lines = $this->wrap($title, self::WIDTH - 2 * self::MARGIN);
        $top = self::HEIGHT - 96 - (count($lines) - 1) * self::TITLE_LEADING - self::TITLE_SIZE;

        imagefilledrectangle($image, self::MARGIN, $top - 70, self::MARGIN + 64, $top - 65, $coral);

        if ($overline !== null && $overline !== '') {
            imagettftext($image, 22, 0, self::MARGIN, $top - 22, $soft, self::font(), mb_strtoupper($overline));
        }

        foreach ($lines as $index => $line) {
            imagettftext($image, self::TITLE_SIZE, 0, self::MARGIN, $top + self::TITLE_SIZE + $index * self::TITLE_LEADING, $white, self::font(), $line);
        }

        ob_start();
        imagejpeg($image, null, 90);

        return (string) ob_get_clean();
    }

    public static function font(): string
    {
        return resource_path('fonts/Manrope-Bold.ttf');
    }

    /** Top-to-bottom blend of the two brand teals. */
    private function gradient(GdImage $image): void
    {
        for ($y = 0; $y < self::HEIGHT; $y++) {
            $t = $y / (self::HEIGHT - 1);
            $channel = fn (int $index): int => min(255, max(0, (int) round(self::TOP[$index] + (self::BOTTOM[$index] - self::TOP[$index]) * $t)));
            $color = (int) imagecolorallocate($image, $channel(0), $channel(1), $channel(2));

            imageline($image, 0, $y, self::WIDTH - 1, $y, $color);
        }
    }

    /** The light logo when it is a raster image, else the site name as a wordmark. */
    private function brand(GdImage $image): void
    {
        $logo = $this->logo();

        if ($logo !== null) {
            $height = 52;
            $width = max(1, (int) round(imagesx($logo) * $height / max(1, imagesy($logo))));

            imagealphablending($image, true);
            imagecopyresampled($image, $logo, self::MARGIN, 64, 0, 0, $width, $height, imagesx($logo), imagesy($logo));

            return;
        }

        $white = (int) imagecolorallocate($image, 255, 255, 255);

        imagettftext($image, 30, 0, self::MARGIN, 108, $white, self::font(), (string) Settings::group('general')['site_name']);
    }

    private function logo(): ?GdImage
    {
        $id = Settings::group('general')['logo_light'] ?? null;
        $asset = $id === null ? null : MediaAsset::query()->with('media')->find((int) $id);
        $media = $asset?->file();

        if ($asset === null || $media === null || $asset->kind !== MediaKind::Image) {
            return null;
        }

        $bytes = Storage::disk($media->disk)->get($media->getPathRelativeToRoot());
        $logo = $bytes === null ? false : @imagecreatefromstring($bytes);

        if ($logo === false) {
            return null;
        }

        imagesavealpha($logo, true);

        return $logo;
    }

    /**
     * Greedy word wrap to the given pixel width, two lines at most; the last line ends in "…" if the
     * title is longer.
     *
     * @return list<string>
     */
    private function wrap(string $title, int $maxWidth): array
    {
        $words = preg_split('/\s+/u', trim($title), -1, PREG_SPLIT_NO_EMPTY) ?: [''];
        $lines = [];
        $line = '';

        foreach ($words as $index => $word) {
            $try = $line === '' ? $word : "{$line} {$word}";

            if ($line !== '' && $this->width($try) > $maxWidth) {
                $lines[] = $line;
                $line = $word;

                if (count($lines) === 2) {
                    $line = '';
                    $lines[1] = $this->fit(trim($lines[1].' '.implode(' ', array_slice($words, $index))), $maxWidth);

                    break;
                }

                continue;
            }

            $line = $try;
        }

        if ($line !== '') {
            $lines[] = $this->fit($line, $maxWidth);
        }

        return array_slice($lines, 0, 2);
    }

    /** The text cut so it fits the width, with "…" when it had to be shortened. */
    private function fit(string $text, int $maxWidth): string
    {
        if ($this->width($text) <= $maxWidth) {
            return $text;
        }

        while ($text !== '' && $this->width($text.'…') > $maxWidth) {
            $text = mb_substr($text, 0, -1);
        }

        return rtrim($text).'…';
    }

    private function width(string $text): int
    {
        $box = imagettfbbox(self::TITLE_SIZE, 0, self::font(), $text);

        return $box === false ? 0 : abs($box[2] - $box[0]);
    }
}
