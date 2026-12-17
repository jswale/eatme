<?php

namespace App\Form;

use App\Entity\Ingredient;
use App\Repository\RecipieRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class IngredientType extends AbstractType
{
    private const HELP = 'Recipie.CreateOrUpdate.Field.IngredientGroup.Ingredient.';

    public function __construct(private RecipieRepository $recipies)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', null, ['label' => 'Ingredient.Field.name', 'attr' => ['placeholder' => self::HELP.'name.helper', 'data-field' => 'name']])
            // html5: the browser sends a dot whatever the locale
            ->add('quantity', NumberType::class, ['label' => 'Ingredient.Field.quantity', 'html5' => true, 'attr' => ['min' => 0, 'step' => 'any']])
            ->add('unit', null, ['label' => 'Ingredient.Field.unit', 'attr' => ['placeholder' => self::HELP.'unit.helper', 'data-field' => 'unit']])
            ->add('ref', TextType::class, ['label' => self::HELP.'ref.helper', 'required' => false, 'invalid_message' => self::HELP.'ref.helper']);

        $builder->get('ref')->addModelTransformer(new CallbackTransformer(
            static fn ($recipie) => (string) $recipie?->id,
            function (?string $id) {
                if (null === $id || '' === $id) {
                    return null;
                }

                return (ctype_digit($id) ? $this->recipies->find($id) : null)
                    ?? throw new TransformationFailedException('Unknown recipe.');
            },
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Ingredient::class]);
    }
}
