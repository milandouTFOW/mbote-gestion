<?php
/**
 * Petit calculateur de pagination.
 */
declare(strict_types=1);

namespace App\Core;

final class Paginator
{
    public int $total;
    public int $parPage;
    public int $page;
    public int $pages;
    public int $offset;

    public function __construct(int $total, int $parPage = 10, ?int $page = null)
    {
        $this->total = max(0, $total);
        $this->parPage = max(1, $parPage);
        $this->pages = max(1, (int) ceil($this->total / $this->parPage));
        $this->page = min($this->pages, max(1, (int) ($page ?? 1)));
        $this->offset = ($this->page - 1) * $this->parPage;
    }

    public function from(): int
    {
        return $this->total === 0 ? 0 : $this->offset + 1;
    }

    public function to(): int
    {
        return min($this->total, $this->offset + $this->parPage);
    }

    /** Numéros de pages à afficher (avec 0 pour « … »). @return int[] */
    public function window(int $around = 2): array
    {
        $out = [];
        for ($i = 1; $i <= $this->pages; $i++) {
            if ($i === 1 || $i === $this->pages || abs($i - $this->page) <= $around) {
                $out[] = $i;
            } elseif (end($out) !== 0) {
                $out[] = 0;
            }
        }
        return $out;
    }
}
