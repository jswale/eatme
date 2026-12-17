<?php

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\Step;
use App\Entity\Timer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Harmonises the wording of durations, steps and ingredients already stored. */
class Normalizer
{
    public function __construct(private EntityManagerInterface $em, private TranslatorInterface $translator)
    {
    }

    public function normalize(): void
    {
        foreach ($this->em->getRepository(Timer::class)->findAll() as $timer) {
            $timer->value = $this->duration((string) $timer->value);
        }
        foreach ($this->em->getRepository(Step::class)->findAll() as $step) {
            $text = $this->capitalize((string) $step->description);
            $step->description = str_ends_with($text, '.') || mb_strlen($text) >= 2000 ? $text : $text.'.';
        }
        foreach ($this->em->getRepository(Ingredient::class)->findAll() as $ingredient) {
            $ingredient->name = $this->capitalize((string) $ingredient->name);
            $ingredient->unit = match (mb_strtolower((string) $ingredient->unit)) {
                'cs', 'cas', 'tbsp' => $this->translator->trans('Tablespoon'),
                'cc', 'cac', 'tsp' => $this->translator->trans('Teaspoon'),
                default => $ingredient->unit,
            };
        }
        $this->em->flush();
    }

    private function duration(string $value): string
    {
        foreach (['Minute' => 'Minutes', 'Hour' => 'Hours'] as $one => $many) {
            $short = preg_quote($this->translator->trans($one.'.short'), '/');
            $value = preg_replace('/(?<=\d|\s)'.$short.'$/iu', ' '.$this->translator->trans($many), $value);
            $value = trim(preg_replace('/\s+/', ' ', $value));
            $value = preg_replace('/^1 ?'.preg_quote($this->translator->trans($many), '/').'$/iu', '1 '.$this->translator->trans($one), $value);
        }

        return $value;
    }

    private function capitalize(string $text): string
    {
        return mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1);
    }
}
