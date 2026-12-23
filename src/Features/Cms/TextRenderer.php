<?php

namespace Ssdev\Headless\Features\Cms;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\Query;

/**
 * Turns the Markdown of an entry into HTML that is safe to show: HTML in the text is shown as text.
 */
final class TextRenderer
{
    private const MAX_NESTING = 50;

    private const MEDIA = '/^media:(\d{1,18})$/';

    public function __construct(
        private MediaRepository $media,
        private MediaLibrary $library,
    ) {}

    public function toHtml(?string $markdown): string
    {
        if ($markdown === null) {
            return '';
        }

        $environment = new Environment(['html_input' => 'escape', 'allow_unsafe_links' => false, 'max_nesting_level' => self::MAX_NESTING]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new GithubFlavoredMarkdownExtension);
        $environment->addEventListener(DocumentParsedEvent::class, fn (DocumentParsedEvent $event) => $this->resolveImages($event->getDocument()));

        return (new MarkdownConverter($environment))->convert($markdown)->getContent();
    }

    /**
     * Texts refer to images by number, so they survive a new domain or disk.
     */
    private function resolveImages(Node $document): void
    {
        $references = [];

        foreach ((new Query)->where(Query::type(Image::class))->findAll($document) as $image) {
            if ($image instanceof Image && preg_match(self::MEDIA, $image->getUrl(), $matches) === 1) {
                $references[] = [$image, (int) $matches[1]];
            }
        }

        $found = $this->media->findMany(array_values(array_unique(array_column($references, 1))));

        foreach ($references as [$image, $id]) {
            $media = $found->get($id);

            if ($media === null) {
                $image->detach();

                continue;
            }

            $image->setUrl($this->library->url($media));

            if (! $image->hasChildren() && $media->alt !== null) {
                $image->appendChild(new Text($media->alt));
            }
        }
    }
}
