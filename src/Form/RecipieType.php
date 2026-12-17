<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Recipie;
use App\Entity\Tag;
use App\Repository\TagRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RecipieType extends AbstractType
{
    private const COLLECTIONS = [
        'images' => [ImageType::class, '__image__'],
        'timers' => [TimerType::class, '__timer__'],
        'ingredientGroups' => [IngredientGroupType::class, '__igroup__'],
        'stepGroups' => [StepGroupType::class, '__sgroup__'],
    ];

    public function __construct(private TagRepository $tags)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', null, ['label' => 'Recipie.Field.name'])
            ->add('description', TextareaType::class, ['label' => 'Recipie.Field.description', 'required' => false])
            ->add('quantity', null, ['label' => 'Recipie.Field.quantity', 'attr' => ['placeholder' => 'Recipie.CreateOrUpdate.Field.quantity.help']])
            ->add('duration', IntegerType::class, ['label' => 'Recipie.Field.duration', 'required' => false, 'attr' => ['min' => 0]])
            ->add('category', EntityType::class, ['label' => 'Recipie.Field.category', 'class' => Category::class, 'choice_label' => 'name'])
            ->add('tags', TextType::class, ['label' => 'Tags', 'required' => false, 'by_reference' => false, 'attr' => ['placeholder' => 'Recipie.CreateOrUpdate.Field.tags.help']]);

        foreach (self::COLLECTIONS as $field => [$type, $prototype]) {
            $builder->add($field, CollectionType::class, ['entry_type' => $type, 'allow_add' => true, 'allow_delete' => true, 'by_reference' => false, 'prototype_name' => $prototype, 'label' => false]);
        }

        $builder->get('tags')->addModelTransformer(new CallbackTransformer(
            static fn (?iterable $tags) => implode(', ', array_map(static fn (Tag $tag) => $tag->name, [...($tags ?? [])])),
            function (?string $text) {
                $tags = [];
                foreach (explode(',', (string) $text) as $name) {
                    if ('' === $name = trim($name)) {
                        continue;
                    }
                    $tag = $this->tags->findOneBy(['name' => $name]);
                    if (!$tag) {
                        $tag = new Tag();
                        $tag->name = mb_substr($name, 0, 255);
                    }
                    $tags[mb_strtolower($name)] ??= $tag;
                }

                return array_values($tags);
            },
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Recipie::class]);
    }
}
