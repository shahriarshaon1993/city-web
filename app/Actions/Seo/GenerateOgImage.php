<?php

namespace App\Actions\Seo;

use App\Actions\Activity\LogActivity;
use App\Actions\Media\SyncMediaUsages;
use App\Actions\Media\UploadMedia;
use App\Models\Location;
use App\Models\MediaAsset;
use App\Models\MediaFolder;
use App\Models\Post;
use App\Models\Project;
use App\Models\SeoMeta;
use App\Support\Media\UploadPurpose;
use App\Support\Seo\OgImageRenderer;
use App\Support\Settings\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * SEO-ONP-007: an entity that goes live with no cover gets a branded 1200 × 630 share image, made
 * with GD and stored as a library item (folder "Share images") in its SEO panel's share-image slot, so
 * every page, the admin and the media usages treat it like a chosen image.
 *
 * It never replaces an image an editor chose. A generated image is renewed when the title changed and
 * removed as soon as the entity has a cover of its own. The conversions (including the `og` crop) run
 * on the `media` queue like any upload; until then the site's default share image is used.
 */
final class GenerateOgImage
{
    /** The media custom property that marks an image as made here (and remembers its title). */
    public const string MARKER = 'generated_og';

    public const string FOLDER = 'Share images';

    public function __construct(
        private readonly OgImageRenderer $renderer,
        private readonly UploadMedia $uploadMedia,
        private readonly SyncMediaUsages $syncMediaUsages,
        private readonly LogActivity $logActivity,
    ) {}

    /**
     * @return MediaAsset|null the generated image now in use; null when the entity needs none
     */
    public function handle(Post|Project|Location $entity): ?MediaAsset
    {
        [$title, $overline, $hasOwnImage] = $this->subject($entity);

        /** @var SeoMeta|null $meta */
        $meta = $entity->seoMeta()->first();
        $current = $meta?->ogImage()->with('media')->first();
        $marker = $current === null ? null : $current->file()?->getCustomProperty(self::MARKER);

        if ($current !== null && $marker === null) {
            return null;
        }

        if ($hasOwnImage) {
            if ($current !== null) {
                $this->detach($entity, $current);
            }

            return null;
        }

        if ($current !== null && ($marker['title'] ?? null) === $title) {
            return $current;
        }

        $asset = $this->create($title, $overline);

        DB::transaction(function () use ($entity, $asset, $current): void {
            $entity->seoMeta()->updateOrCreate([], ['og_image_asset_id' => $asset->id]);
            $this->syncMediaUsages->handle($entity, 'seo_og', [$asset->id]);

            if ($current !== null) {
                $current->forceDelete();
            }
        });

        $this->logActivity->handle('seo', 'og_image_generated', 'Share image generated', null, $entity, ['title' => $title]);

        return $asset;
    }

    /**
     * @return array{0: string, 1: string, 2: bool} title, overline, has a cover of its own
     */
    private function subject(Post|Project|Location $entity): array
    {
        return match (true) {
            $entity instanceof Post => [$entity->title, $entity->category->name ?? 'News', $entity->cover_asset_id !== null],
            $entity instanceof Project => [$entity->name, 'Project', $entity->cover_asset_id !== null],
            default => [$entity->name, 'Area', $entity->hero_asset_id !== null],
        };
    }

    private function create(string $title, string $overline): MediaAsset
    {
        $path = tempnam(sys_get_temp_dir(), 'og');
        File::put($path, $this->renderer->render($title, $overline));

        try {
            $upload = new UploadedFile($path, 'share-image.jpg', 'image/jpeg', null, true);
            $asset = $this->uploadMedia->handle(null, $upload, UploadPurpose::Library, $this->folder()->id);
        } finally {
            File::delete($path);
        }

        $asset->forceFill([
            'title' => "Share image – {$title}",
            'alt' => $title.' – '.Settings::group('general')['site_name'],
        ])->save();

        $asset->file()?->setCustomProperty(self::MARKER, ['title' => $title])->save();

        return $asset;
    }

    private function folder(): MediaFolder
    {
        return MediaFolder::query()->firstOrCreate(
            ['parent_id' => null, 'name' => self::FOLDER],
            ['sort_order' => (int) MediaFolder::query()->whereNull('parent_id')->max('sort_order') + 1],
        );
    }

    /** The entity has a cover now: its own image wins, so the generated one goes. */
    private function detach(Post|Project|Location $entity, MediaAsset $generated): void
    {
        DB::transaction(function () use ($entity, $generated): void {
            $entity->seoMeta()->update(['og_image_asset_id' => null]);
            $this->syncMediaUsages->handle($entity, 'seo_og', []);
            $generated->forceDelete();
        });
    }
}
