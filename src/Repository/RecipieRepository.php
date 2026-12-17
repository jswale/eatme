<?php

namespace App\Repository;

use App\Entity\Category;
use App\Entity\Ingredient;
use App\Entity\Recipie;
use App\Entity\Tag;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

class RecipieRepository extends ServiceEntityRepository
{
    public const PER_PAGE = 12;
    public const QUICK = 30;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Recipie::class);
    }

    public function latest(int $page): array
    {
        return $this->paginate($this->createQueryBuilder('r'), $page);
    }

    public function byCategory(Category $category, int $page): array
    {
        return $this->paginate($this->createQueryBuilder('r')->where('r.category = :category')->setParameter('category', $category), $page);
    }

    public function byTag(Tag $tag, int $page): array
    {
        return $this->paginate($this->createQueryBuilder('r')->where(':tag MEMBER OF r.tags')->setParameter('tag', $tag), $page);
    }

    public function byUser(User $user, int $page): array
    {
        return $this->paginate($this->createQueryBuilder('r')->where('r.user = :user')->setParameter('user', $user), $page);
    }

    public function byText(string $text, int $page): array
    {
        $qb = $this->createQueryBuilder('r')
            ->leftJoin('r.ingredientGroups', 'ig')->leftJoin('ig.ingredients', 'i')
            ->leftJoin('r.stepGroups', 'sg')->leftJoin('sg.steps', 's')
            ->where('r.name LIKE :text OR r.description LIKE :text OR i.name LIKE :text OR s.description LIKE :text')
            ->setParameter('text', '%'.$text.'%')
            ->distinct();

        return $this->paginate($qb, $page);
    }

    /**
     * @param string[] $includes every one of them must be an ingredient
     * @param string[] $excludes none of them may be an ingredient
     */
    public function byIngredients(Category $category, array $includes, array $excludes, int $page): array
    {
        $qb = $this->createQueryBuilder('r')->where('r.category = :category')->setParameter('category', $category);
        foreach (['EXISTS' => $includes, 'NOT EXISTS' => $excludes] as $operator => $names) {
            foreach ($names as $name) {
                $n = \count($qb->getParameters());
                $qb->andWhere(\sprintf('%s (SELECT i%2$d.id FROM %3$s i%2$d JOIN i%2$d.ingredientGroup g%2$d WHERE g%2$d.recipie = r AND i%2$d.name LIKE :p%2$d)', $operator, $n, Ingredient::class))
                    ->setParameter('p'.$n, '%'.$name.'%');
            }
        }

        return $this->paginate($qb, $page);
    }

    /** The library: every criterion is optional. */
    public function filter(string $text, ?int $category, bool $quick, ?User $fan, string $sort, int $page): array
    {
        $qb = $this->createQueryBuilder('r');
        if ('' !== $text) {
            $qb->andWhere(\sprintf('r.name LIKE :text OR r.description LIKE :text
                OR EXISTS (SELECT i.id FROM %s i JOIN i.ingredientGroup g WHERE g.recipie = r AND i.name LIKE :text)
                OR EXISTS (SELECT t.id FROM %s t WHERE t MEMBER OF r.tags AND t.name LIKE :text)', Ingredient::class, Tag::class))
                ->setParameter('text', '%'.$text.'%');
        }
        if ($category) {
            $qb->andWhere('r.category = :category')->setParameter('category', $category);
        }
        if ($quick) {
            $qb->andWhere('r.duration <= :quick')->setParameter('quick', self::QUICK);
        }
        if ($fan) {
            $qb->andWhere(':fan MEMBER OF r.fans')->setParameter('fan', $fan);
        }
        $order = match ($sort) {
            // recipes without a duration come last
            'time' => ['COALESCE(r.duration, 1000000)' => 'ASC'],
            'name' => ['r.name' => 'ASC'],
            default => [],
        };

        return $this->paginate($qb, $page, $order);
    }

    /** @return list<int> */
    public function favoriteIds(?User $user): array
    {
        return $user ? $this->createQueryBuilder('r')->select('r.id')->where(':fan MEMBER OF r.fans')->setParameter('fan', $user)->getQuery()->getSingleColumnResult() : [];
    }

    public function random(): ?Recipie
    {
        $count = $this->count();

        return $count ? $this->findBy([], null, 1, random_int(0, $count - 1))[0] : null;
    }

    /** @return array{records: list<Recipie>, total: int, page: int, total_page: int} */
    private function paginate(QueryBuilder $qb, int $page, array $order = []): array
    {
        $page = max(1, $page);
        foreach ($order as $expression => $direction) {
            if (str_starts_with($expression, 'COALESCE')) {
                $qb->addSelect($expression.' AS HIDDEN rank_')->addOrderBy('rank_', $direction);
            } else {
                $qb->addOrderBy($expression, $direction);
            }
        }
        $qb->addOrderBy('r.id', 'DESC')->setFirstResult(self::PER_PAGE * ($page - 1))->setMaxResults(self::PER_PAGE);
        $paginator = new Paginator($qb, fetchJoinCollection: false);
        $total = \count($paginator);

        return [
            'records' => iterator_to_array($paginator),
            'total' => $total,
            'page' => $page,
            'total_page' => (int) ceil($total / self::PER_PAGE),
        ];
    }
}
