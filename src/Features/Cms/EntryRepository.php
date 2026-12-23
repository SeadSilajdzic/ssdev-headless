<?php

namespace Ssdev\Headless\Features\Cms;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Ssdev\Headless\Features\Cms\Criteria\FilterByStatus;
use Ssdev\Headless\Support\Records\RecordCriteria;
use Ssdev\Headless\Support\Records\RecordPaginator;
use Ssdev\Headless\Support\Records\SortRecords;

final class EntryRepository
{
    public function __construct(private RecordPaginator $paginator) {}

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return LengthAwarePaginator<int, Entry>
     */
    public function paginate(EntryType $type, array $criteria, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->paginator->paginate($this->query($type)->with('author'), $criteria, $perPage);
    }

    /**
     * @return LengthAwarePaginator<int, Entry> newest first
     */
    public function paginatePublished(EntryType $type, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->paginator->paginate($this->query($type)->with('cover'), [new FilterByStatus(EntryStatus::Published), new SortRecords('published_at', SortRecords::DESCENDING)], $perPage);
    }

    /**
     * @return Collection<int, Entry> published pages with a place in the menu
     */
    public function menu(): Collection
    {
        return $this->published(EntryType::Page)->whereNotNull('menu_position')->orderBy('menu_position')->orderBy('title')->get(['id', 'title', 'slug']);
    }

    public function findOrFail(EntryType $type, int|string $id): Entry
    {
        return $this->query($type)->with(['author', 'cover'])->findOrFail($id);
    }

    public function findBySlugOrFail(EntryType $type, string $slug): Entry
    {
        return $this->query($type)->with('cover')->where('slug', $slug)->firstOrFail();
    }

    public function findPublishedOrFail(EntryType $type, string $slug): Entry
    {
        return $this->published($type)->with('cover')->where('slug', $slug)->firstOrFail();
    }

    /**
     * Also in older versions, as someone may bring them back.
     */
    public function uses(Media $media): bool
    {
        return Entry::query()->where('cover_id', $media->id)->exists()
            || $this->mentions(Entry::query(), $media)
            || $this->mentions(Revision::query(), $media);
    }

    /**
     * Markdown has several ways to write an image, so every mention of its number counts.
     *
     * @param  Builder<Entry>|Builder<Revision>  $texts
     */
    private function mentions(Builder $texts, Media $media): bool
    {
        return $texts->where('body', 'like', "%media:{$media->id}%")->toBase()->pluck('body')
            ->contains(fn (string $body) => preg_match("/media:{$media->id}(?!\d)/", $body) === 1);
    }

    /**
     * @return Builder<Entry>
     */
    private function published(EntryType $type): Builder
    {
        return (new FilterByStatus(EntryStatus::Published))->apply($this->query($type));
    }

    /**
     * @return Builder<Entry>
     */
    private function query(EntryType $type): Builder
    {
        return Entry::query()->where('type', $type);
    }
}
