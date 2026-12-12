<?php

namespace App\Services\Posts;

use App\Contracts\PetPost;
use ArrayIterator;
use Countable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use IteratorAggregate;
use Traversable;

/**
 * What a search found, and how much it had to look at to find it.
 *
 * Coat colour is judged after the database has had its say, so the number of
 * cases the query returned and the number the searcher ends up seeing are two
 * different facts — the search screen shows both when a moderator turns the
 * filter breakdown on.
 *
 * @implements IteratorAggregate<int, PetPost&Model>
 */
final class PetPostResults implements Countable, IteratorAggregate
{
    /**
     * @param  Collection<int, PetPost&Model>  $posts  Cases that matched every filter.
     * @param  int  $scanned  Cases the database returned, before coat colour.
     */
    public function __construct(
        public readonly Collection $posts,
        public readonly int $scanned,
    ) {}

    public function count(): int
    {
        return $this->posts->count();
    }

    /**
     * @return Traversable<int, PetPost&Model>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->posts->all());
    }
}
